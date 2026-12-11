@extends('layouts.admin.base')

@section('title', 'Project Materials Report')

@section('css')
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" />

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
        <h4 class="fw-bold mb-0">{{ __('ui.project_materials_report') }}</h4>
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
    <div class="row g-3 mb-4" id="summaryContainer"></div>

    <!-- DATA TABLE -->
    <div class="card p-3">
        <table class="table-striped table" id="materialsTable">
            <thead>
                <tr>
                    <th>#</th>
                    <th>{{ __('ui.project') }}</th>
                    <th>{{ __('ui.material') }}</th>
                    <th>{{ __('ui.qty') }}</th>
                    <th>{{ __('ui.unit_price') }}</th>
                    <th>{{ __('ui.total') }}</th>
                </tr>
            </thead>
        </table>
    </div>

@endsection

@section('js')
    <script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

    <script>
        $(function() {

            $('.select2').select2({
                width: '100%'
            });
            // DATATABLE
            let table = $('#materialsTable').DataTable({
                processing: true,
                serverSide: true,
                searching: false,
                ajax: {
                    url: "{{ route('admin.project-reports.materials.report.data') }}",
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
                        data: 'material_name'
                    },
                    {
                        data: 'qty'
                    },
                    {
                        data: 'unit_price'
                    },
                    {
                        data: 'total_cost'
                    }
                ]
            });

            // LOAD SUMMARY
            function loadSummary() {
                $('#summaryContainer').html(
                    '<div class="col-12 text-center py-3 text-muted">Loading...</div>'
                );

                $.get("{{ route('admin.project-reports.materials.report.summary') }}", {
                    project_id: $('#filter_project').val()
                }).done(function(res) {

                    if (res.length === 0) {
                        $('#summaryContainer').html(
                            '<div class="col-12 text-center text-muted">No materials recorded.</div>'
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

            loadSummary();

            $('#btnLoad').on('click', function() {
                table.ajax.reload();
                loadSummary();
            });

        });
    </script>
@endsection
