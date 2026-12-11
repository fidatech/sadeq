<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\Material;
use App\Models\Project;
use App\Models\ProjectMaterial;
use App\Models\ProjectPayment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

/** Changes the app makes through the admin panel's own actions (projects, materials, employees...). */
class MobileWebActionsTest extends TestCase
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

    private function push(array $ops): array
    {
        return $this->postJson('/api/v1/sync/push', ['ops' => $ops], $this->h)->assertOk()->json('results');
    }

    private function op(string $uuid, string $method, string $path, array $body = [], ?string $creates = null): array
    {
        return ['uuid' => $uuid, 'type' => 'web', 'data' => compact('method', 'path', 'body', 'creates')];
    }

    public function test_a_project_made_offline_gets_materials_and_a_payment_in_the_same_push(): void
    {
        $material = (string) Str::uuid();
        $project = (string) Str::uuid();
        $ops = [
            $this->op($material, 'POST', 'admin/materials', ['name' => 'Cable 10mm', 'unit' => 'm', 'purchase_price' => 50, 'sale_price' => 70, 'currency_id' => 1], 'materials'),
            $this->op((string) Str::uuid(), 'POST', 'admin/material-purchases', [
                'material_id' => "{ref:$material}", 'quantity' => 100, 'purchase_price' => 50, 'sale_price' => 70, 'payment_status' => 'paid',
                'vendor_account_id' => 1, 'paid_from_account_id' => 1, 'purchase_date' => now()->toDateString(),
            ], 'material_purchases'),
            $this->op($project, 'POST', 'admin/projects', [
                'name' => 'Khost substation', 'code' => 'PRJ-APP-1', 'client_account_id' => 1, 'start_date' => now()->toDateString(),
                'status' => 'in_progress', 'currency_id' => 1, 'contract_amount' => 100000,
            ], 'projects'),
            $this->op((string) Str::uuid(), 'POST', "admin/projects/{ref:$project}/materials", ['material_id' => "{ref:$material}", 'quantity' => 20], 'project_materials'),
            $this->op((string) Str::uuid(), 'POST', "admin/projects/{ref:$project}/payments", [
                'client_account_id' => 1, 'currency_id' => 1, 'amount' => 25000, 'payment_date' => now()->toDateString(),
            ], 'project_payments'),
        ];

        $results = $this->push($ops);
        $this->assertSame(['ok', 'ok', 'ok', 'ok', 'ok'], array_column($results, 'status'), json_encode($results));

        $p = Project::where('code', 'PRJ-APP-1')->firstOrFail();
        $this->assertSame($p->id, $results[2]['id']);
        $this->assertSame(1, ProjectMaterial::where('project_id', $p->id)->count());
        $this->assertEquals(25000, ProjectPayment::where('project_id', $p->id)->sum('amount'));
        $this->assertEquals(80, Material::find($results[0]['id'])->available_items);

        // sent again (the answer was lost): nothing is done twice
        $again = $this->push($ops);
        $this->assertSame(array_column($results, 'id'), array_column($again, 'id'));
        $this->assertSame(1, Project::where('code', 'PRJ-APP-1')->count());
        $this->assertSame(1, ProjectMaterial::where('project_id', $p->id)->count());

        // the new rows come back in the next pull
        $pull = $this->getJson('/api/v1/sync/pull', $this->h)->assertOk();
        $this->assertContains($p->id, array_column($pull->json('tables.projects'), 'id'));
        $this->assertContains($p->id, $pull->json('ids.projects'));
        $this->assertNotEmpty($pull->json('company.name'));
    }

    public function test_the_panel_rules_refuse_what_the_website_refuses(): void
    {
        $material = (string) Str::uuid();
        $project = (string) Str::uuid();
        $results = $this->push([
            $this->op($material, 'POST', 'admin/materials', ['name' => 'Breaker', 'purchase_price' => 5, 'sale_price' => 8, 'currency_id' => 1], 'materials'),
            $this->op($project, 'POST', 'admin/projects', [
                'name' => 'P', 'code' => 'PRJ-APP-2', 'client_account_id' => 1, 'start_date' => now()->toDateString(),
                'status' => 'pending', 'currency_id' => 1, 'contract_amount' => 10,
            ], 'projects'),
            // no stock bought yet
            $this->op((string) Str::uuid(), 'POST', "admin/projects/{ref:$project}/materials", ['material_id' => "{ref:$material}", 'quantity' => 5], 'project_materials'),
            // a required field missing
            $this->op((string) Str::uuid(), 'POST', 'admin/materials', ['name' => 'No price'], 'materials'),
            // not open to the app
            $this->op((string) Str::uuid(), 'POST', 'admin/users', ['name' => 'x']),
        ]);
        $this->assertSame(['ok', 'ok', 'rejected', 'rejected', 'rejected'], array_column($results, 'status'), json_encode($results));
        $this->assertNotEmpty($results[2]['message']);
        $this->assertSame(0, ProjectMaterial::count());
    }

    public function test_employees_attendance_and_payroll(): void
    {
        $emp = (string) Str::uuid();
        $results = $this->push([
            $this->op($emp, 'POST', 'admin/employees', ['name' => 'Gul Agha', 'salary_type' => 'daily', 'daily_wage' => 500, 'is_active' => 1], 'employees'),
            $this->op((string) Str::uuid(), 'POST', 'admin/attendance/save', ['employee_id' => "{ref:$emp}", 'date' => now()->toDateString(), 'status' => 'present'], 'employee_attendances'),
        ]);
        $this->assertSame(['ok', 'ok'], array_column($results, 'status'), json_encode($results));
        $this->assertSame(1, Employee::where('name', 'Gul Agha')->count());

        $now = \Morilog\Jalali\Jalalian::now();
        $payroll = $this->getJson('/api/v1/web?path=admin/payroll/generate&month='.$now->getMonth().'&year='.$now->getYear(), $this->h)->assertOk();
        $this->assertContains('Gul Agha', array_column($payroll->json('data'), 'employee_name'));

        $this->getJson('/api/v1/web?path=admin/users/data', $this->h)->assertStatus(403);
    }
}
