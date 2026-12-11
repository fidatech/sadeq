<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ExpenseCategory;
use Illuminate\Http\Request;
use Yajra\DataTables\Facades\DataTables;

class ExpenseCategoryController extends Controller
{
    public function index()
    {
        return view('admin.expense-categories.index');
    }

    public function data()
    {
        return DataTables::of(ExpenseCategory::query())
            ->addIndexColumn()
            ->addColumn('actions', function($cat) {
                return '
                    <button class="btn btn-sm btn-outline-warning edit-btn"
                        data-id="'.$cat->id.'"
                        data-name="'.$cat->name.'"
                        data-description="'.$cat->description.'">
                        <i class="bi bi-pencil"></i>
                    </button>
                    <button class="btn btn-sm btn-outline-danger delete-btn" data-id="'.$cat->id.'">
                        <i class="bi bi-trash"></i>
                    </button>
                ';
            })
            ->rawColumns(['actions'])
            ->make(true);
    }

    public function store(Request $request)
    {
        $request->validate([
            'name'        => 'required|string|unique:expense_categories,name',
            'description' => 'nullable|string',
        ]);

        ExpenseCategory::create($request->only('name', 'description'));

        return response()->json(['message' => 'Category created successfully']);
    }

    public function update(Request $request, ExpenseCategory $expenseCategory)
    {
        $request->validate([
            'name'        => 'required|string|unique:expense_categories,name,' . $expenseCategory->id,
            'description' => 'nullable|string',
        ]);

        $expenseCategory->update($request->only('name', 'description'));

        return response()->json(['message' => 'Category updated successfully']);
    }

    public function destroy(ExpenseCategory $expenseCategory)
    {
        $expenseCategory->delete();

        return response()->json(['message' => 'Category deleted successfully']);
    }
}
