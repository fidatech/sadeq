<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class MaterialSeeder extends Seeder
{
    public function run(): void
    {
        // ================================
        // 1) MATERIALS
        // ================================
        $materials = [
            [
                'name' => 'Copper Cable 2.5mm Roll',
                'unit' => 'roll',
                'purchase_price' => 4200.00,
                'sale_price'     => 4200.00 * 1.20,
                'description' => 'High-quality copper wiring for residential use.',
            ],
            [
                'name' => 'Copper Cable 4mm Roll',
                'unit' => 'roll',
                'purchase_price' => 6200.00,
                'sale_price'     => 6200.00 * 1.20,
                'description' => 'Used for heavy load appliances.',
            ],
            [
                'name' => 'PVC Pipe 25mm',
                'unit' => 'piece',
                'purchase_price' => 120.00,
                'sale_price'     => 120.00 * 1.20,
                'description' => 'Standard conduit pipe for wiring.',
            ],
            [
                'name' => 'PVC Pipe 32mm',
                'unit' => 'piece',
                'purchase_price' => 180.00,
                'sale_price'     => 180.00 * 1.20,
                'description' => 'Thicker pipe for main wiring routes.',
            ],
            [
                'name' => 'LED Panel Light 12W',
                'unit' => 'piece',
                'purchase_price' => 350.00,
                'sale_price'     => 350.00 * 1.20,
                'description' => 'Used for indoor lighting.',
            ],
            [
                'name' => 'LED Bulb 12W',
                'unit' => 'piece',
                'purchase_price' => 90.00,
                'sale_price'     => 90.00 * 1.20,
                'description' => 'Energy-efficient LED bulb.',
            ],
            [
                'name' => 'Circuit Breaker 16A',
                'unit' => 'piece',
                'purchase_price' => 280.00,
                'sale_price'     => 280.00 * 1.20,
                'description' => 'MCB for room circuits.',
            ],
            [
                'name' => 'Circuit Breaker 32A',
                'unit' => 'piece',
                'purchase_price' => 350.00,
                'sale_price'     => 350.00 * 1.20,
                'description' => 'MCB for high load connections.',
            ],
            [
                'name' => 'Switch & Socket Combo (2x2)',
                'unit' => 'piece',
                'purchase_price' => 150.00,
                'sale_price'     => 150.00 * 1.20,
                'description' => 'Standard room switch + socket.',
            ],
            [
                'name' => 'Flexible Pipe 20mm',
                'unit' => 'meter',
                'purchase_price' => 25.00,
                'sale_price'     => 25.00 * 1.20,
                'description' => 'Used for flexible wiring routes.',
            ],
        ];

        $materialIds = [];

        // foreach ($materials as $m) {
        //     $id = DB::table('materials')->insertGetId([
        //         'name'            => $m['name'],
        //         'unit'            => $m['unit'],
        //         'purchase_price'  => $m['purchase_price'],
        //         'sale_price'      => $m['sale_price'],
        //         'currency_id'     => 1,
        //         'available_items' => 0, // initial stock
        //         'description'     => $m['description'],
        //         'is_active'       => true,
        //         'created_at'      => now(),
        //         'updated_at'      => now(),
        //     ]);

        //     $materialIds[] = $id;
        // }

        // ================================
        // 2) MATERIAL PURCHASES
        // ================================
        $purchases = [
            // [materialIndex, qty, purchase_price, date, notes]
            [0, 2, 4200.00, '2024-02-15', 'Purchased for house wiring project'],
            [1, 1, 6200.00, '2024-02-18', '4mm wire for heavy load lines'],
            [2, 25, 110.00, '2024-02-20', 'PVC pipe for concealed wiring'],
            [2, 40, 118.00, '2024-03-01', 'Extra pipes for new rooms'],
            [3, 15, 170.00, '2024-03-05', 'Main route conduit purchase'],
            [4, 8, 330.00, '2024-03-08', 'LED panels for new office'],
            [5, 20, 85.00, '2024-03-12', 'LED bulbs for customer house'],
            [6, 10, 270.00, '2024-03-15', 'Circuit breakers 16A stock refill'],
            [7, 5, 340.00, '2024-03-18', '32A breakers for main board'],
            [8, 25, 140.00, '2024-03-22', 'Switch/socket combos'],
            [9, 100, 22.00, '2024-03-25', 'Flexible pipe purchase'],
            [0, 1, 4300.00, '2024-04-01', 'Wire price increased slightly'],
            [4, 6, 345.00, '2024-04-03', 'LED panels for lighting upgrade'],
            [6, 12, 275.00, '2024-04-05', '16A breakers new batch'],
            [9, 200, 24.00, '2024-04-07', 'Flexible pipe wholesale purchase'],
        ];

        // foreach ($purchases as $p) {
        //     [$materialIndex, $qty, $purchasePrice, $date, $notes] = $p;

        //     // Create purchase entry
        //     $purchaseId = DB::table('material_purchases')->insertGetId([
        //         'material_id'      => $materialIds[$materialIndex],
        //         'quantity'         => $qty,
        //         'purchase_price'   => $purchasePrice,
        //         'sale_price'       => $purchasePrice * 1.20,
        //         'total_cost'       => $qty * $purchasePrice,
        //         'currency_id'      => 1,
        //         'vendor_account_id' => 1,
        //         'paid_from_account_id' => 1,
        //         'project_id'       => null,
        //         'purchase_date'    => $date,
        //         'notes'            => $notes,
        //         'expense_id'       => null,
        //         'created_by'       => 1,
        //         'created_at'       => now(),
        //         'updated_at'       => now(),
        //     ]);

        //     // Update stock
        //     DB::table('materials')->where('id', $materialIds[$materialIndex])
        //         ->increment('available_items', $qty);

        //     // ================================
        //     // 3) AUTO TRANSACTION FOR PURCHASE
        //     // ================================
        //     DB::table('transactions')->insert([
        //         'table_name'       => 'material_purchases',
        //         'table_row_id'     => $purchaseId,
        //         'account_id'       => 1,
        //         'currency_id'      => 1,
        //         'amount'           => $qty * $purchasePrice,
        //         'transaction_type' => 'debit',
        //         'is_cash'          => false,
        //         'note'             => 'Material Purchase (Auto-created)',
        //         'status'           => 'active',
        //         'is_visible'       => true,
        //         'created_by'       => 1,
        //         'created_at'       => now(),
        //         'updated_at'       => now(),
        //     ]);
        //     DB::table('transactions')->insert([
        //         'table_name'       => 'material_purchases',
        //         'table_row_id'     => $purchaseId,
        //         'account_id'       => 2,
        //         'currency_id'      => 1,
        //         'amount'           => $qty * $purchasePrice,
        //         'transaction_type' => 'credit',
        //         'is_cash'          => false,
        //         'note'             => 'Material Purchase (Auto-created)',
        //         'status'           => 'active',
        //         'is_visible'       => true,
        //         'created_by'       => 1,
        //         'created_at'       => now(),
        //         'updated_at'       => now(),
        //     ]);
        // }
    }
}
