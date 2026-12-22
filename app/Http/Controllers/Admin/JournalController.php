<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use App\Models\Transaction;
use App\Models\Currency;
use Barryvdh\DomPDF\Facade\Pdf;

class JournalController extends Controller
{
    public function index()
    {
        $accounts = DB::table('accounts')->select('id', 'name', 'code')->get();
        $currencies = DB::table('currencies')->select('id', 'code')->get();
        return view('admin.journal.index', compact('accounts', 'currencies'));
    }

    public function show(Request $request)
    {
        //
    }

    /**
     * The journal as people read it: one line per entry. Behind the scenes every entry is still
     * posted on both sides (the client or employee, and the cash/safe), as the balances need;
     * here those rows are shown together as a single line: the party, the safe it went through,
     * one amount.
     */
    private function entries(Request $request): Collection
    {
        $rows = Transaction::with(['account:id,name,code,is_active', 'currency:id,code,symbol'])
            ->when($request->currency_id, fn ($q) => $q->where('currency_id', $request->currency_id))
            ->when($request->date_range, function ($q) use ($request) {
                [$start, $end] = array_pad(explode(' - ', $request->date_range), 2, null);
                $q->whereBetween('created_at', [$start.' 00:00:00', ($end ?: $start).' 23:59:59']);
            })
            ->orderBy('id')
            ->get();

        $accountId = $request->account_id ? (int) $request->account_id : null;

        return $rows
            // the rows of one entry: same source record (manual transactions stand alone)
            ->groupBy(fn ($t) => $t->table_name ? $t->table_name.'|'.$t->table_row_id.'|'.$t->currency_id : 'tx|'.$t->id)
            ->map(function (Collection $group) use ($accountId) {
                if ($accountId && ! $group->contains('account_id', $accountId)) {
                    return null;
                }
                // the line shows the party (client, vendor, employee) — or the filtered account
                $party = $accountId
                    ? $group->firstWhere('account_id', $accountId)
                    : ($group->firstWhere('is_cash', false) ?? $group->first());
                $cash = $group->first(fn ($t) => $t->id !== $party->id && $t->is_cash)
                    ?? $group->first(fn ($t) => $t->id !== $party->id);

                $line = clone $party;
                $line->setAttribute('cash_account_name', $cash?->account?->name);
                $line->setAttribute('cash_account_code', $cash?->account?->code);
                $line->setAttribute('entry_rows', $group->count());

                return $line;
            })
            ->filter()
            ->filter(fn ($t) => $t->account?->is_active)
            ->filter(fn ($t) => ! $request->transaction_type || $t->transaction_type === $request->transaction_type)
            ->sortByDesc(fn ($t) => [$t->created_at?->timestamp, $t->id])
            ->values();
    }

    public function data(Request $request)
    {
        return datatables()->collection($this->entries($request))
            ->addIndexColumn()
            ->addColumn('account_code', fn ($row) => $row->account->code ?? '')
            ->addColumn('account_name', fn ($row) => $row->account->name ?? '')
            ->addColumn('cash_account', fn ($row) => $row->cash_account_name ? '['.$row->cash_account_code.'] '.$row->cash_account_name : '')
            ->addColumn('currency_code', fn ($row) => $row->currency->code ?? '')
            ->addColumn('currency_symbol', fn ($row) => $row->currency->symbol ?? '')
            // where the entry comes from; only a manual entry is deleted here (others on their own page)
            ->addColumn('type', fn ($row) => $row->table_name ?: 'journal')
            ->addColumn('type_label', fn ($row) => __('ui.source_'.($row->table_name ?: 'journal')) !== 'ui.source_'.($row->table_name ?: 'journal')
                ? __('ui.source_'.($row->table_name ?: 'journal')) : ($row->table_name ?: __('ui.journal')))
            ->addColumn('manual', fn ($row) => ! $row->table_name)
            ->addColumn('created_time', fn ($row) => $row->created_at?->format('H:i'))
            ->editColumn('created_at', fn ($row) => shamsi($row->created_at))
            ->make(true);
    }

    public function summary(Request $request)
    {
        $summary = [];
        foreach ($this->entries($request) as $t) {
            $code = $t->currency->code ?? '?';
            $summary[$code] ??= ['symbol' => $t->currency->symbol ?? '', 'credit' => 0, 'debit' => 0, 'balance' => 0];
            $summary[$code][$t->transaction_type] += (float) $t->amount;
        }
        foreach ($summary as &$values) {
            $values['balance'] = round($values['credit'] - $values['debit'], 2);
        }

        return response()->json(['summary' => $summary]);
    }

    private function normalizeZero(float $value): float
    {
        // Force -0 or near zero to 0
        return abs($value) < 0.000001 ? 0.0 : $value;
    }

    /**
     * Delete one journal entry: every transaction of it (both sides), and the record it came from
     * (a payment, an expense, a material purchase or use, a profit share), so pages and balances agree.
     * A project's contract line removes only its transactions; the project stays.
     */
    public function destroy(Transaction $transaction)
    {
        $rows = $transaction->table_name && $transaction->table_row_id
            ? Transaction::where('table_name', $transaction->table_name)->where('table_row_id', $transaction->table_row_id)
            : Transaction::whereKey($transaction->id);
        $count = (clone $rows)->count();
        $id = $transaction->table_row_id;

        DB::transaction(function () use ($transaction, $rows, $id) {
            match ($transaction->table_name) {
                // these undo stock too, as on their own pages
                'material_purchases' => ($m = \App\Models\MaterialPurchase::find($id))
                    ? app(MaterialPurchasesController::class)->destroy($m) : null,
                'project_materials' => ($m = \App\Models\ProjectMaterial::find($id))
                    ? app(ProjectMaterialsController::class)->destroy($m) : null,
                'project_payment', 'project_payments' => \App\Models\ProjectPayment::find($id)?->delete(),
                'project_expense', 'expenses' => \App\Models\Expense::find($id)?->delete(),
                'project_profit_share_details' => DB::table('project_profit_share_details')->where('id', $id)->delete(),
                default => null,
            };
            $rows->delete();
        });

        return response()->json([
            'success' => true,
            'message' => __('ui.journal_entry_deleted', ['n' => $count]),
        ]);
    }

    public function export(Request $request)
    {
        $transactions = $this->entries($request);

        if ($transactions->isEmpty()) {
            return "No data found for export.";
        }

        $pdf = Pdf::loadView('admin.journal.export', compact('transactions'))->setPaper('A4', 'portrait');
        return $pdf->stream('journal.pdf');
    }
}
