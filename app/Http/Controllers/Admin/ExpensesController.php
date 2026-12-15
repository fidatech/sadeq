<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Currency;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\Transaction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Yajra\DataTables\Facades\DataTables;

class ExpensesController extends Controller
{
    // ============================================
    // INDEX
    // ============================================
    public function index()
    {
        $currencies        = Currency::orderBy('id')->get();
        $expenseCategories = ExpenseCategory::orderBy('name')->get();

        return view('admin.expenses.index', compact('currencies', 'expenseCategories'));
    }

    // ============================================
    // DATATABLE
    // ============================================
    public function data(Request $request)
    {
        $query = Expense::with(['currency', 'expenseCategory'])
            ->whereNull('project_id')
            ->orderByDesc('expense_date');

        // FILTER: date from
        if ($request->filled('date_from')) {
            $query->whereDate('expense_date', '>=', $request->date_from);
        }

        // FILTER: date to
        if ($request->filled('date_to')) {
            $query->whereDate('expense_date', '<=', $request->date_to);
        }

        // FILTER: currency
        if ($request->filled('currency_id')) {
            $query->where('currency_id', $request->currency_id);
        }

        // FILTER: status
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        // FILTER: expense type
        if ($request->filled('expense_type')) {
            $query->where('expense_type', $request->expense_type);
        }

        // FILTER: expense category
        if ($request->filled('expense_category_id')) {
            $query->where('expense_category_id', $request->expense_category_id);
        }

        return DataTables::of($query)
            ->addIndexColumn()

            ->editColumn('expense_date', function ($e) {
                return shamsi($e->expense_date);
            })

            // Type Badge + raw value
            ->addColumn('expense_type_badge', function ($e) {
                $map = [
                    'company'  => 'primary',
                    'personal' => 'info',
                    'project'  => 'warning',
                ];
                $label = ucfirst($e->expense_type);
                $class = $map[$e->expense_type] ?? 'secondary';

                return "<span class=\"badge bg-{$class}\">{$label}</span>";
            })
            ->addColumn('expense_type_value', fn($e) => $e->expense_type)

            // Category
            ->addColumn('expense_category_name', function ($e) {
                return $e->expenseCategory->name ?? '—';
            })

            // Amount
            ->addColumn(
                'amount',
                fn($e) =>
                number_format($e->amount, 2)
            )
            ->addColumn(
                'amount_raw',
                fn($e) =>
                $e->amount
            )

            // Currency
            ->addColumn(
                'currency_code',
                fn($e) =>
                $e->currency->code ?? ''
            )

            // Status badge
            ->editColumn('status', function ($e) {
                $colors = [
                    'approved'  => 'success',
                    'pending'   => 'warning',
                    'paid'      => 'primary',
                    'cancelled' => 'danger',
                ];
                $class = $colors[$e->status] ?? 'secondary';
                return '<span class="badge bg-' . $class . '">' . ucfirst($e->status) . '</span>';
            })

            // Attachment button
            ->addColumn('attachment', function ($e) {
                if (!$e->attachment_path) {
                    return '—';
                }

                $url = asset('storage/' . $e->attachment_path);

                return '<a href="' . $url . '"
                          class="btn btn-sm btn-outline-secondary" target="_blank">
                            <i class="bi bi-paperclip"></i>
                        </a>';
            })

            // Actions
            ->addColumn('actions', function ($e) {
                return '
                    <button class="btn btn-sm btn-outline-primary btn-edit" data-id="' . $e->id . '">
                        <i class="bi bi-pencil"></i>
                    </button>
                    <button class="btn btn-sm btn-outline-danger btn-delete" data-id="' . $e->id . '">
                        <i class="bi bi-trash"></i>
                    </button>
                ';
            })

            ->addColumn('attachment_url', function ($e) {
                return $e->attachment_path ? asset('storage/' . $e->attachment_path) : null;
            })

            ->rawColumns(['expense_type_badge', 'status', 'attachment', 'actions'])
            ->make(true);
    }


    // ============================================
    // STORE
    // ============================================
    public function store(Request $request)
    {
        $request->validate([
            'expense_type'        => 'required|in:company,personal,project',
            'expense_category_id' => 'nullable|exists:expense_categories,id',
            'expense_date'        => 'required|date',
            'amount'              => 'required|numeric|min:0.01',
            'description'         => 'nullable|string',
            'attachment'          => 'nullable|file|mimes:jpg,jpeg,png,pdf|max:4096',
        ]);

        // Upload attachment
        $path = null;
        if ($request->hasFile('attachment')) {
            $path = $request->file('attachment')
                ->store('attachments/expenses', 'public');
        }

        // first currency
        $currencyId = Currency::orderBy('id')->first()->id;

        // CREATE EXPENSE
        $expense = Expense::create([
            'expense_type'         => $request->expense_type,
            'expense_category_id'  => $request->expense_category_id,
            'project_id'           => null,
            'employee_id'          => null,
            'vendor_account_id'    => null,
            'paid_from_account_id' => 1,
            'currency_id'          => $currencyId,
            'amount'               => $request->amount,
            'expense_date'         => $request->expense_date,
            'description'          => $request->description,
            'attachment_path'      => $path,
            'status'               => 'approved',
            'created_by'           => Auth::id(),
        ]);

        // CREATE TRANSACTION
        $transaction = Transaction::create([
            'table_name'       => 'expenses',
            'table_row_id'     => $expense->id,
            'account_id'       => 1,
            'currency_id'      => $currencyId,
            'amount'           => $request->amount,
            'transaction_type' => 'credit',
            'note'             => 'Expense Payment',
            'status'           => 'active',
            'is_visible'       => true,
            'created_by'       => Auth::id(),
        ]);

        $expense->transaction_id = $transaction->id;
        $expense->save();

        return response()->json(['message' => 'Expense added successfully']);
    }


    // ============================================
    // UPDATE
    // ============================================
    public function update(Request $request, Expense $expense)
    {
        $request->validate([
            'expense_type'        => 'required|in:company,personal,project',
            'expense_category_id' => 'nullable|exists:expense_categories,id',
            'expense_date'        => 'required|date',
            'amount'              => 'required|numeric|min:0.01',
            'description'         => 'nullable|string',
            'attachment'          => 'nullable|file|mimes:jpg,jpeg,png,pdf|max:4096',
        ]);

        // Update attachment
        if ($request->hasFile('attachment')) {
            if ($expense->attachment_path) {
                Storage::disk('public')->delete($expense->attachment_path);
            }
            $expense->attachment_path =
                $request->file('attachment')->store('attachments/expenses', 'public');
        }

        // Update core fields
        $expense->update([
            'expense_type'        => $request->expense_type,
            'expense_category_id' => $request->expense_category_id,
            'expense_date'        => $request->expense_date,
            'amount'              => $request->amount,
            'description'         => $request->description,
        ]);

        // Sync transaction
        $transaction = Transaction::where('table_name', 'expenses')
            ->where('table_row_id', $expense->id)
            ->first();

        if ($transaction) {
            $transaction->update([
                'amount' => $request->amount,
                'note'   => 'Expense Payment (Updated)',
            ]);
        }

        return response()->json(['message' => 'Expense updated successfully']);
    }


    // ============================================
    // DELETE
    // ============================================
    public function destroy(Expense $expense)
    {
        if ($expense->attachment_path) {
            Storage::disk('public')->delete($expense->attachment_path);
        }

        if ($expense->transaction) {
            $expense->transaction->delete();
        }

        $expense->delete();

        return response()->json(['message' => 'Expense deleted successfully']);
    }
}
