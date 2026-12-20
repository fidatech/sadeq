@extends('layouts.admin.base')

@section('title', 'Project Payments Report')

@section('css')
    <link rel="stylesheet" href="{{ asset('libs/datatables@1.13.6/dataTables.bootstrap5.min.css') }}">
    <link rel="stylesheet" href="{{ asset('libs/select2@4.1.0-rc.0/select2.min.css') }}" />
    <style>
        .summary-card {
            border-radius: 14px;
            padding: 18px;
            background: #ffffff;
            border: 1px solid rgba(0, 0, 0, 0.05);
            box-shadow: 0 4px 14px rgba(0, 0, 0, 0.08);
            transition: 0.2s ease;
        }

        .summary-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.12);
        }

        .summary-value {
            font-size: 1.8rem;
            font-weight: 700;
            color: #2c3e50;
        }

        .summary-label {
            font-size: 0.9rem;
            font-weight: 500;
            color: #777;
        }
    </style>
@endsection

@section('content')

    <!-- PAGE HEADER -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h4 class="fw-bold mb-0">{{ __('ui.project_payments_report') }}</h4>
        <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#quickPaymentModal">
            <i class="bi bi-plus-lg"></i> {{ __('ui.add_payment') }}
        </button>
    </div>

    <!-- FILTERS -->
    <div class="card mb-4 p-3">
        <div class="row mb-3">

            <div class="col-md-4">
                <label class="fw-semibold mb-1">{{ __('ui.project') }}</label>
                <select id="project_id" class="form-select select2">
                    <option value="all">{{ __('ui.all_projects') }}</option>
                    @foreach ($projects as $p)
                        <option value="{{ $p->id }}">{{ $p->name }}</option>
                    @endforeach
                </select>
            </div>

            <div class="col-md-2 d-flex align-items-end">
                <button id="btnLoad" class="btn btn-primary w-100">
                    {{ __('ui.load_report') }}
                </button>
            </div>

        </div>
    </div>

    <!-- SUMMARY ROW -->
    <div class="row" id="summaryRow"></div>

    <hr>

    <!-- DATA TABLE -->
    <div class="card p-3">
        <table id="paymentsReportTable" class="table-bordered table-striped w-100 table">
            <thead>
                <tr>
                    <th>#</th>
                    <th>{{ __('ui.project') }}</th>
                    <th>{{ __('ui.client') }}</th>
                    <th>{{ __('ui.employee') }}</th>
                    <th>{{ __('ui.amount') }}</th>
                    <th>{{ __('ui.date') }}</th>
                </tr>
            </thead>
        </table>
    </div>

    @include('admin.projects.partials.quick-add')
@endsection


@section('js')
    <script src="{{ asset('libs/datatables@1.13.6/jquery.dataTables.min.js') }}"></script>
    <script src="{{ asset('libs/select2@4.1.0-rc.0/select2.min.js') }}"></script>

    <script>
        $('.select2').select2({
            width: '100%'
        });
        let table;

        function loadSummary(project_id) {
            $.get("{{ route('admin.project-reports.payments.report.summary') }}", {
                project_id
            }, function(res) {

                let html = '';
                res.forEach(item => {
                    html += `
                <div class="col-md-3">
                    <div class="card shadow-sm border-0 mb-3">
                        <div class="card-body text-center">
                            <h5>${item.currency.code}</h5>
                            <h3 class="text-success fw-bold">
                                ${Number(item.total).toLocaleString()}
                            </h3>
                        </div>
                    </div>
                </div>
            `;
                });

                $('#summaryRow').html(html);
            });
        }

        $('#btnLoad').click(function() {
            let project_id = $('#project_id').val();

            table.ajax.url("{{ route('admin.project-reports.payments.report.data') }}?project_id=" + project_id).load();

            loadSummary(project_id);
        });

        $(function() {
            table = $('#paymentsReportTable').DataTable({
                processing: true,
                serverSide: true,
                ajax: "{{ route('admin.project-reports.payments.report.data') }}?project_id=all",
                columns: [{
                        data: 'DT_RowIndex',
                        orderable: false,
                        searchable: false
                    },
                    {
                        data: 'project'
                    },
                    {
                        data: 'client'
                    },
                    {
                        data: 'employee'
                    },
                    {
                        data: 'amount'
                    },
                    {
                        data: 'payment_date'
                    },
                ]
            });

            loadSummary('all');
        });
    </script>
@endsection
