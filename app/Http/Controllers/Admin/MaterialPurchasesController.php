<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\MaterialPurchase;
use App\Models\Material;
use App\Models\Account;
use App\Models\Currency;
use App\Models\Project;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Yajra\DataTables\Facades\DataTables;

class MaterialPurchasesController extends Controller
{
    public function index()
    {
        return view('admin.material_purchases.index', [
            // need currency for locking & display
            'materials'  => Material::where('is_active', 1)->with('currency')->orderBy('name')->get(),
            'accounts'   => Account::orderBy('code')->get(),
            'currencies' => Currency::orderBy('code')->get(), // not used in form anymore, but fine
            'projects'   => Project::orderBy('name')->get(),
        ]);
    }

    public function data()
    {
        $query = MaterialPurchase::with(['material', 'currency', 'vendor', 'paidFrom', 'project'])
                ->orderBy('purchase_date', 'desc');

        return DataTables::of($query)
            ->addIndexColumn()
            ->addColumn('material_name', fn($p)=> $p->material?->name ?? '-')
            ->addColumn('vendor_name', fn($p)=> $p->vendor?->name ?? '-')
            ->addColumn('paid_from_name', fn($p)=> $p->paidFrom ? "[{$p->paidFrom->code}] {$p->paidFrom->name}" : '-')
            ->addColumn('project_name', fn($p)=> $p->project?->name ?? '-')
            ->addColumn('amount', fn($p)=> number_format($p->total_cost, 2, '.', ',').' '.$p->currency->code)
            ->addColumn('actions', function ($p) {
                return "
                    <button class='btn btn-sm btn-warning btn-edit' data-id='{$p->id}'>
                        <i class=\"bi bi-pencil-square\"></i>
                    </button>

                    <button class='btn btn-sm btn-danger btn-delete' data-id='{$p->id}'>
                        <i class=\"bi bi-trash\"></i>
                    </button>
                ";
            })
            ->editColumn('purchase_date', function ($p) {
                return $p->purchase_date?->format('Y-m-d');
            })
            ->rawColumns(['actions'])
            ->make(true);
    }

    // ======================================================
    // STORE
    // ======================================================
    public function store(Request $request)
    {
        $data = $request->validate([
            'material_id'          => 'required|exists:materials,id',
            'quantity'             => 'required|numeric|min:0.01',
            'purchase_price'       => 'required|numeric|min:0',
            'sale_price'           => 'required|numeric|min:0',
            'payment_status'       => 'required|in:paid,credit',
            'vendor_account_id'    => 'required|exists:accounts,id',
            'paid_from_account_id' => 'required_if:payment_status,paid|nullable|exists:accounts,id',
            'project_id'           => 'nullable|exists:projects,id',
            'purchase_date'        => 'required|date',
            'notes'                => 'nullable|string',
        ]);

        return DB::transaction(function () use ($data) {
            // 1) lock material & force currency_id from material
            $material = Material::lockForUpdate()->findOrFail($data['material_id']);
            $data['currency_id'] = $material->currency_id;

            // 2) cost & meta
            $data['total_cost'] = $data['quantity'] * $data['purchase_price'];
            $data['created_by'] = Auth::id();

            /** @var \App\Models\MaterialPurchase $purchase */
            $purchase = MaterialPurchase::create($data);

            // 3) stock increase
            $material->available_items += $data['quantity'];
            $material->save();

            // 4) accounting entries
            $this->syncTransactionsForPurchase($purchase);

            return response()->json(['message' => 'Material purchase added successfully!']);
        });
    }

    // ======================================================
    // SHOW (for edit)
    // ======================================================
    public function show(MaterialPurchase $materialPurchase)
    {
        return response()->json($materialPurchase);
    }

    // ======================================================
    // UPDATE
    // ======================================================
    public function update(Request $request, MaterialPurchase $materialPurchase)
    {
        $data = $request->validate([
            'material_id'          => 'required|exists:materials,id',
            'quantity'             => 'required|numeric|min:0.01',
            'purchase_price'       => 'required|numeric|min:0',
            'sale_price'           => 'required|numeric|min:0',
            'payment_status'       => 'required|in:paid,credit',
            'vendor_account_id'    => 'required|exists:accounts,id',
            'paid_from_account_id' => 'required_if:payment_status,paid|nullable|exists:accounts,id',
            'project_id'           => 'nullable|exists:projects,id',
            'purchase_date'        => 'required|date',
            'notes'                => 'nullable|string',
        ]);

        return DB::transaction(function () use ($data, $materialPurchase) {
            $oldMaterialId = $materialPurchase->material_id;
            $oldQty        = $materialPurchase->quantity;

            // lock new material, force currency
            $material = Material::lockForUpdate()->findOrFail($data['material_id']);
            $data['currency_id'] = $material->currency_id;
            $data['total_cost'] = $data['quantity'] * $data['purchase_price'];

            // ===== STOCK ADJUST =====
            if ((int)$oldMaterialId !== (int)$data['material_id']) {
                // revert old material stock
                $oldMaterial = Material::lockForUpdate()->findOrFail($oldMaterialId);
                $oldMaterial->available_items = max(0, $oldMaterial->available_items - $oldQty);
                $oldMaterial->save();

                // apply new material stock
                $material->available_items += $data['quantity'];
                $material->save();
            } else {
                // same material: adjust by diff
                $diff = $data['quantity'] - $oldQty;
                if ($diff != 0) {
                    $material->available_items = max(0, $material->available_items + $diff);
                    $material->save();
                }
            }

            // update purchase
            $materialPurchase->update($data);

            // RE-SYNC transactions for this purchase
            $this->syncTransactionsForPurchase($materialPurchase);

            return response()->json(['message' => 'Material purchase updated!']);
        });
    }

    // ======================================================
    // DESTROY
    // ======================================================
    public function destroy(MaterialPurchase $materialPurchase)
    {
        return DB::transaction(function () use ($materialPurchase) {
            // revert stock
            $material = Material::lockForUpdate()->findOrFail($materialPurchase->material_id);
            $material->available_items = max(0, $material->available_items - $materialPurchase->quantity);
            $material->save();

            // delete related transactions
            DB::table('transactions')
                ->where('table_name', 'material_purchases')
                ->where('table_row_id', $materialPurchase->id)
                ->delete();

            // delete purchase
            $materialPurchase->delete();

            return response()->json(['message' => 'Material purchase deleted']);
        });
    }

    // ======================================================
    // PRIVATE: SYNC TRANSACTIONS FOR A PURCHASE
    // ======================================================
    protected function syncTransactionsForPurchase(MaterialPurchase $purchase): void
    {
        // clean existing
        DB::table('transactions')
            ->where('table_name', 'material_purchases')
            ->where('table_row_id', $purchase->id)
            ->delete();

        $amount      = $purchase->total_cost;
        $currencyId  = $purchase->currency_id;
        $vendorId    = $purchase->vendor_account_id;
        $paidFromId  = $purchase->paid_from_account_id;
        $materialId  = Account::where('account_sub_category_id', 10)->first()->id;
        $status      = $purchase->payment_status;
        $userId      = $purchase->created_by ?? Auth::id();
        $now         = now();

        if (!$vendorId) {
            // just in case, don't blow up if vendor is null
            return;
        }

        if ($status === 'credit') {
            // Only vendor credited
            DB::table('transactions')->insert([
                'table_name'       => 'material_purchases',
                'table_row_id'     => $purchase->id,
                'account_id'       => $vendorId,
                'currency_id'      => $currencyId,
                'amount'           => $amount,
                'transaction_type' => 'credit',
                'is_cash'          => false,
                'note'             => 'Material purchase (credit)',
                'status'           => 'active',
                'is_visible'       => true,
                'created_by'       => $userId,
                'created_at'       => $now,
                'updated_at'       => $now,
            ]);
            DB::table('transactions')->insert([
                'table_name'       => 'material_purchases',
                'table_row_id'     => $purchase->id,
                'account_id'       => $materialId,
                'currency_id'      => $currencyId,
                'amount'           => $amount,
                'transaction_type' => 'credit',
                'is_cash'          => false,
                'note'             => 'Material purchase (credit)',
                'status'           => 'active',
                'is_visible'       => true,
                'created_by'       => $userId,
                'created_at'       => $now,
                'updated_at'       => $now,
            ]);
        } else {
            // PAID
            if (!$paidFromId) {
                // safety guard: if missing, don't post anything
                return;
            }

            // 1) Debit paid-from account
            DB::table('transactions')->insert([
                'table_name'       => 'material_purchases',
                'table_row_id'     => $purchase->id,
                'account_id'       => $paidFromId,
                'currency_id'      => $currencyId,
                'amount'           => $amount,
                'transaction_type' => 'debit',
                'is_cash'          => false,
                'note'             => 'Material purchase paid',
                'status'           => 'active',
                'is_visible'       => true,
                'created_by'       => $userId,
                'created_at'       => $now,
                'updated_at'       => $now,
            ]);

            // 2) Vendor credited
            DB::table('transactions')->insert([
                'table_name'       => 'material_purchases',
                'table_row_id'     => $purchase->id,
                'account_id'       => $vendorId,
                'currency_id'      => $currencyId,
                'amount'           => $amount,
                'transaction_type' => 'credit',
                'is_cash'          => false,
                'note'             => 'Vendor credited (material purchase)',
                'status'           => 'active',
                'is_visible'       => true,
                'created_by'       => $userId,
                'created_at'       => $now,
                'updated_at'       => $now,
            ]);

            // 3) Vendor debited (cleared)
            DB::table('transactions')->insert([
                'table_name'       => 'material_purchases',
                'table_row_id'     => $purchase->id,
                'account_id'       => $vendorId,
                'currency_id'      => $currencyId,
                'amount'           => $amount,
                'transaction_type' => 'debit',
                'is_cash'          => false,
                'note'             => 'Vendor cleared (paid immediately)',
                'status'           => 'active',
                'is_visible'       => true,
                'created_by'       => $userId,
                'created_at'       => $now,
                'updated_at'       => $now,
            ]);

            // 4) Credit materials account
            DB::table('transactions')->insert([
                'table_name'       => 'material_purchases',
                'table_row_id'     => $purchase->id,
                'account_id'       => $materialId,
                'currency_id'      => $currencyId,
                'amount'           => $amount,
                'transaction_type' => 'credit',
                'is_cash'          => false,
                'note'             => 'Material purchase addition',
                'status'           => 'active',
                'is_visible'       => true,
                'created_by'       => $userId,
                'created_at'       => $now,
                'updated_at'       => $now,
            ]);
        }
    }
}
