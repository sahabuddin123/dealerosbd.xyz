@extends('layouts.app')
@section('title', 'Additional Income (SR Market Extra Collection)')

@section('content')
<!-- Screen Header -->
<section class="content-header no-print">
    <div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 10px;">
        <div>
            <h1 class="tw-text-xl md:tw-text-3xl tw-font-bold tw-text-black" style="margin: 0;">
                <i class="fa fa-plus-circle text-success"></i> Additional Income (SR Extra Collection)
            </h1>
            <p class="tw-text-xs md:tw-text-sm tw-text-gray-600 tw-font-medium" style="margin: 4px 0 0 0;">
                Accounting Audit Trail of Extra Amounts Collected / Handed Over by SRs / DSRs Above Invoice Value
            </p>
        </div>
        <div style="display: flex; gap: 8px; flex-wrap: wrap;">
            <a href="{{ action([\App\Http\Controllers\ReportController::class, 'getProfitLoss']) }}" class="btn btn-default" style="font-weight: 700; border-radius: 8px;">
                <i class="fa fa-chart-pie text-primary"></i> Profit &amp; Loss Report
            </a>
            <button type="button" class="btn btn-primary" onclick="window.print();" style="font-weight: 700; border-radius: 8px;">
                <i class="fa fa-print"></i> Print Statement
            </button>
        </div>
    </div>
</section>

<!-- Print Only Formal Header -->
<div class="print-only-header" style="display: none;">
    <div style="text-align: center; border-bottom: 2px solid #0f172a; padding-bottom: 8px; margin-bottom: 12px;">
        <h2 style="margin: 0; font-size: 20px; font-weight: 900; color: #0f172a; text-transform: uppercase;">
            {{ session('business.name') ?? 'Dealership Distribution Hub' }}
        </h2>
        <h4 style="margin: 3px 0 0 0; font-size: 13.5px; font-weight: 700; color: #334155;">
            SR / Market Additional Income Accounting Statement
        </h4>
        <div style="margin-top: 6px; font-size: 11px; color: #475569; display: flex; justify-content: space-between;">
            <span><strong>SR / DSR:</strong> {{ !empty($contact_id) && isset($customers[$contact_id]) ? $customers[$contact_id] : 'All SRs / DSRs' }}</span>
            <span><strong>Period:</strong> {{ $preset === 'all' ? 'All Time' : (\Carbon\Carbon::parse($start_date)->format('d/m/Y') . ' – ' . \Carbon\Carbon::parse($end_date)->format('d/m/Y')) }}</span>
            <span><strong>Printed:</strong> {{ date('d/m/Y, h:i A') }}</span>
        </div>
    </div>
</div>

<section class="content" style="padding-top: 10px;">
    <!-- Filter Bar -->
    <div class="box box-solid no-print" style="border-radius: 12px; border: 1px solid #e2e8f0; margin-bottom: 14px;">
        <div class="box-body" style="padding: 14px 18px;">
            {!! Form::open(['url' => action([\App\Http\Controllers\DealershipController::class, 'reportAdditionalIncome']), 'method' => 'GET']) !!}
            <div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 8px; margin-bottom: 12px;">
                <div class="btn-group btn-group-sm">
                    <a href="{{ action([\App\Http\Controllers\DealershipController::class, 'reportAdditionalIncome'], ['preset' => 'today', 'contact_id' => $contact_id, 'location_id' => $location_id]) }}" class="btn {{ $preset === 'today' ? 'btn-primary' : 'btn-default' }}" style="font-weight: 700;">⚡ Today</a>
                    <a href="{{ action([\App\Http\Controllers\DealershipController::class, 'reportAdditionalIncome'], ['preset' => 'yesterday', 'contact_id' => $contact_id, 'location_id' => $location_id]) }}" class="btn {{ $preset === 'yesterday' ? 'btn-primary' : 'btn-default' }}" style="font-weight: 700;">Yesterday</a>
                    <a href="{{ action([\App\Http\Controllers\DealershipController::class, 'reportAdditionalIncome'], ['contact_id' => $contact_id, 'location_id' => $location_id]) }}" class="btn {{ empty($preset) ? 'btn-primary' : 'btn-default' }}" style="font-weight: 700;">📅 This Month</a>
                    <a href="{{ action([\App\Http\Controllers\DealershipController::class, 'reportAdditionalIncome'], ['preset' => 'all', 'contact_id' => $contact_id, 'location_id' => $location_id]) }}" class="btn {{ $preset === 'all' ? 'btn-primary' : 'btn-default' }}" style="font-weight: 700;">All Time</a>
                </div>
                <span style="font-size: 12px; font-weight: 700; color: #475569;">
                    Active Period: {{ $preset === 'all' ? 'All Time' : (\Carbon\Carbon::parse($start_date)->format('d M Y') . ' – ' . \Carbon\Carbon::parse($end_date)->format('d M Y')) }}
                </span>
            </div>

            <div class="row">
                <div class="col-md-3 col-sm-6">
                    <div class="form-group" style="margin-bottom: 8px;">
                        <label style="font-size: 11.5px; font-weight: 700; color: #475569;">Date Range:</label>
                        {!! Form::text('date_range', $date_range, ['class' => 'form-control input-sm', 'id' => 'ai_date_range', 'placeholder' => 'Select Date Range', 'readonly']) !!}
                        {!! Form::hidden('start_date', $start_date, ['id' => 'ai_start_date']) !!}
                        {!! Form::hidden('end_date', $end_date, ['id' => 'ai_end_date']) !!}
                    </div>
                </div>
                <div class="col-md-3 col-sm-6">
                    <div class="form-group" style="margin-bottom: 8px;">
                        <label style="font-size: 11.5px; font-weight: 700; color: #475569;">SR / DSR (Customer):</label>
                        {!! Form::select('contact_id', $customers, $contact_id, ['class' => 'form-control input-sm select2', 'placeholder' => 'All SRs / DSRs', 'style' => 'width: 100%;']) !!}
                    </div>
                </div>
                <div class="col-md-2 col-sm-6">
                    <div class="form-group" style="margin-bottom: 8px;">
                        <label style="font-size: 11.5px; font-weight: 700; color: #475569;">Location:</label>
                        {!! Form::select('location_id', $locations, $location_id, ['class' => 'form-control input-sm select2', 'style' => 'width: 100%;']) !!}
                    </div>
                </div>
                <div class="col-md-2 col-sm-6">
                    <div class="form-group" style="margin-bottom: 8px;">
                        <label style="font-size: 11.5px; font-weight: 700; color: #475569;">Search Invoice / Note:</label>
                        <input type="text" name="search" class="form-control input-sm" value="{{ $search }}" placeholder="Inv#, SR, Note">
                    </div>
                </div>
                <div class="col-md-2 col-sm-12">
                    <label style="font-size: 11.5px;">&nbsp;</label>
                    <div style="display: flex; gap: 6px;">
                        <button type="submit" class="btn btn-sm btn-primary btn-block" style="font-weight: 700;"><i class="fa fa-filter"></i> Filter</button>
                        <a href="{{ action([\App\Http\Controllers\DealershipController::class, 'reportAdditionalIncome']) }}" class="btn btn-sm btn-default" title="Reset"><i class="fa fa-sync"></i></a>
                    </div>
                </div>
            </div>
            {!! Form::close() !!}
        </div>
    </div>

    <!-- KPI Cards -->
    <div class="row no-print" style="margin-bottom: 8px;">
        <div class="col-md-3 col-sm-6 col-xs-12" style="margin-bottom: 10px;">
            <div style="background: #f0fdf4; border: 1px solid #bbf7d0; border-top: 3px solid #16a34a; border-radius: 10px; padding: 13px 15px;">
                <span style="font-size: 10.5px; font-weight: 800; color: #166534; text-transform: uppercase;">Today's Additional Income</span>
                <h3 style="margin: 4px 0 2px 0; font-size: 20px; font-weight: 900; color: #15803d;">+৳ {{ number_format($kpis['today_total'], 2) }}</h3>
                <small style="font-size: 11px; color: #166534;">Received extra today</small>
            </div>
        </div>
        <div class="col-md-3 col-sm-6 col-xs-12" style="margin-bottom: 10px;">
            <div style="background: #ffffff; border: 1px solid #cbd5e1; border-top: 3px solid #059669; border-radius: 10px; padding: 13px 15px;">
                <span style="font-size: 10.5px; font-weight: 800; color: #475569; text-transform: uppercase;">Selected Period Total</span>
                <h3 style="margin: 4px 0 2px 0; font-size: 20px; font-weight: 900; color: #059669;">+৳ {{ number_format($kpis['period_total'], 2) }}</h3>
                <small style="font-size: 11px; color: #64748b;">Across <strong>{{ $kpis['period_count'] }}</strong> Invoices (Included in Net Profit)</small>
            </div>
        </div>
        <div class="col-md-3 col-sm-6 col-xs-12" style="margin-bottom: 10px;">
            <div style="background: #ffffff; border: 1px solid #cbd5e1; border-top: 3px solid #0f172a; border-radius: 10px; padding: 13px 15px;">
                <span style="font-size: 10.5px; font-weight: 800; color: #475569; text-transform: uppercase;">All-Time Additional Income</span>
                <h3 style="margin: 4px 0 2px 0; font-size: 20px; font-weight: 900; color: #0f172a;">+৳ {{ number_format($kpis['all_time_total'], 2) }}</h3>
                <small style="font-size: 11px; color: #64748b;">Total cumulative market over-collection</small>
            </div>
        </div>
        <div class="col-md-3 col-sm-6 col-xs-12" style="margin-bottom: 10px;">
            <div style="background: #eff6ff; border: 1px solid #bfdbfe; border-top: 3px solid #2563eb; border-radius: 10px; padding: 13px 15px;">
                <span style="font-size: 10.5px; font-weight: 800; color: #1e40af; text-transform: uppercase;">Top SR / DSR (Period)</span>
                <h3 style="margin: 4px 0 2px 0; font-size: 18px; font-weight: 900; color: #1d4ed8; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">{{ $kpis['top_sr_name'] }}</h3>
                <small style="font-size: 11px; color: #1e40af;">Extra Given: <strong>+৳ {{ number_format($kpis['top_sr_amount'], 2) }}</strong></small>
            </div>
        </div>
    </div>

    <!-- Tabs -->
    <div class="nav-tabs-custom" style="border-radius: 10px; overflow: hidden; border: 1px solid #e2e8f0;">
        <ul class="nav nav-tabs no-print" style="background: #f8fafc;">
            <li class="active">
                <a href="#tab_ai_invoices" data-toggle="tab" style="font-weight: 700;">
                    <i class="fa fa-list text-success"></i> Invoice-wise Ledger ({{ count($invoices) }})
                </a>
            </li>
            <li>
                <a href="#tab_ai_sr_summary" data-toggle="tab" style="font-weight: 700;">
                    <i class="fa fa-users text-primary"></i> SR / DSR-wise Summary ({{ count($sr_summary) }})
                </a>
            </li>
        </ul>

        <div class="tab-content" style="padding: 0;">
            <!-- TAB 1: Invoice-wise Ledger -->
            <div class="tab-pane active" id="tab_ai_invoices">
                <div class="table-responsive">
                    <table class="table table-bordered table-striped table-hover" id="ai_ledger_table" style="margin-bottom: 0; font-size: 12px;">
                        <thead>
                            <tr style="background: #0f172a; color: #ffffff;">
                                <th style="width: 4%; text-align: center;">#</th>
                                <th style="width: 13%;">Date &amp; Time</th>
                                <th style="width: 9%;">Invoice No.</th>
                                <th style="width: 16%;">SR / DSR</th>
                                <th style="width: 11%; text-align: right;">Base Invoice (৳)</th>
                                <th style="width: 12%; text-align: right;">Additional Income (+)</th>
                                <th style="width: 11%; text-align: right;">Final Total (৳)</th>
                                <th style="width: 10%; text-align: right;">Paid (৳)</th>
                                <th style="width: 10%;">Note / Reason</th>
                                <th style="width: 4%; text-align: center;" class="no-print">Edit</th>
                            </tr>
                        </thead>
                        <tbody>
                            @php $sum_base = 0; $sum_ai = 0; $sum_final = 0; $sum_paid = 0; @endphp
                            @forelse($invoices as $idx => $inv)
                                @php
                                    $ai = floatval($inv->additional_income_amount ?? 0);
                                    $final = floatval($inv->final_total ?? 0);
                                    $base = max(0, $final - $ai);
                                    $paid = floatval($inv->total_paid ?? 0);
                                    $sum_base += $base;
                                    $sum_ai += $ai;
                                    $sum_final += $final;
                                    $sum_paid += $paid;
                                @endphp
                                <tr>
                                    <td class="text-center text-muted">{{ $idx + 1 }}</td>
                                    <td>{{ \Carbon\Carbon::parse($inv->transaction_date)->format('d/m/Y h:i A') }}</td>
                                    <td><strong>{{ $inv->invoice_no }}</strong></td>
                                    <td>
                                        <strong>{{ $inv->dsr_name ?? '-' }}</strong>
                                        @if(!empty($inv->dsr_mobile))
                                            <div style="font-size: 10.5px; color: #64748b;">{{ $inv->dsr_mobile }}</div>
                                        @endif
                                    </td>
                                    <td class="text-right">৳ {{ number_format($base, 2) }}</td>
                                    <td class="text-right" style="color: #059669; font-weight: 900; background: #f0fdf4;">+৳ {{ number_format($ai, 2) }}</td>
                                    <td class="text-right" style="font-weight: 800;">৳ {{ number_format($final, 2) }}</td>
                                    <td class="text-right" style="color: #15803d; font-weight: 700;">৳ {{ number_format($paid, 2) }}</td>
                                    <td>{{ $inv->additional_income_note ?: '—' }}</td>
                                    <td class="text-center no-print">
                                        <a href="{{ action([\App\Http\Controllers\SellPosController::class, 'edit'], [$inv->id]) }}" class="btn btn-xs btn-default text-primary" title="Open Invoice in POS">
                                            <i class="fa fa-edit"></i>
                                        </a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="10" class="text-center text-muted" style="padding: 28px;">
                                        <i class="fa fa-plus-circle fa-2x" style="color: #cbd5e1; margin-bottom: 6px;"></i><br>
                                        No Additional Income entries recorded for this period. Add Additional Income (+) inside POS Sale Summary whenever an SR pays extra from the market.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                        @if(count($invoices) > 0)
                        <tfoot>
                            <tr style="background: #f1f5f9; font-weight: 900; border-top: 2px solid #0f172a;">
                                <td colspan="4" class="text-right">TOTAL:</td>
                                <td class="text-right">৳ {{ number_format($sum_base, 2) }}</td>
                                <td class="text-right" style="color: #059669; font-size: 13px;">+৳ {{ number_format($sum_ai, 2) }}</td>
                                <td class="text-right">৳ {{ number_format($sum_final, 2) }}</td>
                                <td class="text-right" style="color: #15803d;">৳ {{ number_format($sum_paid, 2) }}</td>
                                <td colspan="2"></td>
                            </tr>
                        </tfoot>
                        @endif
                    </table>
                </div>
            </div>

            <!-- TAB 2: SR / DSR-wise Summary -->
            <div class="tab-pane no-print" id="tab_ai_sr_summary">
                <div class="table-responsive">
                    <table class="table table-bordered table-striped table-hover" style="margin-bottom: 0; font-size: 12px;">
                        <thead>
                            <tr style="background: #1e293b; color: #ffffff;">
                                <th>#</th>
                                <th>SR / DSR Name</th>
                                <th>Mobile</th>
                                <th class="text-center">Extra Invoices</th>
                                <th class="text-right">Base Invoice Total (৳)</th>
                                <th class="text-right">Total Additional Income (+)</th>
                                <th class="text-right">Avg Extra / Invoice (৳)</th>
                                <th class="text-right">Final Invoice Total (৳)</th>
                                <th>Last Extra Date</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($sr_summary as $idx => $sr)
                                @php
                                    $cnt = max(1, intval($sr->invoice_count));
                                    $avg = floatval($sr->total_additional_income) / $cnt;
                                @endphp
                                <tr>
                                    <td>{{ $idx + 1 }}</td>
                                    <td><strong>{{ $sr->dsr_name ?? '-' }}</strong></td>
                                    <td>{{ $sr->dsr_mobile ?? '-' }}</td>
                                    <td class="text-center"><span class="badge bg-green">{{ $sr->invoice_count }}</span></td>
                                    <td class="text-right">৳ {{ number_format($sr->total_base_invoice, 2) }}</td>
                                    <td class="text-right" style="color: #059669; font-weight: 900;">+৳ {{ number_format($sr->total_additional_income, 2) }}</td>
                                    <td class="text-right">৳ {{ number_format($avg, 2) }}</td>
                                    <td class="text-right" style="font-weight: 700;">৳ {{ number_format($sr->total_final_invoice, 2) }}</td>
                                    <td>{{ \Carbon\Carbon::parse($sr->last_date)->format('d/m/Y h:i A') }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="9" class="text-center text-muted" style="padding: 24px;">No SR extra collection records in this period.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Print Only Signatures -->
    <div class="print-signatures" style="display: none; margin-top: 38px; page-break-inside: avoid;">
        <table style="width: 100%; border: none;">
            <tr>
                <td style="width: 30%; text-align: center; border-top: 1px dashed #0f172a; padding-top: 6px; font-size: 11px;"><strong>Prepared By</strong></td>
                <td style="width: 5%;"></td>
                <td style="width: 30%; text-align: center; border-top: 1px dashed #0f172a; padding-top: 6px; font-size: 11px;"><strong>Accounts Officer</strong></td>
                <td style="width: 5%;"></td>
                <td style="width: 30%; text-align: center; border-top: 1px dashed #0f172a; padding-top: 6px; font-size: 11px;"><strong>Authorized Signature</strong></td>
            </tr>
        </table>
    </div>
</section>
@endsection

@section('css')
<style>
@media print {
    @page { size: A4 landscape; margin: 10mm; }
    .main-header, .main-sidebar, .content-header, .no-print, .main-footer, .nav-tabs { display: none !important; }
    .print-only-header, .print-signatures { display: block !important; }
    .content-wrapper, .content { margin: 0 !important; padding: 0 !important; background: #fff !important; }
    .nav-tabs-custom { border: none !important; box-shadow: none !important; }
    #tab_ai_invoices { display: block !important; }
    table#ai_ledger_table { width: 100% !important; border-collapse: collapse !important; font-size: 10px !important; }
    table#ai_ledger_table th, table#ai_ledger_table td { border: 1px solid #475569 !important; padding: 4px 6px !important; }
    table#ai_ledger_table thead tr { background: #e2e8f0 !important; color: #0f172a !important; }
}
</style>
@endsection

@section('javascript')
<script type="text/javascript">
$(document).ready(function() {
    if (typeof dateRangeSettings !== 'undefined' && $('#ai_date_range').length) {
        var cfg = Object.assign({}, dateRangeSettings);
        @if(!empty($start_date) && !empty($end_date) && $preset !== 'all')
            cfg.startDate = moment("{{ $start_date }}", "YYYY-MM-DD");
            cfg.endDate = moment("{{ $end_date }}", "YYYY-MM-DD");
        @endif
        $('#ai_date_range').daterangepicker(cfg, function(start, end) {
            $('#ai_date_range').val(start.format(moment_date_format) + ' ~ ' + end.format(moment_date_format));
            $('#ai_start_date').val(start.format('YYYY-MM-DD'));
            $('#ai_end_date').val(end.format('YYYY-MM-DD'));
        });
    }
});
</script>
@endsection
