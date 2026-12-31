@extends('layouts.app')
@section('title', __('dealership.company_stock'))

@section('content')
<!-- Screen Header -->
<section class="content-header no-print">
    <div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 10px;">
        <div>
            <h1 class="tw-text-xl md:tw-text-3xl tw-font-bold tw-text-black" style="margin: 0;">
                <i class="fa fa-boxes text-primary"></i> @lang('dealership.company_stock')
            </h1>
            <p class="tw-text-xs md:tw-text-sm tw-text-gray-600 tw-font-medium" style="margin: 4px 0 0 0;">
                Company-wise Stock Levels, DP Purchase Valuation & TP Sales Valuation
            </p>
        </div>
        <div>
            <a href="{{ action([\App\Http\Controllers\ReportController::class, 'getproductSellReport'], !empty($company_id) ? ['company_id' => $company_id] : []) }}" class="btn btn-success" style="font-weight: 700; border-radius: 8px;">
                <i class="fa fa-chart-line"></i> Product Sell Report
            </a>
            <button type="button" class="btn btn-primary" onclick="window.print();" style="font-weight: 700; border-radius: 8px;">
                <i class="fa fa-print"></i> Print Stock Valuation
            </button>
        </div>
    </div>
</section>

<!-- Print Only Formal Header -->
<div class="print-only-header" style="display: none;">
    <div style="text-align: center; border-bottom: 2px solid #0f172a; padding-bottom: 10px; margin-bottom: 15px;">
        <h2 style="margin: 0; font-size: 22px; font-weight: 900; color: #0f172a; text-transform: uppercase;">
            {{ session('business.name') ?? 'Dealership Distribution Hub' }}
        </h2>
        <h4 style="margin: 4px 0 0 0; font-size: 14px; font-weight: 700; color: #334155;">
            Warehouse Inventory & Stock Valuation Statement
        </h4>
        <div style="margin-top: 6px; font-size: 11px; color: #64748b; display: flex; justify-content: space-between;">
            <span><strong>Principal / Company:</strong> {{ !empty($company_id) && isset($companies[$company_id]) ? $companies[$company_id] : 'All Principal Companies' }}</span>
            <span><strong>Valuation As On:</strong> {{ date('d M Y, h:i A') }}</span>
        </div>
    </div>
</div>

<section class="content" style="padding-top: 10px;">
    <!-- Filter Card -->
    <div class="box box-solid no-print" style="border-radius: 12px; border: 1px solid #e2e8f0; margin-bottom: 16px;">
        <div class="box-body" style="padding: 16px 20px;">
            {!! Form::open(['url' => action([\App\Http\Controllers\DealershipController::class, 'reportCompanyStock']), 'method' => 'GET']) !!}
            <div class="row" style="display: flex; align-items: flex-end; flex-wrap: wrap; gap: 12px;">
                <div class="col-md-4 col-sm-6" style="padding-left: 0;">
                    <label style="font-size: 12px; font-weight: 700; color: #475569;">Filter by Principal / Company:</label>
                    {!! Form::select('company_id', $companies, $company_id, ['class' => 'form-control select2', 'style' => 'width: 100%;']) !!}
                </div>
                <div class="col-md-3 col-sm-6">
                    <label style="font-size: 12px; font-weight: 700; color: #475569;">Expiry Status:</label>
                    {!! Form::select('expiry_filter', ['' => 'All Products', 'expired' => 'Expired Only', 'expiring_30' => 'Expiring Within 30 Days', 'has_expiry' => 'With Expiry Date'], $expiry_filter ?? '', ['class' => 'form-control', 'style' => 'width: 100%;']) !!}
                </div>
                <div class="col-md-4 col-sm-6">
                    <button type="submit" class="btn btn-primary" style="font-weight: 600; border-radius: 6px;">
                        <i class="fa fa-filter"></i> Filter Stock
                    </button>
                    <a href="{{ action([\App\Http\Controllers\DealershipController::class, 'reportCompanyStock']) }}" class="btn btn-default" style="font-weight: 600; border-radius: 6px; margin-left: 4px;">
                        <i class="fa fa-sync"></i> Reset
                    </a>
                </div>
            </div>
            {!! Form::close() !!}
        </div>
    </div>

    <!-- Summary Metrics Cards (Screen) -->
    <div class="row no-print" style="margin-bottom: 8px;">
        <div class="col-md-6 col-sm-6 col-xs-12" style="margin-bottom: 12px;">
            <div style="background: #ffffff; border: 1px solid #e2e8f0; border-top: 3px solid #2563eb; border-radius: 12px; padding: 16px; box-shadow: 0 2px 6px rgba(0,0,0,0.03);">
                <span style="font-size: 11px; font-weight: 700; color: #64748b; text-transform: uppercase;">Total Inventory Value at DP (Cost)</span>
                <h3 style="margin: 6px 0 2px 0; font-size: 22px; font-weight: 900; color: #2563eb;" class="display_currency" data-currency_symbol="true">{{ $total_dp_valuation }}</h3>
                @if(($damage_capital ?? 0) > 0 || ($free_goods_amount_capital ?? 0) > 0)
                    <small style="font-size: 11.5px; color: #475569; display: block;">
                        <i class="fa fa-boxes text-primary"></i>
                        Product Stock: <strong class="display_currency" data-currency_symbol="true">{{ $base_dp_valuation ?? $total_dp_valuation }}</strong>
                        @if(($damage_capital ?? 0) > 0)
                            + Damage Capital: <strong style="color: #d97706;" class="display_currency" data-currency_symbol="true">{{ $damage_capital }}</strong>
                        @endif
                        @if(($free_goods_amount_capital ?? 0) > 0)
                            + Free Goods Amt: <strong style="color: #059669;" class="display_currency" data-currency_symbol="true">{{ $free_goods_amount_capital }}</strong>
                        @endif
                    </small>
                @else
                    <small style="font-size: 11px; color: #94a3b8;"><i class="fa fa-boxes text-primary"></i> Total Capital Invested in Stock</small>
                @endif
            </div>
        </div>
        <div class="col-md-6 col-sm-6 col-xs-12" style="margin-bottom: 12px;">
            <div style="background: #ffffff; border: 1px solid #e2e8f0; border-top: 3px solid #16a34a; border-radius: 12px; padding: 16px; box-shadow: 0 2px 6px rgba(0,0,0,0.03);">
                <span style="font-size: 11px; font-weight: 700; color: #64748b; text-transform: uppercase;">Stock Valuation at TP (Sales Potential)</span>
                <h3 style="margin: 6px 0 2px 0; font-size: 22px; font-weight: 900; color: #16a34a;" class="display_currency" data-currency_symbol="true">{{ $total_tp_valuation }}</h3>
                <small style="font-size: 11px; color: #94a3b8;"><i class="fa fa-tags text-success"></i> Projected Retail Wholesale Revenue</small>
            </div>
        </div>
    </div>

    <!-- Print Only Summary Box -->
    <div class="print-stock-summary-box" style="display: none; margin-bottom: 12px;">
        <table style="width: 100%; border-collapse: collapse; text-align: center; font-size: 11px; border: 1.5px solid #0f172a;">
            <thead>
                <tr style="background: #f1f5f9; font-weight: 800; border-bottom: 1.5px solid #0f172a;">
                    <th style="padding: 6px 8px; border: 1px solid #cbd5e1; width: 50%; color: #2563eb;">Total Stock Valuation at DP (Cost)</th>
                    <th style="padding: 6px 8px; border: 1px solid #cbd5e1; width: 50%; color: #16a34a;">Total Stock Valuation at TP (Trade Price)</th>
                </tr>
            </thead>
            <tbody>
                <tr style="font-weight: 900; font-size: 14px;">
                    <td style="padding: 6px 8px; border: 1px solid #cbd5e1; color: #2563eb;">
                        <span class="display_currency" data-currency_symbol="true">{{ $total_dp_valuation }}</span>
                        @if(($damage_capital ?? 0) > 0 || ($free_goods_amount_capital ?? 0) > 0)
                            <div style="font-size: 10px; font-weight: 600; color: #475569; margin-top: 2px;">
                                (Stock: <span class="display_currency" data-currency_symbol="true">{{ $base_dp_valuation ?? $total_dp_valuation }}</span>@if(($damage_capital ?? 0) > 0) + Damage: <span class="display_currency" data-currency_symbol="true">{{ $damage_capital }}</span>@endif @if(($free_goods_amount_capital ?? 0) > 0) + Free Amt: <span class="display_currency" data-currency_symbol="true">{{ $free_goods_amount_capital }}</span>@endif)
                            </div>
                        @endif
                    </td>
                    <td style="padding: 6px 8px; border: 1px solid #cbd5e1; color: #16a34a;"><span class="display_currency" data-currency_symbol="true">{{ $total_tp_valuation }}</span></td>
                </tr>
            </tbody>
        </table>
    </div>

    <!-- Data Table Card -->
    <div class="box box-solid" style="border-radius: 12px; border: 1px solid #e2e8f0; overflow: hidden;">
        <div class="box-header with-border no-print" style="background: #f8fafc; padding: 14px 18px;">
            <h3 class="box-title" style="font-size: 15px; font-weight: 800; color: #0f172a; margin: 0;">
                <i class="fa fa-warehouse text-primary" style="margin-right: 6px;"></i> Stock Valuation Details
            </h3>
        </div>

        <div class="box-body" style="padding: 0;">
            <div class="table-responsive">
                <table class="table table-bordered table-striped" id="stock_report_table" style="margin-bottom: 0; width: 100%; font-size: 11.5px;">
                    <thead>
                        <tr style="background: #0f172a; color: #ffffff;">
                            <th style="padding: 8px 10px; width: 22%;">Product Name</th>
                            <th style="padding: 8px 10px; width: 8%;">SKU</th>
                            <th style="padding: 8px 10px; width: 13%;">Company</th>
                            <th style="padding: 8px 10px; width: 10%; text-align: center;">Stock in Hand</th>
                            <th style="padding: 8px 10px; width: 11%; text-align: center;">Nearest Expiry</th>
                            <th style="padding: 8px 10px; width: 8%; text-align: right;">DP (Cost)</th>
                            <th style="padding: 8px 10px; width: 8%; text-align: right;">TP (Trade)</th>
                            <th style="padding: 8px 10px; width: 10%; text-align: right;">DP Valuation</th>
                            <th style="padding: 8px 10px; width: 10%; text-align: right;">TP Valuation</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($stock_items as $item)
                            @php
                                $dp_val = $item->current_stock * $item->dp;
                                $tp_val = $item->current_stock * $item->tp;
                                $exp_date = $item->nearest_expiry ?? null;
                                $is_expired = !empty($exp_date) && $exp_date < date('Y-m-d');
                                $is_expiring_soon = !empty($exp_date) && !$is_expired && $exp_date <= date('Y-m-d', strtotime('+30 days'));
                            @endphp
                            <tr style="vertical-align: middle;">
                                <td style="padding: 6px 10px;"><strong>{{ $item->product_name }}</strong></td>
                                <td style="padding: 6px 10px;"><code>{{ $item->sku }}</code></td>
                                <td style="padding: 6px 10px;"><span class="label label-default" style="border: 1px solid #cbd5e1;">{{ $item->company_name ?? 'General' }}</span></td>
                                <td style="padding: 6px 10px; text-align: center;" class="{{ $item->current_stock <= 0 ? 'text-red font-bold' : '' }}">
                                    <strong>{{ number_format($item->current_stock, 2) }}</strong> {{ $item->unit_name }}
                                </td>
                                <td style="padding: 6px 10px; text-align: center;">
                                    @if(!empty($exp_date))
                                        <span class="label {{ $is_expired ? 'bg-red' : ($is_expiring_soon ? 'bg-yellow' : 'bg-teal') }}" style="font-size: 10.5px;">
                                            {{ @format_date($exp_date) }}
                                            @if($is_expired) (Expired) @elseif($is_expiring_soon) (Soon) @endif
                                        </span>
                                    @else
                                        <span class="text-muted">&mdash;</span>
                                    @endif
                                </td>
                                <td style="padding: 6px 10px; text-align: right;"><span class="display_currency" data-currency_symbol="true">{{ $item->dp }}</span></td>
                                <td style="padding: 6px 10px; text-align: right;"><span class="display_currency" data-currency_symbol="true">{{ $item->tp }}</span></td>
                                <td style="padding: 6px 10px; text-align: right; color: #2563eb; font-weight: 700;"><span class="display_currency" data-currency_symbol="true">{{ $dp_val }}</span></td>
                                <td style="padding: 6px 10px; text-align: right; color: #16a34a; font-weight: 700;"><span class="display_currency" data-currency_symbol="true">{{ $tp_val }}</span></td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="text-center text-muted" style="padding: 24px;">No stock items available.</td>
                            </tr>
                        @endforelse
                    </tbody>
                    <tfoot>
                        @if(($damage_capital ?? 0) > 0)
                        <tr style="background: #f8fafc; font-weight: 700;">
                            <td colspan="7" style="padding: 7px 10px; text-align: right; color: #334155;">Product Stock Subtotal:</td>
                            <td style="padding: 7px 10px; text-align: right; color: #2563eb;"><span class="display_currency" data-currency_symbol="true">{{ $base_dp_valuation ?? $total_dp_valuation }}</span></td>
                            <td style="padding: 7px 10px; text-align: right; color: #16a34a;"><span class="display_currency" data-currency_symbol="true">{{ $total_tp_valuation }}</span></td>
                        </tr>
                        <tr style="background: #fffbeb; font-weight: 700;">
                            <td colspan="7" style="padding: 7px 10px; text-align: right; color: #b45309;">+ Unsettled Damage Capital (Added to Purchase Stock Value):</td>
                            <td style="padding: 7px 10px; text-align: right; color: #d97706;">+<span class="display_currency" data-currency_symbol="true">{{ $damage_capital }}</span></td>
                            <td style="padding: 7px 10px; text-align: right; color: #94a3b8;">&mdash;</td>
                        </tr>
                        @endif
                        @if(($free_goods_amount_capital ?? 0) > 0)
                        <tr style="background: #ecfdf5; font-weight: 700;">
                            <td colspan="7" style="padding: 7px 10px; text-align: right; color: #047857;">+ Free Goods Cash Settlement (Added to Purchase Stock Value):</td>
                            <td style="padding: 7px 10px; text-align: right; color: #059669;">+<span class="display_currency" data-currency_symbol="true">{{ $free_goods_amount_capital }}</span></td>
                            <td style="padding: 7px 10px; text-align: right; color: #94a3b8;">&mdash;</td>
                        </tr>
                        @endif
                        <tr style="background: #f1f5f9; font-weight: 900; border-top: 2px solid #0f172a;">
                            <td colspan="7" style="padding: 8px 10px; text-align: right; text-transform: uppercase;">Total Stock Valuation (Capital by DP / Sales Potential by TP):</td>
                            <td style="padding: 8px 10px; text-align: right; color: #2563eb; font-size: 12.5px;"><span class="display_currency" data-currency_symbol="true">{{ $total_dp_valuation }}</span></td>
                            <td style="padding: 8px 10px; text-align: right; color: #16a34a; font-size: 12.5px;"><span class="display_currency" data-currency_symbol="true">{{ $total_tp_valuation }}</span></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    </div>

    <!-- Official Signatures (Print Only) -->
    <div class="print-signatures" style="display: none; margin-top: 40px; page-break-inside: avoid;">
        <table style="width: 100%; border: none;">
            <tr>
                <td style="width: 25%; text-align: center; border-top: 1px dashed #000; padding-top: 6px; font-size: 11px;">
                    <strong>Stock In-Charge</strong>
                </td>
                <td style="width: 12%;"></td>
                <td style="width: 25%; text-align: center; border-top: 1px dashed #000; padding-top: 6px; font-size: 11px;">
                    <strong>Warehouse Manager</strong>
                </td>
                <td style="width: 12%;"></td>
                <td style="width: 26%; text-align: center; border-top: 1px dashed #000; padding-top: 6px; font-size: 11px;">
                    <strong>Authorized Signature</strong>
                </td>
            </tr>
        </table>
    </div>
</section>
@endsection

@section('css')
<style>
@media print {
    @page {
        margin: 8mm 6mm;
        size: auto;
    }
    body {
        background: #ffffff !important;
        font-size: 10.5px !important;
        color: #000000 !important;
    }
    .main-header, .main-sidebar, .content-header, .no-print, .btn, .select2, .box-header, .main-footer {
        display: none !important;
    }
    .content-wrapper, .content {
        margin: 0 !important;
        padding: 0 !important;
        background: #ffffff !important;
        border: none !important;
    }
    .print-only-header, .print-stock-summary-box, .print-signatures {
        display: block !important;
    }
    .box {
        border: none !important;
        box-shadow: none !important;
    }
    table#stock_report_table {
        border-collapse: collapse !important;
        width: 100% !important;
        border: 1px solid #000000 !important;
    }
    table#stock_report_table th {
        background: #e2e8f0 !important;
        color: #000000 !important;
        border: 1px solid #000000 !important;
        padding: 4px 6px !important;
        font-size: 10px !important;
    }
    table#stock_report_table td {
        border: 1px solid #cbd5e1 !important;
        padding: 4px 6px !important;
        font-size: 10px !important;
    }
    table#stock_report_table tr {
        page-break-inside: avoid !important;
    }
    table#stock_report_table thead {
        display: table-header-group !important;
    }
    table#stock_report_table tfoot {
        display: table-footer-group !important;
    }
    .label, code {
        border: none !important;
        padding: 0 !important;
        background: transparent !important;
        color: #000000 !important;
    }
}
</style>
@endsection
