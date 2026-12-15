@extends('layouts.admin.base')

@section('title', 'Audit Logs')
@section('css')
<link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css">
<link rel="stylesheet" href="https://cdn.datatables.net/buttons/2.4.1/css/buttons.bootstrap5.min.css">
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
@endsection

@section('content')
<div class="card rounded-4 border-0 shadow">
    <div class="card-header">
        <h4 class="card-title">Audit Logs</h4>
    </div>
    <div class="card-body">
        <div class="row g-3 mb-4">
            <div class="col-md-3">
                <label class="form-label">🧑 User</label>
                <select id="user_filter" class="form-select select2">
                    <option value="">All Users</option>
                    @foreach ($users as $user)
                        <option value="{{ $user->id }}">{{ $user->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label">🧾 Model</label>
                <select id="model_filter" class="form-select">
                    <option value="">All Models</option>
                    <option value="exchange">Exchange</option>
                    <option value="account">Account</option>
                    <option value="remittance">Remittance</option>
                    <option value="transaction">Transaction</option>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label">📅 Date</label>
                <input type="text" data-shamsi-date inputmode="numeric" autocomplete="off" dir="ltr" placeholder="1405/01/01" id="date_filter" class="form-control">
            </div>
        </div>
        <table class="table table-bordered w-100" id="auditTable">
            <thead>
                <tr>
                    <th>#</th>
                    <th>User</th>
                    <th>Model</th>
                    <th>Event</th>
                    <th>Description</th>
                    <th>Data</th>
                    <th>Time</th>
                </tr>
            </thead>
        </table>
    </div>
</div>

<!-- Modal -->
<div class="modal fade" id="propertiesModal" tabindex="-1" aria-labelledby="propertiesModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-scrollable">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="propertiesModalLabel">Log Properties</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        <pre id="propertiesContent" class="bg-light p-3 rounded text-break" style="white-space: pre-wrap;"></pre>
      </div>
    </div>
  </div>
</div>
@endsection

@section('js')
<script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script>
    $('.select2').select2();

    let table = $('#auditTable').DataTable({
        processing: true,
        serverSide: true,
        responsive: true,
        ajax: {
            url: '{{ route('admin.audit.data') }}',
            data: function(d) {
                d.user_id = $('#user_filter').val();
                d.model = $('#model_filter').val();
                d.date = $('#date_filter').val();
            }
        },
        columns: [
            { data: 'DT_RowIndex', name: 'DT_RowIndex', orderable: false, searchable: false },
            { data: 'user', name: 'user' },
            { data: 'log_name', name: 'log_name' },
            { data: 'event', name: 'event' },
            { data: 'description', name: 'description' },
            {
                data: 'properties',
                name: 'properties',
                render: function(data, type, row) {
                    const id = row.id;
                    const props = JSON.stringify(data, null, 2).replace(/</g, '&lt;').replace(/>/g, '&gt;');
                    return `<button class="btn btn-sm btn-primary view-properties" data-id="${id}" data-properties='${props}'>View</button>`;
                },
                orderable: false,
                searchable: false
            },
            { data: 'time', name: 'created_at' },
        ]
    });

    $('#user_filter, #model_filter, #date_filter').on('change', function () {
        table.ajax.reload();
    });

    $(document).on('click', '.view-properties', function () {
        const props = $(this).data('properties');
        $('#propertiesContent').text(props);
        $('#propertiesModal').modal('show');
    });
</script>
@endsection
