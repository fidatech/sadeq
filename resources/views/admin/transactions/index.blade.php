@extends('layouts.admin.base')

@section('title', 'Transactions')

@section('css')
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/buttons/2.4.1/css/buttons.bootstrap5.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/daterangepicker/daterangepicker.css" />

    <style>
        /* Make border visible */
        #cardBody {
            border-width: 2px !important;
        }

        /* FORCE colors regardless of theme / Bootstrap overrides */
        #cardBody.card-credit {
            border-color: var(--bs-primary) !important;
        }

        #cardBody.card-debit {
            border-color: var(--bs-danger) !important;
        }

        #cardBody.card-warning-state {
            border-color: var(--bs-warning) !important;
        }
    </style>
@endsection

@section('content')
    <div class="row g-4">

        <div class="col-lg-4">
            <div class="card border-1 shadow" id="cardBody">
                <div class="card-header d-flex justify-content-between align-items-center bg-white">
                    <h5 class="text-primary mb-0">💰 {{ __('ui.add_edit_transaction') }}</h5>
                </div>

                <div class="card-body">

                    <form id="transactionForm">
                        @csrf
                        <input type="hidden" name="transaction_id" id="transaction_id">

                        <!-- ACCOUNT -->
                        <div class="mb-3">
                            <label class="form-label fw-semibold">{{ __('ui.account') }}</label>
                            <select name="account_id" id="account_id" class="select2 form-select" required>
                                <option value="">{{ __('ui.select_account') }}</option>
                                @foreach ($accounts as $acc)
                                    <option value="{{ $acc->id }}">[{{ $acc->code ?? '---' }}] - {{ $acc->name }}</option>
                                @endforeach
                            </select>
                            <div id="account-balance-summary" class="mt-3"></div>
                        </div>

                        <!-- CURRENCY -->
                        <div class="mb-3">
                            <label class="form-label fw-semibold">{{ __('ui.currency') }}</label>
                            <select name="currency_id" class="select2 form-select" required>
                                <option value="">{{ __('ui.select_currency') }}</option>
                                @foreach ($currencies as $currency)
                                    <option value="{{ $currency->id }}">{{ $currency->code }}</option>
                                @endforeach
                            </select>
                        </div>

                        <!-- TYPE -->
                        <div class="mb-3">
                            <label class="form-label fw-semibold" id="transactionType">{{ __('ui.transaction_type') }}</label>
                            <select name="transaction_type" id="transaction_type" class="form-select" required>
                                <option value="">{{ __('ui.select_transaction_type') }}</option>
                                <option value="credit">{{ __('ui.credit') }}</option>
                                <option value="debit">{{ __('ui.debit') }}</option>
                            </select>
                        </div>

                        <!-- AMOUNT -->
                        <div class="mb-3">
                            <label class="form-label fw-semibold">{{ __('ui.amount') }}</label>
                            <input type="number" name="amount" class="form-control" step="0.01" required>
                        </div>

                        <!-- NOTE -->
                        <div class="mb-3">
                            <label class="form-label fw-semibold">{{ __('ui.note') }}</label>
                            <textarea name="note" class="form-control" rows="4" placeholder="{{ __('ui.optional') }}"></textarea>
                        </div>

                        <button class="btn btn-primary w-100 save-btn">
                            <i class="bi bi-save me-1"></i> {{ __('ui.save') }}
                        </button>
                    </form>

                </div>
            </div>
        </div>

        <!-- ========================================================= -->
        <!-- RIGHT SIDE TABLE + FILTERS + SUMMARY                      -->
        <!-- ========================================================= -->
        <div class="col-lg-8">

            <div class="card border-0 shadow">

                <div class="card-header d-flex justify-content-between align-items-center bg-white p-3 px-4">
                    <h5 class="text-secondary mb-0">
                        <i class="ri-file-list-3-line text-primary me-2"></i>
                        {{ __('ui.todays_transactions') }} ({{ date('Y-m-d') }})
                    </h5>
                </div>

                <div class="card-body">

                    <!-- SUMMARY -->
                    <div id="currency_summary" class="d-flex mb-4 flex-wrap gap-3 pt-4"></div>

                    <!-- TABLE -->
                    <div class="table-responsive">
                        <table class="table-hover table-bordered table align-middle" id="transactions-table">
                            <thead class="table-light">
                                <tr>
                                    <th>#</th>
                                    <th>{{ __('ui.date') }}</th>
                                    <th>{{ __('ui.account') }}</th>
                                    <th>{{ __('ui.note') }}</th>
                                    <th>{{ __('ui.type') }}</th>
                                    <th>{{ __('ui.amount') }}</th>
                                    <th class="text-center">{{ __('ui.action') }}</th>
                                </tr>
                            </thead>
                        </table>
                    </div>

                </div>

            </div>

        </div>

    </div>
@endsection

@section('js')
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <script>
        $(document).ready(function() {

            $('.select2').select2({
                width: '100%'
            });

            $('#transaction_type').on('change', function() {
                const val = $(this).val();
                const $card = $('#cardBody');

                // Remove all previous state classes
                $card.removeClass('card-credit card-debit card-warning-state');

                if (val === 'credit') {
                    $card.addClass('card-credit');
                } else if (val === 'debit') {
                    $card.addClass('card-debit');
                } else if (val) {
                    // anything else (if you ever add more types later) → warning
                    $card.addClass('card-warning-state');
                }
            }).trigger('change');


            /* ------------------------------------------------------------ */
            /* ACCOUNT BALANCE BOX                                          */
            /* ------------------------------------------------------------ */
            $('#account_id').on('change', function() {
                let id = $(this).val();
                if (!id) return $('#account-balance-summary').html("");

                $('#account-balance-summary').html("<small>Loading...</small>");

                $.get('{{ route('admin.transactions.account-balances') }}', {
                    account_id: id
                }, function(res) {

                    if (!res.balances || Object.keys(res.balances).length === 0) {
                        return $('#account-balance-summary').html(`
                    <div class="alert alert-warning p-2 text-center">No balance found.</div>
                `);
                    }

                    let rows = '';
                    let hasNonZero = false;

                    Object.entries(res.balances).forEach(([currency, bal]) => {
                        if (bal.balance !== 0) hasNonZero = true;
                        const col = bal.balance < 0 ? 'text-danger' : 'text-success';

                        rows += `<tr>
                    <td><strong>${currency}</strong></td>
                    <td class="text-end fw-bold ${col}">${bal.balance.toLocaleString()}</td>
                </tr>`;
                    });

                    if (!hasNonZero) {
                        return $('#account-balance-summary').html(`
                    <div class="alert alert-info p-2 text-center">This account has zero balance.</div>
                `);
                    }

                    $('#account-balance-summary').html(`
                <div class="card border border-primary shadow-sm">
                    <div class="card-header bg-primary text-white">Balance</div>
                    <table class="table table-borderless mb-0"><tbody>${rows}</tbody></table>
                </div>
            `);
                });
            });


            /* ------------------------------------------------------------ */
            /* DATATABLE                                                     */
            /* ------------------------------------------------------------ */
            let table = $('#transactions-table').DataTable({
                processing: true,
                serverSide: true,
                ajax: "{{ route('admin.transactions.data') }}",
                columns: [{
                        data: 'DT_RowIndex',
                        orderable: false
                    },
                    {
                        data: 'created_at'
                    },
                    {
                        data: 'account_name'
                    },
                    {
                        data: 'note'
                    },
                    {
                        data: 'transaction_type',
                        render: t => `<span class="badge ${t === 'credit' ? 'bg-success' : 'bg-danger'}">${t}</span>`
                    },
                    {
                        data: 'amount',
                        render: (v, t, r) =>
                            `<strong class="${r.transaction_type === 'credit' ? 'text-primary' : 'text-danger'}">
                        ${parseFloat(v).toLocaleString()} ${r.currency_code}
                    </strong>`
                    },
                    {
                        data: 'actions',
                        orderable: false
                    }
                ],
                drawCallback: function() {
                    loadSummary();
                }
            });


            /* ------------------------------------------------------------ */
            /* AJAX ADD + UPDATE                                             */
            /* ------------------------------------------------------------ */
            $('#transactionForm').submit(function(e) {
                e.preventDefault();

                let formData = new FormData(this);

                $.ajax({
                    url: "{{ route('admin.transactions.store') }}",
                    method: "POST",
                    data: formData,
                    processData: false,
                    contentType: false,

                    success: function(res) {
                        Swal.fire({
                            icon: 'success',
                            title: res.message,
                            timer: 1000,
                            showConfirmButton: false
                        });

                        $('#transactionForm')[0].reset();
                        $('#transaction_id').val("");
                        $('.select2').val("").trigger('change');
                        $('#account-balance-summary').html("");

                        table.ajax.reload();
                        loadSummary();
                    },

                    error: function(xhr) {
                        Swal.fire({
                            icon: 'error',
                            title: 'Error',
                            html: Object.values(xhr.responseJSON.errors).join("<br>")
                        });
                    }
                });
            });


            /* ------------------------------------------------------------ */
            /* EDIT BUTTON → LOAD INTO FORM                                 */
            /* ------------------------------------------------------------ */
            $(document).on('click', '.btn-edit', function() {
                let id = $(this).data('id');

                $.get("{{ url('admin/transactions/fetch') }}/" + id, function(res) {

                    let t = res.transaction;

                    $('#transaction_id').val(t.id);
                    $('#account_id').val(t.account_id).trigger('change');
                    $('select[name="currency_id"]').val(t.currency_id).trigger('change');
                    $('#transaction_type').val(t.transaction_type).trigger('change');
                    $('input[name="amount"]').val(t.amount);
                    $('textarea[name="note"]').val(t.note);

                    $('html, body').animate({
                        scrollTop: $('#cardBody').offset().top - 20
                    }, 300);
                });
            });


            /* ------------------------------------------------------------ */
            /* DELETE WITH SWEETALERT                                        */
            /* ------------------------------------------------------------ */
            $(document).on('click', '.btn-delete', function() {
                let id = $(this).data('id');

                Swal.fire({
                    title: "Are you sure?",
                    text: "This action cannot be undone",
                    icon: "warning",
                    showCancelButton: true,
                    confirmButtonColor: "#d33",
                    cancelButtonColor: "#6c757d",
                    confirmButtonText: "Yes, delete"
                }).then((result) => {

                    if (result.isConfirmed) {

                        $.ajax({
                            url: "{{ route('admin.transactions.index') }}/" + id,
                            type: "DELETE",
                            data: {
                                _token: "{{ csrf_token() }}"
                            },

                            success: function(res) {
                                Swal.fire({
                                    icon: 'success',
                                    title: res.message,
                                    timer: 1200,
                                    showConfirmButton: false
                                });

                                $('#transactions-table').DataTable().ajax.reload();
                                loadSummary();
                            }
                        });

                    }
                });
            });

            /* ------------------------------------------------------------ */
            /* LOAD SUMMARY                                                   */
            /* ------------------------------------------------------------ */
            function loadSummary() {
                $.get('{{ route('admin.transactions.summary') }}', {}, function(res) {

                    let html = '';

                    Object.entries(res.summary).forEach(([currency, d]) => {

                        const balClass = d.balance < 0 ? 'text-danger' : 'text-primary';
                        const borderClass = d.balance < 0 ? 'border-danger' : 'border-success';

                        html += `
                <div class="card border-2 ${borderClass} shadow-sm p-0" style="min-width:260px;">
                    <div class="card-body">
                        <h5 class="fw-bold text-primary">${currency}</h5>

                        <div class="d-flex justify-content-between">
                            <span class="text-success">Credit</span>
                            <span class="fw-bold text-success">${d.credit.toLocaleString()}</span>
                        </div>

                        <div class="d-flex justify-content-between">
                            <span class="text-danger">Debit</span>
                            <span class="fw-bold text-danger">${d.debit.toLocaleString()}</span>
                        </div>

                        <div class="d-flex justify-content-between mt-2">
                            <span class="${balClass} fw-bold">Balance</span>
                            <span class="fw-bold ${balClass}">${d.balance.toLocaleString()}</span>
                        </div>
                    </div>
                </div>
                `;
                    });

                    $('#currency_summary').html(html);
                });
            }

        });
    </script>
@endsection
