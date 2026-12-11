<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Currency;
use App\Models\Material;
use Illuminate\Http\Request;
use Yajra\DataTables\Facades\DataTables;

class MaterialsController extends Controller
{
    // ======================================================
    // INDEX PAGE
    // ======================================================
    public function index()
    {
        $currencies = Currency::all();
        return view('admin.materials.index', compact('currencies'));
    }

    // ======================================================
    // DATATABLE DATA
    // ======================================================
    public function data()
    {
        $query = Material::query()->orderBy('name');

        return DataTables::of($query)
            ->addIndexColumn()
            ->addColumn('status_badge', function ($m) {
                return $m->is_active
                    ? '<span class="badge bg-success">Active</span>'
                    : '<span class="badge bg-secondary">Inactive</span>';
            })
            ->addColumn('available_items', fn($m) => number_format($m->available_items, 2))
            ->addColumn('purchase_price', fn($m) => number_format($m->purchase_price, 2))
            ->addColumn('sale_price', fn($m) => number_format($m->sale_price, 2))
            ->addColumn('currency', function ($m) {
                return $m->currency ? $m->currency->code : '-';
            })
            ->addColumn('actions', function ($m) {
                return view('admin.materials.partials.actions', ['id' => $m->id])->render();
            })
            ->rawColumns(['actions', 'status_badge'])
            ->make(true);
    }

    // ======================================================
    // STORE MATERIAL
    // ======================================================
    public function store(Request $request)
    {
        $data = $request->validate([
            'name'           => 'required|string|max:255',
            'unit'           => 'nullable|string|max:50',
            'purchase_price' => 'required|numeric|min:0',
            'sale_price'     => 'required|numeric|min:0',
            'currency_id'    => 'required|exists:currencies,id',
            'description'    => 'nullable|string',
            'is_active'      => 'boolean',
        ]);

        // checkbox
        $data['is_active'] = $request->boolean('is_active');
        // initial stock always 0 at creation; will be updated via purchases
        $data['available_items'] = 0;

        Material::create($data);

        return response()->json(['message' => 'Material added successfully!']);
    }

    // ======================================================
    // SHOW MATERIAL (for edit)
    // ======================================================
    public function show(Material $material)
    {
        return response()->json($material);
    }

    // ======================================================
    // UPDATE MATERIAL
    // ======================================================
    public function update(Request $request, Material $material)
    {
        $data = $request->validate([
            'name'           => 'required|string|max:255',
            'unit'           => 'nullable|string|max:50',
            'purchase_price' => 'required|numeric|min:0',
            'sale_price'     => 'required|numeric|min:0',
            'currency_id'    => 'required|exists:currencies,id',
            'description'    => 'nullable|string',
            'is_active'      => 'boolean',
        ]);

        $data['is_active'] = $request->boolean('is_active');

        $material->update($data);

        return response()->json(['message' => 'Material updated!']);
    }

    // ======================================================
    // DELETE MATERIAL
    // ======================================================
    public function destroy(Material $material)
    {
        $material->delete();

        return response()->json(['message' => 'Material deleted successfully!']);
    }
}
