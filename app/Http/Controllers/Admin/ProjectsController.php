<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Account;
use App\Models\Currency;
use App\Models\Employee;
use App\Models\EmployeeAttendance;
use App\Models\Expense;
use App\Models\Project;
use App\Models\ProjectProfitShareDetail;
use App\Models\Transaction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Yajra\DataTables\Facades\DataTables;

class ProjectsController extends Controller
{
    public function index()
    {
        // You can later filter clients by AccountSubCategory = customer
        $clients    = Account::active()->where('account_sub_category_id', 1)->get();
        $currencies = Currency::all();

        return view('admin.projects.index', compact('clients', 'currencies'));
    }

    public function data(Request $request)
    {
        $query = Project::with(['clientAccount', 'currency']);

        // Optional future filters
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('client_account_id')) {
            $query->where('client_account_id', $request->client_account_id);
        }

        if ($request->filled('from_date') && $request->filled('to_date')) {
            $query->whereBetween('start_date', [$request->from_date, $request->to_date]);
        }

        return DataTables::of($query)
            ->addIndexColumn()
            ->addColumn('client_display', function (Project $project) {
                if (!$project->clientAccount) {
                    return '<span class="text-muted">N/A</span>';
                }

                return '<span class="fw-bold text-primary">' . $project->clientAccount->name . '</span>';
            })
            ->addColumn('project_name_with_dates', function (Project $project) {
                $start = $project->start_date ? shamsi($project->start_date) : '-';
                $end   = $project->end_date ? shamsi($project->end_date) : '...';
                return '<a href="' . route('admin.projects.details', $project->id) . '" class="text-decoration-none text-dark">
                        <span class="fw-bold">' . e($project->name) . '</span><br>'
                        . ($project->location ? '<span class="text-muted small"><i class="bi bi-geo-alt"></i> ' . e($project->location) . '</span><br>' : '') . '
                        <span class="text-muted">' . $start . ' → ' . $end . '</span>
                    </a>';
            })
            ->addColumn('currency_code', function (Project $project) {
                return $project->currency?->code ?? '';
            })
            ->addColumn('contract_amount_formatted', function (Project $project) {
                $code = $project->currency?->code ?? '';
                return '<span class="fw-bold">' . e($code) . ' ' . number_format($project->contract_amount, 2) . '</span>';
            })
            ->addColumn('total_expenses_formatted', function (Project $project) {
                $code = $project->currency?->code ?? '';
                return '<span class="text-danger">' . e($code) . ' ' . number_format($project->total_expenses, 2) . '</span>';
            })
            ->addColumn('total_profit_formatted', function (Project $project) {
                $status = $project->status;
                $code = $project->currency?->code ?? '';
                $class = $project->total_profit >= 0 ? 'text-success' : 'text-danger';
                $total_profit = $status === 'completed' ? $project->total_profit : 0;
                return '<span class="' . $class . '">' . e($code) . ' ' . number_format($total_profit, 2) . '</span>';
            })
            ->addColumn('status_badge', function (Project $project) {
                return match ($project->status) {
                    'pending'     => '<span class="badge bg-warning">Pending</span>',
                    'in_progress' => '<span class="badge bg-info text-dark">In Progress</span>',
                    'completed'   => '<span class="badge bg-success">Completed</span>',
                    'cancelled'   => '<span class="badge bg-danger">Cancelled</span>',
                    default       => '<span class="badge bg-secondary">' . e($project->status) . '</span>',
                };
            })
            ->addColumn('actions', function (Project $project) {
                return '<div class="dropdown">
                    <button class="btn btn-sm btn-light border dropdown-toggle" type="button" data-bs-toggle="dropdown">
                        <i class="bi bi-three-dots-vertical"></i>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li>
                            <a href="javascript:void(0);" class="dropdown-item btn-view" data-id="' . $project->id . '">
                                <i class="bi bi-eye me-2 text-primary"></i> View
                            </a>
                        </li>
                        <li>
                            <a href="javascript:void(0);" class="dropdown-item btn-edit" data-id="' . $project->id . '">
                                <i class="bi bi-pencil-square me-2 text-warning"></i> Edit
                            </a>
                        </li>
                        <li>
                            <a href="javascript:void(0);" class="dropdown-item btn-delete" data-id="' . $project->id . '">
                                <i class="bi bi-trash me-2 text-danger"></i> Delete
                            </a>
                        </li>
                    </ul>
                </div>';
            })
            ->rawColumns([
                'project_name_with_dates',
                'client_display',
                'contract_amount_formatted',
                'total_expenses_formatted',
                'total_profit_formatted',
                'status_badge',
                'actions',
            ])
            ->make(true);
    }

    public function store(Request $request)
    {
        $data = $this->validateRequest($request);

        $data['created_by']     = Auth::id();
        $data['total_expenses'] = 0;
        $data['total_profit']   = 0;

        $project = Project::create($data);

        // ============================
        //  CREATE DEBIT TRANSACTION
        // ============================
        Transaction::create([
            'table_name'      => 'projects',
            'table_row_id'    => $project->id,
            'account_id'      => $project->client_account_id,
            'currency_id'     => $project->currency_id,
            'amount'          => $project->contract_amount,
            'transaction_type' => 'debit',
            'is_cash'         => false,
            'note'            => 'Project Contract Amount',
            'status'          => 'active',
            'is_visible'      => true,
            'created_by'      => Auth::id(),
        ]);

        return response()->json([
            'status'  => 'success',
            'message' => 'Project created successfully.',
            'data'    => $project,
        ]);
    }

    public function show(Project $project)
    {
        // Return only the fields needed by the form
        return response()->json([
            'id'                => $project->id,
            'name'              => $project->name,
            'code'              => $project->code,
            'client_account_id' => $project->client_account_id,
            'location'          => $project->location,
            'start_date'        => optional($project->start_date)->format('Y-m-d'),
            'end_date'          => optional($project->end_date)->format('Y-m-d'),
            'status'            => $project->status,
            'currency_id'       => $project->currency_id,
            'contract_amount'   => $project->contract_amount,
            'description'       => $project->description,
        ]);
    }

    public function update(Request $request, Project $project)
    {
        $data = $this->validateRequest($request, $project->id);

        $oldClientId   = $project->client_account_id;
        $oldAmount     = $project->contract_amount;
        $oldCurrencyId = $project->currency_id;

        $project->update($data);
        $transaction = Transaction::where('table_name', 'projects')
            ->where('table_row_id', $project->id)
            ->first();

        if (!$transaction) {
            Transaction::create([
                'table_name'       => 'projects',
                'table_row_id'     => $project->id,
                'account_id'       => $project->client_account_id,
                'currency_id'      => $project->currency_id,
                'amount'           => $project->contract_amount,
                'transaction_type' => 'debit',
                'is_cash'          => false,
                'note'             => 'Project Contract Amount (Auto-created)',
                'status'           => 'active',
                'is_visible'       => true,
                'created_by'       => Auth::id(),
            ]);

            return response()->json([
                'status'  => 'success',
                'message' => 'Project updated successfully. Missing transaction recreated.',
            ]);
        }

        if ($project->client_account_id != $oldClientId) {
            $transaction->account_id = $project->client_account_id;
        }

        if ($project->contract_amount != $oldAmount) {
            $transaction->amount = $project->contract_amount;
        }

        if ($project->currency_id != $oldCurrencyId) {
            $transaction->currency_id = $project->currency_id;
        }

        $transaction->save();
        return response()->json([
            'status'  => 'success',
            'message' => 'Project updated successfully.',
        ]);
    }

    /**
     * A deleted project leaves nothing behind: its payments, expenses (wages too), materials used,
     * attendance, profit shares and every transaction they made go with it.
     */
    public function destroy(Project $project)
    {
        DB::transaction(function () use ($project) {
            $ids = fn (string $table) => DB::table($table)->where('project_id', $project->id)->pluck('id')->all();
            $paymentIds = $ids('project_payments');
            $expenseIds = $ids('expenses');
            $materialIds = $ids('project_materials');
            $shareIds = $ids('project_profit_share_details');

            $remove = fn (array $tables, array $rowIds) => $rowIds
                ? Transaction::whereIn('table_name', $tables)->whereIn('table_row_id', $rowIds)->delete() : 0;
            Transaction::where('table_name', 'projects')->where('table_row_id', $project->id)->delete();
            $remove(['project_payment', 'project_payments'], $paymentIds);
            $remove(['project_expense', 'expenses'], $expenseIds);
            $remove(['project_materials', 'project_material'], $materialIds);
            $remove(['project_profit_share_details'], $shareIds);

            DB::table('expenses')->where('project_id', $project->id)->delete();
            DB::table('employee_attendances')->where('project_id', $project->id)->delete();
            DB::table('project_payments')->where('project_id', $project->id)->delete();
            DB::table('project_materials')->where('project_id', $project->id)->delete();
            DB::table('project_profit_share_details')->where('project_id', $project->id)->delete();
            DB::table('project_employee')->where('project_id', $project->id)->delete();

            $project->delete();
        });

        return response()->json([
            'status'  => 'success',
            'message' => 'Project deleted successfully.',
        ]);
    }

    protected function validateRequest(Request $request, $projectId = null): array
    {
        return $request->validate([
            'name'              => ['required', 'string', 'max:255'],
            'code'              => [
                'required',
                'string',
                'max:50',
                Rule::unique('projects', 'code')->ignore($projectId),
            ],
            'client_account_id' => ['required', 'exists:accounts,id'],
            'location'          => ['nullable', 'string', 'max:255'],
            'start_date'        => ['required', 'date'],
            'end_date'          => ['nullable', 'date', 'after_or_equal:start_date'],
            'status'            => ['required', Rule::in(['pending', 'in_progress', 'completed', 'cancelled'])],
            'currency_id'       => ['required', 'exists:currencies,id'],
            'contract_amount'   => ['required', 'numeric', 'min:0'],
            'description'       => ['nullable', 'string'],
        ]);
    }

    /** The project's money (see Project::financials), for the overview to refresh after a change. */
    public function financials(Project $project)
    {
        return response()->json($project->financials());
    }

    public function details(Project $project)
    {
        // Load relations
        $project->load([
            'clientAccount',
            'currency',
            'employees',
            'materials',
            'expenses.paidFromAccount',
            'payments',
            'profitShares',
        ]);

        // -----------------------------------------
        // 1. Attendance History
        // -----------------------------------------
        $attendanceHistory = EmployeeAttendance::where('project_id', $project->id)
            ->with('employee')
            ->orderBy('date')
            ->get();

        // All employees + assigned
        $employees         = Employee::orderBy('id')->get();
        $assignedEmployees = $project->employees;

        // -----------------------------------------
        // 2. Generate Date Range (for whole project)
        // -----------------------------------------
        $start = new \DateTime($project->start_date);
        $end   = new \DateTime($project->end_date ?? now());

        // include end date
        $end->modify('+1 day');

        $period = new \DatePeriod($start, new \DateInterval('P1D'), $end);

        $attendanceDates = [];
        foreach ($period as $d) {
            $attendanceDates[] = $d->format('Y-m-d');
        }

        // alias for any old Blade that still uses $dates
        $dates = $attendanceDates;

        // -----------------------------------------
        // 3. Load Attendance Records
        // -----------------------------------------
        $attendanceRecords = EmployeeAttendance::where('project_id', $project->id)->get();

        // -----------------------------------------
        // 4. Build Attendance Map
        //     Format: $attendanceMap[employee_id][date] = status
        // -----------------------------------------
        $attendanceMap = [];

        foreach ($attendanceRecords as $a) {
            $date = \Carbon\Carbon::parse($a->date)->format('Y-m-d');

            if (!isset($attendanceMap[$a->employee_id])) {
                $attendanceMap[$a->employee_id] = [];
            }

            // store only status string
            $attendanceMap[$a->employee_id][$date] = $a->status;
        }

        // -----------------------------------------
        // 5. Accounts, currencies, clients
        // -----------------------------------------
        $accounts   = Account::where('is_safe', true)->orderBy('id')->get();
        $financials = $project->financials();
        $currencies = Currency::where('id', $project->currency_id)->get();
        $clients    = Account::active()->where('id', $project->client_account_id)->get();

        // -----------------------------------------
        // 6. Return View
        // -----------------------------------------
        return view('admin.projects.details', compact(
            'project',
            'attendanceHistory',
            'employees',
            'accounts',
            'currencies',
            'clients',
            'assignedEmployees',
            'attendanceDates',
            'attendanceMap',
            'dates' // <— keeps old references happy
        , 'financials'));
    }


    public function saveFullAttendance(Request $request, Project $project)
    {
        $request->validate([
            'attendance' => 'required|array',
        ]);

        foreach ($request->attendance as $empId => $days) {

            foreach ($days as $date => $status) {

                // If empty status → delete attendance
                if (!$status) {
                    EmployeeAttendance::where('employee_id', $empId)
                        ->where('project_id', $project->id)
                        ->whereDate('date', $date)
                        ->delete();
                    continue;
                }

                // Insert OR update. An employee has one attendance a day (unique employee_id + date), so the
                // day's row is updated whichever project, or none, it was saved under before.
                $values = [
                    'project_id' => $project->id,
                    'check_in'   => '08:30:00',
                    'check_out'  => '16:30:00',
                    'status'     => $status,
                    'hours'      => $status === 'half_day' ? 4 : 8,
                ];
                $row = EmployeeAttendance::where('employee_id', $empId)->whereDate('date', $date)->first();
                $row ? $row->update($values) : EmployeeAttendance::create(['employee_id' => $empId, 'date' => $date] + $values);
            }
        }

        return response()->json(['message' => 'Attendance updated successfully']);
    }


    public function assignEmployee(Request $request, Project $project)
    {
        $data = $request->validate([
            'employee_id'  => ['required', 'exists:employees,id'],
            'role'         => ['nullable', 'string', 'max:255'],
            'share_weight' => ['nullable', 'numeric', 'min:0'],
            'is_lead'      => ['nullable', 'boolean'],
        ]);

        $employeeId = $data['employee_id'];
        $isLead     = (bool)($data['is_lead'] ?? false);

        // If this employee is lead, reset others
        if ($isLead) {
            $project->employees()->updateExistingPivot(
                $project->employees->pluck('id')->toArray(),
                ['is_lead' => false]
            );
        }

        // Attach or update pivot
        $project->employees()->syncWithoutDetaching([
            $employeeId => [
                'role'         => $data['role'] ?? null,
                'share_weight' => $data['share_weight'] ?? 1,
                'is_lead'      => $isLead,
            ],
        ]);

        // NOTE: Accounting for profit-share will be added later (as per your choice B)

        return response()->json([
            'message' => 'Employee assigned to project successfully.',
        ]);
    }

    public function removeEmployee(Project $project, Employee $employee)
    {
        $project->employees()->detach($employee->id);

        return response()->json([
            'message' => 'Employee removed from project successfully.',
        ]);
    }

    public function markCompleted(Project $project)
    {
        DB::beginTransaction();

        try {

            // ---------------------------------------------
            // A. Validate attendance for every assigned day
            // ---------------------------------------------
            $start = $project->start_date->format('Y-m-d');
            $end   = ($project->end_date ?? now())->format('Y-m-d');

            $period = new \DatePeriod(
                new \DateTime($start),
                new \DateInterval('P1D'),
                (new \DateTime($end))->modify('+1 day')
            );

            $assignedIds = $project->employees()->pluck('employees.id')->toArray();

            foreach ($assignedIds as $empId) {
                foreach ($period as $d) {
                    $date = $d->format('Y-m-d');

                    $exists = EmployeeAttendance::where('employee_id', $empId)
                        ->whereDate('date', $date)
                        ->where('project_id', $project->id)
                        ->exists();

                    if (!$exists) {

                        $emp = \App\Models\Employee::find($empId);
                        $empName = $emp ? $emp->name : "Employee #$empId";

                        return response()->json([
                            'message' => "Attendance missing for {$empName} on {$date}. Please fill attendance before completing."
                        ], 422);
                    }
                }
            }

            // ---------------------------------------------
            // B. Salary-based wage calculation (daily & monthly)
            // ---------------------------------------------
            $totalExtraExpenses = 0;

            foreach ($project->employees as $emp) {

                // Working days = any non-absent attendance
                $workingDays = EmployeeAttendance::where('employee_id', $emp->id)
                    ->where('project_id', $project->id)
                    ->whereIn('status', ['present', 'half_day', 'on_site'])
                    ->count();

                if ($workingDays === 0) {
                    continue;
                }

                // Calculate wage
                $wageAmount = 0;

                if ($emp->salary_type === 'daily') {

                    $dailyRate = $emp->daily_wage ?? 0;
                    $wageAmount = $workingDays * $dailyRate;
                } elseif ($emp->salary_type === 'monthly') {

                    $monthly = $emp->monthly_salary ?? 0;
                    $perDay  = $monthly / 30;
                    $wageAmount = round($workingDays * $perDay, 2);
                }

                if ($wageAmount > 0) {

                    // --------------------------
                    // Add expense record
                    // --------------------------
                    $expense = Expense::create([
                        'expense_type' => 'project',
                        'project_id' => $project->id,
                        'expense_date' => now()->format('Y-m-d'),
                        'amount' => $wageAmount,
                        'currency_id' => $project->currency_id,
                        'employee_id' => $emp->id,
                        'paid_from_account_id' => \App\Models\Account::where('is_safe', true)->orderBy('id')->value('id'), // the main safe
                        'description' => "{$emp->name} - Project Wage ({$workingDays} days)",
                    ]);

                    // --------------------------
                    // Credit employee account
                    // --------------------------
                    Transaction::create([
                        'table_name' => 'expenses',
                        'table_row_id' => $expense->id,
                        'account_id' => $emp->account_id,
                        'currency_id' => $project->currency_id,
                        'amount' => $wageAmount,
                        'transaction_type' => 'credit',
                        'note' => "Project Wage Payment",
                        'status' => 'active',
                        'is_visible' => true,
                        'created_by' => Auth::id(),
                    ]);

                    $totalExtraExpenses += $wageAmount;
                }
            }

            // the totals from the records, wages included
            $project->syncTotals();


            // ---------------------------------------------
            // C. Profit share (10% of NET profit)
            // ---------------------------------------------
            $netProfit = $project->financials()['profit'];
            if ($netProfit < 0) $netProfit = 0;

            $profitPool = $netProfit * Project::PROFIT_SHARE_RATE;

            $employees = $project->employees()->withPivot('share_weight')->get();
            $totalWeight = $employees->sum('pivot.share_weight');

            foreach ($employees as $emp) {

                $weight = $emp->pivot->share_weight;
                $amount = ($totalWeight > 0)
                    ? round($profitPool * ($weight / $totalWeight), 2)
                    : 0;

                if ($amount <= 0) continue;

                // Save profit share detail
                $profitShare = ProjectProfitShareDetail::create([
                    'project_id' => $project->id,
                    'employee_id' => $emp->id,
                    'share_weight' => $weight,
                    'share_percent' => ($weight / $totalWeight) * 100,
                    'amount' => $amount,
                    'created_by' => Auth::id(),
                ]);

                // Credit transaction
                Transaction::create([
                    'table_name' => 'project_profit_share_details',
                    'table_row_id' => $profitShare->id,
                    'account_id' => $emp->account_id,
                    'currency_id' => $project->currency_id,
                    'amount' => $amount,
                    'transaction_type' => 'credit',
                    'note' => '10% Profit Share',
                    'status' => 'active',
                    'is_visible' => true,
                    'created_by' => Auth::id(),
                ]);
            }

            // ---------------------------------------------
            // D. Mark project as completed
            // ---------------------------------------------
            $project->update(['status' => 'completed']);

            DB::commit();

            return response()->json([
                'message' => 'Project completed. Wages + expenses posted and 10% profit shared.',
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'message' => 'Error completing project',
                'error'   => $e->getMessage()
            ], 500);
        }
    }


    public function storeClient(Request $request)
    {
        if (!$request->expectsJson()) {
            return response()->json(['error' => 'Force JSON'], 400);
        }

        $request->validate([
            'name' => 'required|string|max:255',
            'create_account_sub_category_id' => 'required|integer|in:1,2,3,5',
            'contact' => 'nullable|string|max:255',
            'address' => 'nullable|string|max:255',
            'company' => 'nullable|string|max:255',
        ]);

        // Count existing clients (sub_category = 1)
        $clientNumber = Account::where('account_sub_category_id', 1)->count() + 1;

        // Generate client code
        $generatedCode = Account::nextCode($clientNumber);

        // Create account
        $client = new Account();
        $client->name = $request->name;
        $client->account_sub_category_id = $request->create_account_sub_category_id;
        $client->code = $generatedCode;
        $client->contact = $request->contact;
        $client->address = $request->address;
        $client->company = $request->company;

        // Icons
        $client->bi_icon = 'bi-person';
        $client->bi_icon_color = 'primary';

        $client->created_by = Auth::id();
        $client->save();

        return response()->json([
            'message' => 'Client created successfully',
            'data'    => $client
        ], 200);
    }
}
