@extends('layouts.app')

@section('title', __('lang_v1.product_damages'))

@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="box box-primary">
            <div class="box-header with-border">
                <h3 class="box-title">{{ __('lang_v1.product_damages') }}</h3>
                @if(auth()->user()->can('product_damage.create'))
                <div class="box-tools pull-right">
                    <a href="{{ route('product-damage.create') }}" class="btn btn-primary">
                        <i class="fa fa-plus"></i> {{ __('lang_v1.add') }}
                    </a>
                </div>
                @endif
            </div>
            <div class="box-body">
                <div class="row">
                    <div class="col-md-3">
                        <div class="form-group">
                            <label>{{ __('lang_v1.filter_by_status') }}</label>
                            <select id="status_filter" class="form-control">
                                <option value="">{{ __('lang_v1.all') }}</option>
                                <option value="pending">{{ __('lang_v1.pending') }}</option>
                                <option value="approved">{{ __('lang_v1.approved') }}</option>
                                <option value="rejected">{{ __('lang_v1.rejected') }}</option>
                            </select>
                        </div>
                    </div>
                </div>

                <table id="product_damages_table" class="table table-striped table-hover">
                    <thead>
                        <tr>
                            <th>{{ __('lang_v1.damage_no') }}</th>
                            <th>{{ __('lang_v1.date') }}</th>
                            <th>{{ __('lang_v1.product_name') }}</th>
                            <th>{{ __('lang_v1.variation') }}</th>
                            <th>{{ __('lang_v1.location') }}</th>
                            <th>{{ __('lang_v1.quantity') }}</th>
                            <th>{{ __('lang_v1.damage_cost') }}</th>
                            <th>{{ __('lang_v1.reason') }}</th>
                            <th>{{ __('lang_v1.status') }}</th>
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
var table;
$(document).ready(function() {
    table = $('#product_damages_table').DataTable({
        processing: true,
        serverSide: true,
        ajax: {
            url: "{{ route('product-damage.index') }}",
            data: function(d) {
                d.status = $('#status_filter').val();
            }
        },
        columns: [
            {data: 'damage_no', name: 'damage_no'},
            {data: 'created_at', name: 'created_at'},
            {data: 'product_name', name: 'product_name'},
            {data: 'variation_name', name: 'variation_name'},
            {data: 'location_name', name: 'location_name'},
            {data: 'quantity', name: 'quantity'},
            {data: 'total_cost', name: 'total_cost'},
            {data: 'reason_name', name: 'reason_name'},
            {data: 'status_badge', name: 'status'},
            {data: 'created_by_user_name', name: 'created_by_user_name'},
            {data: 'action', name: 'action', orderable: false, searchable: false},
        ],
        order: [[1, 'desc']],
        pageLength: 25
    });

    $('#status_filter').on('change', function() {
        table.draw();
    });
});
</script>
@endsection
