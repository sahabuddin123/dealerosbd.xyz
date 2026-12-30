@extends('layouts.app')
@section('title', 'Claim Voucher #' . $claim->claim_no . ' - ' . session('business.name', 'Dealer OS'))

@section('content')
<style>
    @media print {
        @page {
            size: A4 portrait;
            margin: 8mm 10mm 10mm 10mm;
        }
        body {
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
            background: #ffffff !important;
            color: #0f172a !important;
            font-size: 10px !important;
            line-height: 1.3 !important;
        }
        .main-header, .main-sidebar, .content-header, .no-print, .btn, .main-footer, .alert {
            display: none !important;
        }
        .content-wrapper, .content {
            margin: 0 !important;
            padding: 0 !important;
            background: #ffffff !important;
        }
        .box, .nav-tabs-custom {
            border: none !important;
            box-shadow: none !important;
            margin: 0 !important;
            padding: 0 !important;
        }
        .print-voucher-wrapper {
            display: block !important;
            width: 100% !important;
        }
        table {
            width: 100% !important;
            border-collapse: collapse !important;
            page-break-inside: auto;
            font-size: 9.5px !important;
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
        thead th {
            background-color: #f1f5f9 !important;
            color: #0f172a !important;
            font-weight: 800 !important;
            font-size: 10px !important;
            text-transform: uppercase !important;
            border: 1px solid #475569 !important;
        }
        .signatures-wrap {
            page-break-inside: avoid !important;
            margin-top: 36px !important;
            border-top: 1px solid #94a3b8 !important;
            padding-top: 12px !important;
        }
    }

    /* Screen Styles */
    .voucher-card {
        background: #ffffff;
        border-radius: 8px;
        border: 1px solid #e2e8f0;
        box-shadow: 0 4px 15px rgba(0, 0, 0, 0.05);
        padding: 24px;
        margin-bottom: 20px;
    }
    .voucher-header {
        border-bottom: 2px solid #0e2a5c;
        padding-bottom: 12px;
        margin-bottom: 16px;
    }
    .voucher-meta-box {
        background: #f8fafc;
        border: 1px solid #cbd5e1;
        border-radius: 6px;
        padding: 12px 16px;
        margin-bottom: 16px;
    }
    .voucher-meta-title {
        font-size: 10px;
        font-weight: 700;
        color: #64748b;
        text-transform: uppercase;
        margin-bottom: 2px;
    }
    .voucher-meta-value {
        font-size: 13px;
        font-weight: 800;
        color: #0f172a;
    }
    .status-pill {
        display: inline-block;
        padding: 3px 10px;
        border-radius: 12px;
        font-size: 11px;
        font-weight: 800;
        text-transform: uppercase;
    }
</style>

<section class="content-header no-print">
    <div class="row">
        <div class="col-md-7">
            <h1 class="tw-text-xl md:tw-text-3xl tw-font-bold tw-text-black" style="margin-top: 0;">
                Claim Voucher #{{ $claim->claim_no }}
                <small class="tw-text-sm md:tw-text-base tw-text-gray-700 tw-font-semibold block" style="margin-top: 4px;">
                    Dealership Claims & Damage Settlement Statement
                </small>
            </h1>
        </div>
        <div class="col-md-5 text-right">
            <button type="button" class="btn btn-sm btn-primary" onclick="window.print();">
                <i class="fa fa-print"></i> Print Official Voucher
            </button>
            <a href="{{ action([\App\Http\Controllers\DealershipController::class, 'reportCompanyClaimsStatement'], ['company_id' => $claim->company_id]) }}" class="btn btn-sm btn-info">
                <i class="fa fa-file-invoice-dollar"></i> Company Claims Statement
            </a>
            <a href="{{ action([\App\Http\Controllers\DealershipController::class, 'claimsIndex']) }}" class="btn btn-sm btn-default">
                <i class="fa fa-arrow-left"></i> Back to Claims
            </a>
        </div>
    </div>
</section>

<section class="content">
    <div class="voucher-card">
        <!-- ==================== OFFICIAL VOUCHER HEADER ==================== -->
        <div class="voucher-header">
            <div class="row">
                <div class="col-xs-8">
                    <h2 style="margin: 0; font-size: 20px; font-weight: 900; color: #0e2a5c; letter-spacing: -0.5px;">
                        {{ session('business.name', 'Dealer OS') }}
                    </h2>
                    <div style="font-size: 11px; font-weight: 800; text-transform: uppercase; color: #334155; margin-top: 2px;">
                        Official Principal Claim & Damage Reimbursement Voucher
                    </div>
                    <div style="font-size: 10px; color: #64748b; margin-top: 2px;">
                        Authorized Dealership Distribution Management System
                    </div>
                </div>
                <div class="col-xs-4 text-right">
                    <div style="font-size: 12px; font-weight: 900; color: #0e2a5c;">
                        VOUCHER: <span style="font-family: monospace; font-size: 14px;">#{{ $claim->claim_no }}</span>
                    </div>
                    <div style="font-size: 10px; color: #475569; margin-top: 2px;">
                        <strong>Claim Date:</strong> {{ @format_date($claim->claim_date ?? $claim->created_at) }}
                    </div>
                    <div style="font-size: 10px; color: #475569;">
                        <strong>Printed:</strong> {{ date('d/m/Y h:i A') }}
                    </div>
                </div>
            </div>
        </div>

        <!-- ==================== CLAIM SUMMARY MATRIX ==================== -->
        <div class="voucher-meta-box">
            <div class="row">
                <div class="col-xs-3" style="border-right: 1px solid #cbd5e1;">
                    <div class="voucher-meta-title">Principal Company</div>
                    <div class="voucher-meta-value" style="color: #0e2a5c;">
                        {{ $claim->company ? $claim->company->name : 'N/A' }}
                    </div>
                    <div style="font-size: 10px; color: #64748b;">
                        Code: <code>{{ $claim->company->code ?? 'N/A' }}</code>
                    </div>
                </div>
                <div class="col-xs-3" style="border-right: 1px solid #cbd5e1;">
                    <div class="voucher-meta-title">Claim Classification</div>
                    @php
                        $type_labels = [
                            'damage' => ['label' => 'Damaged Goods Claim', 'color' => '#dc2626'],
                            'company_discount' => ['label' => 'Company Trade Discount', 'color' => '#2563eb'],
                            'expiry' => ['label' => 'Product Expiry Claim', 'color' => '#d97706'],
                            'breakage' => ['label' => 'Breakage & Transit Loss', 'color' => '#dc2626'],
                            'company_return' => ['label' => 'Company Stock Return', 'color' => '#475569'],
                            'special_rebate' => ['label' => 'Special Scheme Rebate', 'color' => '#7c3aed']
                        ];
                        $t_info = $type_labels[$claim->claim_type] ?? ['label' => ucfirst(str_replace('_', ' ', $claim->claim_type)), 'color' => '#0e2a5c'];
                    @endphp
                    <div class="voucher-meta-value" style="color: {{ $t_info['color'] }};">
                        {{ $t_info['label'] }}
                    </div>
                    <div style="font-size: 10px; color: #64748b;">
                        Status: <strong>{{ ucfirst($claim->status) }}</strong>
                    </div>
                </div>
                <div class="col-xs-3" style="border-right: 1px solid #cbd5e1;">
                    <div class="voucher-meta-title">Retailer / DSR Route</div>
                    <div class="voucher-meta-value" style="font-size: 12px;">
                        {{ $claim->contact ? $claim->contact->name : 'Direct Stock Claim' }}
                    </div>
                    <div style="font-size: 10px; color: #64748b;">
                        DSR: {{ $claim->dsr ? $claim->dsr->user_full_name : 'N/A' }}
                    </div>
                </div>
                <div class="col-xs-3 text-right">
                    <div class="voucher-meta-title">Total Claim Value (DP)</div>
                    <div style="font-size: 16px; font-weight: 900; color: #0e2a5c;">
                        ৳ {{ number_format($claim->total_claim_amount, 2) }}
                    </div>
                    <div style="font-size: 9.5px; color: {{ $claim->settled_amount >= $claim->total_claim_amount ? '#16a34a' : '#d97706' }}; font-weight: 700;">
                        Settled: ৳ {{ number_format($claim->settled_amount, 2) }}
                    </div>
                </div>
            </div>
        </div>

        @if(!empty($claim->notes))
            <div style="background: #eff6ff; border-left: 3px solid #3b82f6; padding: 6px 12px; font-size: 10.5px; color: #1e40af; margin-bottom: 14px;">
                <strong>Claim Remarks / Notes:</strong> {{ $claim->notes }}
            </div>
        @endif

        <!-- ==================== CLAIMED ITEMS BREAKDOWN TABLE ==================== -->
        <div style="margin-bottom: 12px;">
            <div style="font-size: 12px; font-weight: 800; text-transform: uppercase; color: #0e2a5c; margin-bottom: 6px; border-bottom: 1px solid #cbd5e1; padding-bottom: 3px;">
                Claimed Product & Itemized Valuation Breakdown
            </div>
            <div class="table-responsive">
                <table class="table table-bordered table-striped" style="width: 100%; margin-bottom: 0;">
                    <thead>
                        <tr style="background-color: #f1f5f9; color: #0f172a; font-weight: 800; font-size: 10px;">
                            <th style="width: 4%; text-align: center;">SL</th>
                            <th style="width: 42%; text-align: left;">Product / Item Description</th>
                            <th style="width: 14%; text-align: center;">SKU / Code</th>
                            <th style="width: 10%; text-align: right;">Claim Qty</th>
                            <th style="width: 13%; text-align: right;">Purchase Rate (DP)</th>
                            <th style="width: 17%; text-align: right;">Total Amount (৳)</th>
                        </tr>
                    </thead>
                    <tbody>
                        @php
                            $tot_qty = 0;
                            $tot_amt = 0;
                        @endphp
                        @forelse($claim->lines as $idx => $line)
                            @php
                                $tot_qty += $line->quantity;
                                $tot_amt += $line->total_amount;
                            @endphp
                            <tr>
                                <td style="text-align: center; color: #64748b;">{{ $idx + 1 }}</td>
                                <td>
                                    <strong>{{ $line->product ? $line->product->name : 'Product #' . $line->product_id }}</strong>
                                    @if(!empty($line->reason))
                                        <div style="font-size: 9px; color: #64748b;">Reason: {{ $line->reason }}</div>
                                    @endif
                                </td>
                                <td style="text-align: center;">
                                    <code>{{ $line->product->sku ?? 'N/A' }}</code>
                                </td>
                                <td style="text-align: right; font-weight: 800; color: #0f172a;">
                                    {{ number_format($line->quantity, 2) }}
                                </td>
                                <td style="text-align: right;">
                                    ৳ {{ number_format($line->unit_price, 2) }}
                                </td>
                                <td style="text-align: right; font-weight: 800; color: #0e2a5c;">
                                    ৳ {{ number_format($line->total_amount, 2) }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center text-muted" style="padding: 16px;">
                                    No item lines attached to this claim voucher.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                    <tfoot>
                        <tr style="background-color: #f1f5f9; font-weight: 900; font-size: 11px;">
                            <td colspan="3" style="text-align: right; text-transform: uppercase;">Total Claim Summary:</td>
                            <td style="text-align: right; color: #0f172a;">{{ number_format($tot_qty, 2) }}</td>
                            <td></td>
                            <td style="text-align: right; color: #0e2a5c; font-size: 12px;">৳ {{ number_format($tot_amt, 2) }}</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>

        <!-- ==================== AMOUNT IN WORDS & SETTLEMENT NOTICE ==================== -->
        <div style="background: #f8fafc; border: 1px solid #cbd5e1; border-radius: 4px; padding: 10px 14px; margin-top: 12px;">
            <div class="row">
                <div class="col-xs-8">
                    <div style="font-size: 9.5px; font-weight: 700; color: #64748b; text-transform: uppercase;">Total Reimbursement Claimable from Principal:</div>
                    <div style="font-size: 13px; font-weight: 900; color: #0e2a5c; margin-top: 1px;">
                        ৳ {{ number_format($claim->total_claim_amount, 2) }}
                    </div>
                </div>
                <div class="col-xs-4 text-right">
                    <div style="font-size: 9.5px; font-weight: 700; color: #64748b; text-transform: uppercase;">Settlement Status:</div>
                    <div style="font-size: 11.5px; font-weight: 800; color: {{ $claim->status == 'settled' ? '#16a34a' : ($claim->status == 'approved' ? '#2563eb' : '#d97706') }};">
                        {{ strtoupper($claim->status) }}
                        @if($claim->settled_amount > 0)
                            (৳ {{ number_format($claim->settled_amount, 2) }})
                        @endif
                    </div>
                </div>
            </div>
        </div>

        <!-- ==================== 3 FORMAL APPROVAL SIGNATURES ==================== -->
        <div class="signatures-wrap" style="margin-top: 36px;">
            <div class="row" style="text-align: center;">
                <div class="col-xs-4">
                    <div style="border-top: 1px solid #475569; width: 80%; margin: 36px auto 4px auto;"></div>
                    <strong style="font-size: 10.5px; color: #0f172a;">Dealer Principal Signature</strong>
                    <div style="font-size: 9px; color: #64748b;">(Claim Submitted by Dealer)</div>
                </div>
                <div class="col-xs-4">
                    <div style="border-top: 1px solid #475569; width: 80%; margin: 36px auto 4px auto;"></div>
                    <strong style="font-size: 10.5px; color: #0f172a;">Company Sales Officer (TSO / TSM)</strong>
                    <div style="font-size: 9px; color: #64748b;">(Physical Verification & Damage Audit)</div>
                </div>
                <div class="col-xs-4">
                    <div style="border-top: 1px solid #475569; width: 80%; margin: 36px auto 4px auto;"></div>
                    <strong style="font-size: 10.5px; color: #0f172a;">Area Sales Manager (ASM) Approval</strong>
                    <div style="font-size: 9px; color: #64748b;">(Credit Note / Replacement Approved)</div>
                </div>
            </div>
        </div>
    </div>
</section>
@endsection
