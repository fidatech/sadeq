@extends('layouts.admin.base')

@section('title', 'Employees')

@section('css')
    <link rel="stylesheet" href="{{ asset('libs/datatables@1.13.6/dataTables.bootstrap5.min.css') }}">
    <link rel="stylesheet" href="{{ asset('libs/datatables-buttons@2.4.1/buttons.bootstrap5.min.css') }}">

    <style>
        .offcanvas-header {
            border-bottom: 1px solid #eee;
        }

        .offcanvas-footer {
            border-top: 1px solid #eee;
            padding-top: 1rem;
        }
    </style>
@endsection

@section('content')

    <div class="d-flex justify-content-between align-items-center mb-4">
        <h4 class="fw-semibold">{{ __('ui.employees') }}</h4>
        <button class="btn btn-primary" id="btnAdd">
            <i class="bi bi-plus-lg me-1"></i>{{ __('ui.add_employee') }}
        </button>
    </div>

    <div class="card">
        <div class="card-body table-responsive">
            <table class="table-bordered table-striped table" id="employeesTable">
                <thead class="table-light">
                    <tr>
                        <th width="50">#</th>
                        <th>{{ __('ui.name') }}</th>
                        <th>{{ __('ui.phone') }}</th>
                        <th>{{ __('ui.position') }}</th>
                        <th>{{ __('ui.daily_wage') }}</th>
                        <th>{{ __('ui.status') }}</th>
                        <th width="110">{{ __('ui.actions') }}</th>
                    </tr>
                </thead>
            </table>
        </div>
    </div>

    {{-- ===========================
        OFFCANVAS FORM
    =========================== --}}
    <div class="offcanvas offcanvas-end" tabindex="-1" id="employeeOffcanvas">
        <div class="offcanvas-header">
            <h5 class="offcanvas-title">{{ __('ui.add_employee') }}</h5>
            <button type="button" class="btn-close text-reset" data-bs-dismiss="offcanvas"></button>
        </div>

        <form id="employeeForm">
            @csrf

            <div class="offcanvas-body">

                <input type="hidden" id="id" name="id">

                <!-- Full Name -->
                <div class="mb-3">
                    <label class="form-label">{{ __('ui.full_name') }}</label>
                    <input type="text" name="name" class="form-control" required>
                    <span class="text-danger error-text name_error"></span>
                </div>

                <!-- Phone -->
                <div class="mb-3">
                    <label class="form-label">{{ __('ui.phone_number') }}</label>
                    <input type="text" name="phone" class="form-control">
                    <span class="text-danger error-text phone_error"></span>
                </div>

                <!-- Position -->
                <div class="mb-3">
                    <label class="form-label">{{ __('ui.position') }}</label>
                    <input type="text" name="position" class="form-control">
                    <span class="text-danger error-text position_error"></span>
                </div>

                <!-- Salary Type -->
                <div class="mb-3">
                    <label class="form-label">{{ __('ui.salary_type') }}</label>
                    <select name="salary_type" class="form-select" id="salaryType">
                        <option value="daily">{{ __('ui.daily') }}</option>
                        <option value="monthly">{{ __('ui.monthly') }}</option>
                    </select>
                    <span class="text-danger error-text salary_type_error"></span>
                </div>

                <!-- Daily Wage -->
                <div class="mb-3" id="dailyWageBox">
                    <label class="form-label">{{ __('ui.daily_wage') }}</label>
                    <input type="number" step="0.1" name="daily_wage" class="form-control">
                    <span class="text-danger error-text daily_wage_error"></span>
                </div>

                <!-- Monthly Salary -->
                <div class="d-none mb-3" id="monthlySalaryBox">
                    <label class="form-label">{{ __('ui.monthly_salary') }}</label>
                    <input type="number" step="0.1" name="monthly_salary" class="form-control">
                    <span class="text-danger error-text monthly_salary_error"></span>
                </div>

                <!-- Joining Date -->
                <div class="mb-3">
                    <label class="form-label">{{ __('ui.joining_date') }}</label>
                    <input type="text" data-shamsi-date inputmode="numeric" autocomplete="off" dir="ltr" placeholder="1405/01/01" value="{{ input_date(now()) }}" name="joining_date" class="form-control">
                    <span class="text-danger error-text joining_date_error"></span>
                </div>

                <!-- Active Toggle -->
                <div class="form-check form-switch mb-3">
                    <input class="form-check-input" type="checkbox" id="is_active" name="is_active" checked>
                    <label class="form-check-label" for="is_active">{{ __('ui.active') }}</label>
                </div>

                <div class="offcanvas-footer text-end">
                    <button type="submit" class="btn btn-primary w-100">{{ __('ui.save') }}</button>
                </div>
            </div>

        </form>
    </div>

@endsection

@section('js')
    <script src="{{ asset('libs/datatables@1.13.6/jquery.dataTables.min.js') }}"></script>
    <script src="{{ asset('libs/datatables@1.13.6/dataTables.bootstrap5.min.js') }}"></script>
    <script src="{{ asset('libs/datatables-buttons@2.4.1/dataTables.buttons.min.js') }}"></script>
    <script src="{{ asset('libs/sweetalert2@11/sweetalert2.all.min.js') }}"></script>

    <script>
        const token = document.querySelector('meta[name="csrf-token"]').getAttribute('content');

        $.ajaxSetup({
            headers: {
                'X-CSRF-TOKEN': token
            }
        });

        let table = $('#employeesTable').DataTable({
            processing: true,
            serverSide: true,
            ajax: "{{ url('admin/employees/data') }}",
            order: [],
            columns: [{
                    data: 'DT_RowIndex',
                    name: 'DT_RowIndex',
                    orderable: false,
                    searchable: false
                },
                {
                    data: 'name',
                    name: 'name',
                    render: function(_, __, row) {
                        return `<a href="/admin/accounts/${row.account_id}"
                    class="fw-semibold text-primary"
                    style="cursor:pointer;">
                    ${row.name}
                </a>`;
                    }
                },
                {
                    data: 'phone',
                    name: 'phone'
                },
                {
                    data: 'position',
                    name: 'position'
                },
                {
                    data: 'daily_wage',
                    name: 'daily_wage'
                },
                {
                    data: 'is_active',
                    name: 'is_active',
                    render: function(val) {
                        return val ? '<span class="badge bg-success">Active</span>' :
                            '<span class="badge bg-danger">Inactive</span>';
                    }
                },
                {
                    data: 'actions',
                    name: 'actions',
                    orderable: false,
                    searchable: false
                }
            ]
        });


        // ===========================
        // Add Employee
        // ===========================
        $('#btnAdd').click(function() {
            $('#employeeForm')[0].reset();
            $('.error-text').text('');
            $('#id').val('');
            $('.offcanvas-title').text('Add Employee');
            new bootstrap.Offcanvas('#employeeOffcanvas').show();
        });

        // ===========================
        // Edit Employee
        // ===========================
        $(document).on('click', '.btnEdit', function() {
            let id = $(this).data('id');

            $.get(`{{ url('admin/employees') }}/${id}/edit`, function(res) {
                $('#employeeForm')[0].reset();
                $('.error-text').text('');

                $('#id').val(res.id);
                $('input[name="name"]').val(res.name);
                $('input[name="phone"]').val(res.phone);
                $('input[name="position"]').val(res.position);
                $('input[name="daily_wage"]').val(res.daily_wage);
                $('select[name="salary_type"]').val(res.salary_type).trigger('change');
                $('input[name="daily_wage"]').val(res.daily_wage);
                $('input[name="monthly_salary"]').val(res.monthly_salary);
                if (res.joining_date) {
                    let d = new Date(res.joining_date);
                    let formatted = d.toISOString().split('T')[0];
                    $('input[name="joining_date"]').val(formatted);
                } else {
                    $('input[name="joining_date"]').val('');
                }

                $('input[name="account_id"]').val(res.account_id);
                $('textarea[name="notes"]').val(res.notes);

                res.is_active == 1 ?
                    $('#is_active').prop('checked', true) :
                    $('#is_active').prop('checked', false);

                $('.offcanvas-title').text('Edit Employee');
                new bootstrap.Offcanvas('#employeeOffcanvas').show();
            });
        });

        // ===========================
        // Submit Form (Create/Update)
        // ===========================
        $('#employeeForm').submit(function(e) {
            e.preventDefault();

            let id = $('#id').val();
            let formData = new FormData(this);

            formData.set("is_active", $('#is_active').is(':checked') ? 1 : 0);

            let url = id ?
                `{{ url('admin/employees') }}/${id}` :
                `{{ url('admin/employees') }}`;

            if (id) formData.append('_method', 'PUT');

            $.ajax({
                url: url,
                method: 'POST',
                data: formData,
                contentType: false,
                processData: false,
                beforeSend: () => $('.error-text').text(''),
                success: function(res) {
                    Swal.fire({
                        icon: 'success',
                        title: res.message,
                        timer: 1200,
                        showConfirmButton: false
                    });
                    $('#employeeOffcanvas').offcanvas('hide');
                    table.ajax.reload();
                },
                error: function(err) {
                    $.each(err.responseJSON.errors, function(key, val) {
                        $(`.${key}_error`).text(val[0]);
                    });
                }
            });
        });

        // ===========================
        // Delete
        // ===========================
        $(document).on('click', '.btnDelete', function() {
            let id = $(this).data('id');

            Swal.fire({
                title: "Delete?",
                text: "This action cannot be undone",
                icon: "warning",
                showCancelButton: true,
                confirmButtonText: "Yes, delete",
                cancelButtonText: "Cancel"
            }).then((result) => {
                if (result.isConfirmed) {

                    $.ajax({
                        url: `{{ url('admin/employees') }}/${id}`,
                        method: 'POST',
                        data: {
                            _method: 'DELETE'
                        },
                        success: function(res) {
                            Swal.fire({
                                icon: "success",
                                title: res.message,
                                timer: 1000,
                                showConfirmButton: false
                            });
                            table.ajax.reload();
                        }
                    });

                }
            });
        });

        // Toggle Daily/Monthly salary fields
        $('#salaryType').on('change', function() {
            if ($(this).val() === 'daily') {
                $('#dailyWageBox').removeClass('d-none');
                $('#monthlySalaryBox').addClass('d-none');
            } else {
                $('#dailyWageBox').addClass('d-none');
                $('#monthlySalaryBox').removeClass('d-none');
            }
        });
    </script>
@endsection
