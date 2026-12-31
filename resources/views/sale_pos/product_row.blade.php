@php
	$common_settings = session()->get('business.common_settings');
	$multiplier = 1;
	$action = !empty($action) ? $action : '';
	if (!isset($product->quantity_ordered) || $product->quantity_ordered === '' || $product->quantity_ordered === null) {
		$product->quantity_ordered = 1;
	}
	$init_free_qty = isset($product->free_quantity) ? (float)$product->free_quantity : 0;
	$is_zero_qty_row = ((float)$product->quantity_ordered <= 0 && $init_free_qty <= 0);
@endphp

@foreach($sub_units as $key => $value)
	@if(!empty($product->sub_unit_id) && $product->sub_unit_id == $key)
		@php
			$multiplier = $value['multiplier'];
		@endphp
	@endif
@endforeach

<tr class="product_row pos-product-item-row {{ $is_zero_qty_row ? 'pos-row-zero' : 'pos-row-active' }}" data-row_index="{{$row_count}}" @if(!empty($so_line)) data-so_id="{{$so_line->transaction_id}}" @endif>
	@if(!empty($is_serial_no))
		<td class="serial_no" style="display: none;"></td>
	@endif
	<td colspan="10" class="pos-cart-row-cell" style="padding: 0 !important; border: none !important;">
		<div class="pos-cart-card {{ $is_zero_qty_row ? 'pos-row-zero' : 'pos-row-active' }}">
			@php
				$hide_tax = 'hide';
				if(session()->get('business.enable_inline_tax') == 1){
					$hide_tax = '';
				}
				
				$tax_id = $product->tax_id;
				$item_tax = !empty($product->item_tax) ? $product->item_tax : 0;
				$unit_price_inc_tax = $product->sell_price_inc_tax;

				if($hide_tax == 'hide'){
					$tax_id = null;
					$unit_price_inc_tax = $product->default_sell_price;
				}

				if(!empty($so_line) && $action !== 'edit') {
					$tax_id = $so_line->tax_id;
					$item_tax = $so_line->item_tax;
					$unit_price_inc_tax = $so_line->unit_price_inc_tax;
				}

				$discount_type = !empty($product->line_discount_type) ? $product->line_discount_type : 'fixed';
				$discount_amount = !empty($product->line_discount_amount) ? $product->line_discount_amount : 0;
				
				if(!empty($discount)) {
					$discount_type = $discount->discount_type;
					$discount_amount = $discount->discount_amount;
				}

				if(!empty($so_line) && $action !== 'edit') {
					$discount_type = $so_line->line_discount_type;
					$discount_amount = $so_line->line_discount_amount;
				}

				$sell_line_note = '';
				if(!empty($product->sell_line_note)){
					$sell_line_note = $product->sell_line_note;
				}
				if(!empty($so_line)){
					$sell_line_note = $so_line->sell_line_note;
				}

				$max_quantity = $product->qty_available;
				$formatted_max_quantity = $product->formatted_qty_available;

				if(!empty($action) && $action == 'edit') {
					if(!empty($so_line)) {
						$qty_available = $so_line->quantity - $so_line->so_quantity_invoiced + $product->quantity_ordered;
						$max_quantity = $qty_available;
						$formatted_max_quantity = number_format($qty_available, session('business.quantity_precision', 2), session('currency')['decimal_separator'], session('currency')['thousand_separator']);
					}
				} else {
					if(!empty($so_line) && $so_line->qty_available <= $max_quantity) {
						$max_quantity = $so_line->qty_available;
						$formatted_max_quantity = $so_line->formatted_qty_available;
					}
				}

				$max_qty_rule = max(0, (float)$max_quantity);
				$max_qty_msg = __('validation.custom-messages.quantity_not_available', ['qty'=> $formatted_max_quantity, 'unit' => $product->unit ]);

				if(!isset($product->quantity_ordered) || $product->quantity_ordered === '' || $product->quantity_ordered === null) {
					$product->quantity_ordered = 1;
				}

				$allow_decimal = true;
				if($product->unit_allow_decimal != 1) {
					$allow_decimal = false;
				}

				foreach($sub_units as $key => $value) {
					if(!empty($product->sub_unit_id) && $product->sub_unit_id == $key) {
						$max_qty_rule = $max_qty_rule / $multiplier;
						$unit_name = $value['name'];
						$max_qty_msg = __('validation.custom-messages.quantity_not_available', ['qty'=> $max_qty_rule, 'unit' => $unit_name ]);

						if(!empty($product->lot_no_line_id)){
							$max_qty_msg = __('lang_v1.quantity_error_msg_in_lot', ['qty'=> $max_qty_rule, 'unit' => $unit_name ]);
						}

						if($value['allow_decimal']) {
							$allow_decimal = true;
						}
					}
				}

				$existing_return = isset($product->return_quantity) ? (float)$product->return_quantity : (isset($product->quantity_returned) ? (float)$product->quantity_returned : 0);
				$existing_free = isset($product->free_quantity) ? (float)$product->free_quantity : 0;
				$existing_sold = max(0, (float)$product->quantity_ordered - $existing_return);
				$subtotal_type = !empty($pos_settings['is_pos_subtotal_editable']) ? 'text' : 'hidden';
				$initial_subtotal = $existing_sold * $unit_price_inc_tax;
			@endphp

			<!-- 1. Product / Pack Column -->
			<div class="pos-cart-col pos-cart-col-product">
				<img src="@if(count($product->media) > 0)
								{{$product->media->first()->display_url}}
							@elseif(!empty($product->product_image))
								{{asset('/uploads/img/' . rawurlencode($product->product_image))}}
							@else
								{{asset('/img/default.png')}}
							@endif" 
					 alt="product-img" 
					 loading="lazy" 
					 class="pos-cart-thumb">

				<div class="pos-cart-info">
					<div class="pos-cart-title-wrap">
						@if( ($edit_price || $edit_discount) && empty($is_direct_sell) )
							<span class="pos-cart-name cursor-pointer" data-toggle="modal" data-target="#row_edit_product_price_modal_{{$row_count}}" title="Click to edit price / discount">
								{{ $product->product_name }}
								<i class="fa fa-info-circle text-primary info-icon"></i>
							</span>
						@else
							<span class="pos-cart-name">{{ $product->product_name }}</span>
						@endif
					</div>
					<div class="pos-cart-meta">
						@if(!empty($product->sub_sku))
							<span class="pos-cart-sku">SKU: {{ $product->sub_sku }}</span>
						@endif
						@if(!empty($product->brand))
							<span class="pos-cart-brand">{{ $product->brand }}</span>
						@endif
						<span class="pos-cart-stock">
							@if($product->enable_stock)
								<span class="stock-val">{{ @num_format($product->qty_available) }}</span> {{ $product->unit }} in stock
							@else
								<span class="stock-val">--</span> in stock
							@endif
						</span>
					</div>
					@php
						$row_dp = (!empty($product->dp) && $product->dp > 0) ? $product->dp : (!empty($product->default_purchase_price) ? $product->default_purchase_price : 0);
						$row_tp = (!empty($product->tp) && $product->tp > 0) ? $product->tp : (!empty($product->default_sell_price) ? $product->default_sell_price : 0);
					@endphp
					<div class="pos-cart-prices" style="margin-top: 2px; font-size: 11px; font-weight: 600; color: #475569; display: flex; align-items: center; gap: 8px;">
						<span class="pos-price-dp" style="color: #475569;">
							<strong style="color: #64748b;">DP:</strong> ৳{{ @num_format($row_dp * $multiplier) }}
						</span>
						<span class="pos-price-divider" style="color: #cbd5e1;">|</span>
						<span class="pos-price-tp" style="color: #0f172a;">
							<strong style="color: #2563eb;">TP:</strong> ৳{{ @num_format($row_tp * $multiplier) }}
						</span>
					</div>
				</div>
			</div>

			<!-- 2. QTY Stepper + Free Qty Column -->
			<div class="pos-cart-col pos-cart-col-qty">
				<div class="pos-stepper input-number">
					<button type="button" class="btn-stepper quantity-down" title="Decrease">
						<i class="fa fa-minus"></i>
					</button>
					<input type="text" data-min="0" 
						class="form-control pos_quantity input_number mousetrap input_quantity" 
						value="{{@format_quantity($product->quantity_ordered)}}" 
						name="products[{{$row_count}}][quantity]" 
						data-allow-overselling="@if(empty($pos_settings['allow_overselling'])){{'false'}}@else{{'true'}}@endif" 
						@if($allow_decimal) 
							data-decimal=1 
						@else 
							data-decimal=0 
							data-rule-abs_digit="true" 
							data-msg-abs_digit="@lang('lang_v1.decimal_value_not_allowed')" 
						@endif
						data-rule-required="true" 
						data-msg-required="@lang('validation.custom-messages.this_field_is_required')" 
						@if($product->enable_stock && empty($pos_settings['allow_overselling']) && empty($is_sales_order) )
							data-rule-max-value="{{$max_qty_rule}}" data-qty_available="{{$product->qty_available}}" data-msg-max-value="{{$max_qty_msg}}" 
							data-msg_max_default="@lang('validation.custom-messages.quantity_not_available', ['qty'=> $product->formatted_qty_available, 'unit' => $product->unit ])" 
						@endif 
					>
					<button type="button" class="btn-stepper quantity-up" title="Increase">
						<i class="fa fa-plus"></i>
					</button>
				</div>
				<div class="pos-free-qty-wrap {{ $existing_free > 0 ? 'has-free' : '' }}" title="Free / Bonus Qty (Company Returnable — Deducted from Stock, ৳0 to Customer)">
					<span class="pos-free-tag"><i class="fa fa-gift"></i> Free</span>
					<input type="text"
						name="products[{{$row_count}}][free_quantity]"
						class="form-control pos_free_quantity input_number"
						value="{{ @format_quantity($existing_free) }}"
						data-decimal="{{ $allow_decimal ? 1 : 0 }}"
						placeholder="0">
				</div>
			</div>

			<!-- 3. Return Input Column -->
			<div class="pos-cart-col pos-cart-col-return">
				<input type="text" 
					name="products[{{$row_count}}][return_quantity]" 
					class="form-control pos_return_quantity input_number" 
					value="{{ @format_quantity($existing_return) }}" 
					data-decimal=1 
					placeholder="0">
			</div>

			<!-- 4. Sold Auto Stack Column -->
			<div class="pos-cart-col pos-cart-col-sold">
				<span class="pos_sold_quantity_display">{{ @format_quantity($existing_sold) }}</span>
				<span class="pos-auto-badge">Auto</span>
				<input type="hidden" name="products[{{$row_count}}][sold_quantity]" class="pos_sold_quantity_hidden" value="{{ $existing_sold }}">
			</div>

			<!-- 5. Unit / Pack Dropdown Column -->
			<div class="pos-cart-col pos-cart-col-unit">
				@if(count($sub_units) > 0)
					<select name="products[{{$row_count}}][sub_unit_id]" class="form-control input-sm sub_unit pos-unit-select">
						@foreach($sub_units as $key => $value)
							<option value="{{$key}}" data-multiplier="{{$value['multiplier']}}" data-unit_name="{{$value['name']}}" data-allow_decimal="{{$value['allow_decimal']}}" @if(!empty($product->sub_unit_id) && $product->sub_unit_id == $key) selected @endif>
								{{$value['name']}}
							</option>
						@endforeach
					</select>
				@else
					<span class="pos-single-unit-badge">{{ $product->unit }}</span>
				@endif
			</div>

			<!-- 6. Subtotal & Delete Button Column -->
			<div class="pos-cart-col pos-cart-col-subtotal">
				<div class="pos-subtotal-val">
					<span class="pos-taka-sign">৳</span>
					<span class="display_currency pos_line_total_text @if(!empty($pos_settings['is_pos_subtotal_editable'])) hide @endif" data-currency_symbol="false">{{ number_format($initial_subtotal, 2) }}</span>
				</div>
				<input type="{{$subtotal_type}}" class="form-control pos_line_total @if(!empty($pos_settings['is_pos_subtotal_editable'])) input_number @else hide @endif" value="{{@num_format($initial_subtotal)}}">

				<button type="button" class="btn-pos-del pos_remove_row" title="Remove Product">
					<i class="fa fa-trash-alt pos_remove_row"></i>
				</button>
			</div>
		</div>

		<!-- Hidden form fields preserving 100% backend compatibility -->
		<input type="hidden" class="enable_sr_no" value="{{$product->enable_sr_no}}">
		<input type="hidden" class="product_type" name="products[{{$row_count}}][product_type]" value="{{$product->product_type}}">
		<input type="hidden" name="products[{{$row_count}}][product_id]" class="form-control product_id" value="{{$product->product_id}}">
		<input type="hidden" value="{{$product->variation_id}}" name="products[{{$row_count}}][variation_id]" class="row_variation_id">
		<input type="hidden" value="{{$product->enable_stock}}" name="products[{{$row_count}}][enable_stock]">
		<input type="hidden" name="products[{{$row_count}}][product_unit_id]" value="{{$product->unit_id}}">
		<input type="hidden" class="base_unit_multiplier" name="products[{{$row_count}}][base_unit_multiplier]" value="{{$multiplier}}">
		<input type="hidden" class="hidden_base_unit_sell_price" value="{{$product->default_sell_price / $multiplier}}">
		<input type="hidden" name="products[{{$row_count}}][unit_price_inc_tax]" class="form-control pos_unit_price_inc_tax input_number" value="{{@num_format($unit_price_inc_tax)}}">
		@if(!empty($is_direct_sell))
			<input type="hidden" name="products[{{$row_count}}][unit_price]" class="form-control pos_unit_price" value="{{@num_format($product->unit_price_before_discount ?? $product->default_sell_price)}}">
			<input type="hidden" name="products[{{$row_count}}][line_discount_amount]" class="row_discount_amount" value="{{@num_format($discount_amount)}}">
			<input type="hidden" name="products[{{$row_count}}][line_discount_type]" class="row_discount_type" value="{{$discount_type}}">
			<input type="hidden" name="products[{{$row_count}}][item_tax]" class="item_tax" value="{{@num_format($item_tax)}}">
			<input type="hidden" name="products[{{$row_count}}][tax_id]" class="tax_id" value="{{$tax_id}}">
		@endif

		@if(!empty($discount))
			{!! Form::hidden("products[$row_count][discount_id]", $discount->id); !!}
		@endif

		@if(!empty($product->transaction_sell_lines_id))
			<input type="hidden" name="products[{{$row_count}}][transaction_sell_lines_id]" class="form-control" value="{{$product->transaction_sell_lines_id}}">
		@endif

		@if(!empty($so_line))
			<input type="hidden" name="products[{{$row_count}}][so_line_id]" value="{{$so_line->id}}">
		@endif

		@if(!empty($product->second_unit))
			<input type="hidden" name="products[{{$row_count}}][secondary_unit_quantity]" value="{{@format_quantity($product->secondary_unit_quantity)}}">
		@endif

		{{-- Hidden fields for combo products --}}
		@if($product->product_type == 'combo' && !empty($product->combo_products))
			@foreach($product->combo_products as $k => $combo_product)
				@php
					$combo_qty_total = (isset($action) && $action == 'edit') ? $combo_product['quantity'] : $combo_product['qty_required'];
				@endphp
				<input type="hidden" name="products[{{$row_count}}][combo][{{$k}}][product_id]" value="{{$combo_product['product_id']}}">
				<input type="hidden" name="products[{{$row_count}}][combo][{{$k}}][variation_id]" value="{{$combo_product['variation_id']}}">
				<input type="hidden" class="combo_product_qty" name="products[{{$row_count}}][combo][{{$k}}][quantity]" data-unit_quantity="{{$combo_product['qty_required']}}" value="{{$combo_qty_total}}">
				@if(isset($action) && $action == 'edit')
					<input type="hidden" name="products[{{$row_count}}][combo][{{$k}}][transaction_sell_lines_id]" value="{{$combo_product['id']}}">
				@endif
			@endforeach
		@endif

		@if(empty($is_direct_sell))
			<div class="modal fade row_edit_product_price_model" id="row_edit_product_price_modal_{{$row_count}}" tabindex="-1" role="dialog">
				@include('sale_pos.partials.row_edit_product_price_modal')
			</div> 
		@endif
	</td>
</tr>

@once
<script>
	if (typeof window._posReturnSoldHandler === 'undefined') {
		window._posReturnSoldHandler = function(e) {
			try {
				var el = e.target;
				var row = el.closest('tr.product_row');
				if (!row) return;

				function parseNumber(v) {
					if (v === null || typeof v === 'undefined') return 0;
					if (typeof v !== 'string') return parseFloat(v) || 0;
					v = v.replace(/[^0-9.-]+/g, '');
					return parseFloat(v) || 0;
				}

				var qtyInput = row.querySelector('.pos_quantity');
				var retInput = row.querySelector('.pos_return_quantity');
				var freeInput = row.querySelector('.pos_free_quantity');
				var qty = parseNumber(qtyInput ? qtyInput.value : 0);
				if (qty < 0) qty = 0;
				var ret = parseNumber(retInput ? retInput.value : 0);
				if (ret < 0) ret = 0;
				if (ret > qty) ret = qty;
				var sold = Math.max(0, qty - ret);

				var freeQty = parseNumber(freeInput ? freeInput.value : 0);
				if (freeQty < 0) {
					freeQty = 0;
					if (freeInput) freeInput.value = '0';
				}
				var freeWrap = row.querySelector('.pos-free-qty-wrap');
				if (freeWrap) {
					if (freeQty > 0) {
						freeWrap.classList.add('has-free');
					} else {
						freeWrap.classList.remove('has-free');
					}
				}

				var soldHidden = row.querySelector('.pos_sold_quantity_hidden');
				var soldDisplay = row.querySelector('.pos_sold_quantity_display');
				if (soldHidden) soldHidden.value = sold;
				if (soldDisplay) soldDisplay.textContent = (typeof __number_f === 'function') ? __number_f(sold) : sold.toFixed(2);

				var unitPriceIncEl = row.querySelector('.pos_unit_price_inc_tax');
				var price = parseNumber(unitPriceIncEl && unitPriceIncEl.value ? unitPriceIncEl.value : 0);
				var lineTotal = sold * price;

				var lineTotalInput = row.querySelector('input.pos_line_total');
				var lineTotalText = row.querySelector('.pos_line_total_text');
				if (lineTotalInput) lineTotalInput.value = lineTotal;
				if (lineTotalText) {
					if (typeof __currency_trans_from_en === 'function') {
						lineTotalText.textContent = __currency_trans_from_en(lineTotal, false);
					} else {
						lineTotalText.textContent = lineTotal.toFixed(2);
					}
				}

				if (typeof pos_total_row === 'function') pos_total_row();
			} catch (err) {
				// avoid breaking POS
			}
		};

		document.addEventListener('input', window._posReturnSoldHandler, true);
		document.addEventListener('keyup', window._posReturnSoldHandler, true);
		document.addEventListener('change', window._posReturnSoldHandler, true);
	}
</script>
@endonce