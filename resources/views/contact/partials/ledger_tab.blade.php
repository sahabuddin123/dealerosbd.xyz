@php
    $transaction_types = [];
    if(in_array($contact->type, ['both', 'supplier'])){
        $transaction_types['purchase'] = __('lang_v1.purchase');
        $transaction_types['purchase_return'] = __('lang_v1.purchase_return');
    }

    if(in_array($contact->type, ['both', 'customer'])){
        $transaction_types['sell'] = __('sale.sale');
        $transaction_types['sell_return'] = __('lang_v1.sell_return');
    }

    $transaction_types['opening_balance'] = __('lang_v1.opening_balance');
@endphp

<div class="row">
    <div class="col-md-12">
        <div class="ledger-filter-toolbar" style="display: flex; flex-wrap: wrap; align-items: flex-end; justify-content: space-between; gap: 12px; margin-bottom: 18px; padding: 12px 15px; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px;">
            <div style="flex: 1 1 200px; min-width: 170px;">
                <label style="font-size: 12px; font-weight: 600; margin-bottom: 4px; display: block; color: #475569;">@lang('report.date_range'):</label>
                {!! Form::text('ledger_date_range', null, ['placeholder' => __('lang_v1.select_a_date_range'), 'class' => 'form-control input-sm', 'id' => 'ledger_date_range', 'readonly', 'style' => 'border-radius: 6px; height: 34px;']); !!}
            </div>
            
            <div style="flex: 1 1 240px; min-width: 220px;">
                <label style="font-size: 12px; font-weight: 600; margin-bottom: 4px; display: block; color: #475569;">@lang('lang_v1.ledger_format'):</label>
                <div class="btn-group btn-group-sm" data-toggle="buttons" style="display: flex; height: 34px;">
                    <label class="btn btn-default active" style="flex: 1; border-radius: 6px 0 0 6px; display: flex; align-items: center; justify-content: center;">
                        <input type="radio" name="ledger_format" value="format_1" checked> @lang('lang_v1.format_1')
                    </label>
                    <label class="btn btn-default" style="flex: 1; display: flex; align-items: center; justify-content: center;">
                        <input type="radio" name="ledger_format" value="format_2"> @lang('lang_v1.format_2')
                    </label>
                    <label class="btn btn-default" style="flex: 1; display: flex; align-items: center; justify-content: center;">
                        <input type="radio" name="ledger_format" value="format_3"> @lang('lang_v1.format_3')
                    </label>
                    <label class="btn btn-default" style="flex: 1; border-radius: 0 6px 6px 0; display: flex; align-items: center; justify-content: center;">
                        <input type="radio" name="ledger_format" value="format_4"> @lang('lang_v1.format_4')
                    </label>
                </div>
            </div>

            <div style="flex: 1 1 200px; min-width: 170px;">
                <label style="font-size: 12px; font-weight: 600; margin-bottom: 4px; display: block; color: #475569;">@lang('purchase.business_location'):</label>
                {!! Form::select('ledger_location', $business_locations, null , ['class' => 'form-control select2 input-sm', 'id' => 'ledger_location', 'style' => 'width: 100%; border-radius: 6px; height: 34px;']); !!}
            </div>

            <div style="display: flex; align-items: center; gap: 8px; margin-top: auto;">
                <button type="button" class="btn btn-sm btn-primary" id="toolbar_print_ledger" title="Print Statement" style="border-radius: 6px; font-weight: 600; height: 34px; padding: 0 14px; display: inline-flex; align-items: center; gap: 6px;">
                    <i class="fas fa-print"></i> Print
                </button>
                <button data-href="{{action([\App\Http\Controllers\ContactController::class, 'getLedger'])}}?contact_id={{$contact->id}}&action=pdf" class="btn btn-sm btn-default" id="print_ledger_pdf" title="Export PDF" style="border-radius: 6px; font-weight: 600; height: 34px; padding: 0 14px; display: inline-flex; align-items: center; gap: 6px;">
                    <i class="fas fa-file-pdf text-danger"></i> PDF
                </button>
                <button type="button" class="btn btn-sm btn-default" id="send_ledger" title="Send Email" style="border-radius: 6px; font-weight: 600; height: 34px; padding: 0 14px; display: inline-flex; align-items: center; gap: 6px;">
                    <i class="fas fa-envelope text-primary"></i> Email
                </button>
            </div>
        </div>
    </div>
    <div id="contact_ledger_div" class="col-md-12"></div>
</div>