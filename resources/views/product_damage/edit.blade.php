@extends('layouts.app')

@section('title', __('lang_v1.edit_product_damage'))

@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="box box-primary">
            <div class="box-header with-border">
                <h3 class="box-title">{{ __('lang_v1.edit_product_damage') }}</h3>
            </div>

            <form action="{{ route('product-damage.update', $damage->id) }}" method="POST" class="form-horizontal">
                @csrf
                @method('PUT')

                <div class="box-body">
                    <div class="form-group">
                        <label class="col-sm-3 control-label">{{ __('lang_v1.damage_no') }}</label>
                        <div class="col-sm-9">
                            <input type="text" class="form-control" value="{{ $damage->damage_no }}" readonly>
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="col-sm-3 control-label">{{ __('lang_v1.product') }}</label>
                        <div class="col-sm-9">
                            <input type="text" class="form-control" value="{{ $damage->product->name }}" readonly>
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="col-sm-3 control-label">{{ __('lang_v1.source_type') }}</label>
                        <div class="col-sm-9">
                            <input type="text" class="form-control" value="{{ ucfirst($damage->source_type) }}" readonly>
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="col-sm-3 control-label">{{ __('lang_v1.quantity_damaged') }} *</label>
                        <div class="col-sm-9">
                            <input type="number" name="quantity" class="form-control" value="{{ $damage->quantity }}" step="0.01" min="0.01" required>
                            @error('quantity') <span class="help-block">{{ $message }}</span> @enderror
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="col-sm-3 control-label">{{ __('lang_v1.reason') }}</label>
                        <div class="col-sm-9">
                            <select name="reason_id" class="form-control">
                                <option value="">{{ __('lang_v1.select') }}</option>
                                @foreach($reasons as $reason)
                                <option value="{{ $reason->id }}" @if($damage->reason_id === $reason->id) selected @endif>{{ $reason->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="col-sm-3 control-label">{{ __('lang_v1.custom_reason') }}</label>
                        <div class="col-sm-9">
                            <input type="text" name="custom_reason" class="form-control" value="{{ $damage->custom_reason }}" maxlength="1000">
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="col-sm-3 control-label">{{ __('lang_v1.remarks') }}</label>
                        <div class="col-sm-9">
                            <textarea name="remarks" class="form-control" rows="3">{{ $damage->remarks }}</textarea>
                        </div>
                    </div>

                    @if(auth()->user()->can('product_damage.approve'))
                    <div class="form-group">
                        <label class="col-sm-3 control-label">{{ __('lang_v1.status') }}</label>
                        <div class="col-sm-9">
                            <select name="status" class="form-control">
                                <option value="pending" @if($damage->status === 'pending') selected @endif>{{ __('lang_v1.pending') }}</option>
                                <option value="approved" @if($damage->status === 'approved') selected @endif>{{ __('lang_v1.approved') }}</option>
                                <option value="rejected" @if($damage->status === 'rejected') selected @endif>{{ __('lang_v1.rejected') }}</option>
                            </select>
                        </div>
                    </div>
                    @endif
                </div>

                <div class="box-footer">
                    <a href="{{ route('product-damage.index') }}" class="btn btn-default">{{ __('lang_v1.cancel') }}</a>
                    <button type="submit" class="btn btn-primary pull-right">{{ __('lang_v1.update') }}</button>
                </div>
            </form>
        </div>
    </div>
</div>

@endsection
