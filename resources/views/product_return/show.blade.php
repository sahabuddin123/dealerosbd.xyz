@extends('layouts.app')

@section('title', __('lang_v1.product_return_details'))

@section('content')
<div class="row">
    <div class="col-md-8">
        <div class="box box-primary">
            <div class="box-header with-border">
                <h3 class="box-title">{{ __('lang_v1.product_return_details') }}</h3>
            </div>

            <div class="box-body">
                <div class="row">
                    <div class="col-md-6">
                        <p><strong>{{ __('lang_v1.return_no') }}:</strong> {{ $return->return_no }}</p>
                        <p><strong>{{ __('lang_v1.invoice_no') }}:</strong> {{ $return->invoice->invoice_no }}</p>
                        <p><strong>{{ __('lang_v1.product') }}:</strong> {{ $return->product->name }}</p>
                    </div>
                    <div class="col-md-6">
                        <p><strong>{{ __('lang_v1.quantity_returned') }}:</strong> {{ $return->quantity }}</p>
                        <p><strong>{{ __('lang_v1.unit_cost') }}:</strong> {{ $return->unit_cost }}</p>
                        <p><strong>{{ __('lang_v1.total_return_value') }}:</strong> {{ $return->total_cost }}</p>
                    </div>
                </div>

                <hr>

                @if($return->remarks)
                <p><strong>{{ __('lang_v1.remarks') }}:</strong> {{ $return->remarks }}</p>
                @endif

                <p><strong>{{ __('lang_v1.created_by') }}:</strong> {{ $return->created_by_user->full_name }}</p>
                <p><strong>{{ __('lang_v1.created_date') }}:</strong> {{ $return->created_at->format('Y-m-d H:i:s') }}</p>
            </div>

            <div class="box-footer">
                <a href="{{ route('product-return.index') }}" class="btn btn-default">{{ __('lang_v1.back') }}</a>
                @if(auth()->user()->can('product_return.edit'))
                <a href="{{ route('product-return.edit', $return->id) }}" class="btn btn-primary">{{ __('lang_v1.edit') }}</a>
                @endif
                @if(auth()->user()->can('product_return.delete'))
                <form method="POST" action="{{ route('product-return.destroy', $return->id) }}" style="display:inline;">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-danger" onclick="return confirm('{{ __('lang_v1.confirm_delete') }}')">{{ __('lang_v1.delete') }}</button>
                </form>
                @endif
            </div>
        </div>
    </div>
</div>

@endsection
