<?php

namespace Database\Seeders;

use App\Models\Project;
use App\Models\User;
// use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;


class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // User::factory(10)->create();

        $this->call(AccountCategorySeeder::class);
        $this->call(AccountSubCategorySeeder::class);
        $this->call(CurrencySeeder::class);
        $this->call(AccountSeeder::class);
        $this->call(PermissionsSeeder::class);
        $this->call(TransactionsSeeder::class);
        // $this->call(ProjectSeeder::class);
        $this->call(EmployeeSeeder::class);
        $this->call(MaterialSeeder::class);
        $this->call(ExpenseCategorySeeder::class);
    }
}
