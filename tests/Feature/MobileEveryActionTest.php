<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\Employee;
use App\Models\Expense;
use App\Models\Material;
use App\Models\MaterialPurchase;
use App\Models\Project;
use App\Models\ProjectMaterial;
use App\Models\ProjectPayment;
use App\Models\Transaction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * Every add, edit and delete the mobile app sends, with the app's own payloads
 * (mobile/lib/screens/**), through the real controllers. One op at a time, as a phone with internet does.
 */
class MobileEveryActionTest extends TestCase
{
    use RefreshDatabase;

    private array $h;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $token = $this->postJson('/api/v1/auth/login', ['username' => 'sadeqzadran', 'password' => 'Sadeq123'])->json('token');
        $this->h = ['Authorization' => "Bearer $token"];
    }

    /** Send one op; it must be accepted. Returns the id the server gives back. */
    private function ok(string $type, array $data, ?string $uuid = null): ?int
    {
        $uuid ??= (string) Str::uuid();
        $r = $this->postJson('/api/v1/sync/push', ['ops' => [['uuid' => $uuid, 'type' => $type, 'data' => $data]]], $this->h)->assertOk()->json('results.0');
        $this->assertSame('ok', $r['status'], "$type ".json_encode($data).' → '.json_encode($r));

        return $r['id'] ?? null;
    }

    private function web(string $method, string $path, array $body = [], ?string $creates = null, ?string $uuid = null): ?int
    {
        return $this->ok('web', compact('method', 'path', 'body', 'creates'), $uuid);
    }

    public function test_accounts_transactions_and_expenses(): void
    {
        // account: add, edit, delete (the app's account form)
        $acc = $this->ok('account.create', ['name' => 'Test Customer', 'account_sub_category_id' => 1, 'contact' => '+93700000001', 'address' => 'Khost', 'company' => null]);
        $acc2 = $this->ok('account.create', ['name' => 'Second Customer', 'account_sub_category_id' => 1]);
        $this->assertNotSame(Account::find($acc)->code, Account::find($acc2)->code);
        $this->web('PUT', "admin/accounts/$acc", ['name' => 'Test Customer 2', 'code' => Account::find($acc)->code, 'create_account_sub_category_id' => 1, 'contact' => '+93700000002', 'address' => null, 'company' => 'Co']);
        $this->assertSame('Test Customer 2', Account::find($acc)->name);
        // an account made on the phone, edited before it had a code: the code stays
        $u = (string) Str::uuid();
        $acc3 = $this->ok('account.create', ['name' => 'Phone Customer', 'account_sub_category_id' => 3], $u);
        $code3 = Account::find($acc3)->code;
        $this->web('PUT', "admin/accounts/{ref:$u}", ['name' => 'Phone Customer 2', 'code' => '', 'create_account_sub_category_id' => 3]);
        $this->assertSame(['Phone Customer 2', $code3], [Account::find($acc3)->name, Account::find($acc3)->code]);
        $this->web('DELETE', "admin/accounts/{ref:$u}");
        $this->assertNull(Account::find($acc3));

        // transaction: add, edit, delete
        $tx = $this->ok('transaction.create', ['account_id' => $acc, 'currency_id' => 1, 'amount' => 500, 'transaction_type' => 'credit', 'is_cash' => true, 'note' => null, 'made_at' => now()->toIso8601String()]);
        $this->ok('transaction.update', ['id' => $tx, 'account_id' => $acc, 'currency_id' => 1, 'amount' => 750, 'transaction_type' => 'debit', 'is_cash' => false, 'note' => 'fixed']);
        $this->assertEquals(750, Transaction::find($tx)->amount);
        $this->ok('transaction.delete', ['id' => $tx]);
        $this->assertNull(Transaction::find($tx));

        // main cash (1) and Purchases (2) are never deleted, nor their transactions
        $cashTx = $this->ok('transaction.create', ['account_id' => 1, 'currency_id' => 1, 'amount' => 10, 'transaction_type' => 'credit', 'is_cash' => true, 'note' => 'keep', 'made_at' => now()->toIso8601String()]);
        foreach ([1, 2] as $kept) {
            $r = $this->postJson('/api/v1/sync/push', ['ops' => [['uuid' => (string) Str::uuid(), 'type' => 'web', 'data' => ['method' => 'DELETE', 'path' => "admin/accounts/$kept", 'body' => []]]]], $this->h)->assertOk()->json('results.0');
            $this->assertSame('rejected', $r['status']);
            $this->assertNotNull(Account::find($kept));
        }
        $this->assertNotNull(Transaction::find($cashTx));
        $this->assertFalse(rescue(fn () => Account::find(2)->delete(), false, false));

        // an account with no transactions can be deleted
        $this->web('DELETE', "admin/accounts/$acc2");
        $this->assertNull(Account::find($acc2));

        // expense: add (the app's own op), edit and delete (the panel's actions)
        $exp = $this->ok('expense.create', ['expense_type' => 'company', 'expense_category_id' => 1, 'expense_date' => now()->toDateString(), 'amount' => 300, 'description' => 'Fuel']);
        $this->web('PUT', "admin/expenses/$exp", [
            'expense_type' => 'company', 'expense_category_id' => 1, 'expense_date' => now()->toDateString(), 'amount' => 350, 'description' => 'Fuel and oil',
            'paid_from_account_id' => 1, 'currency_id' => 1,
        ]);
        $this->assertEquals(350, Expense::find($exp)->amount);
        $this->web('DELETE', "admin/expenses/$exp");
        $this->assertNull(Expense::find($exp));
    }

    public function test_employees_attendance_and_payroll(): void
    {
        // two employees in a row (the second used to clash on its account code)
        $e1 = $this->web('POST', 'admin/employees', ['name' => 'Sayed Anwar', 'phone' => '0778061212', 'position' => 'Electrician', 'salary_type' => 'daily', 'daily_wage' => 800, 'monthly_salary' => null, 'joining_date' => null, 'is_active' => 1], 'employees');
        $e2 = $this->web('POST', 'admin/employees', ['name' => 'Wahid', 'phone' => null, 'position' => null, 'salary_type' => 'monthly', 'daily_wage' => null, 'monthly_salary' => 12000, 'joining_date' => now()->toDateString(), 'is_active' => 1], 'employees');
        $e3 = $this->web('POST', 'admin/employees', ['name' => 'Third', 'salary_type' => 'daily', 'daily_wage' => 500, 'is_active' => 1], 'employees');
        $this->assertCount(3, collect([$e1, $e2, $e3])->unique());
        $this->web('PUT', "admin/employees/$e1", ['name' => 'Sayed Anwar', 'phone' => '0778061212', 'position' => 'Foreman', 'salary_type' => 'daily', 'daily_wage' => 900, 'monthly_salary' => null, 'joining_date' => null, 'is_active' => 1]);
        $this->assertEquals(900, Employee::find($e1)->daily_wage);

        // attendance of the day
        foreach ([$e1 => 'present', $e2 => 'half_day'] as $id => $status) {
            $this->web('POST', 'admin/attendance/save', ['employee_id' => $id, 'date' => now()->toDateString(), 'status' => $status], 'employee_attendances');
        }

        // payroll of this Shamsi month, pay one, pay the rest
        $now = \Morilog\Jalali\Jalalian::now();
        $rows = $this->getJson('/api/v1/web?path=admin/payroll/generate&month='.$now->getMonth().'&year='.$now->getYear(), $this->h)->assertOk()->json('data');
        $row = collect($rows)->firstWhere('employee_id', $e1);
        $this->assertNotNull($row);
        $this->web('POST', 'admin/payroll/pay', [
            'employee_id' => $row['employee_id'], 'employee_account_id' => $row['employee_account_id'], 'cash_account_id' => 1, 'currency_id' => 1,
            'month' => $now->getMonth(), 'year' => $now->getYear(), 'present_days' => $row['present_days'], 'half_days' => $row['half_days'],
            'absent_days' => $row['absent_days'], 'salary_amount' => $row['salary_amount'],
        ]);
        $this->web('POST', 'admin/payroll/pay-all', ['month' => $now->getMonth(), 'year' => $now->getYear()]);

        $this->web('DELETE', "admin/employees/$e3");
        $this->assertNull(Employee::find($e3));
    }

    public function test_materials_purchases_and_a_whole_project(): void
    {
        $vendor = $this->ok('account.create', ['name' => 'Cable Vendor', 'account_sub_category_id' => 3]);
        $client = $this->ok('account.create', ['name' => 'Project Client', 'account_sub_category_id' => 1]);
        $emp = $this->web('POST', 'admin/employees', ['name' => 'Lead', 'salary_type' => 'daily', 'daily_wage' => 700, 'is_active' => 1], 'employees');

        // material: add, edit
        $mat = $this->web('POST', 'admin/materials', ['name' => 'Cable 16mm', 'unit' => 'm', 'purchase_price' => 100, 'sale_price' => 130, 'currency_id' => 1, 'description' => null], 'materials');
        $this->web('POST', "admin/materials/$mat", ['name' => 'Cable 16 mm', 'unit' => 'm', 'purchase_price' => 110, 'sale_price' => 140, 'currency_id' => 1, 'description' => 'copper'], 'materials');
        $this->assertSame('Cable 16 mm', Material::find($mat)->name);

        // purchases: paid, on credit; edit; delete
        $pur = $this->web('POST', 'admin/material-purchases', [
            'material_id' => $mat, 'quantity' => 500, 'purchase_price' => 110, 'sale_price' => 140, 'payment_status' => 'paid',
            'vendor_account_id' => $vendor, 'paid_from_account_id' => 1, 'project_id' => null, 'purchase_date' => now()->toDateString(), 'notes' => null,
        ], 'material_purchases');
        $pur2 = $this->web('POST', 'admin/material-purchases', [
            'material_id' => $mat, 'quantity' => 50, 'purchase_price' => 110, 'sale_price' => 140, 'payment_status' => 'credit',
            'vendor_account_id' => $vendor, 'paid_from_account_id' => null, 'project_id' => null, 'purchase_date' => now()->toDateString(), 'notes' => 'on credit',
        ], 'material_purchases');
        $this->web('POST', "admin/material-purchases/$pur2", [
            'material_id' => $mat, 'quantity' => 60, 'purchase_price' => 110, 'sale_price' => 140, 'payment_status' => 'credit',
            'vendor_account_id' => $vendor, 'paid_from_account_id' => null, 'project_id' => null, 'purchase_date' => now()->toDateString(), 'notes' => null,
        ], 'material_purchases');
        $this->web('DELETE', "admin/material-purchases/$pur2");
        $this->assertNull(MaterialPurchase::find($pur2));
        $this->assertNotNull(MaterialPurchase::find($pur));
        $this->assertEquals(500, Material::find($mat)->available_items);

        // project: add, edit
        $p = $this->web('POST', 'admin/projects', [
            'name' => 'Demo project', 'code' => 'PRJ-T1', 'client_account_id' => $client, 'start_date' => now()->toDateString(), 'end_date' => null,
            'status' => 'in_progress', 'currency_id' => 1, 'contract_amount' => 200000, 'description' => null,
        ], 'projects');
        $this->web('POST', "admin/projects/$p", [
            'name' => 'Demo project 2', 'code' => 'PRJ-T1', 'client_account_id' => $client, 'start_date' => now()->toDateString(), 'end_date' => now()->toDateString(),
            'status' => 'in_progress', 'currency_id' => 1, 'contract_amount' => 250000, 'description' => 'edited',
        ], 'projects');
        $this->assertEquals(250000, Project::find($p)->contract_amount);

        // employees on the project and their attendance
        $this->web('POST', "admin/projects/$p/employees", ['employee_id' => $emp, 'role' => 'Lead', 'share_weight' => 2, 'is_lead' => 1], 'project_employee');
        $this->web('POST', "admin/projects/$p/attendance/full-save", ['attendance' => [$emp => [now()->toDateString() => 'present']]]);

        // project expense: add, edit, delete
        $pe = $this->web('POST', "admin/projects/$p/expenses", ['paid_from_account_id' => 1, 'vendor_account_id' => null, 'currency_id' => 1, 'amount' => 4000, 'expense_date' => now()->toDateString(), 'description' => 'Transport'], 'expenses');
        $this->web('POST', "admin/projects/expenses/$pe", ['paid_from_account_id' => 1, 'vendor_account_id' => $vendor, 'currency_id' => 1, 'amount' => 4500, 'expense_date' => now()->toDateString(), 'description' => 'Transport and food'], 'expenses');
        $this->assertEquals(4500, Expense::find($pe)->amount);
        $pe2 = $this->web('POST', "admin/projects/$p/expenses", ['paid_from_account_id' => 1, 'vendor_account_id' => null, 'currency_id' => 1, 'amount' => 100, 'expense_date' => now()->toDateString(), 'description' => 'x'], 'expenses');
        $this->web('DELETE', "admin/projects/expenses/$pe2");
        $this->assertNull(Expense::find($pe2));

        // project material: add, edit, delete
        $pm = $this->web('POST', "admin/projects/$p/materials", ['material_id' => $mat, 'quantity' => 100], 'project_materials');
        $this->web('POST', "admin/projects/materials/$pm", ['material_id' => $mat, 'quantity' => 120], 'project_materials');
        $this->assertEquals(120, ProjectMaterial::find($pm)->quantity);
        $pm2 = $this->web('POST', "admin/projects/$p/materials", ['material_id' => $mat, 'quantity' => 10], 'project_materials');
        $this->web('DELETE', "admin/projects/materials/$pm2");
        $this->assertNull(ProjectMaterial::find($pm2));

        // project payment: add, edit, delete
        $pp = $this->web('POST', "admin/projects/$p/payments", ['client_account_id' => $client, 'employee_id' => null, 'currency_id' => 1, 'amount' => 50000, 'payment_date' => now()->toDateString(), 'note' => 'first'], 'project_payments');
        $this->web('PUT', "admin/projects/project-payments/$pp", ['client_account_id' => $client, 'employee_id' => $emp, 'currency_id' => 1, 'amount' => 60000, 'payment_date' => now()->toDateString(), 'note' => 'first, edited'], 'project_payments');
        $this->assertEquals(60000, ProjectPayment::find($pp)->amount);
        $pp2 = $this->web('POST', "admin/projects/$p/payments", ['client_account_id' => $client, 'employee_id' => null, 'currency_id' => 1, 'amount' => 1, 'payment_date' => now()->toDateString(), 'note' => null], 'project_payments');
        $this->web('DELETE', "admin/projects/project-payments/$pp2");

        // the project's money is worked out from its records, in the project's currency
        $usd = \App\Models\Currency::where('id', '!=', 1)->value('id');
        $pe3 = $this->web('POST', "admin/projects/$p/expenses", ['paid_from_account_id' => 1, 'vendor_account_id' => null, 'currency_id' => $usd, 'amount' => 10, 'expense_date' => now()->toDateString(), 'description' => 'in another currency'], 'expenses');
        $project = \App\Models\Project::find($p);
        $f = $project->financials();
        $materials = (float) \App\Models\ProjectMaterial::where('project_id', $p)->sum('total_cost');
        $other = 4500 + \App\Support\Money::convert(10, $usd, 1);
        $this->assertEqualsWithDelta(60000, $f['received'], 0.01);
        $this->assertEqualsWithDelta(250000 - 60000, $f['remaining'], 0.01);
        $this->assertEqualsWithDelta($materials, $f['materials'], 0.01);
        $this->assertEqualsWithDelta($other, $f['other'], 0.01);
        $this->assertEqualsWithDelta($materials + $other, $f['expenses'], 0.01);
        $this->assertEqualsWithDelta(250000 - $materials - $other, $f['profit'], 0.01);
        // the stored totals follow every add, edit and delete (they used to miss deletes)
        $this->assertEqualsWithDelta($f['expenses'], (float) $project->total_expenses, 0.01);
        $this->web('DELETE', "admin/projects/expenses/$pe3");
        $this->assertEqualsWithDelta($materials + 4500, (float) $project->fresh()->total_expenses, 0.01);
        $this->assertNull(ProjectPayment::find($pp2));

        // remove the employee, put them back, complete the project
        $this->web('DELETE', "admin/projects/$p/employees/$emp");
        $this->web('POST', "admin/projects/$p/employees", ['employee_id' => $emp, 'role' => null, 'share_weight' => 1, 'is_lead' => 0], 'project_employee');
        // the website completes a project only with attendance for every day of it
        $this->web('POST', "admin/projects/$p/attendance/full-save", ['attendance' => [$emp => [now()->toDateString() => 'present']]]);
        $this->web('POST', "admin/projects/$p/mark-completed");
        $this->assertSame('completed', Project::find($p)->status);

        // a second project, deleted
        $p2 = $this->web('POST', 'admin/projects', [
            'name' => 'To delete', 'code' => 'PRJ-T2', 'client_account_id' => $client, 'start_date' => now()->toDateString(), 'end_date' => null,
            'status' => 'pending', 'currency_id' => 1, 'contract_amount' => 1, 'description' => null,
        ], 'projects');
        $this->web('DELETE', "admin/projects/$p2");
        $this->assertNull(Project::find($p2));

        // a material never used can be deleted
        $m2 = $this->web('POST', 'admin/materials', ['name' => 'Unused', 'unit' => null, 'purchase_price' => 1, 'sale_price' => 2, 'currency_id' => 1, 'description' => null], 'materials');
        $this->web('DELETE', "admin/materials/$m2");
        $this->assertNull(Material::find($m2));
    }
}
