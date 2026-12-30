@extends('layouts.app')

@section('title', __('lang_v1.product_return_report'))

@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="box box-primary">
            <div class="box-header with-border">
                <h3 class="box-title">{{ __('lang_v1.product_return_report') }}</h3>
            </div>
            <div class="box-body">
                <div class="row margin-bottom">
                    <div class="col-md-2">
                        <div class="form-group">
                            <label>{{ __('lang_v1.date_from') }}</label>
                            <input type="date" id="date_from" class="form-control">
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="form-group">
                            <label>{{ __('lang_v1.date_to') }}</label>
                            <input type="date" id="date_to" class="form-control">
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="form-group">
                            <label>{{ __('lang_v1.location') }}</label>
                            <select id="location_id" class="form-control">
                                <option value="">{{ __('lang_v1.all') }}</option>
                                @foreach($locations as $location)
                                <option value="{{ $location->id }}">{{ $location->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="form-group">
                            <label>{{ __('lang_v1.product') }}</label>
                            <select id="product_id" class="form-control">
                                <option value="">{{ __('lang_v1.all') }}</option>
                                @foreach($products as $product)
                                <option value="{{ $product->id }}">{{ $product->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="form-group">
                            <label>{{ __('lang_v1.user') }}</label>
                            <select id="user_id" class="form-control">
                                <option value="">{{ __('lang_v1.all') }}</option>
                                @foreach($users as $user)
                                <option value="{{ $user->id }}">{{ $user->full_name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <label>&nbsp;</label>
                        <button class="btn btn-primary btn-block" onclick="table.draw()">{{ __('lang_v1.filter') }}</button>
                    </div>
                </div>

                <table id="return_report_table" class="table table-striped table-hover">
                    <thead>
                        <tr>
                            <th>{{ __('lang_v1.return_no') }}</th>
                            <th>{{ __('lang_v1.date') }}</th>
                            <th>{{ __('lang_v1.product_name') }}</th>
                            <th>{{ __('lang_v1.quantity') }}</th>
                            <th>{{ __('lang_v1.return_value') }}</th>
                            <th>{{ __('lang_v1.invoice_no') }}</th>
                            <th>{{ __('lang_v1.created_by') }}</th>
                        </tr>
                    </thead>
                </table>
            </div>
        </div>
    </div>
</div>

@endsection

@section('javascript')
<script>
var table;
$(document).ready(function() {
    table = $('#return_report_table').DataTable({
        processing: true,
        serverSide: true,
        ajax: {
            url: "{{ route('reports/product-return-report') }}",
            data: function(d) {
                d.date_from = $('#date_from').val();
                d.date_to = $('#date_to').val();
                d.location_id = $('#location_id').val();
                d.product_id = $('#product_id').val();
                d.user_id = $('#user_id').val();
            }
        },
        columns: [
            {data: 'return_no', name: 'return_no'},
            {data: 'created_at', name: 'created_at'},
            {data: 'product_name', name: 'product_name'},
            {data: 'quantity', name: 'quantity'},
            {data: 'total_cost', name: 'total_cost'},
            {data: 'invoice_no', name: 'invoice_no'},
            {data: 'created_by_user_name', name: 'created_by_user_name'},
        ],
        order: [[1, 'desc']],
        pageLength: 25
    });
});
</script>
@endsection
