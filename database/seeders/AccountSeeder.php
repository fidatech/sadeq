<?php

namespace Database\Seeders;

use App\Models\Account;
use App\Models\AccountCategory;
use App\Models\AccountSubCategory;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class AccountSeeder extends Seeder
{
    public function run(): void
    {
        $names = [
            'Muhammad',
            'Abdullah',
            'Ali',
            'Omar',
            'Uthman',
            'Abu Bakr',
            'Hamza',
            'Hassan',
            'Hussein',
            'Ahmad'
        ];

        $types = [
            'customer' => ['prefix' => '#', 'start' => 100, 'count' => 1, 'sub_category' => 'Customer'],
            'saraf' => ['prefix' => 'SA', 'start' => 100, 'count' => 1, 'sub_category' => 'Sarafi'],
            'bank' => ['prefix' => 'BA', 'start' => 100, 'count' => 1, 'sub_category' => 'Bank'],
            'cash' => ['prefix' => 'EX', 'start' => 100, 'count' => 1, 'sub_category' => 'Daily Expense'],
            'employee' => ['prefix' => 'EM', 'start' => 100, 'count' => 1, 'sub_category' => 'Employee'],
        ];

        // Loop through each account type and seed the data
        $index = 0;

        $cashAccountCode = $this->generateUniqueCode('CASH');
        Account::create([
            'name' => 'Main Cash',
            'code' => $cashAccountCode, // Use the unique code here
            'contact' => '0',
            'address' => 'Khost, Afghanistan',
            'company' => null,
            'account_sub_category_id' => AccountSubCategory::where('name', 'Safe')->first()->id, // Example subcategory
            'is_active' => true,
            'created_by' => 1,
            'is_safe' => true,
            'bi_icon' => 'bi-cash', // Bootstrap icon for cash
            'bi_icon_color' => 'success', // Example color
            'profile_bg' => '#ffffff', // Background color
        ]);

        Account::create([
            'name' => 'Purchases',
            'code' => 'PUR100', // Use the unique code here
            'contact' => '0',
            'address' => 'Khost, Afghanistan',
            'company' => null,
            'account_sub_category_id' => AccountSubCategory::where('id', 10)->first()->id,
            'is_active' => true,
            'created_by' => 1,
            'is_safe' => true,
            'bi_icon' => 'bi-cash', // Bootstrap icon for cash
            'bi_icon_color' => 'success', // Example color
            'profile_bg' => '#ffffff', // Background color
        ]);


        Account::create([
            'name' => 'Supplier #1',
            'code' => '#SUP1',
            'contact' => '+93789789789',
            'address' => 'Kabul, Afghanistan',
            'company' => null,
            'account_sub_category_id' => 3,
            'is_active' => true,
            'created_by' => 1,
            'is_safe' => true,
            'bi_icon' => 'bi-cash',
            'bi_icon_color' => 'success',
            'profile_bg' => '#ffffff',
        ]);

    }

    /**
     * Generate a unique code for the given prefix.
     *
     * @param string $prefix
     * @return string
     */
    private function generateUniqueCode($prefix)
    {
        // Find the highest code with the given prefix
        $maxCode = Account::where('code', 'LIKE', $prefix . '%')
            ->orderBy('code', 'desc')
            ->pluck('code')
            ->first();

        // Extract the numerical part of the code and increment it
        if ($maxCode) {
            $numericPart = (int) str_replace($prefix, '', $maxCode);
            $newNumericPart = $numericPart + 1;
            $newCode = $prefix . $newNumericPart;
        } else {
            // If no such code exists, start with the first number (100)
            $newCode = $prefix . '100';
        }

        return $newCode;
    }
}
