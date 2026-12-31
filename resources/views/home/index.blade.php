@extends('layouts.app')
@section('title', __('home.home'))

@section('content')

    <!-- ==================== CLEAN GLASS WATER DASHBOARD HEADER ==================== -->
    <div class="tw-px-5 tw-pt-4">
        <div class="gw-dash-header">
            <div class="gw-dash-title-wrap">
                <h1 class="gw-dash-title">
                    {{ rtrim(trim(str_replace('👋', '', __('home.welcome_message', ['name' => Session::get('user.first_name')]))), ',') }}
                </h1>
                <div class="gw-dash-today-pill">
                    <i class="fa fa-bolt"></i>
                    <span>Today: <strong class="tabular-nums">৳ {{ number_format($today_sales ?? 0, 2) }}</strong> ({{ $today_invoices_count ?? 0 }} invoices)</span>
                </div>
            </div>

            @if (auth()->user()->can('dashboard.data') && $is_admin)
                <div class="gw-dash-controls">
                    @if (count($all_locations) > 1)
                        <div style="min-width: 170px;">
                            {!! Form::select('dashboard_location', $all_locations, null, [
                                'class' => 'form-control select2',
                                'placeholder' => __('lang_v1.select_location'),
                                'id' => 'dashboard_location',
                                'style' => 'width: 100%;'
                            ]) !!}
                        </div>
                    @endif

                    <button type="button" id="dashboard_date_filter" class="gw-date-btn">
                        <i class="fa fa-calendar-alt"></i>
                        <span>{{ __('messages.filter_by_date') }}</span>
                        <i class="fa fa-chevron-down" style="font-size: 10px; opacity: 0.65;"></i>
                    </button>

                    @can('sell.create')
                        <a href="{{ action([\App\Http\Controllers\SellPosController::class, 'create']) }}" class="gw-primary-cta">
                            <i class="fa fa-cash-register"></i> New POS Invoice
                        </a>
                    @endcan
                </div>
            @endif
        </div>
    </div>

    @if (auth()->user()->can('dashboard.data'))
        <!-- ==================== 1. FOCUSED 4-CARD GLASS WATER KPI ROW ==================== -->
        <div class="tw-px-5" style="margin-top: 16px;">
            <div class="row gw-kpi-row">
                <!-- KPI 1: Market Sales (TP) -->
                <div class="col-lg-3 col-md-6 col-sm-6 col-xs-12" style="margin-bottom: 16px;">
                    <div class="gw-kpi-card">
                        <div class="gw-kpi-top">
                            <span class="gw-kpi-label">Market Sales (TP)</span>
                            <span class="gw-period-tag"><span class="dealership_invoices_count">...</span> Inv</span>
                        </div>
                        <h2 class="total_sell gw-kpi-value tabular-nums">৳ 0.00</h2>
                        <div class="gw-kpi-foot">
                            <span class="gw-kpi-meta">Selected period</span>
                            <a href="{{ action([\App\Http\Controllers\SellController::class, 'index']) }}" class="gw-kpi-link">All Sells &rarr;</a>
                        </div>
                    </div>
                </div>

                <!-- KPI 2: Realized Gross Profit & Margin (Incl. Company Subsidy) -->
                <div class="col-lg-3 col-md-6 col-sm-6 col-xs-12" style="margin-bottom: 16px;">
                    <div class="gw-kpi-card">
                        <div class="gw-kpi-top">
                            <span class="gw-kpi-label">Realized Gross Profit</span>
                            <span class="gw-period-tag dealership_margin_badge"><span class="dealership_margin_pct">...</span></span>
                        </div>
                        <h2 class="dealership_gross_profit gw-kpi-value tabular-nums">৳ 0.00</h2>
                        <div class="gw-kpi-foot">
                            <span class="gw-kpi-meta" title="Realized Revenue = Gross Sales - Dealer Discount (= Net Invoiced + Company Subsidy)">
                                Rev: <strong class="dealership_realized tabular-nums">৳ 0.00</strong> · Sub: <strong class="dealership_subsidies tabular-nums">৳ 0.00</strong>
                                <span class="principal_realized_badge" style="display:none;"></span>
                                <span class="principal_outstanding_badge" style="display:none;"></span>
                            </span>
                            <a href="{{ action([\App\Http\Controllers\DealershipController::class, 'reportCompanyProfitability']) }}" class="gw-kpi-link">Matrix &rarr;</a>
                        </div>
                    </div>
                </div>

                <!-- KPI 3: Market Outstanding Due (Red Alert Accent Only for Due) -->
                <div class="col-lg-3 col-md-6 col-sm-6 col-xs-12" style="margin-bottom: 16px;">
                    <div class="gw-kpi-card gw-kpi-alert">
                        <div class="gw-kpi-top">
                            <span class="gw-kpi-label">Market Due</span>
                            <span class="gw-period-tag gw-tag-alert">Receivables</span>
                        </div>
                        <h2 class="invoice_due gw-kpi-value gw-val-alert tabular-nums">৳ 0.00</h2>
                        <div class="gw-kpi-foot">
                            <span class="gw-kpi-meta">Selected period</span>
                            <a href="{{ action([\App\Http\Controllers\DealershipController::class, 'reportCompanyDueAging']) }}" class="gw-kpi-link">Due Aging &rarr;</a>
                        </div>
                    </div>
                </div>

                <!-- KPI 4: Live Warehouse Stock Valuation (DP Cost + Damage + Free Goods Amt) -->
                <div class="col-lg-3 col-md-6 col-sm-6 col-xs-12" style="margin-bottom: 16px;">
                    <div class="gw-kpi-card">
                        <div class="gw-kpi-top">
                            <span class="gw-kpi-label">Warehouse Stock (DP)</span>
                            <span class="gw-period-tag">Live Today</span>
                        </div>
                        <h2 class="gw-kpi-value tabular-nums">৳ {{ number_format($total_stock_dp_value ?? 0, 2) }}</h2>
                        <div class="gw-kpi-foot">
                            @if(($damage_capital ?? 0) > 0 || ($free_goods_amount_capital ?? 0) > 0)
                                <span class="gw-kpi-meta tabular-nums">
                                    Stock <strong>৳ {{ number_format($base_stock_dp_value ?? 0, 0) }}</strong>
                                    @if(($damage_capital ?? 0) > 0)
                                        + Dmg <strong>৳ {{ number_format($damage_capital, 0) }}</strong>
                                    @endif
                                    @if(($free_goods_amount_capital ?? 0) > 0)
                                        + Free <strong>৳ {{ number_format($free_goods_amount_capital, 0) }}</strong>
                                    @endif
                                </span>
                            @else
                                <span class="gw-kpi-meta">{{ $total_companies_count ?? 0 }} Companies · {{ $total_dsrs_count ?? 0 }} DSRs</span>
                            @endif
                            <a href="{{ action([\App\Http\Controllers\DealershipController::class, 'reportCompanyStock']) }}" class="gw-kpi-link">Stock &rarr;</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- ==================== 2. PERIOD-ALIGNED DEALERSHIP TABLES ==================== -->
        <div class="tw-px-5" style="margin-top: 4px;">
            <div class="row">
                <!-- Left Widget: Principal Companies Performance & Subsidy Matrix -->
                <div class="col-lg-6 col-md-12" style="margin-bottom: 20px;">
                    <div class="gw-panel">
                        <div class="gw-panel-header">
                            <div>
                                <h3 class="gw-panel-title">
                                    <i class="fa fa-building"></i> Principal Companies Performance
                                </h3>
                                <span class="gw-period-sub">Sales &amp; Margin: {{ $dash_period_label ?? date('M Y') }} · Stock: Live Today</span>
                            </div>
                            <a href="{{ action([\App\Http\Controllers\DealershipController::class, 'reportCompanyProfitability']) }}" class="gw-panel-action">
                                All {{ $total_companies_count ?? 0 }} Companies &rarr;
                            </a>
                        </div>
                        <div class="table-responsive">
                            <table class="table gw-table" style="margin-bottom: 0;">
                                <thead>
                                    <tr>
                                        <th>Principal Company</th>
                                        <th class="text-right">Sales (TP)</th>
                                        <th class="text-right">Subsidy (+)</th>
                                        <th class="text-right">Stock (DP)</th>
                                        <th class="text-center">Margin</th>
                                        <th class="text-center">Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($top_companies as $comp)
                                        <tr>
                                            <td>
                                                <strong>{{ $comp->name }}</strong>
                                                @if(!empty($comp->code))
                                                    <span class="gw-code-tag">{{ $comp->code }}</span>
                                                @endif
                                            </td>
                                            <td class="text-right tabular-nums"><strong>৳ {{ number_format($comp->total_sales, 2) }}</strong></td>
                                            <td class="text-right tabular-nums" style="color: #0891b2;">+৳ {{ number_format($comp->total_subsidies, 2) }}</td>
                                            <td class="text-right tabular-nums">৳ {{ number_format($comp->stock_val, 2) }}</td>
                                            <td class="text-center tabular-nums">
                                                <span class="gw-status-pill {{ $comp->margin_pct >= 0 ? 'gw-pill-teal' : 'gw-pill-danger' }}"
                                                    @if($comp->margin_pct < 0) title="Negative margin: Delivered purchase cost (DP) exceeded realized selling price. Check Price Manager for DP > TP anomalies." @endif>
                                                    {{ number_format($comp->margin_pct, 1) }}%
                                                </span>
                                                @if($comp->margin_pct < 0)
                                                    <div style="font-size: 10px; color: #dc2626; font-weight: 600;">DP &gt; Sell</div>
                                                @endif
                                            </td>
                                            <td class="text-center">
                                                <a href="{{ action([\App\Http\Controllers\DealershipController::class, 'reportCompanyClaimsStatement']) }}?company_id={{ $comp->id }}" class="gw-row-btn" title="View Claims Statement">
                                                    Claims
                                                </a>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="6" class="text-center text-muted" style="padding: 20px;">
                                                No company sales recorded for {{ $dash_period_label ?? 'this month' }}.
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- Right Widget: DSR Field Force Leaderboard -->
                <div class="col-lg-6 col-md-12" style="margin-bottom: 20px;">
                    <div class="gw-panel">
                        <div class="gw-panel-header">
                            <div>
                                <h3 class="gw-panel-title">
                                    <i class="fa fa-users"></i> DSR Collection Leaderboard
                                </h3>
                                <span class="gw-period-sub">Period: {{ $dash_period_label ?? date('M Y') }}</span>
                            </div>
                            <a href="{{ action([\App\Http\Controllers\DealershipController::class, 'reportDsrPerformance']) }}" class="gw-panel-action">
                                Full Report &rarr;
                            </a>
                        </div>
                        <div class="table-responsive">
                            <table class="table gw-table" style="margin-bottom: 0;">
                                <thead>
                                    <tr>
                                        <th>DSR / Route</th>
                                        <th class="text-right">Sales (৳)</th>
                                        <th class="text-right">Collected</th>
                                        <th class="text-right">Due / Adv</th>
                                        <th class="text-center">Recovery</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($top_dsrs as $idx => $dsr)
                                        <tr>
                                            <td>
                                                <div style="display: flex; align-items: center; gap: 8px;">
                                                    <span class="gw-rank-pill">#{{ $idx + 1 }}</span>
                                                    <div>
                                                        <strong class="gw-dsr-name">{{ $dsr['name'] }}</strong>
                                                        <small style="display: block; font-size: 11px; color: #155e75; white-space: nowrap;">{{ \Illuminate\Support\Str::limit($dsr['routes'], 18) }}</small>
                                                    </div>
                                                </div>
                                            </td>
                                            <td class="text-right tabular-nums"><strong>৳ {{ number_format($dsr['sales'], 2) }}</strong></td>
                                            <td class="text-right tabular-nums" style="color: #0d9488; font-weight: 600;">৳ {{ number_format($dsr['collected'], 2) }}</td>
                                            <td class="text-right tabular-nums">
                                                @if(($dsr['due'] ?? 0) > 0.009)
                                                    <span style="color: #dc2626; font-weight: 700;">৳ {{ number_format($dsr['due'], 2) }}</span>
                                                @elseif(($dsr['advance'] ?? 0) > 0.009)
                                                    <span class="gw-status-pill gw-pill-teal" title="Over-collected / Advance held">Adv ৳ {{ number_format($dsr['advance'], 2) }}</span>
                                                @else
                                                    <span style="color: #155e75;">৳ 0.00</span>
                                                @endif
                                            </td>
                                            <td class="text-center tabular-nums">
                                                <span class="gw-status-pill {{ $dsr['collection_pct'] >= 90 ? 'gw-pill-teal' : ($dsr['collection_pct'] >= 75 ? 'gw-pill-amber' : 'gw-pill-danger') }}">
                                                    {{ number_format($dsr['collection_pct'], 0) }}%@if(($dsr['advance'] ?? 0) > 0.009)+@endif
                                                </span>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="5" class="text-center text-muted" style="padding: 20px;">
                                                No DSR field operations recorded for {{ $dash_period_label ?? 'this month' }}.
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @endif
    @if (auth()->user()->can('dashboard.data'))
        <div class="tw-px-5 tw-py-4">
            <!-- ==================== 3. SALES & DISTRIBUTION ANALYTICS ==================== -->
            <div class="row">
                @if (auth()->user()->can('sell.view') || auth()->user()->can('direct_sell.view'))
                    @if (!empty($all_locations))
                        <!-- 30-Day Sales Trend -->
                        <div class="col-lg-6 col-md-12" style="margin-bottom: 20px;">
                            <div class="tw-bg-white tw-rounded-2xl tw-p-5 tw-shadow-md hover:tw-shadow-lg tw-transition-all" style="border: 1px solid #e2e8f0; height: 100%;">
                                <div class="tw-flex tw-items-center tw-justify-between tw-pb-3" style="border-bottom: 1px solid #f1f5f9;">
                                    <div class="tw-flex tw-items-center tw-gap-3">
                                        <div class="tw-w-9 tw-h-9 tw-rounded-xl tw-bg-sky-50 tw-flex tw-items-center tw-justify-center tw-text-sky-600 tw-border tw-border-sky-100">
                                            <i class="fa fa-chart-line tw-text-base"></i>
                                        </div>
                                        <div>
                                            <h3 class="tw-font-bold tw-text-sm md:tw-text-base tw-text-slate-800" style="margin: 0;">
                                                {{ __('home.sells_last_30_days') }}
                                            </h3>
                                            <small class="tw-text-xs tw-text-slate-400">Daily Market Distribution Volume</small>
                                        </div>
                                    </div>
                                    <span class="gw-period-tag">30 Days Trend</span>
                                </div>
                                <div class="tw-mt-4" style="min-height: 280px;">
                                    {!! $sells_chart_1->container() !!}
                                </div>
                            </div>
                        </div>

                        <!-- Current Financial Year Trajectory -->
                        <div class="col-lg-6 col-md-12" style="margin-bottom: 20px;">
                            <div class="tw-bg-white tw-rounded-2xl tw-p-5 tw-shadow-md hover:tw-shadow-lg tw-transition-all" style="border: 1px solid #e2e8f0; height: 100%;">
                                <div class="tw-flex tw-items-center tw-justify-between tw-pb-3" style="border-bottom: 1px solid #f1f5f9;">
                                    <div class="tw-flex tw-items-center tw-gap-3">
                                        <div class="tw-w-9 tw-h-9 tw-rounded-xl tw-bg-indigo-50 tw-flex tw-items-center tw-justify-center tw-text-indigo-600 tw-border tw-border-indigo-100">
                                            <i class="fa fa-chart-area tw-text-base"></i>
                                        </div>
                                        <div>
                                            <h3 class="tw-font-bold tw-text-sm md:tw-text-base tw-text-slate-800" style="margin: 0;">
                                                {{ __('home.sells_current_fy') }}
                                            </h3>
                                            <small class="tw-text-xs tw-text-slate-400">Financial Year Revenue Trajectory</small>
                                        </div>
                                    </div>
                                    <span class="gw-period-tag">Annual Pulse</span>
                                </div>
                                <div class="tw-mt-4" style="min-height: 280px;">
                                    {!! $sells_chart_2->container() !!}
                                </div>
                            </div>
                        </div>
                    @endif
                @endif
            </div>

            <!-- ==================== 4. CREDIT & LIQUIDITY WATCH ==================== -->
            <div class="row" style="margin-top: 4px;">
                <!-- Market Sales Payment Dues -->
                @if (auth()->user()->can('sell.view') || auth()->user()->can('direct_sell.view'))
                    <div class="col-lg-6 col-md-12" style="margin-bottom: 20px;">
                        <div class="tw-bg-white tw-rounded-2xl tw-p-5 tw-shadow-md" style="border: 1px solid #e2e8f0;">
                            <div class="tw-flex tw-items-center tw-justify-between tw-pb-3" style="border-bottom: 1px solid #f1f5f9;">
                                <div class="tw-flex tw-items-center tw-gap-3">
                                    <div class="tw-w-9 tw-h-9 tw-rounded-xl tw-bg-amber-50 tw-flex tw-items-center tw-justify-center tw-text-amber-600 tw-border tw-border-amber-100">
                                        <i class="fa fa-hand-holding-usd tw-text-base"></i>
                                    </div>
                                    <div>
                                        <h3 class="tw-font-bold tw-text-sm md:tw-text-base tw-text-slate-800" style="margin: 0;">
                                            {{ __('lang_v1.sales_payment_dues') }}
                                        </h3>
                                        <small class="tw-text-xs tw-text-slate-400">Retailer & Outlet Outstanding Credit</small>
                                    </div>
                                </div>
                                @if (count($all_locations) > 1)
                                    <div style="width: 150px;">
                                        {!! Form::select('sales_payment_dues_location', $all_locations, null, [
                                            'class' => 'form-control select2 input-sm',
                                            'placeholder' => __('lang_v1.select_location'),
                                            'id' => 'sales_payment_dues_location',
                                        ]) !!}
                                    </div>
                                @endif
                            </div>
                            <div class="tw-mt-4 table-responsive">
                                <table class="table table-bordered table-striped table-hover" id="sales_payment_dues_table" style="width: 100%; font-size: 12px;">
                                    <thead style="background: #f8fafc;">
                                        <tr>
                                            <th>@lang('contact.customer')</th>
                                            <th>@lang('sale.invoice_no')</th>
                                            <th>@lang('home.due_amount')</th>
                                            <th>@lang('messages.action')</th>
                                        </tr>
                                    </thead>
                                </table>
                            </div>
                        </div>
                    </div>
                @endif

                <!-- Purchase Payment Dues -->
                @can('purchase.view')
                    <div class="col-lg-6 col-md-12" style="margin-bottom: 20px;">
                        <div class="tw-bg-white tw-rounded-2xl tw-p-5 tw-shadow-md" style="border: 1px solid #e2e8f0;">
                            <div class="tw-flex tw-items-center tw-justify-between tw-pb-3" style="border-bottom: 1px solid #f1f5f9;">
                                <div class="tw-flex tw-items-center tw-gap-3">
                                    <div class="tw-w-9 tw-h-9 tw-rounded-xl tw-bg-rose-50 tw-flex tw-items-center tw-justify-center tw-text-rose-600 tw-border tw-border-rose-100">
                                        <i class="fa fa-money-check-alt tw-text-base"></i>
                                    </div>
                                    <div>
                                        <h3 class="tw-font-bold tw-text-sm md:tw-text-base tw-text-slate-800" style="margin: 0;">
                                            {{ __('lang_v1.purchase_payment_dues') }}
                                        </h3>
                                        <small class="tw-text-xs tw-text-slate-400">Principal & Supplier Payables</small>
                                    </div>
                                </div>
                                @if (count($all_locations) > 1)
                                    <div style="width: 150px;">
                                        {!! Form::select('purchase_payment_dues_location', $all_locations, null, [
                                            'class' => 'form-control select2 input-sm',
                                            'placeholder' => __('lang_v1.select_location'),
                                            'id' => 'purchase_payment_dues_location',
                                        ]) !!}
                                    </div>
                                @endif
                            </div>
                            <div class="tw-mt-4 table-responsive">
                                <table class="table table-bordered table-striped table-hover" id="purchase_payment_dues_table" style="width: 100%; font-size: 12px;">
                                    <thead style="background: #f8fafc;">
                                        <tr>
                                            <th>@lang('purchase.supplier')</th>
                                            <th>@lang('purchase.ref_no')</th>
                                            <th>@lang('home.due_amount')</th>
                                            <th>@lang('messages.action')</th>
                                        </tr>
                                    </thead>
                                </table>
                            </div>
                        </div>
                    </div>
                @endcan
            </div>

            <!-- ==================== 5. WAREHOUSE STOCK HEALTH & EXPIRY WATCH ==================== -->
            @can('stock_report.view')
                <div class="row" style="margin-top: 4px;">
                    <!-- Stock Alert Table -->
                    <div class="{{ session('business.enable_product_expiry') == 1 ? 'col-lg-7 col-md-12' : 'col-lg-12' }}" style="margin-bottom: 20px;">
                        <div class="tw-bg-white tw-rounded-2xl tw-p-5 tw-shadow-md" style="border: 1px solid #e2e8f0;">
                            <div class="tw-flex tw-items-center tw-justify-between tw-pb-3" style="border-bottom: 1px solid #f1f5f9;">
                                <div class="tw-flex tw-items-center tw-gap-3">
                                    <div class="tw-w-9 tw-h-9 tw-rounded-xl tw-bg-amber-50 tw-flex tw-items-center tw-justify-center tw-text-amber-600 tw-border tw-border-amber-100">
                                        <i class="fa fa-exclamation-triangle tw-text-base"></i>
                                    </div>
                                    <div>
                                        <h3 class="tw-font-bold tw-text-sm md:tw-text-base tw-text-slate-800" style="margin: 0;">
                                            {{ __('home.product_stock_alert') }}
                                        </h3>
                                        <small class="tw-text-xs tw-text-slate-400">SKUs Nearing Depletion</small>
                                    </div>
                                </div>
                                @if (count($all_locations) > 1)
                                    <div style="width: 150px;">
                                        {!! Form::select('stock_alert_location', $all_locations, null, [
                                            'class' => 'form-control select2 input-sm',
                                            'placeholder' => __('lang_v1.select_location'),
                                            'id' => 'stock_alert_location',
                                        ]) !!}
                                    </div>
                                @endif
                            </div>
                            <div class="tw-mt-4 table-responsive">
                                <table class="table table-bordered table-striped table-hover" id="stock_alert_table" style="width: 100%; font-size: 12px;">
                                    <thead style="background: #f8fafc;">
                                        <tr>
                                            <th>@lang('sale.product')</th>
                                            <th>@lang('business.location')</th>
                                            <th>@lang('report.current_stock')</th>
                                        </tr>
                                    </thead>
                                </table>
                            </div>
                        </div>
                    </div>

                    <!-- Expiry Watch (If enabled) -->
                    @if (session('business.enable_product_expiry') == 1)
                        <div class="col-lg-5 col-md-12" style="margin-bottom: 20px;">
                            <div class="tw-bg-white tw-rounded-2xl tw-p-5 tw-shadow-md" style="border: 1px solid #e2e8f0;">
                                <div class="tw-flex tw-items-center tw-justify-between tw-pb-3" style="border-bottom: 1px solid #f1f5f9;">
                                    <div class="tw-flex tw-items-center tw-gap-3">
                                        <div class="tw-w-9 tw-h-9 tw-rounded-xl tw-bg-rose-50 tw-flex tw-items-center tw-justify-center tw-text-rose-600 tw-border tw-border-rose-100">
                                            <i class="fa fa-calendar-times tw-text-base"></i>
                                        </div>
                                        <div>
                                            <h3 class="tw-font-bold tw-text-sm md:tw-text-base tw-text-slate-800" style="margin: 0;">
                                                {{ __('home.stock_expiry_alert') }}
                                            </h3>
                                            <small class="tw-text-xs tw-text-slate-400">Batches Expiring Soon</small>
                                        </div>
                                    </div>
                                </div>
                                <div class="tw-mt-4 table-responsive">
                                    <input type="hidden" id="stock_expiry_alert_days" value="{{ \Carbon::now()->addDays(session('business.stock_expiry_alert_days', 30))->format('Y-m-d') }}">
                                    <table class="table table-bordered table-striped table-hover" id="stock_expiry_alert_table" style="width: 100%; font-size: 12px;">
                                        <thead style="background: #f8fafc;">
                                            <tr>
                                                <th>@lang('business.product')</th>
                                                <th>@lang('business.location')</th>
                                                <th>@lang('report.stock_left')</th>
                                                <th>@lang('product.expires_in')</th>
                                            </tr>
                                        </thead>
                                    </table>
                                </div>
                            </div>
                        </div>
                    @endif
                </div>
            @endcan

            <!-- ==================== 6. LOGISTICS & OPERATIONAL DESK (COLLAPSIBLE BOX) ==================== -->
            @if (
                auth()->user()->can('so.view_all') || 
                auth()->user()->can('so.view_own') || 
                !empty($common_settings['enable_purchase_requisition']) || 
                !empty($common_settings['enable_purchase_order']) || 
                auth()->user()->can('access_shipping') || 
                (auth()->user()->can('account.access') && config('constants.show_payments_recovered_today') == true)
            )
                <div class="box box-solid" style="border-radius: 14px; border: 1px solid #e2e8f0; box-shadow: 0 4px 12px rgba(0,0,0,0.03); margin-top: 10px; overflow: hidden;">
                    <div class="box-header with-border" style="background: #f8fafc; padding: 14px 18px; display: flex; align-items: center; justify-content: space-between;">
                        <h3 class="box-title" style="font-size: 14.5px; font-weight: 800; color: #0f172a; margin: 0;">
                            <i class="fa fa-truck-loading text-primary" style="margin-right: 6px; color: #2563eb;"></i> Logistics, Orders & Financial Flow
                        </h3>
                        <div class="box-tools">
                            <button type="button" class="btn btn-box-tool" data-widget="collapse" style="color: #64748b;">
                                <i class="fa fa-minus"></i>
                            </button>
                        </div>
                    </div>
                    <div class="box-body" style="padding: 16px;">
                        <div class="nav-tabs-custom" style="box-shadow: none; border-radius: 8px;">
                            <ul class="nav nav-tabs" style="border-bottom: 2px solid #e2e8f0; font-weight: 600;">
                                @if (auth()->user()->can('so.view_all') || auth()->user()->can('so.view_own'))
                                    <li class="active">
                                        <a href="#tab_sales_orders" data-toggle="tab" style="border-radius: 6px 6px 0 0;">
                                            <i class="fa fa-file-invoice"></i> @lang('lang_v1.sales_order')
                                        </a>
                                    </li>
                                @endif
                                @if (auth()->user()->can('access_pending_shipments_only') || auth()->user()->can('access_shipping') || auth()->user()->can('access_own_shipping'))
                                    <li class="{{ !(auth()->user()->can('so.view_all') || auth()->user()->can('so.view_own')) ? 'active' : '' }}">
                                        <a href="#tab_pending_shipments" data-toggle="tab" style="border-radius: 6px 6px 0 0;">
                                            <i class="fa fa-shipping-fast"></i> @lang('lang_v1.pending_shipments')
                                        </a>
                                    </li>
                                @endif
                                @if (!empty($common_settings['enable_purchase_order']) && (auth()->user()->can('purchase_order.view_all') || auth()->user()->can('purchase_order.view_own')))
                                    <li>
                                        <a href="#tab_purchase_orders" data-toggle="tab" style="border-radius: 6px 6px 0 0;">
                                            <i class="fa fa-shopping-cart"></i> @lang('lang_v1.purchase_order')
                                        </a>
                                    </li>
                                @endif
                                @if (!empty($common_settings['enable_purchase_requisition']) && (auth()->user()->can('purchase_requisition.view_all') || auth()->user()->can('purchase_requisition.view_own')))
                                    <li>
                                        <a href="#tab_purchase_requisitions" data-toggle="tab" style="border-radius: 6px 6px 0 0;">
                                            <i class="fa fa-list-alt"></i> @lang('lang_v1.purchase_requisition')
                                        </a>
                                    </li>
                                @endif
                                @if (auth()->user()->can('account.access') && config('constants.show_payments_recovered_today') == true)
                                    <li>
                                        <a href="#tab_cash_flow" data-toggle="tab" style="border-radius: 6px 6px 0 0;">
                                            <i class="fa fa-wallet"></i> @lang('lang_v1.payment_recovered_today')
                                        </a>
                                    </li>
                                @endif
                            </ul>
                            <div class="tab-content" style="padding: 16px 0 0 0;">
                                @if (auth()->user()->can('so.view_all') || auth()->user()->can('so.view_own'))
                                    <div class="tab-pane active" id="tab_sales_orders">
                                        <div class="table-responsive">
                                            <table class="table table-bordered table-striped ajax_view" id="sales_order_table" style="width: 100%; font-size: 12px;">
                                                <thead style="background: #f8fafc;">
                                                    <tr>
                                                        <th>@lang('messages.action')</th>
                                                        <th>@lang('messages.date')</th>
                                                        <th>@lang('restaurant.order_no')</th>
                                                        <th>@lang('sale.customer_name')</th>
                                                        <th>@lang('lang_v1.contact_no')</th>
                                                        <th>@lang('sale.location')</th>
                                                        <th>@lang('sale.status')</th>
                                                        <th>@lang('lang_v1.shipping_status')</th>
                                                        <th>@lang('lang_v1.quantity_remaining')</th>
                                                        <th>@lang('lang_v1.added_by')</th>
                                                    </tr>
                                                </thead>
                                            </table>
                                        </div>
                                    </div>
                                @endif

                                @if (auth()->user()->can('access_pending_shipments_only') || auth()->user()->can('access_shipping') || auth()->user()->can('access_own_shipping'))
                                    <div class="tab-pane {{ !(auth()->user()->can('so.view_all') || auth()->user()->can('so.view_own')) ? 'active' : '' }}" id="tab_pending_shipments">
                                        <div class="table-responsive">
                                            <table class="table table-bordered table-striped ajax_view" id="shipments_table" style="width: 100%; font-size: 12px;">
                                                <thead style="background: #f8fafc;">
                                                    <tr>
                                                        <th>@lang('messages.action')</th>
                                                        <th>@lang('messages.date')</th>
                                                        <th>@lang('sale.invoice_no')</th>
                                                        <th>@lang('sale.customer_name')</th>
                                                        <th>@lang('lang_v1.contact_no')</th>
                                                        <th>@lang('sale.location')</th>
                                                        <th>@lang('lang_v1.shipping_status')</th>
                                                        <th>@lang('sale.payment_status')</th>
                                                    </tr>
                                                </thead>
                                            </table>
                                        </div>
                                    </div>
                                @endif

                                @if (!empty($common_settings['enable_purchase_order']) && (auth()->user()->can('purchase_order.view_all') || auth()->user()->can('purchase_order.view_own')))
                                    <div class="tab-pane" id="tab_purchase_orders">
                                        <div class="table-responsive">
                                            <table class="table table-bordered table-striped ajax_view" id="purchase_order_table" style="width: 100%; font-size: 12px;">
                                                <thead style="background: #f8fafc;">
                                                    <tr>
                                                        <th>@lang('messages.action')</th>
                                                        <th>@lang('messages.date')</th>
                                                        <th>@lang('purchase.ref_no')</th>
                                                        <th>@lang('purchase.location')</th>
                                                        <th>@lang('purchase.supplier')</th>
                                                        <th>@lang('sale.status')</th>
                                                        <th>@lang('lang_v1.quantity_remaining')</th>
                                                        <th>@lang('lang_v1.added_by')</th>
                                                    </tr>
                                                </thead>
                                            </table>
                                        </div>
                                    </div>
                                @endif

                                @if (!empty($common_settings['enable_purchase_requisition']) && (auth()->user()->can('purchase_requisition.view_all') || auth()->user()->can('purchase_requisition.view_own')))
                                    <div class="tab-pane" id="tab_purchase_requisitions">
                                        <div class="table-responsive">
                                            <table class="table table-bordered table-striped ajax_view" id="purchase_requisition_table" style="width: 100%; font-size: 12px;">
                                                <thead style="background: #f8fafc;">
                                                    <tr>
                                                        <th>@lang('messages.action')</th>
                                                        <th>@lang('messages.date')</th>
                                                        <th>@lang('purchase.ref_no')</th>
                                                        <th>@lang('purchase.location')</th>
                                                        <th>@lang('sale.status')</th>
                                                        <th>@lang('lang_v1.required_by_date')</th>
                                                        <th>@lang('lang_v1.added_by')</th>
                                                    </tr>
                                                </thead>
                                            </table>
                                        </div>
                                    </div>
                                @endif

                                @if (auth()->user()->can('account.access') && config('constants.show_payments_recovered_today') == true)
                                    <div class="tab-pane" id="tab_cash_flow">
                                        <div class="table-responsive">
                                            <table class="table table-bordered table-striped" id="cash_flow_table" style="width: 100%; font-size: 12px;">
                                                <thead style="background: #f8fafc;">
                                                    <tr>
                                                        <th>@lang('messages.date')</th>
                                                        <th>@lang('account.account')</th>
                                                        <th>@lang('lang_v1.description')</th>
                                                        <th>@lang('lang_v1.payment_method')</th>
                                                        <th>@lang('lang_v1.payment_details')</th>
                                                        <th>@lang('account.credit')</th>
                                                        <th>@lang('lang_v1.account_balance')</th>
                                                        <th>@lang('lang_v1.total_balance')</th>
                                                    </tr>
                                                </thead>
                                                <tfoot>
                                                    <tr class="bg-gray font-17 footer-total text-center">
                                                        <td colspan="5"><strong>@lang('sale.total'):</strong></td>
                                                        <td class="footer_total_credit"></td>
                                                        <td colspan="2"></td>
                                                    </tr>
                                                </tfoot>
                                            </table>
                                        </div>
                                    </div>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            @endif
        </div>
    @endif

@endsection


<div class="modal fade payment_modal" tabindex="-1" role="dialog" aria-labelledby="gridSystemModalLabel">
</div>
<div class="modal fade edit_pso_status_modal" tabindex="-1" role="dialog"></div>
<div class="modal fade edit_payment_modal" tabindex="-1" role="dialog" aria-labelledby="gridSystemModalLabel">
</div>

@section('css')
    <style>
        .select2-container {
            width: 100% !important;
        }
    </style>
@endsection

@section('javascript')
    <script src="{{ asset('js/home.js?v=' . $asset_v) }}"></script>
    <script src="{{ asset('js/payment.js?v=' . $asset_v) }}"></script>
    @includeIf('sales_order.common_js')
    @includeIf('purchase_order.common_js')
    @if (!empty($all_locations))
        {!! $sells_chart_1->script() !!}
        {!! $sells_chart_2->script() !!}
    @endif
    <script type="text/javascript">
        $(document).ready(function() {
            sales_order_table = $('#sales_order_table').DataTable({
                processing: true,
                serverSide: true,
                fixedHeader:false,
                scrollY: "75vh",
                scrollX: true,
                scrollCollapse: true,
                aaSorting: [
                    [1, 'desc']
                ],
                "ajax": {
                    "url": '{{ action([\App\Http\Controllers\SellController::class, 'index']) }}?sale_type=sales_order',
                    "data": function(d) {
                        d.for_dashboard_sales_order = true;

                        if ($('#so_location').length > 0) {
                            d.location_id = $('#so_location').val();
                        }
                    }
                },
                columnDefs: [{
                    "targets": 7,
                    "orderable": false,
                    "searchable": false
                }],
                columns: [{
                        data: 'action',
                        name: 'action'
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
                        data: 'business_location',
                        name: 'bl.name'
                    },
                    {
                        data: 'status',
                        name: 'status'
                    },
                    {
                        data: 'shipping_status',
                        name: 'shipping_status'
                    },
                    {
                        data: 'so_qty_remaining',
                        name: 'so_qty_remaining',
                        "searchable": false
                    },
                    {
                        data: 'added_by',
                        name: 'u.first_name'
                    },
                ]
            });

            @if (auth()->user()->can('account.access') && config('constants.show_payments_recovered_today') == true)

                // Cash Flow Table
                cash_flow_table = $('#cash_flow_table').DataTable({
                    processing: true,
                    serverSide: true,
                    fixedHeader:false,
                    "ajax": {
                        "url": "{{ action([\App\Http\Controllers\AccountController::class, 'cashFlow']) }}",
                        "data": function(d) {
                            d.type = 'credit';
                            d.only_payment_recovered = true;
                        }
                    },
                    "ordering": false,
                    "searching": false,
                    columns: [{
                            data: 'operation_date',
                            name: 'operation_date'
                        },
                        {
                            data: 'account_name',
                            name: 'account_name'
                        },
                        {
                            data: 'sub_type',
                            name: 'sub_type'
                        },
                        {
                            data: 'method',
                            name: 'TP.method'
                        },
                        {
                            data: 'payment_details',
                            name: 'payment_details',
                            searchable: false
                        },
                        {
                            data: 'credit',
                            name: 'amount'
                        },
                        {
                            data: 'balance',
                            name: 'balance'
                        },
                        {
                            data: 'total_balance',
                            name: 'total_balance'
                        },
                    ],
                    "fnDrawCallback": function(oSettings) {
                        __currency_convert_recursively($('#cash_flow_table'));
                    },
                    "footerCallback": function(row, data, start, end, display) {
                        var footer_total_credit = 0;

                        for (var r in data) {
                            footer_total_credit += $(data[r].credit).data('orig-value') ? parseFloat($(
                                data[r].credit).data('orig-value')) : 0;
                        }
                        $('.footer_total_credit').html(__currency_trans_from_en(footer_total_credit));
                    }
                });
            @endif

            $('#so_location').change(function() {
                sales_order_table.ajax.reload();
            });
            @if (!empty($common_settings['enable_purchase_order']))
                //Purchase table
                purchase_order_table = $('#purchase_order_table').DataTable({
                    processing: true,
                    serverSide: true,
                    fixedHeader:false,
                    aaSorting: [
                        [1, 'desc']
                    ],
                    scrollY: "75vh",
                    scrollX: true,
                    scrollCollapse: true,
                    ajax: {
                        url: '{{ action([\App\Http\Controllers\PurchaseOrderController::class, 'index']) }}',
                        data: function(d) {
                            d.from_dashboard = true;

                            if ($('#po_location').length > 0) {
                                d.location_id = $('#po_location').val();
                            }
                        },
                    },
                    columns: [{
                            data: 'action',
                            name: 'action',
                            orderable: false,
                            searchable: false
                        },
                        {
                            data: 'transaction_date',
                            name: 'transaction_date'
                        },
                        {
                            data: 'ref_no',
                            name: 'ref_no'
                        },
                        {
                            data: 'location_name',
                            name: 'BS.name'
                        },
                        {
                            data: 'name',
                            name: 'contacts.name'
                        },
                        {
                            data: 'status',
                            name: 'transactions.status'
                        },
                        {
                            data: 'po_qty_remaining',
                            name: 'po_qty_remaining',
                            "searchable": false
                        },
                        {
                            data: 'added_by',
                            name: 'u.first_name'
                        }
                    ]
                })

                $('#po_location').change(function() {
                    purchase_order_table.ajax.reload();
                });
            @endif

            @if (!empty($common_settings['enable_purchase_requisition']))
                //Purchase table
                purchase_requisition_table = $('#purchase_requisition_table').DataTable({
                    processing: true,
                    serverSide: true,
                    fixedHeader:false,
                    aaSorting: [
                        [1, 'desc']
                    ],
                    scrollY: "75vh",
                    scrollX: true,
                    scrollCollapse: true,
                    ajax: {
                        url: '{{ action([\App\Http\Controllers\PurchaseRequisitionController::class, 'index']) }}',
                        data: function(d) {
                            d.from_dashboard = true;

                            if ($('#pr_location').length > 0) {
                                d.location_id = $('#pr_location').val();
                            }
                        },
                    },
                    columns: [{
                            data: 'action',
                            name: 'action',
                            orderable: false,
                            searchable: false
                        },
                        {
                            data: 'transaction_date',
                            name: 'transaction_date'
                        },
                        {
                            data: 'ref_no',
                            name: 'ref_no'
                        },
                        {
                            data: 'location_name',
                            name: 'BS.name'
                        },
                        {
                            data: 'status',
                            name: 'status'
                        },
                        {
                            data: 'delivery_date',
                            name: 'delivery_date'
                        },
                        {
                            data: 'added_by',
                            name: 'u.first_name'
                        },
                    ]
                })

                $('#pr_location').change(function() {
                    purchase_requisition_table.ajax.reload();
                });

                $(document).on('click', 'a.delete-purchase-requisition', function(e) {
                    e.preventDefault();
                    swal({
                        title: LANG.sure,
                        icon: 'warning',
                        buttons: true,
                        dangerMode: true,
                    }).then(willDelete => {
                        if (willDelete) {
                            var href = $(this).attr('href');
                            $.ajax({
                                method: 'DELETE',
                                url: href,
                                dataType: 'json',
                                success: function(result) {
                                    if (result.success == true) {
                                        toastr.success(result.msg);
                                        purchase_requisition_table.ajax.reload();
                                    } else {
                                        toastr.error(result.msg);
                                    }
                                },
                            });
                        }
                    });
                });
            @endif

            sell_table = $('#shipments_table').DataTable({
                processing: true,
                serverSide: true,
                fixedHeader:false,
                aaSorting: [
                    [1, 'desc']
                ],
                scrollY: "75vh",
                scrollX: true,
                scrollCollapse: true,
                "ajax": {
                    "url": '{{ action([\App\Http\Controllers\SellController::class, 'index']) }}',
                    "data": function(d) {
                        d.only_pending_shipments = true;
                        if ($('#pending_shipments_location').length > 0) {
                            d.location_id = $('#pending_shipments_location').val();
                        }
                    }
                },
                columns: [{
                        data: 'action',
                        name: 'action',
                        searchable: false,
                        orderable: false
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
                        data: 'business_location',
                        name: 'bl.name'
                    },
                    {
                        data: 'shipping_status',
                        name: 'shipping_status'
                    },
                    @if (!empty($custom_labels['shipping']['custom_field_1']))
                        {
                            data: 'shipping_custom_field_1',
                            name: 'shipping_custom_field_1'
                        },
                    @endif
                    @if (!empty($custom_labels['shipping']['custom_field_2']))
                        {
                            data: 'shipping_custom_field_2',
                            name: 'shipping_custom_field_2'
                        },
                    @endif
                    @if (!empty($custom_labels['shipping']['custom_field_3']))
                        {
                            data: 'shipping_custom_field_3',
                            name: 'shipping_custom_field_3'
                        },
                    @endif
                    @if (!empty($custom_labels['shipping']['custom_field_4']))
                        {
                            data: 'shipping_custom_field_4',
                            name: 'shipping_custom_field_4'
                        },
                    @endif
                    @if (!empty($custom_labels['shipping']['custom_field_5']))
                        {
                            data: 'shipping_custom_field_5',
                            name: 'shipping_custom_field_5'
                        },
                    @endif {
                        data: 'payment_status',
                        name: 'payment_status'
                    },
                    {
                        data: 'waiter',
                        name: 'ss.first_name',
                        @if (empty($is_service_staff_enabled))
                            visible: false
                        @endif
                    }
                ],
                "fnDrawCallback": function(oSettings) {
                    __currency_convert_recursively($('#sell_table'));
                },
                createdRow: function(row, data, dataIndex) {
                    $(row).find('td:eq(4)').attr('class', 'clickable_td');
                }
            });

            $('#pending_shipments_location').change(function() {
                sell_table.ajax.reload();
            });
        });
    </script>
    
@endsection
