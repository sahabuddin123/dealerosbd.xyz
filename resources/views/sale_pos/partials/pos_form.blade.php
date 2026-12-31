<!-- POS Cart Header: Customer, Search, Dealership Controls -->
<div class="pos-cart-header">
    <input type="hidden" name="pay_term_number" id="pay_term_number" value="{{$walk_in_customer['pay_term_number'] ?? ''}}">
    <input type="hidden" name="pay_term_type" id="pay_term_type" value="{{$walk_in_customer['pay_term_type'] ?? ''}}">
    
    @if(!empty($pos_settings['show_invoice_layout']))
        <input type="hidden" name="invoice_layout_id" id="invoice_layout_id" value="{{$default_location->invoice_layout_id}}">
    @endif

    @if(!empty($commission_agent))
        {!! Form::hidden('commission_agent', null, ['id' => 'commission_agent']) !!}
    @endif

    @if(!empty($pos_settings['enable_transaction_date']))
        {!! Form::hidden('transaction_date', $default_datetime, ['id' => 'transaction_date', 'required']) !!}
    @else
        {!! Form::hidden('transaction_date', $default_datetime, ['id' => 'transaction_date']) !!}
    @endif

    @if(config('constants.enable_sell_in_diff_currency') == true)
        {!! Form::hidden('exchange_rate', config('constants.currency_exchange_rate'), ['id' => 'exchange_rate']) !!}
    @endif

    @if(!empty($price_groups) && count($price_groups) > 1)
        @php
            reset($price_groups);
            $selected_price_group = !empty($default_price_group_id) && array_key_exists($default_price_group_id, $price_groups) ? $default_price_group_id : null;
        @endphp
        {!! Form::hidden('hidden_price_group', key($price_groups), ['id' => 'hidden_price_group']) !!}
        {!! Form::hidden('price_group', $selected_price_group, ['id' => 'price_group']) !!}
    @else
        @php
            reset($price_groups);
        @endphp
        {!! Form::hidden('price_group', key($price_groups), ['id' => 'price_group']) !!}
    @endif

    @if(!empty($default_price_group_id))
        {!! Form::hidden('default_price_group', $default_price_group_id, ['id' => 'default_price_group']) !!}
    @endif

    @if(in_array('types_of_service', $enabled_modules) && !empty($types_of_service))
        {!! Form::hidden('types_of_service_id', null, ['id' => 'types_of_service_id']) !!}
        {!! Form::hidden('types_of_service_price_group', null, ['id' => 'types_of_service_price_group']) !!}
    @endif

    @if(!empty($pos_settings['show_invoice_scheme']))
        @php
            $invoice_scheme_id = $default_invoice_schemes->id;
            if(!empty($default_location->invoice_scheme_id)) {
                $invoice_scheme_id = $default_location->invoice_scheme_id;
            }
        @endphp
        {!! Form::hidden('invoice_scheme_id', $invoice_scheme_id, ['id' => 'invoice_scheme_id']) !!}
    @endif

    <!-- Row 1: Customer Selector & Product Barcode Search -->
    <div class="pos-customer-search-grid">
        <!-- Customer Select -->
        <div class="form-group mb-0">
            <div class="input-group input-group-sm">
                <span class="input-group-addon" style="background: #f8fafc; border-color: var(--pos-border); color: #3b82f6;">
                    <i class="fa fa-user"></i>
                </span>
                <input type="hidden" id="default_customer_id" value="{{ $walk_in_customer['id'] ?? ''}}">
                <input type="hidden" id="default_customer_name" value="{{ $walk_in_customer['name'] ?? ''}}">
                <input type="hidden" id="default_customer_balance" value="{{ $walk_in_customer['balance'] ?? ''}}">
                <input type="hidden" id="default_customer_address" value="{{ $walk_in_customer['shipping_address'] ?? ''}}">
                @if(!empty($walk_in_customer['price_calculation_type']) && $walk_in_customer['price_calculation_type'] == 'selling_price_group')
                    <input type="hidden" id="default_selling_price_group" value="{{ $walk_in_customer['selling_price_group_id'] ?? ''}}">
                @endif
                {!! Form::select('contact_id', [], null, ['class' => 'form-control select2', 'id' => 'customer_id', 'placeholder' => 'Customer name / Mobile', 'required', 'style' => 'width: 100%; font-weight: 600;']); !!}
                <span class="input-group-btn">
                    <button type="button" class="btn btn-default bg-white btn-flat add_new_customer" style="border-color: var(--pos-border);" data-name="" @if(!auth()->user()->can('customer.create')) disabled @endif title="Add Customer">
                        <i class="fa fa-plus-circle text-primary"></i>
                    </button>
                </span>
            </div>
            <div class="pos-customer-due-row" style="display: flex; align-items: center; justify-content: space-between; margin-top: 2px;">
                <small class="text-danger hide contact_due_text" style="font-size: 10px; font-weight: 700;"><strong>@lang('account.customer_due'):</strong> <span class="contact_due_amount"></span><span class="contact_due_live_delta" style="margin-left: 5px; font-weight: 700;"></span></small>
                <button type="button" class="btn btn-xs btn-default hide" id="pos_btn_today_sales" style="border-radius: 4px; font-size: 10px; font-weight: 700; padding: 1px 6px; border: 1px solid #cbd5e1; background: #f8fafc; color: #1e293b; line-height: 1.3;" title="View Today's Sales for this customer">
                    <i class="fas fa-chart-line text-primary"></i> Today's Sales
                </button>
            </div>
        </div>

        <!-- Product Search / Barcode -->
        <div class="form-group mb-0">
            <div class="input-group input-group-sm">
                <div class="input-group-btn">
                    <button type="button" class="btn btn-default bg-white btn-flat" style="border-color: var(--pos-border);" data-toggle="modal" data-target="#configure_search_modal" title="{{__('lang_v1.configure_product_search')}}">
                        <i class="fas fa-barcode text-primary"></i>
                    </button>
                </div>
                {!! Form::text('search_product', null, [
                    'class' => 'form-control',
                    'id' => 'search_product',
                    'placeholder' => 'Enter Product name / SKU / Scan bar code',
                    'style' => 'border-color: var(--pos-border); font-weight: 600;',
                    'disabled' => is_null($default_location)? true : false,
                    'autofocus' => is_null($default_location)? false : true,
                ]); !!}
                <span class="input-group-btn">
                    @if(isset($pos_settings['enable_weighing_scale']) && $pos_settings['enable_weighing_scale'] == 1)
                        <button type="button" class="btn btn-default bg-white btn-flat" id="weighing_scale_btn" data-toggle="modal" data-target="#weighing_scale_modal" title="@lang('lang_v1.weighing_scale')">
                            <i class="fa fa-digital-tachograph text-primary"></i>
                        </button>
                    @endif
                    <button type="button" class="btn btn-default bg-white btn-flat pos_add_quick_product" style="border-color: var(--pos-border);" data-href="{{action([\App\Http\Controllers\ProductController::class, 'quickAdd'])}}" data-container=".quick_add_product_modal" title="Quick Add Product">
                        <i class="fa fa-plus-circle text-success"></i>
                    </button>
                </span>
            </div>
        </div>
    </div>

    <!-- Row 2: Dealership Controls Strip -->
    <div class="pos-dealership-strip">
        <div class="control-group">
            <span class="control-label"><i class="fa fa-building text-primary"></i> Company:</span>
            {!! Form::select('company_id', $dealership_companies ?? [], null, ['class' => 'form-control input-sm select2', 'placeholder' => 'All Companies', 'id' => 'pos_dealership_company_id', 'style' => 'width: 100%;']); !!}
        </div>

        <div class="control-group">
            <span class="control-label"><i class="fa fa-user-tie text-success"></i> DSR Rep:</span>
            {!! Form::select('dsr_user_id', $dsrs ?? [], null, ['class' => 'form-control input-sm select2', 'placeholder' => 'Select DSR', 'id' => 'pos_dsr_user_id', 'style' => 'width: 100%;']); !!}
        </div>

        <div class="control-group">
            <span class="control-label"><i class="fa fa-tag text-warning"></i> Price Level:</span>
            {!! Form::select('price_type', [
                'tp' => 'TP (Trade Price)',
                'dp' => 'DP (Dealer Cost)',
                'mrp' => 'MRP (Max Retail)',
            ], 'tp', ['class' => 'form-control input-sm select2', 'id' => 'pos_price_type_tier', 'style' => 'width: 100%; font-weight: 700;']); !!}
        </div>

        <div class="control-group control-group-bulk-load">
            <span class="control-label"><i class="fa fa-bolt text-info"></i> Load Brand / Company:</span>
            <div class="pos-bulk-load-wrap">
                <select id="pos_bulk_load_selector" class="form-control input-sm select2" style="width: 100%;">
                    <option value="">Select Brand or Company...</option>
                    @if(!empty($dealership_companies))
                        <optgroup label="Companies">
                            @foreach($dealership_companies as $comp_id => $comp_name)
                                @if(!empty($comp_id))
                                    <option value="company:{{ $comp_id }}">{{ $comp_name }}</option>
                                @endif
                            @endforeach
                        </optgroup>
                    @endif
                    @if(!empty($bulk_brands) && count($bulk_brands) > 0)
                        <optgroup label="Brands">
                            @foreach($bulk_brands as $brand_id => $brand_name)
                                <option value="brand:{{ $brand_id }}">{{ $brand_name }}</option>
                            @endforeach
                        </optgroup>
                    @endif
                </select>
                <button type="button" id="pos_bulk_load_btn" class="btn btn-xs btn-primary pos-bulk-load-btn" title="Load all products of selected Brand / Company (Default Qty = 0)">
                    <i class="fa fa-download"></i>
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Row 3: POS Sales Table & Empty Cart State -->
<div class="pos-cart-container pos_product_div">
    <input type="hidden" name="sell_price_tax" id="sell_price_tax" value="{{$business_details->sell_price_tax}}">
    <input type="hidden" id="product_row_count" value="0">

    @php
        $hide_tax = '';
        if( session()->get('business.enable_inline_tax') == 0){
            $hide_tax = 'hide';
        }
    @endphp

    <!-- Cart Header Strip -->
    <div class="pos-cart-header-strip">
        <div class="pos-cart-header-title">
            <i class="fa fa-shopping-basket text-primary"></i> PRODUCTS IN SALE (<span class="total_items_count">0</span>)
            <span id="pos_loaded_summary_badge" class="pos-loaded-summary-badge hide"></span>
            <button type="button" id="pos_clear_zero_qty_btn" class="btn btn-xs btn-default pos-clear-zero-btn hide" title="Remove all 0-qty rows from the list">
                <i class="fa fa-times-circle"></i> Remove 0-Qty (<span class="pos_zero_qty_count">0</span>)
            </button>
        </div>
        <div class="pos-cart-header-cols">
            <span class="col-head col-head-prod">PRODUCT / PACK</span>
            <span class="col-head col-head-qty">QTY</span>
            <span class="col-head col-head-ret">RETURN</span>
            <span class="col-head col-head-sold">SOLD</span>
            <span class="col-head col-head-unit">UNIT / PACK</span>
            <span class="col-head col-head-subtot">SUBTOTAL</span>
        </div>
    </div>

    <!-- Product Rows Scroll Container -->
    <div class="pos-table-scroll-wrap">
        <table class="table table-condensed" id="pos_table" style="width: 100%; margin-bottom: 0;">
            <thead style="display: none;">
                <tr>
                    <th>Product</th>
                </tr>
            </thead>
            <tbody></tbody>
        </table>

        <!-- Empty Cart UI Placeholder -->
        <div id="pos_empty_cart_state" class="pos-empty-cart-state">
            <i class="fas fa-shopping-cart"></i>
            <div class="empty-title">No products in sale yet</div>
            <div class="empty-desc">Scan barcode or search products above to add items</div>
        </div>

        <!-- Add New Product Action Button -->
        <div class="pos-add-product-btn-wrap" style="padding: 10px 12px 14px 12px;">
            <button type="button" class="btn btn-default btn-block pos-btn-add-product" id="pos_btn_add_product">
                <i class="fa fa-plus-circle text-primary"></i> <strong>Add New Product</strong>
            </button>
        </div>
    </div>

    <!-- Bottom Cart Summary Statistics Bar -->
    <div class="pos-cart-stat-bar">
        <div class="pos-stat-card">
            <span class="stat-icon">📦</span>
            <div class="stat-data">
                <span class="stat-label">Items</span>
                <span class="stat-val total_items_count">0</span>
            </div>
        </div>
        <div class="pos-stat-card">
            <span class="stat-icon">🧺</span>
            <div class="stat-data">
                <span class="stat-label">Total Qty</span>
                <span class="stat-val total_quantity">0.00</span>
            </div>
        </div>
        <div class="pos-stat-card">
            <span class="stat-icon">↩</span>
            <div class="stat-data">
                <span class="stat-label">Return Qty</span>
                <span class="stat-val total_return_quantity">0.00</span>
            </div>
        </div>
        <div class="pos-stat-card">
            <span class="stat-icon">✓</span>
            <div class="stat-data">
                <span class="stat-label">Sold Qty</span>
                <span class="stat-val total_sold_quantity">0.00</span>
            </div>
        </div>
        <div class="pos-stat-card pos-stat-card-free">
            <span class="stat-icon">🎁</span>
            <div class="stat-data">
                <span class="stat-label">Free Qty</span>
                <span class="stat-val total_free_quantity">0.00</span>
            </div>
        </div>
        <div class="pos-stat-card pos-stat-card-subtotal">
            <span class="stat-icon">💰</span>
            <div class="stat-data">
                <span class="stat-label">Subtotal</span>
                <span class="stat-val price_total">৳ 0.00</span>
            </div>
        </div>
    </div>
</div>