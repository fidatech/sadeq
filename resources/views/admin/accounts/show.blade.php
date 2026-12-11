@extends('layouts.admin.base')

@section('title', 'Account Details')

@section('css')
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/buttons/2.4.1/css/buttons.bootstrap5.min.css">
    <link rel="stylesheet"
        href="https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/daterangepicker/daterangepicker.css" />
    <link href="https://fonts.googleapis.com/earlyaccess/droidarabickufi.css" rel="stylesheet">

    <style>
        * {
            color: initial;
            background-color: initial;
        }

        html {
            font-size: 15px;
        }

        .export-box {
            background: #fff;
            margin: 0;
            padding: 1rem 1.25rem;
            border-radius: 12px;
            box-shadow: 0 0 25px rgba(0, 0, 0, 0.04);
            border: 1px solid #f1f1f1;
        }

        .export-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 2px solid #eee;
            margin-bottom: 1rem;
            padding-bottom: 0.75rem;
        }

        .export-header img {
            height: 40px;
        }

        .balance-positive {
            color: white !important;
            text-shadow: 0 0 5px black;
        }

        .balance-negative {
            color: yellow !important;
            font-weight: 700;
            text-shadow: 0 0 5px black;
        }

        .export-footer {
            text-align: center;
            font-size: 0.85rem;
            color: #666;
        }

        .export-actions {
            text-align: right;
        }

        .safe-export * {
            color: #000 !important;
            background-color: #fff !important;
            border-color: #ccc !important;
            box-shadow: none !important;
            text-shadow: none !important;
        }

        .filter-badge {
            font-size: 0.8rem;
            text-transform: uppercase;
            letter-spacing: .04em;
        }

        .summary-label {
            font-size: 0.8rem;
            color: #6c757d;
        }

        .summary-value {
            font-weight: 700;
            font-size: 1rem;
        }

        .table-card-header {
            border-bottom: 1px solid #f1f1f1;
            background: #fff;
        }
    </style>
@endsection

@section('content')
<div class="row g-4">

    {{-- TOP: Summary + Filters --}}
    <div class="col-12">
        <div class="row g-4">
            {{-- Left: Account summary / export-box --}}
            <div class="col-md-4">
                <div class="card shadow-sm border-0 h-100">
                    <div class="card-body p-3">
                        <div class="export-actions mb-2 text-end">
                            <a href="{{ route('admin.accounts.exportPdf', $account->id) }}" class="btn btn-sm btn-outline-primary">
                                <i class="fas fa-file-pdf"></i> {{ __('ui.pdf_statement') }}
                            </a>
                        </div>

                        <div id="export-area" class="export-box">
                            <div class="export-header">
                                @if(!empty($setting?->logo))
                                    <img src="{{ asset('images/' . $setting->logo) }}" alt="{{ $setting->company_name }}">
                                @endif
                                <div class="text-end">
                                    <h6 class="mb-0" style="font-size: 1rem;">{{ __('ui.account_summary') }}</h6>
                                    <small style="color: #6c757d;">{{ now()->format('Y-m-d H:i:s') }}</small>
                                </div>
                            </div>

                            <div class="row gy-3">
                                <div class="col-12">
                                    <div class="card border-0 shadow-sm h-100">
                                        <div class="card-body p-2">
                                            <h6 class="text-primary fw-semibold mb-2" style="font-size: 0.95rem;">
                                                <i class="fas fa-user-circle me-1"></i> {{ __('ui.client_information') }}
                                            </h6>
                                            <div class="row mb-2">
                                                <div class="col-6">
                                                    <div class="fw-semibold text-dark" style="font-size: 0.9rem;">
                                                        {{ $account->code }}
                                                    </div>
                                                    <div class="text-muted small">{{ __('ui.code') }}</div>
                                                </div>
                                                <div class="col-6">
                                                    <div class="fw-semibold text-dark" style="font-size: 0.9rem;">
                                                        {{ $account->name }}
                                                    </div>
                                                    <div class="text-muted small">{{ __('ui.name') }}</div>
                                                </div>
                                            </div>
                                            @if($account->subCategory)
                                                <div class="row">
                                                    <div class="col-12">
                                                        <div class="fw-semibold text-dark" style="font-size: 0.9rem;">
                                                            {{ $account->subCategory->name }}
                                                        </div>
                                                        <div class="text-muted small">{{ __('ui.account_type') }}</div>
                                                    </div>
                                                </div>
                                            @endif
                                        </div>
                                    </div>
                                </div>

                                {{-- Note section (optional, keep commented if not used) --}}
                                {{--
                                <div class="col-12">
                                    <div class="export-footer mt-3 px-1">
                                        <div class="rounded-3 p-3 shadow-sm"
                                            style="background: linear-gradient(135deg, #f25959, #ef5550); border: 1px solid #e4e4e4;">
                                            <div class="mb-2" style="font-size: 0.85rem; font-weight: 500; color: white; text-shadow: 0 0 2px orange;">
                                                <span style="font-size: 1rem;">&#x1F4CB;</span>
                                                <span style="font-weight: normal;">{{ $setting->note_en }}</span>
                                            </div>
                                            <div style="font-size: 0.85rem; font-family: 'Droid Arabic Kufi', sans-serif; direction: rtl; color: white; text-shadow: 0 0 2px black;">
                                                {{ $setting->note_fa }}
                                            </div>
                                            <div style="font-size: 0.85rem; font-family: 'Droid Arabic Kufi', sans-serif; direction: rtl; color: white; text-shadow: 0 0 2px black;">
                                                {{ $setting->note_ps }}
                                            </div>
                                        </div>
                                        <div class="small text-muted mt-3" style="font-size: 0.80rem; color: black;">
                                            {{ $setting->company_name }} &middot; {{ $setting->email }} &middot; {{ $setting->contact }}
                                        </div>
                                    </div>
                                </div>
                                --}}
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Right: Filters + Currency summary cards --}}
            <div class="col-md-8">
                <div class="card shadow-sm border-0 h-100">
                    <div class="card-header bg-white border-0 pb-1">
                        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                            <div>
                                <h5 class="mb-0">{{ __('ui.balances_filters') }}</h5>
                                <small class="text-muted">{{ __('ui.filter_to_update_summary_transactions') }}</small>
                            </div>
                            <div class="text-end">
                                <span class="badge bg-light text-dark filter-badge">
                                    {{ __('ui.account') }}: {{ $account->code }}
                                </span>
                            </div>
                        </div>
                    </div>

                    <div class="card-body pt-2">
                        {{-- Filters row --}}
                        <div class="row g-2 align-items-end mb-3">
                            <div class="col-sm-4">
                                <label class="form-label mb-1">{{ __('ui.currency') }}</label>
                                <select id="filter-currency" class="form-select form-select-sm">
                                    <option value="">{{ __('ui.all_currencies') }}</option>
                                    @foreach($currencies as $currency)
                                        <option value="{{ $currency->id }}">{{ $currency->code }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-sm-3">
                                <label class="form-label mb-1">{{ __('ui.type') }}</label>
                                <select id="filter-type" class="form-select form-select-sm">
                                    <option value="">{{ __('ui.all') }}</option>
                                    <option value="credit">{{ __('ui.credit') }}</option>
                                    <option value="debit">{{ __('ui.debit') }}</option>
                                </select>
                            </div>
                            <div class="col-sm-4">
                                <label class="form-label mb-1">{{ __('ui.date_range') }}</label>
                                <div class="input-group input-group-sm">
                                    <span class="input-group-text">
                                        <i class="bi bi-calendar"></i>
                                    </span>
                                    <input type="text" id="filter-date-range" class="form-control" autocomplete="off"
                                           placeholder="{{ __('ui.select_range') }}">
                                </div>
                            </div>
                            <div class="col-sm-1 d-grid">
                                <button type="button" id="filter-reset" class="btn btn-sm btn-outline-secondary">
                                    <i class="bi bi-arrow-counterclockwise"></i>
                                </button>
                            </div>
                        </div>

                        {{-- Total summary (overall) --}}
                        <div class="row g-2 mb-2" id="summary-total">
                            @php
                                $totalCredit = 0;
                                $totalDebit  = 0;
                                foreach ($summariesByCurrency as $s) {
                                    $totalCredit += $s['credit'];
                                    $totalDebit  += $s['debit'];
                                }
                                $totalBalance = $totalCredit - $totalDebit;
                            @endphp
                            <div class="col-12">
                                <div class="d-flex flex-wrap gap-2 align-items-center">
                                    <span class="summary-label me-1">{{ __('ui.totals_all_currencies') }}</span>
                                    <span class="badge bg-light text-dark px-3 py-2">
                                        <span class="text-muted">{{ __('ui.credit') }}:</span>
                                        <span class="summary-value ms-1">{{ number_format($totalCredit, 2) }}</span>
                                    </span>
                                    <span class="badge bg-light text-dark px-3 py-2">
                                        <span class="text-muted">{{ __('ui.debit') }}:</span>
                                        <span class="summary-value ms-1">{{ number_format($totalDebit, 2) }}</span>
                                    </span>
                                    <span class="badge {{ $totalBalance < 0 ? 'bg-danger' : 'bg-primary' }} px-3 py-2">
                                        <span class="text-white-50">{{ __('ui.balance') }}:</span>
                                        <span class="summary-value ms-1 text-white">{{ number_format($totalBalance, 2) }}</span>
                                    </span>
                                </div>
                            </div>
                        </div>

                        {{-- Per-currency cards --}}
                        <div class="row" id="summary-cards">
                            @foreach ($summariesByCurrency as $currency => $summary)
                                @php
                                    $credit  = $summary['credit'];
                                    $debit   = $summary['debit'];
                                    $balance = $credit - $debit;
                                    $currencyFlag = strtolower(substr($currency, 0, 2));
                                @endphp
                                <div class="col-6 col-md-4 col-lg-3 mb-2">
                                    <div class="card border-0 shadow-sm"
                                         style="background: linear-gradient(135deg, #187ad6, #0f58e1);">
                                        <div class="card-body p-2">
                                            <div class="d-flex align-items-center mb-1 gap-2">
                                                <img src="/assets/flags/{{ $currencyFlag }}.svg"
                                                     width="30" height="20" class="border"
                                                     style="object-fit: cover;"
                                                     onerror="this.src='/assets/flags/default.svg'">
                                                <div class="fw-semibold text-uppercase text-white" style="font-size: 0.85rem;">
                                                    {{ $currency }}
                                                </div>
                                            </div>
                                            <div class="d-flex align-items-center gap-2">
                                                <div class="fw-semibold text-white" style="font-size: 0.8rem;">{{ __('ui.cr') }}</div>
                                                <div class="fw-bold ms-auto text-white">
                                                    {{ number_format($credit, 2) }}
                                                </div>
                                            </div>
                                            <div class="d-flex align-items-center gap-2">
                                                <div class="fw-semibold text-white" style="font-size: 0.8rem;">{{ __('ui.dr') }}</div>
                                                <div class="fw-bold ms-auto text-warning">
                                                    {{ number_format($debit, 2) }}
                                                </div>
                                            </div>
                                            <div class="d-flex align-items-center gap-2">
                                                <div class="fw-semibold text-white" style="font-size: 0.8rem;">{{ __('ui.bal') }}</div>
                                                <div class="fw-bold ms-auto {{ $balance < 0 ? 'text-warning' : 'text-white' }}">
                                                    {{ number_format($balance, 2) }}
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>

                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- BOTTOM: Full-width table --}}
    <div class="col-12">
        <div class="card h-100 border-0 shadow-sm">
            <div class="card-header table-card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
                <div>
                    <h5 class="card-title mb-0">📊 {{ __('ui.account_statement') }}</h5>
                    <small class="text-muted">{{ __('ui.all_transactions_for') }} {{ $account->code }}</small>
                </div>
                <div class="text-end">
                    <a href="{{ route('admin.accounts.exportPdf', $account->id) }}" class="btn btn-sm btn-outline-primary">
                        <i class="bx bx-download me-1"></i> {{ __('ui.download_pdf_report') }}
                    </a>
                </div>
            </div>
            <div class="card-body pt-2">
                <div class="table-responsive">
                    <table class="table table-hover table-sm align-middle" id="current-table" style="width: 100%;">
                        <thead class="table-light">
                            <tr>
                                <th style="width: 50px;">#</th>
                                <th>{{ __('ui.amount') }}</th>
                                <th>{{ __('ui.currency') }}</th>
                                <th>{{ __('ui.type') }}</th>
                                <th>{{ __('ui.note') }}</th>
                                <th>{{ __('ui.date') }}</th>
                            </tr>
                        </thead>
                        <tbody></tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    {{-- Danger Zone --}}
    @if (auth()->user()->can('delete customers') && $account->account_sub_category_id != 4)
        <div class="col-12">
            <div class="card mt-2 border-danger shadow-sm">
                <div class="card-header bg-danger text-white">
                    <i class="bi bi-exclamation-triangle-fill me-1"></i>
                    {{ __('ui.danger_zone') }}
                </div>
                <div class="card-body">
                    <p class="text-danger fw-semibold mb-2 py-2" style="font-size: 1rem;">
                        {{ __('ui.delete_account_warning') }}
                        <strong>{{ __('ui.action_cannot_be_undone') }}</strong>
                    </p>
                    <button type="button" class="btn btn-danger w-20"
                            onclick="deleteAccountPermanently({{ $account->id }})">
                        <i class="bi bi-trash-fill me-1"></i> {{ __('ui.delete_account_permanently') }}
                    </button>
                </div>
            </div>
        </div>
    @endif

</div>
@endsection


@section('js')
    <script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>
    <script src="https://cdn.datatables.net/buttons/2.4.1/js/dataTables.buttons.min.js"></script>
    <script src="https://cdn.datatables.net/buttons/2.4.1/js/buttons.bootstrap5.min.js"></script>
    <script src="https://cdn.datatables.net/buttons/2.4.1/js/buttons.html5.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/moment@2.29.4/moment.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/daterangepicker/daterangepicker.min.js"></script>

    <script>
        function deleteAccountPermanently(id) {
            Swal.fire({
                title: 'Are you sure?',
                text: "Deleting this account will permanently remove all its transactions, history, and associated data. This action cannot be undone.",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#dc3545',
                cancelButtonColor: '#6c757d',
                confirmButtonText: 'Yes, delete it!'
            }).then((result) => {
                if (result.isConfirmed) {
                    $.ajax({
                        url: `/admin/accounts/${id}`,
                        type: 'POST',
                        data: {
                            _method: 'DELETE',
                            _token: '{{ csrf_token() }}'
                        },
                        success: function() {
                            Swal.fire({
                                icon: 'success',
                                title: 'Deleted!',
                                text: 'Account deleted successfully.',
                                timer: 3000,
                                showConfirmButton: false
                            }).then(() => {
                                location.replace("{{ route('admin.accounts.index') }}");
                            });
                        },
                        error: function(xhr) {
                            Swal.fire({
                                icon: 'error',
                                title: 'Oops...',
                                text: 'Something went wrong!',
                                timer: 3000,
                                showConfirmButton: false
                            });
                        }
                    });
                }
            });
        }

        $(document).ready(function() {

            // Date range picker
            $('#filter-date-range').daterangepicker({
                autoUpdateInput: false,
                locale: {
                    cancelLabel: 'Clear'
                }
            });

            $('#filter-date-range').on('apply.daterangepicker', function(ev, picker) {
                $(this).val(
                    picker.startDate.format('YYYY-MM-DD') + ' - ' + picker.endDate.format('YYYY-MM-DD')
                );
                reloadAll();
            });

            $('#filter-date-range').on('cancel.daterangepicker', function(ev, picker) {
                $(this).val('');
                picker.setStartDate(moment().startOf('day'));
                picker.setEndDate(moment().endOf('day'));
                reloadAll();
            });

            $('#filter-currency, #filter-type').on('change', function() {
                reloadAll();
            });

            $('#filter-reset').on('click', function() {
                $('#filter-currency').val('');
                $('#filter-type').val('');
                $('#filter-date-range').val('');
                reloadAll();
            });

            function getFilterParams() {
                const params = {};

                const currencyId = $('#filter-currency').val();
                const type       = $('#filter-type').val();
                const drp        = $('#filter-date-range').data('daterangepicker');

                if (currencyId) {
                    params.currency_id = currencyId;
                }
                if (type) {
                    params.transaction_type = type;
                }
                if ($('#filter-date-range').val() && drp) {
                    params.date_from = drp.startDate.format('YYYY-MM-DD');
                    params.date_to   = drp.endDate.format('YYYY-MM-DD');
                }

                return params;
            }

            function renderSummaryCards(perCurrency) {
                const container = $('#summary-cards');
                container.empty();

                const entries = Object.entries(perCurrency || {});

                if (!entries.length) {
                    container.html(
                        '<div class="col-12"><div class="alert alert-light border text-muted py-2 mb-0">No data for selected filters.</div></div>'
                    );
                    return;
                }

                entries.forEach(([currency, data]) => {
                    const credit  = Number(data.credit || 0);
                    const debit   = Number(data.debit || 0);
                    const balance = Number(data.balance !== undefined ? data.balance : (credit - debit));
                    const flag    = currency.substring(0, 2).toLowerCase();
                    const negative = balance < 0;

                    const cardHtml = `
                        <div class="col-6 col-md-4 col-lg-3 mb-2">
                            <div class="card border-0 shadow-sm"
                                 style="background: linear-gradient(135deg, #187ad6, #0f58e1);">
                                <div class="card-body p-2">
                                    <div class="d-flex align-items-center mb-1 gap-2">
                                        <img src="/assets/flags/${flag}.svg"
                                             width="30" height="20" class="border"
                                             style="object-fit: cover;"
                                             onerror="this.src='/assets/flags/default.svg'">
                                        <div class="fw-semibold text-uppercase text-white" style="font-size: 0.85rem;">
                                            ${currency}
                                        </div>
                                    </div>
                                    <div class="d-flex align-items-center gap-2">
                                        <div class="fw-semibold text-white" style="font-size: 0.8rem;">CR:</div>
                                        <div class="fw-bold ms-auto text-white">
                                            ${credit.toLocaleString(undefined, {minimumFractionDigits:2, maximumFractionDigits:2})}
                                        </div>
                                    </div>
                                    <div class="d-flex align-items-center gap-2">
                                        <div class="fw-semibold text-white" style="font-size: 0.8rem;">DR:</div>
                                        <div class="fw-bold ms-auto text-warning">
                                            ${debit.toLocaleString(undefined, {minimumFractionDigits:2, maximumFractionDigits:2})}
                                        </div>
                                    </div>
                                    <div class="d-flex align-items-center gap-2">
                                        <div class="fw-semibold text-white" style="font-size: 0.8rem;">BAL:</div>
                                        <div class="fw-bold ms-auto ${negative ? 'text-warning' : 'text-white'}">
                                            ${balance.toLocaleString(undefined, {minimumFractionDigits:2, maximumFractionDigits:2})}
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    `;
                    container.append(cardHtml);
                });
            }

            function renderTotalSummary(total) {
                const container = $('#summary-total');
                if (!total) {
                    container.empty();
                    return;
                }

                const credit  = Number(total.credit || 0);
                const debit   = Number(total.debit || 0);
                const balance = Number(total.balance !== undefined ? total.balance : (credit - debit));
                const balanceClass = balance < 0 ? 'bg-danger' : 'bg-primary';

                const html = `
                    <div class="col-12">
                        <div class="d-flex flex-wrap gap-2 align-items-center">
                            <span class="summary-label me-1">Totals (filtered):</span>
                            <span class="badge bg-light text-dark px-3 py-2">
                                <span class="text-muted">Credit:</span>
                                <span class="summary-value ms-1">
                                    ${credit.toLocaleString(undefined, {minimumFractionDigits:2, maximumFractionDigits:2})}
                                </span>
                            </span>
                            <span class="badge bg-light text-dark px-3 py-2">
                                <span class="text-muted">Debit:</span>
                                <span class="summary-value ms-1">
                                    ${debit.toLocaleString(undefined, {minimumFractionDigits:2, maximumFractionDigits:2})}
                                </span>
                            </span>
                            <span class="badge ${balanceClass} px-3 py-2">
                                <span class="text-white-50">Balance:</span>
                                <span class="summary-value ms-1 text-white">
                                    ${balance.toLocaleString(undefined, {minimumFractionDigits:2, maximumFractionDigits:2})}
                                </span>
                            </span>
                        </div>
                    </div>
                `;
                container.html(html);
            }

            function reloadSummary() {
                const params = getFilterParams();

                $.ajax({
                    url: "{{ route('admin.accounts.summary.filter', $account->id) }}",
                    type: 'GET',
                    data: params,
                    success: function (res) {
                        renderSummaryCards(res.per_currency || {});
                        renderTotalSummary(res.total || null);
                    },
                    error: function () {
                        // Optional: Toast error
                    }
                });
            }

            // DataTable
            const currentTable = $('#current-table').DataTable({
                processing: true,
                serverSide: true,
                ordering: false,
                ajax: {
                    url: '{{ route('admin.accounts.transactionData', [$account->id, 'current']) }}',
                    data: function(d) {
                        const params = getFilterParams();
                        Object.assign(d, params);
                    }
                },
                columns: [
                    {
                        data: 'DT_RowIndex',
                        name: 'DT_RowIndex',
                        orderable: false,
                        searchable: false
                    },
                    {
                        data: 'amount',
                        name: 'amount'
                    },
                    {
                        data: 'currency',
                        name: 'currency'
                    },
                    {
                        data: 'transaction_type',
                        name: 'transaction_type'
                    },
                    {
                        data: 'note',
                        name: 'note'
                    },
                    {
                        data: 'created_at',
                        name: 'created_at'
                    }
                ]
            });

            function reloadAll() {
                currentTable.ajax.reload();
                reloadSummary();
            }

            // Initial load summary with default filters (none)
            reloadSummary();
        });
    </script>
@endsection
