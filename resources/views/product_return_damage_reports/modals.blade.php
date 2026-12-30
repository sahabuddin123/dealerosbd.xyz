<!-- Product Return Modal -->
<div class="modal fade" id="product_return_modal" tabindex="-1" role="dialog" aria-labelledby="productReturnLabel" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="productReturnLabel">{{ __('lang_v1.product_return') }}</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <form id="product_return_form">
                    <input type="hidden" id="return_invoice_id" name="invoice_id">
                    <input type="hidden" id="return_sell_line_id" name="sell_line_id">

                    <div class="form-group">
                        <label>{{ __('lang_v1.product_name') }}</label>
                        <input type="text" class="form-control" id="return_product_name" readonly>
                    </div>

                    <div class="form-group">
                        <label>{{ __('lang_v1.variation') }}</label>
                        <input type="text" class="form-control" id="return_variation_name" readonly>
                    </div>

                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>{{ __('lang_v1.sold_qty') }}</label>
                                <input type="number" class="form-control" id="return_sold_qty" readonly>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>{{ __('lang_v1.already_returned') }}</label>
                                <input type="number" class="form-control" id="return_already_returned" readonly>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>{{ __('lang_v1.already_damaged') }}</label>
                                <input type="number" class="form-control" id="return_already_damaged" readonly>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>{{ __('lang_v1.available_qty') }}</label>
                                <input type="number" class="form-control" id="return_available_qty" readonly>
                            </div>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="return_quantity">{{ __('lang_v1.return_qty') }} *</label>
                        <input type="number" class="form-control" id="return_quantity" name="quantity" required step="0.01" min="0">
                        <small class="form-text text-muted">{{ __('lang_v1.enter_return_quantity') }}</small>
                    </div>

                    <div class="form-group">
                        <label for="return_remarks">{{ __('lang_v1.remarks') }}</label>
                        <textarea class="form-control" id="return_remarks" name="remarks" rows="3"></textarea>
                    </div>

                    @csrf
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">{{ __('lang_v1.close') }}</button>
                <button type="button" class="btn btn-primary" id="return_submit_btn">{{ __('lang_v1.save') }}</button>
            </div>
        </div>
    </div>
</div>

<!-- Product Damage Modal -->
<div class="modal fade" id="product_damage_modal" tabindex="-1" role="dialog" aria-labelledby="productDamageLabel" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="productDamageLabel">{{ __('lang_v1.product_damage') }}</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <form id="product_damage_form">
                    <input type="hidden" id="damage_invoice_id" name="invoice_id">
                    <input type="hidden" id="damage_sell_line_id" name="sell_line_id">
                    <input type="hidden" id="damage_product_id" name="product_id">
                    <input type="hidden" id="damage_variation_id" name="variation_id">

                    <div class="form-group">
                        <label>{{ __('lang_v1.product_name') }}</label>
                        <input type="text" class="form-control" id="damage_product_name" readonly>
                    </div>

                    <div class="form-group">
                        <label>{{ __('lang_v1.variation') }}</label>
                        <input type="text" class="form-control" id="damage_variation_name" readonly>
                    </div>

                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>{{ __('lang_v1.sold_qty') }}</label>
                                <input type="number" class="form-control" id="damage_sold_qty" readonly>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>{{ __('lang_v1.already_returned') }}</label>
                                <input type="number" class="form-control" id="damage_already_returned" readonly>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>{{ __('lang_v1.already_damaged') }}</label>
                                <input type="number" class="form-control" id="damage_already_damaged" readonly>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>{{ __('lang_v1.available_qty') }}</label>
                                <input type="number" class="form-control" id="damage_available_qty" readonly>
                            </div>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="damage_quantity">{{ __('lang_v1.damage_qty') }} *</label>
                        <input type="number" class="form-control" id="damage_quantity" name="quantity" required step="0.01" min="0">
                        <small class="form-text text-muted">{{ __('lang_v1.enter_damage_quantity') }}</small>
                    </div>

                    <div class="form-group">
                        <label for="damage_reason_id">{{ __('lang_v1.reason') }} *</label>
                        <select class="form-control" id="damage_reason_id" name="reason_id" required>
                            <option value="">{{ __('lang_v1.select_reason') }}</option>
                            @if(isset($damage_reasons))
                                @foreach($damage_reasons as $reason)
                                <option value="{{ $reason->id }}">{{ $reason->name }}</option>
                                @endforeach
                            @endif
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="damage_custom_reason">{{ __('lang_v1.custom_reason') }}</label>
                        <input type="text" class="form-control" id="damage_custom_reason" name="custom_reason">
                    </div>

                    <div class="form-group">
                        <label for="damage_remarks">{{ __('lang_v1.remarks') }}</label>
                        <textarea class="form-control" id="damage_remarks" name="remarks" rows="3"></textarea>
                    </div>

                    @csrf
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">{{ __('lang_v1.close') }}</button>
                <button type="button" class="btn btn-primary" id="damage_submit_btn">{{ __('lang_v1.save') }}</button>
            </div>
        </div>
    </div>
</div>
