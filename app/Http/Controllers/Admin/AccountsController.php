<?php

namespace App\Http\Controllers\Admin;

use App\Helpers\WhatsAppHelper;
use App\Http\Controllers\Controller;
use App\Jobs\SendWhatsAppMessage;
use App\Models\Account;
use App\Models\AccountBalance;
use App\Models\AccountCategory;
use App\Models\AccountSubCategory;
use App\Models\Currency;
use App\Models\Setting;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Yajra\DataTables\Facades\DataTables;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Spatie\Permission\Models\Role;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Exception;
use Spatie\Browsershot\Browsershot;

use function Pest\Laravel\json;

class AccountsController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $accountCategories = AccountCategory::all();
        $currencies = Currency::where('is_active', 1)->get();
        $accountSubCategories = AccountSubCategory::whereIn('id', [1, 2, 3, 5])->get();

        return view('admin.accounts.index', compact('accountCategories', 'currencies', 'accountSubCategories'));
    }

    public function exportPdf2(Account $account)
    {
        $setting = Setting::first(); // or your logic
        $summariesByCurrency = DB::table('transactions')
            ->join('currencies', 'transactions.currency_id', '=', 'currencies.id')
            ->select(
                'currencies.code as currency',
                DB::raw("SUM(CASE WHEN transaction_type = 'credit' THEN amount ELSE 0 END) as credit"),
                DB::raw("SUM(CASE WHEN transaction_type = 'debit' THEN amount ELSE 0 END) as debit")
            )
            ->where('account_id', $account->id)
            ->groupBy('currencies.code')
            ->get()
            ->mapWithKeys(function ($item) {
                return [$item->currency => [
                    'credit' => $item->credit,
                    'debit' => $item->debit
                ]];
            });

        $pdf = Pdf::loadView('admin.accounts.export', compact('account', 'setting', 'summariesByCurrency'));
        return $pdf->download($account->code . '-summary.pdf');
        // return view('admin.accounts.export', compact('account', 'setting', 'summariesByCurrency'));
    }

    public function exportPdf($id)
    {
        $account = Account::with(['transactions.currency'])->findOrFail($id);
        $transactions = $account->transactions->sortBy('created_at');

        $summariesByCurrency = $account->transactions
            ->groupBy('currency.code')
            ->map(function ($group) {
                return [
                    'credit' => $group->where('transaction_type', 'credit')->sum('amount'),
                    'debit'  => $group->where('transaction_type', 'debit')->sum('amount'),
                ];
            });

        $setting = Setting::first(); // Ensure this returns logo path like `logos/logo.png`

        $pdf = Pdf::loadView('admin.accounts.exports.account_statement', compact(
            'account',
            'summariesByCurrency',
            'transactions',
            'setting'
        ))->setPaper('A4', 'portrait');
        // return view('admin.accounts.exports.account_statement', compact(
        //     'account', 'summariesByCurrency', 'transactions', 'setting'
        // ));
        return $pdf->download("Statement_{$account->code}.pdf");
    }

    public function exportView(Account $account)
    {
        $setting = Setting::first();
        $summariesByCurrency = DB::table('transactions')
            ->join('currencies', 'transactions.currency_id', '=', 'currencies.id')
            ->select(
                'currencies.code as currency',
                DB::raw("SUM(CASE WHEN transaction_type = 'credit' THEN amount ELSE 0 END) as credit"),
                DB::raw("SUM(CASE WHEN transaction_type = 'debit' THEN amount ELSE 0 END) as debit")
            )
            ->where('account_id', $account->id)
            ->groupBy('currencies.code')
            ->get()
            ->mapWithKeys(function ($item) {
                return [$item->currency => [
                    'credit' => $item->credit,
                    'debit' => $item->debit
                ]];
            });

        return view('admin.accounts.export', compact('account', 'setting', 'summariesByCurrency'));
    }

    public function exportImage(Account $account)
    {
        $url = route('admin.accounts.export.view', $account);
        $filename = storage_path("app/public/{$account->code}-summary.png");

        Browsershot::url($url)
            ->setNodeBinary('/usr/local/bin/node')
            ->setNpmBinary('/usr/local/bin/npm')
            ->setIncludePath('/usr/local/bin')
            ->windowSize(800, 1100)
            ->waitUntilNetworkIdle()
            ->save($filename);

        return response()->download($filename)->deleteFileAfterSend(true);
    }

    public function create()
    {
        //
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'create_account_sub_category_id' => 'required|integer|in:1,2,3,5',
            'contact' => 'nullable|string|max:255',
            'address' => 'nullable|string',
            'company' => 'nullable|string|max:255'
        ]);

        $data = new Account();
        $data->name = $request->name;
        $data->account_sub_category_id = $request->create_account_sub_category_id;

        // Auto-generate code
        $data->code = Account::nextCode();

        $data->contact = $request->contact;
        $data->address = $request->address;
        $data->company = $request->company;

        // Auto-safe setting for safe box
        if ($request->create_account_sub_category_id == 2) {
            $data->is_safe = true;
            $data->bi_icon = 'bi-cash';
            $data->bi_icon_color = 'success';
        } else {
            $data->is_safe = false;
            $data->bi_icon = 'bi-person';
            $data->bi_icon_color = 'primary';
        }

        $data->created_by = Auth::id();
        $data->save();

        return redirect()->back()->with('success', 'Account created successfully!');
    }

    public function show($id)
{
    $account    = Account::with('subCategory')->findOrFail($id);
    $currencies = Currency::where('is_active', 1)->get();
    $setting    = Setting::first();

    $summariesByCurrency = DB::table('transactions')
        ->join('currencies', 'transactions.currency_id', '=', 'currencies.id')
        ->select(
            'currencies.code as currency',
            DB::raw("SUM(CASE WHEN transaction_type = 'credit' THEN amount ELSE 0 END) as credit"),
            DB::raw("SUM(CASE WHEN transaction_type = 'debit' THEN amount ELSE 0 END) as debit")
        )
        ->where('account_id', $account->id)
        ->groupBy('currencies.code')
        ->get()
        ->mapWithKeys(function ($item) {
            return [$item->currency => [
                'credit' => (float) $item->credit,
                'debit'  => (float) $item->debit,
            ]];
        });

    return view('admin.accounts.show', compact('account', 'currencies', 'summariesByCurrency', 'setting'));
}


    public function print(Account $account)
    {
        $summariesByCurrency = AccountBalance::where('account_id', $account->id)
            ->with('currency')
            ->get()
            ->groupBy('currency.code')
            ->map(function ($rows, $currencyCode) {
                $credit = $rows->sum('credit');
                $debit = $rows->sum('debit');

                return [
                    'credit' => $credit,
                    'debit' => $debit,
                    'currency' => $currencyCode,
                ];
            });

        return view('admin.accounts.print-preview', compact('account', 'summariesByCurrency'));
    }

    public function showAccount($id)
    {
        $account = Account::findOrFail($id);

        // Get all transactions grouped by currency
        $balances = DB::table('transactions')
            ->select('currency_id')
            ->selectRaw('SUM(CASE WHEN transaction_type = "credit" THEN amount ELSE -amount END) as net_balance')
            ->where('account_id', $account->id)
            ->groupBy('currency_id')
            ->get();

        $currencyBalances = [];

        foreach ($balances as $item) {
            $currency = \App\Models\Currency::find($item->currency_id);
            $flag = $currency ? strtolower(substr($currency->code, 0, 2)) : 'xx';

            $currencyBalances[] = [
                'currency' => $currency->code ?? 'N/A',
                'amount' => number_format($item->net_balance, 2),
                'flag' => "/assets/flags/{$flag}.svg",
            ];
        }

        return response()->json([
            'id' => $account->id,
            'name' => $account->name,
            'code' => $account->code,
            'balances' => $currencyBalances,
        ]);
    }

    public function getBalancesByAccount($id)
    {
        $account = Account::findOrFail($id);

        $balances = DB::table('transactions')
            ->select('currency_id')
            ->selectRaw('SUM(CASE WHEN transaction_type = "credit" THEN amount ELSE -amount END) as net_balance')
            ->where('account_id', $account->id)
            ->groupBy('currency_id')
            ->get();

        $currencyBalances = [];

        foreach ($balances as $item) {
            $currency = \App\Models\Currency::find($item->currency_id);
            $flag = $currency ? strtolower(substr($currency->code, 0, 2)) : 'xx';

            $currencyBalances[] = [
                'currency' => $currency->code ?? 'N/A',
                'amount' => number_format($item->net_balance, 2),
                'flag' => "/assets/flags/{$flag}.svg",
            ];
        }

        return response()->json([
            'id' => $account->id,
            'name' => $account->name,
            'code' => $account->code,
            'balances' => $currencyBalances,
        ]);
    }

    public function getCurrencyBalance($accountId, $currencyId)
    {
        $credit = Transaction::where('account_id', $accountId)
            ->where('currency_id', $currencyId)
            ->where('transaction_type', 'credit')
            ->sum('amount');

        $debit = Transaction::where('account_id', $accountId)
            ->where('currency_id', $currencyId)
            ->where('transaction_type', 'debit')
            ->sum('amount');

        $balance = $credit - $debit;

        $currency = Currency::find($currencyId);

        return response()->json([
            'amount' => number_format($balance, 2),
            'raw_amount' => $balance,
            'currency' => $currency?->code ?? 'N/A',
            'symbol' => $currency?->symbol ?? '',
        ]);
    }

    public function transactionData($id, $type, Request $request)
{
    $query = Transaction::with('currency')
        ->where('account_id', $id)
        ->orderByDesc('created_at');

    // Currency filter
    if ($request->filled('currency_id')) {
        $query->where('currency_id', $request->currency_id);
    }

    // Credit / Debit filter
    if ($request->filled('transaction_type') && in_array($request->transaction_type, ['credit', 'debit'], true)) {
        $query->where('transaction_type', $request->transaction_type);
    }

    // Date range filter
    if ($request->filled('date_from')) {
        $query->whereDate('created_at', '>=', $request->date_from);
    }
    if ($request->filled('date_to')) {
        $query->whereDate('created_at', '<=', $request->date_to);
    }

    return DataTables::eloquent($query)
        ->addIndexColumn()
        ->editColumn('amount', fn ($row) => number_format($row->amount, 2))
        ->addColumn('currency', fn ($row) => $row->currency->code ?? '-')
        ->editColumn('transaction_type', function ($row) {
            return $row->transaction_type === 'credit'
                ? '<span class="badge bg-success">Credit</span>'
                : '<span class="badge bg-danger">Debit</span>';
        })
        ->editColumn('created_at', fn ($row) => shamsi($row->created_at, true))
        ->rawColumns(['transaction_type'])
        ->make(true);
}

public function filteredSummary($id, Request $request)
{
    $account = Account::findOrFail($id);

    $base = DB::table('transactions')
        ->join('currencies', 'transactions.currency_id', '=', 'currencies.id')
        ->where('transactions.account_id', $account->id);

    // Filters
    if ($request->filled('currency_id')) {
        $base->where('transactions.currency_id', $request->currency_id);
    }

    if ($request->filled('transaction_type') && in_array($request->transaction_type, ['credit', 'debit'], true)) {
        $base->where('transactions.transaction_type', $request->transaction_type);
    }

    if ($request->filled('date_from')) {
        $base->whereDate('transactions.created_at', '>=', $request->date_from);
    }

    if ($request->filled('date_to')) {
        $base->whereDate('transactions.created_at', '<=', $request->date_to);
    }

    // Per-currency
    $perCurrencyRows = (clone $base)
        ->select(
            'currencies.code as currency',
            DB::raw("SUM(CASE WHEN transactions.transaction_type = 'credit' THEN transactions.amount ELSE 0 END) as credit"),
            DB::raw("SUM(CASE WHEN transactions.transaction_type = 'debit' THEN transactions.amount ELSE 0 END) as debit")
        )
        ->groupBy('currencies.code')
        ->get();

    $perCurrency   = [];
    $totalCredit   = 0.0;
    $totalDebit    = 0.0;

    foreach ($perCurrencyRows as $row) {
        $credit  = (float) $row->credit;
        $debit   = (float) $row->debit;
        $balance = $credit - $debit;

        $perCurrency[$row->currency] = [
            'credit'  => $credit,
            'debit'   => $debit,
            'balance' => $balance,
        ];

        $totalCredit += $credit;
        $totalDebit  += $debit;
    }

    $totalBalance = $totalCredit - $totalDebit;

    return response()->json([
        'per_currency' => $perCurrency,
        'total' => [
            'credit'  => $totalCredit,
            'debit'   => $totalDebit,
            'balance' => $totalBalance,
        ],
    ]);
}


    public function edit(string $id)
    {
        $account = Account::findOrFail($id);
        return response()->json($account);
    }

    public function update(Request $request, string $id)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            // blank keeps the account's code (the mobile app edits accounts it made before they had one)
            'code' => 'nullable|string|max:255|unique:accounts,code,' . $id,
            // the type is not changed here; any value is fine
            'create_account_sub_category_id' => 'nullable|integer',
            'contact' => 'nullable|string|max:255',
            'address' => 'nullable|string',
            'company' => 'nullable|string|max:255',
        ]);

        $account = Account::findOrFail($id);
        $data = $request->only(['name', 'code', 'contact', 'address', 'company']);
        if (blank($data['code'] ?? null)) {
            unset($data['code']);
        }
        $account->update($data);

        return redirect()->back()->with('success', 'Account updated successfully.');
    }

    public function destroy(string $id)
    {
        $account = Account::findOrFail($id);

        // main cash and Purchases stay: a clear refusal (422), nothing deleted
        if ($account->isProtected()) {
            return response()->json(['success' => false, 'message' => __('ui.account_protected')], 422);
        }

        // an account still in use elsewhere (a project's client, a safe of payments or expenses,
        // an employee) is not deleted: say where it is used instead of failing
        $usedBy = collect([
            'projects'          => DB::table('projects')->where('client_account_id', $account->id)->count(),
            'expenses'          => DB::table('expenses')->where('paid_from_account_id', $account->id)->orWhere('vendor_account_id', $account->id)->count(),
            'project_payments'  => DB::table('project_payments')->where('client_account_id', $account->id)->orWhere('received_in_account_id', $account->id)->count(),
            'material_purchases'=> DB::table('material_purchases')->where('vendor_account_id', $account->id)->orWhere('paid_from_account_id', $account->id)->count(),
            'employees'         => DB::table('employees')->where('account_id', $account->id)->count(),
        ])->filter();
        if ($usedBy->isNotEmpty()) {
            return response()->json(['success' => false, 'message' => __('ui.account_in_use', [
                'where' => $usedBy->map(fn ($n, $t) => __('ui.table_'.$t).' ('.$n.')')->implode('، '),
            ])], 422);
        }

        // its transactions go with it, but only when an admin approves that (second step)
        $count = Transaction::where('account_id', $account->id)->count();
        if ($count > 0 && ! request()->boolean('approve_transactions')) {
            return response()->json([
                'success' => false,
                'needs_approval' => true,
                'transactions' => $count,
                'message' => __('ui.account_delete_needs_approval', ['n' => $count]),
            ], 409);
        }
        if ($count > 0 && ! auth()->user()?->hasRole('admin')) {
            return response()->json(['success' => false, 'message' => __('ui.only_admin_approves')], 403);
        }

        try {
            DB::transaction(function () use ($account) {
                Transaction::where('account_id', $account->id)->delete();
                $account->delete();
            });

            return response()->json([
                'success' => true,
                'message' => 'Account and related transactions deleted successfully.'
            ]);
        } catch (Exception $e) {
            Log::error('Account deletion error: ' . $e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Failed to delete account or its transactions.'
            ], 500);
        }
    }

    public function sendWhatsApp($id)
    {
        $account = Account::findOrFail($id);
        $setting = Setting::first();

        // ✅ Define just 2 numbers: current user and one fixed
        $phones = array_filter([
            $account->contact,
            '+93700209514',
        ], fn($p) => !empty($p));

        if (empty($phones)) {
            return response()->json(['error' => 'No valid phone numbers found.'], 422);
        }

        // ✅ Build message once
        $balances = AccountBalance::where('account_id', $id)->with('currency')->get();

        $msg = "*{$setting->company_name}*\n\n";
        $msg .= "*Dear {$account->name} [{$account->code}],*\n";
        $msg .= "Here is the summary of your current account balances:\n\n";

        foreach ($balances as $b) {
            $amt    = number_format($b->balance, 2);
            $icon   = $b->balance > 0 ? '🟢' : ($b->balance < 0 ? '🔴' : '⚪');
            $status = $b->balance > 0 ? 'CREDIT' : ($b->balance < 0 ? 'DEBIT' : 'NEUTRAL');
            $msg   .= "{$icon} *{$amt}* {$b->currency->symbol} ({$status})\n";
        }

        $msg .= "\nWe appreciate your continued trust in our services.\n\n";
        $msg .= "📌 مشتری گرامی، لطفاً از صحت بودن بیلانس حساب خود اطمینان حاصل نموده تایید نمایید.";

        // ✅ Calculate safe delay based on last scheduled job
        $now  = now()->timestamp;
        $last = DB::table('jobs')
            ->where('payload', 'like', '%SendWhatsAppMessage%')
            ->max('available_at');

        $next = $last && $last > $now ? $last : $now;
        $gap  = 20; // 20s gap

        foreach ($phones as $phone) {
            $delayTime = Carbon::createFromTimestamp($next);

            // Log for trace
            \Log::info("🕓 Queued WhatsApp to {$phone} at {$delayTime}");

            // ✅ Cast to string safely
            SendWhatsAppMessage::dispatch((string) $phone, (string) $msg)
                ->delay($delayTime);

            $next += $gap;
        }

        return response()->json(['message' => 'Messages queued to multiple phones.']);
    }

    public function updateStats(Request $request)
    {
        $accountCategoryId = $request->input('account_category_id');
        $currencyId = $request->input('currency_id');

        // Start the query by filtering accounts
        $accountsQuery = Account::query();
        // Filter accounts to only include active ones
        $accountsQuery = $accountsQuery->where('is_active', true);


        // Apply account category filter
        if ($accountCategoryId) {
            $accountsQuery = $accountsQuery->whereHas('subCategory', function ($query) use ($accountCategoryId) {
                $query->where('account_category_id', $accountCategoryId);
            });
        }

        // Only include accounts with subcategory ID 1 or 4
        $accountsQuery = $accountsQuery->whereIn('account_sub_category_id', [1, 4]);

        // Get filtered account IDs
        $accounts = $accountsQuery->pluck('id');

        // Base query for transactions
        $transactions = Transaction::whereIn('account_id', $accounts);

        // Apply currency filter
        if ($currencyId) {
            $transactions = $transactions->where('currency_id', $currencyId);
            $currency = \App\Models\Currency::find($currencyId)?->code ?? '';
        } else {
            $currency = '';
        }

        // Calculate totals
        $credit = (clone $transactions)->where('transaction_type', 'credit')->sum('amount');
        $debit = (clone $transactions)->where('transaction_type', 'debit')->sum('amount');
        $balance = $credit - $debit;

        return response()->json([
            'total_accounts' => $accounts->count(),
            'total_credit' => number_format($credit, 2),
            'total_debit' => number_format($debit, 2),
            'balance' => number_format($balance, 2),
            'currency' => $currency,
        ]);
    }

    public function getSubCategories($categoryId)
    {
        $subCategories = AccountSubCategory::where('account_category_id', $categoryId)->get();
        return response()->json($subCategories);
    }

    public function getCategoryPrefix($id)
    {
        $category = AccountCategory::findOrFail($id);
        return response()->json(['prefix' => strtoupper($category->code_prefix)]);
    }

    public function checkCode(Request $request)
    {
        $exists = \App\Models\Account::where('code', $request->code)->exists();

        return response()->json(['available' => !$exists]);
    }

    private function perCurrencyNetSubquery(?int $currencyId = null)
    {
        $q = DB::table('transactions')
            ->select([
                'account_id',
                'currency_id',
                DB::raw("SUM(CASE WHEN transaction_type='credit' THEN amount ELSE -amount END) AS net_balance")
            ])
            ->where('status', 'active')
            ->groupBy('account_id', 'currency_id');

        if ($currencyId) {
            $q->where('currency_id', $currencyId);
        }
        return $q;
    }

    /**
     * Builds a subquery that collapses the per-currency nets into a single
     * "dominant_balance" per account (largest absolute among currencies).
     * Also exposes flags for "has_pos" and "has_neg" (for Mixed filter).
     */
    private function dominantBalanceSubquery()
    {
        // First layer: per-currency net (all currencies)
        $perCur = $this->perCurrencyNetSubquery(null);

        // Second layer: aggregate per account
        // - dominant_balance = either the largest positive or the most negative,
        //   whichever has greater absolute value.
        // - has_pos / has_neg to support "Mixed" filter
        $sql = DB::query()->fromSub($perCur, 't')
            ->selectRaw("
                account_id,
                MAX(CASE WHEN net_balance > 0 THEN net_balance ELSE 0 END) AS max_pos,
                MIN(CASE WHEN net_balance < 0 THEN net_balance ELSE 0 END) AS min_neg,
                CASE
                    WHEN ABS(COALESCE(MAX(CASE WHEN net_balance > 0 THEN net_balance END), 0))
                    >= ABS(COALESCE(MIN(CASE WHEN net_balance < 0 THEN net_balance END), 0))
                    THEN COALESCE(MAX(CASE WHEN net_balance > 0 THEN net_balance END), 0)
                    ELSE COALESCE(MIN(CASE WHEN net_balance < 0 THEN net_balance END), 0)
                END AS dominant_balance,
                CASE WHEN SUM(CASE WHEN net_balance > 0 THEN 1 ELSE 0 END) > 0 THEN 1 ELSE 0 END AS has_pos,
                CASE WHEN SUM(CASE WHEN net_balance < 0 THEN 1 ELSE 0 END) > 0 THEN 1 ELSE 0 END AS has_neg
            ")
            ->groupBy('account_id');

        return $sql;
    }

    public function fetchAccounts(Request $request)
    {
        if (!function_exists('color_mix')) {
            function color_mix($hex, $mix, $percent)
            {
                $hex = str_replace('#', '', $hex);
                $mix = str_replace('#', '', $mix);
                $r = (hexdec(substr($hex, 0, 2)) * (1 - $percent)) + (hexdec(substr($mix, 0, 2)) * $percent);
                $g = (hexdec(substr($hex, 2, 2)) * (1 - $percent)) + (hexdec(substr($mix, 2, 2)) * $percent);
                $b = (hexdec(substr($hex, 4, 2)) * (1 - $percent)) + (hexdec(substr($mix, 4, 2)) * $percent);
                return sprintf('#%02x%02x%02x', $r, $g, $b);
            }
        }

        $accounts = Account::query()->where('is_active', true);

        // Filter by account type (main category)
        if ($request->filled('account_type_id')) {
            $accounts->whereHas('subCategory', function ($q) use ($request) {
                $q->where('account_sub_category_id', $request->account_type_id);
            });
        }

        // Filter by sub-category (only if provided)
        if ($request->filled('account_sub_category_id')) {
            $accounts->where('account_sub_category_id', $request->account_sub_category_id);
        }

        // Search
        if ($request->filled('search_term')) {
            $search = $request->search_term;
            $accounts->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('code', 'like', "%{$search}%");
            });
        }

        // Exclude office/safe etc. as you had
        $accounts->whereNotIn('account_sub_category_id', [2]);

        // NEW: Balance filter & ordering
        $currencyId    = $request->integer('currency_id') ?: null;
        $balanceFilter = $request->input('balance_filter'); // '', 'creditors', 'debtors', 'mixed'

        if ($currencyId) {
            // Per selected currency ranking
            $perCurrency = $this->perCurrencyNetSubquery($currencyId);
            $accounts->leftJoinSub($perCurrency, 'bal', function ($join) {
                $join->on('bal.account_id', '=', 'accounts.id');
            });

            if ($balanceFilter === 'creditors') {
                $accounts->where('bal.net_balance', '>', 0)
                    ->orderByDesc('bal.net_balance');
            } elseif ($balanceFilter === 'debtors') {
                $accounts->where('bal.net_balance', '<', 0)
                    ->orderBy('bal.net_balance', 'asc');
            } elseif ($balanceFilter === 'mixed') {
                // With a specific currency selected, "mixed" doesn't apply meaningfully.
                // Show accounts that have both + and - across all currencies but still rank by selected currency.
                $dom = $this->dominantBalanceSubquery();
                $accounts->leftJoinSub($dom, 'dom', function ($join) {
                    $join->on('dom.account_id', '=', 'accounts.id');
                })->where('dom.has_pos', 1)->where('dom.has_neg', 1)
                    ->orderByDesc(DB::raw('COALESCE(bal.net_balance, 0)'));
            } else {
                // Default ordering if no explicit balance filter: keep your created_at desc
                $accounts->orderBy('created_at', 'desc');
            }

            // Make bal.* selectable
            $accounts->addSelect('accounts.*', DB::raw('COALESCE(bal.net_balance, 0) as _net_balance'));
        } else {
            // No specific currency: use dominant balance per account
            $dom = $this->dominantBalanceSubquery();
            $accounts->leftJoinSub($dom, 'dom', function ($join) {
                $join->on('dom.account_id', '=', 'accounts.id');
            });

            if ($balanceFilter === 'creditors') {
                $accounts->where('dom.dominant_balance', '>', 0)
                    ->orderByDesc('dom.dominant_balance');
            } elseif ($balanceFilter === 'debtors') {
                $accounts->where('dom.dominant_balance', '<', 0)
                    ->orderBy('dom.dominant_balance', 'asc');
            } elseif ($balanceFilter === 'mixed') {
                // Must have at least one positive and one negative currency balance
                $accounts->where('dom.has_pos', 1)->where('dom.has_neg', 1)
                    ->orderByDesc('dom.dominant_balance');
            } else {
                $accounts->orderBy('created_at', 'desc');
            }

            $accounts->addSelect(
                'accounts.*',
                DB::raw('COALESCE(dom.dominant_balance, 0) as _dominant_balance'),
                DB::raw('COALESCE(dom.has_pos, 0) as _has_pos'),
                DB::raw('COALESCE(dom.has_neg, 0) as _has_neg')
            );
        }

        // DataTables
        return DataTables::of($accounts)
            ->addColumn('name_with_profile', function ($account) {
                $bgColor = $account->profile_bg ?? '#6c757d';
                $accountUrl = route('admin.accounts.show', $account->id);

                // Build code initials or short code
                $code = e($account->code);
                $shortCode = strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', $account->code), 0, 3));

                $html = '
                <div style="display:flex;align-items:center;gap:12px;">
                    <div style="
                        width:44px;height:44px;border-radius:50%;
                        background:linear-gradient(145deg, ' . $bgColor . ', ' . color_mix($bgColor, '#000', 0.15) . ');
                        color:#fff;font-weight:600;display:flex;justify-content:center;align-items:center;
                        box-shadow:0 2px 6px rgba(0,0,0,0.1);font-size:15px;">
                        ' . $shortCode . '
                    </div>

                    <div style="line-height:1.4;">
                        <a href="' . $accountUrl . '"
                            style="font-weight:600;color:#212529;font-size:15px;text-decoration:none;">
                            ' . e($account->name) . '
                        </a>
                        <div style="font-size:12px;color:#6c757d;">' . $code . '</div>';

                // ✅ Show linked user badge if exists
                if ($account->user) {
                    $html .= '
                        <div class="mt-1">
                            <span class="badge bg-light text-dark border d-inline-flex align-items-center gap-1"
                                style="font-size:12px;">
                                <i class="bi bi-person-circle text-primary"></i> ' . e($account->user->username) . '
                            </span>
                        </div>';
                }

                $html .= '</div></div>';
                return $html;
            })


            ->addColumn('account_type_with_icon', function ($account) {
                $category = optional($account->subCategory)->accountCategory;
                $icon = $category ? '<i class="bi ' . $category->bi_icon . '" style="font-size:20px;color:' . $category->bi_icon_color . ';margin-right:5px;"></i>' : '';
                $categoryName = $category ? '<span style="font-size:16px;">' . $category->name . '</span>' : '<span style="font-size:16px;">No Category</span>';
                $subCategoryName = $account->subCategory ? '<span style="font-size:12px;color:#6c757d;"><br>' . $account->subCategory->name . '</span>' : '<span style="font-size:12px;color:#6c757d;"><br>No SubCategory</span>';
                return $icon . $categoryName . $subCategoryName;
            })
            ->addColumn('balance', function ($account) use ($currencyId) {
                // Keep your current per-currency chips
                $balances = DB::table('transactions')
                    ->select('currency_id', DB::raw("
                        SUM(CASE WHEN transaction_type='credit' THEN amount ELSE 0 END) -
                        SUM(CASE WHEN transaction_type='debit'  THEN amount ELSE 0 END) AS balance
                    "))
                    ->where('account_id', $account->id)
                    ->where('status', 'active')
                    ->groupBy('currency_id')
                    ->when($currencyId, function ($q) use ($currencyId) {
                        $q->havingRaw('currency_id = ?', [$currencyId]); // tighten display if a currency chosen
                    })
                    ->get();

                if ($balances->isEmpty()) return '0';

                $html = '';
                foreach ($balances as $b) {
                    $currency = \App\Models\Currency::find($b->currency_id);
                    $flag = $currency ? "<img src='/assets/flags/" . strtolower(substr($currency->code, 0, 2)) . ".svg' height='16' width='20' />" : '';
                    $color = $b->balance < 0 ? '#b23434' : '#2b2bc7';
                    $html .= "<b style='font-size:0.9rem;color:{$color}'>{$flag} " . number_format(abs($b->balance), 2) . "</b><br>";
                }
                return $html;
            })
            ->addColumn('contact_details', function ($account) {
                return "<div style='font-size:12px;'>"
                    . "<b>Contact:</b> " . e($account->contact) . "<br>"
                    . "<b>Address:</b> " . e($account->address) . "<br>"
                    . "<b>Company:</b> " . e($account->company) . "<br>"
                    . "<b>Created By:</b> " . (optional($account->user)->name ?? 'N/A')
                    . "</div>";
            })
            ->addColumn('actions', function ($account) {
                $show_url = route('admin.accounts.show', $account->id);
                $whatsapp_url = route('admin.accounts.send-whatsapp', $account->id);

                $actions = '';

                if (auth()->user()->can('view customers')) {
                    $actions .= '<a href="' . $show_url . '" class="btn btn-sm btn-outline-primary" title="View Account">
                        <i class="bi bi-eye" style="font-size:20px;"></i>
                    </a>';
                }

                if (auth()->user()->can('update customers')) {
                    $actions .= '<button type="button" class="btn btn-sm btn-outline-dark btn-preview-account" data-id="' . $account->id . '" title="Preview">
                        <i class="bi bi-printer" style="font-size:20px;"></i>
                    </button>
                    <button type="button" class="btn btn-sm btn-outline-warning btn-edit-account" data-id="' . $account->id . '" title="Edit">
                        <i class="bi bi-pencil" style="font-size:20px;"></i>
                    </button>';
                }

                if (auth()->user()->can('send-whatsapp customers')) {
                    $actions .= '<button type="button" class="btn btn-sm btn-outline-success btn-send-whatsapp" data-url="' . $whatsapp_url . '" title="Send WhatsApp">
                        <i class="bi bi-whatsapp" style="font-size:20px;"></i>
                    </button>';
                }

                // ✅ Only show Create User button if no user exists yet
                if (auth()->user()->can('create customers') && !$account->user_id && $account->account_sub_category_id == 1) {
                    $actions .= '<button type="button" class="btn btn-sm btn-outline-info btn-create-user"
                 data-id="' . $account->id . '" title="Create User">
                <i class="bi bi-person-plus" style="font-size:20px;"></i>
             </button>';
                }

                return $actions;
            })


            ->rawColumns(['name_with_profile', 'account_type_with_icon', 'balance', 'contact_details', 'actions'])
            ->make(true);
    }

    public function createUserForAccount(Request $request)
    {
        $request->validate([
            'account_id' => 'required|exists:accounts,id',
            'name' => 'required|string|max:255',
            'username' => 'required|string|max:255|unique:users,username',
            'password' => 'required|string|min:6',
            'repeat_password' => 'required|same:password',
            'permissions' => 'array'
        ]);

        DB::beginTransaction();
        try {
            // Create user
            $user = new User();
            $user->name = $request->name;
            $user->username = $request->username;
            $user->account_type = 'client';
            $user->account_id = $request->account_id;
            $user->created_by = auth()->id();
            $user->password = Hash::make($request->password);
            $user->is_active = true;
            $user->save();

            // Assign "client" role
            $clientRole = Role::firstOrCreate(['name' => 'client']);
            $user->assignRole($clientRole);

            // (Optional) Attach permissions if any passed
            if ($request->filled('permissions')) {
                foreach ($request->permissions as $permName) {
                    $permission = \Spatie\Permission\Models\Permission::firstOrCreate(['name' => $permName]);
                    $user->givePermissionTo($permission);
                }
            }

            // Link to account
            $account = Account::findOrFail($request->account_id);
            $account->user_id = $user->id;
            $account->save();

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Client user created and linked successfully!'
            ]);
        } catch (Exception $e) {
            DB::rollBack();
            Log::error('User creation error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Failed to create and link user.'
            ], 500);
        }
    }


    public function getAccountInfo($id)
    {
        $account = Account::select('id', 'name', 'code')->findOrFail($id);
        return response()->json($account);
    }
}
