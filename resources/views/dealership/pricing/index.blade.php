@extends('layouts.app')
@section('title', __('dealership.price_manager'))

@section('content')
<section class="content-header">
    <h1 class="tw-text-xl md:tw-text-3xl tw-font-bold tw-text-black">@lang('dealership.price_manager')
        <small class="tw-text-sm md:tw-text-base tw-text-gray-700 tw-font-semibold">Manage MRP (Retail), DP (Dealer Cost) & TP (Trade Price) across all Companies</small>
    </h1>
</section>

<section class="content">
    <!-- Filter box -->
    <div class="box box-solid">
        <div class="box-body">
            {!! Form::open(['url' => action([\App\Http\Controllers\DealershipController::class, 'priceManagerIndex']), 'method' => 'GET']) !!}
            <div class="row">
                <div class="col-md-4">
                    <div class="form-group">
                        {!! Form::label('company_id', 'Company:') !!}
                        {!! Form::select('company_id', $companies, $company_id, ['class' => 'form-control select2', 'style' => 'width: 100%;']) !!}
                    </div>
                </div>
                <div class="col-md-5">
                    <div class="form-group">
                        {!! Form::label('search', 'Search Product / SKU:') !!}
                        {!! Form::text('search', $search ?? '', ['class' => 'form-control', 'placeholder' => 'Enter product name, SKU or barcode...']) !!}
                    </div>
                </div>
                <div class="col-md-3">
                    <label>&nbsp;</label><br>
                    <button type="submit" class="btn btn-primary"><i class="fa fa-filter"></i> Filter</button>
                    <a href="{{ action([\App\Http\Controllers\DealershipController::class, 'priceManagerIndex']) }}" class="btn btn-default">Reset</a>
                </div>
            </div>
            {!! Form::close() !!}
        </div>
    </div>

    {!! Form::open(['url' => action([\App\Http\Controllers\DealershipController::class, 'priceManagerUpdate']), 'method' => 'POST']) !!}
    @component('components.widget', ['class' => 'box-primary', 'title' => 'Multi-Tier Price Grid'])
        @slot('tool')
            <div class="box-tools">
                <button type="submit" class="btn btn-success"><i class="fa fa-save"></i> Save All Price Updates</button>
            </div>
        @endslot

        <div class="table-responsive">
            <table class="table table-bordered table-striped" style="width: 100%;">
                <thead>
                    <tr class="bg-gray">
                        <th style="width: 25%;">Product / Item Name</th>
                        <th>SKU</th>
                        <th>Company</th>
                        <th>Brand</th>
                        <th style="width: 15%; background: #e3f2fd;">
                            <strong>DP (Dealer Cost)</strong><br>
                            <small class="text-muted">Purchase Rate</small>
                        </th>
                        <th style="width: 15%; background: #e8f5e9;">
                            <strong>TP (Trade Price)</strong><br>
                            <small class="text-muted">Wholesale / Retailer Rate</small>
                        </th>
                        <th style="width: 15%; background: #fff3e0;">
                            <strong>MRP (Max Retail)</strong><br>
                            <small class="text-muted">Printed Retail Rate</small>
                        </th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($products as $prod)
                        <tr>
                            <td>
                                <strong>{{ $prod->product_name }}</strong>
                                @if($prod->variation_name != 'DUMMY')
                                    <span class="text-muted">({{ $prod->variation_name }})</span>
                                @endif
                            </td>
                            <td><code>{{ $prod->sku }}</code></td>
                            <td><span class="label label-primary">{{ $prod->company_name ?? 'N/A' }}</span></td>
                            <td>{{ $prod->brand_name ?? '-' }}</td>
                            <td style="background: #e3f2fd;">
                                <div class="input-group">
                                    <span class="input-group-addon">৳</span>
                                    <input type="number" step="0.01" name="prices[{{ $prod->variation_id }}][dp]" 
                                        value="{{ $prod->dp > 0 ? $prod->dp : $prod->default_purchase_price }}" 
                                        class="form-control input-sm text-bold text-primary">
                                </div>
                            </td>
                            <td style="background: #e8f5e9;">
                                <div class="input-group">
                                    <span class="input-group-addon">৳</span>
                                    <input type="number" step="0.01" name="prices[{{ $prod->variation_id }}][tp]" 
                                        value="{{ $prod->tp > 0 ? $prod->tp : $prod->sell_price_inc_tax }}" 
                                        class="form-control input-sm text-bold text-success">
                                </div>
                            </td>
                            <td style="background: #fff3e0;">
                                <div class="input-group">
                                    <span class="input-group-addon">৳</span>
                                    <input type="number" step="0.01" name="prices[{{ $prod->variation_id }}][mrp]" 
                                        value="{{ $prod->mrp > 0 ? $prod->mrp : $prod->sell_price_inc_tax }}" 
                                        class="form-control input-sm text-bold text-danger">
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center text-muted">No products found. Adjust your search filters.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="row">
            <div class="col-md-6">
                {{ $products->appends(request()->query())->links() }}
            </div>
            <div class="col-md-6 text-right" style="padding-top: 20px;">
                <button type="submit" class="btn btn-lg btn-success"><i class="fa fa-save"></i> Save All Price Updates</button>
            </div>
        </div>
    @endcomponent
    {!! Form::close() !!}
</section>
@endsection
