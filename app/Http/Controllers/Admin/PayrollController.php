<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Employee;
use App\Models\EmployeeAttendance;
use App\Models\SalaryPayment;
use App\Models\Account;
use App\Models\Currency;
use App\Models\Transaction;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Morilog\Jalali\Jalalian;

class PayrollController extends Controller
{
    // ============================================
    // INDEX PAGE
    // ============================================
    public function index()
    {
        $cashAccounts = Account::where('is_safe', true)
            ->where('account_sub_category_id', 5)
            ->orderBy('name')
            ->get();

        $currencies = Currency::orderBy('code')->get();

        $nowJ = Jalalian::now();

        return view('admin.payroll.index', compact(
            'cashAccounts',
            'currencies'
        ))->with([
            'currentYear'  => $nowJ->getYear(),
            'currentMonth' => $nowJ->getMonth(),
        ]);
    }

    // ============================================
    // HELPERS
    // ============================================
    private function isFutureShamsi(int $year, int $month): bool
    {
        $now = Jalalian::now();
        return ($year > $now->getYear()) || ($year === $now->getYear() && $month > $now->getMonth());
    }

    private function shamsiRangeToGregorian(int $year, int $month): array
    {
        $jalaliStart = new Jalalian($year, $month, 1);

        $start = $jalaliStart->toCarbon()->startOfDay();
        $end   = $jalaliStart->addMonths(1)->subDays(1)->toCarbon()->endOfDay();

        return [$start, $end];
    }

    private function countFridaysInRange(Carbon $start, Carbon $end): int
    {
        $count = 0;
        $cursor = $start->copy()->startOfDay();

        while ($cursor <= $end) {
            if ($cursor->dayOfWeek === Carbon::FRIDAY) {
                $count++;
            }
            $cursor->addDay();
        }

        return $count;
    }

    // ============================================
    // GENERATE PAYROLL FOR MONTH (SHAMSI)
    // ============================================
    public function generate(Request $request)
    {
        $request->validate([
            'month' => 'required|integer|min:1|max:12',
            'year'  => 'required|integer|min:1300|max:1600',
        ]);

        $month = (int) $request->month;
        $year  = (int) $request->year;

        // 🔒 Block future Shamsi months
        if ($this->isFutureShamsi($year, $month)) {
            return response()->json([
                'message' => 'Future month is locked.',
            ], 422);
        }

        [$start, $end] = $this->shamsiRangeToGregorian($year, $month);
        $fridayCount = $this->countFridaysInRange($start, $end);

        $employees = Employee::where('is_active', 1)->orderBy('id')->get();

        $rows = [];

        foreach ($employees as $emp) {

            $attendance = EmployeeAttendance::where('employee_id', $emp->id)
                ->whereBetween('date', [$start, $end])
                ->get();

            $present = $attendance->where('status', 'present')->count();
            $half    = $attendance->where('status', 'half_day')->count();
            $absent  = $attendance->where('status', 'absent')->count();

            // ✅ Fridays are payable: auto count as PRESENT
            $present += $fridayCount;

            // Salary calculation
            if ($emp->salary_type === 'daily') {
                $salary = ($present * ($emp->daily_wage ?? 0))
                        + ($half * (($emp->daily_wage ?? 0) / 2));
            } else {
                $monthly = (float) ($emp->monthly_salary ?? 0);
                $perDay  = $monthly / 30;
                $salary  = ($present * $perDay)
                         + ($half * ($perDay / 2));
            }

            $paid = SalaryPayment::where('employee_id', $emp->id)
                ->where('month', $month) // shamsi month stored
                ->where('year', $year)   // shamsi year stored
                ->exists();

            $rows[] = [
                'employee_id'   => $emp->id,
                'employee_name' => $emp->name,
                'salary_type'   => $emp->salary_type,
                'daily_wage'    => $emp->daily_wage,
                'monthly_salary'=> $emp->monthly_salary,
                'present_days'  => $present,
                'half_days'     => $half,
                'absent_days'   => $absent,
                'salary_amount' => round($salary, 2),
                'is_paid'       => $paid,
                'employee_account_id' => $emp->account_id,
            ];
        }

        return response()->json([
            'data'  => $rows,
            'month' => $month,
            'year'  => $year,
        ]);
    }

    // ============================================
    // PAY SINGLE EMPLOYEE
    // ============================================
    public function pay(Request $request)
    {
        $validated = $request->validate([
            'employee_id'         => 'required|exists:employees,id',
            'employee_account_id' => 'required|exists:accounts,id',
            'cash_account_id'     => 'required|exists:accounts,id',
            'currency_id'         => 'required|exists:currencies,id',
            'month'               => 'required|integer|min:1|max:12',
            'year'                => 'required|integer|min:1300|max:1600',
            'present_days'        => 'required|integer|min:0',
            'half_days'           => 'required|integer|min:0',
            'absent_days'         => 'required|integer|min:0',
            'salary_amount'       => 'required|numeric',
            'notes'               => 'nullable|string',
        ]);

        // 🔒 Block salary <= 0
        if ($validated['salary_amount'] <= 0) {
            return response()->json([
                'success' => false,
                'message' => 'Salary must be greater than 0 before payment.',
            ], 422);
        }

        // 🔒 Block future shamsi month payment too
        if ($this->isFutureShamsi((int)$validated['year'], (int)$validated['month'])) {
            return response()->json([
                'success' => false,
                'message' => 'Future month is locked.',
            ], 422);
        }

        DB::beginTransaction();

        try {
            $alreadyPaid = SalaryPayment::where('employee_id', $validated['employee_id'])
                ->where('month', $validated['month'])
                ->where('year', $validated['year'])
                ->exists();

            if ($alreadyPaid) {
                return response()->json([
                    'success' => false,
                    'message' => 'Salary already paid for this employee.',
                ], 422);
            }

            // Create salary record
            $salaryPayment = SalaryPayment::create([
                'employee_id'         => $validated['employee_id'],
                'cash_account_id'     => $validated['cash_account_id'],
                'employee_account_id' => $validated['employee_account_id'],
                'currency_id'         => $validated['currency_id'],
                'payment_date'        => now()->toDateString(),
                'present_days'        => $validated['present_days'],
                'half_days'           => $validated['half_days'],
                'absent_days'         => $validated['absent_days'],
                'salary_amount'       => $validated['salary_amount'],
                'month'               => $validated['month'], // shamsi
                'year'                => $validated['year'],  // shamsi
                'notes'               => $validated['notes'] ?? null,
                'created_by'          => Auth::id(),
            ]);

            $amount     = $validated['salary_amount'];
            $currencyId = $validated['currency_id'];
            $empAccId   = $validated['employee_account_id'];

            $description = "Salary payment for Shamsi {$validated['month']}/{$validated['year']}";

            // (Keep your debit commented as-is)

            // Credit employee
            Transaction::create([
                'table_name'      => 'salary_payments',
                'table_row_id'    => $salaryPayment->id,
                'account_id'      => $empAccId,
                'currency_id'     => $currencyId,
                'amount'          => $amount,
                'transaction_type'=> 'credit',
                'note'            => $description,
                'is_cash'         => true,
                'status'          => 'active',
                'is_visible'      => true,
                'created_by'      => Auth::id(),
            ]);

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Salary paid successfully.',
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Error: ' . $e->getMessage(),
            ], 500);
        }
    }

    // ============================================
    // PAY ALL EMPLOYEES (SKIP ZERO SALARY)
    // ============================================
    public function payAll(Request $request)
    {
        $request->validate([
            'month' => 'required|integer|min:1|max:12',
            'year'  => 'required|integer|min:1300|max:1600',
        ]);

        $month = (int) $request->month;
        $year  = (int) $request->year;

        // 🔒 Block future shamsi month
        if ($this->isFutureShamsi($year, $month)) {
            return response()->json([
                'success' => false,
                'message' => 'Future month is locked.',
            ], 422);
        }

        [$start, $end] = $this->shamsiRangeToGregorian($year, $month);
        $fridayCount = $this->countFridaysInRange($start, $end);

        $employees = Employee::where('is_active', 1)->orderBy('id')->get();

        DB::beginTransaction();

        try {
            foreach ($employees as $emp) {

                // Skip if already paid
                $already = SalaryPayment::where('employee_id', $emp->id)
                    ->where('month', $month)
                    ->where('year', $year)
                    ->exists();

                if ($already) continue;
                if (!$emp->account_id) continue;

                $attendance = EmployeeAttendance::where('employee_id', $emp->id)
                    ->whereBetween('date', [$start, $end])
                    ->get();

                $present = $attendance->where('status', 'present')->count();
                $half    = $attendance->where('status', 'half_day')->count();
                $absent  = $attendance->where('status', 'absent')->count();

                // ✅ Fridays payable
                $present += $fridayCount;

                // Salary calculation
                if ($emp->salary_type === 'daily') {
                    $salary = ($present * ($emp->daily_wage ?? 0))
                            + ($half * (($emp->daily_wage ?? 0) / 2));
                } else {
                    $monthly = (float) ($emp->monthly_salary ?? 0);
                    $perDay  = $monthly / 30;
                    $salary  = ($present * $perDay)
                             + ($half * ($perDay / 2));
                }

                // Skip if salary <= 0
                if ($salary <= 0) continue;

                // Create salary record (keep your defaults)
                $payment = SalaryPayment::create([
                    'employee_id'         => $emp->id,
                    'employee_account_id' => $emp->account_id,
                    'cash_account_id'     => 1, // default cash
                    'currency_id'         => 1, // default currency
                    'payment_date'        => now()->toDateString(),
                    'present_days'        => $present,
                    'half_days'           => $half,
                    'absent_days'         => $absent,
                    'salary_amount'       => round($salary, 2),
                    'month'               => $month, // shamsi
                    'year'                => $year,  // shamsi
                    'created_by'          => Auth::id(),
                ]);

                // (Keep debit commented as-is)

                // Credit
                Transaction::create([
                    'table_name'      => 'salary_payments',
                    'table_row_id'    => $payment->id,
                    'account_id'      => $emp->account_id,
                    'currency_id'     => 1,
                    'amount'          => round($salary, 2),
                    'transaction_type'=> 'credit',
                    'status'          => 'active',
                    'is_visible'      => true,
                    'created_by'      => Auth::id(),
                ]);
            }

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'All pending salaries paid successfully.'
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Error: ' . $e->getMessage()
            ], 500);
        }
    }
}
