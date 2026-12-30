@extends('layouts.app')
@section('title', __('dealership.add_claim'))

@section('content')
<section class="content-header">
    <h1 class="tw-text-xl md:tw-text-3xl tw-font-bold tw-text-black">@lang('dealership.add_claim')
        <small class="tw-text-sm md:tw-text-base tw-text-gray-700 tw-font-semibold">Submit Company Claim for Damaged, Broken or Expired Products</small>
    </h1>
</section>

<section class="content">
    {!! Form::open(['url' => action([\App\Http\Controllers\DealershipController::class, 'claimsStore']), 'method' => 'POST', 'id' => 'claim_add_form']) !!}
    @component('components.widget', ['class' => 'box-primary'])
        <div class="row">
            <div class="col-md-3">
                <div class="form-group">
                    {!! Form::label('company_id', 'Company:*') !!}
                    {!! Form::select('company_id', $companies, null, ['class' => 'form-control select2', 'required', 'placeholder' => 'Select Company', 'style' => 'width: 100%;']) !!}
                </div>
            </div>
            <div class="col-md-3">
                <div class="form-group">
                    {!! Form::label('claim_type', 'Claim Type:*') !!}
                    {!! Form::select('claim_type', [
                        'damage' => 'Product Damage',
                        'expiry' => 'Expired Item',
                        'breakage' => 'Broken / Leaking Item',
                        'company_return' => 'Stock Return to Company',
                        'special_rebate' => 'Special Trade Rebate / Claim'
                    ], 'damage', ['class' => 'form-control select2', 'required', 'style' => 'width: 100%;']) !!}
                </div>
            </div>
            <div class="col-md-3">
                <div class="form-group">
                    {!! Form::label('dsr_user_id', 'Associated DSR:') !!}
                    {!! Form::select('dsr_user_id', $dsrs, null, ['class' => 'form-control select2', 'placeholder' => 'Select DSR', 'style' => 'width: 100%;']) !!}
                </div>
            </div>
            <div class="col-md-3">
                <div class="form-group">
                    {!! Form::label('contact_id', 'Retailer / Source Customer:') !!}
                    {!! Form::select('contact_id', $customers, null, ['class' => 'form-control select2', 'placeholder' => 'Optional Customer', 'style' => 'width: 100%;']) !!}
                </div>
            </div>
        </div>

        <div class="row">
            <div class="col-md-4">
                <div class="form-group">
                    {!! Form::label('claim_date', 'Claim Date:*') !!}
                    {!! Form::date('claim_date', date('Y-m-d'), ['class' => 'form-control', 'required']) !!}
                </div>
            </div>
            <div class="col-md-8">
                <div class="form-group">
                    {!! Form::label('notes', 'Claim Notes / Reason / Batch Details:') !!}
                    {!! Form::text('notes', null, ['class' => 'form-control', 'placeholder' => 'e.g. Broken cartons received during company shipment or retailer return']) !!}
                </div>
            </div>
        </div>

        <hr>
        <h4 class="text-primary font-bold"><i class="fa fa-list"></i> Claimed Items / Products</h4>

        <div class="table-responsive">
            <table class="table table-bordered table-striped" id="claim_items_table">
                <thead>
                    <tr class="bg-gray">
                        <th style="width: 40%;">Product</th>
                        <th style="width: 15%;">Quantity</th>
                        <th style="width: 20%;">DP Rate / Cost (৳)</th>
                        <th style="width: 20%;">Reason</th>
                        <th style="width: 5%;"><i class="fa fa-trash"></i></th>
                    </tr>
                </thead>
                <tbody id="claim_rows_body">
                    <tr>
                        <td>
                            {!! Form::select('lines[0][product_id]', $products, null, ['class' => 'form-control select2', 'required', 'placeholder' => 'Select Product', 'style' => 'width: 100%;']) !!}
                        </td>
                        <td>
                            <input type="number" step="0.01" name="lines[0][quantity]" class="form-control" placeholder="Qty" required>
                        </td>
                        <td>
                            <input type="number" step="0.01" name="lines[0][unit_price]" class="form-control" placeholder="Rate (Auto if empty)">
                        </td>
                        <td>
                            <input type="text" name="lines[0][reason]" class="form-control" placeholder="Reason (e.g. Expired)">
                        </td>
                        <td>
                            <button type="button" class="btn btn-xs btn-danger remove_row"><i class="fa fa-times"></i></button>
                        </td>
                    </tr>
                </tbody>
            </table>
            <button type="button" class="btn btn-sm btn-info" id="add_more_item_btn"><i class="fa fa-plus"></i> Add Another Item</button>
        </div>

        <hr>
        <div class="text-right">
            <button type="submit" class="btn btn-primary btn-lg"><i class="fa fa-paper-plane"></i> Submit Company Claim</button>
            <a href="{{ action([\App\Http\Controllers\DealershipController::class, 'claimsIndex']) }}" class="btn btn-default btn-lg">Cancel</a>
        </div>
    @endcomponent
    {!! Form::close() !!}
</section>
@endsection

@section('javascript')
<script type="text/javascript">
    $(document).ready(function(){
        var row_idx = 1;
        $('#add_more_item_btn').click(function(){
            var html = '<tr>' +
                '<td><select name="lines[' + row_idx + '][product_id]" class="form-control select2" required style="width:100%;">' +
                '@foreach($products as $pid => $pname)<option value="{{ $pid }}">{{ addslashes($pname) }}</option>@endforeach' +
                '</select></td>' +
                '<td><input type="number" step="0.01" name="lines[' + row_idx + '][quantity]" class="form-control" placeholder="Qty" required></td>' +
                '<td><input type="number" step="0.01" name="lines[' + row_idx + '][unit_price]" class="form-control" placeholder="Rate (Auto if empty)"></td>' +
                '<td><input type="text" name="lines[' + row_idx + '][reason]" class="form-control" placeholder="Reason"></td>' +
                '<td><button type="button" class="btn btn-xs btn-danger remove_row"><i class="fa fa-times"></i></button></td>' +
                '</tr>';
            $('#claim_rows_body').append(html);
            $('#claim_rows_body tr:last .select2').select2();
            row_idx++;
        });

        $(document).on('click', '.remove_row', function(){
            if($('#claim_rows_body tr').length > 1){
                $(this).closest('tr').remove();
            } else {
                toastr.warning('At least one item is required in claim.');
            }
        });
    });
</script>
@endsection
