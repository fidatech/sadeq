<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Employee;
use App\Models\Account;
use App\Models\AccountSubCategory;
use Illuminate\Http\Request;
use Yajra\DataTables\Facades\DataTables;

class EmployeesController extends Controller
{
    public function index()
    {
        return view('admin.employees.index');
    }

    public function data(Request $request)
    {
        $query = Employee::query()->orderBy('id', 'desc');

        return DataTables::of($query)
            ->addIndexColumn()
            ->addColumn('actions', function ($row) {
                return '
                    <button data-id="' . $row->id . '" class="btn btn-sm btn-primary btnEdit">
                        <i class="bi bi-pencil"></i>
                    </button>
                    <button data-id="' . $row->id . '" class="btn btn-sm btn-danger btnDelete ms-1">
                        <i class="bi bi-trash"></i>
                    </button>
                ';
            })
            ->rawColumns(['actions'])
            ->make(true);
    }

    public function store(Request $request)
    {
        $this->validateRequest($request);

        $data = $this->formatEmployeeData($request);

        // ==========================
        // 1) Create employee record
        // ==========================
        $employee = Employee::create($data);

        // ==========================
        // 2) Auto-create account
        // ==========================
        $sub = AccountSubCategory::where('name', 'Employee')->first();

        $accountCode = $this->generateAccountCode('EM');

        $account = Account::create([
            'name' => $employee->name,
            'code' => $accountCode,
            'contact' => $employee->phone,
            'account_sub_category_id' => $sub->id,
            'is_active' => 1,
            'created_by' => auth()->id(),
            'is_safe' => 0,
        ]);

        // link account to employee
        $employee->update(['account_id' => $account->id]);

        return response()->json([
            'status' => true,
            'message' => 'Employee created successfully',
        ]);
    }

    public function edit($id)
    {
        $employee = Employee::findOrFail($id);

        // Format joining_date properly
        if ($employee->joining_date) {
            $employee->joining_date = date('Y-m-d', strtotime($employee->joining_date));
        }

        return response()->json($employee);
    }


    public function update(Request $request, $id)
    {
        $this->validateRequest($request, $id);

        $employee = Employee::findOrFail($id);
        $data = $this->formatEmployeeData($request);

        // ==========================
        // 1) Update employee
        // ==========================
        $employee->update($data);

        // ==========================
        // 2) Update linked account
        // ==========================
        if ($employee->account_id) {
            Account::where('id', $employee->account_id)->update([
                'name' => $employee->name,
                'contact' => $employee->phone,
            ]);
        }

        return response()->json([
            'status' => true,
            'message' => 'Employee updated successfully',
        ]);
    }

    public function destroy($id)
    {
        $employee = Employee::findOrFail($id);

        if ($employee->account_id) {
            Account::where('id', $employee->account_id)->delete();
        }

        $employee->delete();

        return response()->json([
            'status' => true,
            'message' => 'Employee deleted successfully',
        ]);
    }

    private function validateRequest(Request $request)
    {
        $rules = [
            'name'           => 'required|string|max:255',
            'phone'          => 'nullable|string|max:50',
            'position'       => 'nullable|string|max:255',
            'salary_type'    => 'required|in:daily,monthly',
            'daily_wage'     => 'nullable|numeric|min:0',
            'monthly_salary' => 'nullable|numeric|min:0',
            'joining_date'   => 'nullable|date',
            'is_active'      => 'boolean',
        ];

        if ($request->salary_type === 'daily') {
            $rules['daily_wage'] = 'required|numeric|min:0';
        } else {
            $rules['monthly_salary'] = 'required|numeric|min:0';
        }

        $request->validate($rules);
    }

    private function formatEmployeeData(Request $request)
    {
        return [
            'name'           => $request->name,
            'phone'          => $request->phone,
            'position'       => $request->position,
            'salary_type'    => $request->salary_type,
            'daily_wage'     => $request->salary_type == 'daily' ? $request->daily_wage : null,
            'monthly_salary' => $request->salary_type == 'monthly' ? $request->monthly_salary : null,
            'joining_date'   => $request->joining_date,
            'is_active'      => $request->is_active ? 1 : 0,
        ];
    }

    /**
     * The next free code of the prefix: EM100, EM101... Only codes made of the prefix and digits count
     * (an account such as EMP-001 also starts with EM), and a code already in use is skipped.
     */
    private function generateAccountCode($prefix)
    {
        $max = Account::where('code', 'LIKE', $prefix.'%')->pluck('code')
            ->filter(fn ($code) => preg_match('/^'.preg_quote($prefix, '/').'\d+$/', $code))
            ->map(fn ($code) => (int) substr($code, strlen($prefix)))
            ->max();

        $next = $max ? $max + 1 : 100;
        while (Account::where('code', $prefix.$next)->exists()) {
            $next++;
        }

        return $prefix.$next;
    }
}
