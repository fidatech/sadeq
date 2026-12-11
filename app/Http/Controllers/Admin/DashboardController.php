<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Account;
use App\Models\Transaction;
use App\Models\Currency;
use App\Models\Exchange;
use App\Models\ExchangeRate;
use App\Models\Expense;
use App\Models\Project;
use App\Models\Remittance;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index()
    {
        $totalCustomers = Account::where('account_sub_category_id', 1)
            ->where('accounts.is_active', true)
            ->count();
        $totalEmployees = Account::where('account_sub_category_id', 13)
            ->where('accounts.is_active', true)
            ->count();
        $totalProjects = Project::count();
        $totalSafe = Account::whereIn('account_sub_category_id', [5, 10])
            ->where('accounts.is_active', true)
            ->count();

        $currencies = Currency::all();

        $currencies = Currency::where('is_active', true)->get();

        $safeTotals = $currencies->mapWithKeys(function ($currency) {
            $total = Transaction::where('currency_id', $currency->id)
                ->whereHas('account', fn($q) => $q->where('account_sub_category_id', 5)->where('accounts.is_active', true))
                ->selectRaw("SUM(CASE WHEN transaction_type = 'credit' THEN amount ELSE -amount END) as total")
                ->value('total') ?? 0;

            return [$currency->code => round($total, 2)];
        });
        $purchaseTotals = $currencies->mapWithKeys(function ($currency) {
            $total = Transaction::where('currency_id', $currency->id)
                ->whereHas('account', fn($q) => $q->where('account_sub_category_id', 10)->where('accounts.is_active', true))
                ->selectRaw("SUM(CASE WHEN transaction_type = 'credit' THEN amount ELSE -amount END) as total")
                ->value('total') ?? 0;

            return [$currency->code => round($total, 2)];
        });
        $creditors = [];
        $debtors = [];
        $companyExpenses = [];
        $projectExpenses = [];

        foreach ($currencies as $currency) {
            $creditorTotal = 0;
            $debtorTotal = 0;

            $accounts = Account::whereIn('account_sub_category_id', [1, 2, 3]) // Customer types
                ->where('is_active', true)
                ->with(['transactions' => function ($q) use ($currency) {
                    $q->where('currency_id', $currency->id);
                }])
                ->get();

            foreach ($accounts as $account) {
                $credit = $account->transactions->where('transaction_type', 'credit')->sum('amount');
                $debit = $account->transactions->where('transaction_type', 'debit')->sum('amount');
                $balance = $credit - $debit;

                if ($balance > 0) {
                    $creditorTotal += $balance;
                } elseif ($balance < 0) {
                    $debtorTotal += abs($balance);
                }
            }

            $creditors[$currency->code] = round($creditorTotal, 2);
            $debtors[$currency->code] = round($debtorTotal, 2);
        }

        foreach ($currencies as $currency) {
            $companyTotal = Expense::whereNull('project_id')
                ->where('currency_id', $currency->id)
                ->where('status', 'approved')
                ->sum('amount');

            $projectTotal = Expense::whereNotNull('project_id')
                ->where('currency_id', $currency->id)
                ->where('status', 'approved')
                ->sum('amount');

            $companyExpenses[$currency->code]  = round($companyTotal, 2);
            $projectExpenses[$currency->code]  = round($projectTotal, 2);
        }
        return view('admin.dashboard', compact(
            'totalCustomers',
            'totalEmployees',
            'totalProjects',
            'totalSafe',

            'safeTotals',
            'purchaseTotals',
            'creditors',
            'debtors',
            'currencies',
            'companyExpenses',
            'projectExpenses'
        ));
    }


    public function transactionChartData(Request $request)
    {
        // Use custom range if provided, otherwise fallback to the last 30 days
        if ($request->filled('start_date') && $request->filled('end_date')) {
            $startDate = Carbon::parse($request->start_date)->startOfDay();
            $endDate   = Carbon::parse($request->end_date)->endOfDay();
        } else {
            $startDate = now()->subDays(29)->startOfDay();
            $endDate   = now()->endOfDay();
        }

        $dates = collect(
            new \DatePeriod(
                $startDate,
                new \DateInterval('P1D'),
                $endDate->copy()->addDay()
            )
        )->map(fn($d) => $d->format('Y-m-d'));

        $labels = $dates->map(fn($d) => date('d M', strtotime($d)))->values()->all();
        $credit = [];
        $debit  = [];

        foreach ($dates as $date) {
            $query = Transaction::whereDate('created_at', $date)
                ->whereHas('account', fn($q) => $q->where('accounts.is_active', true));

            if ($request->filled('currency_id')) {
                $query->where('currency_id', $request->currency_id);
            }

            if ($request->filled('account_type')) {
                $query->whereHas('account', fn($q) => $q->where('account_sub_category_id', $request->account_type));
            }

            $credit[] = $query->clone()->where('transaction_type', 'credit')->sum('amount');
            $debit[]  = $query->clone()->where('transaction_type', 'debit')->sum('amount');
        }

        return response()->json([
            'labels' => $labels,
            'credit' => $credit,
            'debit'  => $debit,
        ]);
    }
}
