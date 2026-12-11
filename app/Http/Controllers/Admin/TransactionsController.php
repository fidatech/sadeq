<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\{
    Transaction,
    Account,
    Currency
};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Barryvdh\DomPDF\Facade\Pdf;

class TransactionsController extends Controller
{
    // ----------------------------------------
    // PAGE
    // ----------------------------------------
    public function index()
    {
        return view('admin.transactions.index', [
            'accounts'   => Account::orderBy('name')->get(),
            'currencies' => Currency::orderBy('code')->get(),
        ]);
    }

    // ----------------------------------------
    // DATATABLE DATA
    // ----------------------------------------
    public function data(Request $request)
    {
        $query = Transaction::with(['account', 'currency'])
            ->where('is_visible', true)
            ->when($request->account_id, fn($q) => $q->where('account_id', $request->account_id))
            ->when($request->currency_id, fn($q) => $q->where('currency_id', $request->currency_id))
            ->when($request->transaction_type, fn($q) => $q->where('transaction_type', $request->transaction_type))
            ->orderByDesc('created_at');

        if ($request->date_range) {
            [$start, $end] = explode(' - ', $request->date_range);
            $query->whereBetween('created_at', ["$start 00:00:00", "$end 23:59:59"]);
        } else {
            $query->whereBetween('created_at', [now()->startOfDay(), now()->endOfDay()]);
        }

        // Summary
        $summary = $this->buildSummary($request);

        return datatables()->of($query)
            ->addIndexColumn()
            ->addColumn('account_name', fn($row) => $row->account->name ?? '-')
            ->addColumn('currency_code', fn($row) => $row->currency->code ?? '-')
            ->editColumn('created_at', fn($row) => $row->created_at->toDateTimeString())
            ->addColumn('account', fn($row) => [
                'code'        => $row->account_code,
                'profile_bg'  => $row->account_bg,
                'name'        => $row->account->name ?? ''
            ])
            ->addColumn('actions', function ($row) {
                return view('admin.transactions.partials.actions', compact('row'))->render();
            })
            ->with(['summary' => $summary])
            ->rawColumns(['actions'])
            ->make(true);
    }

    // ----------------------------------------
    // SUMMARY
    // ----------------------------------------
    public function summary(Request $request)
    {
        return response()->json([
            'summary' => $this->buildSummary($request)
        ]);
    }

    private function buildSummary(Request $request)
    {
        $s = DB::table('transactions')
            ->join('currencies', 'transactions.currency_id', '=', 'currencies.id')
            ->select(
                'currencies.code as currency',
                'transaction_type',
                DB::raw("SUM(amount) as total")
            )
            ->when($request->account_id, fn($q) => $q->where('transactions.account_id', $request->account_id))
            ->when($request->currency_id, fn($q) => $q->where('transactions.currency_id', $request->currency_id))
            ->when($request->transaction_type, fn($q) => $q->where('transactions.transaction_type', $request->transaction_type))
            ->groupBy('currencies.code', 'transaction_type')
            ->get();

        $summary = [];
        foreach ($s as $row) {
            $currency = $row->currency;
            $type     = $row->transaction_type;
            $summary[$currency][$type] = (float)$row->total;
        }

        foreach ($summary as $currency => &$entry) {
            $entry['credit']  = $entry['credit'] ?? 0;
            $entry['debit']   = $entry['debit'] ?? 0;
            $entry['balance'] = $entry['credit'] - $entry['debit'];
        }

        return $summary;
    }

    // ----------------------------------------
    // BALANCE FOR ACCOUNT IN SIDEBAR
    // ----------------------------------------
    public function getAccountBalances(Request $request)
    {
        $balances = DB::table('transactions')
            ->join('currencies', 'transactions.currency_id', '=', 'currencies.id')
            ->select(
                'currencies.code as currency',
                DB::raw("SUM(CASE WHEN transaction_type='credit' THEN amount ELSE 0 END) AS credit"),
                DB::raw("SUM(CASE WHEN transaction_type='debit'  THEN amount ELSE 0 END) AS debit")
            )
            ->where('account_id', $request->account_id)
            ->groupBy('currencies.code')
            ->get();

        $result = [];
        foreach ($balances as $b) {
            $result[$b->currency] = [
                'credit'  => $b->credit,
                'debit'   => $b->debit,
                'balance' => $b->credit - $b->debit
            ];
        }

        return response()->json(['balances' => $result]);
    }

    // ----------------------------------------
    // FETCH SINGLE TRANSACTION
    // ----------------------------------------
    public function fetch($id)
    {
        return response()->json([
            'transaction' => Transaction::findOrFail($id)
        ]);
    }


    // ----------------------------------------
    // STORE / UPDATE
    // ----------------------------------------
    public function store(Request $request)
    {
        $validated = $request->validate([
            'transaction_id'   => 'nullable|exists:transactions,id',
            'account_id'       => 'required|exists:accounts,id',
            'currency_id'      => 'required|exists:currencies,id',
            'amount'           => 'required|numeric|min:0.01',
            'transaction_type' => 'required|in:credit,debit',
            'note'             => 'nullable|string',
            'table_name'       => 'nullable|string',
            'table_row_id'     => 'nullable|numeric',
            'is_cash'          => 'nullable|boolean'
        ]);

        $validated['created_by'] = Auth::id();
        $validated['status']     = 'active';
        $validated['is_visible'] = true;
        $validated['is_cash']    = $request->boolean('is_cash');

        // Auto note if empty
        if (!$validated['note']) {
            $currency = Currency::find($validated['currency_id'])->code;
            $validated['note'] = strtoupper($validated['transaction_type']) . " | {$validated['amount']} {$currency}";
        }

        if ($request->transaction_id) {
            Transaction::find($request->transaction_id)->update($validated);
            return response()->json(['message' => 'Updated successfully']);
        }

        Transaction::create($validated);
        return response()->json(['message' => 'Created successfully']);
    }

    // ----------------------------------------
    // DELETE (Morph Friendly)
    // ----------------------------------------
    public function destroy($id)
    {
        $t = Transaction::findOrFail($id);

        if ($t->table_name && $t->table_row_id) {
            Transaction::where('table_name', $t->table_name)
                ->where('table_row_id', $t->table_row_id)
                ->delete();
        }

        $t->delete();
        return response()->json(['message' => 'Deleted successfully']);
    }

    // ----------------------------------------
    // EXPORT
    // ----------------------------------------
    public function export(Request $request)
    {
        $query = Transaction::with(['account', 'currency'])
            ->when($request->account_id, fn($q) => $q->where('account_id', $request->account_id))
            ->when($request->currency_id, fn($q) => $q->where('currency_id', $request->currency_id))
            ->when($request->transaction_type, fn($q) => $q->where('transaction_type', $request->transaction_type))
            ->latest();

        $transactions = $query->get();

        if ($transactions->isEmpty()) {
            return "No data to export.";
        }

        $pdf = Pdf::loadView('admin.transactions.export', compact('transactions'))
            ->setPaper('A4', 'portrait');

        return $pdf->stream('transactions.pdf');
    }

    // ----------------------------------------
    // LOAD ACCOUNTS BY SUB CATEGORY
    // ----------------------------------------
    public function getAccountById(Request $request)
    {
        return response()->json([
            'accounts' => Account::where('account_sub_category_id', $request->account_sub_category_id)->get()
        ]);
    }
}
