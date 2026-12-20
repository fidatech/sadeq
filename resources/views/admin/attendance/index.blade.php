@extends('layouts.admin.base')

@section('title', 'Employee Attendance')

@section('css')
    <style>
        .attendance-table th,
        .attendance-table td {
            font-size: 0.8rem;
            text-align: center;
            vertical-align: middle;
        }

        .attendance-cell {
            cursor: pointer;
            min-width: 32px;
            user-select: none;
        }

        .attendance-cell.present {
            background-color: #d1e7dd;
        }

        .attendance-cell.absent {
            background-color: #f8d7da;
        }

        .attendance-cell.leave {
            background-color: #fff3cd;
        }

        .attendance-cell.half_day {
            background-color: #cff4fc;
        }

        .attendance-cell.on_site {
            background-color: #cfe2ff;
        }

        /* ✅ locked cells (future dates + Fridays) */
        .attendance-cell.locked {
            cursor: not-allowed !important;
            opacity: 0.55;
            background-image: repeating-linear-gradient(45deg,
                    rgba(0, 0, 0, 0.06),
                    rgba(0, 0, 0, 0.06) 6px,
                    rgba(0, 0, 0, 0.02) 6px,
                    rgba(0, 0, 0, 0.02) 12px);
        }

        /* ✅ Friday columns header highlight */
        .weekday-friday {
            color: #dc3545;
            font-weight: 700;
        }

        .attendance-legend span {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            margin-right: 12px;
            font-size: 0.8rem;
        }

        .attendance-legend .box {
            width: 14px;
            height: 14px;
            border-radius: 3px;
            display: inline-block;
        }

        .weekday-row th {
            font-size: 0.72rem;
            font-weight: 600;
            color: #6c757d;
        }

        .attendance-today {
            background-color: #fff8e1 !important;
            box-shadow: inset 0 -2px 0 #ffc107;
            font-weight: 600;
        }
    </style>
@endsection

@section('content')
    @php
        use Morilog\Jalali\Jalalian;
        use Carbon\Carbon;

        $now = Jalalian::now();
        $safeYear = isset($year) && is_numeric($year) ? (int) $year : $now->getYear();
        $safeMonth = isset($month) && is_numeric($month) ? (int) $month : $now->getMonth();

        $months = [
            1 => __('ui.month_hamal'),
            2 => __('ui.month_sawr'),
            3 => __('ui.month_jawza'),
            4 => __('ui.month_saratan'),
            5 => __('ui.month_asad'),
            6 => __('ui.month_sonbola'),
            7 => __('ui.month_mizan'),
            8 => __('ui.month_aqrab'),
            9 => __('ui.month_qaws'),
            10 => __('ui.month_jadi'),
            11 => __('ui.month_dalwa'),
            12 => __('ui.month_hoot'),
        ];

        // ✅ Weekday short labels (Gregorian-based; stable)
        // Carbon: 0=Sun 1=Mon 2=Tue 3=Wed 4=Thu 5=Fri 6=Sat
        $weekdayShort = [
            0 => 'Sun',
            1 => 'Mon',
            2 => 'Tue',
            3 => 'Wed',
            4 => 'Thu',
            5 => 'Fri',
            6 => 'Sat',
        ];

        $today = Carbon::today();
    @endphp

    <div class="d-flex justify-content-between align-items-center mb-3">
        <h4 class="fw-semibold">{{ __('ui.employee_attendance') }}</h4>

        <form class="d-flex align-items-center gap-3" method="GET" action="{{ url('admin/attendance') }}">
            <select name="month" class="form-select-sm form-select">
                @foreach ($months as $mVal => $mName)
                    <option value="{{ $mVal }}" {{ $mVal == $safeMonth ? 'selected' : '' }}>
                        {{ $mName }}
                    </option>
                @endforeach
            </select>

            <select name="year" class="form-select-sm form-select">
                @for ($y = $safeYear - 2; $y <= $safeYear + 2; $y++)
                    <option value="{{ $y }}" {{ $y == $safeYear ? 'selected' : '' }}>
                        {{ $y }}
                    </option>
                @endfor
            </select>

            <button type="submit" class="btn btn-sm btn-primary" style="width: 250px; height: 40px;">
                <i class="bi bi-funnel me-1"></i> {{ __('ui.load') }}
            </button>
        </form>
    </div>

    <div class="attendance-legend mb-3">
        <span><span class="box" style="background:#d1e7dd;"></span> {{ __('ui.present_short') }} = {{ __('ui.present') }}</span>
        <span><span class="box" style="background:#f8d7da;"></span> {{ __('ui.absent_short') }} = {{ __('ui.absent') }}</span>
        <span><span class="box" style="background:#fff3cd;"></span> {{ __('ui.leave_short') }} = {{ __('ui.leave') }}</span>
        <span><span class="box" style="background:#cff4fc;"></span> {{ __('ui.half_day_short') }} = {{ __('ui.half_day') }}</span>
        <span><span class="box" style="background:#cfe2ff;"></span> {{ __('ui.on_site_short') }} = {{ __('ui.on_site') }}</span>
    </div>

    <div class="card">
        <div class="card-body table-responsive">
            <table class="table-bordered attendance-table mb-0 table align-middle">
                <thead class="table-light">
                    {{-- Day numbers --}}
                    <tr>
                        <th rowspan="2" style="width: 44px;">#</th>
                        <th style="min-width: 180px;">{{ __('ui.employee') }}</th>
                        @for ($d = 1; $d <= $daysInMonth; $d++)
                            @php
                                $jalali = new \Morilog\Jalali\Jalalian($safeYear, $safeMonth, $d);
                                $isToday = $jalali->toCarbon()->isToday();
                            @endphp
                            <th class="{{ $isToday ? 'attendance-today' : '' }}">
                                {{ $d }}
                            </th>
                        @endfor

                    </tr>

                    {{-- ✅ Weekday names row --}}
                    <tr class="weekday-row">
                        <th></th>
                        @for ($d = 1; $d <= $daysInMonth; $d++)
                            @php
                                $jalali = new \Morilog\Jalali\Jalalian($safeYear, $safeMonth, $d);
                                $g = $jalali->toCarbon();
                                $isFriday = $g->dayOfWeek === 5;
                                $isToday = $g->isToday();
                            @endphp
                            <th class="{{ $isFriday ? 'weekday-friday' : '' }} {{ $isToday ? 'attendance-today' : '' }}">
                                {{ $weekdayShort[$g->dayOfWeek] }}
                            </th>
                        @endfor

                    </tr>
                </thead>

                <tbody>
                    @forelse($employees as $employee)
                        <tr>
                            <td class="text-muted">{{ $loop->iteration }}</td>
                            <td class="text-start">
                                {{ $employee->name }}
                                @if ($employee->position)
                                    <div class="text-muted small">{{ $employee->position }}</div>
                                @endif
                            </td>

                            @for ($d = 1; $d <= $daysInMonth; $d++)
                                @php
                                    $attendance = $matrix[$employee->id][$d] ?? null;
                                    $status = $attendance?->status;
                                    $label = $status ? __('ui.' . $status . '_short') : '';

                                    $jalali = new Jalalian($safeYear, $safeMonth, $d);
                                    $gCarbon = $jalali->toCarbon();
                                    $gregorianDate = $gCarbon->toDateString();

                                    $isFriday = $gCarbon->dayOfWeek === 5;
                                    $isFuture = $gCarbon->greaterThan($today);

                                    $isLocked = $isFuture; // Fridays are marked like any other day
                                @endphp

                                <td class="attendance-cell {{ $status ?? '' }} {{ $isLocked ? 'locked' : '' }}" data-employee-id="{{ $employee->id }}"
                                    data-employee-name="{{ $employee->name }}" data-date="{{ $gregorianDate }}" data-shamsi-date="{{ "$safeYear/$safeMonth/$d" }}"
                                    data-locked="{{ $isLocked ? 1 : 0 }}" data-locked-reason="{{ $isFuture ? 'future' : '' }}">
                                    {{ $label }}
                                </td>
                            @endfor
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ $daysInMonth + 2 }}" class="text-muted text-center">
                                {{ __('ui.no_employees_found') }}
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- MODAL --}}
    <div class="modal fade" id="attendanceModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <form id="attendanceForm" class="modal-content">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title">{{ __('ui.set_attendance') }}</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>

                <div class="modal-body">

                    <input type="hidden" name="employee_id" id="employee_id">
                    {{-- ✅ Gregorian date saved to DB --}}
                    <input type="hidden" name="date" id="date">

                    <div class="mb-2">
                        <label class="form-label">{{ __('ui.employee') }}</label>
                        <input type="text" id="employee_name" class="form-control form-control-sm" readonly>
                    </div>

                    {{-- ✅ show BOTH dates --}}
                    <div class="row g-2 mb-2">
                        <div class="col-6">
                            <label class="form-label">{{ __('ui.date_shamsi') }}</label>
                            <input type="text" id="date_shamsi_display" class="form-control form-control-sm" readonly>
                        </div>
                        <div class="col-6">
                            <label class="form-label">{{ __('ui.date_gregorian') }}</label>
                            <input type="text" id="date_gregorian_display" class="form-control form-control-sm" readonly>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">{{ __('ui.status') }}</label>
                        <select name="status" id="status" class="form-select-sm form-select">
                            <option value="present">{{ __('ui.present') }}</option>
                            <option value="absent">{{ __('ui.absent') }}</option>
                            <option value="leave">{{ __('ui.leave') }}</option>
                            <option value="half_day">{{ __('ui.half_day') }}</option>
                            <option value="on_site">{{ __('ui.on_site') }}</option>
                        </select>
                        <span class="text-danger error-text status_error"></span>
                    </div>

                    <div class="row g-2">
                        <div class="col-6">
                            <label class="form-label">{{ __('ui.check_in') }}</label>
                            <input type="time" name="check_in" id="check_in" class="form-control form-control-sm">
                            <span class="text-danger error-text check_in_error"></span>
                        </div>
                        <div class="col-6">
                            <label class="form-label">{{ __('ui.check_out') }}</label>
                            <input type="time" name="check_out" id="check_out" class="form-control form-control-sm">
                            <span class="text-danger error-text check_out_error"></span>
                        </div>
                    </div>

                    <div class="mt-2">
                        <label class="form-label">{{ __('ui.total_hours') }}</label>
                        <input type="text" id="hours_display" class="form-control form-control-sm" readonly>
                    </div>

                    @if (isset($projects) && $projects->count())
                        <div class="mt-3">
                            <label class="form-label">{{ __('ui.project_optional') }}</label>
                            <select name="project_id" id="project_id" class="form-select-sm form-select">
                                <option value="">{{ __('ui.none') }}</option>
                                @foreach ($projects as $project)
                                    <option value="{{ $project->id }}">{{ $project->name }}</option>
                                @endforeach
                            </select>
                            <span class="text-danger error-text project_id_error"></span>
                        </div>
                    @endif

                </div>

                <div class="modal-footer">
                    <button type="submit" class="btn btn-primary w-100">
                        {{ __('ui.save_attendance') }}
                    </button>
                </div>
            </form>
        </div>
    </div>
@endsection

@section('js')
    <script src="{{ asset('libs/sweetalert2@11/sweetalert2.all.min.js') }}"></script>

    <script>
        const csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');

        $.ajaxSetup({
            headers: {
                'X-CSRF-TOKEN': csrfToken
            }
        });

        const attendanceModalEl = document.getElementById('attendanceModal');
        const attendanceModal = new bootstrap.Modal(attendanceModalEl);

        // ✅ single click handler (locks + both dates in modal)
        $(document).on('click', '.attendance-cell', function() {
            const locked = Number($(this).data('locked')) === 1;
            const reason = $(this).data('locked-reason');

            if (locked) {
                let msg = 'This day is locked.';
                if (reason === 'friday') msg = 'Friday is locked.';
                if (reason === 'future') msg = 'Future dates are locked.';
                Swal.fire({
                    icon: 'info',
                    title: msg,
                    timer: 1200,
                    showConfirmButton: false
                });
                return;
            }

            const employeeId = $(this).data('employee-id');
            const employeeName = $(this).data('employee-name');

            const gregorian = $(this).data('date'); // stored
            const shamsi = $(this).data('shamsi-date'); // shown

            $('#employee_id').val(employeeId);
            $('#employee_name').val(employeeName);

            $('#date').val(gregorian);
            $('#date_shamsi_display').val(shamsi);
            $('#date_gregorian_display').val(gregorian);

            $('.error-text').text('');
            $('#status').val('present');
            $('#check_in').val('08:30');
            $('#check_out').val('16:30');
            $('#hours_display').val('');

            @if (isset($projects) && $projects->count())
                $('#project_id').val('');
            @endif

            // Fetch existing attendance (if any)
            $.post("{{ url('admin/attendance/fetch') }}", {
                employee_id: employeeId,
                date: gregorian
            }, function(res) {
                if (res.attendance) {
                    const a = res.attendance;
                    $('#status').val(a.status);

                    if (a.check_in) $('#check_in').val(a.check_in.substring(0, 5));
                    if (a.check_out) $('#check_out').val(a.check_out.substring(0, 5));

                    if (a.hours !== null) $('#hours_display').val(a.hours);

                    @if (isset($projects) && $projects->count())
                        if (a.project_id) $('#project_id').val(a.project_id);
                    @endif
                }

                calculateHours();
                attendanceModal.show();
            });
        });

        // Auto calculate hours when time changes or status changes
        $('#check_in, #check_out, #status').on('change', function() {
            calculateHours();
        });

        function calculateHours() {
            const status = $('#status').val();
            const checkIn = $('#check_in').val();
            const checkOut = $('#check_out').val();

            if (status === 'absent' || status === 'leave') {
                $('#hours_display').val('0');
                return;
            }

            if (status === 'on_site') {
                $('#hours_display').val('8');
                return;
            }

            if (!checkIn || !checkOut) {
                $('#hours_display').val('');
                return;
            }

            const [inH, inM] = checkIn.split(':').map(Number);
            const [outH, outM] = checkOut.split(':').map(Number);

            let startMinutes = inH * 60 + inM;
            let endMinutes = outH * 60 + outM;

            if (endMinutes < startMinutes) {
                [startMinutes, endMinutes] = [endMinutes, startMinutes];
            }

            let diffMinutes = endMinutes - startMinutes;
            let hours = diffMinutes / 60;

            if (status === 'half_day' && hours > 4) hours = 4;

            $('#hours_display').val(hours.toFixed(2));
        }

        // Submit attendance form
        $('#attendanceForm').on('submit', function(e) {
            e.preventDefault();

            const formData = $(this).serialize();

            $.post("{{ url('admin/attendance/save') }}", formData, function(res) {

                Swal.fire({
                    icon: 'success',
                    title: res.message,
                    timer: 1000,
                    showConfirmButton: false
                });

                attendanceModal.hide();

                const employeeId = $('#employee_id').val();
                const date = $('#date').val();

                const cell = $(`.attendance-cell[data-employee-id="${employeeId}"][data-date="${date}"]`);

                cell.removeClass('present absent leave half_day on_site');
                cell.addClass(res.attendance.status);
                cell.text(res.short_label);

            }).fail(function(xhr) {
                $('.error-text').text('');
                if (xhr.responseJSON && xhr.responseJSON.errors) {
                    $.each(xhr.responseJSON.errors, function(key, val) {
                        $(`.${key}_error`).text(val[0]);
                    });
                }
            });
        });
    </script>
@endsection
