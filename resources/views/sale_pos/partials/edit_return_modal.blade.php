<!-- Edit Return Adjustment Modal -->
<div class="modal fade" tabindex="-1" role="dialog" id="posEditReturnModal">
    <div class="modal-dialog modal-sm" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                <h4 class="modal-title"><i class="fa fa-undo text-warning"></i> Return Adjustment</h4>
            </div>
            <div class="modal-body">
                <div class="form-group">
                    <label for="return_adjustment_amount_modal">Return Adjustment (৳):*</label>
                    <div class="input-group">
                        <span class="input-group-addon">
                            <i class="fa fa-undo text-warning"></i>
                        </span>
                        <input type="text" class="form-control input_number" id="return_adjustment_amount_modal" value="{{ empty($return_adjustment_amount) ? (empty($edit) ? 0 : @num_format($transaction->return_adjustment_amount ?? 0)) : @num_format($return_adjustment_amount) }}" placeholder="0.00">
                    </div>
                </div>
                <div class="well well-sm" style="margin-bottom: 0; background: #fefce8; border: 1px solid #fef08a; border-radius: 6px;">
                    <div style="font-size: 11px; color: #854d0e; font-weight: 600;">Note:</div>
                    <div style="font-size: 11.5px; color: #713f12;">Return adjustments from previous returns or credit notes will be deducted from the payable total.</div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-primary" id="posEditReturnModalUpdate">@lang('messages.update')</button>
                <button type="button" class="btn btn-default" data-dismiss="modal">@lang('messages.cancel')</button>
            </div>
        </div>
    </div>
</div>
