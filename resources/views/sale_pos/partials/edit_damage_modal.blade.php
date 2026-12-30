<!-- Edit Products Damage Modal -->
<div class="modal fade" tabindex="-1" role="dialog" id="posEditDamageModal">
    <div class="modal-dialog modal-sm" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                <h4 class="modal-title"><i class="fa fa-exclamation-triangle text-danger"></i> Damage Amount</h4>
            </div>
            <div class="modal-body">
                <div class="form-group">
                    <label for="products_damage_amount_modal">Damage Amount (৳):*</label>
                    <div class="input-group">
                        <span class="input-group-addon">
                            <i class="fa fa-money-bill text-danger"></i>
                        </span>
                        <input type="text" class="form-control input_number" id="products_damage_amount_modal" value="{{ empty($products_damage_amount) ? (empty($edit) ? 0 : @num_format($transaction->products_damage_amount ?? 0)) : @num_format($products_damage_amount) }}" placeholder="0.00">
                    </div>
                </div>
                <div class="well well-sm" style="margin-bottom: 0; background: #fff7ed; border: 1px solid #fed7aa; border-radius: 6px;">
                    <div style="font-size: 11px; color: #c2410c; font-weight: 600;">Note:</div>
                    <div style="font-size: 11.5px; color: #9a3412;">This damage amount will be deducted from the total payable amount.</div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-primary" id="posEditDamageModalUpdate">@lang('messages.update')</button>
                <button type="button" class="btn btn-default" data-dismiss="modal">@lang('messages.cancel')</button>
            </div>
        </div>
    </div>
</div>
