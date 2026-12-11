<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ProjectSeeder extends Seeder
{
    public function run(): void
    {
        // ===========================
        // 1) Create Client Accounts
        // ===========================
        $subCat = 1;

        $clients = [
            ['name' => 'Koovex Client'],
            ['name' => 'Rest Developments Client'],
            ['name' => 'Tameer Construction Client'],
            ['name' => 'AWT Client'],
            ['name' => 'Smart Clinic Client'],
        ];

        $clientIds = [];

        foreach ($clients as $i => $c) {
            $clientIds[] = DB::table('accounts')->insertGetId([
                'name'                     => $c['name'],
                'code'                     => 'CLT-' . str_pad($i + 1, 3, '0', STR_PAD_LEFT),
                'contact'                  => null,
                'address'                  => null,
                'company'                  => null,
                'account_sub_category_id'  => $subCat,
                'is_active'                => true,
                'is_safe'                  => false,
                'bi_icon'                  => 'bi-person',
                'bi_icon_color'            => 'primary',
                'created_by'               => 1,
                'created_at'               => now(),
                'updated_at'               => now(),
            ]);
        }

        // ===========================
        // 2) Insert Projects + Transactions
        // ===========================
        $projects = [
            [
                'name' => 'Koovex Luxury Tower – Phase 1',
                'code' => 'KVT-P1',
                'client_account_id' => $clientIds[0],
                'start_date' => '2024-02-15',
                'end_date'   => '2025-08-30',
                'status' => 'in_progress',
                'currency_id' => 1,
                'contract_amount' => 1250000.00,
                'description' => 'High–end residential tower construction in Kabul with premium finishing and modern architecture.',
            ],
            [
                'name' => 'Rest Developments – Park Residences',
                'code' => 'RDP-PR',
                'client_account_id' => $clientIds[1],
                'start_date' => '2023-11-01',
                'end_date' => null,
                'status' => 'in_progress',
                'currency_id' => 1,
                'contract_amount' => 870000.00,
                'description' => 'Mid–rise apartment complex project including elevators, gardens, and security setup.',
            ],
            [
                'name' => 'Tameer Construction – Warehouse Complex',
                'code' => 'TAM-WC',
                'client_account_id' => $clientIds[2],
                'start_date' => '2024-05-20',
                'end_date' => null,
                'status' => 'pending',
                'currency_id' => 1,
                'contract_amount' => 4300000.00,
                'description' => 'Multi–unit warehouse for cross–border goods storage.',
            ],
            [
                'name' => 'Afghan Women Training Center Renovation',
                'code' => 'AWT-REN',
                'client_account_id' => $clientIds[3],
                'start_date' => '2023-06-10',
                'end_date' => '2024-01-12',
                'status' => 'completed',
                'currency_id' => 1,
                'contract_amount' => 5200000.00,
                'description' => 'Renovation for NGO-funded women’s development center.',
            ],
            [
                'name' => 'Smart Clinic – Gyno Hospital Expansion',
                'code' => 'SC-GH',
                'client_account_id' => $clientIds[4],
                'start_date' => '2024-01-05',
                'end_date' => null,
                'status' => 'in_progress',
                'currency_id' => 1,
                'contract_amount' => 265000.00,
                'description' => 'Expansion of the gynecology clinic including new operation room and pharmacy.',
            ],
        ];

        foreach ($projects as $p) {

            // Insert Project
            $projectId = DB::table('projects')->insertGetId([
                'name'             => $p['name'],
                'code'             => $p['code'],
                'client_account_id'=> $p['client_account_id'],
                'start_date'       => $p['start_date'],
                'end_date'         => $p['end_date'],
                'status'           => $p['status'],
                'currency_id'      => $p['currency_id'],
                'contract_amount'  => $p['contract_amount'],
                'total_expenses'   => 0,
                'total_profit'     => $p['contract_amount'],
                'description'      => $p['description'],
                'created_by'       => 1,
                'created_at'       => now(),
                'updated_at'       => now(),
            ]);

            // ==============================
            // INSERT CONTRACT_AMOUNT TRANSACTION
            // ==============================
            DB::table('transactions')->insert([
                'table_name'       => 'projects',
                'table_row_id'     => $projectId,
                'account_id'       => $p['client_account_id'],
                'currency_id'      => $p['currency_id'],
                'amount'           => $p['contract_amount'],
                'transaction_type'        => 'debit',
                'note'             => 'Project Contract Amount (Auto-created)',
                'status'           => 'active',
                'is_visible'       => true,
                'created_by'       => 1,
                'created_at'       => now(),
                'updated_at'       => now(),
            ]);
        }
    }
}
