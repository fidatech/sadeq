@extends('layouts.admin.base')

@section('title', 'Expenses')

@section('css')
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/buttons/2.4.1/css/buttons.bootstrap5.min.css">

    <link href="https://cdn.jsdelivr.net/npm/@sweetalert2/theme-minimal/minimal.css" rel="stylesheet" />

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" />

    <style>
        .card-soft {
            border-radius: 16px;
            background: #ffffff;
            border: 1px solid rgba(0, 0, 0, 0.06);
            box-shadow: 0 12px 28px rgba(15, 23, 42, 0.08);
        }

        .filter-label {
            font-size: .8rem;
            font-weight: 600;
            color: #555;
        }
    </style>
@endsection

@section('content')
    <div class="row g-4">

        {{-- HEADER --}}
        <div class="col-12 d-flex justify-content-between align-items-center mb-3">
            <h4 class="fw-bold mb-0">{{ __('ui.expenses') }}</h4>

            <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#expenseModal">
                <i class="bi bi-plus-lg me-1"></i> {{ __('ui.add_expense') }}
            </button>
        </div>

        {{-- FILTERS --}}
        <div class="col-12">
            <div class="card card-soft mb-3">
                <div class="card-body">
                    <div class="row g-3 align-items-end">

                        <div class="col-md-2">
                            <label class="filter-label">{{ __('ui.date_from') }}</label>
                            <input type="text" data-shamsi-date inputmode="numeric" autocomplete="off" dir="ltr" placeholder="1405/01/01" id="filter-date-from" class="form-control">
                        </div>

                        <div class="col-md-2">
                            <label class="filter-label">{{ __('ui.date_to') }}</label>
                            <input type="text" data-shamsi-date inputmode="numeric" autocomplete="off" dir="ltr" placeholder="1405/01/01" id="filter-date-to" class="form-control">
                        </div>

                        <div class="col-md-2">
                            <label class="filter-label">{{ __('ui.currency') }}</label>
                            <select id="filter-currency" class="select2 form-select">
                                <option value="">{{ __('ui.all') }}</option>
                                @foreach ($currencies as $c)
                                    <option value="{{ $c->id }}" @selected($c->id == default_currency_id())>{{ $c->code }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-md-2">
                            <label class="filter-label">{{ __('ui.status') }}</label>
                            <select id="filter-status" class="select2 form-select">
                                <option value="">{{ __('ui.all') }}</option>
                                <option value="approved">{{ __('ui.approved') }}</option>
                                <option value="pending">{{ __('ui.pending') }}</option>
                                <option value="paid">{{ __('ui.paid') }}</option>
                                <option value="cancelled">{{ __('ui.cancelled') }}</option>
                            </select>
                        </div>

                        <div class="col-md-2">
                            <label class="filter-label">{{ __('ui.expense_type') }}</label>
                            <select id="filter-expense-type" class="select2 form-select">
                                <option value="">{{ __('ui.all') }}</option>
                                <option value="company">{{ __('ui.company') }}</option>
                                <option value="personal">{{ __('ui.personal') }}</option>
                                <option value="project">{{ __('ui.project') }}</option>
                            </select>
                        </div>

                        <div class="col-md-2">
                            <label class="filter-label">{{ __('ui.expense_category') }}</label>
                            <select id="filter-expense-category" class="select2 form-select">
                                <option value="">{{ __('ui.all') }}</option>
                                @foreach ($expenseCategories as $cat)
                                    <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                                @endforeach
                            </select>
                        </div>

                    </div>
                </div>
            </div>
        </div>

        {{-- TABLE --}}
        <div class="col-12">
            <div class="card card-soft">
                <div class="card-body">
                    <table id="expenses-table" class="table-striped table-hover w-100 table align-middle">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>{{ __('ui.date') }}</th>
                                <th>{{ __('ui.type') }}</th>
                                <th>{{ __('ui.category') }}</th>
                                <th>{{ __('ui.description') }}</th>
                                <th class="text-end">{{ __('ui.amount') }}</th>
                                <th>{{ __('ui.currency') }}</th>
                                <th>{{ __('ui.status') }}</th>
                                <th>{{ __('ui.attachment') }}</th>
                                <th>{{ __('ui.actions') }}</th>
                            </tr>
                        </thead>
                        <tbody></tbody>
                    </table>
                </div>
            </div>
        </div>

    </div>

    {{-- ==========================
        ADD / EDIT EXPENSE MODAL
    =========================== --}}
    <div class="modal fade" id="expenseModal" tabindex="-1">
        <div class="modal-dialog">
            <form id="expense-form" enctype="multipart/form-data">
                @csrf
                <input type="hidden" id="expense-id" name="id">

                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">{{ __('ui.add_expense') }}</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>

                    <div class="modal-body">

                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label">{{ __('ui.expense_date') }}</label>
                                <input type="text" data-shamsi-date inputmode="numeric" autocomplete="off" dir="ltr" placeholder="1405/01/01" id="expense_date" name="expense_date" class="form-control" value="{{ input_date(now()) }}" required>
                            </div>

                            <div class="col-md-6">
                                <label class="form-label">{{ __('ui.expense_type') }}</label>
                                <select name="expense_type" id="expense_type" class="select2 form-select" required>
                                    <option value="company">{{ __('ui.company') }}</option>
                                    <option value="personal">{{ __('ui.personal') }}</option>
                                    <option value="project">{{ __('ui.project') }}</option>
                                </select>
                            </div>

                            <div class="col-12">
                                <label class="form-label">{{ __('ui.expense_category') }}</label>
                                <select name="expense_category_id" id="expense_category_id" class="select2 form-select">
                                    <option value="">{{ __('ui.select_category_optional') }}</option>
                                    @foreach ($expenseCategories as $cat)
                                        <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="col-12">
                                <label class="form-label">{{ __('ui.amount') }}</label>
                                <input type="number" step="any" min="0.01" id="amount" name="amount" class="form-control" required>
                            </div>

                            <div class="col-12">
                                <label class="form-label">{{ __('ui.description') }}</label>
                                <textarea name="description" id="description" class="form-control" rows="2"></textarea>
                            </div>

                            <div class="col-12">
                                <label class="form-label">{{ __('ui.attachment_optional') }}</label>
                                <input type="file" id="attachment" name="attachment" class="form-control" accept=".jpg,.jpeg,.png,.pdf">
                            </div>

                            <div class="col-12" id="existing-attachment" style="display:none;">
                                <label class="form-label">{{ __('ui.current_attachment') }}</label><br>
                                <a href="#" id="existing-attachment-link" target="_blank" class="btn btn-sm btn-outline-secondary">
                                    <i class="bi bi-paperclip"></i> {{ __('ui.view') }}
                                </a>
                            </div>
                        </div>

                    </div>

                    <div class="modal-footer pt-4">
                        <button type="button" class="btn btn-light" data-bs-dismiss="modal">{{ __('ui.close') }}</button>
                        <button type="submit" class="btn btn-primary">
                            <span class="btn-text">{{ __('ui.save') }}</span>
                            <span class="spinner-border spinner-border-sm d-none ms-2"></span>
                        </button>
                    </div>
                </div>

            </form>
        </div>
    </div>
@endsection

@section('js')
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
    {{-- Bootstrap --}}
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>

    {{-- DataTables --}}
    <script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>

    {{-- SweetAlert --}}
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <script>
        $(function() {

            $('.select2').select2({
                width: '100%'
            });
            const todayDefault = "{{ input_date(now()) }}";

            const table = $('#expenses-table').DataTable({
                processing: true,
                serverSide: true,
                ajax: {
                    url: "{{ route('admin.expenses.data') }}",
                    data: function(d) {
                        d.date_from = $('#filter-date-from').val();
                        d.date_to = $('#filter-date-to').val();
                        d.currency_id = $('#filter-currency').val();
                        d.status = $('#filter-status').val();
                        d.expense_type = $('#filter-expense-type').val();
                        d.expense_category_id = $('#filter-expense-category').val();
                    }
                },
                columns: [{
                        data: 'DT_RowIndex',
                        orderable: false,
                        searchable: false
                    },
                    {
                        data: 'expense_date',
                        name: 'expense_date'
                    },
                    {
                        data: 'expense_type_badge',
                        name: 'expense_type',
                        orderable: false,
                        searchable: false
                    },
                    {
                        data: 'expense_category_name',
                        name: 'expenseCategory.name'
                    },
                    {
                        data: 'description',
                        render: d => d ? (d.length > 40 ? d.substring(0, 40) + '…' : d) : '—'
                    },
                    {
                        data: 'amount',
                        name: 'amount',
                        className: 'text-end'
                    },
                    {
                        data: 'currency_code',
                        name: 'currency.code'
                    },
                    {
                        data: 'status',
                        name: 'status'
                    },
                    {
                        data: 'attachment',
                        orderable: false,
                        searchable: false
                    },
                    {
                        data: 'actions',
                        orderable: false,
                        searchable: false
                    },
                ],
                order: [
                    [1, 'desc']
                ]
            });

            // Filters
            $('#filter-date-from, #filter-date-to, #filter-currency, #filter-status, #filter-expense-type, #filter-expense-category')
                .on('change', function() {
                    table.ajax.reload();
                });

            const modalEl = document.getElementById('expenseModal');
            const modal = new bootstrap.Modal(modalEl);

            function resetForm() {
                $('#expense-id').val('');
                $('#expense-form')[0].reset();
                $('#existing-attachment').hide();

                // Reset defaults
                $('#expense_date').val(todayDefault);
                $('#expense_type').val('company');
                $('#expense_category_id').val('');
            }

            modalEl.addEventListener('hidden.bs.modal', resetForm);

            // CREATE / UPDATE
            $('#expense-form').on('submit', function(e) {
                e.preventDefault();

                const id = $('#expense-id').val();
                const url = id ?
                    `/admin/expenses/${id}` :
                    `{{ route('admin.expenses.store') }}`;
                const fd = new FormData(this);
                if (id) fd.append('_method', 'PUT');

                const btn = $('#expense-form button[type="submit"]');
                btn.prop('disabled', true);
                btn.find('.btn-text').addClass('d-none');
                btn.find('.spinner-border').removeClass('d-none');

                $.ajax({
                    url,
                    method: 'POST',
                    data: fd,
                    processData: false,
                    contentType: false,
                    success: (res) => {
                        // Close modal first, then show toast, then reload table
                        modal.hide();

                        Swal.fire({
                            icon: 'success',
                            title: res.message || 'Expense saved successfully',
                            timer: 1200,
                            showConfirmButton: false
                        });
                        table.ajax.reload(null, false);
                    },
                    error: (xhr) => {
                        let msg = 'Something went wrong.';
                        if (xhr.responseJSON && xhr.responseJSON.errors) {
                            const errors = xhr.responseJSON.errors;
                            msg = Object.values(errors).flat().join('<br>');
                        } else if (xhr.responseJSON && xhr.responseJSON.message) {
                            msg = xhr.responseJSON.message;
                        }

                        Swal.fire({
                            icon: 'error',
                            title: 'Validation Error',
                            html: msg,
                        });
                    },
                    complete: () => {
                        btn.prop('disabled', false);
                        btn.find('.btn-text').removeClass('d-none');
                        btn.find('.spinner-border').addClass('d-none');
                    }
                });
            });

            // EDIT
            $('#expenses-table').on('click', '.btn-edit', function() {
                const row = table.row($(this).closest('tr')).data();

                $('#expense-id').val(row.id);
                $('#amount').val(row.amount_raw);
                $('#description').val(row.description || '');
                $('#expense_date').val(row.expense_date || todayDefault);
                $('#expense_type').val(row.expense_type_value || 'company');
                $('#expense_category_id').val(row.expense_category_id || '');

                if (row.attachment_url) {
                    $('#existing-attachment-link').attr('href', row.attachment_url);
                    $('#existing-attachment').show();
                } else {
                    $('#existing-attachment').hide();
                }

                modal.show();
            });

            // DELETE
            $('#expenses-table').on('click', '.btn-delete', function() {
                const id = $(this).data('id');

                Swal.fire({
                    title: 'Delete this expense?',
                    text: 'This action cannot be undone.',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonText: 'Yes, delete',
                    cancelButtonText: 'Cancel',
                }).then((result) => {
                    if (!result.isConfirmed) return;

                    $.ajax({
                        url: `/admin/expenses/${id}`,
                        method: 'POST',
                        data: {
                            _method: 'DELETE',
                            _token: "{{ csrf_token() }}"
                        },
                        success: (res) => {
                            Swal.fire({
                            icon: 'success',
                            title: res.message || 'Expense deleted successfully',
                            timer: 1200,
                            showConfirmButton: false
                        });
                            table.ajax.reload(null, false);
                        },
                        error: () => {
                            Swal.fire({
                                icon: 'error',
                                title: 'Error',
                                text: 'Failed to delete expense.',
                            });
                        }
                    });
                });
            });

        });
    </script>
@endsection
