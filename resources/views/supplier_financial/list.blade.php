@extends('layouts.app')
@section('title', 'Supplier Financial Ledger')

@section('content')
<section class="content-header no-print">
    <div class="row mb-3 align-items-center">
        <div class="col-md-8">
            <h1 class="tw-text-2xl tw-font-bold">Supplier Financial Ledger</h1>
            <p class="tw-text-sm tw-text-gray-600">Review transactions, balances, and statuses in a searchable grid.</p>
        </div>
        <div class="col-md-4 text-end">
            <a href="{{ route('supplier-financial.index') }}" class="btn btn-outline-secondary me-2">Dashboard</a>
            <a href="{{ route('supplier-financial.reports') }}" class="btn btn-default">Reports</a>
            <a href="{{ route('supplier-financial.export-excel') }}" class="btn btn-success">Export</a>
        </div>
    </div>
</section>

<section class="content">
    <div class="card shadow-sm border-0">
        <div class="card-body">
            <div class="row gx-3 gy-3 mb-4">
                <div class="col-md-3">
                    <label class="form-label">Supplier</label>
                    <select id="filter_supplier" class="form-control">
                        <option value="">All suppliers</option>
                        @foreach($suppliers as $supplier)
                            <option value="{{ $supplier->id }}">{{ $supplier->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label">Type</label>
                    <select id="filter_type" class="form-control">
                        <option value="">All</option>
                        <option value="debit">Debit</option>
                        <option value="credit">Credit</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label">Status</label>
                    <select id="filter_status" class="form-control">
                        <option value="">All</option>
                        <option value="pending">Pending</option>
                        <option value="partial">Partial</option>
                        <option value="adjusted">Adjusted</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label">From</label>
                    <input type="date" id="filter_from_date" class="form-control" />
                </div>
                <div class="col-md-2">
                    <label class="form-label">To</label>
                    <input type="date" id="filter_to_date" class="form-control" />
                </div>
                <div class="col-md-1">
                    <button id="filter_clear" class="btn btn-default btn-block">Clear</button>
                </div>
            </div>

            <div class="table-responsive">
                <table id="supplier-financial-table" class="table table-bordered table-hover">
                    <thead>
                        <tr>
                            <th>Reference</th>
                            <th>Supplier</th>
                            <th>Type</th>
                            <th>Sub Type</th>
                            <th>Amount</th>
                            <th>Balance</th>
                            <th>Status</th>
                            <th>Operation Date</th>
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
    var table = $('#supplier-financial-table').DataTable({
        processing: true,
        serverSide: true,
        ajax: {
            url: '{{ route("supplier-financial.data") }}',
            data: function (d) {
                d.supplier_id = $('#filter_supplier').val();
                d.type = $('#filter_type').val();
                d.status = $('#filter_status').val();
                d.from_date = $('#filter_from_date').val();
                d.to_date = $('#filter_to_date').val();
            }
        },
        columns: [
            { data: 'reference_no', name: 'reference_no' },
            { data: 'supplier', name: 'supplier' },
            { data: 'type', name: 'type' },
            { data: 'sub_type', name: 'sub_type' },
            { data: 'amount', name: 'amount' },
            { data: 'balance', name: 'balance' },
            { data: 'status', name: 'status' },
            { data: 'operation_date', name: 'operation_date' },
            { data: 'actions', name: 'actions', orderable: false, searchable: false }
        ],
        dom: "<'row mb-3'<'col-sm-12 col-md-6'l><'col-sm-12 col-md-6 text-end'B>>" + "<'row mb-3'<'col-sm-12'tr>>" + "<'row'<'col-sm-12 col-md-5'i><'col-sm-12 col-md-7'p>>",
        buttons: [
            { extend: 'excelHtml5', className: 'btn btn-sm btn-outline-primary', text: 'Excel' },
            { extend: 'csvHtml5', className: 'btn btn-sm btn-outline-primary', text: 'CSV' },
            { extend: 'print', className: 'btn btn-sm btn-outline-primary', text: 'Print' }
        ]
    });

    $('#filter_supplier, #filter_type, #filter_status, #filter_from_date, #filter_to_date').on('change', function () {
        table.draw();
    });

    $('#filter_clear').on('click', function () {
        $('#filter_supplier').val('');
        $('#filter_type').val('');
        $('#filter_status').val('');
        $('#filter_from_date').val('');
        $('#filter_to_date').val('');
        table.draw();
    });
});
</script>
@endsection
