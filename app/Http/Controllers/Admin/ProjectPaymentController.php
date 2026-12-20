<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Account;
use App\Models\Project;
use App\Models\ProjectPayment;
use App\Services\TransactionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Yajra\DataTables\Facades\DataTables;

class ProjectPaymentController extends Controller
{
    // ============================================
    // DATATABLE
    // ============================================
    public function data(Project $project)
    {
        $query = ProjectPayment::with(['clientAccount', 'employee', 'currency'])
            ->where('project_id', $project->id)
            ->orderByDesc('payment_date');

        return DataTables::of($query)
            ->addIndexColumn()
            ->editColumn('payment_date', fn ($p) => shamsi($p->payment_date))
            ->addColumn('amount', fn ($p) =>
                number_format($p->amount, 2) . ' ' . ($p->currency->code ?? '')
            )
            ->addColumn('client', fn ($p) =>
                $p->clientAccount
                    ? "[{$p->clientAccount->code}] {$p->clientAccount->name}"
                    : '—'
            )
            ->addColumn('employee', fn ($p) =>
                $p->employee?->name ?? '-'
            )
            ->addColumn('actions', fn ($p) => '
                <button class="btn btn-sm btn-warning btn-edit-payment" data-id="'.$p->id.'">
                    <i class="bi bi-pencil-square"></i>
                </button>
                <button class="btn btn-sm btn-danger btn-delete-payment" data-id="'.$p->id.'">
                    <i class="bi bi-trash"></i>
                </button>
            ')
            ->rawColumns(['actions'])
            ->make(true);
    }

    // ============================================
    // STORE
    // ============================================
    public function store(Request $request, Project $project)
    {
        $data = $request->validate([
            'client_account_id'      => 'required|exists:accounts,id',
            'employee_id'           => 'nullable|exists:employees,id',
            'currency_id'           => 'required|exists:currencies,id',
            'amount'                => 'required|numeric|min:0.01',
            'payment_date'          => 'required|date',
            'note'                  => 'nullable|string',
            'received_in_account_id' => 'nullable|exists:accounts,id',
        ]);
        $received_in_account_id = $this->receivedIn($data['received_in_account_id'] ?? null);
        $data['received_in_account_id'] = $received_in_account_id;

        $data['project_id'] = $project->id;
        $data['created_by'] = Auth::id();

        // 1) Create payment row
        $payment = ProjectPayment::create($data);

        // 2) Create TWO credit entries:
        //    - credit client account (he is paying)
        //    - credit cash/safe (you received money)
        $transactions = TransactionService::post(
            'project_payment',
            $payment->id,
            [
                [
                    'transaction_type' => 'credit',
                    'account_id'       => $payment->client_account_id,
                    'currency_id'      => $payment->currency_id,
                    'amount'           => $payment->amount,
                    'note'             => "Project Payment — Client",
                ],
                [
                    'transaction_type' => 'credit',
                    'account_id'       => $received_in_account_id,
                    'currency_id'      => $payment->currency_id,
                    'amount'           => $payment->amount,
                    'note'             => "Project Payment — Cash/Safe",
                    'is_cash'          => true,
                ],
            ]
        );

        // Optional: link to first transaction if column exists
        if (!empty($transactions[0])) {
            $payment->update([
                'transaction_id' => $transactions[0]->id,
            ]);
        }

        return response()->json(['message' => 'Payment added successfully!']);
    }

    // ============================================
    // SHOW (for edit)
    // ============================================
    public function show(ProjectPayment $payment)
    {
        return response()->json($payment);
    }

    // ============================================
    // UPDATE
    // ============================================
    public function update(Request $request, ProjectPayment $payment)
    {
        $data = $request->validate([
            'client_account_id'      => 'required|exists:accounts,id',
            'employee_id'           => 'nullable|exists:employees,id',
            'currency_id'           => 'required|exists:currencies,id',
            'amount'                => 'required|numeric|min:0.01',
            'payment_date'          => 'required|date',
            'note'                  => 'nullable|string',
            'received_in_account_id' => 'nullable|exists:accounts,id',
        ]);
        $received_in_account_id = $this->receivedIn($data['received_in_account_id'] ?? $payment->received_in_account_id);
        $data['received_in_account_id'] = $received_in_account_id;

        $payment->update($data);

        // Repost accounting (delete existing + add new 2 credit rows)
        TransactionService::repost(
            'project_payment',
            $payment->id,
            [
                [
                    'transaction_type' => 'credit',
                    'account_id'       => $payment->client_account_id,
                    'currency_id'      => $payment->currency_id,
                    'amount'           => $payment->amount,
                    'note'             => "Updated Project Payment — Client",
                ],
                [
                    'transaction_type' => 'credit',
                    'account_id'       => $received_in_account_id,
                    'currency_id'      => $payment->currency_id,
                    'amount'           => $payment->amount,
                    'note'             => "Updated Project Payment — Cash/Safe",
                    'is_cash'          => true,
                ],
            ]
        );

        return response()->json(['message' => 'Payment updated successfully!']);
    }

    // ============================================
    // DELETE
    // ============================================
    public function destroy(ProjectPayment $payment)
    {
        TransactionService::delete('project_payment', $payment->id);
        $payment->delete();

        return response()->json(['message' => 'Payment deleted']);
    }


    // ============================================
// REPORT INDEX PAGE (All Projects Payments)
// ============================================
public function reportIndex()
{
    return view('admin.projects.payments.report', [
        'projects'   => Project::orderBy('name')->get(),
        'safes'      => \App\Models\Account::where('is_safe', true)->orderBy('id')->get(),
        'currencies' => \App\Models\Currency::orderBy('id')->get(),
    ]);
}

// ============================================
// REPORT DATA (filtered by project or all)
// ============================================
public function reportData(Request $request)
{
    $query = ProjectPayment::with(['project', 'clientAccount', 'employee', 'currency'])
        ->orderByDesc('payment_date');

    if ($request->project_id !== 'all') {
        $query->where('project_id', $request->project_id);
    }

    return DataTables::of($query)
        ->addIndexColumn()
        ->addColumn('project', fn($p) =>
            $p->project ? "{$p->project->name}" : '—'
        )
        ->addColumn('client', fn($p) =>
            $p->clientAccount
                ? "{$p->clientAccount->name}"
                : '—'
        )
        ->addColumn('employee', fn($p) =>
            $p->employee?->name ?? '-'
        )
        ->addColumn('amount', fn($p) =>
            number_format($p->amount, 2) . ' ' . ($p->currency->code ?? '')
        )
        ->addColumn('payment_date', fn($p) =>
            $p->payment_date ? shamsi($p->payment_date) : '—'
        )
        ->make(true);
}

// ============================================
// SUMMARY (TOTAL PAYMENT BY CURRENCY)
// ============================================
public function reportSummary(Request $request)
{
    $query = ProjectPayment::selectRaw('currency_id, SUM(amount) as total')
        ->with('currency')
        ->groupBy('currency_id');

    if ($request->project_id !== 'all') {
        $query->where('project_id', $request->project_id);
    }

    return response()->json($query->get());
}



    /**
     * The safe a payment goes into: the one chosen, else the first safe (cash) account.
     * Without any safe the payment cannot be booked: a clear message instead of a server error.
     */
    private function receivedIn($chosen): int
    {
        $id = $chosen && Account::whereKey($chosen)->exists()
            ? (int) $chosen
            : Account::where('is_safe', true)->orderBy('id')->value('id');
        if (! $id) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'received_in_account_id' => __('ui.no_safe_account'),
            ]);
        }

        return (int) $id;
    }
}
