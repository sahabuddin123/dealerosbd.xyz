@extends('layouts.app')
@section('title', 'Damage Recoverables')

@section('content')
<section class="content-header no-print">
    <div class="row mb-3">
        <div class="col-md-8">
            <h1 class="tw-text-2xl tw-font-bold">Damage Recoverables</h1>
            <p class="tw-text-sm tw-text-gray-600">Manage recoverable damage records with rich filters, exports and responsive data views.</p>
        </div>
        <div class="col-md-4 text-end">
            <a href="{{ route('damage-recoverables.index') }}" class="btn btn-outline-secondary me-2">Dashboard</a>
            <a href="{{ route('damage-recoverables.reports') }}" class="btn btn-primary">Reports</a>
        </div>
    </div>
</section>

<section class="content">
    <div class="card shadow-sm rounded-3 border-0">
        <div class="card-body">
            <div class="row gx-3 gy-3 mb-4">
                <div class="col-lg-2 col-md-4">
                    <label class="form-label">Date From</label>
                    <input type="date" id="filter_date_from" class="form-control" aria-label="Filter date from" />
                </div>
                <div class="col-lg-2 col-md-4">
                    <label class="form-label">Date To</label>
                    <input type="date" id="filter_date_to" class="form-control" aria-label="Filter date to" />
                </div>
                <div class="col-lg-2 col-md-4">
                    <label class="form-label">Customer</label>
                    <select id="filter_customer" class="form-select" aria-label="Filter by customer">
                        <option value="">All customers</option>
                        @foreach($customers as $customer)
                            <option value="{{ $customer->id }}">{{ $customer->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-lg-2 col-md-4">
                    <label class="form-label">Status</label>
                    <select id="filter_status" class="form-select" aria-label="Filter by status">
                        <option value="">All statuses</option>
                        @foreach($statuses as $statusKey => $statusLabel)
                            <option value="{{ $statusKey }}">{{ $statusLabel }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-lg-2 col-md-4">
                    <label class="form-label">Created By</label>
                    <select id="filter_created_by" class="form-select" aria-label="Filter by created by">
                        <option value="">All users</option>
                        @foreach($users as $user)
                            <option value="{{ $user->id }}">{{ trim($user->first_name . ' ' . $user->last_name) }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-lg-2 col-md-4 d-flex align-items-end">
                    <button id="filter_clear" class="btn btn-outline-secondary w-100">Clear Filters</button>
                </div>
            </div>

            <div class="row mb-4">
                <div class="col-md-3 col-sm-6 mb-3">
                    <div class="card shadow-sm rounded-3 h-100 p-3 border-0">
                        <div class="card-body">
                            <small class="text-muted">Total Recoverable</small>
                            <h3 class="mt-2">{{ number_format($stats['total_recoverable_amount'], 2) }}</h3>
                        </div>
                    </div>
                </div>
                <div class="col-md-3 col-sm-6 mb-3">
                    <div class="card shadow-sm rounded-3 h-100 p-3 border-0">
                        <div class="card-body">
                            <small class="text-muted">Pending Recoverable</small>
                            <h3 class="mt-2">{{ $stats['pending_recoverable'] }}</h3>
                        </div>
                    </div>
                </div>
                <div class="col-md-3 col-sm-6 mb-3">
                    <div class="card shadow-sm rounded-3 h-100 p-3 border-0">
                        <div class="card-body">
                            <small class="text-muted">Adjusted</small>
                            <h3 class="mt-2">{{ $stats['fully_adjusted'] }}</h3>
                        </div>
                    </div>
                </div>
                <div class="col-md-3 col-sm-6 mb-3">
                    <div class="card shadow-sm rounded-3 h-100 p-3 border-0">
                        <div class="card-body">
                            <small class="text-muted">Remaining</small>
                            <h3 class="mt-2">{{ number_format($stats['remaining_recoverable'], 2) }}</h3>
                        </div>
                    </div>
                </div>
            </div>

            <div class="table-responsive">
                <table id="damage-recoverables-table" class="table table-hover table-bordered table-striped align-middle" style="width:100%; min-width: 1100px;">
                    <thead class="table-light position-sticky top-0 z-10">
                        <tr>
                            <th>Date</th>
                            <th>Invoice No</th>
                            <th>Customer</th>
                            <th class="text-end">Damage Amount</th>
                            <th class="text-end">Adjusted Amount</th>
                            <th class="text-end">Remaining Amount</th>
                            <th>Status</th>
                            <th>Days Pending</th>
                            <th>Created By</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                </table>
            </div>
        </div>
    </div>
</section>
@endsection

@section('javascript')
<script>
$(function () {
    var table = $('#damage-recoverables-table').DataTable({
        processing: true,
        serverSide: true,
        responsive: true,
        scrollX: true,
        ajax: {
            url: '{{ route("damage-recoverables.data") }}',
            data: function (d) {
                d.date_from = $('#filter_date_from').val();
                d.date_to = $('#filter_date_to').val();
                d.customer_id = $('#filter_customer').val();
                d.status = $('#filter_status').val();
                d.created_by = $('#filter_created_by').val();
            }
        },
        order: [[0, 'desc']],
        columns: [
            { data: 'date', name: 'created_at' },
            { data: 'invoice_no', name: 'invoice_no' },
            { data: 'customer', name: 'customer' },
            { data: 'damage_amount', name: 'damage_amount', className: 'text-end' },
            { data: 'adjusted_amount', name: 'adjusted_amount', className: 'text-end' },
            { data: 'remaining_amount', name: 'remaining_amount', className: 'text-end' },
            { data: 'status', name: 'status' },
            { data: 'days_pending', name: 'days_pending' },
            { data: 'created_by', name: 'created_by' },
            { data: 'actions', name: 'actions', orderable: false, searchable: false }
        ],
        dom: "<'row mb-3'<'col-sm-12 col-md-6'l><'col-sm-12 col-md-6 text-end'B>>" +
             "<'row mb-3'<'col-sm-12'tr>>" +
             "<'row'<'col-sm-12 col-md-5'i><'col-sm-12 col-md-7'p>>",
        buttons: [
            { extend: 'excelHtml5', className: 'btn btn-sm btn-outline-primary', text: 'Excel' },
            { extend: 'csvHtml5', className: 'btn btn-sm btn-outline-primary', text: 'CSV' },
            { extend: 'pdfHtml5', className: 'btn btn-sm btn-outline-primary', text: 'PDF' },
            { extend: 'print', className: 'btn btn-sm btn-outline-primary', text: 'Print' },
            { extend: 'colvis', className: 'btn btn-sm btn-outline-secondary', text: 'Columns' }
        ],
        columnDefs: [
            { targets: [3,4,5], className: 'text-end' },
            { targets: [0,1,2,6,7,8,9], className: 'text-start' }
        ],
        language: {
            searchPlaceholder: 'Search recoverables...'
        },
        drawCallback: function () {
            $('#damage-recoverables-table').closest('.table-responsive').css('overflow', 'auto');
        }
    });

    $('#filter_date_from, #filter_date_to, #filter_customer, #filter_status, #filter_created_by').on('change', function () {
        table.draw();
    });

    $('#filter_clear').on('click', function () {
        $('#filter_date_from').val('');
        $('#filter_date_to').val('');
        $('#filter_customer').val('');
        $('#filter_status').val('');
        $('#filter_created_by').val('');
        table.search('').columns().search('').draw();
    });
});
</script>
@endsection
