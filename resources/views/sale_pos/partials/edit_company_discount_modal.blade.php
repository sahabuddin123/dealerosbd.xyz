<!-- Edit Company Discount Modal -->
<div class="modal fade" tabindex="-1" role="dialog" id="posEditCompanyDiscountModal">
    <div class="modal-dialog modal-sm" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                <h4 class="modal-title"><i class="fa fa-percent text-primary"></i> Company Discount</h4>
            </div>
            <div class="modal-body">
                <div class="form-group">
                    <label for="company_discount_type_modal">Discount Type:*</label>
                    <select class="form-control" id="company_discount_type_modal">
                        <option value="fixed" @if(!empty($company_discount_type) && $company_discount_type == 'fixed') selected @endif>Fixed Amount (৳)</option>
                        <option value="percentage" @if(!empty($company_discount_type) && $company_discount_type == 'percentage') selected @endif>Percentage (%)</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="company_discount_value_modal">Discount Value:*</label>
                    <input type="text" class="form-control input_number" id="company_discount_value_modal" value="{{ empty($company_discount_value) ? 0 : @num_format($company_discount_value) }}">
                </div>
                <div class="well well-sm" style="margin-bottom: 0; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 6px;">
                    <div style="font-size: 11px; color: #64748b; font-weight: 600;">Calculated Discount:</div>
                    <div style="font-size: 16px; font-weight: 800; color: #2563eb;" id="company_discount_calculated_preview">0.00</div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-primary" id="posEditCompanyDiscountModalUpdate">@lang('messages.update')</button>
                <button type="button" class="btn btn-default" data-dismiss="modal">@lang('messages.cancel')</button>
            </div>
        </div>
    </div>
</div>
