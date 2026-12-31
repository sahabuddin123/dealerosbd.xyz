@extends('layouts.app')
@section('title', __('home.home'))

@section('content')

    <!-- ==================== ENTERPRISE DEALER OS HEADER ==================== -->
    <div class="tw-pb-6 tw-bg-gradient-to-r tw-from-blue-900 tw-via-indigo-900 tw-to-slate-900 xl:tw-pb-4" style="background: linear-gradient(135deg, #0f172a 0%, #1e3a8a 50%, #0369a1 100%); color: #fff; padding: 20px 24px; border-radius: 0 0 16px 16px; box-shadow: 0 4px 20px rgba(0,0,0,0.15);">
        <div class="row" style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; margin: 0;">
            <div class="col-md-6 col-sm-12" style="padding: 0;">
                <div style="display: flex; align-items: center; gap: 12px;">
                    <div style="background: rgba(255,255,255,0.15); border: 1px solid rgba(255,255,255,0.25); border-radius: 12px; padding: 10px; display: inline-flex; align-items: center; justify-content: center;">
                        <i class="fa fa-truck-loading text-white" style="font-size: 24px; color: #38bdf8;"></i>
                    </div>
                    <div>
                        <h1 style="font-size: 22px; font-weight: 800; margin: 0; color: #fff; letter-spacing: -0.5px;">
                            {{ __('home.welcome_message', ['name' => Session::get('user.first_name')]) }} 👋
                        </h1>
                        <p style="margin: 2px 0 0 0; font-size: 12.5px; color: #93c5fd; font-weight: 500;">
                            <span class="label" style="background: #2563eb; color: #fff; padding: 2px 8px; border-radius: 6px; font-size: 11px; margin-right: 6px;">ENTERPRISE DEALER OS</span>
                            Primary Distribution, DSR Field Operations & Principal Subsidies Matrix
                        </p>
                    </div>
                </div>
            </div>

            @if (auth()->user()->can('dashboard.data') && $is_admin)
                <div class="col-md-6 col-sm-12 text-right" style="padding: 0; margin-top: 10px; display: flex; align-items: center; justify-content: flex-end; gap: 10px; flex-wrap: wrap;">
                    @if (count($all_locations) > 1)
                        <div style="min-width: 160px; text-align: left;">
                            {!! Form::select('dashboard_location', $all_locations, null, [
                                'class' => 'form-control select2',
                                'placeholder' => __('lang_v1.select_location'),
                                'id' => 'dashboard_location',
                                'style' => 'width: 100%; border-radius: 8px;'
                            ]) !!}
                        </div>
                    @endif

                    <button type="button" id="dashboard_date_filter"
                        style="background: #ffffff; color: #0f172a; border: 1px solid rgba(255,255,255,0.4); font-weight: 600; padding: 7px 16px; border-radius: 8px; box-shadow: 0 2px 6px rgba(0,0,0,0.12); font-size: 12.5px; display: inline-flex; align-items: center; gap: 8px;">
                        <i class="fa fa-calendar-alt text-primary" style="color: #2563eb;"></i>
                        <span>{{ __('messages.filter_by_date') }}</span>
                        <i class="fa fa-chevron-down" style="font-size: 10px; opacity: 0.6;"></i>
                    </button>
                </div>
            @endif
        </div>

        <!-- ==================== FAST ACTION COMMAND BAR ==================== -->
        <div style="margin-top: 18px; padding-top: 14px; border-top: 1px solid rgba(255,255,255,0.12); display: flex; gap: 8px; flex-wrap: wrap; align-items: center;">
            <span style="font-size: 11px; font-weight: 700; text-transform: uppercase; color: #93c5fd; letter-spacing: 0.5px; margin-right: 4px;">
                <i class="fa fa-bolt" style="color: #facc15;"></i> Fast Ops:
            </span>
            <a href="{{ action([\App\Http\Controllers\DealershipController::class, 'dsrDailySheet']) }}" 
                style="background: rgba(255,255,255,0.12); border: 1px solid rgba(255,255,255,0.25); color: #fff; padding: 5px 12px; border-radius: 20px; font-size: 12px; font-weight: 600; text-decoration: none; display: inline-flex; align-items: center; gap: 6px; transition: all 0.2s;" onmouseover="this.style.background='rgba(255,255,255,0.25)'" onmouseout="this.style.background='rgba(255,255,255,0.12)'">
                <i class="fa fa-clipboard-list text-yellow" style="color: #facc15;"></i> DSR Daily Sheet
            </a>
            <a href="{{ action([\App\Http\Controllers\DealershipController::class, 'reportCompanyClaimsStatement']) }}" 
                style="background: rgba(255,255,255,0.12); border: 1px solid rgba(255,255,255,0.25); color: #fff; padding: 5px 12px; border-radius: 20px; font-size: 12px; font-weight: 600; text-decoration: none; display: inline-flex; align-items: center; gap: 6px; transition: all 0.2s;" onmouseover="this.style.background='rgba(255,255,255,0.25)'" onmouseout="this.style.background='rgba(255,255,255,0.12)'">
                <i class="fa fa-file-invoice-dollar text-green" style="color: #4ade80;"></i> Principal Claims Statement
            </a>
            <a href="{{ action([\App\Http\Controllers\DealershipController::class, 'reportFreeGoods']) }}" 
                style="background: rgba(255,255,255,0.12); border: 1px solid rgba(255,255,255,0.25); color: #fff; padding: 5px 12px; border-radius: 20px; font-size: 12px; font-weight: 600; text-decoration: none; display: inline-flex; align-items: center; gap: 6px; transition: all 0.2s;" onmouseover="this.style.background='rgba(255,255,255,0.25)'" onmouseout="this.style.background='rgba(255,255,255,0.12)'">
                <i class="fa fa-gift" style="color: #34d399;"></i> Free Goods Claims
            </a>
            <a href="{{ action([\App\Http\Controllers\DealershipController::class, 'reportAdditionalIncome']) }}" 
                style="background: rgba(255,255,255,0.12); border: 1px solid rgba(255,255,255,0.25); color: #fff; padding: 5px 12px; border-radius: 20px; font-size: 12px; font-weight: 600; text-decoration: none; display: inline-flex; align-items: center; gap: 6px; transition: all 0.2s;" onmouseover="this.style.background='rgba(255,255,255,0.25)'" onmouseout="this.style.background='rgba(255,255,255,0.12)'">
                <i class="fa fa-plus-circle" style="color: #4ade80;"></i> SR Additional Income
            </a>
            <a href="{{ action([\App\Http\Controllers\DealershipController::class, 'reportCompanyProfitability']) }}" 
                style="background: rgba(255,255,255,0.12); border: 1px solid rgba(255,255,255,0.25); color: #fff; padding: 5px 12px; border-radius: 20px; font-size: 12px; font-weight: 600; text-decoration: none; display: inline-flex; align-items: center; gap: 6px; transition: all 0.2s;" onmouseover="this.style.background='rgba(255,255,255,0.25)'" onmouseout="this.style.background='rgba(255,255,255,0.12)'">
                <i class="fa fa-chart-line text-blue" style="color: #60a5fa;"></i> Company Profitability Matrix
            </a>
            <a href="{{ action([\App\Http\Controllers\ReportController::class, 'getproductSellReport']) }}" 
                style="background: rgba(255,255,255,0.12); border: 1px solid rgba(255,255,255,0.25); color: #fff; padding: 5px 12px; border-radius: 20px; font-size: 12px; font-weight: 600; text-decoration: none; display: inline-flex; align-items: center; gap: 6px; transition: all 0.2s;" onmouseover="this.style.background='rgba(255,255,255,0.25)'" onmouseout="this.style.background='rgba(255,255,255,0.12)'">
                <i class="fa fa-chart-bar" style="color: #f472b6;"></i> Product Sell Report
            </a>
            <a href="{{ action([\App\Http\Controllers\DealershipController::class, 'dsrsIndex']) }}" 
                style="background: rgba(255,255,255,0.12); border: 1px solid rgba(255,255,255,0.25); color: #fff; padding: 5px 12px; border-radius: 20px; font-size: 12px; font-weight: 600; text-decoration: none; display: inline-flex; align-items: center; gap: 6px; transition: all 0.2s;" onmouseover="this.style.background='rgba(255,255,255,0.25)'" onmouseout="this.style.background='rgba(255,255,255,0.12)'">
                <i class="fa fa-users text-cyan" style="color: #22d3ee;"></i> DSR Management ({{ $total_dsrs_count ?? 0 }})
            </a>
            <a href="{{ action([\App\Http\Controllers\PurchaseController::class, 'create']) }}" 
                style="background: rgba(255,255,255,0.12); border: 1px solid rgba(255,255,255,0.25); color: #fff; padding: 5px 12px; border-radius: 20px; font-size: 12px; font-weight: 600; text-decoration: none; display: inline-flex; align-items: center; gap: 6px; transition: all 0.2s;" onmouseover="this.style.background='rgba(255,255,255,0.25)'" onmouseout="this.style.background='rgba(255,255,255,0.12)'">
                <i class="fa fa-truck-loading" style="color: #cbd5e1;"></i> Add Purchase (Auto-Company)
            </a>
            <a href="{{ action([\App\Http\Controllers\SellPosController::class, 'create']) }}" 
                style="background: #2563eb; border: 1px solid #3b82f6; color: #fff; padding: 5px 14px; border-radius: 20px; font-size: 12px; font-weight: 700; text-decoration: none; display: inline-flex; align-items: center; gap: 6px; transition: all 0.2s; box-shadow: 0 2px 8px rgba(37,99,235,0.4);" onmouseover="this.style.background='#1d4ed8'" onmouseout="this.style.background='#2563eb'">
                <i class="fa fa-cash-register"></i> New POS / DSR Invoice
            </a>
        </div>
    </div>

    @if (auth()->user()->can('dashboard.data'))
        <!-- ==================== 1. MASTER ENTERPRISE DEALER KPI CARDS ==================== -->
        <div class="tw-px-5" style="margin-top: -12px; position: relative; z-index: 10;">
            <div class="row">
                <!-- Card 1: Gross Market Sales (TP) -->
                <div class="col-lg-4 col-md-6 col-sm-6 col-xs-12" style="margin-bottom: 16px;">
                    <div class="tw-bg-white tw-rounded-xl tw-p-5 tw-shadow-md hover:tw-shadow-lg tw-transition-all" style="border: 1px solid #e2e8f0; border-top: 4px solid #0284c7; height: 100%;">
                        <div class="tw-flex tw-items-center tw-justify-between">
                            <span class="tw-text-xs tw-font-bold tw-text-gray-500 uppercase tracking-wider">Market Invoiced Sales (TP)</span>
                            <span class="badge bg-blue" style="font-size: 11px; padding: 4px 8px; border-radius: 6px;">
                                <span class="dealership_invoices_count">...</span> Invoices
                            </span>
                        </div>
                        <h2 class="total_sell tw-text-2xl tw-font-black tw-text-slate-900 tw-mt-2 tw-mb-1 font-mono" style="margin: 6px 0 2px 0;">৳ 0.00</h2>
                        <div class="tw-flex tw-items-center tw-justify-between tw-text-xs tw-text-gray-500 tw-mt-1">
                            <span><i class="fa fa-truck text-primary"></i> DSR Route & Store Deliveries</span>
                            <a href="{{ action([\App\Http\Controllers\SellController::class, 'index']) }}" class="tw-text-primary-600 tw-font-semibold hover:tw-underline">View Sells &rarr;</a>
                        </div>
                    </div>
                </div>

                <!-- Card 2: Total Principal Recovery Potential -->
                <div class="col-lg-4 col-md-6 col-sm-6 col-xs-12" style="margin-bottom: 16px;">
                    <div class="tw-bg-white tw-rounded-xl tw-p-5 tw-shadow-md hover:tw-shadow-lg tw-transition-all" style="border: 1px solid #e2e8f0; border-top: 4px solid #0d9488; height: 100%;">
                        <div class="tw-flex tw-items-center tw-justify-between">
                            <span class="tw-text-xs tw-font-bold tw-text-gray-500 uppercase tracking-wider">Total Principal Recovery Potential</span>
                            <span class="badge" style="font-size: 10.5px; padding: 4px 8px; border-radius: 6px; background-color: #0d9488; color: #fff;">Recovery Potential</span>
                        </div>
                        <h2 class="dealership_subsidies tw-text-2xl tw-font-black tw-mt-2 tw-mb-1 font-mono" style="margin: 6px 0 2px 0; color: #0d9488;">৳ 0.00</h2>
                        <div class="tw-flex tw-items-center tw-justify-between tw-text-xs tw-text-gray-500 tw-mt-1">
                            <span style="font-size: 11.5px; color: #0f766e;" data-toggle="tooltip" data-placement="top" title="Total economic recovery potential from Principal Companies. Realized amounts are included in Realized Revenue; outstanding claims are not.">
                                Realized: <strong class="principal_realized_badge" style="color: #15803d;">৳ 0.00</strong> &nbsp;|&nbsp; Outstanding: <strong class="principal_outstanding_badge" style="color: #d97706;">৳ 0.00</strong>
                            </span>
                            <a href="{{ action([\App\Http\Controllers\DealershipController::class, 'reportCompanyClaimsStatement']) }}" class="tw-font-semibold hover:tw-underline" style="color: #0d9488;">Claims &rarr;</a>
                        </div>
                    </div>
                </div>

                <!-- Card 3: Realized Operating Revenue & True Margin -->
                <div class="col-lg-4 col-md-6 col-sm-6 col-xs-12" style="margin-bottom: 16px;">
                    <div class="tw-bg-white tw-rounded-xl tw-p-5 tw-shadow-md hover:tw-shadow-lg tw-transition-all" style="border: 1px solid #e2e8f0; border-top: 4px solid #16a34a; height: 100%;">
                        <div class="tw-flex tw-items-center tw-justify-between">
                            <span class="tw-text-xs tw-font-bold tw-text-gray-500 uppercase tracking-wider">Realized Operating Revenue</span>
                            <span class="badge bg-green dealership_margin_badge" style="font-size: 11px; padding: 4px 8px; border-radius: 6px; background-color: #16a34a !important;">
                                <span class="dealership_margin_pct">...</span> Margin
                            </span>
                        </div>
                        <h2 class="dealership_realized tw-text-2xl tw-font-black tw-text-green-700 tw-mt-2 tw-mb-1 font-mono" style="margin: 6px 0 2px 0; color: #15803d;">৳ 0.00</h2>
                        <div class="tw-flex tw-items-center tw-justify-between tw-text-xs tw-text-gray-500 tw-mt-1">
                            <span data-toggle="tooltip" data-placement="top" title="Net Invoiced Sales plus accounting-recognized Principal Subsidies. Outstanding claims are excluded.">True Realized Gross Profit: <strong class="dealership_gross_profit text-success font-mono">৳ 0.00</strong></span>
                            <a href="{{ action([\App\Http\Controllers\DealershipController::class, 'reportCompanyProfitability']) }}" class="tw-text-green-600 tw-font-semibold hover:tw-underline">Profit Matrix &rarr;</a>
                        </div>
                    </div>
                </div>

                <!-- Card 4: Market Outstanding Due -->
                <div class="col-lg-4 col-md-6 col-sm-6 col-xs-12" style="margin-bottom: 16px;">
                    <div class="tw-bg-white tw-rounded-xl tw-p-5 tw-shadow-md hover:tw-shadow-lg tw-transition-all" style="border: 1px solid #e2e8f0; border-top: 4px solid #eab308; height: 100%;">
                        <div class="tw-flex tw-items-center tw-justify-between">
                            <span class="tw-text-xs tw-font-bold tw-text-gray-500 uppercase tracking-wider">Market Outstanding Due</span>
                            <span class="badge bg-yellow" style="font-size: 10.5px; padding: 4px 8px; border-radius: 6px;">Receivables</span>
                        </div>
                        <h2 class="invoice_due tw-text-2xl tw-font-black tw-text-amber-600 tw-mt-2 tw-mb-1 font-mono" style="margin: 6px 0 2px 0; color: #d97706;">৳ 0.00</h2>
                        <div class="tw-flex tw-items-center tw-justify-between tw-text-xs tw-text-gray-500 tw-mt-1">
                            <span><i class="fa fa-hand-holding-usd text-warning"></i> Customer & Retailer Credit</span>
                            <a href="{{ action([\App\Http\Controllers\DealershipController::class, 'reportCompanyDueAging']) }}" class="tw-text-amber-600 tw-font-semibold hover:tw-underline">Aging Report &rarr;</a>
                        </div>
                    </div>
                </div>

                <!-- Card 5: Warehouse Inventory at DP Cost -->
                <div class="col-lg-4 col-md-6 col-sm-6 col-xs-12" style="margin-bottom: 16px;">
                    <div class="tw-bg-white tw-rounded-xl tw-p-5 tw-shadow-md hover:tw-shadow-lg tw-transition-all" style="border: 1px solid #e2e8f0; border-top: 4px solid #6366f1; height: 100%;">
                        <div class="tw-flex tw-items-center tw-justify-between">
                            <span class="tw-text-xs tw-font-bold tw-text-gray-500 uppercase tracking-wider">Warehouse Stock Valuation (DP Cost)</span>
                            <span class="badge bg-purple" style="font-size: 10.5px; padding: 4px 8px; border-radius: 6px; background-color: #6366f1 !important;">
                                {{ $total_companies_count ?? 0 }} Companies
                            </span>
                        </div>
                        <h2 class="tw-text-2xl tw-font-black tw-text-indigo-700 tw-mt-2 tw-mb-1 font-mono" style="margin: 6px 0 2px 0; color: #4f46e5;">৳ {{ number_format($total_stock_dp_value ?? 0, 2) }}</h2>
                        <div class="tw-flex tw-items-center tw-justify-between tw-text-xs tw-text-gray-500 tw-mt-1">
                            @if(($damage_capital ?? 0) > 0 || ($free_goods_amount_capital ?? 0) > 0)
                                <span style="font-size: 11px;">
                                    Stock: <strong>৳ {{ number_format($base_stock_dp_value ?? 0, 2) }}</strong>
                                    @if(($damage_capital ?? 0) > 0)
                                        + Damage: <strong style="color:#d97706;">৳ {{ number_format($damage_capital, 2) }}</strong>
                                    @endif
                                    @if(($free_goods_amount_capital ?? 0) > 0)
                                        + Free Amt: <strong style="color:#059669;">৳ {{ number_format($free_goods_amount_capital, 2) }}</strong>
                                    @endif
                                </span>
                            @else
                                <span><i class="fa fa-boxes text-indigo"></i> Total Principal Stock in Hand</span>
                            @endif
                            <a href="{{ action([\App\Http\Controllers\DealershipController::class, 'reportCompanyStock']) }}" class="tw-text-indigo-600 tw-font-semibold hover:tw-underline">Stock Valuation &rarr;</a>
                        </div>
                    </div>
                </div>

                <!-- Card 6: Active DSR Field Sales Force -->
                <div class="col-lg-4 col-md-6 col-sm-6 col-xs-12" style="margin-bottom: 16px;">
                    <div class="tw-bg-white tw-rounded-xl tw-p-5 tw-shadow-md hover:tw-shadow-lg tw-transition-all" style="border: 1px solid #e2e8f0; border-top: 4px solid #06b6d4; height: 100%;">
                        <div class="tw-flex tw-items-center tw-justify-between">
                            <span class="tw-text-xs tw-font-bold tw-text-gray-500 uppercase tracking-wider">Active DSR Field Force</span>
                            <span class="badge bg-aqua" style="font-size: 10.5px; padding: 4px 8px; border-radius: 6px; background-color: #06b6d4 !important;">Field Operations</span>
                        </div>
                        <h2 class="tw-text-2xl tw-font-black tw-text-cyan-700 tw-mt-2 tw-mb-1 font-mono" style="margin: 6px 0 2px 0; color: #0891b2;">{{ $total_dsrs_count ?? 0 }} Active DSRs</h2>
                        <div class="tw-flex tw-items-center tw-justify-between tw-text-xs tw-text-gray-500 tw-mt-1">
                            <span><i class="fa fa-map-marked-alt text-cyan"></i> Routes & Route Sales Representatives</span>
                            <a href="{{ action([\App\Http\Controllers\DealershipController::class, 'dsrsIndex']) }}" class="tw-text-cyan-600 tw-font-semibold hover:tw-underline">Manage DSRs &rarr;</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- ==================== 2. ENTERPRISE OPERATIONAL WIDGETS ==================== -->
        <div class="tw-px-5" style="margin-top: 8px;">
            <!-- Principal Claims & Subsidies Highlight Callout -->
            <div class="alert alert-info no-print" style="background: linear-gradient(135deg, #eff6ff 0%, #dbeafe 100%) !important; border: 1px solid #93c5fd !important; color: #1e3a8a !important; padding: 12px 18px; border-radius: 12px; margin-bottom: 20px; box-shadow: 0 2px 6px rgba(37,99,235,0.06); display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 12px;">
                <div style="display: flex; align-items: center; gap: 12px;">
                    <div style="background: #2563eb; color: #fff; width: 36px; height: 36px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 16px; flex-shrink: 0;">
                        <i class="fa fa-shield-alt"></i>
                    </div>
                    <div>
                        <strong style="font-size: 13.5px;">Dealership Subsidies & Principal Claims Architecture:</strong>
                        <p style="margin: 2px 0 0 0; font-size: 12px; color: #1e40af;">
                            <strong>Company Trade Discounts</strong> are recovered from Principal into Profit, while <strong>Damaged Products</strong> are added to <strong>Stock Value (By Purchase Price)</strong> as Stock Capital (excluded from Profit).
                        </p>
                    </div>
                </div>
                <div style="display: flex; align-items: center; gap: 8px;">
                    <a href="{{ action([\App\Http\Controllers\DealershipController::class, 'reportCompanyClaimsStatement']) }}" class="btn btn-sm btn-primary" style="font-weight: 700; border-radius: 8px; box-shadow: 0 2px 6px rgba(37,99,235,0.3);">
                        <i class="fa fa-file-invoice-dollar"></i> Generate Claims Statement
                    </a>
                </div>
            </div>

            <div class="row">
                <!-- Left Widget: Principal Companies Performance & Subsidy Matrix -->
                <div class="col-lg-7 col-md-12" style="margin-bottom: 20px;">
                    <div class="box box-solid" style="border-radius: 12px; border: 1px solid #e2e8f0; box-shadow: 0 4px 12px rgba(0,0,0,0.03); overflow: hidden;">
                        <div class="box-header with-border" style="background: #f8fafc; padding: 14px 18px; display: flex; align-items: center; justify-content: space-between;">
                            <h3 class="box-title" style="font-size: 14.5px; font-weight: 800; color: #0f172a; margin: 0;">
                                <i class="fa fa-building text-primary" style="margin-right: 6px; color: #2563eb;"></i> Principal Companies Performance & Subsidies
                            </h3>
                            <div class="box-tools">
                                <a href="{{ action([\App\Http\Controllers\DealershipController::class, 'reportCompanyProfitability']) }}" class="btn btn-xs btn-primary" style="font-weight: 600; border-radius: 6px; padding: 3px 8px;">
                                    <i class="fa fa-table"></i> All {{ $total_companies_count ?? 0 }} Companies Matrix &rarr;
                                </a>
                            </div>
                        </div>
                        <div class="box-body" style="padding: 0;">
                            <div class="table-responsive">
                                <table class="table table-striped table-hover" style="margin-bottom: 0; font-size: 12px;">
                                    <thead style="background: #f1f5f9; color: #475569;">
                                        <tr>
                                            <th style="padding: 10px 14px;">Principal Company</th>
                                            <th style="text-align: right;">Sales (TP)</th>
                                            <th style="text-align: right; color: #2563eb;">Company Subsidy (+)</th>
                                            <th style="text-align: right; color: #4f46e5;">Stock (DP)</th>
                                            <th style="text-align: center;">Margin</th>
                                            <th style="text-align: center;">Action</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse($top_companies as $comp)
                                            <tr style="vertical-align: middle;">
                                                <td style="padding: 10px 14px;">
                                                    <strong style="color: #0f172a;">{{ $comp->name }}</strong>
                                                    @if(!empty($comp->code))
                                                        <span class="label label-default" style="font-size: 10px; margin-left: 4px;">{{ $comp->code }}</span>
                                                    @endif
                                                </td>
                                                <td class="text-right font-bold" style="color: #0f172a;">
                                                    ৳ {{ number_format($comp->total_sales, 2) }}
                                                </td>
                                                <td class="text-right font-bold" style="color: #2563eb;">
                                                    +৳ {{ number_format($comp->total_subsidies, 2) }}
                                                </td>
                                                <td class="text-right font-bold" style="color: #4f46e5;">
                                                    ৳ {{ number_format($comp->stock_val, 2) }}
                                                </td>
                                                <td class="text-center">
                                                    <span class="label {{ $comp->margin_pct >= 5 ? 'bg-green' : ($comp->margin_pct >= 0 ? 'bg-yellow' : 'bg-red') }}" style="font-size: 10.5px; border-radius: 4px; padding: 2px 6px;">
                                                        {{ number_format($comp->margin_pct, 1) }}%
                                                    </span>
                                                </td>
                                                <td class="text-center">
                                                    <a href="{{ action([\App\Http\Controllers\DealershipController::class, 'reportCompanyClaimsStatement']) }}?company_id={{ $comp->id }}" class="btn btn-xs btn-default text-primary" style="font-weight: 600; border-radius: 4px;" title="View Claims Statement">
                                                        <i class="fa fa-file-invoice-dollar text-primary"></i> Claims
                                                    </a>
                                                </td>
                                            </tr>
                                        @empty
                                            <tr>
                                                <td colspan="6" class="text-center text-muted" style="padding: 20px;">
                                                    No company sales recorded yet.
                                                </td>
                                            </tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Right Widget: DSR Field Force Leaderboard -->
                <div class="col-lg-5 col-md-12" style="margin-bottom: 20px;">
                    <div class="box box-solid" style="border-radius: 12px; border: 1px solid #e2e8f0; box-shadow: 0 4px 12px rgba(0,0,0,0.03); overflow: hidden;">
                        <div class="box-header with-border" style="background: #f8fafc; padding: 14px 18px; display: flex; align-items: center; justify-content: space-between;">
                            <h3 class="box-title" style="font-size: 14.5px; font-weight: 800; color: #0f172a; margin: 0;">
                                <i class="fa fa-trophy text-yellow" style="margin-right: 6px; color: #eab308;"></i> DSR Field Force Leaderboard
                            </h3>
                            <div class="box-tools">
                                <a href="{{ action([\App\Http\Controllers\DealershipController::class, 'reportDsrPerformance']) }}" class="btn btn-xs btn-default text-primary" style="font-weight: 600; border-radius: 6px; padding: 3px 8px;">
                                    <i class="fa fa-users"></i> Full Performance &rarr;
                                </a>
                            </div>
                        </div>
                        <div class="box-body" style="padding: 0;">
                            <div class="table-responsive">
                                <table class="table table-striped table-hover" style="margin-bottom: 0; font-size: 12px;">
                                    <thead style="background: #f1f5f9; color: #475569;">
                                        <tr>
                                            <th style="padding: 10px 12px;">DSR / Route</th>
                                            <th style="text-align: right;">Sales (৳)</th>
                                            <th style="text-align: right; color: #16a34a;">Collected</th>
                                            <th style="text-align: right; color: #dc2626;">Due</th>
                                            <th style="text-align: center;">Recovery</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse($top_dsrs as $idx => $dsr)
                                            <tr style="vertical-align: middle;">
                                                <td style="padding: 9px 12px;">
                                                    <div style="display: flex; align-items: center; gap: 6px;">
                                                        <span style="font-size: 12px; font-weight: 800;">
                                                            @if($idx == 0) 🥇 @elseif($idx == 1) 🥈 @elseif($idx == 2) 🥉 @else <span class="badge bg-gray" style="font-size: 10px;">#{{ $idx + 1 }}</span> @endif
                                                        </span>
                                                        <div>
                                                            <strong style="color: #0f172a; font-size: 12.5px;">{{ $dsr['name'] }}</strong>
                                                            <small class="text-muted block" style="font-size: 10.5px;">{{ \Illuminate\Support\Str::limit($dsr['routes'], 15) }}</small>
                                                        </div>
                                                    </div>
                                                </td>
                                                <td class="text-right font-bold" style="color: #0f172a;">
                                                    ৳ {{ number_format($dsr['sales'], 2) }}
                                                </td>
                                                <td class="text-right font-bold" style="color: #16a34a;">
                                                    ৳ {{ number_format($dsr['collected'], 2) }}
                                                </td>
                                                <td class="text-right font-bold" style="color: {{ $dsr['due'] > 0 ? '#dc2626' : '#16a34a' }};">
                                                    ৳ {{ number_format($dsr['due'], 2) }}
                                                </td>
                                                <td class="text-center">
                                                    <span class="badge {{ $dsr['collection_pct'] >= 90 ? 'bg-green' : ($dsr['collection_pct'] >= 75 ? 'bg-yellow' : 'bg-red') }}" style="font-size: 10px; border-radius: 4px; padding: 2px 6px;">
                                                        {{ $dsr['collection_pct'] }}%
                                                    </span>
                                                </td>
                                            </tr>
                                        @empty
                                            <tr>
                                                <td colspan="5" class="text-center text-muted" style="padding: 20px;">
                                                    No DSR field operations recorded yet.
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
                                    <span class="badge bg-light-blue" style="font-size: 10.5px; border-radius: 6px; padding: 4px 8px;">30 Days Trend</span>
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
                                    <span class="badge bg-purple" style="font-size: 10.5px; border-radius: 6px; padding: 4px 8px; background-color: #6366f1 !important;">Annual Pulse</span>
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
