@extends('layouts.app')
@section('title', __('dealership.dsr_performance'))

@section('content')
<!-- Screen Header -->
<section class="content-header no-print">
    <div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 10px;">
        <div>
            <h1 class="tw-text-xl md:tw-text-3xl tw-font-bold tw-text-black" style="margin: 0;">
                <i class="fa fa-user-tie text-primary"></i> @lang('dealership.dsr_performance')
            </h1>
            <p class="tw-text-xs md:tw-text-sm tw-text-gray-600 tw-font-medium" style="margin: 4px 0 0 0;">
                DSR Target vs Achievement, Sales Delivery, Collection & Commission Matrix
            </p>
        </div>
        <div>
            <button type="button" class="btn btn-primary" onclick="window.print();" style="font-weight: 700; border-radius: 8px;">
                <i class="fa fa-print"></i> Print Report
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
            DSR Field Force Performance & Commission Statement
        </h4>
        <div style="margin-top: 6px; font-size: 11px; color: #64748b; display: flex; justify-content: space-between;">
            <span><strong>Date Range:</strong> {{ @format_date($start_date) }} ~ {{ @format_date($end_date) }}</span>
            <span><strong>Generated Date:</strong> {{ date('d M Y, h:i A') }}</span>
        </div>
    </div>
</div>

<section class="content" style="padding-top: 10px;">
    <!-- Filter Card -->
    <div class="box box-solid no-print" style="border-radius: 12px; border: 1px solid #e2e8f0; margin-bottom: 16px;">
        <div class="box-body" style="padding: 16px 20px;">
            {!! Form::open(['url' => action([\App\Http\Controllers\DealershipController::class, 'reportDsrPerformance']), 'method' => 'GET']) !!}
            <div class="row" style="display: flex; align-items: flex-end; flex-wrap: wrap; gap: 12px;">
                <div class="col-md-3 col-sm-6" style="padding-left: 0;">
                    <label style="font-size: 12px; font-weight: 700; color: #475569;">From Date:</label>
                    {!! Form::date('start_date', $start_date, ['class' => 'form-control', 'style' => 'border-radius: 6px;']) !!}
                </div>
                <div class="col-md-3 col-sm-6">
                    <label style="font-size: 12px; font-weight: 700; color: #475569;">To Date:</label>
                    {!! Form::date('end_date', $end_date, ['class' => 'form-control', 'style' => 'border-radius: 6px;']) !!}
                </div>
                <div class="col-md-4 col-sm-6">
                    <button type="submit" class="btn btn-primary" style="font-weight: 600; border-radius: 6px;">
                        <i class="fa fa-filter"></i> Generate Report
                    </button>
                    <a href="{{ action([\App\Http\Controllers\DealershipController::class, 'reportDsrPerformance']) }}" class="btn btn-default" style="font-weight: 600; border-radius: 6px; margin-left: 4px;">
                        <i class="fa fa-sync"></i> Reset
                    </a>
                </div>
            </div>
            {!! Form::close() !!}
        </div>
    </div>

    <!-- Data Table Card -->
    <div class="box box-solid" style="border-radius: 12px; border: 1px solid #e2e8f0; overflow: hidden;">
        <div class="box-header with-border no-print" style="background: #f8fafc; padding: 14px 18px;">
            <h3 class="box-title" style="font-size: 15px; font-weight: 800; color: #0f172a; margin: 0;">
                <i class="fa fa-medal text-warning" style="margin-right: 6px;"></i> DSR Performance & Commission Sheet
            </h3>
        </div>

        <div class="box-body" style="padding: 0;">
            <div class="table-responsive">
                <table class="table table-bordered table-striped" id="dsr_report_table" style="margin-bottom: 0; width: 100%; font-size: 11.5px;">
                    <thead>
                        <tr style="background: #0f172a; color: #ffffff;">
                            <th style="padding: 8px 10px; width: 18%;">DSR Name</th>
                            <th style="padding: 8px 10px; width: 14%;">Assigned Route</th>
                            <th style="padding: 8px 10px; width: 11%; text-align: right;">Target (৳)</th>
                            <th style="padding: 8px 10px; width: 12%; text-align: right;">Actual Sales (৳)</th>
                            <th style="padding: 8px 10px; width: 11%; text-align: center;">Achievement</th>
                            <th style="padding: 8px 10px; width: 12%; text-align: right;">Collected (৳)</th>
                            <th style="padding: 8px 10px; width: 11%; text-align: right;">Market Due (৳)</th>
                            <th style="padding: 8px 10px; width: 11%; text-align: right;">Commission (৳)</th>
                        </tr>
                    </thead>
                    <tbody>
                        @php
                            $tot_target = 0;
                            $tot_sales = 0;
                            $tot_collected = 0;
                            $tot_due = 0;
                            $tot_cmmsn = 0;
                        @endphp
                        @forelse($report_data as $row)
                            @php
                                $tot_target += $row['target'];
                                $tot_sales += $row['sales'];
                                $tot_collected += $row['collected'];
                                $tot_due += $row['due'];
                                $tot_cmmsn += $row['commission_earned'];
                            @endphp
                            <tr style="vertical-align: middle;">
                                <td style="padding: 6px 10px;"><strong>{{ $row['name'] }}</strong></td>
                                <td style="padding: 6px 10px;">{{ $row['routes'] }}</td>
                                <td style="padding: 6px 10px; text-align: right;"><span class="display_currency" data-currency_symbol="true">{{ $row['target'] }}</span></td>
                                <td style="padding: 6px 10px; text-align: right; font-weight: 800;"><span class="display_currency" data-currency_symbol="true">{{ $row['sales'] }}</span></td>
                                <td style="padding: 6px 10px; text-align: center;">
                                    <span class="label {{ $row['achievement_pct'] >= 100 ? 'bg-green' : ($row['achievement_pct'] >= 70 ? 'bg-yellow' : 'bg-red') }}" style="font-size: 10.5px; padding: 2px 6px; border-radius: 4px;">
                                        {{ number_format($row['achievement_pct'], 1) }}%
                                    </span>
                                </td>
                                <td style="padding: 6px 10px; text-align: right; color: #16a34a; font-weight: 700;"><span class="display_currency" data-currency_symbol="true">{{ $row['collected'] }}</span></td>
                                <td style="padding: 6px 10px; text-align: right; color: #dc2626; font-weight: 700;"><span class="display_currency" data-currency_symbol="true">{{ $row['due'] }}</span></td>
                                <td style="padding: 6px 10px; text-align: right; font-weight: 800; color: #2563eb;"><span class="display_currency" data-currency_symbol="true">{{ $row['commission_earned'] }}</span></td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="text-center text-muted" style="padding: 24px;">No DSR data found for selected period.</td>
                            </tr>
                        @endforelse
                    </tbody>
                    <tfoot>
                        <tr style="background: #f1f5f9; font-weight: 900; border-top: 2px solid #0f172a;">
                            <td colspan="2" style="padding: 8px 10px; text-align: right; text-transform: uppercase;">Total:</td>
                            <td style="padding: 8px 10px; text-align: right;"><span class="display_currency" data-currency_symbol="true">{{ $tot_target }}</span></td>
                            <td style="padding: 8px 10px; text-align: right;"><span class="display_currency" data-currency_symbol="true">{{ $tot_sales }}</span></td>
                            <td style="padding: 8px 10px; text-align: center;">-</td>
                            <td style="padding: 8px 10px; text-align: right; color: #16a34a;"><span class="display_currency" data-currency_symbol="true">{{ $tot_collected }}</span></td>
                            <td style="padding: 8px 10px; text-align: right; color: #dc2626;"><span class="display_currency" data-currency_symbol="true">{{ $tot_due }}</span></td>
                            <td style="padding: 8px 10px; text-align: right; color: #2563eb;"><span class="display_currency" data-currency_symbol="true">{{ $tot_cmmsn }}</span></td>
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
                    <strong>Prepared By</strong>
                </td>
                <td style="width: 12%;"></td>
                <td style="width: 25%; text-align: center; border-top: 1px dashed #000; padding-top: 6px; font-size: 11px;">
                    <strong>DSR Supervisor</strong>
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
    .print-only-header, .print-signatures {
        display: block !important;
    }
    .box {
        border: none !important;
        box-shadow: none !important;
    }
    table#dsr_report_table {
        border-collapse: collapse !important;
        width: 100% !important;
        border: 1px solid #000000 !important;
    }
    table#dsr_report_table th {
        background: #e2e8f0 !important;
        color: #000000 !important;
        border: 1px solid #000000 !important;
        padding: 4px 6px !important;
        font-size: 10px !important;
    }
    table#dsr_report_table td {
        border: 1px solid #cbd5e1 !important;
        padding: 4px 6px !important;
        font-size: 10px !important;
    }
    table#dsr_report_table tr {
        page-break-inside: avoid !important;
    }
    table#dsr_report_table thead {
        display: table-header-group !important;
    }
    table#dsr_report_table tfoot {
        display: table-footer-group !important;
    }
    .label {
        border: none !important;
        padding: 0 !important;
        background: transparent !important;
        color: #000000 !important;
    }
}
</style>
@endsection
