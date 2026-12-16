@extends('layouts.admin.base')

@section('title', 'Payroll')

@section('css')
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css">

    <style>
        body { background: linear-gradient(135deg, #f8f9ff 0%, #f2f4ff 100%); }
        .page-title { font-size: 1.6rem; font-weight: 700; color: #2d2f5b; }
        .stat-card {
            border-radius: 1rem; padding: 22px; background: white;
            border: 1px solid #ebebf5;
            box-shadow: 0 6px 26px rgba(0, 0, 0, 0.05);
            transition: 0.25s ease-in-out;
        }
        .stat-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 35px rgba(0, 0, 0, 0.07);
        }
        .stat-label { font-size: 0.82rem; text-transform: uppercase; letter-spacing: .07em; color: #6f7089; }
        .stat-value { font-size: 1.8rem; font-weight: 700; color: #212245; margin-top: 5px; }
        .badge-salary { padding: 6px 10px; border-radius: 6px; font-size: 0.78rem; }
        #payrollTable th { font-size: 0.85rem; text-transform: uppercase; background: #f3f4f9 !important; }
        #payrollTable td { vertical-align: middle; font-size: 0.92rem; }
        #btnPayAll { font-weight: 600; letter-spacing: .3px; }
        .locked-note { font-size: .85rem; }
    </style>
@endsection

@section('content')
@php
    $shamsiMonths = [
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
@endphp

<div class="d-flex justify-content-between align-items-center mb-4">
    <h4 class="page-title mb-0">{{ __('ui.payroll_salary_payments') }}</h4>

    <div class="d-flex gap-2">
        <button class="btn btn-outline-secondary btn-sm" id="btnReset">
            <i class="bi bi-arrow-counterclockwise me-1"></i> {{ __('ui.reset') }}
        </button>

        <button class="btn btn-primary btn-sm" id="btnGenerate">
            <i class="bi bi-calculator me-1"></i> {{ __('ui.generate_payroll') }}
        </button>

        <button class="btn btn-success btn-sm" id="btnPayAll">
            <i class="bi bi-check2-circle me-1"></i> {{ __('ui.pay_all_pending') }}
        </button>
    </div>
</div>

{{-- Filters --}}
<div class="card mb-3">
    <div class="card-body row g-3 align-items-end">
        <div class="col-md-3">
            <label class="form-label">{{ __('ui.month') }}</label>
            <select class="form-select" id="month">
                @foreach ($shamsiMonths as $m => $mName)
                    <option value="{{ $m }}" @if ($m == $currentMonth) selected @endif>{{ $mName }}</option>
                @endforeach
            </select>
        </div>

        <div class="col-md-3">
            <label class="form-label">{{ __('ui.year') }}</label>
            <select class="form-select" id="year">
                @for ($y = $currentYear - 1; $y <= $currentYear + 1; $y++)
                    <option value="{{ $y }}" @if ($y == $currentYear) selected @endif>{{ $y }}</option>
                @endfor
            </select>
        </div>

        <div class="col-md-6 text-muted small text-secondary">
            <strong>{{ __('ui.rule') }}:</strong>
            <p class="mt-4">{{ __('ui.rule_daily') }}</p>
            <p>{{ __('ui.rule_monthly') }}</p>
            <div class="mt-2 locked-note">
                <strong>Note:</strong> Fridays are auto counted as <b>Present</b> and are <b>payable</b>.
                Future Shamsi months are locked.
            </div>
        </div>
    </div>
</div>

{{-- Summary Cards --}}
<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="stat-card">
            <div class="stat-label">{{ __('ui.employees') }}</div>
            <div class="stat-value" id="statEmployees">0</div>
            <div class="text-muted small text-secondary mt-1">{{ __('ui.active_in_payroll') }}</div>
        </div>
    </div>

    <div class="col-md-4">
        <div class="stat-card">
            <div class="stat-label">{{ __('ui.total_salary') }}</div>
            <div class="stat-value" id="statTotalSalary">0.00</div>
            <div class="text-muted small text-secondary mt-1">{{ __('ui.sum_of_all_salaries') }}</div>
        </div>
    </div>

    <div class="col-md-4">
        <div class="stat-card">
            <div class="stat-label">{{ __('ui.paid_employees') }}</div>
            <div class="stat-value" id="statPaid">0</div>
            <div class="text-muted small text-secondary mt-1">{{ __('ui.completed_payments') }}</div>
        </div>
    </div>
</div>

{{-- Payroll Table --}}
<div class="card rounded-4 border-0 shadow-sm">
    <div class="card-body table-responsive">
        <table class="table-hover table" id="payrollTable">
            <thead class="table-light">
                <tr>
                    <th width="50">#</th>
                    <th>{{ __('ui.employee') }}</th>
                    <th>{{ __('ui.type') }}</th>
                    <th class="text-center">{{ __('ui.present') }}</th>
                    <th class="text-center">{{ __('ui.half_day') }}</th>
                    <th class="text-center">{{ __('ui.absent') }}</th>
                    <th class="text-end">{{ __('ui.salary') }}</th>
                    <th class="text-center">{{ __('ui.status') }}</th>
                    <th class="text-center">{{ __('ui.action') }}</th>
                </tr>
            </thead>
            <tbody></tbody>
        </table>
    </div>
</div>

{{-- Payment Modal --}}
<div class="modal fade" id="payModal" tabindex="-1">
    <div class="modal-dialog">
        <form id="payForm" class="modal-content">
            @csrf
            <div class="modal-header">
                <h5 class="modal-title">{{ __('ui.pay_salary') }}</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>

            <div class="modal-body">
                <input type="hidden" name="employee_id" id="payEmployeeId">
                <input type="hidden" name="employee_account_id" id="payEmployeeAccountId">
                <input type="hidden" name="present_days" id="payPresentDays">
                <input type="hidden" name="half_days" id="payHalfDays">
                <input type="hidden" name="absent_days" id="payAbsentDays">
                <input type="hidden" name="month" id="payMonth">
                <input type="hidden" name="year" id="payYear">

                <div class="mb-2">
                    <label class="form-label">{{ __('ui.employee') }}</label>
                    <input type="text" class="form-control" id="payEmployeeName" readonly>
                </div>

                <div class="mb-2">
                    <label class="form-label">{{ __('ui.period') }}</label>
                    <input type="text" class="form-control" id="payPeriod" readonly>
                </div>

                <div class="mb-2">
                    <label class="form-label">{{ __('ui.salary_amount') }}</label>
                    <input type="number" step="0.01" class="form-control" name="salary_amount" id="payAmount" readonly>
                </div>

                <div class="mb-2">
                    <label class="form-label">{{ __('ui.cash_account') }}</label>
                    <select name="cash_account_id" id="payCashAccount" class="form-select" required>
                        <option value="">{{ __('ui.select_cash_account') }}</option>
                        @foreach ($cashAccounts as $acc)
                            <option value="{{ $acc->id }}">{{ $acc->name }} ({{ $acc->code }})</option>
                        @endforeach
                    </select>
                </div>

                <div class="mb-2">
                    <label class="form-label">{{ __('ui.currency') }}</label>
                    <select name="currency_id" id="payCurrency" class="form-select" required>
                        <option value="">{{ __('ui.select_currency') }}</option>
                        @foreach ($currencies as $cur)
                            <option value="{{ $cur->id }}" @selected($cur->id == default_currency_id())>{{ $cur->code }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="mb-2">
                    <label class="form-label">{{ __('ui.notes_optional') }}</label>
                    <textarea name="notes" id="payNotes" rows="2" class="form-control"></textarea>
                </div>

            </div>

            <div class="modal-footer">
                <button type="button" class="btn btn-light border" data-bs-dismiss="modal">{{ __('ui.cancel') }}</button>
                <button type="submit" class="btn btn-primary">
                    <i class="bi bi-cash-stack me-1"></i>{{ __('ui.confirm_payment') }}
                </button>
            </div>
        </form>
    </div>
</div>
@endsection

@section('js')
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<script>
    const token = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
    $.ajaxSetup({ headers: { 'X-CSRF-TOKEN': token } });

    let payrollData = [];
    let currentMonth = $('#month').val();
    let currentYear  = $('#year').val();

    const nowShamsiYear  = {{ (int) $currentYear }};
    const nowShamsiMonth = {{ (int) $currentMonth }};

    const shamsiMonthNames = @json($shamsiMonths);

    function isFutureShamsi(y, m) {
        y = parseInt(y); m = parseInt(m);
        return (y > nowShamsiYear) || (y === nowShamsiYear && m > nowShamsiMonth);
    }

    function toggleLockUI() {
        const m = $('#month').val();
        const y = $('#year').val();
        const locked = isFutureShamsi(y, m);

        $('#btnGenerate').prop('disabled', locked);
        $('#btnPayAll').prop('disabled', locked);

        if (locked) {
            $('#btnGenerate').attr('title', 'Future month locked');
            $('#btnPayAll').attr('title', 'Future month locked');
        } else {
            $('#btnGenerate').removeAttr('title');
            $('#btnPayAll').removeAttr('title');
        }
    }

    function formatMoney(val) {
        return parseFloat(val || 0).toLocaleString(undefined, {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        });
    }

    function loadPayroll() {
        currentMonth = $('#month').val();
        currentYear  = $('#year').val();

        toggleLockUI();

        if (isFutureShamsi(currentYear, currentMonth)) {
            Swal.fire('Locked', 'Future Shamsi month is locked.', 'info');
            return;
        }

        $.get("{{ url('admin/payroll/generate') }}", {
            month: currentMonth,
            year: currentYear
        }, function(res) {
            payrollData = res.data || [];
            renderTable();
            updateStats();
        }).fail(function(xhr) {
            Swal.fire('Error', xhr.responseJSON?.message || 'Failed to generate payroll.', 'error');
        });
    }

    function renderTable() {
        const tbody = $('#payrollTable tbody');
        tbody.empty();

        payrollData.forEach((row, i) => {
            const statusBadge = row.is_paid
                ? '<span class="badge bg-success badge-salary">Paid</span>'
                : '<span class="badge bg-warning text-dark badge-salary">Pending</span>';

            const typeBadge = row.salary_type === 'daily'
                ? '<span class="badge bg-info text-dark badge-salary">Daily</span>'
                : '<span class="badge bg-secondary badge-salary">Monthly</span>';

            const btnDisabled = row.is_paid ? 'disabled' : '';

            tbody.append(`
                <tr>
                    <td class="text-muted">${i + 1}</td>
                    <td>${row.employee_name}</td>
                    <td>${typeBadge}</td>
                    <td class="text-center">${row.present_days}</td>
                    <td class="text-center">${row.half_days}</td>
                    <td class="text-center">${row.absent_days}</td>
                    <td class="text-end">${formatMoney(row.salary_amount)}</td>
                    <td class="text-center">${statusBadge}</td>
                    <td class="text-center">
                        <button class="btn btn-sm btn-outline-primary btnPay"
                            ${btnDisabled}
                            data-employee-id="${row.employee_id}"
                            data-employee-name="${row.employee_name}"
                            data-employee-account-id="${row.employee_account_id || ''}"
                            data-present="${row.present_days}"
                            data-half="${row.half_days}"
                            data-absent="${row.absent_days}"
                            data-salary="${row.salary_amount}">
                            <i class="bi bi-cash-coin"></i> Pay
                        </button>
                    </td>
                </tr>
            `);
        });
    }

    function updateStats() {
        const totalEmp = payrollData.length;
        const totalSalary = payrollData.reduce((sum, r) => sum + parseFloat(r.salary_amount || 0), 0);
        const paidCount = payrollData.filter(r => r.is_paid).length;

        $('#statEmployees').text(totalEmp);
        $('#statTotalSalary').text(formatMoney(totalSalary));
        $('#statPaid').text(paidCount);
    }

    // Generate click
    $('#btnGenerate').on('click', loadPayroll);

    // Reset
    $('#btnReset').on('click', function() {
        $('#month').val(String(nowShamsiMonth));
        $('#year').val(String(nowShamsiYear));
        $('#payrollTable tbody').empty();
        $('#statEmployees').text('0');
        $('#statTotalSalary').text('0.00');
        $('#statPaid').text('0');
        toggleLockUI();
        loadPayroll();
    });

    // Lock UI on dropdown change
    $('#month, #year').on('change', function() {
        toggleLockUI();
    });

    // Pay button
    $(document).on('click', '.btnPay', function() {
        const btn = $(this);

        const empId   = btn.data('employee-id');
        const empName = btn.data('employee-name');
        const empAcc  = btn.data('employee-account-id');
        const present = btn.data('present');
        const half    = btn.data('half');
        const absent  = btn.data('absent');
        const salary  = btn.data('salary');

        if (!empAcc) {
            Swal.fire('Missing Account', 'This employee has no linked account_id. Please fix in Employees module.', 'warning');
            return;
        }

        if (isFutureShamsi(currentYear, currentMonth)) {
            Swal.fire('Locked', 'Future Shamsi month is locked.', 'info');
            return;
        }

        $('#payEmployeeId').val(empId);
        $('#payEmployeeAccountId').val(empAcc);
        $('#payPresentDays').val(present);
        $('#payHalfDays').val(half);
        $('#payAbsentDays').val(absent);
        $('#payMonth').val(currentMonth);
        $('#payYear').val(currentYear);

        $('#payEmployeeName').val(empName);

        const periodText = `${shamsiMonthNames[currentMonth]} ${currentYear}`;
        $('#payPeriod').val(periodText);

        $('#payAmount').val(salary);

        $('#payCashAccount').val('');
        $('#payCurrency').val('');
        $('#payNotes').val('');

        new bootstrap.Modal(document.getElementById('payModal')).show();
    });

    // Submit payment
    $('#payForm').on('submit', function(e) {
        e.preventDefault();

        const formData = $(this).serialize();

        $.post("{{ url('admin/payroll/pay') }}", formData, function(res) {
            if (res.success) {
                Swal.fire({
                    icon: 'success',
                    title: res.message,
                    timer: 1200,
                    showConfirmButton: false
                });

                const modalEl = document.getElementById('payModal');
                const modal = bootstrap.Modal.getInstance(modalEl);
                modal.hide();

                loadPayroll();
            } else {
                Swal.fire('Warning', res.message || 'Could not pay salary.', 'warning');
            }
        }).fail(function(xhr) {
            let msg = 'Failed to pay salary.';
            if (xhr.responseJSON && xhr.responseJSON.message) msg = xhr.responseJSON.message;
            Swal.fire('Error', msg, 'error');
        });
    });

    // =========== PAY ALL PENDING =============
    $('#btnPayAll').click(function() {
        if (isFutureShamsi(currentYear, currentMonth)) {
            Swal.fire('Locked', 'Future Shamsi month is locked.', 'info');
            return;
        }

        const pending = payrollData.filter(r => !r.is_paid);

        if (pending.length === 0) {
            return Swal.fire('No Pending', 'All salaries already paid.', 'info');
        }

        Swal.fire({
            icon: 'question',
            title: 'Pay All Pending?',
            text: `This will pay ${pending.length} employees.`,
            showCancelButton: true,
            confirmButtonText: 'Yes, Pay All',
            cancelButtonText: 'Cancel'
        }).then(result => {
            if (!result.isConfirmed) return;

            $.post("{{ url('admin/payroll/pay-all') }}", {
                month: currentMonth,
                year: currentYear
            }, function(res) {
                if (res.success) {
                    Swal.fire({
                        icon: 'success',
                        title: res.message,
                        timer: 1500,
                        showConfirmButton: false
                    });
                    loadPayroll();
                } else {
                    Swal.fire('Warning', res.message, 'warning');
                }
            }).fail(function(xhr) {
                Swal.fire('Error', xhr.responseJSON?.message || 'Could not process bulk payment.', 'error');
            });
        });
    });

    // Auto load when page opens
    toggleLockUI();
    loadPayroll();
</script>
@endsection
