@extends('layouts.app')

@section('title', __('lang_v1.product_returns'))

@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="box box-primary">
            <div class="box-header with-border">
                <h3 class="box-title">{{ __('lang_v1.product_returns') }}</h3>
                @if(auth()->user()->can('product_return.create'))
                <div class="box-tools pull-right">
                    <a href="{{ route('product-return.create') }}" class="btn btn-primary">
                        <i class="fa fa-plus"></i> {{ __('lang_v1.add') }}
                    </a>
                </div>
                @endif
            </div>
            <div class="box-body">
                <table id="product_returns_table" class="table table-striped table-hover">
                    <thead>
                        <tr>
                            <th>{{ __('lang_v1.return_no') }}</th>
                            <th>{{ __('lang_v1.date') }}</th>
                            <th>{{ __('lang_v1.product_name') }}</th>
                            <th>{{ __('lang_v1.variation') }}</th>
                            <th>{{ __('lang_v1.location') }}</th>
                            <th>{{ __('lang_v1.invoice_no') }}</th>
                            <th>{{ __('lang_v1.quantity') }}</th>
                            <th>{{ __('lang_v1.total_return_value') }}</th>
                            <th>{{ __('lang_v1.created_by') }}</th>
                            <th>{{ __('lang_v1.action') }}</th>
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
$(document).ready(function() {
    $('#product_returns_table').DataTable({
        processing: true,
        serverSide: true,
        ajax: "{{ route('product-return.index') }}",
        columns: [
            {data: 'return_no', name: 'return_no'},
            {data: 'created_at', name: 'created_at'},
            {data: 'product_name', name: 'product_name'},
            {data: 'variation_name', name: 'variation_name'},
            {data: 'location_name', name: 'location_name'},
            {data: 'invoice_no', name: 'invoice_no'},
            {data: 'quantity', name: 'quantity'},
            {data: 'total_cost', name: 'total_cost'},
            {data: 'created_by_user_name', name: 'created_by_user_name'},
            {data: 'action', name: 'action', orderable: false, searchable: false},
        ],
        order: [[1, 'desc']],
        pageLength: 25
    });
});
</script>
@endsection
