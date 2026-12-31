<!-- Edit Additional Income (SR Extra Collection) Modal -->
<div class="modal fade" tabindex="-1" role="dialog" id="posEditAdditionalIncomeModal">
    <div class="modal-dialog modal-sm" role="document">
        <div class="modal-content">
            <div class="modal-header" style="background: #ecfdf5; border-bottom: 1px solid #a7f3d0;">
                <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                <h4 class="modal-title" style="color: #065f46; font-weight: 800;">
                    <i class="fa fa-plus-circle text-success"></i> Additional Income (+)
                </h4>
            </div>
            <div class="modal-body">
                <div class="form-group">
                    <label for="additional_income_amount_modal">Additional Income / SR Extra (৳):*</label>
                    <div class="input-group">
                        <span class="input-group-addon" style="background: #ecfdf5; border-color: #a7f3d0;">
                            <i class="fa fa-money-bill-wave text-success"></i>
                        </span>
                        <input type="text" class="form-control input_number" id="additional_income_amount_modal" value="{{ empty($additional_income_amount) ? (empty($edit) ? 0 : @num_format($transaction->additional_income_amount ?? 0)) : @num_format($additional_income_amount) }}" placeholder="0.00">
                    </div>
                </div>
                <div class="form-group">
                    <label for="additional_income_note_modal">Reason / Note (Optional):</label>
                    <input type="text" class="form-control" id="additional_income_note_modal" value="{{ empty($additional_income_note) ? (empty($edit) ? '' : ($transaction->additional_income_note ?? '')) : $additional_income_note }}" placeholder="e.g. SR extra collection from market" maxlength="250">
                </div>
                <div class="well well-sm" style="margin-bottom: 0; background: #f0fdf4; border: 1px solid #bbf7d0; border-radius: 6px;">
                    <div style="font-size: 11px; color: #166534; font-weight: 700;">Note:</div>
                    <div style="font-size: 11.5px; color: #15803d;">This extra amount received from market/SR will be <strong>added (+)</strong> to Total Payable and recorded as Additional Income in Profit &amp; Loss and Accounting.</div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-success" id="posEditAdditionalIncomeModalUpdate" style="font-weight: 700;">@lang('messages.update')</button>
                <button type="button" class="btn btn-default" data-dismiss="modal">@lang('messages.cancel')</button>
            </div>
        </div>
    </div>
</div>
