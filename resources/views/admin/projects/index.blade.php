@extends('layouts.admin.base')

@section('title', 'Projects')

@section('css')
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/buttons/2.4.1/css/buttons.bootstrap5.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" />

    <style>
        .card-glass {
            border-radius: 16px;
            border: 1px solid rgba(0, 0, 0, 0.06);
            box-shadow: 0 18px 45px rgba(15, 23, 42, 0.08);
        }

        .select2-container--default .select2-selection--single {
            height: 45px !important;
            padding: 4px 10px;
        }

        .select2-container--default .select2-selection--single .select2-selection__rendered {
            line-height: 28px !important;
        }

        .select2-container {
            width: 100% !important;
        }

        .input-group .select2-container {
            flex: 1 1 auto !important;
        }
    </style>
@endsection

@section('content')

    {{-- HEADER --}}
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h4 class="fw-bold">{{ __('ui.projects') }}</h4>

        <button class="btn btn-primary" id="btnShowForm">
            <i class="bi bi-plus-circle me-1"></i> {{ __('ui.add_new_project') }}
        </button>
    </div>

    {{-- =============================
     CARD 1 — PROJECT FORM (HIDDEN)
     ============================= --}}
    <div class="card card-glass d-none mb-4" id="projectFormWrapper">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="text-primary mb-0" id="projectFormTitle">{{ __('ui.add_project') }}</h5>

            <button class="btn btn-outline-secondary btn-sm" id="btnBackToList">
                <i class="bi bi-arrow-left"></i> {{ __('ui.back_to_list') }}
            </button>
        </div>

        <div class="card-body">
            <form id="projectForm">
                @csrf
                <input type="hidden" id="project_id" name="project_id">

                {{-- AUTO HIDDEN PROJECT CODE --}}
                <input type="hidden" id="code" name="code">

                <div class="row">

                    {{-- PROJECT NAME --}}
                    <div class="col-md-6 mb-3">
                        <label class="form-label">{{ __('ui.project_name') }} <span class="text-danger">*</span></label>
                        <input type="text" id="name" name="name" class="form-control" placeholder="{{ __('ui.example_project_placeholder') }}">
                    </div>

                    {{-- CLIENT ACCOUNT + ADD BTN --}}
                    <div class="col-md-6 mb-3">
                        <label class="form-label">{{ __('ui.client_account') }} <span class="text-danger">*</span></label>

                        <div class="d-flex gap-2">

                            <select id="client_account_id" name="client_account_id" class="select2 form-select" style="flex: 1;">
                                <option value="">{{ __('ui.select_client') }}</option>
                                @foreach ($clients as $client)
                                    <option value="{{ $client->id }}">
                                        [{{ $client->code }}] {{ $client->name }}
                                    </option>
                                @endforeach
                            </select>

                            <button type="button" id="btnAddClientModal" class="btn btn-primary d-flex align-items-center justify-content-center" style="width: 48px;">
                                <i class="bi bi-plus-lg"></i>
                            </button>

                        </div>
                    </div>

                    {{-- START DATE --}}
                    <div class="col-md-6 mb-3">
                        <label class="form-label">{{ __('ui.start_date') }} <span class="text-danger">*</span></label>
                        <input type="text" data-shamsi-date inputmode="numeric" autocomplete="off" dir="ltr" placeholder="1405/01/01" id="start_date" name="start_date" class="form-control">
                    </div>

                    {{-- END DATE --}}
                    <div class="col-md-6 mb-3">
                        <label class="form-label">{{ __('ui.end_date') }}</label>
                        <input type="text" data-shamsi-date inputmode="numeric" autocomplete="off" dir="ltr" placeholder="1405/01/01" id="end_date" name="end_date" class="form-control">
                    </div>

                    {{-- STATUS --}}
                    <div class="col-md-6 mb-3">
                        <label class="form-label">{{ __('ui.status') }}</label>
                        <select id="status" name="status" class="form-select">
                            <option value="pending">{{ __('ui.pending') }}</option>
                            <option value="in_progress">{{ __('ui.in_progress') }}</option>
                            <option value="completed">{{ __('ui.completed') }}</option>
                            <option value="cancelled">{{ __('ui.cancelled') }}</option>
                        </select>
                    </div>

                    {{-- CURRENCY --}}
                    <div class="col-md-3 mb-3">
                        <label class="form-label">{{ __('ui.currency') }}</label>
                        <select id="currency_id" name="currency_id" class="form-select">
                            <option value="">{{ __('ui.select') }}</option>
                            @foreach ($currencies as $currency)
                                <option value="{{ $currency->id }}" @selected($currency->id == default_currency_id())>{{ $currency->code }}</option>
                            @endforeach
                        </select>
                    </div>

                    {{-- CONTRACT AMOUNT --}}
                    <div class="col-md-3 mb-3">
                        <label class="form-label">{{ __('ui.contract_amount') }}</label>
                        <input type="number" step="0.01" id="contract_amount" name="contract_amount" class="form-control" placeholder="0.00">
                    </div>

                    {{-- LOCATION --}}
                    <div class="col-md-12 mb-3">
                        <label class="form-label" for="location">{{ __('ui.location') }}</label>
                        <input type="text" id="location" name="location" maxlength="255" class="form-control" placeholder="{{ __('ui.location_placeholder') }}">
                    </div>

                    {{-- DESCRIPTION --}}
                    <div class="col-md-12 mb-3">
                        <label class="form-label">{{ __('ui.description') }}</label>
                        <textarea id="description" name="description" rows="3" class="form-control" placeholder="{{ __('ui.short_description') }}"></textarea>
                    </div>

                </div>

                <div class="d-grid">
                    <button type="submit" class="btn btn-primary" id="projectFormSubmit">{{ __('ui.save') }}</button>
                </div>

                <div class="d-none mt-3" id="projectFormErrors">
                    <div class="alert alert-danger mb-0"></div>
                </div>

            </form>
        </div>
    </div>

    {{-- =============================
     CARD 2 — PROJECT TABLE (VISIBLE)
     ============================= --}}
    <div class="card card-glass" id="projectTableWrapper">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="mb-0">{{ __('ui.projects_list') }}</h5>
        </div>

        <div class="card-body">
            <div class="table-responsive">
                <table class="table-striped table-bordered table text-nowrap" id="projects-table" style="width:100%;">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>{{ __('ui.name') }}</th>
                            <th>{{ __('ui.client') }}</th>
                            <th>{{ __('ui.contract') }}</th>
                            <th>{{ __('ui.expenses') }}</th>
                            <th>{{ __('ui.profit') }}</th>
                            <th>{{ __('ui.status') }}</th>
                            <th>{{ __('ui.actions') }}</th>
                        </tr>
                    </thead>
                </table>
            </div>
        </div>
    </div>

    {{-- =============================
     MODAL — ADD CLIENT
     ============================= --}}
    <div class="modal fade" id="clientModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">

                <div class="modal-header">
                    <h5 class="modal-title">{{ __('ui.add_new_client_account') }}</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>

                <div class="modal-body">
                    <form id="clientForm">
                        @csrf
                        <input type="hidden" name="create_account_sub_category_id" value="1">
                        <div class="mb-3">
                            <label class="form-label">{{ __('ui.client_name') }}</label>
                            <input type="text" id="client_name" name="name" class="form-control">
                        </div>

                        <div class="mb-3">
                            <label class="form-label">{{ __('ui.contact') }}</label>
                            <input type="text" id="client_contact" name="contact" class="form-control">
                        </div>

                        <div class="mb-3">
                            <label class="form-label">{{ __('ui.address') }}</label>
                            <input type="text" id="client_address" name="address" class="form-control">
                        </div>

                        <div class="mb-3">
                            <label class="form-label">{{ __('ui.company') }}</label>
                            <input type="text" id="client_company" name="company" class="form-control">
                        </div>

                        <div class="d-grid">
                            <button class="btn btn-primary" id="clientFormSubmit">{{ __('ui.save_client') }}</button>
                        </div>

                        <div class="d-none mt-3" id="clientFormErrors">
                            <div class="alert alert-danger mb-0"></div>
                        </div>

                    </form>
                </div>

            </div>
        </div>
    </div>

@endsection

@section('js')
    <script src="https://cdn.jsdelivr.net/npm/jquery@3.7.0/dist/jquery.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>
    <script src="https://cdn.datatables.net/buttons/2.4.1/js/dataTables.buttons.min.js"></script>
    <script src="https://cdn.datatables.net/buttons/2.4.1/js/buttons.bootstrap5.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <script>
        $(function() {

            $.ajaxSetup({
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                }
            });

            $('.select2').select2({
                width: '100%'
            });

            // AUTO-GENERATE PROJECT CODE
            function generateProjectCode() {
                let r = Math.floor(1000 + Math.random() * 9000);
                return "PRJ-" + r;
            }

            // SHOW FORM
            $("#btnShowForm").click(function() {
                $("#projectFormWrapper").removeClass("d-none");
                $("#projectTableWrapper").addClass("d-none");
                $("#code").val(generateProjectCode());
            });

            // BACK TO LIST
            $("#btnBackToList").click(function() {
                $("#projectFormWrapper").addClass("d-none");
                $("#projectTableWrapper").removeClass("d-none");
                resetForm();
            });

            // DATATABLE
            let projectsTable = $('#projects-table').DataTable({
                processing: true,
                serverSide: true,
                ajax: '{{ route('admin.projects.data') }}',
                responsive: true,
                order: [
                    [0, 'desc']
                ],
                columns: [{
                        data: 'DT_RowIndex',
                        name: 'DT_RowIndex',
                        searchable: false,
                        orderable: false
                    },
                    {
                        data: 'project_name_with_dates'
                    },
                    {
                        data: 'client_display'
                    },
                    {
                        data: 'contract_amount_formatted'
                    },
                    {
                        data: 'total_expenses_formatted'
                    },
                    {
                        data: 'total_profit_formatted'
                    },
                    {
                        data: 'status_badge'
                    },
                    {
                        data: 'actions',
                        orderable: false,
                        searchable: false
                    },
                ]
            });

            // RESET FORM
            function resetForm() {
                $('#projectForm')[0].reset();
                $('#project_id').val('');
                $('#client_account_id').val('').trigger('change');
                $('#projectFormTitle').text('Add Project');
                $('#projectFormSubmit').text('Save');
                $('#projectFormErrors').addClass('d-none');
            }

            // SUBMIT FORM (CREATE / UPDATE)
            $('#projectForm').on('submit', function(e) {
                e.preventDefault();

                let id = $('#project_id').val();
                let url = id ?
                    '{{ route('admin.projects.update', ':id') }}'.replace(':id', id) :
                    '{{ route('admin.projects.store') }}';

                let formData = $(this).serialize();
                if (id) formData += '&_method=POST';

                $('#projectFormSubmit').prop('disabled', true).text('Saving...');

                $.post(url, formData)
                    .done(res => {
                        Swal.fire({
                            icon: 'success',
                            title: 'Success',
                            timer: 1200,
                            showConfirmButton: false
                        });
                        projectsTable.ajax.reload(null, false);
                        resetForm();
                        $("#btnBackToList").click();
                    })
                    .fail(xhr => {
                        if (xhr.status === 422) {
                            let errors = xhr.responseJSON.errors;
                            let html = '<ul>';
                            $.each(errors, (k, v) => html += `<li>${v[0]}</li>`);
                            html += '</ul>';
                            $('#projectFormErrors').removeClass('d-none').find('.alert').html(html);
                        }
                    })
                    .always(() => $('#projectFormSubmit').prop('disabled', false).text('Save'));
            });

            // VIEW
            $(document).on("click", ".btn-view", function() {
                let id = $(this).data("id");
                let url = "{{ route('admin.projects.details', ':id') }}".replace(":id", id);
                window.location.href = url;
            });

            // EDIT
            $(document).on('click', '.btn-edit', function() {
                let id = $(this).data('id');
                $.get('{{ route('admin.projects.show', ':id') }}'.replace(':id', id), function(p) {
                    $("#btnShowForm").click();

                    $('#project_id').val(p.id);
                    $('#name').val(p.name);
                    $('#code').val(p.code);
                    $('#client_account_id').val(p.client_account_id).trigger('change');
                    $('#start_date').val(p.start_date);
                    $('#end_date').val(p.end_date);
                    $('#status').val(p.status);
                    $('#currency_id').val(p.currency_id);
                    $('#contract_amount').val(p.contract_amount);
                    $('#location').val(p.location || '');
                    $('#description').val(p.description);

                    $('#projectFormTitle').text('Edit Project');
                    $('#projectFormSubmit').text('Update');
                });
            });

            // DELETE
            $(document).on('click', '.btn-delete', function() {
                let id = $(this).data('id');

                Swal.fire({
                    title: 'Are you sure?',
                    text: 'This will permanently delete the project.',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonText: 'Yes, delete it'
                }).then(res => {
                    if (res.isConfirmed) {
                        $.post('{{ route('admin.projects.destroy', ':id') }}'.replace(':id', id), {
                                _method: 'DELETE'
                            })
                            .done(() => {
                                Swal.fire('Deleted', 'Project deleted', 'success');
                                projectsTable.ajax.reload(null, false);
                            })
                            .fail(() => Swal.fire('Error', 'Unable to delete', 'error'));
                    }
                });
            });

            // SHOW ADD CLIENT MODAL
            $("#btnAddClientModal").click(() => $("#clientModal").modal("show"));

            // SAVE CLIENT (AJAX)
            $("#clientForm").on("submit", function(e) {
                e.preventDefault();

                let form = $(this);

                $.ajax({
                    url: "{{ route('admin.projects.storeClient') }}",
                    method: "POST",
                    data: form.serialize(),
                    success: function(res) {

                        // Safety check
                        console.log("RAW RESPONSE:", res);
                        if (!res.data) {
                            console.error("Invalid response:", res);
                            return;
                        }

                        // Append and auto-select client
                        let option = new Option(
                            `[${res.data.code}] ${res.data.name}`,
                            res.data.id,
                            true,
                            true
                        );
                        $("#client_account_id").append(option).trigger("change");

                        Swal.fire("Success", "Client added successfully!", "success");

                        $("#clientModal").modal("hide");
                        form[0].reset();
                        $("#clientFormErrors").addClass("d-none");
                    },

                    error: function(xhr) {
                        let errors = xhr.responseJSON?.errors || {};
                        let html = "<ul>";
                        $.each(errors, function(k, v) {
                            html += `<li>${v[0]}</li>`;
                        });
                        html += "</ul>";

                        $("#clientFormErrors")
                            .removeClass("d-none")
                            .find(".alert")
                            .html(html);
                    }
                });
            });

        });
    </script>
@endsection
