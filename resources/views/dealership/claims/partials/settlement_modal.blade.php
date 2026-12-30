<div class="modal-dialog modal-lg" role="document" style="max-width: 900px; width: 95%;">
    <div class="modal-content" style="border-radius: 8px; overflow: hidden; box-shadow: 0 5px 25px rgba(0,0,0,0.15);">
        {!! Form::open(['url' => action([\App\Http\Controllers\DealershipController::class, 'claimsSettlementStore']), 'method' => 'post', 'id' => 'record_claim_settlement_form', 'files' => true]) !!}
        {!! Form::hidden('company_id', $company_id) !!}
        {!! Form::hidden('start_date', $start_date) !!}
        {!! Form::hidden('end_date', $end_date) !!}

        <div class="modal-header" style="background: linear-gradient(135deg, #0e2a5c 0%, #1e40af 100%); color: #ffffff; padding: 14px 20px;">
            <button type="button" class="close" data-dismiss="modal" aria-label="Close" style="color: #ffffff; opacity: 0.85;">
                <span aria-hidden="true">&times;</span>
            </button>
            <h4 class="modal-title" style="font-weight: 800; font-size: 16px;">
                <i class="fa fa-hand-holding-usd"></i> Record Principal Claim Settlement
            </h4>
            <div style="font-size: 11px; opacity: 0.9; margin-top: 3px;">
                <strong>Company:</strong> {{ $company->name }} ({{ $company->code ?? 'N/A' }}) | <strong>Period:</strong> {{ @format_date($start_date) }} ~ {{ @format_date($end_date) }}
            </div>
        </div>

        <div class="modal-body" style="padding: 18px 22px; background: #f8fafc;">
            <!-- Financial Position Strip -->
            <div class="row" style="margin-bottom: 16px;">
                <div class="col-md-3 col-xs-6">
                    <div style="background: #ffffff; border: 1px solid #cbd5e1; border-top: 3px solid #2563eb; border-radius: 6px; padding: 8px 10px; text-align: center;">
                        <span style="font-size: 9.5px; font-weight: 700; color: #64748b; text-transform: uppercase;">Total Claimable</span>
                        <div style="font-size: 14px; font-weight: 900; color: #0f172a; margin-top: 2px;">৳ {{ number_format($total_claimable, 2) }}</div>
                    </div>
                </div>
                <div class="col-md-3 col-xs-6">
                    <div style="background: #ffffff; border: 1px solid #cbd5e1; border-top: 3px solid #16a34a; border-radius: 6px; padding: 8px 10px; text-align: center;">
                        <span style="font-size: 9.5px; font-weight: 700; color: #64748b; text-transform: uppercase;">Confirmed Settled</span>
                        <div style="font-size: 14px; font-weight: 900; color: #16a34a; margin-top: 2px;">৳ {{ number_format($total_confirmed_settled, 2) }}</div>
                    </div>
                </div>
                <div class="col-md-3 col-xs-6">
                    <div style="background: #ffffff; border: 1px solid #cbd5e1; border-top: 3px solid #d97706; border-radius: 6px; padding: 8px 10px; text-align: center;">
                        <span style="font-size: 9.5px; font-weight: 700; color: #64748b; text-transform: uppercase;">Pending Replacements</span>
                        <div style="font-size: 14px; font-weight: 900; color: #d97706; margin-top: 2px;">৳ {{ number_format($total_pending_settled, 2) }}</div>
                    </div>
                </div>
                <div class="col-md-3 col-xs-6">
                    <div style="background: #ffffff; border: 1px solid #cbd5e1; border-top: 3px solid #dc2626; border-radius: 6px; padding: 8px 10px; text-align: center;">
                        <span style="font-size: 9.5px; font-weight: 700; color: #64748b; text-transform: uppercase;">Outstanding Receivable</span>
                        <div style="font-size: 14px; font-weight: 900; color: #dc2626; margin-top: 2px;" id="max_receivable_display">৳ {{ number_format($outstanding, 2) }}</div>
                    </div>
                </div>
            </div>

            <div class="row">
                <!-- Settlement Method -->
                <div class="col-md-6">
                    <div class="form-group">
                        {!! Form::label('settlement_method', 'Settlement Method:*') !!}
                        <div class="input-group">
                            <span class="input-group-addon"><i class="fa fa-money-check-alt"></i></span>
                            {!! Form::select('settlement_method', [
                                'cash' => 'Cash Received',
                                'bank_transfer' => 'Bank Transfer / Cheque',
                                'mobile_banking' => 'Mobile Banking (bKash / Nagad / Rocket)',
                                'credit_note' => 'Credit Note Issued by Principal',
                                'purchase_adjustment' => 'Purchase Bill Adjustment',
                                'product_replacement' => 'Product Replacement (Goods in Kind)',
                                'other' => 'Other Settlement Method'
                            ], 'bank_transfer', ['class' => 'form-control select2', 'required', 'style' => 'width: 100%;', 'id' => 'settlement_method_select']) !!}
                        </div>
                    </div>
                </div>

                <!-- Settlement Date -->
                <div class="col-md-6">
                    <div class="form-group">
                        {!! Form::label('settlement_date', 'Settlement / Document Date:*') !!}
                        <div class="input-group">
                            <span class="input-group-addon"><i class="fa fa-calendar"></i></span>
                            {!! Form::text('settlement_date', @format_date('now'), ['class' => 'form-control', 'required', 'id' => 'settlement_date_picker', 'readonly']) !!}
                        </div>
                    </div>
                </div>
            </div>

            <!-- ==================== METHOD-SPECIFIC FIELDS ==================== -->

            <!-- Bank Transfer Fields -->
            <div id="method_field_bank" class="method-specific-field">
                <div class="row">
                    <div class="col-md-6">
                        <div class="form-group">
                            {!! Form::label('bank_name', 'Bank Name:') !!}
                            {!! Form::text('bank_name', null, ['class' => 'form-control', 'placeholder' => 'e.g. Islami Bank, DBBL, City Bank']) !!}
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            {!! Form::label('cheque_number', 'Cheque / Transaction No:') !!}
                            {!! Form::text('cheque_number', null, ['class' => 'form-control', 'placeholder' => 'e.g. CHQ-9938102, TRX-884912']) !!}
                        </div>
                    </div>
                </div>
            </div>

            <!-- Mobile Banking Fields -->
            <div id="method_field_mobile" class="method-specific-field" style="display: none;">
                <div class="row">
                    <div class="col-md-6">
                        <div class="form-group">
                            {!! Form::label('provider', 'Mobile Banking Provider:') !!}
                            {!! Form::select('provider', ['bkash' => 'bKash', 'nagad' => 'Nagad', 'rocket' => 'Rocket (DBBL)', 'upay' => 'Upay', 'other' => 'Other MFS'], 'bkash', ['class' => 'form-control select2', 'style' => 'width: 100%;']) !!}
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            {!! Form::label('trx_id', 'Transaction ID (TrxID):') !!}
                            {!! Form::text('trx_id', null, ['class' => 'form-control', 'placeholder' => 'e.g. BL9930129X']) !!}
                        </div>
                    </div>
                </div>
            </div>

            <!-- Credit Note Fields -->
            <div id="method_field_credit_note" class="method-specific-field" style="display: none;">
                <div class="row">
                    <div class="col-md-4">
                        <div class="form-group">
                            {!! Form::label('credit_note_number', 'Credit Note Number:*') !!}
                            {!! Form::text('credit_note_number', null, ['class' => 'form-control', 'placeholder' => 'e.g. CN-2026-AUG-001']) !!}
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="form-group">
                            {!! Form::label('credit_note_date', 'Credit Note Date:') !!}
                            {!! Form::text('credit_note_date', @format_date('now'), ['class' => 'form-control custom_datepicker', 'readonly']) !!}
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="form-group">
                            {!! Form::label('expiry_date', 'CN Expiry Date (Optional):') !!}
                            {!! Form::text('expiry_date', null, ['class' => 'form-control custom_datepicker', 'placeholder' => 'yyyy-mm-dd', 'readonly']) !!}
                        </div>
                    </div>
                </div>
            </div>

            <!-- Purchase Adjustment Fields -->
            <div id="method_field_purchase_adjustment" class="method-specific-field" style="display: none;">
                <div class="row">
                    <div class="col-md-12">
                        <div class="form-group">
                            {!! Form::label('purchase_adj_ref', 'Purchase Invoice / Adjustment Reference:') !!}
                            {!! Form::text('reference_number', null, ['class' => 'form-control', 'placeholder' => 'e.g. PO-88392 Bill Deduction']) !!}
                        </div>
                    </div>
                </div>
            </div>

            <!-- Product Replacement Dynamic SKU Rows -->
            <div id="method_field_product_replacement" class="method-specific-field" style="display: none;">
                <div style="background: #ffffff; border: 1px solid #cbd5e1; border-radius: 6px; padding: 12px; margin-bottom: 14px;">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 8px;">
                        <strong style="font-size: 12px; color: #0e2a5c;"><i class="fa fa-boxes"></i> Replacement Products from Principal</strong>
                        <button type="button" class="btn btn-xs btn-primary" id="btn_add_replacement_row"><i class="fa fa-plus"></i> Add Item Row</button>
                    </div>

                    <div class="alert alert-warning" style="font-size: 11px; padding: 6px 10px; margin-bottom: 8px;">
                        <i class="fa fa-clock"></i> <strong>Lifecycle Note:</strong> Product replacements are initially marked as <strong>Pending Inventory Confirmation</strong>. They will reduce the outstanding receivable once confirmed.
                    </div>

                    <table class="table table-bordered table-condensed" id="replacement_items_table" style="font-size: 11.5px; margin-bottom: 0;">
                        <thead>
                            <tr style="background: #f1f5f9;">
                                <th style="width: 45%;">Product Description</th>
                                <th style="width: 20%; text-align: right;">Unit DP (৳)</th>
                                <th style="width: 15%; text-align: right;">Qty</th>
                                <th style="width: 15%; text-align: right;">Line Total (৳)</th>
                                <th style="width: 5%; text-align: center;"></th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr class="replacement-item-row">
                                <td>
                                    <select name="items[0][product_id]" class="form-control select2 replacement_product_select" style="width: 100%;">
                                        <option value="">-- Select Product --</option>
                                        @foreach($products as $prod)
                                            <option value="{{ $prod->product_id }}" data-dp="{{ $prod->dp_cost }}" data-variation-id="{{ $prod->variation_id }}">
                                                {{ $prod->product_name }} ({{ $prod->sku }}) - ৳{{ number_format($prod->dp_cost, 2) }}
                                            </option>
                                        @endforeach
                                    </select>
                                    <input type="hidden" name="items[0][variation_id]" class="row_variation_id">
                                </td>
                                <td>
                                    <input type="number" name="items[0][unit_price]" class="form-control text-right row_unit_price" step="0.01" value="0.00">
                                </td>
                                <td>
                                    <input type="number" name="items[0][quantity]" class="form-control text-right row_quantity" step="0.01" value="1.00">
                                </td>
                                <td>
                                    <input type="text" name="items[0][total_amount]" class="form-control text-right row_total_amount" readonly value="0.00">
                                </td>
                                <td class="text-center">
                                    <button type="button" class="btn btn-xs btn-danger btn_remove_row"><i class="fa fa-trash"></i></button>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Amount, Deposit Account & Reference -->
            <div class="row">
                <!-- Settlement Amount -->
                <div class="col-md-6">
                    <div class="form-group">
                        {!! Form::label('amount', 'Settlement Amount (৳):*') !!}
                        <div class="input-group">
                            <span class="input-group-addon"><strong>৳</strong></span>
                            {!! Form::number('amount', $outstanding > 0 ? $outstanding : 0, ['class' => 'form-control font-bold', 'required', 'step' => '0.01', 'min' => '0.01', 'max' => $outstanding, 'id' => 'settlement_amount_input', 'style' => 'font-size: 15px; color: #0e2a5c;']) !!}
                        </div>
                        <small class="text-muted" id="amount_help_text">Max allowed: ৳ {{ number_format($outstanding, 2) }}</small>
                    </div>
                </div>

                <!-- Payment Account -->
                <div class="col-md-6" id="account_field_wrap">
                    <div class="form-group">
                        {!! Form::label('payment_account_id', 'Deposit To Account:') !!}
                        <div class="input-group">
                            <span class="input-group-addon"><i class="fa fa-university"></i></span>
                            {!! Form::select('payment_account_id', $accounts, null, ['class' => 'form-control select2', 'placeholder' => 'None / Direct Adjustment', 'style' => 'width: 100%;']) !!}
                        </div>
                    </div>
                </div>
            </div>

            <div class="row">
                <!-- Reference Number (General) -->
                <div class="col-md-6" id="general_ref_field_wrap">
                    <div class="form-group">
                        {!! Form::label('reference_number', 'General Reference / Voucher No:') !!}
                        <div class="input-group">
                            <span class="input-group-addon"><i class="fa fa-hashtag"></i></span>
                            {!! Form::text('reference_number', null, ['class' => 'form-control', 'placeholder' => 'e.g. SETTLE-2026-081', 'id' => 'general_reference_input']) !!}
                        </div>
                    </div>
                </div>

                <!-- Document Attachment -->
                <div class="col-md-6">
                    <div class="form-group">
                        {!! Form::label('document', 'Attach Proof / Voucher (PDF/Image):') !!}
                        {!! Form::file('document', ['class' => 'form-control', 'accept' => 'image/*,application/pdf']) !!}
                    </div>
                </div>
            </div>

            <!-- Notes -->
            <div class="row">
                <div class="col-md-12">
                    <div class="form-group" style="margin-bottom: 0;">
                        {!! Form::label('notes', 'Settlement Notes / Remarks:') !!}
                        {!! Form::textarea('notes', null, ['class' => 'form-control', 'rows' => 2, 'placeholder' => 'Add notes, terms, credit note references, or approval details...']) !!}
                    </div>
                </div>
            </div>
        </div>

        <div class="modal-footer" style="background: #ffffff; border-top: 1px solid #e2e8f0; padding: 12px 20px;">
            <button type="button" class="btn btn-default" data-dismiss="modal">Close</button>
            <button type="submit" class="btn btn-primary" id="submit_settlement_btn" {{ $outstanding <= 0 ? 'disabled' : '' }}>
                <i class="fa fa-check-circle"></i> Save Settlement
            </button>
        </div>
        {!! Form::close() !!}
    </div>
</div>

<script type="text/javascript">
    $(document).ready(function() {
        if (typeof $('select.select2').select2 === 'function') {
            $('select.select2').select2();
        }

        if (typeof $('.custom_datepicker').datepicker === 'function') {
            $('.custom_datepicker').datepicker({
                autoclose: true,
                format: typeof datepicker_date_format !== 'undefined' ? datepicker_date_format : 'yyyy-mm-dd'
            });
        }
        if (typeof $('#settlement_date_picker').datepicker === 'function') {
            $('#settlement_date_picker').datepicker({
                autoclose: true,
                format: typeof datepicker_date_format !== 'undefined' ? datepicker_date_format : 'yyyy-mm-dd'
            });
        }

        var maxOutstanding = parseFloat("{{ $outstanding }}");

        // Method switch handler
        function toggleMethodFields() {
            var method = $('#settlement_method_select').val();
            $('.method-specific-field').hide();

            if (method === 'bank_transfer') {
                $('#method_field_bank').show();
                $('#account_field_wrap').show();
            } else if (method === 'mobile_banking') {
                $('#method_field_mobile').show();
                $('#account_field_wrap').show();
            } else if (method === 'credit_note') {
                $('#method_field_credit_note').show();
                $('#account_field_wrap').hide();
            } else if (method === 'purchase_adjustment') {
                $('#method_field_purchase_adjustment').show();
                $('#account_field_wrap').hide();
            } else if (method === 'product_replacement') {
                $('#method_field_product_replacement').show();
                $('#account_field_wrap').hide();
                recalcReplacementRows();
            } else {
                $('#account_field_wrap').show();
            }
        }

        $('#settlement_method_select').on('change', function() {
            toggleMethodFields();
        });
        toggleMethodFields();

        // Dynamic Product Replacement Rows
        var rowCount = 1;
        $('#btn_add_replacement_row').on('click', function() {
            var rowHtml = `
                <tr class="replacement-item-row">
                    <td>
                        <select name="items[${rowCount}][product_id]" class="form-control replacement_product_select" style="width: 100%;">
                            <option value="">-- Select Product --</option>
                            @foreach($products as $prod)
                                <option value="{{ $prod->product_id }}" data-dp="{{ $prod->dp_cost }}" data-variation-id="{{ $prod->variation_id }}">
                                    {{ $prod->product_name }} ({{ $prod->sku }}) - ৳{{ number_format($prod->dp_cost, 2) }}
                                </option>
                            @endforeach
                        </select>
                        <input type="hidden" name="items[${rowCount}][variation_id]" class="row_variation_id">
                    </td>
                    <td>
                        <input type="number" name="items[${rowCount}][unit_price]" class="form-control text-right row_unit_price" step="0.01" value="0.00">
                    </td>
                    <td>
                        <input type="number" name="items[${rowCount}][quantity]" class="form-control text-right row_quantity" step="0.01" value="1.00">
                    </td>
                    <td>
                        <input type="text" name="items[${rowCount}][total_amount]" class="form-control text-right row_total_amount" readonly value="0.00">
                    </td>
                    <td class="text-center">
                        <button type="button" class="btn btn-xs btn-danger btn_remove_row"><i class="fa fa-trash"></i></button>
                    </td>
                </tr>
            `;
            $('#replacement_items_table tbody').append(rowHtml);
            var newSelect = $('#replacement_items_table tbody tr:last .replacement_product_select');
            if (typeof newSelect.select2 === 'function') {
                newSelect.select2();
            }
            rowCount++;
        });

        $(document).on('click', '.btn_remove_row', function() {
            if ($('#replacement_items_table tbody tr').length > 1) {
                $(this).closest('tr').remove();
                recalcReplacementRows();
            }
        });

        $(document).on('change', '.replacement_product_select', function() {
            var tr = $(this).closest('tr');
            var selected = $(this).find(':selected');
            var dp = parseFloat(selected.data('dp')) || 0;
            var varId = selected.data('variation-id') || '';
            tr.find('.row_unit_price').val(dp.toFixed(2));
            tr.find('.row_variation_id').val(varId);
            recalcRowTotal(tr);
        });

        $(document).on('input change', '.row_quantity, .row_unit_price', function() {
            var tr = $(this).closest('tr');
            recalcRowTotal(tr);
        });

        function recalcRowTotal(tr) {
            var qty = parseFloat(tr.find('.row_quantity').val()) || 0;
            var price = parseFloat(tr.find('.row_unit_price').val()) || 0;
            var total = qty * price;
            tr.find('.row_total_amount').val(total.toFixed(2));
            recalcReplacementRows();
        }

        function recalcReplacementRows() {
            if ($('#settlement_method_select').val() === 'product_replacement') {
                var grandTotal = 0;
                $('#replacement_items_table tbody tr').each(function() {
                    var lineTot = parseFloat($(this).find('.row_total_amount').val()) || 0;
                    grandTotal += lineTot;
                });
                $('#settlement_amount_input').val(grandTotal.toFixed(2));
                validateAmount(grandTotal);
            }
        }

        function validateAmount(val) {
            if (val > (maxOutstanding + 0.05)) {
                $('#amount_help_text').html('<span class="text-danger font-bold"><i class="fa fa-exclamation-triangle"></i> Amount exceeds outstanding balance (৳ ' + maxOutstanding.toFixed(2) + ')</span>');
                $('#submit_settlement_btn').prop('disabled', true);
            } else if (val <= 0) {
                $('#amount_help_text').html('<span class="text-danger font-bold"><i class="fa fa-exclamation-triangle"></i> Amount must be greater than zero</span>');
                $('#submit_settlement_btn').prop('disabled', true);
            } else {
                $('#amount_help_text').html('<span class="text-success font-bold"><i class="fa fa-check"></i> Valid amount (Max: ৳ ' + maxOutstanding.toFixed(2) + ')</span>');
                $('#submit_settlement_btn').prop('disabled', false);
            }
        }

        $('#settlement_amount_input').on('input change', function() {
            var val = parseFloat($(this).val()) || 0;
            validateAmount(val);
        });
    });
</script>
