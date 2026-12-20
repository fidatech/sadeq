@extends('layouts.admin.base')

@section('title', "Project Details — {$project->name}")

@section('css')
    <link rel="stylesheet" href="{{ asset('libs/bootstrap-icons@1.10.5/bootstrap-icons.min.css') }}">
    <link href="{{ asset('libs/select2@4.1.0-rc.0/select2.min.css') }}" rel="stylesheet" />

    <style>
        /* ============================
                                                           GLOBAL STYLE ENHANCEMENTS
                                                        ============================ */
        body {
            font-family: "Inter", system-ui, sans-serif;
        }

        h3,
        .compact-title {
            letter-spacing: -0.3px;
        }

        .compact-card {
            border-radius: 14px;
            background: #ffffff;
            border: 1px solid rgba(0, 0, 0, 0.06);
            padding: 1.6rem;
            margin-bottom: 1.7rem;
            box-shadow: 0 6px 25px rgba(0, 0, 0, 0.05);
            transition: 0.25s ease;
        }

        .compact-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 12px 32px rgba(0, 0, 0, 0.08);
        }

        .compact-title {
            font-weight: 700;
            font-size: 1.15rem;
            color: #34495e;
        }

        /* ============================
                                                           NAV TABS — PREMIUM DESIGN
                                                        ============================ */
        .nav-tabs {
            border-bottom: 1px solid rgba(0, 0, 0, 0.1);
            margin-top: 25px;
        }

        .nav-tabs .nav-item {
            margin-right: 5px;
        }

        .nav-tabs .nav-link {
            font-weight: 600;
            padding: 10px 20px;
            border-radius: 10px 10px 0 0 !important;
            border: none !important;
            color: #555;
            background: #f8f9fa;
            transition: 0.25s;
        }

        .nav-tabs .nav-link:hover {
            background: #eef2ff;
            color: #0d6efd;
        }

        .nav-tabs .nav-link.active {
            color: #0d6efd;
            background: #fff !important;
            box-shadow: 0 -2px 12px rgba(13, 110, 253, 0.25);
            border-bottom: 3px solid #0d6efd !important;
        }

        /* ============================
                                                           TAB CONTENT
                                                        ============================ */
        .tab-pane {
            padding-top: 30px;
            animation: fadeIn 0.35s ease;
        }

        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translateY(4px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        /* ============================
                                                           TABLES — MODERN LOOK
                                                        ============================ */
        .table {
            border-radius: 12px;
            overflow: hidden;
        }

        .table thead tr {
            background: #f0f3f9 !important;
        }

        .table th {
            font-weight: 600;
            color: #444;
            vertical-align: middle !important;
            padding: 14px 10px !important;
        }

        .table td {
            vertical-align: middle !important;
            padding: 12px 10px !important;
        }

        .table tbody tr:hover {
            background: #f9fbff !important;
            transition: 0.2s;
        }

        /* ============================
                                                           BUTTONS — MODERN
                                                        ============================ */
        .btn-primary {
            border-radius: 10px;
            padding: 8px 16px;
            font-weight: 600;
            box-shadow: 0 3px 12px rgba(13, 110, 253, 0.25);
            transition: 0.25s;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 18px rgba(13, 110, 253, 0.35);
        }

        .btn-outline-secondary {
            border-radius: 10px;
            font-weight: 600;
        }

        .btn-sm {
            padding: 6px 12px;
            border-radius: 8px;
        }

        /* Delete buttons */
        .btn-outline-danger {
            border-radius: 8px;
            padding: 5px 10px;
        }

        /* ============================
                                                           FORM INPUTS
                                                        ============================ */
        .form-select,
        .form-control {
            border-radius: 10px !important;
            border: 1px solid rgba(0, 0, 0, 0.15);
            padding: 8px 12px;
            font-size: 0.95rem;
            transition: 0.25s;
        }

        .form-control:focus,
        .form-select:focus {
            border-color: #0d6efd;
            box-shadow: 0 0 0 3px rgba(13, 110, 253, 0.25);
        }

        /* ============================
                                                           BADGES
                                                        ============================ */
        .badge {
            border-radius: 8px;
            padding: 6px 10px;
            font-weight: 600;
        }

        /* ============================
                                                           HEADER TOP SECTION
                                                        ============================ */
        h3.fw-bold {
            font-weight: 700 !important;
            font-size: 1.8rem;
            color: #1a1a1a;
            letter-spacing: -0.5px;
        }

        .text-muted strong {
            font-weight: 600;
            color: #555;
        }

        /* ============================
                                                           SMALL SOFT LABELS
                                                        ============================ */
        .text-muted {
            color: #6c757d !important;
        }

        .fw-semibold {
            font-weight: 600;
        }
    </style>
@endsection

@section('content')

    <!-- ======================== -->
    <!-- HEADER ALWAYS VISIBLE   -->
    <!-- ======================== -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h3 class="fw-bold mb-1">{{ $project->name }}</h3>
            <p class="text-muted mb-0">
                {{ __('ui.project_code') }}:
                <strong>{{ $project->code }}</strong>
            </p>
        </div>
        <a href="{{ route('admin.projects.index') }}" class="btn btn-outline-secondary">
            <i class="bi bi-arrow-left me-2"></i>{{ __('ui.back_to_projects') }}
        </a>
    </div>

    <!-- ======================== -->
    <!-- TABS -->
    <!-- ======================== -->
    <ul class="nav nav-tabs" id="projectTabs" role="tablist">
        <li class="nav-item">
            <button class="nav-link active" data-bs-toggle="tab" data-bs-target="#tab-overview">
                {{ __('ui.project_overview') }}
            </button>
        </li>

        <li class="nav-item">
            <button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-employees">
                {{ __('ui.assigned_employees') }}
            </button>
        </li>

        <li class="nav-item">
            <button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-attendance">
                {{ __('ui.attendance') }}
            </button>
        </li>

        <li class="nav-item">
            <button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-expenses">
                {{ __('ui.expenses_costing') }}
            </button>
        </li>

        <li class="nav-item">
            <button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-materials">
                {{ __('ui.materials_consumption') }}
            </button>
        </li>

        <li class="nav-item">
            <button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-payments">
                {{ __('ui.payments_received') }}
            </button>
        </li>
    </ul>

    <!-- ============================ -->
    <!-- TAB CONTENT -->
    <!-- ============================ -->
    <div class="tab-content">

        <!-- ============================ -->
        <!-- TAB 1 — OVERVIEW -->
        <!-- ============================ -->
        <div class="tab-pane fade show active" id="tab-overview">

            @php
                // all in the project's currency, from the records (Project::financials)
                $f = $financials;
                $received = $f['received'];
                $totalExpenses = $f['expenses'];
                $profit = $f['profit'];

                use App\Models\ProjectProfitShareDetail;
                $profitShares = $project->profitShares()->with('employee')->orderBy('employee_id')->get();
                $totalShareDistributed = $profitShares->sum('amount');
                $totalWeightUsed = $profitShares->sum('share_weight');
            @endphp

            <div class="compact-card">
                <div class="compact-title">
                    <i class="bi bi-info-circle me-2"></i>{{ __('ui.project_information') }}
                </div>

                @if ($project->status !== 'completed')
                    <div class="mt-4 text-end">
                        <button id="btnMarkCompleted" class="btn btn-warning">
                            <i class="bi bi-check2-circle me-2"></i>{{ __('ui.mark_project_completed') }}
                        </button>
                    </div>
                @else
                    <div class="mt-4 text-end">
                        <span class="badge bg-success p-2 px-3">{{ __('ui.project_completed') }}</span>
                    </div>
                @endif

                <div class="row">
                    <div class="col-md-6 mb-2"><strong>{{ __('ui.client') }}:</strong></div>
                    <div class="col-md-6">[{{ $project->clientAccount->code }}] {{ $project->clientAccount->name }}</div>

                    <div class="col-md-6 mb-2"><strong>{{ __('ui.status') }}:</strong></div>
                    <div class="col-md-6">
                        <span class="badge bg-primary">
                            {{ Str::replace('_', ' ', ucfirst($project->status)) }}
                        </span>
                    </div>

                    <div class="col-md-6 mb-2"><strong>{{ __('ui.duration') }}:</strong></div>
                    <div class="col-md-6">
                        {{ shamsi($project->start_date) }} →
                        {{ $project->end_date ? shamsi($project->end_date) : __('ui.ongoing') }}
                    </div>

                    @if ($project->location)
                        <div class="col-md-6 mb-2"><strong>{{ __('ui.location') }}:</strong></div>
                        <div class="col-md-6">{{ $project->location }}</div>
                    @endif

                    @if ($project->description)
                        <div class="col-md-6 mb-2"><strong>{{ __('ui.description') }}:</strong></div>
                        <div class="col-md-6">{{ $project->description }}</div>
                    @endif
                </div>
            </div>

            <div class="compact-card">
                <div class="compact-title">
                    <i class="bi bi-graph-up-arrow me-2"></i>{{ __('ui.financial_overview') }}
                </div>

                {{-- every figure in the project's currency; refreshed after each change (refreshFinancials) --}}
                <div class="text-muted small mb-3">{{ __('ui.amounts_in') }} <strong dir="ltr">{{ $f['currency'] }}</strong></div>
                <div class="row g-3 text-center" id="projectFinancials">
                    @foreach ([
                        ['contract', 'ui.contract', 'text-body', 'ui.fin_contract_hint'],
                        ['received', 'ui.payments_received', 'text-success', 'ui.fin_received_hint'],
                        ['remaining', 'ui.remaining', 'text-warning', 'ui.fin_remaining_hint'],
                        ['expenses', 'ui.expenses', 'text-danger', 'ui.fin_expenses_hint'],
                        ['profit', 'ui.profit', $f['profit'] >= 0 ? 'text-success' : 'text-danger', 'ui.fin_profit_hint'],
                        ['cash', 'ui.cash_in_hand', $f['cash'] >= 0 ? 'text-primary' : 'text-danger', 'ui.fin_cash_hint'],
                    ] as [$key, $label, $color, $hint])
                        <div class="col-6 col-md-4 col-xl-2">
                            <div class="border rounded-3 p-2 h-100">
                                <div class="fw-semibold text-muted small">{{ __($label) }}</div>
                                <div class="h5 my-1 {{ $color }}" data-fin="{{ $key }}" dir="ltr">{{ number_format($f[$key], 2) }}</div>
                                <div class="text-muted" style="font-size:.75rem">{{ __($hint) }}</div>
                            </div>
                        </div>
                    @endforeach
                </div>
                <div class="text-muted small mt-2">
                    {{ __('ui.materials_cost') }}: <span data-fin="materials" dir="ltr">{{ number_format($f['materials'], 2) }}</span>
                    · {{ __('ui.other_expenses') }}: <span data-fin="other" dir="ltr">{{ number_format($f['other'], 2) }}</span>
                </div>

                {{-- each employee's earnings from this project: salary (days worked), profit share, and both --}}
                <div class="mt-3">
                    <div class="fw-semibold">{{ __('ui.employee_earnings') }}
                        <span class="text-muted small">({{ $project->status === 'completed' ? __('ui.earnings_booked') : __('ui.profit_share_rule', ['rate' => $f['share_rate'] * 100]) }})</span>
                    </div>
                    <div class="table-responsive">
                        <table class="table-sm mb-0 table align-middle">
                            <thead>
                                <tr>
                                    <th width="44">#</th>
                                    <th>{{ __('ui.employee') }}</th>
                                    <th class="text-center">{{ __('ui.days') }}</th>
                                    <th class="text-end">{{ __('ui.total_salary') }}</th>
                                    <th class="text-end">{{ __('ui.profit_share') }}</th>
                                    <th class="text-end">{{ __('ui.total') }}</th>
                                </tr>
                            </thead>
                            <tbody id="projectShares">
                                @forelse ($f['shares'] as $s)
                                    <tr>
                                        <td class="text-muted">{{ $loop->iteration }}</td>
                                        <td>{{ $s['name'] }}</td>
                                        <td class="text-center" dir="ltr">{{ $s['days'] }}</td>
                                        <td class="text-end" dir="ltr">{{ number_format($s['salary'], 2) }}</td>
                                        <td class="text-end" dir="ltr">{{ number_format($s['amount'], 2) }} <small class="text-muted">({{ $s['percent'] }}%)</small></td>
                                        <td class="text-end fw-semibold" dir="ltr">{{ number_format($s['total'], 2) }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="6" class="text-muted text-center">{{ __('ui.no_employees_assigned') }}</td></tr>
                                @endforelse
                            </tbody>
                            <tfoot>
                                <tr class="fw-bold table-light">
                                    <td colspan="3">{{ __('ui.total') }}</td>
                                    <td class="text-end" dir="ltr" data-fin="team_salary">{{ number_format($f['team_salary'], 2) }}</td>
                                    <td class="text-end" dir="ltr" data-fin="share_pool">{{ number_format($f['share_pool'], 2) }}</td>
                                    <td class="text-end" dir="ltr" data-fin="team_total">{{ number_format($f['team_total'], 2) }}</td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>
                <div class="row text-center">
                    @if ($project->status === 'completed')
                        <div class="border-top mt-4 pt-4">

                            <div class="compact-title mb-3">
                                <i class="bi bi-people-fill me-2"></i>{{ __('ui.profit_share_distribution') }}
                            </div>

                            <!-- TOTALS SUMMARY -->
                            <div class="row mb-4 text-center">
                                <div class="col-md-4">
                                    <div class="fw-semibold text-muted">{{ __('ui.total_profit') }}</div>
                                    <div class="h5 text-primary">{{ number_format($profit) }}</div>
                                </div>

                                <div class="col-md-4">
                                    <div class="fw-semibold text-muted">{{ __('ui.total_distributed') }}</div>
                                    <div class="h5 text-success">{{ number_format($totalShareDistributed) }}</div>
                                </div>

                                <div class="col-md-4">
                                    <div class="fw-semibold text-muted">{{ __('ui.company_profit') }}</div>
                                    <div class="h5 text-info">
                                        {{ number_format($profit - $totalShareDistributed) }}
                                    </div>
                                </div>
                            </div>

                            <!-- EMPLOYEE-WISE PROFIT SHARE -->
                            <div class="table-responsive">
                                <table class="table-bordered table-striped table">
                                    <thead class="table-light">
                                        <tr>
                                            <th width="44">#</th>
                                            <th>{{ __('ui.employee') }}</th>
                                            <th class="text-center">{{ __('ui.weight') }}</th>
                                            <th class="text-center">{{ __('ui.percent') }}</th>
                                            <th class="text-end">{{ __('ui.amount') }}</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($profitShares as $ps)
                                            <tr>
                                                <td class="text-muted">{{ $loop->iteration }}</td>
                                                <td>{{ $ps->employee->name }}</td>
                                                <td class="text-center">{{ $ps->share_weight }}</td>
                                                <td class="text-center">{{ number_format($ps->share_percent, 2) }}%</td>
                                                <td class="text-success fw-semibold text-end">
                                                    {{ number_format($ps->amount, 2) }}
                                                </td>
                                            </tr>
                                        @endforeach

                                        @if ($profitShares->isEmpty())
                                            <tr>
                                                <td colspan="5" class="text-muted py-3 text-center">
                                                    {{ __('ui.no_profit_distributed') }}
                                                </td>
                                            </tr>
                                        @endif
                                    </tbody>
                                </table>
                            </div>

                        </div>
                    @endif

                </div>
            </div>

        </div>

        <!-- ============================ -->
        <!-- TAB 2 — EMPLOYEES -->
        <!-- ============================ -->
        <div class="tab-pane fade" id="tab-employees">

            <div class="compact-card">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <div class="compact-title">
                        <i class="bi bi-people me-2"></i>{{ __('ui.assigned_employees') }}
                    </div>
                    <button class="btn btn-primary btn-sm" id="btnAssignEmployee">
                        <i class="bi bi-plus-circle me-2"></i>{{ __('ui.assign_employee') }}
                    </button>
                </div>

                @if ($project->employees->isEmpty())
                    <p class="text-muted">{{ __('ui.no_employees_assigned') }}</p>
                @else
                    <div class="table-responsive">
                        <table class="table-bordered table-striped table" style="width: 100% !important;">
                            <thead>
                                <tr>
                                    <th width="44">#</th>
                                    <th>{{ __('ui.name') }}</th>
                                    <th>{{ __('ui.position') }}</th>
                                    <th>{{ __('ui.role') }}</th>
                                    <th>{{ __('ui.share_weight') }}</th>
                                    <th>{{ __('ui.lead_question') }}</th>
                                    <th width="80">{{ __('ui.actions') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($project->employees as $emp)
                                    <tr>
                                        <td class="text-muted">{{ $loop->iteration }}</td>
                                        <td>{{ $emp->name }}</td>
                                        <td>{{ $emp->position }}</td>
                                        <td>{{ $emp->pivot->role }}</td>
                                        <td>{{ $emp->pivot->share_weight }}%</td>
                                        <td>
                                            @if ($emp->pivot->is_lead)
                                                <span class="badge bg-success">{{ __('ui.lead') }}</span>
                                            @else
                                                <span class="badge bg-secondary">{{ __('ui.member') }}</span>
                                            @endif
                                        </td>
                                        <td class="text-end">
                                            <button class="btn btn-sm btn-outline-danger btn-remove-employee" data-employee-id="{{ $emp->id }}">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>

        </div>

        <div class="tab-pane fade" id="tab-attendance">

            <div class="compact-card">

                <div class="compact-title mb-3">
                    <i class="bi bi-calendar-range me-2"></i> {{ __('ui.project_attendance') }}
                </div>

                <form id="fullAttendanceForm">
                    @csrf

                    <div class="table-responsive" style="white-space: nowrap;">
                        <table class="table-bordered table" style="min-width:1200px;">
                            <thead class="table-light">
                                <tr>
                                    <th width="44">#</th>
                                    <th style="min-width:180px;">
                                        {{ __('ui.employee') }}
                                    </th>

                                    @foreach ($dates as $date)
                                        <th class="text-center">
                                            {{ shamsi_day($date) }}
                                            <br>
                                            <button type="button" class="btn btn-sm btn-outline-primary mark-column mt-1" data-date="{{ $date }}">
                                                {{ __('ui.all_on_site') }}
                                            </button>
                                        </th>
                                    @endforeach
                                </tr>
                            </thead>

                            <tbody>
                                @foreach ($project->employees as $emp)
                                    <tr>
                                        <td class="text-muted">{{ $loop->iteration }}</td>
                                        <td>
                                            {{ $emp->name }}<br>
                                            <button type="button" class="btn btn-sm btn-outline-warning mark-row mt-1" data-emp="{{ $emp->id }}">
                                                {{ __('ui.mark_row_on_site') }}
                                            </button>
                                        </td>

                                        @foreach ($dates as $date)
                                            @php
                                                $status = $attendanceMap[$emp->id][$date] ?? '';
                                            @endphp

                                            <td class="p-0">
                                                <select name="attendance[{{ $emp->id }}][{{ $date }}]" class="form-select-sm attendance-cell form-select">
                                                    <option value="">--</option>

                                                    <option value="present" {{ $status == 'present' ? 'selected' : '' }}>
                                                        {{ __('ui.present') }}
                                                    </option>

                                                    <option value="absent" {{ $status == 'absent' ? 'selected' : '' }}>
                                                        {{ __('ui.absent') }}
                                                    </option>

                                                    <option value="half_day" {{ $status == 'half_day' ? 'selected' : '' }}>
                                                        {{ __('ui.half_day') }}
                                                    </option>

                                                    <option value="on_site" {{ $status == 'on_site' ? 'selected' : '' }}>
                                                        {{ __('ui.on_site') }}
                                                    </option>

                                                </select>
                                            </td>
                                        @endforeach

                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <div class="mt-3 text-end">
                        <button class="btn btn-primary" id="btnSaveFullAttendance">
                            {{ __('ui.save_all_attendance') }}
                        </button>
                    </div>

                </form>

            </div>

        </div>

        <!-- ============================ -->
        <!-- TAB 3 — EXPENSES -->
        <!-- ============================ -->
        <div class="tab-pane fade" id="tab-expenses">

            <div class="compact-card">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <div class="compact-title">
                        <i class="bi bi-receipt-cutoff me-2"></i>{{ __('ui.project_expenses') }}
                    </div>
                    <button class="btn btn-primary btn-sm" id="btnAddExpense">
                        <i class="bi bi-plus-circle me-2"></i>{{ __('ui.add_expense') }}
                    </button>
                </div>

                <table class="table" id="project-expenses-table" style="width: 100% !important;">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>{{ __('ui.date') }}</th>
                            <th>{{ __('ui.amount') }}</th>
                            <th>{{ __('ui.description') }}</th>
                            <th>{{ __('ui.paid_from') }}</th>
                            <th width="80">{{ __('ui.actions') }}</th>
                        </tr>
                    </thead>
                </table>
            </div>

        </div>

        <!-- ============================ -->
        <!-- TAB 4 — MATERIALS -->
        <!-- ============================ -->
        <div class="tab-pane fade" id="tab-materials">

            <div class="compact-card">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <div class="compact-title">
                        <i class="bi bi-box-seam me-2"></i>{{ __('ui.materials_consumption') }}
                    </div>
                    <button class="btn btn-primary btn-sm" id="btnAddMaterial">
                        <i class="bi bi-plus-circle me-2"></i>{{ __('ui.add_material') }}
                    </button>
                </div>

                <table class="table" id="project-materials-table" style="width: 100% !important;">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>{{ __('ui.material') }}</th>
                            <th>{{ __('ui.quantity') }}</th>
                            <th>{{ __('ui.unit_price') }}</th>
                            <th>{{ __('ui.total') }}</th>
                            <th>{{ __('ui.source') }}</th>
                            <th>{{ __('ui.purchased') }}</th>
                            <th width="80">{{ __('ui.actions') }}</th>
                        </tr>
                    </thead>
                </table>
            </div>

        </div>

        <!-- ============================ -->
        <!-- TAB 5 — PAYMENTS -->
        <!-- ============================ -->
        <div class="tab-pane fade" id="tab-payments">

            <div class="compact-card">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <div class="compact-title">
                        <i class="bi bi-cash me-2"></i>{{ __('ui.payments_received') }}
                    </div>
                    <button class="btn btn-primary btn-sm" id="btnAddPayment">
                        <i class="bi bi-plus-circle me-2"></i>{{ __('ui.add_payment') }}
                    </button>
                </div>

                <table class="table" id="paymentsTable" style="width: 100% !important;">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>{{ __('ui.client') }}</th>
                            <th>{{ __('ui.amount') }}</th>
                            <th>{{ __('ui.paid_to') }}</th>
                            <th>{{ __('ui.date') }}</th>
                            <th width="80">{{ __('ui.actions') }}</th>
                        </tr>
                    </thead>
                </table>
            </div>

        </div>

    </div>

    {{-- Assign Employee Modal --}}
<div class="modal fade" id="assignEmployeeModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header border-0 pb-0">
                <h5 class="modal-title fw-bold">{{ __('ui.assign_employee_to_project') }}</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>

            <div class="modal-body pt-3">
                <form id="assignEmployeeForm">
                    @csrf

                    <div class="mb-3">
                        <label class="form-label fw-semibold">
                            {{ __('ui.employee') }} <span class="text-danger">*</span>
                        </label>
                        <select name="employee_id" id="employee_id" class="form-select">
                            <option value="">{{ __('ui.select_employee') }}</option>
                            {{-- an employee already on this project is not offered again --}}
                            @php $onProject = $project->employees()->pluck('employees.id')->all(); @endphp
                            @foreach ($employees->whereNotIn('id', $onProject) as $employee)
                                <option value="{{ $employee->id }}">
                                    {{ $employee->name }} ({{ $employee->position }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold">{{ __('ui.role') }}</label>
                        <input type="text" name="role" class="form-control" placeholder="{{ __('ui.role_placeholder') }}">
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold">{{ __('ui.share_weight') }}</label>
                        <input type="number" step="0.01" name="share_weight" class="form-control" placeholder="{{ __('ui.share_weight_placeholder') }}">
                        <div class="form-text">{{ __('ui.share_weight_help') }}</div>
                    </div>

                    <div class="form-check mb-4">
                        <input type="checkbox" name="is_lead" id="is_lead" value="1" class="form-check-input">
                        <label class="form-check-label">{{ __('ui.set_as_lead_employee') }}</label>
                    </div>

                    <button type="submit" id="assignEmployeeSubmit" class="btn btn-primary w-100 btn-modern btn-primary-modern">
                        {{ __('ui.assign_employee') }}
                    </button>

                    <div class="d-none mt-3" id="assignEmployeeErrors">
                        <div class="alert alert-danger"></div>
                    </div>
                </form>
            </div>

        </div>
    </div>
</div>

{{-- Expense Modal --}}
<div class="modal fade" id="expenseModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">

            <div class="modal-header">
                <h5 class="modal-title" id="expenseModalTitle">{{ __('ui.add_expense') }}</h5>
                <button class="btn-close" data-bs-dismiss="modal"></button>
            </div>

            <div class="modal-body">
                <form id="expenseForm">
                    @csrf
                    <input type="hidden" id="expense_id">

                    <div class="row g-3">

                        <div class="col-md-6">
                            <label>{{ __('ui.amount') }} *</label>
                            <input type="number" step="0.01" class="form-control" id="amount" name="amount">
                        </div>

                        <div class="col-md-6">
                            <label>{{ __('ui.date') }} *</label>
                            <input type="text" data-shamsi-date inputmode="numeric" autocomplete="off" dir="ltr" placeholder="1405/01/01" value="{{ input_date(now()) }}" class="form-control" id="expense_date" name="expense_date">
                        </div>

                        <div class="col-12">
                            <label>{{ __('ui.paid_from') }} *</label>
                            <select id="paid_from_account_id" name="paid_from_account_id" class="form-select">
                                @foreach ($accounts as $acc)
                                    <option value="{{ $acc->id }}">[{{ $acc->code }}] {{ $acc->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-md-6">
                            <label>{{ __('ui.currency') }} *</label>
                            <select id="currency_id" name="currency_id" class="form-select">
                                @foreach ($currencies as $c)
                                    <option value="{{ $c->id }}">{{ $c->code }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-12">
                            <label>{{ __('ui.description') }}</label>
                            <textarea id="description" name="description" class="form-control" rows="3"></textarea>
                        </div>

                    </div>

                    <div class="mt-4">
                        <button class="btn btn-primary w-100 btn-modern btn-primary-modern" id="expenseSubmit">
                            {{ __('ui.save_expense') }}
                        </button>
                    </div>

                    <div class="d-none mt-3" id="expenseErrors">
                        <div class="alert alert-danger mb-0"></div>
                    </div>

                </form>
            </div>

        </div>
    </div>
</div>
{{-- Material Modal --}}
<div class="modal fade" id="materialModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">

            <div class="modal-header">
                <h5 class="modal-title" id="materialModalTitle">{{ __('ui.add_material_used') }}</h5>
                <button class="btn-close" data-bs-dismiss="modal"></button>
            </div>

            <div class="modal-body">

                <form id="materialForm">
                    @csrf

                    <input type="hidden" id="project_material_id">
                    <input type="hidden" id="material_currency_id" name="currency_id">

                    <div class="mb-3">
                        <label class="form-label fw-semibold">{{ __('ui.material') }} *</label>
                        <select id="material_id_select" name="material_id" class="select2-material form-select">
                            <option value="">{{ __('ui.select_material') }}</option>
                            @foreach (\App\Models\Material::orderBy('name')->get() as $m)
                                <option value="{{ $m->id }}">{{ $m->name }}</option>
                            @endforeach
                        </select>
                        <small id="materialStockInfo" class="text-muted">{{ __('ui.stock') }}: --</small><br>
                        <small id="materialPriceInfo" class="text-muted">{{ __('ui.latest_price') }}: --</small>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-4">
                            <label>{{ __('ui.qty') }} *</label>
                            <input type="number" step="0.01" min="0.01" id="material_quantity" name="quantity" class="form-control">
                        </div>

                        <div class="col-md-4">
                            <label>{{ __('ui.unit_price') }}</label>
                            <input type="number" step="0.01" id="material_unit_price" class="form-control" readonly>
                        </div>

                        <div class="col-md-4">
                            <label>{{ __('ui.total') }}</label>
                            <input type="text" id="material_total_cost" class="form-control bg-light" readonly>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label>{{ __('ui.currency') }}</label>
                        <input type="text" id="material_currency_label" class="form-control bg-light" readonly>
                    </div>

                    <button class="btn btn-primary w-100 btn-modern btn-primary-modern" id="materialSubmit">
                        {{ __('ui.save_material') }}
                    </button>

                    <div class="d-none mt-3" id="materialErrors">
                        <div class="alert alert-danger"></div>
                    </div>

                </form>
            </div>

        </div>
    </div>
</div>
{{-- Payment Modal --}}
<div class="modal fade" id="paymentModal">
    <div class="modal-dialog">

        <form id="paymentForm">
            @csrf
            <input type="hidden" id="payment_id" name="payment_id">

            <div class="modal-content">

                <div class="modal-header">
                    <h5 class="modal-title">{{ __('ui.add_payment') }}</h5>
                    <button class="btn-close" data-bs-dismiss="modal"></button>
                </div>

                <div class="modal-body">

                    <div class="mb-2">
                        <label>{{ __('ui.client') }}</label>
                        <select class="form-select" name="client_account_id">
                            @foreach ($clients as $client)
                                <option value="{{ $client->id }}">
                                    [{{ $client->code }}] {{ $client->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="mb-2">
                        <label>{{ __('ui.paid_to_employee') }}</label>
                        <select class="form-select" name="employee_id">
                            <option value="">{{ __('ui.none') }}</option>
                            @foreach ($assignedEmployees as $emp)
                                <option value="{{ $emp->id }}">{{ $emp->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="mb-2">
                        <label>{{ __('ui.currency') }}</label>
                        <select class="form-select" name="currency_id">
                            @foreach ($currencies as $c)
                                <option value="{{ $c->id }}">{{ $c->code }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="mb-2">
                        <label>{{ __('ui.amount') }}</label>
                        <input type="number" class="form-control" name="amount" step="0.01">
                    </div>

                    <div class="mb-2">
                        <label>{{ __('ui.received_in') }}</label>
                        <select class="form-select" name="received_in_account_id">
                            @foreach ($accounts as $safe)
                                <option value="{{ $safe->id }}">[{{ $safe->code }}] {{ $safe->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="mb-2">
                        <label>{{ __('ui.date') }}</label>
                        <input type="text" data-shamsi-date inputmode="numeric" autocomplete="off" dir="ltr" placeholder="1405/01/01" value="{{ input_date(now()) }}" class="form-control" name="payment_date">
                    </div>

                    <div class="mb-2">
                        <label>{{ __('ui.note') }}</label>
                        <textarea class="form-control" name="note"></textarea>
                    </div>

                </div>

                <div class="modal-footer">
                    <button class="btn btn-secondary" data-bs-dismiss="modal">{{ __('ui.cancel') }}</button>
                    <button class="btn btn-primary" id="btnSavePayment">{{ __('ui.save') }}</button>
                </div>

            </div>

        </form>

    </div>
</div>


@endsection

@section('js')
    {{-- jQuery (must load first) --}}
    {{-- Select2 --}}
    <script src="{{ asset('libs/select2@4.1.0-rc.0/select2.min.js') }}"></script>

    {{-- DataTables --}}
    <script src="{{ asset('libs/datatables@1.13.6/jquery.dataTables.min.js') }}"></script>
    <script src="{{ asset('libs/datatables@1.13.6/dataTables.bootstrap5.min.js') }}"></script>

    {{-- DataTables Buttons (optional) --}}
    <script src="{{ asset('libs/datatables-buttons@2.4.1/dataTables.buttons.min.js') }}"></script>
    <script src="{{ asset('libs/datatables-buttons@2.4.1/buttons.bootstrap5.min.js') }}"></script>
    <script src="{{ asset('libs/datatables-buttons@2.4.1/buttons.html5.min.js') }}"></script>

    <script src="{{ asset('libs/sweetalert2@11/sweetalert2.all.min.js') }}"></script>
    <script>
        // the overview's money, worked out again by the server after any change in a tab
        function refreshFinancials() {
            $.getJSON(@json(route('admin.projects.financials', $project->id)), function(f) {
                const fmt = v => Number(v).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
                $('[data-fin]').each(function() {
                    const k = $(this).data('fin');
                    if (k in f) $(this).text(fmt(f[k]));
                });
                $('[data-fin="profit"]').toggleClass('text-success', f.profit >= 0).toggleClass('text-danger', f.profit < 0);
                $('[data-fin="cash"]').toggleClass('text-primary', f.cash >= 0).toggleClass('text-danger', f.cash < 0);
                if (Array.isArray(f.shares) && f.shares.length) {
                    $('#projectShares').html(f.shares.map((s, i) =>
                        `<tr><td class="text-muted">${i + 1}</td><td>${$('<i>').text(s.name).html()}</td><td class="text-center" dir="ltr">${s.days}</td>` +
                        `<td class="text-end" dir="ltr">${fmt(s.salary)}</td><td class="text-end" dir="ltr">${fmt(s.amount)} <small class="text-muted">(${s.percent}%)</small></td>` +
                        `<td class="text-end fw-semibold" dir="ltr">${fmt(s.total)}</td></tr>`).join(''));
                }
            });
        }
    </script>
    <script>
        $(function() {

            // ==========================================
            // APPLY SELECT2 TO ALL .form-select ELEMENTS
            // ==========================================
            function initSelect2() {
                $('.form-select').each(function() {

                    // Skip if already initialized
                    if ($(this).hasClass("select2-hidden-accessible")) return;

                    // Detect parent modal
                    let $modalParent = $(this).closest('.modal');

                    if ($modalParent.length) {
                        // Inside modal → attach select2 properly
                        $(this).select2({
                            dropdownParent: $modalParent,
                            width: '100%'
                        });
                    } else {
                        // Normal page select
                        $(this).select2({
                            width: '100%'
                        });
                    }
                });
            }

            // Run on page load
            initSelect2();

            // Run again whenever any modal is opened (fixes dynamic modals)
            $(document).on('shown.bs.modal', function() {
                initSelect2();
            });

        });

        $(function() {

            // Mark entire row On-Site
            $('.mark-row').on('click', function() {
                let empId = $(this).data('emp');

                $(`select[name^="attendance[${empId}]"]`)
                    .val('on_site')
                    .trigger('change.select2'); // <-- IMPORTANT
            });

            // Mark entire column On-Site
            $('.mark-column').on('click', function() {
                let date = $(this).data('date');

                $(`select[name$="[${date}]"]`)
                    .val('on_site')
                    .trigger('change.select2'); // <-- IMPORTANT
            });

            // Save All Attendance
            $('#fullAttendanceForm').on('submit', function(e) {
                e.preventDefault();

                $('#btnSaveFullAttendance').prop('disabled', true).text('Saving...');

                $.post(
                        "{{ route('admin.projects.attendance.full-save', $project->id) }}",
                        $(this).serialize()
                    )
                    .done(res => {
                        Swal.fire({
                            icon: 'success',
                            title: 'Saved!',
                            text: res.message,
                            timer: 1000,
                            showConfirmButton: false
                        });
                    })
                    .always(() => {
                        $('#btnSaveFullAttendance').prop('disabled', false).text('Save All Attendance');
                    });
            });

        });
    </script>

    <script>
        $(function() {

            // =========================
            // MARK PROJECT AS COMPLETED
            // =========================
            $('#btnMarkCompleted').on('click', function() {
                Swal.fire({
                    title: "Mark as Completed?",
                    text: "After marking completed, no changes will be allowed.",
                    icon: "warning",
                    showCancelButton: true,
                    confirmButtonText: "Yes, complete it",
                }).then(result => {

                    if (!result.isConfirmed) return;

                    $.post("{{ route('admin.projects.markCompleted', $project->id) }}", {})
                        .done(function(res) {

                            Swal.fire({
                                icon: "success",
                                title: "Completed",
                                text: res.message,
                                timer: 1500,
                                showConfirmButton: false
                            });

                            setTimeout(() => location.reload(), 1600);
                        })
                        .fail(function(xhr) {

                            let msg = "Unable to complete the project.";

                            if (xhr.responseJSON && xhr.responseJSON.message) {
                                msg = xhr.responseJSON.message; // <-- your backend message
                            }

                            Swal.fire({
                                icon: "error",
                                title: "Error",
                                text: msg,
                            });
                        });

                });
            });



            // =================================================
            // IF PROJECT IS COMPLETED → DISABLE ALL EDIT ACTIONS
            // =================================================
            const projectCompleted = "{{ $project->status }}" === "completed";

            if (projectCompleted) {
                // Disable opening all modals
                $('#btnAddExpense, #btnAddMaterial, #btnAddPayment, #btnAssignEmployee').remove();
                $('.btn-edit, .btn-delete, .btn-edit-payment, .btn-delete-payment, .btn-edit-material, .btn-delete-material, .btn-remove-employee')
                    .remove();

                // Block modal opening entirely
                $(document).on('show.bs.modal', function(e) {
                    e.preventDefault();
                    return false;
                });

                // Remove all clickable edit icons inside datatables
                $('#project-expenses-table, #project-materials-table, #paymentsTable')
                    .find('button')
                    .remove();

                console.log("Project is completed — all editing disabled.");
            }

            // ==========================================
            // INIT SELECT2 FOR MATERIAL SELECT
            // ==========================================
            $('.select2-material').select2({
                dropdownParent: $('#materialModal'),
                width: '100%'
            });

            // ==========================================
            // PROJECT MATERIALS DATATABLE
            // ==========================================
            let matTable = $('#project-materials-table').DataTable({
                processing: true,
                serverSide: true,
                searching: false,
                changeLength: false,
                info: false,
                paging: false,
                ajax: "{{ route('admin.projects.materials.data', $project->id) }}",
                columns: [{
                        data: 'DT_RowIndex',
                        orderable: false,
                        searchable: false
                    },
                    {
                        data: 'material_name'
                    },
                    {
                        data: 'qty'
                    },
                    {
                        data: 'unit_price'
                    },
                    {
                        data: 'total_cost'
                    },
                    {
                        data: 'purchase_source'
                    },
                    {
                        data: 'purchased_at'
                    },
                    {
                        data: 'actions',
                        orderable: false,
                        searchable: false
                    }
                ]
            });

            // ==========================================
            // HELPERS
            // ==========================================
            function previewMaterialTotal() {
                let q = parseFloat($('#material_quantity').val()) || 0;
                let p = parseFloat($('#material_unit_price').val()) || 0;
                $('#material_total_cost').val((q * p).toFixed(2));
            }

            function loadMaterialInfo(materialId) {
                if (!materialId) {
                    $('#materialStockInfo').text('Stock: --');
                    $('#materialPriceInfo').text('Latest Price: --');
                    $('#material_unit_price').val('');
                    $('#material_total_cost').val('');
                    $('#material_currency_id').val('');
                    $('#material_currency_label').val('');
                    return;
                }

                let url = "{{ route('admin.projects.materials.info', ':id') }}".replace(':id', materialId);

                $.get(url, function(res) {
                    $('#materialStockInfo').text('Stock: ' + (res.stock ?? 0));

                    if (res.latest_purchase) {
                        $('#material_unit_price').val(res.latest_purchase.unit_price);
                        $('#material_currency_id').val(res.latest_purchase.currency_id);
                        $('#material_currency_label').val(res.latest_purchase.currency_code || '');
                        $('#materialPriceInfo').text(
                            'Latest Price: ' + res.latest_purchase.unit_price + ' ' + (res.latest_purchase.currency_code || '')
                        );
                    } else {
                        $('#material_unit_price').val('');
                        $('#material_currency_id').val('');
                        $('#material_currency_label').val('');
                        $('#materialPriceInfo').text('Latest Price: --');
                    }

                    previewMaterialTotal();
                });
            }

            // ==========================================
            // OPEN ADD MATERIAL MODAL
            // ==========================================
            $('#btnAddMaterial').click(function() {
                $('#materialForm')[0].reset();
                $('#project_material_id').val('');
                $('#material_id_select').val('').trigger('change');
                $('#materialStockInfo').text('Stock: --');
                $('#materialPriceInfo').text('Latest Price: --');
                $('#material_total_cost').val('');
                $('#material_currency_label').val('');
                $('#materialErrors').addClass('d-none').find('.alert').html('');
                $('#materialModalTitle').text("Add Material Used");
                $('#materialModal').modal('show');
            });

            // MATERIAL CHANGE → LOAD STOCK + PRICE
            $('#material_id_select').on('change', function() {
                let id = $(this).val();
                loadMaterialInfo(id);
            });

            // QUANTITY CHANGE → PREVIEW TOTAL
            $('#material_quantity').on('input', previewMaterialTotal);

            // ==========================================
            // SUBMIT (CREATE / UPDATE)
            // ==========================================
            $('#materialForm').on('submit', function(e) {
                e.preventDefault();

                let id = $('#project_material_id').val();

                let url = id ?
                    "{{ route('admin.projects.materials.update', ':id') }}".replace(':id', id) :
                    "{{ route('admin.projects.materials.store', $project->id) }}";

                let data = $(this).serialize();
                if (id) {
                    // Route already POST, no need for PUT, but safe to send override
                    data += '&_method=POST';
                }

                $('#materialSubmit').text('Saving...').prop('disabled', true);

                $.post(url, data)
                    .done(function(res) {
                        Swal.fire('Success', res.message, 'success');
                        $('#materialModal').modal('hide');
                        setTimeout(function() {
                            matTable.ajax.reload(null, false); refreshFinancials();
                        }, 500);
                    })
                    .fail(function(xhr) {
                        let html = '<ul>';
                        if (xhr.responseJSON && xhr.responseJSON.errors) {
                            $.each(xhr.responseJSON.errors, function(k, v) {
                                html += '<li>' + v + '</li>';
                            });
                        } else if (xhr.responseJSON && xhr.responseJSON.message) {
                            html += '<li>' + xhr.responseJSON.message + '</li>';
                        } else {
                            html += '<li>Something went wrong</li>';
                        }
                        html += '</ul>';

                        $('#materialErrors').removeClass('d-none')
                            .find('.alert').html(html);
                    })
                    .always(function() {
                        $('#materialSubmit').text('Save').prop('disabled', false);
                    });
            });

            // ==========================================
            // EDIT MATERIAL
            // ==========================================
            $(document).on('click', '.btn-edit-material', function() {
                let id = $(this).data('id');
                let url = "{{ route('admin.projects.materials.show', ':id') }}".replace(':id', id);

                $.get(url, function(pm) {
                    $('#project_material_id').val(pm.id);
                    $('#material_id_select').val(pm.material_id).trigger('change');
                    $('#material_quantity').val(pm.quantity);
                    $('#material_unit_price').val(pm.unit_price);
                    $('#material_currency_id').val(pm.currency_id);
                    $('#material_total_cost').val(parseFloat(pm.total_cost).toFixed(2));
                    $('#materialErrors').addClass('d-none').find('.alert').html('');
                    $('#materialModalTitle').text('Edit Material Used');

                    // reload stock + latest price (info only; price for calc uses stored unit_price)
                    loadMaterialInfo(pm.material_id);

                    $('#materialModal').modal('show');
                });
            });

            // ==========================================
            // DELETE MATERIAL
            // ==========================================
            $(document).on('click', '.btn-delete-material', function() {
                let id = $(this).data('id');
                let url = "{{ route('admin.projects.materials.destroy', ':id') }}".replace(':id', id);

                Swal.fire({
                    title: "Delete this material usage?",
                    icon: "warning",
                    showCancelButton: true,
                    confirmButtonText: "Delete"
                }).then(function(res) {
                    if (!res.isConfirmed) return;

                    $.post(url, {
                        _method: 'DELETE'
                    }, function(resp) {
                        Swal.fire('Deleted', resp.message, 'success');
                        setTimeout(function() {
                            matTable.ajax.reload(null, false); refreshFinancials();
                        }, 500);
                    }).fail(function() {
                        Swal.fire('Error', 'Unable to delete material usage.', 'error');
                    });
                });
            });

        });
    </script>

    <script>
        $(function() {
            $.ajaxSetup({
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                }
            });

            // OPEN ASSIGN EMPLOYEE MODAL
            $('#btnAssignEmployee').on('click', function() {
                $('#assignEmployeeForm')[0].reset();
                $('#assignEmployeeErrors').addClass('d-none').find('.alert').html('');
                $('#assignEmployeeModal').modal('show');
            });

            // SUBMIT ASSIGN EMPLOYEE
            $('#assignEmployeeForm').on('submit', function(e) {
                e.preventDefault();

                const url = "{{ route('admin.projects.employees.assign', $project) }}";
                const formData = $(this).serialize();

                $('#assignEmployeeSubmit').prop('disabled', true).text('Saving...');

                $.post(url, formData)
                    .done(function(res) {
                        Swal.fire({
                            icon: 'success',
                            title: 'Success',
                            text: res.message || 'Employee assigned successfully.',
                            timer: 1200,
                            showConfirmButton: false
                        });

                        $('#assignEmployeeModal').modal('hide');
                        // simplest: reload page to refresh employees list
                        setTimeout(function() {
                            window.location.reload();
                        }, 2000);
                    })
                    .fail(function(xhr) {
                        if (xhr.status === 422) {
                            let errors = xhr.responseJSON.errors || {};
                            let html = '<ul class="mb-0">';
                            $.each(errors, function(key, val) {
                                html += '<li>' + val[0] + '</li>';
                            });
                            html += '</ul>';

                            $('#assignEmployeeErrors').removeClass('d-none')
                                .find('.alert').html(html);
                        } else {
                            Swal.fire('Error', 'Something went wrong while assigning employee.', 'error');
                        }
                    })
                    .always(function() {
                        $('#assignEmployeeSubmit').prop('disabled', false).text('Save');
                    });
            });

            // REMOVE EMPLOYEE FROM PROJECT
            $(document).on('click', '.btn-remove-employee', function() {
                let employeeId = $(this).data('employee-id');
                let url = "{{ route('admin.projects.employees.remove', [$project->id, ':employeeId']) }}"
                    .replace(':employeeId', employeeId);

                Swal.fire({
                    title: 'Are you sure?',
                    text: 'This will remove the employee from this project.',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonText: 'Yes, remove',
                    cancelButtonText: 'Cancel'
                }).then((result) => {
                    if (result.isConfirmed) {
                        $.ajax({
                            url: url,
                            type: 'POST',
                            data: {
                                _method: 'DELETE'
                            },
                            success: function(res) {
                                Swal.fire({
                                    icon: 'success',
                                    title: 'Removed',
                                    text: res.message || 'Employee removed successfully.',
                                    timer: 1200,
                                    showConfirmButton: false
                                });

                                setTimeout(function() {
                                    window.location.reload();
                                }, 2000);
                            },
                            error: function() {
                                Swal.fire('Error', 'Unable to remove employee.', 'error');
                            }
                        });
                    }
                });
            });
        });
    </script>
    <script>
        $(function() {

            $.ajaxSetup({
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                }
            });

            // ============================
            // INITIALIZE EXPENSES TABLE
            // ============================
            let table = $('#project-expenses-table').DataTable({
                processing: true,
                serverSide: true,
                searching: false,
                changeLength: false,
                info: false,
                paging: false,
                ajax: "{{ route('admin.projects.expenses.data', $project->id) }}",
                columns: [{
                        data: 'DT_RowIndex',
                        orderable: false,
                        searchable: false
                    },
                    {
                        data: 'expense_date'
                    },
                    {
                        data: 'amount'
                    },
                    {
                        data: 'description'
                    },
                    {
                        data: 'paid_from'
                    },
                    {
                        data: 'actions'
                    }
                ]
            });


            // ============================
            // OPEN MODAL — ADD EXPENSE
            // ============================
            $('#btnAddExpense').click(function() {
                $('#expenseForm')[0].reset();
                $('#expense_id').val('');
                $('#expenseErrors').addClass('d-none');
                $('#expenseModalTitle').text('Add Expense');
                $('#expenseModal').modal('show');
            });


            // ============================
            // SUBMIT (CREATE / UPDATE)
            // ============================
            $('#expenseForm').on('submit', function(e) {
                e.preventDefault();

                let id = $('#expense_id').val();
                let url = id ?
                    "{{ route('admin.projects.expenses.update', ':id') }}".replace(':id', id) :
                    "{{ route('admin.projects.expenses.store', $project->id) }}";

                let data = $(this).serialize();
                if (id) data += '&_method=POST';

                $('#expenseSubmit').text('Saving...').prop('disabled', true);

                $.post(url, data)
                    .done(res => {
                        Swal.fire('Success', res.message, 'success');
                        $('#expenseModal').modal('hide');
                        setTimeout(function() {
                            table.ajax.reload(null, false); refreshFinancials();
                        }, 500);
                    })
                    .fail(xhr => {
                        let errors = xhr.responseJSON.errors || {};
                        let html = '<ul>';
                        $.each(errors, (k, v) => html += `<li>${v}</li>`);
                        html += '</ul>';
                        $('#expenseErrors').removeClass('d-none').find('.alert').html(html);
                    })
                    .always(() => {
                        $('#expenseSubmit').text('Save').prop('disabled', false);
                    });
            });


            // ============================
            // EDIT
            // ============================
            $(document).on('click', '.btn-edit', function() {
                let id = $(this).data('id');
                let url = "{{ route('admin.projects.expenses.show', ':id') }}".replace(':id', id);

                $.get(url, function(e) {
                    $('#expense_id').val(e.id);
                    $('#amount').val(e.amount);
                    $('#expense_date').val(e.expense_date);
                    $('#paid_from_account_id').val(e.paid_from_account_id);
                    $('#currency_id').val(e.currency_id);
                    $('#description').val(e.description);

                    $('#expenseModalTitle').text('Edit Expense');
                    $('#expenseModal').modal('show');
                });
            });


            // ============================
            // DELETE
            // ============================
            $(document).on('click', '.btn-delete', function() {
                let id = $(this).data('id');
                let url = "{{ route('admin.projects.expenses.destroy', ':id') }}".replace(':id', id);

                Swal.fire({
                    title: 'Delete?',
                    icon: 'warning',
                    showCancelButton: true
                }).then(res => {
                    if (!res.isConfirmed) return;

                    $.post(url, {
                        _method: 'DELETE'
                    }, function(res) {
                        Swal.fire('Deleted', res.message, 'success');
                        setTimeout(function() {
                            table.ajax.reload(null, false); refreshFinancials();
                        }, 500);
                    });
                });
            });

        });
    </script>

    <script>
        $(function() {

            // ============================
            // PROJECT PAYMENTS TABLE
            // ============================
            let paymentTable = $('#paymentsTable').DataTable({
                processing: true,
                serverSide: true,
                searching: false,
                changeLength: false,
                info: false,
                paging: false,
                ajax: "{{ route('admin.projects.project-payments.data', $project->id) }}",
                columns: [{
                        data: 'DT_RowIndex',
                        orderable: false,
                        searchable: false
                    },
                    {
                        data: 'client'
                    },
                    {
                        data: 'amount'
                    },
                    {
                        data: 'employee'
                    },
                    {
                        data: 'payment_date'
                    },
                    {
                        data: 'actions',
                        orderable: false,
                        searchable: false
                    }
                ]
            });

            // ============================
            // OPEN ADD PAYMENT MODAL
            // ============================
            $('#btnAddPayment').click(function() {
                $('#paymentForm')[0].reset();
                $('#payment_id').val('');
                $('#paymentModal .modal-title').text(@json(__('ui.add_payment')));
                $('#paymentModal').modal('show');
            });

            // ============================
            // SAVE PAYMENT (ADD/UPDATE)
            // ============================
            $('#paymentForm').on('submit', function(e) {
                e.preventDefault();

                let id = $('#payment_id').val();
                let url = id ?
                    "{{ route('admin.projects.project-payments.update', ':id') }}".replace(':id', id) :
                    "{{ route('admin.projects.project-payments.store', $project->id) }}";

                let formData = $(this).serialize();
                if (id) formData += '&_method=PUT';

                $('#btnSavePayment').text('Saving...').prop('disabled', true);

                $.post(url, formData)
                    .done(res => {
                        Swal.fire('Success', res.message, 'success');
                        $('#paymentModal').modal('hide');
                        setTimeout(function() {
                            paymentTable.ajax.reload(null, false); refreshFinancials();
                        }, 500);
                    })
                    .fail(xhr => {
                        let errors = xhr.responseJSON?.errors || {};
                        let html = '<ul>';
                        $.each(errors, (k, v) => html += `<li>${v}</li>`);
                        html += '</ul>';

                        Swal.fire('Error', html, 'error');
                    })
                    .always(() => {
                        $('#btnSavePayment').text('Save').prop('disabled', false);
                    });
            });

            // ============================
            // EDIT PAYMENT
            // ============================
            $(document).on('click', '.btn-edit-payment', function() {
                let id = $(this).data('id');
                let url = "{{ route('admin.projects.project-payments.show', ':id') }}".replace(':id', id);

                $.get(url, function(p) {
                    $('#payment_id').val(p.id);
                    $('select[name="client_account_id"]').val(p.client_account_id);
                    $('select[name="employee_id"]').val(p.employee_id);
                    $('select[name="currency_id"]').val(p.currency_id);
                    if (p.received_in_account_id) $('select[name="received_in_account_id"]').val(p.received_in_account_id);
                    $('input[name="amount"]').val(p.amount);
                    $('input[name="payment_date"]').val(p.payment_date);
                    $('textarea[name="note"]').val(p.note);

                    $('#paymentModal .modal-title').text(@json(__('ui.edit_payment')));
                    $('#paymentModal').modal('show');
                });
            });

            // ============================
            // DELETE PAYMENT
            // ============================
            $(document).on('click', '.btn-delete-payment', function() {
                let id = $(this).data('id');
                let url = "{{ route('admin.projects.project-payments.destroy', ':id') }}".replace(':id', id);

                Swal.fire({
                    title: "Delete Payment?",
                    icon: "warning",
                    showCancelButton: true,
                    confirmButtonText: "Delete"
                }).then(res => {
                    if (!res.isConfirmed) return;

                    $.post(url, {
                        _method: 'DELETE'
                    }, function(resp) {
                        Swal.fire('Deleted', resp.message, 'success');
                        setTimeout(function() {
                            paymentTable.ajax.reload(null, false); refreshFinancials();
                        }, 500);
                    }).fail(() => {
                        Swal.fire('Error', 'Unable to delete payment.', 'error');
                    });
                });
            });
        });
    </script>
@endsection
