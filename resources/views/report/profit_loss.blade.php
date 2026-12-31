@extends('layouts.app')
@section('title', __('report.profit_loss'))

@section('content')

    <!-- Main content -->
    <section class="content" style="padding-top: 14px;">
        <div class="print_section no-print">
            <h2>{{ session()->get('business.name') }} - @lang('report.profit_loss')</h2>
        </div>

        <!-- ==================== GLASS WATER P&L HEADER & CONTROLS ==================== -->
        <div class="pl-page-header no-print">
            <div class="pl-page-title-wrap">
                <div class="pl-page-icon">
                    <i class="fa fa-chart-pie"></i>
                </div>
                <div>
                    <h1 class="pl-page-title">@lang('report.profit_loss')</h1>
                    <p class="pl-page-sub">Sales Deductions, Company Subsidies, Delivered COGS &amp; Net Margin Statement</p>
                </div>
            </div>

            <div class="pl-page-controls">
                <div class="pl-loc-wrap">
                    <i class="fa fa-map-marker-alt pl-loc-ico"></i>
                    <select class="form-control select2" id="profit_loss_location_filter" style="width: 100%;">
                        @foreach ($business_locations as $key => $value)
                            <option value="{{ $key }}">{{ $value }}</option>
                        @endforeach
                    </select>
                </div>

                <button type="button" class="gw-date-btn" id="profit_loss_date_filter">
                    <i class="fa fa-calendar-alt"></i>
                    <span>{{ __('messages.filter_by_date') }}</span>
                    <i class="fa fa-chevron-down" style="font-size: 10px; opacity: 0.65;"></i>
                </button>

                <button type="button" class="gw-primary-cta" aria-label="Print" onclick="window.print();">
                    <i class="fa fa-print"></i> @lang('messages.print')
                </button>
            </div>
        </div>

        <div class="no-print">
            <div id="ai-analysis-container" class="ai-analysis-content"></div>
        </div>

        <div style="margin-top: 14px;">
            <div id="pl_data_div">
            </div>
        </div>

        <div class="no-print" style="margin-top: 16px;">
            <!-- Custom Tabs (Glass Water Card) -->
            <div class="nav-tabs-custom pl-tabs-card">
                <ul class="nav nav-tabs pl-nav-tabs">
                    <li class="active">
                        <a href="#profit_by_products" data-toggle="tab" aria-expanded="true"><i class="fa fa-cubes"
                                aria-hidden="true"></i> @lang('lang_v1.profit_by_products')</a>
                    </li>

                    <li>
                        <a href="#profit_by_categories" data-toggle="tab" aria-expanded="true"><i class="fa fa-tags"
                                aria-hidden="true"></i> @lang('lang_v1.profit_by_categories')</a>
                    </li>

                    <li>
                        <a href="#profit_by_brands" data-toggle="tab" aria-expanded="true"><i class="fa fa-diamond"
                                aria-hidden="true"></i> @lang('lang_v1.profit_by_brands')</a>
                    </li>

                    <li>
                        <a href="#profit_by_locations" data-toggle="tab" aria-expanded="true"><i
                                class="fa fa-map-marker" aria-hidden="true"></i> @lang('lang_v1.profit_by_locations')</a>
                    </li>

                    <li>
                        <a href="#profit_by_invoice" data-toggle="tab" aria-expanded="true"><i class="fa fa-file-alt"
                                aria-hidden="true"></i> @lang('lang_v1.profit_by_invoice')</a>
                    </li>

                    <li>
                        <a href="#profit_by_date" data-toggle="tab" aria-expanded="true"><i class="fa fa-calendar"
                                aria-hidden="true"></i> @lang('lang_v1.profit_by_date')</a>
                    </li>
                    <li>
                        <a href="#profit_by_customer" data-toggle="tab" aria-expanded="true"><i class="fa fa-user"
                                aria-hidden="true"></i> @lang('lang_v1.profit_by_customer')</a>
                    </li>
                    <li>
                        <a href="#profit_by_day" data-toggle="tab" aria-expanded="true"><i class="fa fa-calendar"
                                aria-hidden="true"></i> @lang('lang_v1.profit_by_day')</a>
                    </li>
                    <li>
                        <a href="#profit_by_service_staff" data-toggle="tab" aria-expanded="true"><i class="fa fa-user-secret"
                                aria-hidden="true"></i> @lang('lang_v1.profit_by_service_staff')</a>
                    </li>
                </ul>

                <div class="tab-content" style="padding: 16px 18px; background: #ffffff;">
                    <div class="tab-pane active" id="profit_by_products">
                        @include('report.partials.profit_by_products')
                    </div>

                    <div class="tab-pane" id="profit_by_categories">
                        @include('report.partials.profit_by_categories')
                    </div>

                    <div class="tab-pane" id="profit_by_brands">
                        @include('report.partials.profit_by_brands')
                    </div>

                    <div class="tab-pane" id="profit_by_locations">
                        @include('report.partials.profit_by_locations')
                    </div>

                    <div class="tab-pane" id="profit_by_invoice">
                        @include('report.partials.profit_by_invoice')
                    </div>

                    <div class="tab-pane" id="profit_by_date">
                        @include('report.partials.profit_by_date')
                    </div>

                    <div class="tab-pane" id="profit_by_customer">
                        @include('report.partials.profit_by_customer')
                    </div>
                    <div class="tab-pane" id="profit_by_service_staff">
                        @include('report.partials.profit_by_service_staff')
                    </div>

                    <div class="tab-pane" id="profit_by_day">

                    </div>
                </div>
            </div>
        </div>

        <style>
            .pl-page-header {
                background: rgba(255, 255, 255, 0.86);
                backdrop-filter: blur(14px);
                -webkit-backdrop-filter: blur(14px);
                border: 1px solid rgba(8, 145, 178, 0.18);
                border-radius: 16px;
                box-shadow: 0 6px 20px rgba(8, 47, 73, 0.06);
                padding: 14px 20px;
                display: flex;
                align-items: center;
                justify-content: space-between;
                flex-wrap: wrap;
                gap: 12px;
            }
            .pl-page-title-wrap {
                display: flex;
                align-items: center;
                gap: 12px;
            }
            .pl-page-icon {
                width: 38px;
                height: 38px;
                border-radius: 11px;
                background: linear-gradient(135deg, #0891b2, #0d9488);
                color: #ffffff;
                display: flex;
                align-items: center;
                justify-content: center;
                font-size: 16px;
                flex-shrink: 0;
                box-shadow: 0 4px 12px rgba(8, 145, 178, 0.24);
            }
            .pl-page-title {
                margin: 0;
                font-size: 20px;
                font-weight: 800;
                color: #083344;
                line-height: 1.2;
            }
            .pl-page-sub {
                margin: 2px 0 0 0;
                font-size: 12px;
                color: #52707d;
                font-weight: 500;
            }
            .pl-page-controls {
                display: flex;
                align-items: center;
                flex-wrap: wrap;
                gap: 10px;
            }
            .pl-loc-wrap {
                position: relative;
                min-width: 210px;
                display: flex;
                align-items: center;
            }
            .pl-loc-ico {
                position: absolute;
                left: 11px;
                z-index: 3;
                color: #0891b2;
                font-size: 13px;
                pointer-events: none;
            }
            .pl-loc-wrap .select2-container--default .select2-selection--single {
                height: 38px !important;
                border-radius: 10px !important;
                border: 1px solid rgba(8, 145, 178, 0.24) !important;
                background: rgba(255, 255, 255, 0.94) !important;
                padding-left: 24px !important;
                display: flex;
                align-items: center;
            }
            .pl-loc-wrap .select2-container--default .select2-selection--single .select2-selection__rendered {
                color: #083344 !important;
                font-weight: 600;
                font-size: 13px;
                line-height: 36px !important;
            }
            .pl-loc-wrap .select2-container--default .select2-selection--single .select2-selection__arrow {
                height: 36px !important;
            }
            .pl-page-controls .gw-primary-cta {
                border: none;
                cursor: pointer;
            }
            .pl-tabs-card {
                background: rgba(255, 255, 255, 0.92) !important;
                border: 1px solid rgba(8, 145, 178, 0.18) !important;
                border-radius: 16px !important;
                box-shadow: 0 8px 24px rgba(8, 47, 73, 0.06) !important;
                overflow: hidden;
            }
            .pl-tabs-card > .nav-tabs.pl-nav-tabs {
                background: linear-gradient(135deg, #f0f9ff 0%, #f4fbfc 100%);
                border-bottom: 1px solid #d9edf2;
                padding: 8px 12px 0 12px;
                display: flex;
                flex-wrap: wrap;
                gap: 4px;
            }
            .pl-tabs-card > .nav-tabs.pl-nav-tabs > li {
                margin-bottom: -1px;
                border-top: none !important;
            }
            .pl-tabs-card > .nav-tabs.pl-nav-tabs > li > a {
                border: 1px solid transparent !important;
                border-radius: 10px 10px 0 0 !important;
                color: #335c6b !important;
                font-size: 12.5px;
                font-weight: 700;
                padding: 8px 12px;
                background: transparent;
            }
            .pl-tabs-card > .nav-tabs.pl-nav-tabs > li > a:hover {
                background: rgba(8, 145, 178, 0.08);
                color: #083344 !important;
            }
            .pl-tabs-card > .nav-tabs.pl-nav-tabs > li.active > a,
            .pl-tabs-card > .nav-tabs.pl-nav-tabs > li.active > a:focus,
            .pl-tabs-card > .nav-tabs.pl-nav-tabs > li.active > a:hover {
                background: #ffffff !important;
                color: #0891b2 !important;
                border: 1px solid #d9edf2 !important;
                border-top: 2.5px solid #0891b2 !important;
                border-bottom-color: #ffffff !important;
            }
            .pl-tabs-card table.dataTable thead th {
                background: rgba(224, 247, 255, 0.55);
                color: #083344;
                font-size: 11.5px;
                font-weight: 700;
                text-transform: uppercase;
                border-bottom: 1px solid rgba(8, 145, 178, 0.16) !important;
            }
        </style>
    </section>
    <!-- /.content -->
@stop
@section('javascript')
    <script src="{{ asset('js/report.js?v=' . $asset_v) }}"></script>

    <script type="text/javascript">
        $(document).ready(function() {
            profit_by_products_table = $('#profit_by_products_table').DataTable({
                processing: true,
                serverSide: true,
                fixedHeader: false,
                "ajax": {
                    "url": "/reports/get-profit/product",
                    "data": function(d) {
                        d.start_date = $('#profit_loss_date_filter')
                            .data('daterangepicker')
                            .startDate.format('YYYY-MM-DD');
                        d.end_date = $('#profit_loss_date_filter')
                            .data('daterangepicker')
                            .endDate.format('YYYY-MM-DD');
                        d.location_id = $('#profit_loss_location_filter').val();
                    }
                },
                columns: [
                    { data: 'product', name: 'product' },
                    { data: 'total_qty_sold', name: 'total_qty_sold', className: 'text-right' },
                    { data: 'total_selling_price', name: 'total_selling_price', className: 'text-right' },
                    { data: 'total_cogs', name: 'total_cogs', className: 'text-right' },
                    { data: 'gross_profit', name: 'gross_profit', className: 'text-right' },
                    { data: 'margin_pct', name: 'margin_pct', className: 'text-center', searchable: false }
                ],
                fnDrawCallback: function(oSettings) {
                    __currency_convert_recursively($('#profit_by_products_table'));
                },
                footerCallback: function(row, data, start, end, display) {
                    var total_profit = 0;
                    for (var r in data) {
                        total_profit += $(data[r].gross_profit).data('orig-value') ?
                            parseFloat($(data[r].gross_profit).data('orig-value')) : 0;
                    }
                    $('#profit_by_products_table .footer_total').html(__currency_trans_from_en(total_profit));
                }
            });

            $('a[data-toggle="tab"]').on('shown.bs.tab', function(e) {
                var target = $(e.target).attr('href');
                if (target == '#profit_by_categories') {
                    if (typeof profit_by_categories_datatable == 'undefined') {
                        profit_by_categories_datatable = $('#profit_by_categories_table').DataTable({
                            processing: true,
                            serverSide: true,
                            fixedHeader: false,
                            "ajax": {
                                "url": "/reports/get-profit/category",
                                "data": function(d) {
                                    d.start_date = $('#profit_loss_date_filter')
                                        .data('daterangepicker')
                                        .startDate.format('YYYY-MM-DD');
                                    d.end_date = $('#profit_loss_date_filter')
                                        .data('daterangepicker')
                                        .endDate.format('YYYY-MM-DD');
                                    d.location_id = $('#profit_loss_location_filter').val();
                                }
                            },
                            columns: [
                                { data: 'category', name: 'C.name' },
                                { data: 'total_qty_sold', name: 'total_qty_sold', className: 'text-right' },
                                { data: 'total_selling_price', name: 'total_selling_price', className: 'text-right' },
                                { data: 'total_cogs', name: 'total_cogs', className: 'text-right' },
                                { data: 'gross_profit', name: 'gross_profit', className: 'text-right' },
                                { data: 'margin_pct', name: 'margin_pct', className: 'text-center', searchable: false }
                            ],
                            fnDrawCallback: function(oSettings) {
                                __currency_convert_recursively($('#profit_by_categories_table'));
                            },
                            footerCallback: function(row, data, start, end, display) {
                                var total_profit = 0;
                                for (var r in data) {
                                    total_profit += $(data[r].gross_profit).data('orig-value') ?
                                        parseFloat($(data[r].gross_profit).data('orig-value')) : 0;
                                }
                                $('#profit_by_categories_table .footer_total').html(__currency_trans_from_en(total_profit));
                            }
                        });
                    } else {
                        profit_by_categories_datatable.ajax.reload();
                    }
                } else if (target == '#profit_by_brands') {
                    if (typeof profit_by_brands_datatable == 'undefined') {
                        profit_by_brands_datatable = $('#profit_by_brands_table').DataTable({
                            processing: true,
                            serverSide: true,
                            fixedHeader: false,
                            "ajax": {
                                "url": "/reports/get-profit/brand",
                                "data": function(d) {
                                    d.start_date = $('#profit_loss_date_filter')
                                        .data('daterangepicker')
                                        .startDate.format('YYYY-MM-DD');
                                    d.end_date = $('#profit_loss_date_filter')
                                        .data('daterangepicker')
                                        .endDate.format('YYYY-MM-DD');
                                    d.location_id = $('#profit_loss_location_filter').val();
                                }
                            },
                            columns: [
                                { data: 'brand', name: 'B.name' },
                                { data: 'total_selling_price', name: 'total_selling_price', className: 'text-right' },
                                { data: 'total_cogs', name: 'total_cogs', className: 'text-right' },
                                { data: 'gross_profit', name: 'gross_profit', className: 'text-right' },
                                { data: 'margin_pct', name: 'margin_pct', className: 'text-center', searchable: false }
                            ],
                            fnDrawCallback: function(oSettings) {
                                __currency_convert_recursively($('#profit_by_brands_table'));
                            },
                            footerCallback: function(row, data, start, end, display) {
                                var total_profit = 0;
                                for (var r in data) {
                                    total_profit += $(data[r].gross_profit).data('orig-value') ?
                                        parseFloat($(data[r].gross_profit).data('orig-value')) : 0;
                                }
                                $('#profit_by_brands_table .footer_total').html(__currency_trans_from_en(total_profit));
                            }
                        });
                    } else {
                        profit_by_brands_datatable.ajax.reload();
                    }
                } else if (target == '#profit_by_locations') {
                    if (typeof profit_by_locations_datatable == 'undefined') {
                        profit_by_locations_datatable = $('#profit_by_locations_table').DataTable({
                            processing: true,
                            serverSide: true,
                            fixedHeader: false,
                            "ajax": {
                                "url": "/reports/get-profit/location",
                                "data": function(d) {
                                    d.start_date = $('#profit_loss_date_filter')
                                        .data('daterangepicker')
                                        .startDate.format('YYYY-MM-DD');
                                    d.end_date = $('#profit_loss_date_filter')
                                        .data('daterangepicker')
                                        .endDate.format('YYYY-MM-DD');
                                    d.location_id = $('#profit_loss_location_filter').val();
                                }
                            },
                            columns: [
                                { data: 'location', name: 'L.name' },
                                { data: 'total_selling_price', name: 'total_selling_price', className: 'text-right' },
                                { data: 'total_cogs', name: 'total_cogs', className: 'text-right' },
                                { data: 'gross_profit', name: 'gross_profit', className: 'text-right' },
                                { data: 'margin_pct', name: 'margin_pct', className: 'text-center', searchable: false }
                            ],
                            fnDrawCallback: function(oSettings) {
                                __currency_convert_recursively($('#profit_by_locations_table'));
                            },
                            footerCallback: function(row, data, start, end, display) {
                                var total_profit = 0;
                                for (var r in data) {
                                    total_profit += $(data[r].gross_profit).data('orig-value') ?
                                        parseFloat($(data[r].gross_profit).data('orig-value')) : 0;
                                }
                                $('#profit_by_locations_table .footer_total').html(__currency_trans_from_en(total_profit));
                            }
                        });
                    } else {
                        profit_by_locations_datatable.ajax.reload();
                    }
                } else if (target == '#profit_by_invoice') {
                    if (typeof profit_by_invoice_datatable == 'undefined') {
                        profit_by_invoice_datatable = $('#profit_by_invoice_table').DataTable({
                            processing: true,
                            serverSide: true,
                            fixedHeader: false,
                            "ajax": {
                                "url": "/reports/get-profit/invoice",
                                "data": function(d) {
                                    d.start_date = $('#profit_loss_date_filter')
                                        .data('daterangepicker')
                                        .startDate.format('YYYY-MM-DD');
                                    d.end_date = $('#profit_loss_date_filter')
                                        .data('daterangepicker')
                                        .endDate.format('YYYY-MM-DD');
                                    d.location_id = $('#profit_loss_location_filter').val();
                                }
                            },
                            columns: [
                                { data: 'invoice_no', name: 'sale.invoice_no' },
                                { data: 'customer', name: 'CU.name' },
                                { data: 'transaction_date', name: 'sale.transaction_date' },
                                { data: 'total_selling_price', name: 'total_selling_price', className: 'text-right' },
                                { data: 'company_discount', name: 'company_discount', className: 'text-right', searchable: false },
                                { data: 'dealer_discount', name: 'dealer_discount', className: 'text-right', searchable: false },
                                { data: 'total_cogs', name: 'total_cogs', className: 'text-right' },
                                { data: 'gross_profit', name: 'gross_profit', className: 'text-right' }
                            ],
                            fnDrawCallback: function(oSettings) {
                                __currency_convert_recursively($('#profit_by_invoice_table'));
                            },
                            footerCallback: function(row, data, start, end, display) {
                                var total_profit = 0;
                                for (var r in data) {
                                    total_profit += $(data[r].gross_profit).data('orig-value') ?
                                        parseFloat($(data[r].gross_profit).data('orig-value')) : 0;
                                }
                                $('#profit_by_invoice_table .footer_total').html(__currency_trans_from_en(total_profit));
                            }
                        });
                    } else {
                        profit_by_invoice_datatable.ajax.reload();
                    }
                } else if (target == '#profit_by_date') {
                    if (typeof profit_by_date_datatable == 'undefined') {
                        profit_by_date_datatable = $('#profit_by_date_table').DataTable({
                            processing: true,
                            serverSide: true,
                            fixedHeader: false,
                            "ajax": {
                                "url": "/reports/get-profit/date",
                                "data": function(d) {
                                    d.start_date = $('#profit_loss_date_filter')
                                        .data('daterangepicker')
                                        .startDate.format('YYYY-MM-DD');
                                    d.end_date = $('#profit_loss_date_filter')
                                        .data('daterangepicker')
                                        .endDate.format('YYYY-MM-DD');
                                    d.location_id = $('#profit_loss_location_filter').val();
                                }
                            },
                            columns: [
                                { data: 'transaction_date', name: 'sale.transaction_date' },
                                { data: 'total_selling_price', name: 'total_selling_price', className: 'text-right' },
                                { data: 'total_cogs', name: 'total_cogs', className: 'text-right' },
                                { data: 'gross_profit', name: 'gross_profit', className: 'text-right' },
                                { data: 'margin_pct', name: 'margin_pct', className: 'text-center', searchable: false }
                            ],
                            fnDrawCallback: function(oSettings) {
                                __currency_convert_recursively($('#profit_by_date_table'));
                            },
                            footerCallback: function(row, data, start, end, display) {
                                var total_profit = 0;
                                for (var r in data) {
                                    total_profit += $(data[r].gross_profit).data('orig-value') ?
                                        parseFloat($(data[r].gross_profit).data('orig-value')) : 0;
                                }
                                $('#profit_by_date_table .footer_total').html(__currency_trans_from_en(total_profit));
                            }
                        });
                    } else {
                        profit_by_date_datatable.ajax.reload();
                    }
                } else if (target == '#profit_by_customer') {
                    if (typeof profit_by_customers_table == 'undefined') {
                        profit_by_customers_table = $('#profit_by_customer_table').DataTable({
                            processing: true,
                            serverSide: true,
                            fixedHeader: false,
                            "ajax": {
                                "url": "/reports/get-profit/customer",
                                "data": function(d) {
                                    d.start_date = $('#profit_loss_date_filter')
                                        .data('daterangepicker')
                                        .startDate.format('YYYY-MM-DD');
                                    d.end_date = $('#profit_loss_date_filter')
                                        .data('daterangepicker')
                                        .endDate.format('YYYY-MM-DD');
                                    d.location_id = $('#profit_loss_location_filter').val();
                                }
                            },
                            columns: [
                                { data: 'customer', name: 'CU.name' },
                                { data: 'total_selling_price', name: 'total_selling_price', className: 'text-right' },
                                { data: 'total_cogs', name: 'total_cogs', className: 'text-right' },
                                { data: 'gross_profit', name: 'gross_profit', className: 'text-right' },
                                { data: 'margin_pct', name: 'margin_pct', className: 'text-center', searchable: false }
                            ],
                            fnDrawCallback: function(oSettings) {
                                __currency_convert_recursively($('#profit_by_customer_table'));
                            },
                            footerCallback: function(row, data, start, end, display) {
                                var total_profit = 0;
                                for (var r in data) {
                                    total_profit += $(data[r].gross_profit).data('orig-value') ?
                                        parseFloat($(data[r].gross_profit).data('orig-value')) : 0;
                                }
                                $('#profit_by_customer_table .footer_total').html(__currency_trans_from_en(total_profit));
                            }
                        });
                    } else {
                        profit_by_customers_table.ajax.reload();
                    }
                } else if (target == '#profit_by_service_staff') {
                    if (typeof profit_by_service_staffs_table == 'undefined') {
                        profit_by_service_staffs_table = $('#profit_by_service_staff_table').DataTable({
                            processing: true,
                            serverSide: true,
                            fixedHeader: false,
                            "ajax": {
                                "url": "/reports/get-profit/service_staff",
                                "data": function(d) {
                                    d.start_date = $('#profit_loss_date_filter')
                                        .data('daterangepicker')
                                        .startDate.format('YYYY-MM-DD');
                                    d.end_date = $('#profit_loss_date_filter')
                                        .data('daterangepicker')
                                        .endDate.format('YYYY-MM-DD');
                                    d.location_id = $('#profit_loss_location_filter').val();
                                }
                            },
                            columns: [
                                { data: 'staff_name', name: 'U.first_name' },
                                { data: 'total_selling_price', name: 'total_selling_price', className: 'text-right' },
                                { data: 'total_cogs', name: 'total_cogs', className: 'text-right' },
                                { data: 'gross_profit', name: 'gross_profit', className: 'text-right' },
                                { data: 'margin_pct', name: 'margin_pct', className: 'text-center', searchable: false }
                            ],
                            fnDrawCallback: function(oSettings) {
                                __currency_convert_recursively($('#profit_by_service_staff_table'));
                            },
                            footerCallback: function(row, data, start, end, display) {
                                var total_profit = 0;
                                for (var r in data) {
                                    total_profit += $(data[r].gross_profit).data('orig-value') ?
                                        parseFloat($(data[r].gross_profit).data('orig-value')) : 0;
                                }
                                $('#profit_by_service_staff_table .footer_total').html(__currency_trans_from_en(total_profit));
                            }
                        });
                    } else {
                        profit_by_service_staffs_table.ajax.reload();
                    }
                } else if (target == '#profit_by_day') {
                    var start_date = $('#profit_loss_date_filter')
                        .data('daterangepicker')
                        .startDate.format('YYYY-MM-DD');
                    var end_date = $('#profit_loss_date_filter')
                        .data('daterangepicker')
                        .endDate.format('YYYY-MM-DD');
                    var location_id = $('#profit_loss_location_filter').val();

                    var url = '/reports/get-profit/day?start_date=' + start_date + '&end_date=' + end_date +
                        '&location_id=' + location_id;
                    $.ajax({
                        url: url,
                        dataType: 'html',
                        success: function(result) {
                            $('#profit_by_day').html(result);
                            profit_by_days_table = $('#profit_by_day_table').DataTable({
                                "searching": false,
                                'paging': false,
                                'ordering': false,
                            });
                            __currency_convert_recursively($('#profit_by_day_table'));
                        },
                    });
                } else if (target == '#profit_by_products') {
                    profit_by_products_table.ajax.reload();
                }
                $("a.btn").removeClass("btn btn-default buttons-excel buttons-html5");
            });
        });
    </script>

@endsection
