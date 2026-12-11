<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Employee;
use App\Models\EmployeeAttendance;
use App\Models\Project;
use Illuminate\Http\Request;
use Morilog\Jalali\Jalalian;
use Carbon\Carbon;

class EmployeeAttendanceController extends Controller
{
    public function index(Request $request)
    {
        // ===== STEP 1: SAFE SHAMSI YEAR & MONTH =====
        $nowJalali = Jalalian::now();

        $year  = ($request->filled('year')  && is_numeric($request->year)  && $request->year > 0)
            ? (int) $request->year
            : $nowJalali->getYear();

        $month = ($request->filled('month') && is_numeric($request->month) && $request->month >= 1 && $request->month <= 12)
            ? (int) $request->month
            : $nowJalali->getMonth();

        // ===== STEP 2: SHAMSI → GREGORIAN (NO fromFormat) =====
        // Create SHAMSI date via Jalalian object directly
        $jalaliStart = new Jalalian($year, $month, 1);

        $gregorianStart = $jalaliStart->toCarbon()->startOfDay();
        $gregorianEnd   = (clone $jalaliStart)->addMonths(1)->subDays(1)->toCarbon()->endOfDay();

        $daysInMonth = $jalaliStart->getMonthDays();

        // ===== STEP 3: DATA =====
        $employees = Employee::orderBy('name')->get();

        $attendances = EmployeeAttendance::whereBetween('date', [
            $gregorianStart->toDateString(),
            $gregorianEnd->toDateString(),
        ])->get()->groupBy('employee_id');

        // ===== STEP 4: MATRIX =====
        $matrix = [];

        foreach ($employees as $employee) {
            $matrix[$employee->id] = [];

            if (!isset($attendances[$employee->id])) {
                continue;
            }

            foreach ($attendances[$employee->id] as $attendance) {
                // Gregorian → Shamsi DAY (safe)
                $shamsiDay = Jalalian::fromDateTime($attendance->date)->getDay();
                $matrix[$employee->id][$shamsiDay] = $attendance;
            }
        }

        $projects = Project::where('status', '!=', 'completed')
            ->orderBy('name')
            ->get();

        return view('admin.attendance.index', compact(
            'employees',
            'year',
            'month',
            'daysInMonth',
            'matrix',
            'projects'
        ));
    }

    // ===== FETCH =====
    public function fetch(Request $request)
    {
        $data = $request->validate([
            'employee_id' => 'required|exists:employees,id',
            'date'        => 'required|date',
        ]);

        $attendance = EmployeeAttendance::where('employee_id', $data['employee_id'])
            ->whereDate('date', $data['date'])
            ->first();

        return response()->json([
            'attendance'  => $attendance,
            'shamsi_date' => $attendance
                ? Jalalian::fromDateTime($attendance->date)->format('Y/m/d')
                : null,
        ]);
    }

    // ===== SAVE (UNCHANGED) =====
    public function save(Request $request)
    {
        $data = $request->validate([
            'employee_id' => 'required|exists:employees,id',
            'date'        => 'required|date',
            'status'      => 'required|in:present,absent,leave,half_day,on_site',
            'check_in'    => 'nullable|date_format:H:i',
            'check_out'   => 'nullable|date_format:H:i',
            'project_id'  => 'nullable|exists:projects,id',
        ]);

        $checkIn  = in_array($data['status'], ['present','half_day','on_site'])
            ? ($data['check_in'] ?? '08:30')
            : null;

        $checkOut = in_array($data['status'], ['present','half_day','on_site'])
            ? ($data['check_out'] ?? '16:30')
            : null;

        $hours = 0;

        if ($checkIn && $checkOut) {
            $start = Carbon::createFromFormat('H:i', $checkIn);
            $end   = Carbon::createFromFormat('H:i', $checkOut);

            if ($end->lessThan($start)) {
                [$start, $end] = [$end, $start];
            }

            $hours = round($start->diffInMinutes($end) / 60, 2);

            if ($data['status'] === 'half_day' && $hours > 4) {
                $hours = 4;
            }

            if ($data['status'] === 'on_site') {
                $hours = 8;
            }
        }

        $attendance = EmployeeAttendance::updateOrCreate(
            [
                'employee_id' => $data['employee_id'],
                'date'        => $data['date'],
            ],
            [
                'status'     => $data['status'],
                'check_in'   => $checkIn,
                'check_out'  => $checkOut,
                'hours'      => $hours,
                'project_id' => $data['project_id'] ?? null,
            ]
        );

        return response()->json([
            'message'     => 'Attendance saved successfully',
            'attendance'  => $attendance,
            'short_label' => match ($attendance->status) {
                'present'  => 'P',
                'absent'   => 'A',
                'leave'    => 'L',
                'half_day' => 'HD',
                'on_site'  => 'OS',
            },
        ]);
    }
}
