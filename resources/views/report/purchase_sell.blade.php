@extends('layouts.app')
@section('title', __( 'report.purchase_sell' ))

@section('content')

<!-- Screen Header (No Print) -->
<section class="content-header no-print">
    <div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 10px;">
        <div>
            <h1 class="tw-text-xl md:tw-text-3xl tw-font-bold tw-text-black" style="margin: 0;">
                <i class="fa fa-exchange-alt text-primary"></i> @lang( 'report.purchase_sell' )
            </h1>
            <p class="tw-text-xs md:tw-text-sm tw-text-gray-600 tw-font-medium" style="margin: 4px 0 0 0;">
                @lang( 'report.purchase_sell_msg' )
            </p>
        </div>
        <div style="display: flex; align-items: center; gap: 8px;">
            <button type="button" class="btn btn-primary" onclick="window.print();" style="font-weight: 700; border-radius: 8px; box-shadow: 0 2px 6px rgba(37,99,235,0.3);">
                <i class="fa fa-print"></i> @lang('messages.print') Statement
            </button>
        </div>
    </div>
</section>

<!-- Dedicated Formal Print Header (Print Only) -->
<div class="print-formal-header" style="display: none;">
    <div style="text-align: center; border-bottom: 2px solid #0f172a; padding-bottom: 6px; margin-bottom: 10px;">
        <h2 style="margin: 0; font-size: 18px; font-weight: 900; color: #0f172a; text-transform: uppercase;">
            {{ session('business.name') ?? 'Dealership Distribution Hub' }}
        </h2>
        <h4 style="margin: 2px 0 0 0; font-size: 12.5px; font-weight: 700; color: #334155;">
            Purchase & Sale Operations Summary Statement
        </h4>
        <div style="margin-top: 4px; font-size: 10px; color: #64748b; display: flex; justify-content: space-between;">
            <span><strong>Location:</strong> All Locations</span>
            <span><strong>Generated Date:</strong> {{ date('d M Y, h:i A') }}</span>
        </div>
    </div>
</div>

<!-- Main content -->
<section class="content" style="padding-top: 10px;">
    <!-- Filter Row (Screen Only) -->
    <div class="box box-solid no-print" style="border-radius: 12px; border: 1px solid #e2e8f0; margin-bottom: 16px;">
        <div class="box-body" style="padding: 14px 20px;">
            <div class="row" style="display: flex; align-items: center; justify-content: flex-end; flex-wrap: wrap; gap: 12px;">
                <div class="col-md-3 col-sm-6" style="padding-left: 0;">
                    <div class="input-group">
                        <span class="input-group-addon bg-light-blue" style="border-radius: 6px 0 0 6px;"><i class="fa fa-map-marker-alt"></i></span>
                        <select class="form-control select2" id="purchase_sell_location_filter" style="width: 100%;">
                            @foreach($business_locations as $key => $value)
                                <option value="{{ $key }}">{{ $value }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="col-md-3 col-sm-6">
                    <button type="button" class="btn btn-primary btn-block" id="purchase_sell_date_filter" style="font-weight: 600; border-radius: 6px; text-align: left; display: flex; justify-content: space-between; align-items: center;">
                        <span><i class="fa fa-calendar-alt"></i> {{ __('messages.filter_by_date') }}</span>
                        <i class="fa fa-caret-down"></i>
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- ==================== 1. MASTER KPI SCORECARDS ==================== -->
    <!-- Screen View: Flex Cards -->
    <div class="kpi-cards-screen-wrapper no-print" style="margin-bottom: 16px; display: flex; flex-wrap: wrap; gap: 12px;">
        <!-- Invoiced Sales -->
        <div style="flex: 1 1 calc(25% - 10px); min-width: 180px;">
            <div style="background: #ffffff; border: 1px solid #cbd5e1; border-top: 3px solid #16a34a; border-radius: 10px; padding: 12px 14px; box-shadow: 0 2px 6px rgba(0,0,0,0.03);">
                <span style="font-size: 10.5px; font-weight: 700; color: #64748b; text-transform: uppercase; display: block;">Total Market Sales (TP)</span>
                <h3 class="total_sell" style="margin: 4px 0 2px 0; font-size: 18px; font-weight: 900; color: #16a34a;">
                    <i class="fas fa-sync fa-spin fa-fw"></i>
                </h3>
                <small style="font-size: 10px; color: #94a3b8;"><i class="fa fa-shopping-cart text-success"></i> Delivered to Retailers</small>
            </div>
        </div>

        <!-- Total Purchases -->
        <div style="flex: 1 1 calc(25% - 10px); min-width: 180px;">
            <div style="background: #ffffff; border: 1px solid #cbd5e1; border-top: 3px solid #2563eb; border-radius: 10px; padding: 12px 14px; box-shadow: 0 2px 6px rgba(0,0,0,0.03);">
                <span style="font-size: 10.5px; font-weight: 700; color: #64748b; text-transform: uppercase; display: block;">Total Procurement (DP)</span>
                <h3 class="total_purchase" style="margin: 4px 0 2px 0; font-size: 18px; font-weight: 900; color: #2563eb;">
                    <i class="fas fa-sync fa-spin fa-fw"></i>
                </h3>
                <small style="font-size: 10px; color: #94a3b8;"><i class="fa fa-truck-loading text-primary"></i> Inward from Principals</small>
            </div>
        </div>

        <!-- Trade Surplus (Sales - Purchases) -->
        <div style="flex: 1 1 calc(25% - 10px); min-width: 180px;">
            <div style="background: #ffffff; border: 1px solid #cbd5e1; border-top: 3px solid #10b981; border-radius: 10px; padding: 12px 14px; box-shadow: 0 2px 6px rgba(0,0,0,0.03);">
                <span style="font-size: 10.5px; font-weight: 700; color: #64748b; text-transform: uppercase; display: block;">Trade Growth Surplus</span>
                <h3 class="sell_minus_purchase" style="margin: 4px 0 2px 0; font-size: 18px; font-weight: 900; color: #059669;">
                    <i class="fas fa-sync fa-spin fa-fw"></i>
                </h3>
                <small style="font-size: 10px; color: #94a3b8;"><i class="fa fa-chart-line text-success"></i> Sales Volume vs Procurement</small>
            </div>
        </div>

        <!-- Net Due Position -->
        <div style="flex: 1 1 calc(25% - 10px); min-width: 180px;">
            <div style="background: #ffffff; border: 1px solid #cbd5e1; border-top: 3px solid #f59e0b; border-radius: 10px; padding: 12px 14px; box-shadow: 0 2px 6px rgba(0,0,0,0.03);">
                <span style="font-size: 10.5px; font-weight: 700; color: #64748b; text-transform: uppercase; display: block;">Net Working Capital Due</span>
                <h3 class="difference_due" style="margin: 4px 0 2px 0; font-size: 18px; font-weight: 900; color: #d97706;">
                    <i class="fas fa-sync fa-spin fa-fw"></i>
                </h3>
                <small style="font-size: 10px; color: #94a3b8;"><i class="fa fa-balance-scale text-warning"></i> Market Due - Supplier Payable</small>
            </div>
        </div>
    </div>

    <!-- Print View: Bulletproof 4-Column Table Grid (Only on Print) -->
    <div class="print-kpi-table-box" style="display: none; margin-bottom: 8px;">
        <table style="width: 100%; border-collapse: collapse; table-layout: fixed; border: 1.5px solid #0f172a;">
            <thead>
                <tr style="background: #f1f5f9; font-size: 9px; text-transform: uppercase; font-weight: 800; border-bottom: 1px solid #0f172a;">
                    <th style="width: 25%; padding: 4px 6px; border: 1px solid #cbd5e1; text-align: left; color: #16a34a;">Market Sales (TP)</th>
                    <th style="width: 25%; padding: 4px 6px; border: 1px solid #cbd5e1; text-align: left; color: #2563eb;">Total Purchases (DP)</th>
                    <th style="width: 25%; padding: 4px 6px; border: 1px solid #cbd5e1; text-align: left; color: #059669;">Trade Growth Surplus</th>
                    <th style="width: 25%; padding: 4px 6px; border: 1px solid #cbd5e1; text-align: left; color: #d97706;">Net Due Difference</th>
                </tr>
            </thead>
            <tbody>
                <tr style="font-weight: 900; font-size: 12.5px;">
                    <td style="width: 25%; padding: 4px 6px; border: 1px solid #cbd5e1; color: #16a34a;"><span class="total_sell">-</span></td>
                    <td style="width: 25%; padding: 4px 6px; border: 1px solid #cbd5e1; color: #2563eb;"><span class="total_purchase">-</span></td>
                    <td style="width: 25%; padding: 4px 6px; border: 1px solid #cbd5e1; color: #059669;"><span class="sell_minus_purchase">-</span></td>
                    <td style="width: 25%; padding: 4px 6px; border: 1px solid #cbd5e1; color: #d97706;"><span class="difference_due">-</span></td>
                </tr>
            </tbody>
        </table>
    </div>

    <!-- ==================== 2. DETAILED 2-COLUMN BREAKDOWN ==================== -->
    <div class="breakdown-wrapper" style="margin-bottom: 12px;">
        <table style="width: 100%; border-collapse: collapse; table-layout: fixed; border: none;">
            <tr>
                <!-- Left Column: Purchases (Inward) -->
                <td style="width: 50%; vertical-align: top; padding-right: 6px;">
                    <div class="box box-solid" style="border: 1px solid #cbd5e1; border-radius: 10px; overflow: hidden; margin-bottom: 0; box-shadow: none;">
                        <div class="box-header with-border" style="background: #f8fafc; padding: 8px 12px; border-bottom: 1px solid #cbd5e1;">
                            <h4 class="box-title" style="font-size: 12.5px; font-weight: 800; color: #0f172a; margin: 0;">
                                <i class="fa fa-truck text-primary" style="margin-right: 4px;"></i> 📥 Purchases & Company Payables (Inward)
                            </h4>
                        </div>
                        <div class="box-body" style="padding: 0;">
                            <table class="table table-striped table-hover" style="margin-bottom: 0; font-size: 10.5px; width: 100%; border-collapse: collapse;">
                                <tbody>
                                    <tr>
                                        <td style="padding: 7px 10px; width: 62%;"><strong>Total Purchase (Exc. Tax)</strong></td>
                                        <td class="text-right font-bold" style="padding: 7px 10px; width: 38%; white-space: nowrap;"><span class="total_purchase"><i class="fas fa-sync fa-spin fa-fw"></i></span></td>
                                    </tr>
                                    <tr>
                                        <td style="padding: 7px 10px; width: 62%;"><strong>Purchase Including Tax</strong></td>
                                        <td class="text-right font-bold" style="padding: 7px 10px; width: 38%; white-space: nowrap;"><span class="purchase_inc_tax"><i class="fas fa-sync fa-spin fa-fw"></i></span></td>
                                    </tr>
                                    <tr>
                                        <td style="padding: 7px 10px; width: 62%;"><strong>Purchase Returns (Inc. Tax)</strong></td>
                                        <td class="text-right font-bold text-muted" style="padding: 7px 10px; width: 38%; white-space: nowrap;"><span class="purchase_return_inc_tax"><i class="fas fa-sync fa-spin fa-fw"></i></span></td>
                                    </tr>
                                    <tr style="background: #f1f5f9; font-weight: 800; border-top: 1.5px solid #cbd5e1;">
                                        <td style="padding: 7px 10px; color: #0f172a;">
                                            <strong>Principal / Supplier Payable Due:</strong>
                                        </td>
                                        <td class="text-right" style="padding: 7px 10px; color: #dc2626; white-space: nowrap;">
                                            <span class="purchase_due"><i class="fas fa-sync fa-spin fa-fw"></i></span>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </td>

                <!-- Right Column: Sales (Outward) -->
                <td style="width: 50%; vertical-align: top; padding-left: 6px;">
                    <div class="box box-solid" style="border: 1px solid #cbd5e1; border-radius: 10px; overflow: hidden; margin-bottom: 0; box-shadow: none;">
                        <div class="box-header with-border" style="background: #f8fafc; padding: 8px 12px; border-bottom: 1px solid #cbd5e1;">
                            <h4 class="box-title" style="font-size: 12.5px; font-weight: 800; color: #0f172a; margin: 0;">
                                <i class="fa fa-shopping-bag text-success" style="margin-right: 4px;"></i> 📤 Sales & Market Receivables (Outward)
                            </h4>
                        </div>
                        <div class="box-body" style="padding: 0;">
                            <table class="table table-striped table-hover" style="margin-bottom: 0; font-size: 10.5px; width: 100%; border-collapse: collapse;">
                                <tbody>
                                    <tr>
                                        <td style="padding: 7px 10px; width: 62%;"><strong>Total Sales (Exc. Tax)</strong></td>
                                        <td class="text-right font-bold" style="padding: 7px 10px; width: 38%; white-space: nowrap;"><span class="total_sell"><i class="fas fa-sync fa-spin fa-fw"></i></span></td>
                                    </tr>
                                    <tr>
                                        <td style="padding: 7px 10px; width: 62%;"><strong>Sales Including Tax</strong></td>
                                        <td class="text-right font-bold" style="padding: 7px 10px; width: 38%; white-space: nowrap;"><span class="sell_inc_tax"><i class="fas fa-sync fa-spin fa-fw"></i></span></td>
                                    </tr>
                                    <tr>
                                        <td style="padding: 7px 10px; width: 62%;"><strong>Sales Returns (Inc. Tax)</strong></td>
                                        <td class="text-right font-bold text-muted" style="padding: 7px 10px; width: 38%; white-space: nowrap;"><span class="total_sell_return"><i class="fas fa-sync fa-spin fa-fw"></i></span></td>
                                    </tr>
                                    <tr style="background: #f1f5f9; font-weight: 800; border-top: 1.5px solid #cbd5e1;">
                                        <td style="padding: 7px 10px; color: #0f172a;">
                                            <strong>Customer / Market Outstanding Due:</strong>
                                        </td>
                                        <td class="text-right" style="padding: 7px 10px; color: #dc2626; white-space: nowrap;">
                                            <span class="sell_due"><i class="fas fa-sync fa-spin fa-fw"></i></span>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </td>
            </tr>
        </table>
    </div>

    <!-- ==================== 3. FINANCIAL SETTLEMENT SUMMARY ==================== -->
    <div class="box box-solid" style="border: 1px solid #cbd5e1; border-radius: 10px; overflow: hidden; margin-bottom: 12px;">
        <div class="box-header with-border" style="background: #0f172a; color: #ffffff; padding: 10px 14px;">
            <h4 class="box-title" style="font-size: 13px; font-weight: 800; margin: 0; color: #ffffff;">
                <i class="fa fa-balance-scale text-primary" style="margin-right: 6px;"></i> Financial Balance & Settlement Intelligence
            </h4>
        </div>
        <div class="box-body" style="padding: 14px 18px; background: #ffffff;">
            <div class="row" style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 14px;">
                <div style="flex: 1; min-width: 240px;">
                    <span style="font-size: 11px; font-weight: 700; color: #64748b; text-transform: uppercase;">Net Trade Balance (Total Sales - Total Purchases):</span>
                    <h3 style="margin: 4px 0 0 0; font-size: 20px; font-weight: 900; color: #059669; font-family: monospace;">
                        <span class="sell_minus_purchase"><i class="fas fa-sync fa-spin fa-fw"></i></span>
                    </h3>
                    <small style="font-size: 10px; color: #94a3b8;">Total volume addition over purchase cost</small>
                </div>

                <div style="flex: 1; min-width: 240px; border-left: 2px solid #e2e8f0; padding-left: 18px;">
                    <span style="font-size: 11px; font-weight: 700; color: #64748b; text-transform: uppercase;">Net Outstanding Liquidity (Market Due - Supplier Due):</span>
                    <h3 style="margin: 4px 0 0 0; font-size: 20px; font-weight: 900; color: #d97706; font-family: monospace;">
                        <span class="difference_due"><i class="fas fa-sync fa-spin fa-fw"></i></span>
                    </h3>
                    <small style="font-size: 10px; color: #94a3b8;">Positive means more receivables from market than payables to suppliers</small>
                </div>
            </div>
        </div>
    </div>

    <!-- Official Signatures (Print Only) -->
    <div class="print-signatures" style="display: none; margin-top: 24px; page-break-inside: avoid;">
        <table style="width: 100%; border: none;">
            <tr>
                <td style="width: 25%; text-align: center; border-top: 1px dashed #000; padding-top: 4px; font-size: 9.5px;">
                    <strong>Prepared By</strong>
                </td>
                <td style="width: 12%;"></td>
                <td style="width: 25%; text-align: center; border-top: 1px dashed #000; padding-top: 4px; font-size: 9.5px;">
                    <strong>Accounts Officer</strong>
                </td>
                <td style="width: 12%;"></td>
                <td style="width: 26%; text-align: center; border-top: 1px dashed #000; padding-top: 4px; font-size: 9.5px;">
                    <strong>Authorized Signature</strong>
                </td>
            </tr>
        </table>
    </div>

</section>
@stop

@section('css')
<style>
/* ==================== BULLETPROOF PRINT STYLES ==================== */
@media print {
    @page {
        margin: 12mm 10mm 10mm 12mm !important;
        size: auto !important;
    }
    html, body {
        background: #ffffff !important;
        font-size: 9.5px !important;
        color: #000000 !important;
        margin: 0 !important;
        padding: 0 !important;
        width: 100% !important;
    }
    .main-header, .main-sidebar, .content-header, .no-print, .btn, .select2, .main-footer, .print_section {
        display: none !important;
    }
    .wrapper, .content-wrapper, .content, .row {
        margin: 0 !important;
        padding: 0 !important;
        background: #ffffff !important;
        border: none !important;
        left: 0 !important;
        width: 100% !important;
        box-sizing: border-box !important;
    }
    .print-formal-header, .print-kpi-table-box, .print-signatures {
        display: block !important;
    }
    .kpi-cards-screen-wrapper {
        display: none !important;
    }
    .box {
        border: 1px solid #000000 !important;
        box-shadow: none !important;
    }
    table {
        border-collapse: collapse !important;
    }
    td, th {
        padding: 3px 5px !important;
    }
}
</style>
@endsection

@section('javascript')
<script src="{{ asset('js/report.js?v=' . $asset_v) }}"></script>
@endsection
