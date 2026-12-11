<?php

namespace Database\Seeders;

use App\Models\Setting;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\User;
use Spatie\Permission\Models\Role;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Permission;

class PermissionsSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {

        // Create roles
        $adminRole = Role::firstOrCreate(['name' => 'admin']);

        // Define modules and permissions
        $modules = [
            'dashboard' => ['view'],
            'customers' => ['view', 'create', 'update', 'delete', 'print', 'send-whatsapp'],
            'suppliers' => ['view', 'create', 'update', 'delete', 'print', 'send-whatsapp'],
            'projects' => ['view', 'create', 'update', 'delete'],
            'employees' => ['view', 'create', 'update', 'delete'],
            'employee assignments' => ['view', 'create', 'update', 'delete'],
            'assets' => ['view', 'create', 'update', 'delete'],
            'assets categories' => ['view', 'create', 'update', 'delete'],
            'sales' => ['view', 'create', 'update', 'delete'],
            'purchases' => ['view', 'create', 'update', 'delete'],
            'id cards' => ['view', 'create', 'update', 'delete'],
            'transactions' => ['view', 'create', 'update', 'delete', 'export', 'print'],
            'journal' => ['view', 'delete', 'export', 'print', 'send-whatsapp'],
            'expenses' => ['view', 'create', 'update', 'delete'],
            'reports' => ['view', 'create', 'update', 'delete'],
            'creditors' => ['view', 'create', 'update', 'delete'],
            'debtors' => ['view', 'create', 'update', 'delete'],
            'users' => ['view', 'create', 'update', 'delete'],
            'roles' => ['view', 'create', 'update', 'delete'],
            'permissions' => ['view', 'create', 'update', 'delete'],
            'currencies' => ['view', 'create', 'update', 'delete'],
            'settings' => ['view', 'update'],
            'audit logs' => ['view'],
            'profit' => ['view'],
            'attendance' => ['view'],
            'cost rate' => ['view'],
            'customers reports' => ['view'],
            'account categories' => ['view', 'create', 'update', 'delete'],
            'account sub categories' => ['view', 'create', 'update', 'delete'],
        ];

        // Create permissions per module and action
        foreach ($modules as $module => $actions) {
            foreach ($actions as $action) {
                Permission::firstOrCreate(['name' => "{$action} {$module}"]);
            }
        }

        $admin = User::updateOrCreate(
            ['username' => 'sadeqzadran'],
            [
                'id' => 1,
                'name' => 'Sadeq Zadran',
                'account_type' => 'admin',
                'created_by' => 1,
                'password' => Hash::make('Sadeq123'), // change in prod
            ]
        );

        $admin->assignRole($adminRole);
        $user = User::find(1);
        $user->syncPermissions(Permission::all());


        Setting::create([
            'company_name' => 'Sadeq Zadran Electric Company',
            'logo' => 'logo.png',
            'contact' => '+93784006200',
            'email' => 'info@fida.af',
            'address' => 'Khost, Afghanistan',
            'note_en' => 'Please check and confirm the sent balance.',
            'note_fa' => 'لطف نموده بیلانس را بررسي و از صحت آن اطمینان حاصل نمایید.',
            'note_ps' => 'مهرباني وکړئ د لېږدول شوي بیلانس د صحت په اړه خپل اطمینان حاصل کړئ.',
            'default_language' => 'en',
            'currency' => 1,
        ]);
    }
}
