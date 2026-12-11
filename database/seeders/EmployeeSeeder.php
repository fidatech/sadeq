<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class EmployeeSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // ================================
        // 1) Insert Employee Accounts
        // ================================
        $employeeAccounts = [
            ['name' => 'Ahmadullah Rahmani', 'contact' => '0798123456'],
            ['name' => 'Zabih Khan',          'contact' => '0789456123'],
            ['name' => 'Feroz Ahmad',         'contact' => '0797448899'],
            ['name' => 'Mohammad Qahir',      'contact' => '0776324598'],
            ['name' => 'Najeebullah Noor',    'contact' => '0700123456'],
            ['name' => 'Sami Gul',            'contact' => '0788233344'],
            ['name' => 'Rahimullah',          'contact' => '0797778888'],
            ['name' => 'Mohammad Mir',        'contact' => '0789001122'],
            ['name' => 'Gulzada',             'contact' => '0770011223'],
            ['name' => 'Farid Ahmad',         'contact' => '0795566778'],
        ];

        $accountIds = [];

        foreach ($employeeAccounts as $index => $emp) {
            $id = DB::table('accounts')->insertGetId([
                'name' => $emp['name'],
                'code' => 'EMP-' . str_pad($index + 1, 3, '0', STR_PAD_LEFT), // EMP-001, EMP-002, ...
                'contact' => $emp['contact'],
                'address' => null,
                'company' => null,
                'account_sub_category_id' => 13,  // Employees
                'is_active' => true,
                'bi_icon' => 'bi-person-badge',
                'bi_icon_color' => '#0d6efd',
                'profile_bg' => null,
                'is_safe' => false,
                'created_by' => 1,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $accountIds[] = $id;
        }

        // ================================
        // 2) Insert Employees
        // ================================
        $employees = [
            [
                'name' => 'Ahmadullah Rahmani',
                'phone' => '0798123456',
                'position' => 'Site Engineer',
                'salary_type' => 'monthly',
                'daily_wage' => null,
                'monthly_salary' => 45000.00,
                'joining_date' => '2023-03-15',
                'notes' => 'Responsible for daily site supervision.',
            ],
            [
                'name' => 'Zabih Khan',
                'phone' => '0789456123',
                'position' => 'Labor (Mason)',
                'salary_type' => 'daily',
                'daily_wage' => 800.00,
                'monthly_salary' => null,
                'joining_date' => '2024-01-10',
                'notes' => 'Skilled mason working on block and plaster.',
            ],
            [
                'name' => 'Feroz Ahmad',
                'phone' => '0797448899',
                'position' => 'Labor (Helper)',
                'salary_type' => 'daily',
                'daily_wage' => 500.00,
                'monthly_salary' => null,
                'joining_date' => '2024-02-05',
                'notes' => 'General site assistant.',
            ],
            [
                'name' => 'Mohammad Qahir',
                'phone' => '0776324598',
                'position' => 'Electrician',
                'salary_type' => 'monthly',
                'daily_wage' => null,
                'monthly_salary' => 38000.00,
                'joining_date' => '2023-11-01',
                'notes' => 'Handles wiring, installation, and generators.',
            ],
            [
                'name' => 'Najeebullah Noor',
                'phone' => '0700123456',
                'position' => 'Plumber',
                'salary_type' => 'monthly',
                'daily_wage' => null,
                'monthly_salary' => 32000.00,
                'joining_date' => '2024-03-12',
                'notes' => 'Responsible for water lines and fixtures.',
            ],
            [
                'name' => 'Sami Gul',
                'phone' => '0788233344',
                'position' => 'Security Guard',
                'salary_type' => 'monthly',
                'daily_wage' => null,
                'monthly_salary' => 22000.00,
                'joining_date' => '2023-10-20',
                'notes' => 'Day shift guard at main gate.',
            ],
            [
                'name' => 'Rahimullah',
                'phone' => '0797778888',
                'position' => 'Cook',
                'salary_type' => 'monthly',
                'daily_wage' => null,
                'monthly_salary' => 18000.00,
                'joining_date' => '2023-12-01',
                'notes' => 'Prepares meals for site workers.',
            ],
            [
                'name' => 'Mohammad Mir',
                'phone' => '0789001122',
                'position' => 'Driver',
                'salary_type' => 'monthly',
                'daily_wage' => null,
                'monthly_salary' => 30000.00,
                'joining_date' => '2024-02-01',
                'notes' => 'Handles transportation and deliveries.',
            ],
            [
                'name' => 'Gulzada',
                'phone' => '0770011223',
                'position' => 'Labor (Painter)',
                'salary_type' => 'daily',
                'daily_wage' => 750.00,
                'monthly_salary' => null,
                'joining_date' => '2023-09-25',
                'notes' => 'Handles paint preparation and finishing.',
            ],
            [
                'name' => 'Farid Ahmad',
                'phone' => '0795566778',
                'position' => 'Accountant',
                'salary_type' => 'monthly',
                'daily_wage' => null,
                'monthly_salary' => 55000.00,
                'joining_date' => '2023-04-05',
                'notes' => 'Manages payroll and ERP entries.',
            ],
        ];

        // foreach ($employees as $i => $emp) {
        //     DB::table('employees')->insert([
        //         'name'              => $emp['name'],
        //         'phone'             => $emp['phone'],
        //         'position'          => $emp['position'],
        //         'salary_type'       => $emp['salary_type'],
        //         'daily_wage'        => $emp['daily_wage'],
        //         'monthly_salary'    => $emp['monthly_salary'],
        //         'joining_date'      => $emp['joining_date'],
        //         'account_id'        => $accountIds[$i],
        //         'is_active'         => true,
        //         'notes'             => $emp['notes'],
        //         'created_at'        => now(),
        //         'updated_at'        => now(),
        //     ]);
        // }
    }
}
