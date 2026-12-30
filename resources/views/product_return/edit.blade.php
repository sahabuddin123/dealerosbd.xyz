@extends('layouts.app')

@section('title', __('lang_v1.edit_product_return'))

@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="box box-primary">
            <div class="box-header with-border">
                <h3 class="box-title">{{ __('lang_v1.edit_product_return') }}</h3>
            </div>

            <form action="{{ route('product-return.update', $return->id) }}" method="POST" class="form-horizontal">
                @csrf
                @method('PUT')

                <div class="box-body">
                    <div class="form-group">
                        <label class="col-sm-3 control-label">{{ __('lang_v1.return_no') }}</label>
                        <div class="col-sm-9">
                            <input type="text" class="form-control" value="{{ $return->return_no }}" readonly>
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="col-sm-3 control-label">{{ __('lang_v1.invoice') }}</label>
                        <div class="col-sm-9">
                            <input type="text" class="form-control" value="{{ $return->invoice->invoice_no }}" readonly>
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="col-sm-3 control-label">{{ __('lang_v1.product') }}</label>
                        <div class="col-sm-9">
                            <input type="text" class="form-control" value="{{ $return->product->name }}" readonly>
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="col-sm-3 control-label">{{ __('lang_v1.sold_quantity') }}</label>
                        <div class="col-sm-9">
                            <input type="number" class="form-control" value="{{ $return->sell_line->quantity }}" readonly>
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="col-sm-3 control-label">{{ __('lang_v1.quantity_to_return') }} *</label>
                        <div class="col-sm-9">
                            <input type="number" name="quantity" class="form-control" value="{{ $return->quantity }}" step="0.01" min="0.01" required>
                            @error('quantity') <span class="help-block">{{ $message }}</span> @enderror
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="col-sm-3 control-label">{{ __('lang_v1.remarks') }}</label>
                        <div class="col-sm-9">
                            <textarea name="remarks" class="form-control" rows="3">{{ $return->remarks }}</textarea>
                        </div>
                    </div>
                </div>

                <div class="box-footer">
                    <a href="{{ route('product-return.index') }}" class="btn btn-default">{{ __('lang_v1.cancel') }}</a>
                    <button type="submit" class="btn btn-primary pull-right">{{ __('lang_v1.update') }}</button>
                </div>
            </form>
        </div>
    </div>
</div>

@endsection
