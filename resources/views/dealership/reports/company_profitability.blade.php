@extends('layouts.app')
@section('title', __('dealership.company_profitability') . ' - ' . session('business.name', 'Dealer OS'))

@section('content')
<style>
    @media print {
        @page {
            size: A4 landscape;
            margin: 8mm 10mm 10mm 10mm;
        }
        body {
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
            background: #ffffff !important;
            color: #0f172a !important;
            font-size: 9px !important;
        }
        .main-header, .main-sidebar, .content-header, .no-print, .btn, .main-footer, .alert {
            display: none !important;
        }
        .content-wrapper, .content {
            margin: 0 !important;
            padding: 0 !important;
            background: #ffffff !important;
        }
        .box {
            border: none !important;
            box-shadow: none !important;
            margin: 0 !important;
            padding: 0 !important;
        }
        .box-header {
            display: none !important;
        }
        .box-body {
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
            margin-top: 6px !important;
        }
        tr {
            page-break-inside: avoid !important;
        }
        thead {
            display: table-header-group !important;
        }
        tfoot {
            display: table-footer-group !important;
        }
        th, td {
            padding: 4px 6px !important;
            border: 1px solid #94a3b8 !important;
            line-height: 1.25 !important;
        }
        thead th, tr.table-head-row th {
            background-color: #f1f5f9 !important;
            color: #0f172a !important;
            font-weight: 800 !important;
            font-size: 9px !important;
            text-transform: uppercase !important;
            border: 1px solid #475569 !important;
            text-align: center;
        }
        .profit-print-header {
            display: block !important;
            margin-bottom: 8px !important;
            border-bottom: 2px solid #0e2a5c !important;
            padding-bottom: 6px !important;
        }
        .profit-summary-matrix {
            display: table !important;
            width: 100% !important;
            margin-bottom: 8px !important;
            border: 1px solid #475569 !important;
            border-collapse: collapse !important;
        }
        .profit-summary-cell {
            display: table-cell !important;
            padding: 5px 8px !important;
            border-right: 1px solid #94a3b8 !important;
            text-align: center !important;
            background: #f8fafc !important;
        }
        .profit-summary-cell:last-child {
            border-right: none !important;
        }
        .signatures-wrap {
            page-break-inside: avoid !important;
            margin-top: 24px !important;
            border-top: 1px solid #94a3b8 !important;
            padding-top: 14px !important;
        }
        .label {
            border: none !important;
            padding: 0 !important;
            font-weight: bold !important;
            color: #0f172a !important;
            background: transparent !important;
        }
    }

    .profit-print-header, .profit-summary-matrix, .signatures-wrap {
        display: none;
    }
</style>

<section class="content-header no-print">
    <div class="row">
        <div class="col-md-8">
            <h1 class="tw-text-xl md:tw-text-3xl tw-font-bold tw-text-black" style="margin-top: 0;">
                @lang('dealership.company_profitability')
                <small class="tw-text-sm md:tw-text-base tw-text-gray-700 tw-font-semibold block" style="margin-top: 4px;">
                    True Dealership Realized Revenue, COGS, Company Subsidies & Net Margin Matrix
                </small>
            </h1>
        </div>
        <div class="col-md-4 text-right">
            <button type="button" class="btn btn-sm btn-primary" onclick="window.print();" style="margin-right: 4px;">
                <i class="fa fa-print"></i> Print Profitability Matrix
            </button>
            <a href="{{ action([\App\Http\Controllers\DealershipController::class, 'reportCompanyClaimsStatement']) }}" class="btn btn-sm btn-danger">
                <i class="fa fa-file-invoice-dollar"></i> Claims Statement
            </a>
        </div>
    </div>
</section>

<section class="content">
    <!-- ==================== 1. PRINT HEADER (VISIBLE IN PRINT ONLY) ==================== -->
    <div class="profit-print-header">
        <div class="row" style="margin: 0; display: flex; justify-content: space-between; align-items: flex-start;">
            <div style="float: left; width: 65%;">
                <h2 style="font-size: 16px; font-weight: 900; margin: 0; color: #0e2a5c; text-transform: uppercase; letter-spacing: 0.5px;">
                    {{ session('business.name', 'DEALERSHIP ENTERPRISE OS') }}
                </h2>
                <div style="font-size: 9.5px; color: #334155; margin-top: 2px;">
                    <strong>Company / Principal Profitability & Subsidy Matrix</strong> | Primary Distribution & Retail Sales Analysis
                </div>
                <div style="font-size: 8.5px; color: #64748b; margin-top: 2px;">
                    Accounting Rule: Company Trade Discounts are Principal Subsidies added back to Realized Revenue.
                </div>
            </div>
            <div style="float: right; width: 35%; text-align: right;">
                <div style="font-size: 10px; font-weight: 800; color: #0e2a5c;">
                    STATEMENT PERIOD: {{ @format_date($start_date) }} ~ {{ @format_date($end_date) }}
                </div>
                <div style="font-size: 8.5px; color: #64748b; margin-top: 2px;">
                    Generated On: {{ @format_datetime('now') }}
                </div>
            </div>
            <div style="clear: both;"></div>
        </div>
    </div>

    <!-- ==================== 2. FILTER BAR (NO PRINT) ==================== -->
    <div class="box box-solid no-print" style="border-top: 3px solid #3c8dbc;">
        <div class="box-body">
            {!! Form::open(['url' => action([\App\Http\Controllers\DealershipController::class, 'reportCompanyProfitability']), 'method' => 'GET']) !!}
            <div class="row">
                <div class="col-md-5">
                    <div class="form-group">
                        {!! Form::label('profit_date_range', __('report.date_range') . ':') !!}
                        {!! Form::text('date_range', $date_range, ['placeholder' => __('lang_v1.select_a_date_range'), 'class' => 'form-control', 'id' => 'profit_date_range', 'readonly']) !!}
                        {!! Form::hidden('start_date', $start_date, ['id' => 'profit_start_date']) !!}
                        {!! Form::hidden('end_date', $end_date, ['id' => 'profit_end_date']) !!}
                    </div>
                </div>
                <div class="col-md-3">
                    <label>&nbsp;</label><br>
                    <button type="submit" class="btn btn-primary btn-block"><i class="fa fa-filter"></i> Generate Profit Matrix</button>
                </div>
            </div>
            {!! Form::close() !!}
        </div>
    </div>

    <!-- Accounting Notice -->
    <div class="alert alert-info no-print" style="background-color: #eff6ff !important; border: 1px solid #93c5fd !important; color: #1e3a8a !important; padding: 10px 16px;">
        <i class="fa fa-check-circle text-primary"></i> <strong>Unified Dealership Profit Formula ({{ @format_date($start_date) }} ~ {{ @format_date($end_date) }}):</strong>
        <strong>Realized Revenue</strong> = Gross Sales &minus; Dealer Discount (= Net Invoiced + Company Subsidy).
        <strong>Realized Gross Profit</strong> = Realized Revenue &minus; Delivered COGS (= Base Gross Profit + Company Subsidy; matches Dashboard &amp; P&amp;L).
        <strong>Damage Amounts</strong> go to Stock Value (By Purchase Price), excluded from Profit.
    </div>

    @php
        $tot_sales = 0;
        $tot_subsidies = 0;
        $tot_dealer_disc = 0;
        $tot_cogs = 0;
        $tot_realized = 0;
        $tot_profit = 0;
        foreach($report_data as $r) {
            $tot_sales += $r['total_sells'];
            $tot_subsidies += $r['company_subsidies'];
            $tot_dealer_disc += $r['dealer_discount'];
            $tot_cogs += $r['estimated_cogs'];
            $tot_realized += $r['realized_revenue'];
            $tot_profit += ($r['net_realized_profit'] ?? $r['gross_profit']);
        }
        $avg_margin_pct = $tot_realized > 0 ? ($tot_profit / $tot_realized) * 100 : 0;
    @endphp

    <!-- ==================== 3. KPI SUMMARY STRIP (PRINT ONLY) ==================== -->
    <div class="profit-summary-matrix">
        <div class="profit-summary-cell">
            <div style="font-size: 8px; color: #64748b; font-weight: 700; text-transform: uppercase;">Total Invoiced Sales (TP)</div>
            <div style="font-size: 11px; font-weight: 900; color: #0f172a; margin-top: 1px;">৳ {{ number_format($tot_sales, 2) }}</div>
        </div>
        <div class="profit-summary-cell">
            <div style="font-size: 8px; color: #2563eb; font-weight: 700; text-transform: uppercase;">Company Subsidies (+)</div>
            <div style="font-size: 11px; font-weight: 900; color: #2563eb; margin-top: 1px;">৳ {{ number_format($tot_subsidies, 2) }}</div>
        </div>
        <div class="profit-summary-cell">
            <div style="font-size: 8px; color: #475569; font-weight: 700; text-transform: uppercase;">Purchase Cost / COGS (DP)</div>
            <div style="font-size: 11px; font-weight: 900; color: #0f172a; margin-top: 1px;">৳ {{ number_format($tot_cogs, 2) }}</div>
        </div>
        <div class="profit-summary-cell">
            <div style="font-size: 8px; color: #16a34a; font-weight: 700; text-transform: uppercase;">Realized Revenue</div>
            <div style="font-size: 11px; font-weight: 900; color: #16a34a; margin-top: 1px;">৳ {{ number_format($tot_realized, 2) }}</div>
        </div>
        <div class="profit-summary-cell">
            <div style="font-size: 8px; color: #15803d; font-weight: 700; text-transform: uppercase;">Realized Gross Profit ({{ number_format($avg_margin_pct, 2) }}%)</div>
            <div style="font-size: 11px; font-weight: 900; color: #15803d; margin-top: 1px;">৳ {{ number_format($tot_profit, 2) }}</div>
        </div>
    </div>

    @component('components.widget', ['class' => 'box-primary', 'title' => 'Company Profitability & Subsidy Matrix'])
        <div class="table-responsive">
            <table class="table table-bordered table-striped" style="font-size: 11px; width: 100%;">
                <thead>
                    <tr class="bg-gray table-head-row">
                        <th style="width: 16%;">Company / Principal</th>
                        <th style="width: 7%;" class="text-center">Code</th>
                        <th style="width: 12%;" class="text-right">Invoiced Sales (৳)</th>
                        <th style="width: 11%; color: #2563eb;" class="text-right">Company Subsidy (+)</th>
                        <th style="width: 10%; color: #dc2626;" class="text-right">Dealer Disc. (-)</th>
                        <th style="width: 12%;" class="text-right">Purchase Cost (DP) (-)</th>
                        <th style="width: 12%; color: #16a34a;" class="text-right">Realized Revenue (৳)</th>
                        <th style="width: 12%; color: #15803d;" class="text-right">Realized Gross Profit (৳)</th>
                        <th style="width: 8%;" class="text-center">Margin (%)</th>
                        <th style="width: 6%;" class="text-center no-print">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($report_data as $row)
                        @php $row_profit = $row['net_realized_profit'] ?? $row['gross_profit']; @endphp
                        <tr>
                            <td><strong>{{ $row['company'] }}</strong></td>
                            <td class="text-center"><span class="label label-info" style="font-size: 10px;">{{ $row['code'] ?? 'N/A' }}</span></td>
                            <td class="text-right font-bold"><span class="display_currency" data-currency_symbol="true">{{ $row['total_sells'] }}</span></td>
                            <td class="text-right text-blue font-bold">+<span class="display_currency" data-currency_symbol="true">{{ $row['company_subsidies'] }}</span></td>
                            <td class="text-right text-red font-bold">-<span class="display_currency" data-currency_symbol="true">{{ $row['dealer_discount'] }}</span></td>
                            <td class="text-right"><span class="display_currency" data-currency_symbol="true">{{ $row['estimated_cogs'] }}</span></td>
                            <td class="text-right font-bold text-primary"><span class="display_currency" data-currency_symbol="true">{{ $row['realized_revenue'] }}</span></td>
                            <td class="text-right font-bold {{ $row_profit >= 0 ? 'text-success' : 'text-danger' }}" style="font-size: 11.5px;"><span class="display_currency" data-currency_symbol="true">{{ $row_profit }}</span></td>
                            <td class="text-center">
                                <span class="label {{ $row['margin_pct'] >= 5 ? 'bg-green' : ($row['margin_pct'] >= 0 ? 'bg-yellow' : 'bg-red') }}" style="font-size: 10.5px; padding: 2px 5px;" @if($row['margin_pct'] < 0) title="Negative margin: Delivered purchase cost (DP) exceeded realized selling price (check Price Manager for DP > TP or unit-conversion anomalies)" @endif>
                                    {{ number_format($row['margin_pct'], 2) }}%
                                </span>
                                @if($row['margin_pct'] < 0)
                                    <div style="font-size: 9px; color: #dc2626; margin-top: 2px;">DP &gt; Sell</div>
                                @endif
                            </td>
                            <td class="text-center no-print">
                                <a href="{{ action([\App\Http\Controllers\DealershipController::class, 'reportCompanyClaimsStatement'], ['company_id' => $row['id'] ?? $row['code'], 'start_date' => $start_date, 'end_date' => $end_date]) }}" class="btn btn-xs btn-primary" title="View Claims & Settlements">
                                    <i class="fa fa-file-invoice-dollar"></i> Claims
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="10" class="text-center text-muted" style="padding: 16px;">No company data recorded for selected period.</td>
                        </tr>
                    @endforelse
                </tbody>
                <tfoot>
                    <tr class="bg-gray font-bold" style="font-size: 11.5px;">
                        <td colspan="2" class="text-right">TOTAL:</td>
                        <td class="text-right"><span class="display_currency" data-currency_symbol="true">{{ $tot_sales }}</span></td>
                        <td class="text-right text-blue">+<span class="display_currency" data-currency_symbol="true">{{ $tot_subsidies }}</span></td>
                        <td class="text-right text-red">-<span class="display_currency" data-currency_symbol="true">{{ $tot_dealer_disc }}</span></td>
                        <td class="text-right"><span class="display_currency" data-currency_symbol="true">{{ $tot_cogs }}</span></td>
                        <td class="text-right text-primary"><span class="display_currency" data-currency_symbol="true">{{ $tot_realized }}</span></td>
                        <td class="text-right text-success" style="font-size: 12px;"><span class="display_currency" data-currency_symbol="true">{{ $tot_profit }}</span></td>
                        <td class="text-center">
                            {{ number_format($avg_margin_pct, 2) }}%
                        </td>
                        <td class="no-print"></td>
                    </tr>
                </tfoot>
            </table>
        </div>
    @endcomponent

    <!-- ==================== 4. SIGNATURES (PRINT ONLY) ==================== -->
    <div class="signatures-wrap">
        <table style="width: 100%; border: none !important; margin-top: 15px;">
            <tr style="border: none !important;">
                <td style="width: 25%; text-align: center; border: none !important; padding: 0 10px;">
                    <div style="border-top: 1px dashed #334155; padding-top: 4px; font-weight: 700; font-size: 9px;">Prepared By (Accounts)</div>
                </td>
                <td style="width: 25%; text-align: center; border: none !important; padding: 0 10px;">
                    <div style="border-top: 1px dashed #334155; padding-top: 4px; font-weight: 700; font-size: 9px;">Verified By (Audit / Ops)</div>
                </td>
                <td style="width: 25%; text-align: center; border: none !important; padding: 0 10px;">
                    <div style="border-top: 1px dashed #334155; padding-top: 4px; font-weight: 700; font-size: 9px;">Principal Representative</div>
                </td>
                <td style="width: 25%; text-align: center; border: none !important; padding: 0 10px;">
                    <div style="border-top: 1px dashed #334155; padding-top: 4px; font-weight: 700; font-size: 9px;">Managing Director / Proprietor</div>
                </td>
            </tr>
        </table>
    </div>
</section>
@endsection

@section('javascript')
<script type="text/javascript">
    $(document).ready(function() {
        if (typeof dateRangeSettings !== 'undefined') {
            var currentSettings = Object.assign({}, dateRangeSettings);
            @if(!empty($start_date) && !empty($end_date))
                currentSettings.startDate = moment("{{ $start_date }}", "YYYY-MM-DD");
                currentSettings.endDate = moment("{{ $end_date }}", "YYYY-MM-DD");
            @endif
            $('#profit_date_range').daterangepicker(
                currentSettings,
                function(start, end) {
                    $('#profit_date_range').val(start.format(moment_date_format) + ' ~ ' + end.format(moment_date_format));
                    $('#profit_start_date').val(start.format('YYYY-MM-DD'));
                    $('#profit_end_date').val(end.format('YYYY-MM-DD'));
                }
            );
            $('#profit_date_range').on('apply.daterangepicker', function(ev, picker) {
                $(this).val(picker.startDate.format(moment_date_format) + ' ~ ' + picker.endDate.format(moment_date_format));
                $('#profit_start_date').val(picker.startDate.format('YYYY-MM-DD'));
                $('#profit_end_date').val(picker.endDate.format('YYYY-MM-DD'));
            });
            $('#profit_date_range').on('cancel.daterangepicker', function(ev, picker) {
                $('#profit_date_range').val('');
                $('#profit_start_date').val('');
                $('#profit_end_date').val('');
            });
        }
    });
</script>
@endsection

