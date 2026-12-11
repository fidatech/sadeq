<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\Expense;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

/** The API of the mobile app: sign-in, pull and push (docs/mobile-api.md). */
class MobileApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        // inside this test's transaction, whatever ran before
        $this->seed();
    }

    private function token(): string
    {
        return $this->postJson('/api/v1/auth/login', ['username' => 'sadeqzadran', 'password' => 'Sadeq123', 'device' => 'test'])
            ->assertOk()->json('token');
    }

    public function test_sign_in_needs_the_right_password_and_gives_a_token(): void
    {
        $this->postJson('/api/v1/auth/login', ['username' => 'sadeqzadran', 'password' => 'wrong'])->assertStatus(422);
        $this->getJson('/api/v1/sync/pull')->assertStatus(401);
        $this->getJson('/api/v1/sync/pull', ['Authorization' => 'Bearer nonsense'])->assertStatus(401);

        $token = $this->token();
        $this->getJson('/api/v1/auth/me', ['Authorization' => "Bearer $token"])
            ->assertOk()->assertJsonPath('user.username', 'sadeqzadran');

        $this->postJson('/api/v1/auth/logout', [], ['Authorization' => "Bearer $token"])->assertOk();
        $this->app['auth']->forgetGuards();
        $this->getJson('/api/v1/auth/me', ['Authorization' => "Bearer $token"])->assertStatus(401);
    }

    public function test_a_user_without_the_admin_role_cannot_sign_in(): void
    {
        User::create(['name' => 'Client', 'username' => 'client1', 'email' => 'c@example.com', 'password' => bcrypt('secret123')]);
        $this->postJson('/api/v1/auth/login', ['username' => 'client1', 'password' => 'secret123'])->assertStatus(403);
    }

    public function test_pull_gives_everything_then_only_changes(): void
    {
        $h = ['Authorization' => 'Bearer '.$this->token()];
        // later than the seeding by more than the 5-second overlap of a pull
        $this->travel(10)->seconds();
        $full = $this->getJson('/api/v1/sync/pull', $h)->assertOk();
        $this->assertTrue($full->json('full'));
        $this->assertCount(Account::count(), $full->json('accounts'));
        $this->assertNotEmpty($full->json('currencies'));

        $this->travel(10)->seconds();
        $since = $full->json('server_time');
        $this->travel(10)->seconds();
        $account = Account::first();
        $account->update(['name' => 'Renamed']);

        $delta = $this->getJson('/api/v1/sync/pull?since='.urlencode($since), $h)->assertOk();
        $this->assertFalse($delta->json('full'));
        $this->assertSame([$account->id], array_column($delta->json('accounts'), 'id'));
        $this->assertContains($account->id, $delta->json('ids.accounts'));
    }

    public function test_push_saves_each_change_once_in_order(): void
    {
        $h = ['Authorization' => 'Bearer '.$this->token()];
        $accountUuid = (string) Str::uuid();
        $txUuid = (string) Str::uuid();
        $expenseUuid = (string) Str::uuid();
        $ops = [
            ['uuid' => $accountUuid, 'type' => 'account.create', 'data' => ['name' => 'Haji Gul', 'account_sub_category_id' => 1, 'contact' => '0700']],
            // a transaction for the account made offline just before it
            ['uuid' => $txUuid, 'type' => 'transaction.create', 'data' => ['account_uuid' => $accountUuid, 'currency_id' => 1, 'amount' => 1500, 'transaction_type' => 'credit', 'made_at' => now()->subHours(3)->toIso8601String()]],
            ['uuid' => $expenseUuid, 'type' => 'expense.create', 'data' => ['expense_type' => 'company', 'expense_category_id' => 1, 'expense_date' => now()->toDateString(), 'amount' => 200]],
            ['uuid' => (string) Str::uuid(), 'type' => 'transaction.create', 'data' => ['account_id' => 999999, 'currency_id' => 1, 'amount' => 5, 'transaction_type' => 'debit']],
        ];

        $first = $this->postJson('/api/v1/sync/push', ['ops' => $ops], $h)->assertOk()->json('results');
        $this->assertSame(['ok', 'ok', 'ok', 'rejected'], array_column($first, 'status'));

        $account = Account::where('uuid', $accountUuid)->firstOrFail();
        $tx = Transaction::where('uuid', $txUuid)->firstOrFail();
        $this->assertSame($account->id, (int) $tx->account_id);
        $this->assertSame('CREDIT | 1500 AFN', $tx->note);
        $this->assertTrue($tx->created_at->lt(now()->subHours(2)));
        $expense = Expense::where('uuid', $expenseUuid)->firstOrFail();
        $this->assertNotNull($expense->transaction_id);

        // the same push again (the answer was lost): nothing new is saved
        $counts = [Account::count(), Transaction::count(), Expense::count()];
        $again = $this->postJson('/api/v1/sync/push', ['ops' => $ops], $h)->assertOk()->json('results');
        $this->assertSame(array_column($first, 'id'), array_column($again, 'id'));
        $this->assertSame($counts, [Account::count(), Transaction::count(), Expense::count()]);
    }

    public function test_only_hand_made_transactions_change_from_the_app(): void
    {
        $h = ['Authorization' => 'Bearer '.$this->token()];
        $uuid = (string) Str::uuid();
        $this->postJson('/api/v1/sync/push', ['ops' => [
            ['uuid' => $uuid, 'type' => 'transaction.create', 'data' => ['account_id' => 1, 'currency_id' => 1, 'amount' => 10, 'transaction_type' => 'debit']],
        ]], $h);
        $tx = Transaction::where('uuid', $uuid)->firstOrFail();

        $r = $this->postJson('/api/v1/sync/push', ['ops' => [
            ['uuid' => (string) Str::uuid(), 'type' => 'transaction.update', 'data' => ['id' => $tx->id, 'account_id' => 1, 'currency_id' => 1, 'amount' => 25, 'transaction_type' => 'credit', 'note' => 'fixed']],
        ]], $h)->json('results.0');
        $this->assertSame('ok', $r['status']);
        $this->assertEquals(25, $tx->fresh()->amount);

        $linked = Transaction::create(['table_name' => 'expenses', 'table_row_id' => 1, 'account_id' => 1, 'currency_id' => 1, 'amount' => 3, 'transaction_type' => 'credit', 'status' => 'active', 'is_visible' => true, 'created_by' => 1]);
        $r = $this->postJson('/api/v1/sync/push', ['ops' => [
            ['uuid' => (string) Str::uuid(), 'type' => 'transaction.delete', 'data' => ['id' => $linked->id]],
            ['uuid' => (string) Str::uuid(), 'type' => 'transaction.delete', 'data' => ['id' => $tx->id]],
            ['uuid' => (string) Str::uuid(), 'type' => 'transaction.delete', 'data' => ['id' => $tx->id]],
        ]], $h)->json('results');
        $this->assertSame(['rejected', 'ok', 'ok'], array_column($r, 'status'));
        $this->assertNull($tx->fresh());
        $this->assertNotNull($linked->fresh());
    }
}
