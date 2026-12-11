<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\AccountCategory;
use App\Models\AccountSubCategory;

class AccountSubCategorySeeder extends Seeder
{
    public function run()
    {
        // ===============================
        // Fetch Main Categories
        // ===============================
        $clientCategory   = AccountCategory::where('name', 'Client')->first();   // Client accounts
        $cashCategory     = AccountCategory::where('name', 'Cash')->first();     // Safe, Bank, Expenses
        $employeeCategory = AccountCategory::where('name', 'Employee')->first(); // Employee accounts

        // ===============================
        // CLIENT SUBCATEGORIES
        // ===============================
        AccountSubCategory::create([
            'name' => 'Customer',
            'account_category_id' => $clientCategory->id,
        ]);

        AccountSubCategory::create([
            'name' => 'Saraf',
            'account_category_id' => $clientCategory->id,
        ]);

        AccountSubCategory::create([
            'name' => 'Vendor',
            'account_category_id' => $clientCategory->id,
        ]);

        AccountSubCategory::create([
            'name' => 'Project Revenue',
            'account_category_id' => $clientCategory->id,
        ]);

        // ===============================
        // CASH SUBCATEGORIES (EXPENSES + SAFE)
        // ===============================
        AccountSubCategory::create([
            'name' => 'Safe',
            'account_category_id' => $cashCategory->id,
        ]);

        AccountSubCategory::create([
            'name' => 'Bank',
            'account_category_id' => $cashCategory->id,
        ]);

        AccountSubCategory::create([
            'name' => 'Company Expense',
            'account_category_id' => $cashCategory->id,
        ]);

        AccountSubCategory::create([
            'name' => 'Personal Expense',
            'account_category_id' => $cashCategory->id,
        ]);

        AccountSubCategory::create([
            'name' => 'Project Expense',
            'account_category_id' => $cashCategory->id,
        ]);

        AccountSubCategory::create([
            'name' => 'Materials & Tools',
            'account_category_id' => $cashCategory->id,
        ]);

        AccountSubCategory::create([
            'name' => 'Transportation & Fuel',
            'account_category_id' => $cashCategory->id,
        ]);

        AccountSubCategory::create([
            'name' => 'Profit Distribution',
            'account_category_id' => $cashCategory->id,
        ]);

        // ===============================
        // EMPLOYEE SUBCATEGORY
        // ===============================
        AccountSubCategory::create([
            'name' => 'Employee',
            'account_category_id' => $employeeCategory->id,
        ]);
    }
}
