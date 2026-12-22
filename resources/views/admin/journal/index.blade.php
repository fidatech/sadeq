@extends('layouts.admin.base')

@section('title', __('ui.journal'))

@section('css')
    <link rel="stylesheet" href="{{ asset('libs/datatables@1.13.6/dataTables.bootstrap5.min.css') }}">
    <link rel="stylesheet" href="{{ asset('libs/datatables-buttons@2.4.1/buttons.bootstrap5.min.css') }}">
    <link rel="stylesheet" href="{{ asset('libs/select2@4.1.0-rc.0/select2.min.css') }}">
    <script src="{{ asset('libs/chart.js@4.4.1/chart.umd.js') }}"></script>

    <style>
        .glass-card {
            border-radius: 16px;
            backdrop-filter: blur(8px);
            transition: all 0.3s ease;
            overflow: hidden;
            position: relative;
        }

        .glass-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 12px 24px rgba(0, 0, 0, 0.25);
        }

        .custom-glow-card::before {
            content: "";
            position: absolute;
            top: -40%;
            left: -30%;
            width: 180%;
            height: 180%;
            background: radial-gradient(circle, rgba(255, 255, 255, 0.08) 0%, transparent 70%);
            animation: shineRotate 5s linear infinite;
            z-index: 0;
        }

        .custom-glow-card>.card-body {
            position: relative;
            z-index: 1;
        }

        @keyframes shineRotate {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
    </style>
@endsection


@section('content')

<div class="card border-0 shadow">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h5 class="text-primary mb-0">
            <i class="bi bi-journal-text me-2"></i>{{ __('ui.journal_entries') }}
        </h5>

        <div>
            <button class="btn btn-sm btn-outline-secondary" id="print_btn">
                <i class="bi bi-printer me-1"></i> {{ __('ui.print') }}
            </button>
        </div>
    </div>

    <div class="card-body">

        <div id="currency_nets" class="row row-cols-1 row-cols-md-2 row-cols-lg-3 g-3 mb-3"></div>
        <div id="journal_summary" class="row row-cols-1 row-cols-md-2 row-cols-lg-3 g-3 mb-4"></div>

        <!-- Filters -->
        <div class="row g-3 mb-4">

            <div class="col-md-3">
                <label class="form-label">📅 {{ __('ui.date_range') }}</label>
                <input type="text" id="date_range" class="form-control" data-shamsi-range placeholder="{{ __('ui.select_date_range') }}">
            </div>

            <div class="col-md-3">
                <label class="form-label">👤 {{ __('ui.account') }}</label>
                <select id="account_filter" class="select2 form-select">
                    <option value="">{{ __('ui.all_accounts') }}</option>
                    @foreach ($accounts as $account)
                        <option value="{{ $account->id }}">[{{ $account->code }}] - {{ $account->name }}</option>
                    @endforeach
                </select>
            </div>

            <div class="col-md-3">
                <label class="form-label">💱 {{ __('ui.currency') }}</label>
                <select id="currency_filter" class="select2 form-select">
                    <option value="">{{ __('ui.all_currencies') }}</option>
                    @foreach ($currencies as $currency)
                        <option value="{{ $currency->id }}">{{ $currency->code }}</option>
                    @endforeach
                </select>
            </div>

            <div class="col-md-3">
                <label class="form-label">📌 {{ __('ui.type') }}</label>
                <select id="type_filter" class="form-select">
                    <option value="">{{ __('ui.all') }}</option>
                    <option value="credit">{{ __('ui.credit') }}</option>
                    <option value="debit">{{ __('ui.debit') }}</option>
                </select>
            </div>

        </div>

        <div class="table-responsive">
            <table class="table-hover table-bordered table text-nowrap align-middle" id="journal-table">
                <thead class="table-light">
                    <tr>
                        <th>#</th>
                        <th>{{ __('ui.date') }}</th>
                        <th>{{ __('ui.account') }}</th>
                        <th>{{ __('ui.note') }}</th>
                        <th>{{ __('ui.type') }}</th>
                        <th>{{ __('ui.operation') }}</th>
                        <th>{{ __('ui.amount') }}</th>
                        <th class="text-center">{{ __('ui.actions') }}</th>
                    </tr>
                </thead>
            </table>
        </div>

    </div>
</div>

@endsection

@section('js')
    <script src="{{ asset('libs/select2@4.1.0-rc.0/select2.min.js') }}"></script>
    <script src="{{ asset('libs/datatables@1.13.6/jquery.dataTables.min.js') }}"></script>
    <script src="{{ asset('libs/datatables@1.13.6/dataTables.bootstrap5.min.js') }}"></script>
    <script src="{{ asset('libs/datatables-buttons@2.4.1/dataTables.buttons.min.js') }}"></script>
    <script src="{{ asset('libs/datatables-buttons@2.4.1/buttons.bootstrap5.min.js') }}"></script>
    <script src="{{ asset('libs/datatables-buttons@2.4.1/buttons.html5.min.js') }}"></script>
    <script src="{{ asset('libs/moment@2.29.4/moment.min.js') }}"></script>

    <script>
        $(function() {
            $('.select2').select2({
                width: '100%'
            });

            // Shamsi range picker (fida/js/shamsi.js): the value stays "yyyy-mm-dd - yyyy-mm-dd"
            $('#date_range').on('change', function() {
                table.draw();
                loadSummary();
            });

            const table = $('#journal-table').DataTable({
                processing: true,
                serverSide: true,
                pageLength: 10,
                order: [
                    [1, 'desc']
                ],
                ajax: {
                    url: '{{ route('admin.journal.data') }}',
                    data: function(d) {
                        d.date_range = $('#date_range').val();
                        d.account_id = $('#account_filter').val();
                        d.currency_id = $('#currency_filter').val();
                        d.transaction_type = $('#type_filter').val();
                    }
                },
                columns: [{
                        data: 'DT_RowIndex',
                        name: 'DT_RowIndex',
                        orderable: false,
                        searchable: false
                    },
                    {
                        data: 'created_at',
                        name: 'created_at',
                        // Shamsi date from the server, and the time
                        render: function(data, type, row) {
                            return `
                                <span dir="ltr">${data}</span>
                                <br>
                                <span class="badge rounded-pill bg-light text-dark" dir="ltr">${row.created_time || ''}</span>
                            `;
                        }
                    },
                    {
                        data: 'account_code',
                        name: 'account.code',
                        orderable: false,
                        // one line per entry: the party, and the safe the money went through
                        render: (code, type, row) =>
                            `<span class="fw-bold text-primary">[${code}] ${$('<i>').text(row.account_name).html()}</span>` +
                            (row.cash_account ? `<br><small class="text-muted"><i class="bi bi-safe2 me-1"></i>${$('<i>').text(row.cash_account).html()}</small>` : '')
                    },
                    {
                        data: 'note',
                        name: 'note'
                    },
                    {
                        data: 'transaction_type',
                        name: 'transaction_type',
                        render: function(data) {
                            const classList = data === 'credit' ? 'badge rounded-pill bg-success' : 'badge rounded-pill bg-danger';
                            const text = data === 'credit' ? @json(__('ui.credit')) : @json(__('ui.debit'));
                            return `<span class="${classList}">${text}</span>`;
                        }
                    },
                    {
                        data: 'type',
                        name: 'type',
                        render: function(data, type, row) {
                            const classList = data === 'journal' ? 'badge rounded-pill bg-primary' : 'badge rounded-pill bg-secondary';
                            return `<span class="${classList}">${$('<i>').text(row.type_label || data).html()}</span>`;
                        }
                    },
                    {
                        data: 'amount',
                        name: 'amount',
                        render: (data, type, row) => `<strong>${parseFloat(data).toLocaleString()} ${row.currency_symbol}</strong>`
                    },
                    {
                        data: 'id',
                        name: 'id',
                        orderable: false,
                        searchable: false,
                        className: 'text-center',
                        render: function(id, type, row) {
                            const whatsappText = encodeURIComponent(
                                `Transaction: ${row.transaction_type}\nAccount: ${row.account_name}\nAmount: ${row.amount} ${row.currency_code}\nDate: ${row.created_at}`
                            );
                            const whatsappLink = `https://wa.me/?text=${whatsappText}`;

                            return `
                                <div class="btn-group btn-group-sm gap-2" role="group">
                                    @can('delete journal')
                                        <button class="btn btn-outline-danger rounded-pill btn-sm btn-delete" data-id="${id}" data-manual="${row.manual ? 1 : 0}" title="{{ __('ui.delete') }}"><i class="bi bi-trash"></i></button>
                                    @endcan
                                    @can('send-whatsapp journal')
                                    <a href="${whatsappLink}" target="_blank" class="btn btn-outline-success rounded-pill btn-sm" title="Send on WhatsApp"><i class="bi bi-whatsapp"></i></a>
                                    @endcan
                                </div>
                            `;
                        }
                    }
                ]
            });

            $('#account_filter, #currency_filter, #type_filter').on('change', function() {
                table.draw();
                loadSummary();
            });

            $('#print_btn').on('click', function() {
                const params = new URLSearchParams({
                    date_range: $('#date_range').val(),
                    account_id: $('#account_filter').val(),
                    currency_id: $('#currency_filter').val(),
                    transaction_type: $('#type_filter').val()
                });

                const url = `{{ route('admin.journal.export') }}?${params.toString()}`;

                if (this.id === 'print_btn') {
                    const win = window.open(url, '_blank');
                    win.onload = () => win.print();
                }
            });



            // Updated Journal Summary JS with:
            // 1. Yesterday = all balance before range
            // 2. Today = yesterday balance + current range net
            // 3. Summary chart and currency total display

            window.journalLoadSummary = () => loadSummary();
            function loadSummary() {
                $('#currency_nets').html('<div class="text-muted">Loading summary...</div>');

                $.get('{{ route('admin.journal.summary') }}', {
                    account_id: $('#account_filter').val(),
                    currency_id: $('#currency_filter').val(),
                    date_range: $('#date_range').val(),
                }, function(res) {
                    renderSummaryCards(res.summary || {});
                });


            }

            function normalizeZero(value) {
                return Math.abs(value) < 0.000001 ? 0 : value;
            }

            function renderSummaryCards(summary) {
                const container = document.getElementById('currency_nets');
                container.innerHTML = '';

                const gradients = [
                    'linear-gradient(135deg, #4300c8, #000c0c)',
                    'linear-gradient(135deg, #c86e00, #b0026a)'
                ];

                let colorIndex = 0;

                Object.entries(summary).forEach(([currency, data]) => {
                    const credit = parseFloat(data.credit ?? 0);
                    const debit = parseFloat(data.debit ?? 0);
                    const balance = parseFloat(data.balance ?? 0);
                    const symbol = data.symbol ?? ''; // Ensure symbol is passed in the summary data
                    const flag = `/assets/flags/${currency.substring(0, 2).toLowerCase()}.svg`;

                    const balanceIcon = balance > 0 ? '📈' : balance < 0 ? '📉' : '⚖️';
                    const cardColor = gradients[colorIndex % gradients.length];
                    colorIndex++;

                    container.innerHTML += `
                        <div class="col pt-3">
                            <div class="card glass-card border-0 shadow-lg custom-glow-card" style="background: ${cardColor}; color: white;">
                                <div class="card-body p-4">
                                    <div class="d-flex align-items-center mb-4">
                                        <img src="${flag}" alt="${currency}" width="36" height="26" class="me-3 rounded border border-white shadow-sm">
                                        <h5 class="mb-0 fw-bold text-white text-uppercase fs-5">${currency}</h5>
                                    </div>

                                    <div class="d-flex justify-content-between align-items-center fs-6 mb-3">
                                        <span class="fw-semibold text-white">💰 {{ __('ui.total_credit') }}</span>
                                        <span class="fw-bold fs-5">${symbol} ${Math.round(credit).toLocaleString()}</span>
                                    </div>

                                    <div class="d-flex justify-content-between align-items-center fs-6 mb-3">
                                        <span class="fw-semibold text-white">📤 {{ __('ui.total_debit') }}</span>
                                        <span class="fw-bold fs-5">${symbol} ${Math.round(debit).toLocaleString()}</span>
                                    </div>

                                    <div class="d-flex justify-content-between align-items-center fs-6">
                                        <span class="fw-semibold text-white">${balanceIcon} {{ __('ui.balance') }}</span>
                                        <span class="fw-bold fs-5">${symbol} ${Math.round(balance).toLocaleString()}</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    `;
                });
            }

            function cleanNumber(value) {
                return (value === 0 ? 0 : value).toLocaleString();
            }

            $(document).on('change', 'input[name="time_filter"]', function() {
                loadSummary(true);
            });

            $(document).ready(function() {
                loadSummary(true);
            });

            // Optional: Add toggle functionality
            $(document).on('click', '#toggleBalances', function() {
                $('.glass-card .card-body > canvas').closest('.card-body').toggleClass('d-none');
                $(this).text(function(i, text) {
                    return text === 'Hide Balances' ? 'Show Balances' : 'Hide Balances';
                });
            });

        });


        // deleting an entry deletes all of it: both sides, and the payment/expense/purchase it came from
        $(document).on('click', '.btn-delete', function() {
            const id = $(this).data('id');
            const manual = $(this).data('manual') == 1;
            Swal.fire({
                title: @json(__('ui.are_you_sure')),
                text: manual ? @json(__('ui.journal_delete_manual')) : @json(__('ui.journal_delete_linked')),
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#dc3545',
                confirmButtonText: @json(__('ui.delete')),
                cancelButtonText: @json(__('ui.cancel')),
            }).then((result) => {
                if (!result.isConfirmed) return;
                $.ajax({
                    url: `{{ url('admin/journal') }}/${id}`,
                    method: 'POST',
                    data: { _token: '{{ csrf_token() }}', _method: 'DELETE' },
                }).done((res) => {
                    Swal.fire({ icon: 'success', title: @json(__('ui.deleted')), text: res.message, timer: 1600, showConfirmButton: false });
                    $('#journal-table').DataTable().ajax.reload(null, false);
                    if (window.journalLoadSummary) window.journalLoadSummary();
                }).fail((xhr) => Swal.fire({ icon: 'error', title: @json(__('ui.error')), text: xhr.responseJSON?.message || @json(__('ui.something_went_wrong')) }));
            });
        });
    </script>

@endsection
