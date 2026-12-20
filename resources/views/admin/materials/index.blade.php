@extends('layouts.admin.base')

@section('title', 'Materials')

@section('css')
    <link rel="stylesheet" href="{{ asset('libs/datatables@1.13.6/dataTables.bootstrap5.min.css') }}">
@endsection

@section('content')

    <div class="d-flex justify-content-between mb-4">
        <h4 class="fw-bold">{{ __('ui.materials') }}</h4>

        <button class="btn btn-primary" id="btnAddMaterial">
            <i class="bi bi-plus-circle"></i> {{ __('ui.add_material') }}
        </button>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-body">
            <table id="materials-table" class="table-bordered table-striped table">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>{{ __('ui.name') }}</th>
                        <th>{{ __('ui.unit') }}</th>
                        <th>{{ __('ui.purchase_price') }}</th>
                        <th>{{ __('ui.sale_price') }}</th>
                        <th>{{ __('ui.currency') }}</th>
                        <th>{{ __('ui.stock_items') }}</th>
                        <th>{{ __('ui.status') }}</th>
                        <th width="80px">{{ __('ui.actions') }}</th>
                    </tr>
                </thead>
            </table>
        </div>
    </div>

    {{-- ===========================
     Modal — Add/Edit Material
    =========================== --}}
    <div class="modal fade" id="materialModal">
        <div class="modal-dialog">
            <div class="modal-content">

                <div class="modal-header">
                    <h5 class="modal-title" id="materialModalTitle">{{ __('ui.add_material') }}</h5>
                    <button class="btn-close" data-bs-dismiss="modal"></button>
                </div>

                <div class="modal-body">
                    <form id="materialForm">
                        @csrf
                        <input type="hidden" id="material_id">

                        <div class="mb-3">
                            <label>{{ __('ui.name') }} *</label>
                            <input type="text" id="name" name="name" class="form-control" required>
                        </div>

                        <div class="mb-3">
                            <label>{{ __('ui.unit_optional') }}</label>
                            <input type="text" id="unit" name="unit" class="form-control"
                                   placeholder="{{ __('ui.unit_placeholder') }}">
                        </div>

                        <div class="mb-3">
                            <label>{{ __('ui.default_purchase_price') }} *</label>
                            <input type="number" id="purchase_price" name="purchase_price"
                                   class="form-control" step="0.01" value="0">
                        </div>

                        <div class="mb-3">
                            <label>{{ __('ui.default_sale_price') }} *</label>
                            <input type="number" id="sale_price" name="sale_price"
                                   class="form-control" step="0.01" value="0">
                        </div>

                        <div class="mb-3">
                            <label>{{ __('ui.currency') }} *</label>
                            <select id="currency_id" name="currency_id" class="form-select">
                                @foreach ($currencies as $currency)
                                    <option value="{{ $currency->id }}" @selected($currency->id == default_currency_id())>
                                        {{ $currency->symbol }} ({{ $currency->name }})
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="mb-3">
                            <label>{{ __('ui.description') }}</label>
                            <textarea id="description" name="description" class="form-control"></textarea>
                        </div>

                        <div class="form-check mb-3">
                            <input type="checkbox" id="is_active" name="is_active"
                                   class="form-check-input" value="1" checked>
                            <label for="is_active" class="form-check-label">
                                {{ __('ui.active') }}
                            </label>
                        </div>

                        <button class="btn btn-primary w-100" id="materialSubmit">
                            {{ __('ui.save') }}
                        </button>

                        <div class="d-none mt-3" id="materialErrors">
                            <div class="alert alert-danger mb-0"></div>
                        </div>
                    </form>
                </div>

            </div>
        </div>
    </div>

@endsection


@section('js')
    <script src="{{ asset('libs/datatables@1.13.6/jquery.dataTables.min.js') }}"></script>
    <script src="{{ asset('libs/datatables@1.13.6/dataTables.bootstrap5.min.js') }}"></script>
    <script src="{{ asset('libs/sweetalert2@11/sweetalert2.all.min.js') }}"></script>

    <script>
        $(function() {

            // DATATABLE
            let table = $('#materials-table').DataTable({
                processing: true,
                serverSide: true,
                ajax: "{{ route('admin.materials.data') }}",
                columns: [{
                        data: 'DT_RowIndex',
                        orderable: false,
                        searchable: false
                    },
                    {
                        data: 'name'
                    },
                    {
                        data: 'unit'
                    },
                    {
                        data: 'purchase_price',
                        render: d => Number(d).toFixed(2)
                    },
                    {
                        data: 'sale_price',
                        render: d => Number(d).toFixed(2)
                    },
                    {
                        data: 'currency',
                        orderable: false,
                        searchable: false
                    },
                    {
                        data: 'available_items'
                    },
                    {
                        data: 'status_badge',
                        orderable: false,
                        searchable: false
                    },
                    {
                        data: 'actions',
                        orderable: false,
                        searchable: false
                    }
                ]
            });


            // OPEN ADD MODAL
            $('#btnAddMaterial').click(function() {
                $('#materialForm')[0].reset();
                $('#material_id').val('');
                $('#materialErrors').addClass('d-none').find('.alert').html('');
                $('#materialModalTitle').text('Add Material');
                $('#materialModal').modal('show');
            });

            // SUBMIT ADD/UPDATE
            $('#materialForm').submit(function(e) {
                e.preventDefault();

                let id = $('#material_id').val();
                let url = id ?
                    "{{ route('admin.materials.update', ':id') }}".replace(':id', id) :
                    "{{ route('admin.materials.store') }}";

                let formData = $(this).serialize();
                if (id) formData += '&_method=PUT';

                $('#materialSubmit').prop('disabled', true).text('Saving...');

                $.post(url, formData)
                    .done(res => {
                        Swal.fire('Success', res.message, 'success');
                        $('#materialModal').modal('hide');
                        table.ajax.reload();
                    })
                    .fail(xhr => {
                        let html = '<ul>';
                        if (xhr.responseJSON && xhr.responseJSON.errors) {
                            $.each(xhr.responseJSON.errors, (k, v) => html += `<li>${v}</li>`);
                        } else {
                            html += '<li>Something went wrong</li>';
                        }
                        html += '</ul>';
                        $('#materialErrors').removeClass('d-none').find('.alert').html(html);
                    })
                    .always(() => $('#materialSubmit').prop('disabled', false).text('Save'));
            });

            // EDIT
            $(document).on('click', '.btn-edit', function() {
                let id = $(this).data('id');

                $.get("{{ route('admin.materials.show', ':id') }}".replace(':id', id), function(m) {
                    $('#material_id').val(m.id);
                    $('#name').val(m.name);
                    $('#unit').val(m.unit);
                    $('#purchase_price').val(m.purchase_price);
                    $('#sale_price').val(m.sale_price);
                    $('#currency_id').val(m.currency_id);
                    $('#description').val(m.description);
                    $('#is_active').prop('checked', m.is_active == 1);

                    $('#materialErrors').addClass('d-none').find('.alert').html('');
                    $('#materialModalTitle').text('Edit Material');
                    $('#materialModal').modal('show');
                });
            });

            // DELETE
            $(document).on('click', '.btn-delete', function() {
                let id = $(this).data('id');

                Swal.fire({
                    icon: 'warning',
                    title: 'Delete Material?',
                    showCancelButton: true
                }).then(r => {
                    if (!r.isConfirmed) return;

                    $.ajax({
                        url: "{{ route('admin.materials.destroy', ':id') }}".replace(':id', id),
                        type: 'POST',
                        data: {
                            _method: 'DELETE',
                            _token: "{{ csrf_token() }}"
                        },
                        success: res => {
                            Swal.fire('Deleted', res.message, 'success');
                            table.ajax.reload();
                        }
                    });
                });

            });

        });
    </script>
@endsection
