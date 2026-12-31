@extends('layouts.app')
@section('title', __('lang_v1.all_sales'))

@section('content')
    <style>
        .sell-page-wrapper {
            font-family: inherit;
        }
        .sell-header-card {
            background: rgba(255, 255, 255, 0.88);
            backdrop-filter: blur(14px);
            -webkit-backdrop-filter: blur(14px);
            border-radius: 16px;
            padding: 16px 20px;
            margin-bottom: 16px;
            box-shadow: 0 6px 20px rgba(8, 47, 73, 0.06);
            border: 1px solid rgba(8, 145, 178, 0.18);
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 12px;
        }
        .sell-header-title {
            display: flex;
            align-items: center;
            gap: 12px;
        }
        .sell-header-icon {
            width: 42px;
            height: 42px;
            border-radius: 11px;
            background: linear-gradient(135deg, #0891b2 0%, #0d9488 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            color: #ffffff;
            font-size: 18px;
            box-shadow: 0 4px 12px rgba(8, 145, 178, 0.25);
        }
        .sell-header-text h1 {
            margin: 0;
            font-size: 20px;
            font-weight: 800;
            color: #083344;
            line-height: 1.2;
        }
        .sell-header-text p {
            margin: 2px 0 0 0;
            font-size: 12px;
            color: #52707d;
        }
        .sell-header-right {
            display: flex;
            align-items: center;
            flex-wrap: wrap;
            gap: 10px;
        }
        .sell-quick-dates {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            background: #f0f8fa;
            padding: 4px;
            border-radius: 10px;
            border: 1px solid #d4eaf0;
        }
        .sell-qdate-btn {
            border: none;
            background: transparent;
            color: #155e75;
            font-size: 12px;
            font-weight: 700;
            padding: 5px 12px;
            border-radius: 7px;
            cursor: pointer;
            transition: all 0.15s ease;
            white-space: nowrap;
        }
        .sell-qdate-btn:hover {
            background: rgba(8, 145, 178, 0.10);
            color: #083344;
        }
        .sell-qdate-btn.active {
            background: linear-gradient(135deg, #0891b2, #0d9488);
            color: #ffffff;
            box-shadow: 0 3px 8px rgba(8, 145, 178, 0.24);
        }
        .sell-active-period-pill {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 5px 11px;
            border-radius: 999px;
            background: rgba(8, 145, 178, 0.10);
            border: 1px solid rgba(8, 145, 178, 0.20);
            color: #0e7490;
            font-size: 11.5px;
            font-weight: 700;
            font-variant-numeric: tabular-nums;
            white-space: nowrap;
        }
        .sell-btn-add {
            background: linear-gradient(135deg, #0891b2 0%, #0d9488 100%);
            color: #ffffff !important;
            font-weight: 700;
            padding: 8px 16px;
            border-radius: 10px;
            border: none;
            display: inline-flex;
            align-items: center;
            gap: 7px;
            box-shadow: 0 4px 12px rgba(8, 145, 178, 0.25);
            transition: all 0.2s ease;
            text-decoration: none !important;
            font-size: 13px;
            white-space: nowrap;
        }
        .sell-btn-add:hover {
            transform: translateY(-1px);
            box-shadow: 0 6px 16px rgba(8, 145, 178, 0.35);
            color: #ffffff !important;
        }

        /* KPI Matrix — Clean Single 6-Card Row on Desktop */
        .sell-kpi-grid {
            display: grid;
            grid-template-columns: repeat(6, minmax(0, 1fr));
            gap: 12px;
            margin-bottom: 16px;
        }
        @media (max-width: 1279px) {
            .sell-kpi-grid { grid-template-columns: repeat(3, minmax(0, 1fr)); }
        }
        @media (max-width: 767px) {
            .sell-kpi-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        }
        .sell-kpi-card {
            background: rgba(255, 255, 255, 0.92);
            border-radius: 14px;
            padding: 14px 16px;
            border: 1px solid rgba(8, 145, 178, 0.16);
            box-shadow: 0 4px 14px rgba(8, 47, 73, 0.04);
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            position: relative;
            overflow: hidden;
            min-width: 0;
        }
        .sell-kpi-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 3px;
        }
        .sell-kpi-sales::before { background: #0891b2; }
        .sell-kpi-paid::before { background: #059669; }
        .sell-kpi-due::before { background: #dc2626; }
        .sell-kpi-dealer-discount::before { background: #0e7490; }
        .sell-kpi-company-discount::before { background: #0d9488; }
        .sell-kpi-damage::before { background: #dc2626; }

        .sell-kpi-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 6px;
            margin-bottom: 8px;
        }
        .sell-kpi-title {
            font-size: 11px;
            font-weight: 800;
            color: #476876;
            text-transform: uppercase;
            letter-spacing: 0.03em;
        }
        .sell-kpi-icon-wrap {
            width: 28px;
            height: 28px;
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 12.5px;
            flex-shrink: 0;
        }
        .sell-kpi-sales .sell-kpi-icon-wrap { background: rgba(8, 145, 178, 0.12); color: #0891b2; }
        .sell-kpi-paid .sell-kpi-icon-wrap { background: rgba(5, 150, 105, 0.12); color: #059669; }
        .sell-kpi-due .sell-kpi-icon-wrap { background: rgba(220, 38, 38, 0.10); color: #dc2626; }
        .sell-kpi-dealer-discount .sell-kpi-icon-wrap { background: rgba(14, 116, 144, 0.10); color: #0e7490; }
        .sell-kpi-company-discount .sell-kpi-icon-wrap { background: rgba(13, 148, 136, 0.12); color: #0d9488; }
        .sell-kpi-damage .sell-kpi-icon-wrap { background: rgba(220, 38, 38, 0.10); color: #dc2626; }

        .sell-kpi-value {
            font-size: clamp(15px, 1.25vw, 18px);
            font-weight: 800;
            color: #083344;
            line-height: 1.2;
            white-space: nowrap;
            font-variant-numeric: tabular-nums;
        }
        .sell-kpi-sub {
            margin-top: 6px;
            font-size: 11px;
            color: #64828f;
            display: flex;
            align-items: center;
            gap: 4px;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        /* Modern Table Card */
        .sell-table-card {
            background: #ffffff;
            border-radius: 16px;
            box-shadow: 0 4px 20px -2px rgba(0, 0, 0, 0.05), 0 2px 6px -1px rgba(0, 0, 0, 0.02);
            border: 1px solid #e2e8f0;
            overflow: hidden;
            padding: 20px 22px;
        }
        #sell_table_wrapper {
            padding: 0 !important;
        }
        #sell_table_wrapper .row:first-child,
        #sell_table_wrapper > .dt-top-bar {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 10px 14px;
            margin-bottom: 12px;
        }
        #sell_table_wrapper .dataTables_length,
        #sell_table_wrapper .dt-buttons,
        #sell_table_wrapper .dataTables_filter {
            float: none !important;
            margin: 0 !important;
            width: auto !important;
            display: inline-flex;
            align-items: center;
            flex-wrap: wrap;
            gap: 6px;
        }
        #sell_table_wrapper .dataTables_length label,
        #sell_table_wrapper .dataTables_filter label {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            margin: 0 !important;
            white-space: nowrap;
        }
        .dataTables_wrapper .dt-buttons {
            margin-bottom: 14px;
            display: inline-flex;
            gap: 6px;
            flex-wrap: wrap;
        }
        .dataTables_wrapper .dt-buttons .btn {
            background: #f8fafc !important;
            border: 1px solid #cbd5e1 !important;
            color: #334155 !important;
            font-size: 12px !important;
            font-weight: 600 !important;
            border-radius: 8px !important;
            padding: 5px 12px !important;
            box-shadow: 0 1px 2px 0 rgba(0, 0, 0, 0.04);
            transition: all 0.15s ease;
        }
        .dataTables_wrapper .dt-buttons .btn:hover {
            background: #f1f5f9 !important;
            border-color: #94a3b8 !important;
            color: #0f172a !important;
            transform: translateY(-1px);
        }
        .dataTables_wrapper .dataTables_filter {
            margin-bottom: 14px;
        }
        .dataTables_wrapper .dataTables_filter input {
            border: 1.5px solid #cbd5e1 !important;
            border-radius: 20px !important;
            padding: 6px 16px !important;
            font-size: 12.5px !important;
            outline: none !important;
            transition: all 0.2s ease;
            background: #f8fafc;
            min-width: 220px;
        }
        .dataTables_wrapper .dataTables_filter input:focus {
            border-color: #6366f1 !important;
            background: #ffffff !important;
            box-shadow: 0 0 0 3px rgba(99, 102, 241, 0.15) !important;
        }
        .dataTables_wrapper .dataTables_length select {
            border: 1.5px solid #cbd5e1 !important;
            border-radius: 8px !important;
            padding: 4px 8px !important;
            font-size: 12.5px !important;
            outline: none !important;
            background: #f8fafc;
        }
        #sell_table {
            border-collapse: separate !important;
            border-spacing: 0 !important;
            width: 100% !important;
            border: 1px solid #e2e8f0 !important;
            border-radius: 12px;
            overflow: hidden;
            margin-top: 6px !important;
        }
        #sell_table thead th {
            background: #f8fafc !important;
            color: #334155 !important;
            font-weight: 700 !important;
            font-size: 11.5px !important;
            text-transform: uppercase !important;
            letter-spacing: 0.04em !important;
            padding: 13px 14px !important;
            border-bottom: 2px solid #cbd5e1 !important;
            border-top: none !important;
            white-space: nowrap;
        }
        #sell_table tbody td {
            padding: 12px 14px !important;
            font-size: 12.5px !important;
            color: #1e293b !important;
            border-color: #f1f5f9 !important;
            vertical-align: middle !important;
        }
        #sell_table tbody tr {
            transition: background 0.15s ease;
        }
        #sell_table tbody tr:hover {
            background-color: #f1f5f9 !important;
        }
        #sell_table tfoot tr {
            background: #f8fafc !important;
            border-top: 2px solid #cbd5e1 !important;
        }
        #sell_table tfoot td {
            padding: 13px 14px !important;
            font-size: 12px !important;
            font-weight: 800 !important;
            color: #0f172a !important;
            vertical-align: middle !important;
            border-top: 2px solid #cbd5e1 !important;
            border-color: #e2e8f0 !important;
        }
        .dataTables_paginate .paginate_button.current, 
        .dataTables_paginate .paginate_button.current:hover {
            background: linear-gradient(135deg, #4f46e5 0%, #3b82f6 100%) !important;
            border-color: #4f46e5 !important;
            color: #ffffff !important;
            border-radius: 8px !important;
            font-weight: 700 !important;
        }
        .dataTables_paginate .paginate_button {
            border-radius: 8px !important;
            font-size: 12px !important;
        }

        /* Status & Badges styling */
        .badge-pill-status {
            display: inline-flex;
            align-items: center;
            padding: 4px 10px;
            border-radius: 9999px;
            font-size: 11px;
            font-weight: 700;
            line-height: 1;
        }
    </style>

    <div class="sell-page-wrapper">
        <!-- Modern Header Banner -->
        <section class="content-header no-print" style="padding: 15px 15px 0 15px;">
            <div class="sell-header-card">
                <div class="sell-header-title">
                    <div class="sell-header-icon">
                        <i class="fas fa-file-invoice-dollar"></i>
                    </div>
                    <div class="sell-header-text">
                        <h1>@lang('sale.sells')</h1>
                        <p>Showing daily invoices by default — switch period anytime to review past dates.</p>
                    </div>
                </div>
                <div class="sell-header-right">
                    <div class="sell-quick-dates" id="sell_quick_date_tabs" role="group" aria-label="Sales Date Filter">
                        <button type="button" class="sell-qdate-btn active" data-range="today">Today</button>
                        <button type="button" class="sell-qdate-btn" data-range="yesterday">Yesterday</button>
                        <button type="button" class="sell-qdate-btn" data-range="this_month">This Month</button>
                        <button type="button" class="sell-qdate-btn" data-range="all">All Time</button>
                    </div>
                    <span class="sell-active-period-pill" id="sell_active_period_label">
                        <i class="fa fa-calendar-day"></i>
                        <span>Today</span>
                    </span>
                    @can('direct_sell.access')
                        <a class="sell-btn-add" href="{{ action([\App\Http\Controllers\SellController::class, 'create']) }}">
                            <i class="fas fa-plus-circle"></i> @lang('messages.add') Sale
                        </a>
                    @endcan
                </div>
            </div>
        </section>

        <!-- Main content -->
        <section class="content no-print" style="padding-top: 0;">
            <!-- KPI Summary Matrix -->
            <div class="sell-kpi-grid">
                <div class="sell-kpi-card sell-kpi-sales">
                    <div class="sell-kpi-header">
                        <span class="sell-kpi-title">Total Sales</span>
                        <div class="sell-kpi-icon-wrap"><i class="fas fa-chart-line"></i></div>
                    </div>
                    <div class="sell-kpi-value" id="kpi_total_sales">0.00</div>
                    <div class="sell-kpi-sub"><i class="fas fa-check-circle"></i> Invoiced Volume</div>
                </div>

                <div class="sell-kpi-card sell-kpi-paid">
                    <div class="sell-kpi-header">
                        <span class="sell-kpi-title">Total Paid</span>
                        <div class="sell-kpi-icon-wrap"><i class="fas fa-hand-holding-usd"></i></div>
                    </div>
                    <div class="sell-kpi-value text-green" id="kpi_total_paid">0.00</div>
                    <div class="sell-kpi-sub"><i class="fas fa-shield-alt"></i> Realized Collections</div>
                </div>

                <div class="sell-kpi-card sell-kpi-due">
                    <div class="sell-kpi-header">
                        <span class="sell-kpi-title">Total Due</span>
                        <div class="sell-kpi-icon-wrap"><i class="fas fa-clock"></i></div>
                    </div>
                    <div class="sell-kpi-value" id="kpi_total_due" style="color: #dc2626;">0.00</div>
                    <div class="sell-kpi-sub"><i class="fas fa-exclamation-triangle"></i> Pending Receivables</div>
                </div>

                <div class="sell-kpi-card sell-kpi-dealer-discount">
                    <div class="sell-kpi-header">
                        <span class="sell-kpi-title">Dealer Discount</span>
                        <div class="sell-kpi-icon-wrap"><i class="fas fa-user-tag"></i></div>
                    </div>
                    <div class="sell-kpi-value" id="kpi_dealer_discount" style="color: #0e7490;">0.00</div>
                    <div class="sell-kpi-sub"><i class="fas fa-tag"></i> Dealer Concessions</div>
                </div>

                <div class="sell-kpi-card sell-kpi-company-discount">
                    <div class="sell-kpi-header">
                        <span class="sell-kpi-title">Company Discount</span>
                        <div class="sell-kpi-icon-wrap"><i class="fas fa-building"></i></div>
                    </div>
                    <div class="sell-kpi-value" id="kpi_company_discount" style="color: #0891b2;">0.00</div>
                    <div class="sell-kpi-sub"><i class="fas fa-percentage"></i> Company Subsidies</div>
                </div>

                <div class="sell-kpi-card sell-kpi-damage">
                    <div class="sell-kpi-header">
                        <span class="sell-kpi-title">Damages</span>
                        <div class="sell-kpi-icon-wrap"><i class="fas fa-box-open"></i></div>
                    </div>
                    <div class="sell-kpi-value text-red" id="kpi_total_damage">0.00</div>
                    <div class="sell-kpi-sub"><i class="fas fa-exclamation-circle"></i> Products Damage Value</div>
                </div>
            </div>

            <!-- Filters -->
            @component('components.filters', ['title' => __('report.filters')])
                @include('sell.partials.sell_list_filters')
                @if ($payment_types)
                    <div class="col-md-3">
                        <div class="form-group">
                            {!! Form::label('payment_method', __('lang_v1.payment_method') . ':') !!}
                            {!! Form::select('payment_method', $payment_types, null, [
                                'class' => 'form-control select2',
                                'style' => 'width:100%',
                                'placeholder' => __('lang_v1.all'),
                            ]) !!}
                        </div>
                    </div>
                @endif

                @if (!empty($sources))
                    <div class="col-md-3">
                        <div class="form-group">
                            {!! Form::label('sell_list_filter_source', __('lang_v1.sources') . ':') !!}

                            {!! Form::select('sell_list_filter_source', $sources, null, [
                                'class' => 'form-control select2',
                                'style' => 'width:100%',
                                'placeholder' => __('lang_v1.all'),
                            ]) !!}
                        </div>
                    </div>
                @endif
            @endcomponent

            <!-- Table Card -->
            <div class="sell-table-card">
                @if (auth()->user()->can('direct_sell.view') ||
                        auth()->user()->can('view_own_sell_only') ||
                        auth()->user()->can('view_commission_agent_sell'))
                    @php
                        $custom_labels = json_decode(session('business.custom_labels'), true);
                    @endphp
                    <table class="table table-bordered table-striped ajax_view" id="sell_table" style="width: 100%;">
                        <thead>
                            <tr>
                                <th>@lang('messages.action')</th>
                                <th>@lang('messages.date')</th>
                                <th>@lang('sale.invoice_no')</th>
                                <th>@lang('sale.customer_name')</th>
                                <th>@lang('lang_v1.contact_no')</th>
                                <th>@lang('sale.payment_status')</th>
                                <th class="text-right">Dealer Discount</th>
                                <th class="text-right">Company Discount</th>
                                <th class="text-right">Damage Amount</th>
                                <th class="text-right">@lang('sale.total_amount')</th>
                                <th class="text-right">@lang('sale.total_paid')</th>
                                <th class="text-right">@lang('lang_v1.sell_due')</th>
                                <th class="text-center">@lang('lang_v1.total_items')</th>
                            </tr>
                        </thead>
                        <tbody></tbody>
                        <tfoot>
                            <tr class="bg-gray font-17 footer-total text-center">
                                <td><strong>Page Total:</strong></td>
                                <td></td>
                                <td></td>
                                <td></td>
                                <td></td>
                                <td class="footer_payment_status_count"></td>
                                <td class="footer_discount_amount text-right"></td>
                                <td class="footer_company_discount_amount text-right"></td>
                                <td class="footer_products_damage_amount text-right"></td>
                                <td class="footer_sale_total text-right"></td>
                                <td class="footer_total_paid text-right"></td>
                                <td class="footer_total_remaining text-right"></td>
                                <td></td>
                            </tr>
                        </tfoot>
                    </table>
                @endif
            </div>
        </section>
    </div>
    <!-- /.content -->
    <div class="modal fade payment_modal" tabindex="-1" role="dialog" aria-labelledby="gridSystemModalLabel">
    </div>

    <div class="modal fade edit_payment_modal" tabindex="-1" role="dialog" aria-labelledby="gridSystemModalLabel">
    </div>

    <!-- This will be printed -->
    <section class="invoice print_section" id="receipt_section">
    </section> 

@stop

@section('javascript')
    <script type="text/javascript">
        $(document).ready(function() {
            // Default All Sales to TODAY so each day opens fresh with today's invoices & totals
            var sellDateSettings = $.extend(true, {}, dateRangeSettings, {
                startDate: moment(),
                endDate: moment()
            });

            function updateSellPeriodBadge(labelText, activeRangeKey) {
                $('#sell_active_period_label span').text(labelText);
                $('#sell_quick_date_tabs .sell-qdate-btn').removeClass('active');
                if (activeRangeKey) {
                    $('#sell_quick_date_tabs .sell-qdate-btn[data-range="' + activeRangeKey + '"]').addClass('active');
                }
            }

            function applySellQuickRange(rangeKey, shouldReload) {
                var picker = $('#sell_list_filter_date_range').data('daterangepicker');
                if (rangeKey === 'all') {
                    $('#sell_list_filter_date_range').val('');
                    updateSellPeriodBadge('All Time', 'all');
                } else {
                    var s = moment();
                    var e = moment();
                    var label = 'Today · ' + s.format(moment_date_format);
                    if (rangeKey === 'yesterday') {
                        s = moment().subtract(1, 'days');
                        e = moment().subtract(1, 'days');
                        label = 'Yesterday · ' + s.format(moment_date_format);
                    } else if (rangeKey === 'this_month') {
                        s = moment().startOf('month');
                        e = moment().endOf('month');
                        label = s.format(moment_date_format) + ' ~ ' + e.format(moment_date_format);
                    }
                    if (picker) {
                        picker.setStartDate(s);
                        picker.setEndDate(e);
                    }
                    $('#sell_list_filter_date_range').val(s.format(moment_date_format) + ' ~ ' + e.format(moment_date_format));
                    updateSellPeriodBadge(label, rangeKey);
                }
                if (shouldReload && typeof sell_table !== 'undefined') {
                    sell_table.ajax.reload();
                }
            }

            // Initialize Date Range Picker defaulted to Today
            $('#sell_list_filter_date_range').daterangepicker(
                sellDateSettings,
                function(start, end) {
                    var rangeText = start.format(moment_date_format) + ' ~ ' + end.format(moment_date_format);
                    $('#sell_list_filter_date_range').val(rangeText);
                    var todayStr = moment().format('YYYY-MM-DD');
                    var yestStr = moment().subtract(1, 'days').format('YYYY-MM-DD');
                    var sStr = start.format('YYYY-MM-DD');
                    var eStr = end.format('YYYY-MM-DD');
                    if (sStr === todayStr && eStr === todayStr) {
                        updateSellPeriodBadge('Today · ' + start.format(moment_date_format), 'today');
                    } else if (sStr === yestStr && eStr === yestStr) {
                        updateSellPeriodBadge('Yesterday · ' + start.format(moment_date_format), 'yesterday');
                    } else if (sStr === moment().startOf('month').format('YYYY-MM-DD') && eStr === moment().endOf('month').format('YYYY-MM-DD')) {
                        updateSellPeriodBadge(rangeText, 'this_month');
                    } else {
                        updateSellPeriodBadge(rangeText, null);
                    }
                    sell_table.ajax.reload();
                }
            );
            $('#sell_list_filter_date_range').on('cancel.daterangepicker', function(ev, picker) {
                $('#sell_list_filter_date_range').val('');
                updateSellPeriodBadge('All Time', 'all');
                sell_table.ajax.reload();
            });

            // Apply Today immediately BEFORE DataTable initializes so initial load fetches ONLY Today
            applySellQuickRange('today', false);

            $(document).on('click', '#sell_quick_date_tabs .sell-qdate-btn', function() {
                applySellQuickRange($(this).data('range'), true);
            });

            sell_table = $('#sell_table').DataTable({
                processing: true,
                serverSide: true,
                fixedHeader: false,
                aaSorting: [
                    [1, 'desc']
                ],
                "ajax": {
                    "url": "/sells",
                    "data": function(d) {
                        if ($('#sell_list_filter_date_range').val()) {
                            var start = $('#sell_list_filter_date_range').data('daterangepicker')
                                .startDate.format('YYYY-MM-DD');
                            var end = $('#sell_list_filter_date_range').data('daterangepicker').endDate
                                .format('YYYY-MM-DD');
                            d.start_date = start;
                            d.end_date = end;
                        }
                        d.is_direct_sale = 1;

                        d.location_id = $('#sell_list_filter_location_id').val();
                        d.customer_id = $('#sell_list_filter_customer_id').val();
                        d.payment_status = $('#sell_list_filter_payment_status').val();
                        d.created_by = $('#created_by').val();
                        d.sales_cmsn_agnt = $('#sales_cmsn_agnt').val();
                        d.service_staffs = $('#service_staffs').val();

                        if ($('#shipping_status').length) {
                            d.shipping_status = $('#shipping_status').val();
                        }

                        if ($('#sell_list_filter_source').length) {
                            d.source = $('#sell_list_filter_source').val();
                        }

                        if ($('#only_subscriptions').is(':checked')) {
                            d.only_subscriptions = 1;
                        }

                        if ($('#payment_method').length) {
                            d.payment_method = $('#payment_method').val();
                        }

                        d = __datatable_ajax_callback(d);
                    }
                },
                scrollY: "75vh",
                scrollX: true,
                scrollCollapse: true,
                columns: [
                    {
                        data: 'action',
                        name: 'action',
                        orderable: false,
                        "searchable": false
                    },
                    {
                        data: 'transaction_date',
                        name: 'transaction_date'
                    },
                    {
                        data: 'invoice_no',
                        name: 'invoice_no'
                    },
                    {
                        data: 'conatct_name',
                        name: 'conatct_name'
                    },
                    {
                        data: 'mobile',
                        name: 'contacts.mobile'
                    },
                    {
                        data: 'payment_status',
                        name: 'payment_status'
                    },
                    {
                        data: 'discount_amount',
                        name: 'discount_amount',
                        className: 'text-right'
                    },
                    {
                        data: 'company_discount_amount',
                        name: 'company_discount_amount',
                        className: 'text-right'
                    },
                    {
                        data: 'products_damage_amount',
                        name: 'products_damage_amount',
                        className: 'text-right'
                    },
                    {
                        data: 'final_total',
                        name: 'final_total',
                        className: 'text-right font-bold'
                    },
                    {
                        data: 'total_paid',
                        name: 'total_paid',
                        searchable: false,
                        className: 'text-right text-green font-bold'
                    },
                    {
                        data: 'total_remaining',
                        name: 'total_remaining',
                        className: 'text-right text-red font-bold'
                    },
                    {
                        data: 'total_items',
                        name: 'total_items',
                        searchable: false,
                        className: 'text-center'
                    }
                ],
                "fnDrawCallback": function(oSettings) {
                    __currency_convert_recursively($('#sell_table'));
                    if (oSettings && oSettings.json && oSettings.json.grand_totals) {
                        var gt = oSettings.json.grand_totals;
                        $('#kpi_total_sales').html(__currency_trans_from_en(gt.total_sales || 0, true));
                        $('#kpi_total_paid').html(__currency_trans_from_en(gt.total_paid || 0, true));
                        $('#kpi_total_due').html(__currency_trans_from_en(gt.total_due || 0, true));
                        $('#kpi_dealer_discount').html(__currency_trans_from_en(gt.dealer_discount || 0, true));
                        $('#kpi_company_discount').html(__currency_trans_from_en(gt.company_discount || 0, true));
                        $('#kpi_total_damage').html(__currency_trans_from_en(gt.damage_amount || 0, true));
                    }
                    if (typeof sell_table !== 'undefined') {
                        sell_table.columns.adjust();
                    }
                },
                "footerCallback": function(row, data, start, end, display) {
                    var footer_sale_total = 0;
                    var footer_total_paid = 0;
                    var footer_total_remaining = 0;
                    var footer_discount_amount = 0;
                    var footer_company_discount_amount = 0;
                    var footer_products_damage_amount = 0;
                    for (var r in data) {
                        footer_sale_total += $(data[r].final_total).data('orig-value') ? parseFloat($(
                            data[r].final_total).data('orig-value')) : 0;
                        footer_total_paid += $(data[r].total_paid).data('orig-value') ? parseFloat($(
                            data[r].total_paid).data('orig-value')) : 0;
                        footer_total_remaining += $(data[r].total_remaining).data('orig-value') ?
                            parseFloat($(data[r].total_remaining).data('orig-value')) : 0;
                        var dealer_disc = data[r].discount_amount || data[r].dealer_discount_amount || '';
                        footer_discount_amount += $(dealer_disc).data('orig-value') ? parseFloat($(dealer_disc).data('orig-value')) : 0;
                        var comp_disc = data[r].company_discount_amount || data[r].company_discount || '';
                        footer_company_discount_amount += $(comp_disc).data('orig-value') ? parseFloat($(comp_disc).data('orig-value')) : 0;
                        var dmg_amt = data[r].products_damage_amount || data[r].damage_amount || '';
                        footer_products_damage_amount += $(dmg_amt).data('orig-value') ? parseFloat($(dmg_amt).data('orig-value')) : 0;
                    }

                    $('.footer_total_remaining').html(__currency_trans_from_en(footer_total_remaining));
                    $('.footer_total_paid').html(__currency_trans_from_en(footer_total_paid));
                    $('.footer_sale_total').html(__currency_trans_from_en(footer_sale_total));

                    $('.footer_discount_amount').html(__currency_trans_from_en(footer_discount_amount));
                    $('.footer_company_discount_amount').html(__currency_trans_from_en(footer_company_discount_amount));
                    $('.footer_products_damage_amount').html(__currency_trans_from_en(footer_products_damage_amount));

                    // Fallback KPI sync only if server grand_totals not present
                    var dtJson = typeof sell_table !== 'undefined' && sell_table.ajax && sell_table.ajax.json ? sell_table.ajax.json() : null;
                    if (!dtJson || !dtJson.grand_totals) {
                        $('#kpi_total_sales').html(__currency_trans_from_en(footer_sale_total, true));
                        $('#kpi_total_paid').html(__currency_trans_from_en(footer_total_paid, true));
                        $('#kpi_total_due').html(__currency_trans_from_en(footer_total_remaining, true));
                        $('#kpi_dealer_discount').html(__currency_trans_from_en(footer_discount_amount, true));
                        $('#kpi_company_discount').html(__currency_trans_from_en(footer_company_discount_amount, true));
                        $('#kpi_total_damage').html(__currency_trans_from_en(footer_products_damage_amount, true));
                    }

                    $('.footer_payment_status_count').html(__count_status(data, 'payment_status'));
                    $('.service_type_count').html(__count_status(data, 'types_of_service_name'));
                    $('.payment_method_count').html(__count_status(data, 'payment_methods'));
                },
                createdRow: function(row, data, dataIndex) {
                    $(row).find('td:eq(5)').attr('class', 'clickable_td');
                }
            });

            $(document).on('change',
                '#sell_list_filter_location_id, #sell_list_filter_customer_id, #sell_list_filter_payment_status, #created_by, #sales_cmsn_agnt, #service_staffs, #shipping_status, #sell_list_filter_source, #payment_method',
                function() {
                    sell_table.ajax.reload();
                });

            $('#only_subscriptions').on('ifChanged', function(event) {
                sell_table.ajax.reload();
            });
        });
    </script>
    <script src="{{ asset('js/payment.js?v=' . $asset_v) }}"></script>
@endsection
