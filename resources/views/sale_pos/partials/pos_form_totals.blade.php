<!-- SALE SUMMARY CARD -->
<div class="pos-sale-summary-card pos_form_totals">
    <div class="pos-sale-summary-header">
        <i class="fa fa-receipt text-primary"></i> SALE SUMMARY
    </div>
    
    <div class="pos-sale-summary-grid">
        <!-- Left Side: Line-by-Line Breakdown -->
        <div class="pos-sale-summary-left">
            <div class="pos-summary-line">
                <span class="summary-line-label">Sub Total</span>
                <span class="summary-line-val price_total" id="summary_subtotal_display">৳ 0.00</span>
            </div>

            <div class="pos-summary-line">
                <span class="summary-line-label">
                    Shipping (+)
                    <i class="fas fa-edit text-primary cursor-pointer" title="@lang('sale.shipping')" data-toggle="modal" data-target="#posShippingModal"></i>
                </span>
                <span class="summary-line-val" id="summary_shipping_display">৳ 0.00</span>

                <input type="hidden" name="shipping_details" id="shipping_details" value="@if(empty($edit)){{''}}@else{{$transaction->shipping_details}}@endif" data-default="">
                <input type="hidden" name="shipping_address" id="shipping_address" value="@if(empty($edit)){{''}}@else{{$transaction->shipping_address}}@endif">
                <input type="hidden" name="shipping_status" id="shipping_status" value="@if(empty($edit)){{''}}@else{{$transaction->shipping_status}}@endif">
                <input type="hidden" name="delivered_to" id="delivered_to" value="@if(empty($edit)){{''}}@else{{$transaction->delivered_to}}@endif">
                <input type="hidden" name="delivery_person" id="delivery_person" value="@if(empty($edit)){{''}}@else{{$transaction->delivery_person}}@endif">
                <input type="hidden" name="shipping_charges" id="shipping_charges" value="@if(empty($edit)){{@num_format(0.00)}} @else{{@num_format($transaction->shipping_charges)}} @endif" data-default="0.00">
            </div>

            <div class="pos-summary-line" @if($pos_settings['disable_order_tax'] != 0) style="display: none;" @endif>
                <span class="summary-line-label">
                    Order Tax (+)
                    <i class="fas fa-edit text-primary cursor-pointer" title="@lang('sale.edit_order_tax')" data-toggle="modal" data-target="#posEditOrderTaxModal" id="pos-edit-tax"></i>
                </span>
                <span class="summary-line-val" id="order_tax">৳ 0.00</span>

                <input type="hidden" name="tax_rate_id" id="tax_rate_id" value="@if(empty($edit)) {{$business_details->default_sales_tax}} @else {{$transaction->tax_id}} @endif" data-default="{{$business_details->default_sales_tax}}">
                <input type="hidden" name="tax_calculation_amount" id="tax_calculation_amount" value="@if(empty($edit)) {{@num_format($business_details->tax_calculation_amount)}} @else {{@num_format($transaction->tax?->amount)}} @endif" data-default="{{$business_details->tax_calculation_amount}}">
            </div>

            <div class="pos-summary-line deduction-line">
                <span class="summary-line-label">
                    Dealer Discount (-)
                    <i class="fas fa-edit text-primary cursor-pointer" id="pos-edit-discount" title="@lang('sale.edit_discount')" data-toggle="modal" data-target="#posEditDiscountModal"></i>
                </span>
                <span class="summary-line-val deduction-val" id="total_discount">৳ 0.00 (৳)</span>

                <input type="hidden" name="discount_type" id="discount_type" value="@if((!empty($edit) && ($transaction->discount_type ?? '') == 'fixed') || (empty($edit) && ($business_details->default_sales_discount_type ?? '') == 'fixed')){{'fixed'}}@else{{'percentage'}}@endif">
                <input type="hidden" name="discount_amount" id="discount_amount" value="{{ empty($edit) ? @num_format($business_details->default_sales_discount ?? 0) : @num_format($transaction->discount_amount ?? 0) }}">
                <input type="hidden" name="rp_redeemed" id="rp_redeemed" value="@if(empty($edit)){{'0'}}@else{{$transaction->rp_redeemed}}@endif">
                <input type="hidden" name="rp_redeemed_amount" id="rp_redeemed_amount" value="@if(empty($edit)){{'0'}}@else {{$transaction->rp_redeemed_amount}} @endif">
            </div>

            <div class="pos-summary-line deduction-line">
                <span class="summary-line-label">
                    Company Discount (-)
                    <i class="fas fa-edit text-primary cursor-pointer" title="Edit Company Discount" data-toggle="modal" data-target="#posEditCompanyDiscountModal" id="pos-edit-company-discount"></i>
                </span>
                <span class="summary-line-val deduction-val" id="total_company_discount_display">৳ 0.00 (৳)</span>

                <input type="hidden" name="company_discount_type" id="company_discount_type" value="{{ empty($edit) ? 'fixed' : ($transaction->company_discount_type ?? 'fixed') }}">
                <input type="hidden" name="company_discount_value" id="company_discount_value" value="{{ empty($edit) ? 0 : @num_format($transaction->company_discount_value ?? 0) }}">
                <input type="hidden" name="company_discount_amount" id="company_discount_amount" value="{{ empty($edit) ? 0 : @num_format($transaction->company_discount_amount ?? 0) }}">
            </div>

            <div class="pos-summary-line deduction-line">
                <span class="summary-line-label">
                    Damage Amount (-)
                    <i class="fas fa-edit text-primary cursor-pointer" id="pos-edit-damage" title="Edit Damage Amount" data-toggle="modal" data-target="#posEditDamageModal"></i>
                </span>
                <span class="summary-line-val deduction-val" id="total_damage_display">৳ 0.00</span>
                <input type="hidden" name="products_damage_amount" id="products_damage_amount" value="{{ empty($edit) ? 0 : @num_format($transaction->products_damage_amount ?? 0) }}">
            </div>

            <div class="pos-summary-line deduction-line">
                <span class="summary-line-label">
                    Return Adjustment (-)
                    <i class="fas fa-edit text-primary cursor-pointer" id="pos-edit-return-adj" title="Edit Return Adjustment" data-toggle="modal" data-target="#posEditReturnModal"></i>
                </span>
                <span class="summary-line-val deduction-val" id="total_return_adjustment_display">৳ 0.00</span>
                <input type="hidden" name="return_adjustment_amount" id="return_adjustment_amount" value="{{ empty($edit) ? 0 : @num_format($transaction->return_adjustment_amount ?? 0) }}">
            </div>

            <div class="pos-summary-line">
                <span class="summary-line-label" style="color: #059669; font-weight: 700;">
                    Additional Income (+)
                    <i class="fas fa-edit text-success cursor-pointer" id="pos-edit-additional-income" title="Edit Additional Income (SR Extra Collection)" data-toggle="modal" data-target="#posEditAdditionalIncomeModal"></i>
                </span>
                <span class="summary-line-val" id="total_additional_income_display" style="color: #059669; font-weight: 800;">৳ 0.00</span>
                <input type="hidden" name="additional_income_amount" id="additional_income_amount" value="{{ empty($edit) ? 0 : @num_format($transaction->additional_income_amount ?? 0) }}" data-default="0">
                <input type="hidden" name="additional_income_note" id="additional_income_note" value="{{ empty($edit) ? '' : ($transaction->additional_income_note ?? '') }}" data-default="">
            </div>
        </div>

        <!-- Right Side: Net Payable Badge & Settlement -->
        <div class="pos-sale-summary-right">
            <!-- TOTAL PAYABLE Card -->
            <div class="pos-summary-payable-card">
                <span class="payable-title">TOTAL PAYABLE</span>
                <span class="payable-amount" id="summary_total_payable">৳ 0.00</span>
            </div>

            <!-- Settlement breakdown -->
            <div class="pos-summary-settlement">
                <div class="settlement-row">
                    <span class="settlement-label">Paid Amount</span>
                    <span class="settlement-val text-success" id="summary_paid_amount">৳ 0.00</span>
                </div>
                <div class="settlement-row">
                    <span class="settlement-label">Due Amount</span>
                    <span class="settlement-val" id="summary_due_amount" style="color: #dc2626; font-weight: 800;">৳ 0.00</span>
                </div>
            </div>
        </div>
    </div>

    <!-- Hidden standard inputs for module compatibility -->
    <input type="hidden" class="total_quantity" value="0">
    <input type="hidden" class="total_items_count" value="0">
    <input type="hidden" class="total_return_quantity" value="0">
    <input type="hidden" class="total_sold_quantity" value="0">
    <input type="hidden" id="shipping_charges_amount" value="0.00">

    @if(in_array('types_of_service', $enabled_modules))
        <input type="hidden" name="packing_charge_text" id="packing_charge_text" value="0">
    @endif
    @if(!empty($pos_settings['amount_rounding_method']) && $pos_settings['amount_rounding_method'] > 0)
        <input type="hidden" name="round_off_amount" id="round_off_amount" value=0>
    @endif
</div>

@if(!empty($edit))
<script>
    (function() {
        try {
            var pd = {!! json_encode((float)($transaction->products_damage_amount ?? 0)) !!};
            var ai_amt = {!! json_encode((float)($transaction->additional_income_amount ?? 0)) !!};
            var ai_note = {!! json_encode($transaction->additional_income_note ?? '') !!};
            var d_val = {!! json_encode((float)($transaction->discount_amount ?? 0)) !!};
            var d_type = {!! json_encode($transaction->discount_type ?? 'fixed') !!};
            var cd_val = {!! json_encode((float)($transaction->company_discount_value ?? 0)) !!};
            var cd_type = {!! json_encode($transaction->company_discount_type ?? 'fixed') !!};
            var cd_amt = {!! json_encode((float)($transaction->company_discount_amount ?? 0)) !!};

            function setPosFields() {
                var pdEl = document.getElementById('products_damage_amount');
                if (pdEl) { pdEl.value = pd; }
                var aiEl = document.getElementById('additional_income_amount');
                if (aiEl) { aiEl.value = ai_amt; }
                var aiNoteEl = document.getElementById('additional_income_note');
                if (aiNoteEl) { aiNoteEl.value = ai_note; }
                var dValEl = document.getElementById('discount_amount');
                if (dValEl) { dValEl.value = d_val; }
                var dTypeEl = document.getElementById('discount_type');
                if (dTypeEl) { dTypeEl.value = d_type; }
                var cdTypeEl = document.getElementById('company_discount_type');
                if (cdTypeEl) { cdTypeEl.value = cd_type; }
                var cdValEl = document.getElementById('company_discount_value');
                if (cdValEl) { cdValEl.value = cd_val; }
                var cdAmtEl = document.getElementById('company_discount_amount');
                if (cdAmtEl) { cdAmtEl.value = cd_amt; }
                if (typeof pos_total_row === 'function') {
                    try { pos_total_row(); } catch (e) {}
                }
            }

            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', setPosFields);
            } else {
                setPosFields();
            }
        } catch (e) {}
    })();
</script>
@endif