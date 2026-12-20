@extends('layouts.admin.base')

@section('title', 'Material Purchases')

@section('css')
    <link rel="stylesheet" href="{{ asset('libs/datatables@1.13.6/dataTables.bootstrap5.min.css') }}">
@endsection

@section('content')

    <div class="d-flex justify-content-between mb-4">
        <h4 class="fw-bold">{{ __('ui.material_purchases') }}</h4>

        <button id="toggleForm" class="btn btn-primary">
            <i class="bi bi-plus-circle me-1"></i> {{ __('ui.add_purchase') }}
        </button>
    </div>

    {{-- ===========================
     FORM CARD (HIDDEN BY DEFAULT)
    =========================== --}}
    <div id="purchaseFormCard" class="card mb-4 border-0 shadow-sm" style="display:none;">
        <div class="card-body">

            <h5 class="fw-bold mb-3" id="formTitle">{{ __('ui.add_purchase') }}</h5>

            <form id="purchaseForm">
                @csrf
                <input type="hidden" id="purchase_id">
                <input type="hidden" id="currency_id" name="currency_id">

                <div class="row g-3">

                    {{-- Material --}}
                    <div class="col-md-4">
                        <label class="form-label">{{ __('ui.material') }} *</label>
                        <select id="material_id" name="material_id" class="form-control">
                            @foreach ($materials as $m)
                                <option value="{{ $m->id }}"
                                        data-currency-id="{{ $m->currency_id }}"
                                        data-currency-code="{{ $m->currency?->code }}">
                                    {{ $m->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    {{-- Quantity --}}
                    <div class="col-md-2">
                        <label class="form-label">{{ __('ui.quantity') }} *</label>
                        <input type="number" min="0.01" step="0.01" id="quantity" name="quantity" class="form-control">
                    </div>

                    {{-- Purchase Price --}}
                    <div class="col-md-2">
                        <label class="form-label">{{ __('ui.purchase_price') }} *</label>
                        <input type="number" min="0" step="0.01" id="purchase_price" name="purchase_price" class="form-control">
                    </div>

                    {{-- Sale Price --}}
                    <div class="col-md-2">
                        <label class="form-label">{{ __('ui.sale_price') }} *</label>
                        <input type="number" min="0" step="0.01" id="sale_price" name="sale_price" class="form-control">
                    </div>

                    {{-- Total Cost --}}
                    <div class="col-md-2">
                        <label class="form-label">{{ __('ui.total_cost') }}</label>
                        <input type="text" readonly id="total_cost" class="form-control bg-light">
                    </div>

                    {{-- Currency Display --}}
                    <div class="col-md-2">
                        <label class="form-label">{{ __('ui.currency') }}</label>
                        <input type="text" id="currency_label" class="form-control bg-light" readonly>
                    </div>

                    {{-- Payment Status --}}
                    <div class="col-md-2">
                        <label class="form-label">{{ __('ui.payment_status') }} *</label>
                        <select id="payment_status" name="payment_status" class="form-control">
                            <option value="paid">{{ __('ui.paid') }}</option>
                            <option value="credit">{{ __('ui.credit') }}</option>
                        </select>
                    </div>

                    {{-- Paid From Account --}}
                    <div class="col-md-4">
                        <label class="form-label">{{ __('ui.paid_from_account') }} *</label>
                        <select id="paid_from_account_id" name="paid_from_account_id" class="form-control">
                            @foreach ($accounts->where('account_sub_category_id', 5) as $a)
                                <option value="{{ $a->id }}">[{{ $a->code }}] {{ $a->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    {{-- Vendor --}}
                    <div class="col-md-4">
                        <label class="form-label">{{ __('ui.vendor') }} *</label>
                        <select id="vendor_account_id" name="vendor_account_id" class="form-control">
                            @foreach ($accounts->where('account_sub_category_id', 3) as $a)
                                <option value="{{ $a->id }}">{{ $a->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    {{-- Optional Project --}}
                    <div class="col-md-4">
                        <label class="form-label">{{ __('ui.project_optional') }}</label>
                        <select id="project_id" name="project_id" class="form-control">
                            <option value="">{{ __('ui.not_assigned') }}</option>
                            @foreach ($projects as $p)
                                <option value="{{ $p->id }}">{{ $p->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    {{-- Purchase Date --}}
                    <div class="col-md-4">
                        <label class="form-label">{{ __('ui.purchase_date') }} *</label>
                        <input type="text" data-shamsi-date inputmode="numeric" autocomplete="off" dir="ltr" placeholder="1405/01/01" value="{{ input_date(now()) }}" id="purchase_date" name="purchase_date" class="form-control">
                    </div>

                    {{-- Notes --}}
                    <div class="col-12">
                        <label class="form-label">{{ __('ui.notes') }}</label>
                        <textarea id="notes" name="notes" class="form-control"></textarea>
                    </div>

                </div>

                <div class="mt-3">
                    <button class="btn btn-primary w-100" id="formSubmit">{{ __('ui.save') }}</button>
                </div>

                <div id="formErrors" class="d-none mt-3">
                    <div class="alert alert-danger"></div>
                </div>

            </form>

        </div>
    </div>

    {{-- ===========================
     DATA TABLE
    =========================== --}}
    <div class="card border-0 shadow-sm">
        <div class="card-body">
            <table id="purchases-table" class="table-bordered table-striped table">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>{{ __('ui.material') }}</th>
                        <th>{{ __('ui.vendor') }}</th>
                        <th>{{ __('ui.paid_from') }}</th>
                        <th>{{ __('ui.project') }}</th>
                        <th>{{ __('ui.total') }}</th>
                        <th>{{ __('ui.date') }}</th>
                        <th width="80px">{{ __('ui.actions') }}</th>
                    </tr>
                </thead>
            </table>
        </div>
    </div>

@endsection


@section('js')
    <script src="{{ asset('libs/datatables@1.13.6/jquery.dataTables.min.js') }}"></script>
    <script src="{{ asset('libs/datatables@1.13.6/dataTables.bootstrap5.min.js') }}"></script>
    <script src="{{ asset('libs/sweetalert2@11/sweetalert2.all.min.js') }}"></script>

    <script>
        $(function() {

            // ===========================
            // DATA TABLE
            // ===========================
            let table = $('#purchases-table').DataTable({
                processing: true,
                serverSide: true,
                ajax: "{{ route('admin.material_purchases.data') }}",
                columns: [{
                        data: 'DT_RowIndex',
                        orderable: false,
                        searchable: false
                    },
                    {
                        data: 'material_name'
                    },
                    {
                        data: 'vendor_name'
                    },
                    {
                        data: 'paid_from_name'
                    },
                    {
                        data: 'project_name'
                    },
                    {
                        data: 'amount'
                    },
                    {
                        data: 'purchase_date'
                    },
                    {
                        data: 'actions',
                        orderable: false,
                        searchable: false
                    }
                ]
            });


            // ===========================
            // HELPERS
            // ===========================
            function calcTotal() {
                let q = parseFloat($('#quantity').val()) || 0;
                let up = parseFloat($('#purchase_price').val()) || 0;
                $('#total_cost').val((q * up).toFixed(2));
            }

            function syncCurrencyFromMaterial() {
                let opt = $('#material_id').find('option:selected');
                $('#currency_label').val(opt.data('currency-code') || '');
                $('#currency_id').val(opt.data('currency-id') || '');
            }

            function togglePaidFrom() {
                let status = $('#payment_status').val();
                if (status === 'paid') {
                    $('#paid_from_account_id').prop('disabled', false);
                } else {
                    $('#paid_from_account_id').val('').prop('disabled', true);
                }
            }


            // ===========================
            // TOGGLE FORM CARD
            // ===========================
            $('#toggleForm').click(function() {
                $('#purchaseFormCard').slideToggle(200, function() {
                    if ($(this).is(':visible')) {
                        syncCurrencyFromMaterial();
                        togglePaidFrom();
                    }
                });
            });

            $('#quantity, #purchase_price').on('input', calcTotal);
            $('#material_id').on('change', syncCurrencyFromMaterial);
            $('#payment_status').on('change', togglePaidFrom);

            syncCurrencyFromMaterial();
            togglePaidFrom();


            // ===========================
            // SUBMIT FORM (ADD / UPDATE)
            // ===========================
            $('#purchaseForm').submit(function(e) {
                e.preventDefault();

                let id = $('#purchase_id').val();
                let url = id ?
                    "{{ route('admin.material_purchases.update', ':id') }}".replace(':id', id) :
                    "{{ route('admin.material_purchases.store') }}";

                $.ajax({
                    url: url,
                    type: "POST", // IMPORTANT: ALWAYS POST
                    data: $(this).serialize(), // NO _method=PUT
                    headers: {
                        'X-CSRF-TOKEN': "{{ csrf_token() }}"
                    },

                    beforeSend: () => {
                        $('#formSubmit').prop('disabled', true).text('Saving...');
                    },

                    success: (res) => {
                        Swal.fire('Success', res.message, 'success');
                        table.ajax.reload();

                        // Reset form
                        $('#purchaseFormCard').slideUp();
                        $('#purchaseForm')[0].reset();
                        $('#purchase_id').val('');
                        $('#formErrors').addClass('d-none').find('.alert').html('');

                        syncCurrencyFromMaterial();
                        togglePaidFrom();
                    },

                    error: (xhr) => {
                        let html = "<ul>";
                        if (xhr.responseJSON?.errors) {
                            $.each(xhr.responseJSON.errors, (k, v) =>
                                html += `<li>${v}</li>`
                            );
                        } else {
                            html += "<li>Something went wrong</li>";
                        }
                        html += "</ul>";

                        $('#formErrors').removeClass('d-none').find('.alert').html(html);
                    },

                    complete: () => {
                        $('#formSubmit').prop('disabled', false).text('Save');
                    }
                });
            });


            // ===========================
            // EDIT PURCHASE
            // ===========================
            $(document).on('click', '.btn-edit', function() {
                let id = $(this).data('id');

                $.get("{{ route('admin.material_purchases.show', ':id') }}".replace(':id', id), function(p) {

                    $('#purchase_id').val(p.id);
                    $('#material_id').val(p.material_id).trigger('change');
                    $('#quantity').val(p.quantity);
                    $('#purchase_price').val(p.purchase_price);
                    $('#sale_price').val(p.sale_price);
                    $('#total_cost').val(parseFloat(p.total_cost).toFixed(2));
                    $('#vendor_account_id').val(p.vendor_account_id);
                    $('#paid_from_account_id').val(p.paid_from_account_id);
                    $('#project_id').val(p.project_id);
                    $('#purchase_date').val(p.purchase_date);
                    $('#notes').val(p.notes);
                    $('#payment_status').val(p.payment_status);

                    syncCurrencyFromMaterial();
                    togglePaidFrom();

                    $('#formTitle').text('Edit Material Purchase');
                    $('#formErrors').addClass('d-none').find('.alert').html('');
                    $('#purchaseFormCard').slideDown();
                });
            });


            // ===========================
            // DELETE PURCHASE
            // ===========================
            $(document).on('click', '.btn-delete', function() {
                let id = $(this).data('id');

                Swal.fire({
                    icon: 'warning',
                    title: 'Delete this purchase?',
                    showCancelButton: true,
                    confirmButtonText: 'Delete'
                }).then(result => {
                    if (!result.isConfirmed) return;

                    $.ajax({
                        url: "{{ route('admin.material_purchases.destroy', ':id') }}".replace(':id', id),
                        type: "DELETE",
                        data: {
                            _token: "{{ csrf_token() }}"
                        },

                        success: (res) => {
                            Swal.fire('Deleted', res.message, 'success');
                            table.ajax.reload();
                        }
                    });
                });
            });

        });
    </script>

@endsection
