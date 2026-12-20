@extends('layouts.admin.base')

@section('title', 'Project Expense Report')

@section('css')
    <link rel="stylesheet" href="{{ asset('libs/datatables@1.13.6/dataTables.bootstrap5.min.css') }}">
    <link rel="stylesheet" href="{{ asset('libs/select2@4.1.0-rc.0/select2.min.css') }}" />

    <style>
        .summary-card {
            border-radius: 14px;
            padding: 18px;
            background: #ffffff;
            border: 1px solid #e4e4e4;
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
            color: #3498db;
        }

        .summary-label {
            font-size: 0.9rem;
            font-weight: 500;
            color: #666;
        }
    </style>
@endsection

@section('content')

    <!-- PAGE HEADER -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h4 class="fw-bold mb-0">{{ __('ui.project_expense_report') }}</h4>
        <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#quickExpenseModal">
            <i class="bi bi-plus-lg"></i> {{ __('ui.add_expense') }}
        </button>
    </div>

    <!-- FILTERS -->
    <div class="card mb-4 p-3">
        <div class="row g-3">

            <div class="col-md-4">
                <label class="fw-semibold mb-1">{{ __('ui.project') }}</label>
                <select id="filter_project" class="select2 form-select">
                    <option value="all">{{ __('ui.all_projects') }}</option>
                    @foreach ($projects as $p)
                        <option value="{{ $p->id }}">[{{ $p->code }}] {{ $p->name }}</option>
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

    <!-- SUMMARY CARDS -->
    <div class="row g-3 mb-4" id="summaryContainer">
        <!-- summary cards loaded via AJAX -->
    </div>

    <!-- DATA TABLE -->
    <div class="card p-3">
        <table class="table-striped table" id="reportTable">
            <thead>
                <tr>
                    <th>#</th>
                    <th>{{ __('ui.project') }}</th>
                    <th>{{ __('ui.date') }}</th>
                    <th>{{ __('ui.amount') }}</th>
                    <th>{{ __('ui.description') }}</th>
                    <th>{{ __('ui.paid_from') }}</th>
                </tr>
            </thead>
        </table>
    </div>

    @include('admin.projects.partials.quick-add')
@endsection


@section('js')
    <script src="{{ asset('libs/datatables@1.13.6/jquery.dataTables.min.js') }}"></script>
    <script src="{{ asset('libs/datatables@1.13.6/dataTables.bootstrap5.min.js') }}"></script>
    <script src="{{ asset('libs/select2@4.1.0-rc.0/select2.min.js') }}"></script>
    <script>
        $(function() {

            $('.select2').select2({
                width: '100%'
            });
            // ==============================
            // INITIALIZE DATATABLE
            // ==============================
            let reportTable = $('#reportTable').DataTable({
                processing: true,
                serverSide: true,
                searching: false,
                ajax: {
                    url: "{{ route('admin.project-reports.expenses.report.data') }}",
                    data: function(d) {
                        d.project_id = $('#filter_project').val();
                    }
                },
                columns: [{
                        data: 'DT_RowIndex',
                        orderable: false,
                        searchable: false
                    },
                    {
                        data: 'project'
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
                ]
            });


            // ==============================
            // LOAD SUMMARY CARDS
            // ==============================
            function loadSummary() {
                $('#summaryContainer').html(
                    '<div class="col-12 text-center py-3 text-muted">Loading...</div>'
                );

                $.get("{{ route('admin.project-reports.expenses.report.summary') }}", {
                    project_id: $('#filter_project').val()
                }).done(function(res) {

                    if (res.length === 0) {
                        $('#summaryContainer').html(
                            '<div class="col-12 text-center text-muted">No expenses found.</div>'
                        );
                        return;
                    }

                    let html = '';
                    res.forEach(item => {
                        html += `
                    <div class="col-md-3">
                        <div class="summary-card">
                            <div class="summary-label">${item.currency.code} Total</div>
                            <div class="summary-value">${Number(item.total).toLocaleString()}</div>
                        </div>
                    </div>
                `;
                    });

                    $('#summaryContainer').html(html);

                });
            }


            // LOAD summary + table on initial load
            loadSummary();

            // ==============================
            // FILTER BUTTON
            // ==============================
            $('#btnLoad').on('click', function() {
                reportTable.ajax.reload();
                loadSummary();
            });

        });
    </script>
@endsection
