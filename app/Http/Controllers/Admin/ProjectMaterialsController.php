<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Account;
use App\Models\Project;
use App\Models\ProjectMaterial;
use App\Models\Material;
use App\Models\MaterialPurchase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Yajra\DataTables\Facades\DataTables;

class ProjectMaterialsController extends Controller
{
    // =========================================
    // DATA FOR DATATABLE (per project)
    // =========================================
    public function data(Project $project)
    {
        $query = ProjectMaterial::with(['material', 'currency', 'materialPurchase'])
            ->where('project_id', $project->id)
            ->orderByDesc('id');

        return DataTables::of($query)
            ->addIndexColumn()
            ->addColumn('material_name', fn($pm) => $pm->material?->name ?? '-')
            ->addColumn('qty', fn($pm) => number_format($pm->quantity, 2))
            ->addColumn(
                'unit_price',
                fn($pm) =>
                number_format($pm->unit_price, 2) . ' ' . ($pm->currency->code ?? '')
            )
            ->addColumn(
                'total_cost',
                fn($pm) =>
                number_format($pm->total_cost, 2) . ' ' . ($pm->currency->code ?? '')
            )
            ->addColumn('purchase_source', function ($pm) {
                if ($pm->materialPurchase) {
                    return 'Purchase #' . $pm->materialPurchase->id;
                }
                return 'Manual';
            })
            ->addColumn('purchased_at', function ($pm) {
                if ($pm->materialPurchase && $pm->materialPurchase->purchase_date) {
                    return $pm->materialPurchase->purchase_date->format('Y-m-d');
                }
                return $pm->created_at?->format('Y-m-d') ?? '-';
            })
            ->addColumn('actions', function ($pm) {
                return '
                    <div class="d-flex gap-1">
                        <button class="btn btn-sm btn-warning btn-edit-material"
                                data-id="' . $pm->id . '">
                            <i class="bi bi-pencil-square"></i>
                        </button>
                        <button class="btn btn-sm btn-danger btn-delete-material"
                                data-id="' . $pm->id . '">
                            <i class="bi bi-trash"></i>
                        </button>
                    </div>
                ';
            })
            ->rawColumns(['actions'])
            ->make(true);
    }

    // =========================================
    // STORE NEW MATERIAL USAGE
    // =========================================
    public function store(Request $request, Project $project)
    {
        $data = $request->validate([
            'material_id' => ['required', 'exists:materials,id'],
            'quantity'    => ['required', 'numeric', 'min:0.01'],
        ]);

        return DB::transaction(function () use ($data, $project) {
            $material = Material::lockForUpdate()->findOrFail($data['material_id']);

            // Latest purchase for that material
            $purchase = MaterialPurchase::where('material_id', $material->id)
                ->orderByDesc('purchase_date')
                ->orderByDesc('id')
                ->first();

            if (!$purchase) {
                return response()->json([
                    'message' => 'No purchase record found for this material.',
                ], 422);
            }

            $available = (float) ($material->available_items ?? 0);
            $qty       = (float) $data['quantity'];

            if ($qty > $available) {
                return response()->json([
                    'message' => 'Not enough stock available. Available: ' . $available,
                ], 422);
            }

            $unitPrice = (float) $purchase->purchase_price;
            $currencyId = $purchase->currency_id;
            $totalCost = $qty * $unitPrice;

            // Create project material record
            $pm = ProjectMaterial::create([
                'project_id'          => $project->id,
                'material_id'         => $material->id,
                'material_purchase_id' => $purchase->id,
                'quantity'            => $qty,
                'unit_price'          => $unitPrice,
                'currency_id'         => $currencyId,
                'total_cost'          => $totalCost,
                'created_by'          => Auth::user()->id,
            ]);

            // Reduce stock
            $material->available_items = max(0, $available - $qty);
            $material->save();

            // ==============================
            // TRANSACTION: Debit material usage
            // ==============================
            $materialAccountId = Account::where('account_sub_category_id', 10)->value('id');

            DB::table('transactions')->insert([
                'table_name'       => 'project_materials',
                'table_row_id'     => $pm->id,
                'account_id'       => $materialAccountId,
                'currency_id'      => $currencyId,
                'amount'           => $totalCost,
                'transaction_type' => 'debit',
                'is_cash'          => false,
                'note'             => 'Material used in project',
                'status'           => 'active',
                'is_visible'       => true,
                'created_by'       => Auth::id(),
                'created_at'       => now(),
                'updated_at'       => now(),
            ]);


            // Update project totals (+=)
            $project->total_expenses = (float) $project->total_expenses + $totalCost;
            $project->total_profit   = (float) $project->contract_amount - (float) $project->total_expenses;
            $project->save();

            return response()->json([
                'message' => 'Material usage added successfully.',
                'data'    => $pm,
            ]);
        });
    }

    // =========================================
    // SHOW (for edit)
    // =========================================
    public function show(ProjectMaterial $projectMaterial)
    {
        // return basic fields used in form
        return response()->json([
            'id'          => $projectMaterial->id,
            'material_id' => $projectMaterial->material_id,
            'quantity'    => $projectMaterial->quantity,
            'unit_price'  => $projectMaterial->unit_price,
            'currency_id' => $projectMaterial->currency_id,
            'total_cost'  => $projectMaterial->total_cost,
        ]);
    }

    // =========================================
    // UPDATE MATERIAL USAGE
    // =========================================
    public function update(Request $request, ProjectMaterial $projectMaterial)
    {
        $data = $request->validate([
            'material_id' => ['required', 'exists:materials,id'],
            'quantity'    => ['required', 'numeric', 'min:0.01'],
        ]);

        return DB::transaction(function () use ($data, $projectMaterial) {
            $oldMaterialId = $projectMaterial->material_id;
            $oldQty        = (float) $projectMaterial->quantity;
            $oldTotal      = (float) $projectMaterial->total_cost;

            $newMaterialId = (int) $data['material_id'];
            $newQty        = (float) $data['quantity'];

            $project = $projectMaterial->project()->lockForUpdate()->first();

            // If material changed → return old qty to old material, consume from new material
            if ($newMaterialId !== $oldMaterialId) {

                // Old material: return old qty
                $oldMaterial = Material::lockForUpdate()->findOrFail($oldMaterialId);
                $oldMaterial->available_items = (float) $oldMaterial->available_items + $oldQty;
                $oldMaterial->save();

                // New material: consume new qty
                $newMaterial = Material::lockForUpdate()->findOrFail($newMaterialId);
                $available   = (float) $newMaterial->available_items;

                if ($newQty > $available) {
                    return response()->json([
                        'message' => 'Not enough stock available for the selected material. Available: ' . $available,
                    ], 422);
                }

                // Latest purchase for NEW material
                $purchase = MaterialPurchase::where('material_id', $newMaterial->id)
                    ->orderByDesc('purchase_date')
                    ->orderByDesc('id')
                    ->first();

                if (!$purchase) {
                    return response()->json([
                        'message' => 'No purchase record found for the selected material.',
                    ], 422);
                }

                $unitPrice  = (float) $purchase->purchase_price;
                $currencyId = $purchase->currency_id;
                $totalCost  = $newQty * $unitPrice;

                $newMaterial->available_items = max(0, $available - $newQty);
                $newMaterial->save();

                // Update record
                $projectMaterial->update([
                    'material_id'          => $newMaterialId,
                    'material_purchase_id' => $purchase->id,
                    'quantity'             => $newQty,
                    'unit_price'           => $unitPrice,
                    'currency_id'          => $currencyId,
                    'total_cost'           => $totalCost,
                ]);
            } else {
                // Same material → adjust difference
                $material = Material::lockForUpdate()->findOrFail($oldMaterialId);
                $available = (float) $material->available_items;
                $diff = $newQty - $oldQty;

                if ($diff > 0 && $diff > $available) {
                    return response()->json([
                        'message' => 'Not enough stock available. Additional required: ' . $diff . ', Available: ' . $available,
                    ], 422);
                }

                // Stock adjust
                $material->available_items = (float) $material->available_items - $diff; // diff can be negative
                if ($material->available_items < 0) {
                    $material->available_items = 0;
                }
                $material->save();

                // Keep same purchase and price
                $unitPrice  = (float) $projectMaterial->unit_price;
                $currencyId = $projectMaterial->currency_id;
                $totalCost  = $newQty * $unitPrice;

                $projectMaterial->update([
                    'material_id' => $newMaterialId,
                    'quantity'    => $newQty,
                    'unit_price'  => $unitPrice,
                    'currency_id' => $currencyId,
                    'total_cost'  => $totalCost,
                ]);
            }

            // Update project totals with delta
            $delta = $totalCost - $oldTotal;
            $project->total_expenses = (float) $project->total_expenses + $delta;
            $project->total_profit   = (float) $project->contract_amount - (float) $project->total_expenses;
            $project->save();

            // ==============================
            // Reverse old transaction
            // ==============================
            DB::table('transactions')
                ->where('table_name', 'project_materials')
                ->where('table_row_id', $projectMaterial->id)
                ->delete();

            // ==============================
            // Create new updated transaction (debit)
            // ==============================
            $materialAccountId = Account::where('account_sub_category_id', 10)->value('id');

            DB::table('transactions')->insert([
                'table_name'       => 'project_materials',
                'table_row_id'     => $projectMaterial->id,
                'account_id'       => $materialAccountId,
                'currency_id'      => $currencyId,
                'amount'           => $totalCost,
                'transaction_type' => 'debit',
                'is_cash'          => false,
                'note'             => 'Material usage updated',
                'status'           => 'active',
                'is_visible'       => true,
                'created_by'       => Auth::id(),
                'created_at'       => now(),
                'updated_at'       => now(),
            ]);


            return response()->json([
                'message' => 'Material usage updated successfully.',
            ]);
        });
    }

    // =========================================
    // DELETE MATERIAL USAGE
    // =========================================
    public function destroy(ProjectMaterial $projectMaterial)
    {
        return DB::transaction(function () use ($projectMaterial) {
            $project = $projectMaterial->project()->lockForUpdate()->first();
            $material = Material::lockForUpdate()->findOrFail($projectMaterial->material_id);

            $qty = (float) $projectMaterial->quantity;
            $totalCost = (float) $projectMaterial->total_cost;

            // Return stock
            $material->available_items = (float) $material->available_items + $qty;
            $material->save();

            // Adjust project totals
            $project->total_expenses = max(0, (float) $project->total_expenses - $totalCost);
            $project->total_profit   = (float) $project->contract_amount - (float) $project->total_expenses;
            $project->save();

            // ==============================
            // Delete transaction for this material usage
            // ==============================
            DB::table('transactions')
                ->where('table_name', 'project_materials')
                ->where('table_row_id', $projectMaterial->id)
                ->delete();

            $projectMaterial->delete();

            return response()->json([
                'message' => 'Material usage deleted successfully.',
            ]);
        });
    }

    // =========================================
    // MATERIAL INFO FOR MODAL (stock + latest price)
    // =========================================
    public function materialInfo(Material $material)
    {
        $latestPurchase = MaterialPurchase::where('material_id', $material->id)
            ->orderByDesc('purchase_date')
            ->orderByDesc('id')
            ->first();

        return response()->json([
            'stock'           => (float) ($material->available_items ?? 0),
            'latest_purchase' => $latestPurchase ? [
                'id'           => $latestPurchase->id,
                'unit_price'   => (float) $latestPurchase->purchase_price,
                'currency_id'  => $latestPurchase->currency_id,
                'currency_code' => $latestPurchase->currency->code ?? null,
            ] : null,
        ]);
    }

    // =========================================
    // REPORT INDEX PAGE
    // =========================================
    public function reportIndex()
    {
        return view('admin.projects.materials.report', [
            'projects' => Project::orderBy('name')->get(),
        ]);
    }

    // =========================================
    // REPORT DATATABLE (ALL PROJECTS OR ONE)
    // =========================================
    public function reportData(Request $request)
    {
        $query = ProjectMaterial::with(['project', 'material', 'currency', 'materialPurchase'])
            ->orderByDesc('id');

        if ($request->project_id !== 'all') {
            $query->where('project_id', $request->project_id);
        }

        return DataTables::of($query)
            ->addIndexColumn()
            ->addColumn(
                'project',
                fn($pm) =>
                $pm->project ? "{$pm->project->name}" : '-'
            )
            ->addColumn('material_name', fn($pm) => $pm->material?->name ?? '-')
            ->addColumn('qty', fn($pm) => number_format($pm->quantity, 2))
            ->addColumn(
                'unit_price',
                fn($pm) =>
                number_format($pm->unit_price, 2) . ' ' . ($pm->currency->code ?? '')
            )
            ->addColumn(
                'total_cost',
                fn($pm) =>
                number_format($pm->total_cost, 2) . ' ' . ($pm->currency->code ?? '')
            )
            ->addColumn('purchased_at', function ($pm) {
                if ($pm->materialPurchase && $pm->materialPurchase->purchase_date) {
                    return $pm->materialPurchase->purchase_date->format('Y-m-d');
                }
                return $pm->created_at?->format('Y-m-d') ?? '-';
            })
            ->make(true);
    }

    // =========================================
    // SUMMARY PER CURRENCY (ALL PROJECTS OR ONE)
    // =========================================
    public function reportSummary(Request $request)
    {
        $query = ProjectMaterial::selectRaw('currency_id, SUM(total_cost) as total')
            ->with('currency')
            ->groupBy('currency_id');

        if ($request->project_id !== 'all') {
            $query->where('project_id', $request->project_id);
        }

        return response()->json($query->get());
    }
}
