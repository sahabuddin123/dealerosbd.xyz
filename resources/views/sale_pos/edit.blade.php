@extends('layouts.app')

@section('title', __('sale.pos_sale'))

@section('css')
    <link rel="stylesheet" href="{{ asset('css/dealership-pos.css?v=' . $asset_v) }}">
    <link rel="stylesheet" href="{{ asset('css/pos_modern.css?v=' . $asset_v) }}">
    @if (!empty($pos_module_data))
        @foreach ($pos_module_data as $key => $value)
            @if (!empty($value['module_css_path']))
                @includeIf($value['module_css_path'])
            @endif
        @endforeach
    @endif
@stop

@section('content')
<section class="content no-print" style="padding: 0; margin: 0; background: var(--pos-bg);">
    <input type="hidden" id="amount_rounding_method" value="{{$pos_settings['amount_rounding_method'] ?? ''}}">
    @if(!empty($pos_settings['allow_overselling']))
        <input type="hidden" id="is_overselling_allowed">
    @endif
    @if(session('business.enable_rp') == 1)
        <input type="hidden" id="reward_point_enabled">
    @endif
    @php
        $is_discount_enabled = $pos_settings['disable_discount'] != 1 ? true : false;
        $is_rp_enabled = session('business.enable_rp') == 1 ? true : false;
    @endphp

    {!! Form::open(['url' => action([\App\Http\Controllers\SellPosController::class, 'update'], [$transaction->id]), 'method' => 'post', 'id' => 'edit_pos_sell_form' ]) !!}
    {{ method_field('PUT') }}

    {!! Form::hidden('location_id', $transaction->location_id, ['id' => 'location_id', 'data-receipt_printer_type' => !empty($location_printer_type) ? $location_printer_type : 'browser', 'data-default_payment_accounts' => $transaction->location->default_payment_accounts]); !!}
    {!! Form::hidden('sub_type', isset($sub_type) ? $sub_type : null) !!}
    <input type="hidden" id="item_addition_method" value="{{$business_details->item_addition_method}}">

    <!-- 2-Column POS Workspace -->
    <div class="pos-workspace-container">
        <!-- Left Side: Cart & Sales -->
        <div class="pos-cart-panel">
            @include('sale_pos.partials.pos_form_edit')
        </div>

        <!-- Right Side: Category, Brand Tabs, Product Grid, Sale Summary -->
        @if(empty($pos_settings['hide_product_suggestion']) && !isMobile() && empty($only_payment))
            <div class="pos-catalog-panel">
                @include('sale_pos.partials.pos_sidebar')
                @include('sale_pos.partials.pos_form_totals', ['edit' => true])
            </div>
        @else
            @include('sale_pos.partials.pos_form_totals', ['edit' => true])
        @endif
    </div>

    <!-- Fixed Bottom Action Bar -->
    @include('sale_pos.partials.pos_form_actions', ['edit' => true])

    <!-- Modals -->
    @include('sale_pos.partials.payment_modal')

    @if(empty($pos_settings['disable_suspend']))
        @include('sale_pos.partials.suspend_note_modal')
    @endif

    @if(empty($pos_settings['disable_recurring_invoice']))
        @include('sale_pos.partials.recurring_invoice_modal')
    @endif

    {!! Form::close() !!}
</section>

<!-- This will be printed -->
<section class="invoice print_section" id="receipt_section"></section>

<div class="modal fade contact_modal" tabindex="-1" role="dialog" aria-labelledby="gridSystemModalLabel">
    @include('contact.create', ['quick_add' => true])
</div>

@if(empty($pos_settings['hide_product_suggestion']) && isMobile())
    @include('sale_pos.partials.mobile_product_suggestions')
@endif

<div class="modal fade register_details_modal" tabindex="-1" role="dialog" aria-labelledby="gridSystemModalLabel"></div>
<div class="modal fade close_register_modal" tabindex="-1" role="dialog" aria-labelledby="gridSystemModalLabel"></div>
<div class="modal fade quick_add_product_modal" tabindex="-1" role="dialog" aria-labelledby="modalTitle"></div>
<div class="modal fade" id="expense_modal" tabindex="-1" role="dialog" aria-labelledby="gridSystemModalLabel"></div>

@include('sale_pos.partials.configure_search_modal')
@include('sale_pos.partials.recent_transactions_modal')
@include('sale_pos.partials.weighing_scale_modal')
@include('sale_pos.partials.edit_discount_modal', ['sales_discount' => $transaction->discount_amount, 'discount_type' => $transaction->discount_type, 'rp_redeemed' => $transaction->rp_redeemed, 'rp_redeemed_amount' => $transaction->rp_redeemed_amount, 'max_available' => !empty($redeem_details['points']) ? $redeem_details['points'] : 0])
@include('sale_pos.partials.edit_order_tax_modal', ['selected_tax' => $transaction->tax_id])
@include('sale_pos.partials.edit_shipping_modal')
@include('sale_pos.partials.edit_company_discount_modal', ['company_discount_type' => $transaction->company_discount_type ?? 'fixed', 'company_discount_value' => $transaction->company_discount_value ?? 0, 'company_discount_amount' => $transaction->company_discount_amount ?? 0])
@include('sale_pos.partials.edit_damage_modal', ['products_damage_amount' => $transaction->products_damage_amount ?? 0])
@include('sale_pos.partials.edit_return_modal', ['return_adjustment_amount' => $transaction->return_adjustment_amount ?? 0])
@include('sale_pos.partials.edit_additional_income_modal', ['additional_income_amount' => $transaction->additional_income_amount ?? 0, 'additional_income_note' => $transaction->additional_income_note ?? ''])

@stop

@section('javascript')
    <script src="{{ asset('js/pos.js?v=' . $asset_v) }}"></script>
    <script src="{{ asset('js/printer.js?v=' . $asset_v) }}"></script>
    <script src="{{ asset('js/product.js?v=' . $asset_v) }}"></script>
    <script src="{{ asset('js/opening_stock.js?v=' . $asset_v) }}"></script>
    @include('sale_pos.partials.keyboard_shortcuts')

    @if(in_array('tables' ,$enabled_modules) || in_array('modifiers' ,$enabled_modules) || in_array('service_staff' ,$enabled_modules))
        <script src="{{ asset('js/restaurant.js?v=' . $asset_v) }}"></script>
    @endif

    @if(!empty($pos_module_data))
        @foreach($pos_module_data as $key => $value)
            @if(!empty($value['module_js_path']))
                @includeIf($value['module_js_path'], ['view_data' => $value['view_data']])
            @endif
        @endforeach
    @endif

    <script>
        window.switchCatalogTab = function(tab) {
            if (tab === 'categories') {
                $('#tab_categories_btn').addClass('active');
                $('#tab_brands_btn').removeClass('active');
                $('#catalog_categories_bar').show();
                $('#catalog_brands_bar').hide();
            } else {
                $('#tab_brands_btn').addClass('active');
                $('#tab_categories_btn').removeClass('active');
                $('#catalog_brands_bar').show();
                $('#catalog_categories_bar').hide();
            }
        };

        $(document).ready(function() {
            // Check empty cart state toggle
            function checkEmptyCartState() {
                if ($('#pos_table tbody tr.product_row').length === 0) {
                    $('#pos_empty_cart_state').show();
                } else {
                    $('#pos_empty_cart_state').hide();
                }
            }

            checkEmptyCartState();

            // Observe table changes
            var observer = new MutationObserver(function() {
                checkEmptyCartState();
            });

            var target = document.querySelector('#pos_table tbody');
            if (target) {
                observer.observe(target, { childList: true });
            }

            $(document).on('click', '.pos-filter-chip', function() {
                $(this).siblings().removeClass('active');
                $(this).addClass('active');

                var location_id = $('input#location_id').val();
                $('input#suggestion_page').val(1);

                if ($(this).hasClass('main-category')) {
                    $('input#selected_category').val($(this).data('value'));
                } else if ($(this).hasClass('product_brand')) {
                    $('input#selected_brand').val($(this).data('value'));
                }

                if (typeof get_product_suggestion_list === 'function') {
                    get_product_suggestion_list(
                        $('input#selected_category').val(),
                        $('input#selected_brand').val(),
                        location_id
                    );
                }
            });
        });
    </script>
@endsection