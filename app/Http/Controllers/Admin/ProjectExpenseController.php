<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Project;
use App\Models\Expense;
use App\Services\TransactionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Yajra\DataTables\DataTables;

class ProjectExpenseController extends Controller
{
    // ================================
    // DATATABLE
    // ================================
    public function data(Project $project)
    {
        $query = Expense::with(['paidFromAccount', 'currency'])
            ->where('expense_type', 'project')
            ->where('project_id', $project->id)
            ->orderBy('expense_date', 'desc');

        return DataTables::of($query)
            ->editColumn('expense_date', fn($e) => shamsi($e->expense_date))
            ->addIndexColumn()
            ->addColumn('amount', fn($e) => number_format($e->amount, 2) . ' ' . $e->currency->code)
            ->addColumn('paid_from', fn($e) => "[{$e->paidFromAccount->code}] {$e->paidFromAccount->name}")
            ->addColumn('actions', fn($e) => '
                <div class="d-flex justify-content-end">
                    <a href="javascript:void(0);" class="btn btn-sm btn-warning border me-2" data-id="' . $e->id . '">
                        <i class="bi bi-pencil-square text-white"></i>
                    </a>
                    <a href="javascript:void(0);" class="btn btn-sm btn-danger border me-2" data-id="' . $e->id . '">
                        <i class="bi bi-trash text-white"></i>
                    </a>
                </div>
            ')
            ->rawColumns(['actions'])
            ->make(true);
    }

    public function store(Request $request, Project $project)
    {
        $data = $request->validate([
            'paid_from_account_id' => 'required|exists:accounts,id',
            'vendor_account_id'    => 'nullable|exists:accounts,id',
            'currency_id'          => 'required|exists:currencies,id',
            'amount'               => 'required|numeric|min:0',
            'expense_date'         => 'required|date',
            'description'          => 'nullable|string',
        ]);

        $data['expense_type'] = 'project';
        $data['project_id'] = $project->id;
        $data['created_by'] = Auth::user()->id;

        $expense = Expense::create($data);

        // ONLY CREDIT CASH
        $transactions = TransactionService::post(
            module: 'project_expense',
            rowId: $expense->id,
            entries: [
                [
                    'transaction_type' => 'debit',
                    'account_id'       => $expense->paid_from_account_id,
                    'currency_id'      => $expense->currency_id,
                    'amount'           => $expense->amount,
                    'note'             => "Project {$project->name} expense",
                    'is_cash'          => true
                ],
            ]
        );

        // Store transaction ID
        $expense->update([
            'transaction_id' => $transactions[0]->id,
        ]);

        // UPDATE PROJECT TOTALS
        $project->total_expenses += $expense->amount;
        $project->total_profit = $project->contract_amount - $project->total_expenses;
        $project->save();

        return response()->json(['message' => 'Expense added successfully!']);
    }

    public function show(Expense $expense)
    {
        return response()->json($expense);
    }

    public function update(Request $request, Expense $expense)
    {
        $data = $request->validate([
            'paid_from_account_id' => 'required|exists:accounts,id',
            'vendor_account_id'    => 'nullable|exists:accounts,id',
            'currency_id'          => 'required|exists:currencies,id',
            'amount'               => 'required|numeric|min:0',
            'expense_date'         => 'required|date',
            'description'          => 'nullable|string',
        ]);

        $project = $expense->project;
        $oldAmount = $expense->amount;
        $newAmount = $data['amount'];
        $delta     = $newAmount - $oldAmount;

        $expense->update($data);

        TransactionService::repost(
            module: 'project_expense',
            rowId: $expense->id,
            entries: [
                [
                    'transaction_type' => 'debit',
                    'account_id'       => $expense->paid_from_account_id,
                    'currency_id'      => $expense->currency_id,
                    'amount'           => $expense->amount,
                    'note'             => "Updated project expense ({$project->name})",
                    'is_cash'          => true
                ]
            ]
        );

        $project->total_expenses = (float) $project->total_expenses + $delta;
        $project->total_profit   = (float) $project->contract_amount - (float) $project->total_expenses;
        $project->save();

        return response()->json(['message' => 'Expense updated successfully!']);
    }


    public function destroy(Expense $expense)
    {
        TransactionService::delete('project_expense', $expense->id);

        $expense->delete();

        return response()->json(['message' => 'Expense removed']);
    }


    // ===========================================================
// REPORT PAGE (VIEW)
// ===========================================================
public function reportIndex()
{
    $projects   = Project::orderBy('name')->get();
    $currencies = \App\Models\Currency::all();

    return view('admin.projects.expenses.report', compact('projects', 'currencies'));
}

public function reportData(Request $request)
{
    $query = Expense::with(['project', 'currency', 'paidFromAccount'])
        ->where('expense_type', 'project');

    if ($request->project_id && $request->project_id !== 'all') {
        $query->where('project_id', $request->project_id);
    }

    return DataTables::of($query)
            ->editColumn('expense_date', fn($e) => shamsi($e->expense_date))
        ->addIndexColumn()
        ->addColumn('project', fn($e) =>
            $e->project ? "{$e->project->name}" : '-'
        )
        ->addColumn('amount', fn($e) =>
            number_format($e->amount, 2).' '.$e->currency->code
        )
        ->addColumn('paid_from', fn($e) =>
            "{$e->paidFromAccount->name}"
        )
        ->make(true);
}

public function reportSummary(Request $request)
{
    $query = Expense::where('expense_type', 'project');

    if ($request->project_id && $request->project_id !== 'all') {
        $query->where('project_id', $request->project_id);
    }

    $summary = $query->selectRaw('currency_id, SUM(amount) as total')
        ->groupBy('currency_id')
        ->with('currency')
        ->get();

    return response()->json($summary);
}


}
