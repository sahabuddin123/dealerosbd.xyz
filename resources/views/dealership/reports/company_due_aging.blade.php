@extends('layouts.app')
@section('title', __('dealership.company_due_aging'))

@section('content')
<!-- Screen Content Header -->
<section class="content-header no-print">
    <div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 10px;">
        <div>
            <h1 class="tw-text-xl md:tw-text-3xl tw-font-bold tw-text-black" style="margin: 0;">
                <i class="fa fa-history text-primary"></i> @lang('dealership.company_due_aging')
            </h1>
            <p class="tw-text-xs md:tw-text-sm tw-text-gray-600 tw-font-medium" style="margin: 4px 0 0 0;">
                Company & Retailer Customer Due Aging Analysis (0-15, 16-30, 31-60, 60+ Days)
            </p>
        </div>
        <div class="no-print">
            <button type="button" class="btn btn-primary" onclick="window.print();" style="font-weight: 700; border-radius: 8px; box-shadow: 0 2px 6px rgba(37,99,235,0.3);">
                <i class="fa fa-print"></i> Print Statement
            </button>
        </div>
    </div>
</section>

<!-- Dedicated Printable Formal Header (Print Only) -->
<div class="print-only-header" style="display: none;">
    <div style="text-align: center; border-bottom: 2px solid #0f172a; padding-bottom: 10px; margin-bottom: 15px;">
        <h2 style="margin: 0; font-size: 22px; font-weight: 900; color: #0f172a; text-transform: uppercase;">
            {{ session('business.name') ?? 'Dealership Distribution Hub' }}
        </h2>
        <h4 style="margin: 4px 0 0 0; font-size: 14px; font-weight: 700; color: #334155;">
            Customer & Retailer Due Invoice Aging Statement
        </h4>
        <div style="margin-top: 6px; font-size: 11px; color: #64748b; display: flex; justify-content: space-between;">
            <span><strong>Company Filter:</strong> {{ !empty($company_id) && isset($companies[$company_id]) ? $companies[$company_id] : 'All Principal Companies' }}</span>
            <span><strong>Generated Date:</strong> {{ date('d M Y, h:i A') }}</span>
        </div>
    </div>
</div>

<section class="content" style="padding-top: 10px;">
    <!-- Filter Card (Screen Only) -->
    <div class="box box-solid no-print" style="border-radius: 12px; border: 1px solid #e2e8f0; margin-bottom: 16px;">
        <div class="box-body" style="padding: 16px 20px;">
            {!! Form::open(['url' => action([\App\Http\Controllers\DealershipController::class, 'reportCompanyDueAging']), 'method' => 'GET']) !!}
            <div class="row" style="display: flex; align-items: flex-end; flex-wrap: wrap; gap: 12px;">
                <div class="col-md-4 col-sm-6" style="padding-left: 0;">
                    <label style="font-size: 12px; font-weight: 700; color: #475569;">Filter by Principal / Company:</label>
                    {!! Form::select('company_id', $companies, $company_id, ['class' => 'form-control select2', 'style' => 'width: 100%;']) !!}
                </div>
                <div class="col-md-4 col-sm-6">
                    <button type="submit" class="btn btn-primary" style="font-weight: 600; border-radius: 6px;">
                        <i class="fa fa-filter"></i> Run Aging Analysis
                    </button>
                    <a href="{{ action([\App\Http\Controllers\DealershipController::class, 'reportCompanyDueAging']) }}" class="btn btn-default" style="font-weight: 600; border-radius: 6px; margin-left: 4px;">
                        <i class="fa fa-sync"></i> Reset
                    </a>
                </div>
            </div>
            {!! Form::close() !!}
        </div>
    </div>

    <!-- ==================== AGING BUCKETS SUMMARY ==================== -->
    <!-- Screen View: 4 Modern Cards -->
    <div class="row no-print" style="margin-bottom: 8px;">
        <div class="col-md-3 col-sm-6 col-xs-12" style="margin-bottom: 12px;">
            <div style="background: #ffffff; border: 1px solid #e2e8f0; border-top: 3px solid #16a34a; border-radius: 12px; padding: 14px; box-shadow: 0 2px 6px rgba(0,0,0,0.03);">
                <span style="font-size: 11px; font-weight: 700; color: #64748b; text-transform: uppercase;">0 - 15 Days (Current)</span>
                <h3 style="margin: 6px 0 2px 0; font-size: 18px; font-weight: 900; color: #16a34a;" class="display_currency" data-currency_symbol="true">{{ $aging_buckets['0_15'] }}</h3>
                <small style="font-size: 11px; color: #94a3b8;"><i class="fa fa-check-circle text-success"></i> Normal Credit Period</small>
            </div>
        </div>
        <div class="col-md-3 col-sm-6 col-xs-12" style="margin-bottom: 12px;">
            <div style="background: #ffffff; border: 1px solid #e2e8f0; border-top: 3px solid #eab308; border-radius: 12px; padding: 14px; box-shadow: 0 2px 6px rgba(0,0,0,0.03);">
                <span style="font-size: 11px; font-weight: 700; color: #64748b; text-transform: uppercase;">16 - 30 Days</span>
                <h3 style="margin: 6px 0 2px 0; font-size: 18px; font-weight: 900; color: #d97706;" class="display_currency" data-currency_symbol="true">{{ $aging_buckets['16_30'] }}</h3>
                <small style="font-size: 11px; color: #94a3b8;"><i class="fa fa-clock text-warning"></i> Due for Collection</small>
            </div>
        </div>
        <div class="col-md-3 col-sm-6 col-xs-12" style="margin-bottom: 12px;">
            <div style="background: #ffffff; border: 1px solid #e2e8f0; border-top: 3px solid #f97316; border-radius: 12px; padding: 14px; box-shadow: 0 2px 6px rgba(0,0,0,0.03);">
                <span style="font-size: 11px; font-weight: 700; color: #64748b; text-transform: uppercase;">31 - 60 Days</span>
                <h3 style="margin: 6px 0 2px 0; font-size: 18px; font-weight: 900; color: #ea580c;" class="display_currency" data-currency_symbol="true">{{ $aging_buckets['31_60'] }}</h3>
                <small style="font-size: 11px; color: #94a3b8;"><i class="fa fa-exclamation-circle text-orange"></i> Overdue Attention</small>
            </div>
        </div>
        <div class="col-md-3 col-sm-6 col-xs-12" style="margin-bottom: 12px;">
            <div style="background: #ffffff; border: 1px solid #e2e8f0; border-top: 3px solid #dc2626; border-radius: 12px; padding: 14px; box-shadow: 0 2px 6px rgba(0,0,0,0.03);">
                <span style="font-size: 11px; font-weight: 700; color: #64748b; text-transform: uppercase;">60+ Days (Critical)</span>
                <h3 style="margin: 6px 0 2px 0; font-size: 18px; font-weight: 900; color: #dc2626;" class="display_currency" data-currency_symbol="true">{{ $aging_buckets['60_plus'] }}</h3>
                <small style="font-size: 11px; color: #94a3b8;"><i class="fa fa-skull-crossbones text-danger"></i> High Risk Overdue</small>
            </div>
        </div>
    </div>

    <!-- Print View: Compact 1-Row Summary Table (Print Only) -->
    <div class="print-aging-summary-box" style="margin-bottom: 14px;">
        <table style="width: 100%; border-collapse: collapse; text-align: center; font-size: 11px; border: 1.5px solid #0f172a;">
            <thead>
                <tr style="background: #f1f5f9; font-weight: 800; border-bottom: 1.5px solid #0f172a;">
                    <th style="padding: 6px 8px; border: 1px solid #cbd5e1; width: 20%; color: #16a34a;">0 - 15 Days (Current)</th>
                    <th style="padding: 6px 8px; border: 1px solid #cbd5e1; width: 20%; color: #d97706;">16 - 30 Days</th>
                    <th style="padding: 6px 8px; border: 1px solid #cbd5e1; width: 20%; color: #ea580c;">31 - 60 Days</th>
                    <th style="padding: 6px 8px; border: 1px solid #cbd5e1; width: 20%; color: #dc2626;">60+ Days (Critical)</th>
                    <th style="padding: 6px 8px; border: 1px solid #cbd5e1; width: 20%; background: #0f172a; color: #ffffff;">Total Market Due</th>
                </tr>
            </thead>
            <tbody>
                <tr style="font-weight: 900; font-size: 12.5px;">
                    <td style="padding: 6px 8px; border: 1px solid #cbd5e1; color: #16a34a;"><span class="display_currency" data-currency_symbol="true">{{ $aging_buckets['0_15'] }}</span></td>
                    <td style="padding: 6px 8px; border: 1px solid #cbd5e1; color: #d97706;"><span class="display_currency" data-currency_symbol="true">{{ $aging_buckets['16_30'] }}</span></td>
                    <td style="padding: 6px 8px; border: 1px solid #cbd5e1; color: #ea580c;"><span class="display_currency" data-currency_symbol="true">{{ $aging_buckets['31_60'] }}</span></td>
                    <td style="padding: 6px 8px; border: 1px solid #cbd5e1; color: #dc2626;"><span class="display_currency" data-currency_symbol="true">{{ $aging_buckets['60_plus'] }}</span></td>
                    <td style="padding: 6px 8px; border: 1px solid #cbd5e1; background: #f8fafc; font-size: 13px; color: #0f172a;"><span class="display_currency" data-currency_symbol="true">{{ $aging_buckets['total'] }}</span></td>
                </tr>
            </tbody>
        </table>
    </div>

    <!-- ==================== DUE INVOICES DATA TABLE ==================== -->
    <div class="box box-solid" style="border-radius: 12px; border: 1px solid #e2e8f0; overflow: hidden;">
        <div class="box-header with-border no-print" style="background: #f8fafc; padding: 14px 18px; display: flex; align-items: center; justify-content: space-between;">
            <h3 class="box-title" style="font-size: 15px; font-weight: 800; color: #0f172a; margin: 0;">
                <i class="fa fa-list-alt text-primary" style="margin-right: 6px;"></i> Customer Due Invoice Aging Details
            </h3>
            <span class="badge bg-yellow" style="font-size: 11px; padding: 4px 8px; border-radius: 6px;">
                {{ count($items) }} Invoices Pending
            </span>
        </div>

        <div class="box-body" style="padding: 0;">
            <div class="table-responsive">
                <table class="table table-bordered table-striped" id="due_aging_table" style="margin-bottom: 0; width: 100%; font-size: 11.5px;">
                    <thead>
                        <tr style="background: #0f172a; color: #ffffff;">
                            <th style="padding: 8px 10px; width: 9%;">Invoice No</th>
                            <th style="padding: 8px 10px; width: 9%;">Date</th>
                            <th style="padding: 8px 10px; width: 22%;">Customer / Retailer</th>
                            <th style="padding: 8px 10px; width: 12%;">Mobile</th>
                            <th style="padding: 8px 10px; width: 14%;">Company</th>
                            <th style="padding: 8px 10px; width: 10%; text-align: center;">Overdue</th>
                            <th style="padding: 8px 10px; width: 12%; text-align: right;">Total Amount</th>
                            <th style="padding: 8px 10px; width: 12%; text-align: right;">Outstanding Due</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($items as $row)
                            <tr style="vertical-align: middle;">
                                <td style="padding: 6px 10px;"><strong>{{ $row['invoice_no'] }}</strong></td>
                                <td style="padding: 6px 10px;">{{ @format_date($row['date']) }}</td>
                                <td style="padding: 6px 10px;"><strong>{{ $row['customer'] }}</strong></td>
                                <td style="padding: 6px 10px;">{{ $row['mobile'] }}</td>
                                <td style="padding: 6px 10px;">
                                    <span class="label label-default" style="font-size: 10px; border: 1px solid #cbd5e1;">{{ $row['company'] }}</span>
                                </td>
                                <td style="padding: 6px 10px; text-align: center;" class="{{ $row['days'] > 30 ? 'text-red font-bold' : '' }}">
                                    {{ $row['days'] }} Days
                                    @if($row['days'] <= 15)
                                        <small class="text-success block" style="font-size: 9.5px;">(0-15D)</small>
                                    @elseif($row['days'] <= 30)
                                        <small class="text-warning block" style="font-size: 9.5px;">(16-30D)</small>
                                    @elseif($row['days'] <= 60)
                                        <small class="text-orange block" style="font-size: 9.5px; color: #f97316;">(31-60D)</small>
                                    @else
                                        <small class="text-danger block" style="font-size: 9.5px; font-weight: 800;">(60+D)</small>
                                    @endif
                                </td>
                                <td style="padding: 6px 10px; text-align: right;">
                                    <span class="display_currency" data-currency_symbol="true">{{ $row['total'] }}</span>
                                </td>
                                <td style="padding: 6px 10px; text-align: right; font-weight: 800; color: #dc2626;">
                                    <span class="display_currency" data-currency_symbol="true">{{ $row['due'] }}</span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="text-center text-muted" style="padding: 24px;">
                                    <i class="fa fa-check-circle text-success fa-2x"></i>
                                    <p style="margin-top: 8px;">No pending customer dues found.</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                    <tfoot>
                        <tr style="background: #f1f5f9; font-weight: 900; border-top: 2px solid #0f172a;">
                            <td colspan="6" style="padding: 8px 10px; text-align: right; text-transform: uppercase; font-size: 11px;">
                                Total Outstanding Due:
                            </td>
                            <td style="padding: 8px 10px; text-align: right; font-size: 11.5px;">
                                <span class="display_currency" data-currency_symbol="true">{{ array_sum(array_column($items, 'total')) }}</span>
                            </td>
                            <td style="padding: 8px 10px; text-align: right; color: #dc2626; font-size: 12.5px;">
                                <span class="display_currency" data-currency_symbol="true">{{ $aging_buckets['total'] }}</span>
                            </td>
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
                    <strong>Accounts Officer</strong>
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
/* ==================== PRINT STYLES ==================== */
@media print {
    @page {
        margin: 12mm 10mm 10mm 12mm !important;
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
    .wrapper, .content-wrapper, .content, .row {
        margin: 0 !important;
        padding: 0 !important;
        background: #ffffff !important;
        border: none !important;
        left: 0 !important;
        width: 100% !important;
        box-sizing: border-box !important;
    }
    .print-only-header, .print-signatures {
        display: block !important;
    }
    .print-aging-summary-box {
        display: block !important;
        margin-bottom: 12px !important;
    }
    .box {
        border: none !important;
        box-shadow: none !important;
    }
    table#due_aging_table {
        border-collapse: collapse !important;
        width: 100% !important;
        border: 1px solid #000000 !important;
    }
    table#due_aging_table th {
        background: #e2e8f0 !important;
        color: #000000 !important;
        border: 1px solid #000000 !important;
        padding: 4px 6px !important;
        font-size: 10px !important;
    }
    table#due_aging_table td {
        border: 1px solid #cbd5e1 !important;
        padding: 4px 6px !important;
        font-size: 10px !important;
    }
    table#due_aging_table tr {
        page-break-inside: avoid !important;
    }
    table#due_aging_table thead {
        display: table-header-group !important;
    }
    table#due_aging_table tfoot {
        display: table-footer-group !important;
    }
    .label {
        border: none !important;
        padding: 0 !important;
        background: transparent !important;
        color: #000000 !important;
        font-size: 9.5px !important;
    }
}
</style>
@endsection
