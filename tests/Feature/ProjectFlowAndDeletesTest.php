<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\Project;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * The project flow (contract → payments → expenses → profit → employees' shares), deleting accounts
 * (an admin approves deleting their transactions), deleting projects (nothing left behind),
 * and the guard against double submits.
 */
class ProjectFlowAndDeletesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->actingAs(User::where('username', 'sadeqzadran')->first());
    }

    private function client(string $name = 'Owner'): Account
    {
        return Account::create(['name' => $name, 'code' => 'T'.random_int(10000, 99999), 'account_sub_category_id' => 1, 'is_active' => true]);
    }

    private function project(Account $client, float $contract = 1000000): Project
    {
        $this->postJson('/admin/projects', [
            'name' => 'Flow '.random_int(1, 99999), 'code' => 'P'.random_int(10000, 99999), 'client_account_id' => $client->id,
            'start_date' => now()->subDays(5)->toDateString(), 'status' => 'in_progress',
            'currency_id' => default_currency_id(), 'contract_amount' => $contract,
        ])->assertSuccessful();

        return Project::latest('id')->first();
    }

    public function test_project_money_and_share_preview(): void
    {
        $client = $this->client();
        $p = $this->project($client);
        $cur = $p->currency_id;

        // payments come in over time, also from outside the project page (same route)
        $this->postJson("/admin/projects/{$p->id}/payments", ['amount' => 300000, 'client_account_id' => $client->id, 'currency_id' => $cur, 'received_in_account_id' => 1, 'payment_date' => now()->toDateString()])->assertSuccessful();
        $this->postJson("/admin/projects/{$p->id}/payments", ['amount' => 200000, 'client_account_id' => $client->id, 'currency_id' => $cur, 'received_in_account_id' => 1, 'payment_date' => now()->toDateString()])->assertSuccessful();
        // an expense from our pocket
        $this->postJson("/admin/projects/{$p->id}/expenses", ['amount' => 100000, 'currency_id' => $cur, 'paid_from_account_id' => 1, 'expense_date' => now()->toDateString(), 'description' => 'Cement'])->assertSuccessful();

        $f = $p->fresh()->financials();
        $this->assertEquals(1000000, $f['contract']);
        $this->assertEquals(500000, $f['received']);
        $this->assertEquals(500000, $f['remaining']);
        $this->assertEquals(100000, $f['expenses']);
        $this->assertEquals(900000, $f['profit']);
        $this->assertEquals(90000, $f['share_pool']);
        $this->assertSame([], $f['shares']);

        $this->get("/admin/projects/{$p->id}/details")->assertOk()->assertSee('projectShares', false);
    }

    public function test_deleting_a_project_leaves_nothing(): void
    {
        $client = $this->client();
        $p = $this->project($client);
        $cur = $p->currency_id;
        $this->postJson("/admin/projects/{$p->id}/payments", ['amount' => 5000, 'client_account_id' => $client->id, 'currency_id' => $cur, 'received_in_account_id' => 1, 'payment_date' => now()->toDateString()])->assertSuccessful();
        $this->postJson("/admin/projects/{$p->id}/expenses", ['amount' => 700, 'currency_id' => $cur, 'paid_from_account_id' => 1, 'expense_date' => now()->toDateString(), 'description' => 'x'])->assertSuccessful();
        $before = Transaction::count();
        $this->assertGreaterThan(0, DB::table('project_payments')->where('project_id', $p->id)->count());

        $this->deleteJson("/admin/projects/{$p->id}")->assertSuccessful();

        $this->assertNull(Project::find($p->id));
        foreach (['project_payments', 'expenses', 'project_materials', 'project_employee', 'project_profit_share_details', 'employee_attendances'] as $t) {
            $this->assertSame(0, DB::table($t)->where('project_id', $p->id)->count(), $t);
        }
        $this->assertSame(0, Transaction::whereIn('table_name', ['project_payment', 'project_expense'])->count());
        $this->assertLessThan($before, Transaction::count());
    }

    public function test_deleting_an_account_needs_admin_approval_for_its_transactions(): void
    {
        $acc = $this->client('With history');
        Transaction::create(['table_name' => 'manual', 'table_row_id' => 1, 'account_id' => $acc->id, 'currency_id' => default_currency_id(),
            'amount' => 50, 'transaction_type' => 'credit', 'status' => 'active', 'is_visible' => true, 'created_by' => auth()->id()]);

        $this->deleteJson("/admin/accounts/{$acc->id}")->assertStatus(409)->assertJson(['needs_approval' => true, 'transactions' => 1]);
        $this->assertNotNull(Account::find($acc->id));

        $this->deleteJson("/admin/accounts/{$acc->id}", ['approve_transactions' => 1])->assertSuccessful();
        $this->assertNull(Account::find($acc->id));
        $this->assertSame(0, Transaction::where('account_id', $acc->id)->count());

        // an account still used by a project is not deleted
        $client = $this->client('Project owner');
        $this->project($client);
        $this->deleteJson("/admin/accounts/{$client->id}", ['approve_transactions' => 1])->assertStatus(422);
        $this->assertNotNull(Account::find($client->id));

        // an account without transactions goes at once
        $empty = $this->client('Empty');
        $this->deleteJson("/admin/accounts/{$empty->id}")->assertSuccessful();
        $this->assertNull(Account::find($empty->id));
    }

    public function test_a_double_click_saves_once(): void
    {
        $body = ['name' => 'Double', 'code' => 'DBL1', 'create_account_sub_category_id' => 1];
        $first = $this->postJson('/admin/accounts', $body);
        $this->assertTrue($first->status() < 400, $first->getContent());
        $this->postJson('/admin/accounts', $body)->assertStatus(409)->assertJson(['duplicate' => true]);
        $this->assertSame(1, Account::where('name', 'Double')->count());
    }

    public function test_an_employee_is_assigned_once_and_earnings_add_up(): void
    {
        $client = $this->client();
        $p = $this->project($client, 100000);
        $acc = $this->client('Worker account');
        $e = \App\Models\Employee::create(['name' => 'Worker', 'salary_type' => 'daily', 'daily_wage' => 1000, 'account_id' => $acc->id, 'is_active' => true]);

        $this->postJson("/admin/projects/{$p->id}/employees", ['employee_id' => $e->id, 'share_weight' => 1])->assertSuccessful();
        $this->postJson("/admin/projects/{$p->id}/employees", ['employee_id' => $e->id, 'share_weight' => 2])->assertStatus(422);
        $this->assertSame(1, DB::table('project_employee')->where('project_id', $p->id)->count());
        // the assign list no longer offers him
        $html = $this->get("/admin/projects/{$p->id}/details")->assertOk()->getContent();
        preg_match('/<select name="employee_id" id="employee_id".*?<\/select>/s', $html, $m);
        $this->assertNotEmpty($m);
        $this->assertStringNotContainsString('value="'.$e->id.'"', $m[0]);

        foreach ([1, 2, 3] as $d) {
            \App\Models\EmployeeAttendance::create(['employee_id' => $e->id, 'project_id' => $p->id, 'date' => now()->subDays($d)->toDateString(), 'status' => 'present']);
        }
        $f = $p->fresh()->financials();
        $row = $f['shares'][0];
        $this->assertSame(3, $row['days']);
        $this->assertEquals(3000, $row['salary']);
        // wages come off the profit first: (100000 - 3000) × 10%
        $this->assertEquals(9700, $row['amount']);
        $this->assertEquals(12700, $row['total']);
        $this->assertEquals(12700, $f['team_total']);
    }

    public function test_the_journal_shows_one_line_per_entry(): void
    {
        $client = $this->client();
        $p = $this->project($client);
        $this->postJson("/admin/projects/{$p->id}/payments", ['amount' => 5000, 'client_account_id' => $client->id, 'currency_id' => $p->currency_id, 'received_in_account_id' => 1, 'payment_date' => now()->toDateString()])->assertSuccessful();
        $this->assertSame(2, Transaction::where('table_name', 'project_payment')->count()); // both sides are still booked

        $rows = collect($this->getJson('/admin/journal/data?draw=1&start=0&length=100')->assertOk()->json('data'));
        $payment = $rows->where('type', 'project_payment');
        $this->assertCount(1, $payment);
        $this->assertSame($client->name, $payment->first()['account_name']);
        $this->assertStringContainsString('Main Cash', $payment->first()['cash_account']);
        $this->assertFalse($payment->first()['manual']);
    }

    public function test_deleting_a_journal_entry_deletes_all_of_it(): void
    {
        $client = $this->client();
        $p = $this->project($client);
        $this->postJson("/admin/projects/{$p->id}/payments", ['amount' => 5000, 'client_account_id' => $client->id, 'currency_id' => $p->currency_id, 'received_in_account_id' => 1, 'payment_date' => now()->toDateString()])->assertSuccessful();
        $this->assertEquals(5000, $p->fresh()->financials()['received']);

        $row = collect($this->getJson('/admin/journal/data?draw=1&start=0&length=100')->json('data'))->firstWhere('type', 'project_payment');
        $this->deleteJson('/admin/journal/'.$row['id'])->assertSuccessful();

        $this->assertSame(0, Transaction::where('table_name', 'project_payment')->count());
        $this->assertSame(0, DB::table('project_payments')->where('project_id', $p->id)->count());
        $this->assertEquals(0, $p->fresh()->financials()['received']);

        // a manual transaction goes alone
        $t = Transaction::create(['account_id' => $client->id, 'currency_id' => $p->currency_id, 'amount' => 10, 'transaction_type' => 'credit', 'status' => 'active', 'is_visible' => true, 'created_by' => auth()->id()]);
        $before = Transaction::count();
        $this->deleteJson('/admin/journal/'.$t->id)->assertSuccessful();
        $this->assertSame($before - 1, Transaction::count());
    }
}
