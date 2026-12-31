@extends('layouts.app')
@section('title', __('dealership.dsr_daily_sheet'))

@section('content')
<style>
    @media print {
        @page {
            size: A4 portrait;
            margin: 6mm 8mm 8mm 8mm;
        }
        body {
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
            background: #ffffff !important;
            color: #0f172a !important;
            font-size: 9.5px !important;
        }
        .main-header, .main-sidebar, .content-header, .no-print, .nav-tabs, .btn, .main-footer {
            display: none !important;
        }
        .content-wrapper, .content {
            margin: 0 !important;
            padding: 0 !important;
            background: #ffffff !important;
        }
        .tab-pane {
            display: block !important;
            opacity: 1 !important;
            visibility: visible !important;
            margin-bottom: 14px !important;
        }
        .tab-content > .tab-pane {
            display: block !important;
        }
        .box, .nav-tabs-custom {
            border: none !important;
            box-shadow: none !important;
            margin-bottom: 10px !important;
            padding: 0 !important;
        }
        .table-responsive {
            overflow: visible !important;
        }
        table {
            width: 100% !important;
            border-collapse: collapse !important;
            page-break-inside: auto;
            font-size: 9px !important;
        }
        tr {
            page-break-inside: avoid !important;
            page-break-after: auto !important;
        }
        thead {
            display: table-header-group !important;
        }
        tfoot {
            display: table-footer-group !important;
        }
        th, td {
            padding: 3px 4px !important;
            border: 1px solid #94a3b8 !important;
            line-height: 1.2 !important;
        }
        thead th, tr.table-head-row th {
            background-color: #f1f5f9 !important;
            color: #0f172a !important;
            font-weight: 800 !important;
            font-size: 9.5px !important;
            text-transform: uppercase !important;
            border: 1px solid #475569 !important;
            text-align: center;
        }
        .label, .badge {
            border: none !important;
            background: transparent !important;
            color: #000000 !important;
            padding: 0 !important;
            font-weight: 600 !important;
            font-size: 9px !important;
        }
        .dsr-print-header {
            display: block !important;
            margin-bottom: 10px !important;
            border-bottom: 2px solid #0e2a5c !important;
            padding-bottom: 6px !important;
        }
        .dsr-print-summary-grid {
            display: table !important;
            width: 100% !important;
            margin-bottom: 10px !important;
            border: 1px solid #475569 !important;
            border-collapse: collapse !important;
        }
        .dsr-print-summary-cell {
            display: table-cell !important;
            width: 12.5% !important;
            padding: 4px 6px !important;
            border-right: 1px solid #94a3b8 !important;
            text-align: center !important;
            background: #f8fafc !important;
        }
        .dsr-print-summary-cell:last-child {
            border-right: none !important;
        }
        .dsr-section-title {
            font-size: 10.5px !important;
            font-weight: 800 !important;
            color: #0e2a5c !important;
            text-transform: uppercase !important;
            margin: 10px 0 4px 0 !important;
            border-bottom: 1px solid #94a3b8 !important;
            padding-bottom: 2px !important;
        }
        .signatures-wrap {
            page-break-inside: avoid !important;
            margin-top: 18px !important;
            border-top: 1px solid #94a3b8 !important;
            padding-top: 14px !important;
        }
        .financial-reconciliation-box {
            display: block !important;
            margin-top: 10px !important;
            border: 1px solid #475569 !important;
            background: #f8fafc !important;
            padding: 8px 12px !important;
        }
    }

    /* Screen view styling */
    .dsr-print-header {
        display: none;
    }
    .dsr-print-summary-grid {
        display: none;
    }
    .table-head-row th {
        background-color: #f1f5f9;
        color: #0f172a;
        font-weight: 800;
        border-bottom: 2px solid #cbd5e1;
    }
</style>

<section class="content-header no-print">
    <div class="row">
        <div class="col-md-8">
            <h1 class="tw-text-xl md:tw-text-3xl tw-font-bold tw-text-black" style="margin-top: 0;">
                @lang('dealership.dsr_daily_sheet')
                @if($selected_dsr)
                    <span class="label label-success" style="font-size: 13px; vertical-align: middle;">
                        {{ trim($selected_dsr->first_name . ' ' . $selected_dsr->last_name) }}
                    </span>
                @endif
                <small class="tw-text-sm md:tw-text-base tw-text-gray-700 tw-font-semibold block" style="margin-top: 4px;">
                    Daily Van Load Sheet, Retailer Deliveries, Deductions & Due Reconciliation
                </small>
            </h1>
        </div>
        <div class="col-md-4 text-right">
            <button type="button" class="btn btn-sm btn-primary" onclick="window.print();">
                <i class="fa fa-print"></i> Print Load & Settlement Sheet
            </button>
            <a href="{{ action([\App\Http\Controllers\DealershipController::class, 'dsrsIndex']) }}" class="btn btn-sm btn-default">
                <i class="fa fa-arrow-left"></i> DSR Management
            </a>
        </div>
    </div>
</section>

<section class="content">
    <!-- ==================== 1. FILTER BOX (NO PRINT) ==================== -->
    <div class="box box-solid no-print" style="border-top: 3px solid #00a65a;">
        <div class="box-body">
            {!! Form::open(['url' => action([\App\Http\Controllers\DealershipController::class, 'dsrDailySheet']), 'method' => 'GET', 'id' => 'dsr_daily_sheet_form']) !!}
            <div class="row">
                <div class="col-md-3">
                    <div class="form-group">
                        {!! Form::label('dsr_id', 'Select DSR / Sales Rep:') !!}
                        {!! Form::select('dsr_id', $dsrs, $dsr_id, ['class' => 'form-control select2', 'style' => 'width: 100%;']) !!}
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="form-group">
                        {!! Form::label('company_id', 'Filter Company / Principal:') !!}
                        {!! Form::select('company_id', $companies, $company_id, ['class' => 'form-control select2', 'style' => 'width: 100%;']) !!}
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="form-group">
                        {!! Form::label('dsr_sheet_date_range', __('report.date_range') . ':') !!}
                        {!! Form::text('date_range', !empty($date_range) ? $date_range : (!empty($start_date) && !empty($end_date) ? $start_date . ' ~ ' . $end_date : ''), ['placeholder' => __('lang_v1.select_a_date_range'), 'class' => 'form-control', 'id' => 'dsr_sheet_date_range', 'readonly']) !!}
                        {!! Form::hidden('start_date', $start_date, ['id' => 'dsr_sheet_start_date']) !!}
                        {!! Form::hidden('end_date', $end_date, ['id' => 'dsr_sheet_end_date']) !!}
                    </div>
                </div>
                <div class="col-md-2">
                    <label>&nbsp;</label><br>
                    <button type="submit" class="btn btn-primary btn-block"><i class="fa fa-filter"></i> Filter</button>
                </div>
            </div>
            {!! Form::close() !!}
        </div>
    </div>

    <!-- ==================== PRINT-ONLY HEADER ==================== -->
    <div class="dsr-print-header">
        <div style="display: flex; justify-content: space-between; align-items: flex-start;">
            <div>
                <h2 style="margin: 0; font-size: 17px; font-weight: 900; color: #0e2a5c;">{{ session('business.name', 'Dealer OS') }}</h2>
                <h4 style="margin: 2px 0; font-size: 12px; font-weight: 800; text-transform: uppercase; color: #334155;">DSR Daily Delivery, Collection & Load Sheet</h4>
                <div style="font-size: 9.5px; color: #475569;">
                    <strong>DSR Rep:</strong> {{ $selected_dsr ? trim($selected_dsr->first_name . ' ' . $selected_dsr->last_name) : 'All Representatives' }}
                    | <strong>Mobile:</strong> {{ $selected_dsr->contact_number ?? '—' }}
                    | <strong>Route / Beat:</strong> {{ $selected_dsr->assigned_routes ?? 'All Beats' }}
                </div>
            </div>
            <div style="text-align: right; font-size: 9.5px; color: #475569;">
                <div><strong>Report Date:</strong> {{ !empty($start_date) ? $start_date . ' to ' . ($end_date ?? $start_date) : (!empty($date_range) ? $date_range : date('F d, Y')) }}</div>
                <div><strong>Printed At:</strong> {{ date('d-m-Y h:i A') }}</div>
                <div><strong>Invoices Count:</strong> {{ $transactions->count() }} Invoices</div>
            </div>
        </div>
    </div>

    <!-- ==================== PRINT-ONLY SUMMARY MATRIX ==================== -->
    <div class="dsr-print-summary-grid">
        <div class="dsr-print-summary-cell">
            <div style="font-size: 8.5px; font-weight: 700; color: #64748b; text-transform: uppercase;">Gross Delivery</div>
            <div style="font-size: 11px; font-weight: 800; color: #0e2a5c;">৳ {{ number_format($gross_delivery_sales, 2) }}</div>
        </div>
        <div class="dsr-print-summary-cell">
            <div style="font-size: 8.5px; font-weight: 700; color: #64748b; text-transform: uppercase;">Dealer Disc. (-)</div>
            <div style="font-size: 11px; font-weight: 800; color: #dc2626;">-৳ {{ number_format($total_dealer_discount, 2) }}</div>
        </div>
        <div class="dsr-print-summary-cell">
            <div style="font-size: 8.5px; font-weight: 700; color: #64748b; text-transform: uppercase;">Company Disc. (-)</div>
            <div style="font-size: 11px; font-weight: 800; color: #dc2626;">-৳ {{ number_format($total_company_discount, 2) }}</div>
        </div>
        <div class="dsr-print-summary-cell">
            <div style="font-size: 8.5px; font-weight: 700; color: #64748b; text-transform: uppercase;">Damage Amt. (-)</div>
            <div style="font-size: 11px; font-weight: 800; color: #dc2626;">-৳ {{ number_format($total_damage_amount, 2) }}</div>
        </div>
        <div class="dsr-print-summary-cell">
            <div style="font-size: 8.5px; font-weight: 700; color: #64748b; text-transform: uppercase;">Net Sales (Payable)</div>
            <div style="font-size: 11.5px; font-weight: 900; color: #0e2a5c;">৳ {{ number_format($total_sales, 2) }}</div>
        </div>
        <div class="dsr-print-summary-cell">
            <div style="font-size: 8.5px; font-weight: 700; color: #64748b; text-transform: uppercase;">Cash Collected</div>
            <div style="font-size: 11px; font-weight: 800; color: #16a34a;">৳ {{ number_format($cash_collected, 2) }}</div>
        </div>
        <div class="dsr-print-summary-cell">
            <div style="font-size: 8.5px; font-weight: 700; color: #64748b; text-transform: uppercase;">Bank / MFS</div>
            <div style="font-size: 11px; font-weight: 800; color: #2563eb;">৳ {{ number_format($bank_mfs_collected, 2) }}</div>
        </div>
        <div class="dsr-print-summary-cell">
            <div style="font-size: 8.5px; font-weight: 700; color: #64748b; text-transform: uppercase;">{{ ($total_advance ?? 0) > 0 && $total_due <= 0 ? 'Advance / Over-Coll.' : 'Outstanding Due' }}</div>
            <div style="font-size: 11.5px; font-weight: 900; color: {{ $total_due > 0 ? '#dc2626' : '#0d9488' }};">
                @if(($total_advance ?? 0) > 0 && $total_due <= 0)
                    ৳ {{ number_format($total_advance, 2) }}
                @else
                    ৳ {{ number_format($total_due, 2) }}
                @endif
            </div>
        </div>
    </div>

    <!-- ==================== 2. FINANCIAL KPI CARDS (ON SCREEN) ==================== -->
    <div class="row no-print">
        <!-- Gross Delivery -->
        <div class="col-lg-3 col-md-6 col-sm-6 col-xs-12">
            <div class="info-box bg-aqua">
                <span class="info-box-icon"><i class="fa fa-shopping-cart"></i></span>
                <div class="info-box-content">
                    <span class="info-box-text">Gross Goods Delivery</span>
                    <span class="info-box-number"><span class="display_currency" data-currency_symbol="true">{{ $gross_delivery_sales }}</span></span>
                    <span class="progress-description text-white" style="font-size: 11px;">
                        {{ $transactions->count() }} Invoices delivered
                    </span>
                </div>
            </div>
        </div>

        <!-- Net Payable Sales -->
        <div class="col-lg-3 col-md-6 col-sm-6 col-xs-12">
            <div class="info-box bg-blue">
                <span class="info-box-icon"><i class="fa fa-receipt"></i></span>
                <div class="info-box-content">
                    <span class="info-box-text">Net Delivery Sales</span>
                    <span class="info-box-number"><span class="display_currency" data-currency_symbol="true">{{ $total_sales }}</span></span>
                    <span class="progress-description text-white" style="font-size: 11px;">
                        Discounts: ৳ {{ number_format($total_dealer_discount + $total_company_discount + $total_damage_amount, 2) }}
                    </span>
                </div>
            </div>
        </div>

        <!-- Total Collected -->
        <div class="col-lg-3 col-md-6 col-sm-6 col-xs-12">
            <div class="info-box bg-green">
                <span class="info-box-icon"><i class="fa fa-money-bill-wave"></i></span>
                <div class="info-box-content">
                    <span class="info-box-text">Total Cash/MFS Collected</span>
                    <span class="info-box-number"><span class="display_currency" data-currency_symbol="true">{{ $total_collected }}</span></span>
                    <span class="progress-description text-white" style="font-size: 11px;">
                        Cash: ৳ {{ number_format($cash_collected, 2) }} | Bank: ৳ {{ number_format($bank_mfs_collected, 2) }}
                    </span>
                </div>
            </div>
        </div>

        <!-- Net Outstanding Due / Advance Over-Collection -->
        <div class="col-lg-3 col-md-6 col-sm-6 col-xs-12">
            <div class="info-box {{ $total_due > 0 ? 'bg-red' : (($total_advance ?? 0) > 0 ? 'bg-teal' : 'bg-green') }}">
                <span class="info-box-icon"><i class="fa {{ ($total_advance ?? 0) > 0 && $total_due <= 0 ? 'fa-wallet' : 'fa-clock' }}"></i></span>
                <div class="info-box-content">
                    @if(($total_advance ?? 0) > 0 && $total_due <= 0)
                        <span class="info-box-text">Over-Collection (Advance)</span>
                        <span class="info-box-number"><span class="display_currency" data-currency_symbol="true">{{ $total_advance }}</span></span>
                        <span class="progress-description text-white" style="font-size: 11px;">
                            Due: ৳ 0.00 | Extra collected as Advance
                        </span>
                    @else
                        <span class="info-box-text">Net Outstanding Due</span>
                        <span class="info-box-number"><span class="display_currency" data-currency_symbol="true">{{ $total_due }}</span></span>
                        <span class="progress-description text-white" style="font-size: 11px;">
                            @if(($total_advance ?? 0) > 0)
                                Advance: ৳ {{ number_format($total_advance, 2) }}
                            @else
                                Receivables to be recovered
                            @endif
                        </span>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <!-- On-screen Breakdown Bar -->
    <div class="row no-print" style="margin-bottom: 14px;">
        <div class="col-md-12">
            <div class="alert alert-info" style="background-color: #f8fafc !important; border: 1px solid #cbd5e1 !important; color: #0f172a !important; margin-bottom: 6px; padding: 10px 16px;">
                <div class="row" style="font-size: 12px; font-weight: 700;">
                    <div class="col-md-3">
                        <span class="text-muted">Dealer Discount:</span>
                        <span class="text-red">-৳ {{ number_format($total_dealer_discount, 2) }}</span>
                    </div>
                    <div class="col-md-3">
                        <span class="text-muted">Company Discount:</span>
                        <span class="text-red">-৳ {{ number_format($total_company_discount, 2) }}</span>
                    </div>
                    <div class="col-md-3">
                        <span class="text-muted">Damage Amount:</span>
                        <span class="text-red">-৳ {{ number_format($total_damage_amount, 2) }}</span>
                    </div>
                    <div class="col-md-3 text-right">
                        <span class="text-muted">Total Deductions:</span>
                        <span class="text-red" style="font-weight: 800;">-৳ {{ number_format($total_dealer_discount + $total_company_discount + $total_damage_amount, 2) }}</span>
                    </div>
                </div>
            </div>
            <div style="font-size: 11px; color: #64748b; margin-top: 4px; margin-bottom: 8px;">
                <i class="fa fa-info-circle text-info"></i> Financial KPIs are based on complete invoices containing products from the selected Company / Principal. Invoices may contain products from multiple principals.
            </div>
        </div>
    </div>

    <!-- ==================== 3. MULTI-TABBED / PRINT SECTIONS ==================== -->
    <div class="row">
        <div class="col-md-12">
            <div class="nav-tabs-custom">
                <ul class="nav nav-tabs no-print">
                    <li class="active">
                        <a href="#tab_load_sheet" data-toggle="tab">
                            <i class="fa fa-truck text-primary"></i> <strong>Truck / Van Product Delivery Summary</strong> ({{ count($items_load_sheet) }} Products)
                        </a>
                    </li>
                    <li>
                        <a href="#tab_invoices" data-toggle="tab">
                            <i class="fa fa-file-invoice text-info"></i> <strong>Daily Invoices Log</strong> ({{ $transactions->count() }} Invoices)
                        </a>
                    </li>
                    <li>
                        <a href="#tab_retailers" data-toggle="tab">
                            <i class="fa fa-store text-warning"></i> <strong>Retailer Collection & Due Ledger</strong> ({{ count($retailer_summary) }} Shops)
                        </a>
                    </li>
                    <li>
                        <a href="#tab_companies" data-toggle="tab">
                            <i class="fa fa-building text-success"></i> <strong>Company Breakdown</strong> ({{ count($company_summary) }})
                        </a>
                    </li>
                </ul>

                <div class="tab-content" style="padding: 6px 0;">
                    <!-- ==================== SECTION 1: TRUCK / VAN LOAD SHEET ==================== -->
                    <div class="tab-pane active" id="tab_load_sheet">
                        <div class="dsr-section-title">1. Truck / Van Product Delivery Summary ({{ count($items_load_sheet) }} Products)</div>
                        <div style="font-size: 11px; color: #64748b; margin-bottom: 8px;">
                            Product-level summary for the selected Company / Principal. Value is calculated from Net Sold Qty × TP.
                        </div>
                        <div class="table-responsive">
                            <table class="table table-bordered table-striped" style="width: 100%;">
                                <thead>
                                    <tr class="table-head-row">
                                        <th style="width: 4%; text-align: center;">SL</th>
                                        <th style="width: 32%; text-align: left;">Product / Item Name</th>
                                        <th style="width: 10%; text-align: center;">SKU</th>
                                        <th style="width: 14%; text-align: center;">Company / Brand</th>
                                        <th style="width: 9%; text-align: right;">Delivered Qty</th>
                                        <th style="width: 8%; text-align: right; color: #dc2626;">Return Qty</th>
                                        <th style="width: 8%; text-align: right; color: #16a34a;">Sold Qty</th>
                                        <th style="width: 7%; text-align: right;">TP Rate</th>
                                        <th style="width: 8%; text-align: right;">Company Sales Value (TP)</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @php
                                        $tot_deliv = 0;
                                        $tot_ret = 0;
                                        $tot_sold = 0;
                                        $tot_val = 0;
                                    @endphp
                                    @forelse($items_load_sheet as $idx => $item)
                                        @php
                                            $tot_deliv += $item->total_delivered_qty;
                                            $tot_ret += $item->total_returned_qty;
                                            $tot_sold += $item->total_sold_qty;
                                            $tot_val += $item->total_value;
                                        @endphp
                                        <tr>
                                            <td style="text-align: center; color: #64748b;">{{ $idx + 1 }}</td>
                                            <td><strong>{{ $item->product_name }}</strong></td>
                                            <td style="text-align: center;"><code>{{ $item->sku }}</code></td>
                                            <td style="text-align: center;">{{ $item->company_name ?? 'General' }}</td>
                                            <td style="text-align: right; font-weight: 700;">{{ number_format($item->total_delivered_qty, 2) }} {{ $item->unit_name }}</td>
                                            <td style="text-align: right; color: #dc2626; font-weight: 700;">{{ number_format($item->total_returned_qty, 2) }}</td>
                                            <td style="text-align: right; color: #16a34a; font-weight: 800;">{{ number_format($item->total_sold_qty, 2) }}</td>
                                            <td style="text-align: right;">{{ number_format($item->avg_unit_price, 2) }}</td>
                                            <td style="text-align: right; font-weight: 800; color: #0f172a;">{{ number_format($item->total_value, 2) }}</td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="9" class="text-center text-muted" style="padding: 14px;">
                                                No loaded product records found for selected filters.
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                                <tfoot>
                                    <tr class="bg-gray font-bold">
                                        <td colspan="4" style="text-align: right;">LOAD SHEET TOTALS:</td>
                                        <td style="text-align: right;">{{ number_format($tot_deliv, 2) }}</td>
                                        <td style="text-align: right; color: #dc2626;">{{ number_format($tot_ret, 2) }}</td>
                                        <td style="text-align: right; color: #16a34a;">{{ number_format($tot_sold, 2) }}</td>
                                        <td></td>
                                        <td style="text-align: right; color: #0e2a5c;">৳ {{ number_format($tot_val, 2) }}</td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    </div>

                    <!-- ==================== SECTION 2: INVOICES LOG ==================== -->
                    <div class="tab-pane" id="tab_invoices">
                        <div class="dsr-section-title">2. Daily Invoices & Delivery Log</div>
                        <div style="font-size: 11px; color: #64748b; margin-bottom: 8px;">
                            Invoice totals may include products from multiple principals. The selected Company / Principal determines which invoices are included.
                        </div>
                        <div class="table-responsive">
                            <table class="table table-bordered table-striped" style="width: 100%;">
                                <thead>
                                    <tr class="table-head-row">
                                        <th>Invoice No</th>
                                        <th>Date & Time</th>
                                        <th>Retailer / Customer</th>
                                        <th>Company / Principal</th>
                                        <th class="text-right">Invoice Amount (৳)</th>
                                        <th class="text-right">Collected (৳)</th>
                                        <th class="text-right">Remaining Due (৳)</th>
                                        <th class="text-center">Status</th>
                                        <th class="text-center no-print">Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($transactions as $t)
                                        @php
                                            $t_paid = $t->payment_lines->sum('amount');
                                            $t_due = max(0, $t->final_total - $t_paid);
                                        @endphp
                                        <tr>
                                            <td><code>{{ $t->invoice_no }}</code></td>
                                            <td>{{ @format_datetime($t->transaction_date) }}</td>
                                            <td><strong>{{ $t->contact ? $t->contact->name : 'Walk-In Customer' }}</strong></td>
                                            <td>{{ $t->company ? $t->company->name : 'General' }}</td>
                                            <td class="text-right font-bold">{{ number_format($t->final_total, 2) }}</td>
                                            <td class="text-right font-bold text-green">{{ number_format($t_paid, 2) }}</td>
                                            <td class="text-right font-bold {{ $t_due > 0 ? 'text-red' : 'text-green' }}">{{ number_format($t_due, 2) }}</td>
                                            <td class="text-center">
                                                @if($t->payment_status == 'paid')
                                                    <span class="label bg-green">PAID</span>
                                                @elseif($t->payment_status == 'partial')
                                                    <span class="label bg-yellow">PARTIAL</span>
                                                @else
                                                    <span class="label bg-red">DUE</span>
                                                @endif
                                            </td>
                                            <td class="text-center no-print">
                                                <a href="{{ action([\App\Http\Controllers\SellPosController::class, 'printInvoice'], [$t->id]) }}" class="btn btn-xs btn-default" target="_blank" title="Print Invoice">
                                                    <i class="fa fa-print"></i>
                                                </a>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="9" class="text-center text-muted" style="padding: 14px;">
                                                No sales delivery records found for selected filters.
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                                <tfoot>
                                    <tr class="bg-gray font-bold">
                                        <td colspan="4" style="text-align: right;">Total:</td>
                                        <td class="text-right">৳ {{ number_format($total_sales, 2) }}</td>
                                        <td class="text-right text-green">৳ {{ number_format($total_collected, 2) }}</td>
                                        <td class="text-right text-red">৳ {{ number_format($total_due, 2) }}</td>
                                        <td colspan="2"></td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    </div>

                    <!-- ==================== SECTION 3: RETAILERS SUMMARY ==================== -->
                    <div class="tab-pane" id="tab_retailers">
                        <div class="dsr-section-title">3. Retailer-wise Delivery & Collection Ledger</div>
                        <div class="table-responsive">
                            <table class="table table-bordered table-striped" style="width: 100%;">
                                <thead>
                                    <tr class="table-head-row">
                                        <th>Retailer / Shop Name</th>
                                        <th>Mobile</th>
                                        <th>Area / Route</th>
                                        <th class="text-center">Invoices Delivered</th>
                                        <th class="text-right">Total Invoiced (৳)</th>
                                        <th class="text-right">Total Collected (৳)</th>
                                        <th class="text-right">Outstanding Due (৳)</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($retailer_summary as $ret)
                                        <tr>
                                            <td><strong>{{ $ret['customer_name'] }}</strong></td>
                                            <td>{{ $ret['mobile'] }}</td>
                                            <td>{{ $ret['address'] }}</td>
                                            <td class="text-center">{{ $ret['invoices_count'] }}</td>
                                            <td class="text-right font-bold">{{ number_format($ret['total_sales'], 2) }}</td>
                                            <td class="text-right font-bold text-green">{{ number_format($ret['total_paid'], 2) }}</td>
                                            <td class="text-right font-bold {{ $ret['total_due'] > 0 ? 'text-red' : 'text-green' }}">
                                                {{ number_format($ret['total_due'], 2) }}
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="7" class="text-center text-muted" style="padding: 14px;">
                                                No retailer records found.
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- ==================== SECTION 4: COMPANY BREAKDOWN ==================== -->
                    <div class="tab-pane" id="tab_companies">
                        <div class="dsr-section-title">4. Company / Principal Sales Contribution</div>
                        <div class="table-responsive">
                            <table class="table table-bordered table-striped" style="width: 100%;">
                                <thead>
                                    <tr class="table-head-row">
                                        <th>Company / Principal Name</th>
                                        <th class="text-center">Invoices Delivered</th>
                                        <th class="text-right">Delivery Value (৳)</th>
                                        <th class="text-right">Total Collected (৳)</th>
                                        <th class="text-right">Outstanding Due (৳)</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($company_summary as $cs)
                                        <tr>
                                            <td><strong>{{ $cs['company_name'] }}</strong></td>
                                            <td class="text-center">{{ $cs['invoices_count'] }}</td>
                                            <td class="text-right font-bold">{{ number_format($cs['total_sales'], 2) }}</td>
                                            <td class="text-right font-bold text-green">{{ number_format($cs['total_collected'], 2) }}</td>
                                            <td class="text-right font-bold {{ $cs['total_due'] > 0 ? 'text-red' : 'text-green' }}">
                                                {{ number_format($cs['total_due'], 2) }}
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="5" class="text-center text-muted" style="padding: 14px;">
                                                No company sales records found.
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

    <!-- ==================== 4. EVENING FINANCIAL SETTLEMENT & RECONCILIATION ==================== -->
    <div class="financial-reconciliation-box" style="margin-top: 14px; border: 1px solid #cbd5e1; background: #f8fafc; padding: 12px 16px; border-radius: 4px;">
        <div style="font-size: 12px; font-weight: 800; text-transform: uppercase; color: #0e2a5c; margin-bottom: 8px; border-bottom: 1px solid #cbd5e1; padding-bottom: 4px;">
            End-of-Day Financial Settlement & Closing Reconciliation
        </div>
        <div class="row" style="font-size: 11px;">
            <div class="col-xs-3">
                <div><strong>Gross Goods Delivered:</strong></div>
                <div style="font-size: 13px; font-weight: 800; color: #0e2a5c;">৳ {{ number_format($gross_delivery_sales, 2) }}</div>
            </div>
            <div class="col-xs-3">
                <div><strong>Total Discounts & Damage:</strong></div>
                <div style="font-size: 12px; font-weight: 700; color: #dc2626;">
                    -৳ {{ number_format($total_dealer_discount + $total_company_discount + $total_damage_amount, 2) }}
                </div>
                <div style="font-size: 9.5px; color: #64748b;">
                    (Dealer: ৳{{ number_format($total_dealer_discount, 2) }}, Co: ৳{{ number_format($total_company_discount, 2) }}, Dmg: ৳{{ number_format($total_damage_amount, 2) }})
                </div>
            </div>
            <div class="col-xs-3">
                <div><strong>Total Cash / MFS Collected:</strong></div>
                <div style="font-size: 13px; font-weight: 800; color: #16a34a;">৳ {{ number_format($total_collected, 2) }}</div>
                <div style="font-size: 9.5px; color: #64748b;">
                    (Cash: ৳{{ number_format($cash_collected, 2) }} | Bank/MFS: ৳{{ number_format($bank_mfs_collected, 2) }})
                </div>
            </div>
            <div class="col-xs-3 text-right">
                <div><strong>Closing Net Outstanding Due:</strong></div>
                <div style="font-size: 14px; font-weight: 900; color: {{ $total_due > 0 ? '#dc2626' : '#16a34a' }};">
                    ৳ {{ number_format($total_due, 2) }}
                </div>
            </div>
        </div>
    </div>

    <!-- ==================== 5. EVENING RECONCILIATION SIGNATURES ==================== -->
    <div class="signatures-wrap" style="margin-top: 16px;">
        <div class="row" style="text-align: center;">
            <div class="col-xs-4">
                <div style="border-top: 1px solid #475569; width: 80%; margin: 28px auto 4px auto;"></div>
                <strong style="font-size: 10.5px;">DSR Representative Signature</strong>
                <div style="font-size: 9px; color: #64748b;">(Cash & Due Handover)</div>
            </div>
            <div class="col-xs-4">
                <div style="border-top: 1px solid #475569; width: 80%; margin: 28px auto 4px auto;"></div>
                <strong style="font-size: 10.5px;">Warehouse / Delivery Incharge</strong>
                <div style="font-size: 9px; color: #64748b;">(Returns & Unsold Goods Verified)</div>
            </div>
            <div class="col-xs-4">
                <div style="border-top: 1px solid #475569; width: 80%; margin: 28px auto 4px auto;"></div>
                <strong style="font-size: 10.5px;">Cashier / Accounts Reconciliation</strong>
                <div style="font-size: 9px; color: #64748b;">(Cash / MFS Received & Closed)</div>
            </div>
        </div>
    </div>
</section>
@endsection

@section('javascript')
<script type="text/javascript">
    $(document).ready(function() {
        if (typeof dateRangeSettings !== 'undefined') {
            $('#dsr_sheet_date_range').daterangepicker(
                dateRangeSettings,
                function(start, end) {
                    $('#dsr_sheet_date_range').val(start.format(moment_date_format) + ' ~ ' + end.format(moment_date_format));
                    $('#dsr_sheet_start_date').val(start.format('YYYY-MM-DD'));
                    $('#dsr_sheet_end_date').val(end.format('YYYY-MM-DD'));
                }
            );
            $('#dsr_sheet_date_range').on('cancel.daterangepicker', function(ev, picker) {
                $('#dsr_sheet_date_range').val('');
                $('#dsr_sheet_start_date').val('');
                $('#dsr_sheet_end_date').val('');
            });
        }
    });
</script>
@endsection
