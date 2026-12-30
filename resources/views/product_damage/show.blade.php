@extends('layouts.app')

@section('title', __('lang_v1.product_damage_details'))

@section('content')
<div class="row">
    <div class="col-md-8">
        <div class="box box-primary">
            <div class="box-header with-border">
                <h3 class="box-title">{{ __('lang_v1.product_damage_details') }}</h3>
            </div>

            <div class="box-body">
                <div class="row">
                    <div class="col-md-6">
                        <p><strong>{{ __('lang_v1.damage_no') }}:</strong> {{ $damage->damage_no }}</p>
                        <p><strong>{{ __('lang_v1.product') }}:</strong> {{ $damage->product->name }}</p>
                        <p><strong>{{ __('lang_v1.quantity_damaged') }}:</strong> {{ $damage->quantity }}</p>
                        <p><strong>{{ __('lang_v1.unit_cost') }}:</strong> {{ $damage->unit_cost }}</p>
                    </div>
                    <div class="col-md-6">
                        <p><strong>{{ __('lang_v1.damage_cost') }}:</strong> {{ $damage->total_cost }}</p>
                        <p><strong>{{ __('lang_v1.source_type') }}:</strong> {{ ucfirst($damage->source_type) }}</p>
                        <p><strong>{{ __('lang_v1.reason') }}:</strong> {{ $damage->reason->name ?? $damage->custom_reason ?? '-' }}</p>
                        <p><strong>{{ __('lang_v1.status') }}:</strong> 
                            @if($damage->status === 'approved')
                                <span class="label label-success">{{ __('lang_v1.approved') }}</span>
                            @elseif($damage->status === 'pending')
                                <span class="label label-warning">{{ __('lang_v1.pending') }}</span>
                            @else
                                <span class="label label-danger">{{ __('lang_v1.rejected') }}</span>
                            @endif
                        </p>
                    </div>
                </div>

                <hr>

                @if($damage->remarks)
                <p><strong>{{ __('lang_v1.remarks') }}:</strong> {{ $damage->remarks }}</p>
                @endif

                <p><strong>{{ __('lang_v1.created_by') }}:</strong> {{ $damage->created_by_user->full_name }}</p>
                <p><strong>{{ __('lang_v1.created_date') }}:</strong> {{ $damage->created_at->format('Y-m-d H:i:s') }}</p>

                @if($damage->approved_by)
                <p><strong>{{ __('lang_v1.approved_by') }}:</strong> {{ $damage->approved_by_user->full_name }}</p>
                <p><strong>{{ __('lang_v1.approved_date') }}:</strong> {{ $damage->approved_at->format('Y-m-d H:i:s') }}</p>
                @endif
            </div>

            <div class="box-footer">
                <a href="{{ route('product-damage.index') }}" class="btn btn-default">{{ __('lang_v1.back') }}</a>
                @if(auth()->user()->can('product_damage.edit'))
                <a href="{{ route('product-damage.edit', $damage->id) }}" class="btn btn-primary">{{ __('lang_v1.edit') }}</a>
                @endif
                @if(auth()->user()->can('product_damage.approve') && $damage->status === 'pending')
                <form method="POST" action="{{ route('product-damage.approve', $damage->id) }}" style="display:inline;">
                    @csrf
                    <button type="submit" class="btn btn-success">{{ __('lang_v1.approve') }}</button>
                </form>
                <form method="POST" action="{{ route('product-damage.reject', $damage->id) }}" style="display:inline;">
                    @csrf
                    <button type="submit" class="btn btn-warning">{{ __('lang_v1.reject') }}</button>
                </form>
                @endif
                @if(auth()->user()->can('product_damage.delete'))
                <form method="POST" action="{{ route('product-damage.destroy', $damage->id) }}" style="display:inline;">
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
