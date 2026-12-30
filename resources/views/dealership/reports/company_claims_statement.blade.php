@extends('layouts.app')
@section('title', 'Company Claim & Damage Statement - ' . session('business.name', 'Dealer OS'))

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
        table {
            width: 100% !important;
            border-collapse: collapse !important;
            page-break-inside: auto;
            font-size: 9px !important;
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
            padding: 3px 5px !important;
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
        .claim-print-header {
            display: block !important;
            margin-bottom: 10px !important;
            border-bottom: 2px solid #0e2a5c !important;
            padding-bottom: 6px !important;
        }
        .claim-summary-matrix {
            display: table !important;
            width: 100% !important;
            margin-bottom: 10px !important;
            border: 1px solid #475569 !important;
            border-collapse: collapse !important;
        }
        .claim-summary-cell {
            display: table-cell !important;
            width: 25% !important;
            padding: 6px 8px !important;
            border-right: 1px solid #94a3b8 !important;
            text-align: center !important;
            background: #f8fafc !important;
        }
        .claim-summary-cell:last-child {
            border-right: none !important;
        }
        .section-heading-print {
            font-size: 11px !important;
            font-weight: 800 !important;
            color: #0e2a5c !important;
            text-transform: uppercase !important;
            margin: 12px 0 4px 0 !important;
            border-bottom: 1px solid #94a3b8 !important;
            padding-bottom: 2px !important;
        }
        .signatures-wrap {
            page-break-inside: avoid !important;
            margin-top: 24px !important;
            border-top: 1px solid #94a3b8 !important;
            padding-top: 16px !important;
        }
    }

    .claim-print-header, .claim-summary-matrix {
        display: none;
    }
    .table-head-row th {
        background-color: #f1f5f9;
        color: #0f172a;
        font-weight: 800;
        border-bottom: 2px solid #cbd5e1;
    }
</style>

<section class="content-header no-print" style="padding-top: 8px; padding-bottom: 6px;">
    <div class="row" style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 8px;">
        <div class="col-md-7 col-sm-12 col-xs-12">
            <h1 style="margin: 0; font-size: 24px; font-weight: 800; color: #0f172a; display: flex; align-items: center; flex-wrap: wrap; gap: 8px; letter-spacing: -0.2px;">
                <span>Company Claim & Damage Statement</span>
                @if($selected_company)
                    <span class="badge" style="font-size: 12px; font-weight: 700; background-color: #2563eb; color: #ffffff; padding: 4px 10px; border-radius: 6px;">
                        {{ $selected_company->name }} ({{ $selected_company->code ?? 'N/A' }})
                    </span>
                @endif
            </h1>
            <p style="margin: 3px 0 0 0; font-size: 13.5px; color: #64748b; font-weight: 500;">
                Monthly Principal Damage Claims, Trade Discounts & Settlement Reconciliation
            </p>
        </div>
        <div class="col-md-5 col-sm-12 col-xs-12 text-right" style="display: flex; align-items: center; justify-content: flex-end; gap: 8px; flex-wrap: wrap;">
            @if($selected_company)
                <button type="button" class="btn btn-sm btn-success btn-record-settlement" data-company-id="{{ $selected_company->id }}" data-start-date="{{ $start_date }}" data-end-date="{{ $end_date }}" style="font-weight: 600; padding: 6px 12px; border-radius: 6px;">
                    <i class="fa fa-hand-holding-usd"></i> Record Settlement
                </button>
            @endif
            <button type="button" class="btn btn-sm btn-primary" onclick="window.print();" style="font-weight: 600; padding: 6px 14px; background-color: #0f172a; border-color: #0f172a; border-radius: 6px;">
                <i class="fa fa-print"></i> Print Official Claim Letter
            </button>
            <a href="{{ action([\App\Http\Controllers\DealershipController::class, 'reportCompanyProfitability'], ['start_date' => $start_date, 'end_date' => $end_date]) }}" class="btn btn-sm btn-default" style="font-weight: 600; padding: 6px 12px; border-color: #cbd5e1; border-radius: 6px;">
                <i class="fa fa-chart-line text-primary"></i> Profitability
            </a>
        </div>
    </div>
</section>

<section class="content" style="padding-top: 4px;">
    <!-- ==================== 1. FILTER BAR (NO PRINT) ==================== -->
    <div class="box box-solid no-print" style="border: 1px solid #e2e8f0; border-top: 3px solid #0d9488; border-radius: 8px; box-shadow: 0 1px 3px rgba(0,0,0,0.04); margin-bottom: 14px;">
        <div class="box-body" style="padding: 12px 16px;">
            {!! Form::open(['url' => action([\App\Http\Controllers\DealershipController::class, 'reportCompanyClaimsStatement']), 'method' => 'GET']) !!}
            <div class="row" style="display: flex; align-items: flex-end; flex-wrap: wrap; gap: 0;">
                <div class="col-md-4 col-sm-5 col-xs-12" style="margin-bottom: 4px;">
                    <div class="form-group" style="margin-bottom: 0;">
                        {!! Form::label('company_id', 'Select Company / Principal:', ['style' => 'font-size: 12px; font-weight: 700; color: #475569; margin-bottom: 4px;']) !!}
                        {!! Form::select('company_id', $companies, $company_id, ['class' => 'form-control select2', 'style' => 'width: 100%; height: 42px; border-radius: 6px;']) !!}
                    </div>
                </div>
                <div class="col-md-5 col-sm-4 col-xs-12" style="margin-bottom: 4px;">
                    <div class="form-group" style="margin-bottom: 0;">
                        {!! Form::label('claim_date_range', __('report.date_range') . ':', ['style' => 'font-size: 12px; font-weight: 700; color: #475569; margin-bottom: 4px;']) !!}
                        <div class="input-group" style="width: 100%;">
                            <span class="input-group-addon" style="background-color: #f8fafc; border: 1px solid #cbd5e1; border-right: none; height: 42px; border-radius: 6px 0 0 6px;"><i class="fa fa-calendar" style="color: #475569;"></i></span>
                            {!! Form::text('date_range', $date_range, ['placeholder' => __('lang_v1.select_a_date_range'), 'class' => 'form-control', 'id' => 'claim_date_range', 'readonly', 'style' => 'background-color: #ffffff; cursor: pointer; font-weight: 600; font-size: 13px; height: 42px; border-color: #cbd5e1; border-radius: 0 6px 6px 0;']) !!}
                        </div>
                        {!! Form::hidden('start_date', $start_date, ['id' => 'claim_start_date']) !!}
                        {!! Form::hidden('end_date', $end_date, ['id' => 'claim_end_date']) !!}
                    </div>
                </div>
                <div class="col-md-3 col-sm-3 col-xs-12" style="margin-bottom: 4px;">
                    <button type="submit" class="btn btn-primary btn-block" style="height: 42px; font-weight: 700; font-size: 13px; letter-spacing: 0.3px; background-color: #2563eb; border-color: #1d4ed8; border-radius: 6px; display: flex; align-items: center; justify-content: center; gap: 6px; box-shadow: 0 1px 2px rgba(37,99,235,0.2);">
                        <i class="fa fa-filter"></i> Generate Statement
                    </button>
                </div>
            </div>
            {!! Form::close() !!}
        </div>
    </div>

    <!-- ==================== PRINT-ONLY HEADER FOR PRINCIPAL ==================== -->
    <div class="claim-print-header">
        <div style="display: flex; justify-content: space-between; align-items: flex-start;">
            <div>
                <h2 style="margin: 0; font-size: 18px; font-weight: 900; color: #0e2a5c;">{{ session('business.name', 'Dealer OS') }}</h2>
                <h4 style="margin: 3px 0; font-size: 13px; font-weight: 800; text-transform: uppercase; color: #334155;">Official Company Claim & Damage Settlement Statement</h4>
                <div style="font-size: 10px; color: #475569;">
                    <strong>Principal Company:</strong> {{ $selected_company ? $selected_company->name . ' (' . ($selected_company->code ?? 'N/A') . ')' : 'All Companies' }}
                    | <strong>Claim Period:</strong> {{ !empty($start_date) ? $start_date . ' to ' . ($end_date ?? $start_date) : (!empty($date_range) ? $date_range : date('F Y')) }}
                </div>
            </div>
            <div style="text-align: right; font-size: 10px; color: #475569;">
                <div><strong>Submission Date:</strong> {{ date('F d, Y') }}</div>
                <div><strong>Total Claim Value:</strong> <span style="font-size: 13px; font-weight: 900; color: #dc2626;">৳ {{ number_format($total_claimable_amount, 2) }}</span></div>
            </div>
        </div>
    </div>

    <!-- ==================== PRINT-ONLY SUMMARY MATRIX ==================== -->
    <div class="claim-summary-matrix">
        <div class="claim-summary-cell">
            <div style="font-size: 8.5px; font-weight: 700; color: #64748b; text-transform: uppercase;">Total Damaged Items</div>
            <div style="font-size: 12px; font-weight: 800; color: #0e2a5c;">{{ $damaged_items->count() }} Products</div>
        </div>
        <div class="claim-summary-cell">
            <div style="font-size: 8.5px; font-weight: 700; color: #64748b; text-transform: uppercase;">Damaged Products Claim</div>
            <div style="font-size: 12px; font-weight: 800; color: #dc2626;">৳ {{ number_format($total_damage_display, 2) }}</div>
        </div>
        <div class="claim-summary-cell">
            <div style="font-size: 8.5px; font-weight: 700; color: #64748b; text-transform: uppercase;">Company Discount Subsidies</div>
            <div style="font-size: 12px; font-weight: 800; color: #2563eb;">৳ {{ number_format($total_company_discounts, 2) }}</div>
        </div>
        <div class="claim-summary-cell">
            <div style="font-size: 8.5px; font-weight: 700; color: #64748b; text-transform: uppercase;">Total Claimable</div>
            <div style="font-size: 12px; font-weight: 800; color: #0e2a5c;">৳ {{ number_format($total_claimable_amount, 2) }}</div>
        </div>
        <div class="claim-summary-cell">
            <div style="font-size: 8.5px; font-weight: 700; color: #64748b; text-transform: uppercase;">Confirmed Settled</div>
            <div style="font-size: 12px; font-weight: 800; color: #16a34a;">৳ {{ number_format($total_confirmed_settled ?? $total_settled_amount, 2) }}</div>
        </div>
        <div class="claim-summary-cell">
            <div style="font-size: 8.5px; font-weight: 700; color: #64748b; text-transform: uppercase;">Outstanding Receivable</div>
            <div style="font-size: 12px; font-weight: 800; color: #dc2626;">৳ {{ number_format($outstanding_receivable, 2) }}</div>
        </div>
    </div>

    <!-- ==================== 2. SUMMARY MATRIX CARDS ==================== -->
    <div class="row no-print" style="margin-bottom: 4px;">
        <!-- Card 1: Total Damaged Products Claim -->
        <div class="col-md-3 col-sm-6 col-xs-12" style="margin-bottom: 12px;">
            <div class="info-box" style="background-color: #be123c; color: #ffffff; cursor: pointer; border-radius: 10px; min-height: 105px; box-shadow: 0 2px 4px rgba(190,18,60,0.15);" onclick="$('a[href=\'#tab_damaged_items\']').tab('show');" title="Click to view Damaged Items Breakdown">
                <span class="info-box-icon" style="background-color: rgba(0,0,0,0.12); border-radius: 10px 0 0 10px; height: 105px; line-height: 105px;"><i class="fa fa-boxes"></i></span>
                <div class="info-box-content" style="padding: 12px 14px;">
                    <div style="display: flex; justify-content: space-between; align-items: center;">
                        <span class="info-box-text" style="font-size: 12px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.3px;">Damaged Goods Claim</span>
                        <i class="fa fa-info-circle" style="font-size: 13px; opacity: 0.85;" data-toggle="tooltip" data-placement="top" title="Eligible damage amount recorded from authoritative transaction/damage sources. This amount is claimable from the Principal Company and remains outstanding until settlement."></i>
                    </div>
                    <span class="info-box-number" style="font-size: 25px; font-weight: 900; font-family: monospace; margin: 4px 0 2px 0;"><span class="display_currency" data-currency_symbol="true">{{ $total_damage_display }}</span></span>
                    <span class="progress-description" style="font-size: 11.5px; opacity: 0.95;">
                        Eligible Principal Claim
                    </span>
                </div>
            </div>
        </div>

        <!-- Card 2: Total Company Discount Subsidies -->
        <div class="col-md-3 col-sm-6 col-xs-12" style="margin-bottom: 12px;">
            <div class="info-box" style="background-color: #1d4ed8; color: #ffffff; cursor: pointer; border-radius: 10px; min-height: 105px; box-shadow: 0 2px 4px rgba(29,78,216,0.15);" onclick="$('a[href=\'#tab_discounted_items\']').tab('show');" title="Click to view Company Discounts Breakdown">
                <span class="info-box-icon" style="background-color: rgba(0,0,0,0.12); border-radius: 10px 0 0 10px; height: 105px; line-height: 105px;"><i class="fa fa-tags"></i></span>
                <div class="info-box-content" style="padding: 12px 14px;">
                    <div style="display: flex; justify-content: space-between; align-items: center;">
                        <span class="info-box-text" style="font-size: 12px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.3px;">Company Discounts Given</span>
                        <i class="fa fa-info-circle" style="font-size: 13px; opacity: 0.85;" data-toggle="tooltip" data-placement="top" title="Principal-funded trade discount recognized in dealership accounting. Recognition does not necessarily mean settlement."></i>
                    </div>
                    <span class="info-box-number" style="font-size: 25px; font-weight: 900; font-family: monospace; margin: 4px 0 2px 0;"><span class="display_currency" data-currency_symbol="true">{{ $total_company_discounts }}</span></span>
                    <span class="progress-description" style="font-size: 11.5px; opacity: 0.95;">
                        Principal-funded discounts
                    </span>
                </div>
            </div>
        </div>

        <!-- Card 3: Total Net Reimbursement Claim -->
        <div class="col-md-3 col-sm-6 col-xs-12" style="margin-bottom: 12px;">
            <div class="info-box" style="background-color: #0f766e; color: #ffffff; cursor: pointer; border-radius: 10px; min-height: 105px; box-shadow: 0 2px 4px rgba(15,118,110,0.15);" onclick="$('a[href=\'#tab_company_discounts\']').tab('show');" title="Click to view Invoiced Claims & Subsidies Register">
                <span class="info-box-icon" style="background-color: rgba(0,0,0,0.12); border-radius: 10px 0 0 10px; height: 105px; line-height: 105px;"><i class="fa fa-file-invoice-dollar"></i></span>
                <div class="info-box-content" style="padding: 12px 14px;">
                    <div style="display: flex; justify-content: space-between; align-items: center;">
                        <span class="info-box-text" style="font-size: 12px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.3px;">Total Principal Receivable</span>
                        <i class="fa fa-info-circle" style="font-size: 13px; opacity: 0.85;" data-toggle="tooltip" data-placement="top" title="Total economic recovery potential. This is a reconciliation metric and is not added directly to Realized Revenue."></i>
                    </div>
                    <span class="info-box-number" style="font-size: 25px; font-weight: 900; font-family: monospace; margin: 4px 0 2px 0;"><span class="display_currency" data-currency_symbol="true">{{ $total_claimable_amount }}</span></span>
                    <span class="progress-description" style="font-size: 11.5px; opacity: 0.95;">
                        Recognized + eligible claims
                    </span>
                </div>
            </div>
        </div>

        <!-- Card 4: Outstanding Receivable / Settlement Dashboard -->
        <div class="col-md-3 col-sm-6 col-xs-12" style="margin-bottom: 12px;">
            <div class="info-box" style="background-color: {{ $outstanding_receivable > 0 ? '#d97706' : '#16a34a' }}; color: #ffffff; cursor: pointer; position: relative; overflow: hidden; border-radius: 10px; min-height: 105px; box-shadow: 0 2px 4px rgba(0,0,0,0.1);" onclick="$('a[href=\'#tab_settlements\']').tab('show');" title="Click to view Settlement Ledger">
                <span class="info-box-icon" style="background-color: rgba(0,0,0,0.12); border-radius: 10px 0 0 10px; height: 105px; line-height: 105px;"><i class="fa fa-hand-holding-usd"></i></span>
                <div class="info-box-content" style="padding: 12px 14px;">
                    <div style="display: flex; justify-content: space-between; align-items: baseline;">
                        <span class="info-box-text" style="font-size: 12px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.3px;">Outstanding Principal</span>
                        @if($total_claimable_amount > 0 && $outstanding_receivable <= 0)
                            <span class="badge" style="background: #ffffff; color: #16a34a; font-size: 9.5px; font-weight: 800;">Fully Settled</span>
                        @elseif(($total_confirmed_settled ?? 0) > 0)
                            <span class="badge" style="background: #ffffff; color: #d97706; font-size: 9.5px; font-weight: 800;">Partially Settled</span>
                        @else
                            <span class="badge" style="background: #ffffff; color: #dc2626; font-size: 9.5px; font-weight: 800;">Not Settled</span>
                        @endif
                    </div>
                    <span class="info-box-number" style="font-size: 24px; font-weight: 900; font-family: monospace; margin: 3px 0 1px 0;"><span class="display_currency" data-currency_symbol="true">{{ $outstanding_receivable }}</span></span>
                    
                    <!-- Visual Settlement Progress Bar -->
                    <div class="progress" style="height: 5px; margin: 3px 0; background: rgba(0,0,0,0.2); border-radius: 3px;">
                        <div class="progress-bar" style="width: {{ $settlement_progress_pct ?? 0 }}%; background: #ffffff;"></div>
                    </div>
                    
                    <span class="progress-description" style="font-size: 11px; display: flex; justify-content: space-between; opacity: 0.95;" data-toggle="tooltip" data-placement="top" title="Eligible Principal receivables that remain unsettled or uncredited.">
                        <span>Settled: ৳ {{ number_format($total_confirmed_settled ?? $total_settled_amount, 2) }}</span>
                        <strong>{{ number_format($settlement_progress_pct, 2) }}%</strong>
                    </span>
                </div>
            </div>
        </div>
    </div>

    <!-- ==================== EXECUTIVE RECONCILIATION PANEL ==================== -->
    <div class="row no-print" style="margin-bottom: 16px;">
        <div class="col-md-12">
            <div style="background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%); border: 1px solid #334155; border-radius: 12px; padding: 16px 20px; color: #ffffff; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.12);">
                <div style="display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid #334155; padding-bottom: 10px; margin-bottom: 14px; flex-wrap: wrap; gap: 8px;">
                    <div>
                        <h4 style="margin: 0; font-size: 14px; font-weight: 800; text-transform: uppercase; letter-spacing: 0.5px; color: #f8fafc;">
                            <i class="fa fa-balance-scale" style="color: #2dd4bf; margin-right: 6px;"></i> Principal Recovery Reconciliation
                        </h4>
                        <span style="font-size: 12px; color: #94a3b8;">Authoritative breakdown of recognized discounts, eligible damage claims, and settlement ledger</span>
                    </div>
                    <span class="badge" style="background: #0d9488; color: #ffffff; padding: 5px 12px; font-size: 12px; font-weight: 700; border-radius: 6px;">
                        {{ $selected_company ? $selected_company->name : 'All Principal Companies' }}
                    </span>
                </div>

                <div class="row text-center" style="display: flex; align-items: center; flex-wrap: wrap;">
                    <div class="col-md-3 col-sm-6 col-xs-12" style="border-right: 1px solid #334155; margin-bottom: 8px;">
                        <span style="font-size: 11px; color: #94a3b8; text-transform: uppercase; font-weight: 700; display: block;">Company Discount — Recognized</span>
                        <span style="font-size: 21px; font-weight: 900; font-family: monospace; color: #60a5fa; display: block; margin: 3px 0;">৳ {{ number_format($total_company_discounts, 2) }}</span>
                        <span style="font-size: 11px; color: #cbd5e1; display: block;">Recognized Trade Subsidies</span>
                    </div>
                    <div class="col-md-3 col-sm-6 col-xs-12" style="border-right: 1px solid #334155; margin-bottom: 8px;">
                        <span style="font-size: 11px; color: #94a3b8; text-transform: uppercase; font-weight: 700; display: block;">Damage Claim — Outstanding</span>
                        <span style="font-size: 21px; font-weight: 900; font-family: monospace; color: #f87171; display: block; margin: 3px 0;">৳ {{ number_format($total_damage_display, 2) }}</span>
                        <span style="font-size: 11px; color: #cbd5e1; display: block;">Eligible Claim Value</span>
                    </div>
                    <div class="col-md-3 col-sm-6 col-xs-12" style="border-right: 1px solid #334155; margin-bottom: 8px;">
                        <span style="font-size: 11px; color: #94a3b8; text-transform: uppercase; font-weight: 700; display: block;">Total Principal Recovery</span>
                        <span style="font-size: 21px; font-weight: 900; font-family: monospace; color: #2dd4bf; display: block; margin: 3px 0;">৳ {{ number_format($total_claimable_amount, 2) }}</span>
                        <span style="font-size: 11px; color: #cbd5e1; display: block;">Discounts + Damages</span>
                    </div>
                    <div class="col-md-3 col-sm-6 col-xs-12" style="margin-bottom: 8px;">
                        <span style="font-size: 11px; color: #94a3b8; text-transform: uppercase; font-weight: 700; display: block;">Settlement Status</span>
                        <div style="font-size: 12.5px; margin-top: 4px;">
                            <span style="color: #4ade80;">Settled: <strong>৳ {{ number_format($total_confirmed_settled ?? $total_settled_amount, 2) }}</strong></span>
                            <span style="color: #64748b; margin: 0 5px;">|</span>
                            <span style="color: #fbbf24;">Outstanding: <strong>৳ {{ number_format($outstanding_receivable, 2) }}</strong></span>
                        </div>
                        <span style="font-size: 11px; color: #cbd5e1; display: block; margin-top: 2px;">{{ number_format($settlement_progress_pct, 2) }}% Settled</span>
                    </div>
                </div>

                <!-- Compact Formula Reconciliation Line -->
                <div style="margin-top: 10px; padding: 6px 12px; background: rgba(0,0,0,0.25); border-radius: 6px; font-size: 11.5px; color: #cbd5e1; display: flex; align-items: center; justify-content: center; gap: 8px; flex-wrap: wrap;">
                    <span style="font-weight: 700; color: #2dd4bf;">Total Principal Receivable (৳ {{ number_format($total_claimable_amount, 2) }})</span>
                    <span>=</span>
                    <span style="color: #60a5fa;">Recognized Company Discounts (৳ {{ number_format($total_company_discounts, 2) }})</span>
                    <span>+</span>
                    <span style="color: #f87171;">Eligible Damage Claims (৳ {{ number_format($total_damage_display, 2) }})</span>
                </div>

                <!-- Explanatory note -->
                <div style="margin-top: 8px; font-size: 11.5px; color: #94a3b8; text-align: center;">
                    <i class="fa fa-info-circle text-teal" style="color: #2dd4bf;"></i>
                    Recognized amounts may be included in accounting revenue before Principal settlement. Settlement status tracks actual reimbursement / credit-note activity.
                </div>
            </div>
        </div>
    </div>

    @php
        $active_tab = 'damaged';
        if ($damaged_items->count() == 0 && $discounted_items->count() > 0) {
            $active_tab = 'discounts';
        } elseif ($damaged_items->count() == 0 && $discounted_items->count() == 0 && $company_discounts_log->count() > 0) {
            $active_tab = 'invoices';
        }
    @endphp

    <!-- ==================== 3. MULTI-TABBED SECTIONS ==================== -->
    <div class="row">
        <div class="col-md-12">
            <div class="nav-tabs-custom" style="box-shadow: 0 1px 3px rgba(0,0,0,0.05); border-radius: 8px; overflow: hidden; border: 1px solid #e2e8f0;">
                <ul class="nav nav-tabs no-print" style="font-size: 13px; background-color: #f8fafc; border-bottom: 2px solid #e2e8f0;">
                    <li class="{{ $active_tab == 'damaged' ? 'active' : '' }}">
                        <a href="#tab_damaged_items" data-toggle="tab" style="font-weight: 700; padding: 12px 16px;">
                            <i class="fa fa-boxes text-danger" style="margin-right: 4px;"></i> 1. Damaged Products Claim
                            @if($damaged_items->count() > 0 && ($unclaimed_damage_transactions->count() ?? 0) > 0)
                                <span class="badge bg-red" style="margin-left: 4px;">{{ $damaged_items->count() }} SKUs</span>
                                <span class="badge" style="background-color: #be123c; color: #fff; margin-left: 2px;">+ {{ $unclaimed_damage_transactions->count() }} Invoices</span>
                            @elseif($damaged_items->count() > 0)
                                <span class="badge bg-red" style="margin-left: 4px;">{{ $damaged_items->count() }} SKUs</span>
                            @elseif(($unclaimed_damage_transactions->count() ?? 0) > 0)
                                <span class="badge" style="background-color: #be123c; color: #fff; margin-left: 4px;">{{ $unclaimed_damage_transactions->count() }} Invoices</span>
                            @else
                                <span class="badge bg-gray" style="margin-left: 4px;">0 SKUs</span>
                            @endif
                        </a>
                    </li>
                    <li class="{{ $active_tab == 'discounts' ? 'active' : '' }}">
                        <a href="#tab_discounted_items" data-toggle="tab" style="font-weight: 700; padding: 12px 16px;">
                            <i class="fa fa-tags text-primary" style="margin-right: 4px;"></i> 2. Item-wise Company Discounts <span class="badge {{ $discounted_items->count() > 0 ? 'bg-blue' : 'bg-gray' }}" style="margin-left: 4px;">{{ $discounted_items->count() }} SKUs</span>
                        </a>
                    </li>
                    <li class="{{ $active_tab == 'invoices' ? 'active' : '' }}">
                        <a href="#tab_company_discounts" data-toggle="tab" style="font-weight: 700; padding: 12px 16px;">
                            <i class="fa fa-file-invoice-dollar text-green" style="margin-right: 4px;"></i> 3. Invoiced Claims & Subsidies Register <span class="badge {{ $company_discounts_log->count() > 0 ? 'bg-green' : 'bg-gray' }}" style="margin-left: 4px;">{{ $company_discounts_log->count() }} Invoices</span>
                        </a>
                    </li>
                    <li class="{{ $active_tab == 'settlements' ? 'active' : '' }}">
                        <a href="#tab_settlements" data-toggle="tab" style="font-weight: 700; padding: 12px 16px;">
                            <i class="fa fa-hand-holding-usd" style="color: #7c3aed; margin-right: 4px;"></i> 4. Principal Settlement & Credit Notes Ledger <span class="badge {{ $settlement_history->count() > 0 ? 'bg-purple' : 'bg-gray' }}" style="margin-left: 4px;">{{ $settlement_history->count() }} Txns</span>
                        </a>
                    </li>
                </ul>

                <div class="tab-content" style="padding: 14px 16px; background-color: #ffffff;">
                    <!-- ==================== TAB 1: DAMAGED PRODUCTS CLAIM BREAKDOWN ==================== -->
                    <div class="tab-pane {{ $active_tab == 'damaged' ? 'active' : '' }}" id="tab_damaged_items">
                        @if($damaged_items->count() > 0 && ($unclaimed_damage_transactions->count() ?? 0) > 0)
                            <!-- 1A: Item-wise Damaged Products Breakdown -->
                            <div class="section-heading-print" style="margin-bottom: 8px; font-weight: 800; font-size: 13.5px; color: #0f172a;">
                                1A. Item-wise Damaged Products Breakdown (Formal Physical Claims — {{ $damaged_items->count() }} SKUs)
                            </div>
                            <div class="table-responsive" style="margin-bottom: 20px;">
                                <table class="table table-bordered table-striped" style="width: 100%; margin-bottom: 0;">
                                    <thead>
                                        <tr class="table-head-row" style="background-color: #f1f5f9; color: #0f172a; font-size: 12px; font-weight: 800;">
                                            <th style="width: 4%; text-align: center; padding: 10px 8px;">SL</th>
                                            <th style="width: 38%; text-align: left; padding: 10px 8px;">Product / Item Name</th>
                                            <th style="width: 12%; text-align: center; padding: 10px 8px;">SKU</th>
                                            <th style="width: 16%; text-align: center; padding: 10px 8px;">Company / Brand</th>
                                            <th style="width: 10%; text-align: right; color: #dc2626; padding: 10px 8px;">Damage Qty (Pcs)</th>
                                            <th style="width: 10%; text-align: right; padding: 10px 8px;">Unit Rate (DP)</th>
                                            <th style="width: 10%; text-align: right; color: #dc2626; padding: 10px 8px;">Total Damage Claim (৳)</th>
                                        </tr>
                                    </thead>
                                    <tbody style="font-size: 12.5px;">
                                        @php
                                            $tot_dmg_qty = 0;
                                            $tot_dmg_amt = 0;
                                        @endphp
                                        @foreach($damaged_items as $idx => $di)
                                            @php
                                                $tot_dmg_qty += $di->total_damage_qty;
                                                $tot_dmg_amt += $di->total_damage_amount;
                                            @endphp
                                            <tr>
                                                <td style="text-align: center; color: #64748b; padding: 9px 8px;">{{ $idx + 1 }}</td>
                                                <td style="padding: 9px 8px;"><strong>{{ $di->product_name }}</strong></td>
                                                <td style="text-align: center; padding: 9px 8px;"><code>{{ $di->sku }}</code></td>
                                                <td style="text-align: center; padding: 9px 8px;">{{ $di->company_name ?? 'General' }}</td>
                                                <td style="text-align: right; font-weight: 800; color: #dc2626; padding: 9px 8px;">{{ number_format($di->total_damage_qty, 2) }} {{ $di->unit_name }}</td>
                                                <td style="text-align: right; padding: 9px 8px;">{{ number_format($di->unit_dp_cost, 2) }}</td>
                                                <td style="text-align: right; font-weight: 800; color: #0f172a; font-family: monospace; font-size: 13px; padding: 9px 8px;">৳ {{ number_format($di->total_damage_amount, 2) }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                    <tfoot>
                                        <tr class="bg-gray font-bold" style="background-color: #f1f5f9; font-weight: 900; font-size: 12.5px;">
                                            <td colspan="4" style="text-align: right; padding: 10px 8px;">SUBTOTAL ITEM-WISE DAMAGE:</td>
                                            <td style="text-align: right; color: #dc2626; padding: 10px 8px;">{{ number_format($tot_dmg_qty, 2) }}</td>
                                            <td style="padding: 10px 8px;"></td>
                                            <td style="text-align: right; color: #0e2a5c; font-size: 13px; font-family: monospace; padding: 10px 8px;">৳ {{ number_format($tot_dmg_amt, 2) }}</td>
                                        </tr>
                                    </tfoot>
                                </table>
                            </div>

                            <!-- 1B: Delivery / Transaction-Level Damage Register -->
                            <div class="section-heading-print" style="margin-top: 16px; margin-bottom: 8px; font-weight: 800; font-size: 13.5px; color: #0f172a;">
                                1B. Delivery / Transaction-Level Damage Register (Unitemized Delivery Invoices — {{ $unclaimed_damage_transactions->count() }} Invoices)
                            </div>
                            <div class="table-responsive">
                                <table class="table table-bordered table-striped" style="width: 100%; margin-bottom: 0;">
                                    <thead>
                                        <tr class="table-head-row" style="background-color: #0f172a; color: #ffffff; font-size: 12px; font-weight: 800;">
                                            <th style="width: 5%; text-align: center; padding: 10px 8px;">SL</th>
                                            <th style="width: 18%; text-align: left; padding: 10px 8px;">Invoice / Delivery No.</th>
                                            <th style="width: 16%; text-align: center; padding: 10px 8px;">Transaction Date</th>
                                            <th style="width: 25%; text-align: left; padding: 10px 8px;">Customer / Outlet</th>
                                            <th style="width: 16%; text-align: center; padding: 10px 8px;">Company / Brand</th>
                                            <th style="width: 20%; text-align: right; color: #f87171; padding: 10px 8px;">Damage Claim (৳)</th>
                                        </tr>
                                    </thead>
                                    <tbody style="font-size: 12.5px;">
                                        @php
                                            $tot_unclaimed_dmg = 0;
                                        @endphp
                                        @foreach($unclaimed_damage_transactions as $u_idx => $udtx)
                                            @php
                                                $tot_unclaimed_dmg += $udtx->reimbursable_damage_amount;
                                            @endphp
                                            <tr>
                                                <td style="text-align: center; color: #64748b; padding: 9px 8px;">{{ $u_idx + 1 }}</td>
                                                <td style="padding: 9px 8px;"><strong style="color: #2563eb;">{{ $udtx->invoice_no }}</strong></td>
                                                <td style="text-align: center; padding: 9px 8px;">{{ @format_datetime($udtx->transaction_date) }}</td>
                                                <td style="padding: 9px 8px;"><strong>{{ $udtx->customer_name }}</strong></td>
                                                <td style="text-align: center; padding: 9px 8px;"><span class="label bg-gray" style="font-size: 11px;">{{ $udtx->company_name ?? 'General Delivery' }}</span></td>
                                                <td style="text-align: right; font-weight: 800; color: #dc2626; font-family: monospace; font-size: 13px; padding: 9px 8px;">৳ {{ number_format($udtx->reimbursable_damage_amount, 2) }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                    <tfoot>
                                        <tr class="bg-gray font-bold" style="background-color: #f1f5f9; font-weight: 900; font-size: 12.5px;">
                                            <td colspan="5" style="text-align: right; font-size: 12px; color: #0f172a; padding: 10px 8px;">SUBTOTAL DELIVERY DAMAGE:</td>
                                            <td style="text-align: right; color: #b91c1c; font-size: 13px; font-family: monospace; padding: 10px 8px;">৳ {{ number_format($tot_unclaimed_dmg, 2) }}</td>
                                        </tr>
                                        <tr style="background-color: #e2e8f0; font-weight: 900; font-size: 13px;">
                                            <td colspan="5" style="text-align: right; color: #0f172a; padding: 10px 8px;">TOTAL ELIGIBLE DAMAGE CLAIM (Itemized ৳ {{ number_format($tot_dmg_amt, 2) }} + Delivery ৳ {{ number_format($tot_unclaimed_dmg, 2) }}):</td>
                                            <td style="text-align: right; color: #be123c; font-size: 14px; font-family: monospace; padding: 10px 8px;">৳ {{ number_format($tot_dmg_amt + $tot_unclaimed_dmg, 2) }}</td>
                                        </tr>
                                    </tfoot>
                                </table>
                            </div>
                        @elseif($damaged_items->count() > 0)
                            <div class="section-heading-print">1. Item-wise Damaged Products Breakdown for Principal Replacement / Credit Note</div>
                            <div class="table-responsive">
                                <table class="table table-bordered table-striped" style="width: 100%; margin-bottom: 0;">
                                    <thead>
                                        <tr class="table-head-row" style="background-color: #f1f5f9; color: #0f172a; font-size: 12px; font-weight: 800;">
                                            <th style="width: 4%; text-align: center; padding: 10px 8px;">SL</th>
                                            <th style="width: 38%; text-align: left; padding: 10px 8px;">Product / Item Name</th>
                                            <th style="width: 12%; text-align: center; padding: 10px 8px;">SKU</th>
                                            <th style="width: 16%; text-align: center; padding: 10px 8px;">Company / Brand</th>
                                            <th style="width: 10%; text-align: right; color: #dc2626; padding: 10px 8px;">Damage Qty (Pcs)</th>
                                            <th style="width: 10%; text-align: right; padding: 10px 8px;">Unit Rate (DP)</th>
                                            <th style="width: 10%; text-align: right; color: #dc2626; padding: 10px 8px;">Total Damage Claim (৳)</th>
                                        </tr>
                                    </thead>
                                    <tbody style="font-size: 12.5px;">
                                        @php
                                            $tot_dmg_qty = 0;
                                            $tot_dmg_amt = 0;
                                        @endphp
                                        @foreach($damaged_items as $idx => $di)
                                            @php
                                                $tot_dmg_qty += $di->total_damage_qty;
                                                $tot_dmg_amt += $di->total_damage_amount;
                                            @endphp
                                            <tr>
                                                <td style="text-align: center; color: #64748b; padding: 9px 8px;">{{ $idx + 1 }}</td>
                                                <td style="padding: 9px 8px;"><strong>{{ $di->product_name }}</strong></td>
                                                <td style="text-align: center; padding: 9px 8px;"><code>{{ $di->sku }}</code></td>
                                                <td style="text-align: center; padding: 9px 8px;">{{ $di->company_name ?? 'General' }}</td>
                                                <td style="text-align: right; font-weight: 800; color: #dc2626; padding: 9px 8px;">{{ number_format($di->total_damage_qty, 2) }} {{ $di->unit_name }}</td>
                                                <td style="text-align: right; padding: 9px 8px;">{{ number_format($di->unit_dp_cost, 2) }}</td>
                                                <td style="text-align: right; font-weight: 800; color: #0f172a; font-family: monospace; font-size: 13px; padding: 9px 8px;">৳ {{ number_format($di->total_damage_amount, 2) }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                    <tfoot>
                                        <tr class="bg-gray font-bold" style="background-color: #f1f5f9; font-weight: 900; font-size: 12.5px;">
                                            <td colspan="4" style="text-align: right; padding: 10px 8px;">TOTAL DAMAGE CLAIM:</td>
                                            <td style="text-align: right; color: #dc2626; padding: 10px 8px;">{{ number_format($tot_dmg_qty, 2) }}</td>
                                            <td style="padding: 10px 8px;"></td>
                                            <td style="text-align: right; color: #0e2a5c; font-size: 13px; font-family: monospace; padding: 10px 8px;">৳ {{ number_format($tot_dmg_amt, 2) }}</td>
                                        </tr>
                                    </tfoot>
                                </table>
                            </div>
                        @elseif(($unclaimed_damage_transactions->count() ?? 0) > 0)
                            <!-- Transaction / Delivery Level Damage Register -->
                            <div class="alert" style="background-color: #fef2f2; border: 1px solid #fecaca; color: #991b1b; padding: 14px 18px; border-radius: 8px; margin-bottom: 16px;">
                                <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px;">
                                    <div>
                                        <i class="fa fa-info-circle" style="color: #dc2626; margin-right: 6px; font-size: 14px;"></i>
                                        <strong>Delivery / Transaction-Level Damage Claims:</strong>
                                        <span style="font-size: 12.5px;">No item-level physical damage records were created for the selected period. However, <strong>৳ {{ number_format($total_damage_display, 2) }}</strong> of eligible damage exists at delivery/transaction level across <strong>{{ $unclaimed_damage_transactions->count() }}</strong> sales invoices.</span>
                                    </div>
                                    <button type="button" class="btn btn-sm btn-default" style="border: 1px solid #f87171; color: #991b1b; font-weight: 700; padding: 5px 12px; background-color: #ffffff;" onclick="$('a[href=\'#tab_company_discounts\']').tab('show');">
                                        <i class="fa fa-file-invoice-dollar"></i> View Source Delivery Invoices &rarr;
                                    </button>
                                </div>
                            </div>

                            <div class="section-heading-print">1. Damage Claim Source Register (Delivery / Transaction Level)</div>
                            <div class="table-responsive">
                                <table class="table table-bordered table-striped" style="width: 100%; margin-bottom: 0;">
                                    <thead>
                                        <tr class="table-head-row" style="background-color: #0f172a; color: #ffffff; font-size: 12px; font-weight: 800;">
                                            <th style="width: 5%; text-align: center; padding: 10px 8px;">SL</th>
                                            <th style="width: 18%; text-align: left; padding: 10px 8px;">Invoice / Delivery No.</th>
                                            <th style="width: 16%; text-align: center; padding: 10px 8px;">Transaction Date</th>
                                            <th style="width: 25%; text-align: left; padding: 10px 8px;">Customer / Outlet</th>
                                            <th style="width: 16%; text-align: center; padding: 10px 8px;">Company / Brand</th>
                                            <th style="width: 20%; text-align: right; color: #f87171; padding: 10px 8px;">Damage Claim (৳)</th>
                                        </tr>
                                    </thead>
                                    <tbody style="font-size: 12.5px;">
                                        @php
                                            $tot_tx_dmg = 0;
                                        @endphp
                                        @foreach($unclaimed_damage_transactions as $d_idx => $dtx)
                                            @php
                                                $tot_tx_dmg += $dtx->reimbursable_damage_amount;
                                            @endphp
                                            <tr>
                                                <td style="text-align: center; color: #64748b; padding: 9px 8px;">{{ $d_idx + 1 }}</td>
                                                <td style="padding: 9px 8px;">
                                                    <strong style="color: #2563eb;">{{ $dtx->invoice_no }}</strong>
                                                </td>
                                                <td style="text-align: center; padding: 9px 8px;">{{ @format_datetime($dtx->transaction_date) }}</td>
                                                <td style="padding: 9px 8px;"><strong>{{ $dtx->customer_name }}</strong></td>
                                                <td style="text-align: center; padding: 9px 8px;">
                                                    <span class="label bg-gray" style="font-size: 11px;">{{ $dtx->company_name ?? 'General Delivery' }}</span>
                                                </td>
                                                <td style="text-align: right; font-weight: 800; color: #dc2626; font-family: monospace; font-size: 13px; padding: 9px 8px;">
                                                    ৳ {{ number_format($dtx->reimbursable_damage_amount, 2) }}
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                    <tfoot>
                                        <tr class="bg-gray font-bold" style="background-color: #f1f5f9; font-weight: 900; font-size: 12.5px;">
                                            <td colspan="5" style="text-align: right; font-size: 12px; color: #0f172a; padding: 10px 8px;">TOTAL DAMAGE CLAIM:</td>
                                            <td style="text-align: right; color: #b91c1c; font-size: 13px; font-family: monospace; padding: 10px 8px;">৳ {{ number_format($tot_tx_dmg, 2) }}</td>
                                        </tr>
                                    </tfoot>
                                </table>
                            </div>
                        @else
                            <div class="table-responsive">
                                <table class="table table-bordered table-striped" style="width: 100%;">
                                    <tbody>
                                        <tr>
                                            <td colspan="7" class="text-center text-muted" style="padding: 28px 16px;">
                                                <i class="fa fa-info-circle fa-2x text-muted" style="margin-bottom: 8px;"></i>
                                                <p style="font-size: 13px; color: #64748b;">No physical damage claims or delivery damage deductions recorded for the selected period.</p>
                                                @if($discounted_items->count() > 0)
                                                    <button type="button" class="btn btn-sm btn-primary" onclick="$('a[href=\'#tab_discounted_items\']').tab('show');" style="margin-top: 6px; font-weight: 600;">
                                                        <i class="fa fa-tags"></i> View {{ $discounted_items->count() }} Company Discount Subsidies (৳ {{ number_format($total_company_discounts, 2) }})
                                                    </button>
                                                @endif
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        @endif
                    </div>

                    <!-- ==================== TAB 2: ITEM-WISE COMPANY DISCOUNTS BREAKDOWN ==================== -->
                    <div class="tab-pane {{ $active_tab == 'discounts' ? 'active' : '' }}" id="tab_discounted_items">
                        <div class="section-heading-print">2. Item-wise Company Trade Discounts & Promotional Subsidies Breakdown</div>
                        <div class="table-responsive">
                            <table class="table table-bordered table-striped" style="width: 100%; margin-bottom: 0;">
                                <thead>
                                    <tr class="table-head-row" style="background-color: #f1f5f9; color: #0f172a; font-size: 12px; font-weight: 800;">
                                        <th style="width: 4%; text-align: center; padding: 10px 8px;">SL</th>
                                        <th style="width: 34%; text-align: left; padding: 10px 8px;">Product / Item Name</th>
                                        <th style="width: 12%; text-align: center; padding: 10px 8px;">SKU</th>
                                        <th style="width: 16%; text-align: center; padding: 10px 8px;">Company / Brand</th>
                                        <th style="width: 12%; text-align: right; padding: 10px 8px;">Subsidized Qty Sold</th>
                                        <th style="width: 11%; text-align: right; padding: 10px 8px;">Avg Subsidy / Unit (৳)</th>
                                        <th style="width: 11%; text-align: right; color: #2563eb; padding: 10px 8px;">Total Subsidy Claim (৳)</th>
                                    </tr>
                                </thead>
                                <tbody style="font-size: 12.5px;">
                                    @php
                                        $tot_disc_qty = 0;
                                        $tot_disc_claim = 0;
                                    @endphp
                                    @forelse($discounted_items as $idx => $di)
                                        @php
                                            $tot_disc_qty += $di->total_sold_qty;
                                            $tot_disc_claim += $di->total_company_discount_subsidy;
                                            $avg_unit_disc = $di->total_sold_qty > 0 ? ($di->total_company_discount_subsidy / $di->total_sold_qty) : 0;
                                        @endphp
                                        <tr>
                                            <td style="text-align: center; color: #64748b; padding: 9px 8px;">{{ $idx + 1 }}</td>
                                            <td style="padding: 9px 8px;"><strong>{{ $di->product_name }}</strong></td>
                                            <td style="text-align: center; padding: 9px 8px;"><code>{{ $di->sku }}</code></td>
                                            <td style="text-align: center; padding: 9px 8px;">{{ $di->company_name ?? 'General' }}</td>
                                            <td style="text-align: right; font-weight: 700; padding: 9px 8px;">{{ number_format($di->total_sold_qty, 2) }} {{ $di->unit_name }}</td>
                                            <td style="text-align: right; padding: 9px 8px;">৳ {{ number_format($avg_unit_disc, 2) }}</td>
                                            <td style="text-align: right; font-weight: 800; color: #2563eb; font-family: monospace; font-size: 13px; padding: 9px 8px;">৳ {{ number_format($di->total_company_discount_subsidy, 2) }}</td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="7" class="text-center text-muted" style="padding: 20px 16px;">
                                                No company discounts recorded for the selected period.
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                                <tfoot>
                                    <tr class="bg-gray font-bold" style="background-color: #f1f5f9; font-weight: 900; font-size: 12.5px;">
                                        <td colspan="4" style="text-align: right; padding: 10px 8px;">TOTAL COMPANY SUBSIDIES CLAIM:</td>
                                        <td style="text-align: right; padding: 10px 8px;">{{ number_format($tot_disc_qty, 2) }}</td>
                                        <td style="padding: 10px 8px;"></td>
                                        <td style="text-align: right; color: #2563eb; font-size: 13px; font-family: monospace; padding: 10px 8px;">৳ {{ number_format($tot_disc_claim, 2) }}</td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    </div>

                    <!-- ==================== TAB 3: INVOICED CLAIMS & SUBSIDIES REGISTER ==================== -->
                    <div class="tab-pane {{ $active_tab == 'invoices' ? 'active' : '' }}" id="tab_company_discounts">
                        <div class="section-heading-print">3. Invoiced Company Trade Discounts & Damage Claim Subsidies Register</div>
                        <div class="table-responsive">
                            <table class="table table-bordered table-striped" style="width: 100%; margin-bottom: 0;">
                                <thead>
                                    <tr class="table-head-row" style="background-color: #f1f5f9; color: #0f172a; font-size: 12px; font-weight: 800;">
                                        <th style="width: 110px; padding: 10px 8px;">Invoice No</th>
                                        <th style="width: 130px; padding: 10px 8px;">Date</th>
                                        <th style="padding: 10px 8px;">Customer / Retailer</th>
                                        <th style="padding: 10px 8px;">Company / Principal</th>
                                        <th class="text-right" style="width: 110px; padding: 10px 8px;">Invoice Total (৳)</th>
                                        <th class="text-right" style="width: 130px; color: #2563eb; padding: 10px 8px;">Company Discount</th>
                                        <th class="text-right" style="width: 110px; color: #dc2626; padding: 10px 8px;">Damage Claim</th>
                                        <th class="text-right" style="width: 130px; color: #0e2a5c; font-weight: 800; padding: 10px 8px;">Total Claimable</th>
                                    </tr>
                                </thead>
                                <tbody style="font-size: 12.5px;">
                                    @php
                                        $tot_inv_total = 0;
                                        $tot_subsidy = 0;
                                        $tot_inv_damage = 0;
                                        $tot_claimable_row = 0;
                                    @endphp
                                    @forelse($company_discounts_log as $cdl)
                                        @php
                                            $co_disc = floatval($cdl->company_discount_amount ?? 0);
                                            $dmg_amt = floatval($cdl->reimbursable_damage_amount ?? 0);
                                            $row_tot_claim = $co_disc + $dmg_amt;

                                            $tot_inv_total += $cdl->final_total;
                                            $tot_subsidy += $co_disc;
                                            $tot_inv_damage += $dmg_amt;
                                            $tot_claimable_row += $row_tot_claim;
                                        @endphp
                                        <tr>
                                            <td style="padding: 9px 8px;"><code>{{ $cdl->invoice_no }}</code></td>
                                            <td style="padding: 9px 8px;">{{ @format_datetime($cdl->transaction_date) }}</td>
                                            <td style="padding: 9px 8px;"><strong>{{ !empty($cdl->customer_name) ? $cdl->customer_name : 'Walk-In Customer' }}</strong></td>
                                            <td style="padding: 9px 8px;">{{ !empty($cdl->company_name) ? $cdl->company_name : 'General' }}</td>
                                            <td class="text-right" style="padding: 9px 8px;">৳ {{ number_format($cdl->final_total, 2) }}</td>
                                            <td class="text-right font-bold text-blue" style="font-family: monospace; font-size: 13px; padding: 9px 8px;">৳ {{ number_format($co_disc, 2) }}</td>
                                            <td class="text-right font-bold" style="color: #dc2626; font-family: monospace; font-size: 13px; padding: 9px 8px;">৳ {{ number_format($dmg_amt, 2) }}</td>
                                            <td class="text-right font-bold" style="color: #0e2a5c; font-family: monospace; font-size: 13px; padding: 9px 8px;">৳ {{ number_format($row_tot_claim, 2) }}</td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="8" class="text-center text-muted" style="padding: 20px 16px;">
                                                No company promotional discounts or damage adjustments recorded for the selected period.
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                                <tfoot>
                                    <tr class="bg-gray font-bold" style="background-color: #f1f5f9; font-weight: 900; font-size: 12.5px;">
                                        <td colspan="4" style="text-align: right; padding: 10px 8px;">TOTAL CLAIMS & SUBSIDIES:</td>
                                        <td class="text-right" style="padding: 10px 8px;">৳ {{ number_format($tot_inv_total, 2) }}</td>
                                        <td class="text-right text-blue" style="font-size: 13px; font-family: monospace; padding: 10px 8px;">৳ {{ number_format($tot_subsidy, 2) }}</td>
                                        <td class="text-right" style="font-size: 13px; color: #dc2626; font-family: monospace; padding: 10px 8px;">৳ {{ number_format($tot_inv_damage, 2) }}</td>
                                        <td class="text-right" style="font-size: 13px; color: #0e2a5c; font-family: monospace; padding: 10px 8px;">৳ {{ number_format($tot_claimable_row, 2) }}</td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    </div>

                    <!-- ==================== TAB 4: PRINCIPAL SETTLEMENT LEDGER ==================== -->
                    <div class="tab-pane {{ $active_tab == 'settlements' ? 'active' : '' }}" id="tab_settlements">
                        <div class="section-heading-print">4. Principal Claim Settlements, Credit Notes & Adjustments Ledger</div>
                        
                        <div class="row no-print" style="margin-bottom: 12px; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 8px;">
                            <div class="col-md-8 col-xs-12">
                                <span class="text-muted" style="font-size: 12px;">
                                    <i class="fa fa-info-circle text-primary"></i> 
                                    Settlements received from the Principal (Bank, Cash, Mobile Banking, Credit Notes, Purchase Adjustments, Replacements) reduce the Outstanding Claim Receivable.
                                </span>
                            </div>
                            <div class="col-md-4 col-xs-12 text-right">
                                @if($selected_company)
                                    <button type="button" class="btn btn-sm btn-success btn-record-settlement" data-company-id="{{ $selected_company->id }}" data-start-date="{{ $start_date }}" data-end-date="{{ $end_date }}" style="font-weight: 600;">
                                        <i class="fa fa-plus-circle"></i> Record Principal Settlement
                                    </button>
                                @endif
                            </div>
                        </div>

                        <div class="table-responsive">
                            <table class="table table-bordered table-striped" style="width: 100%; margin-bottom: 0;">
                                <thead>
                                    <tr class="table-head-row" style="background-color: #f1f5f9; color: #0f172a; font-size: 12px; font-weight: 800;">
                                        <th style="width: 95px; padding: 10px 8px;">Date</th>
                                        <th style="width: 105px; padding: 10px 8px;">Voucher ID</th>
                                        <th style="padding: 10px 8px;">Company / Principal</th>
                                        <th style="padding: 10px 8px;">Method & Specifics</th>
                                        <th style="padding: 10px 8px;">Reference / Trx No</th>
                                        <th style="padding: 10px 8px;">Deposit Account</th>
                                        <th class="text-right" style="width: 115px; padding: 10px 8px;">Amount (৳)</th>
                                        <th class="text-center" style="width: 120px; padding: 10px 8px;">Status</th>
                                        <th style="padding: 10px 8px;">Recorded By</th>
                                        <th style="width: 60px; padding: 10px 8px;" class="text-center">Doc</th>
                                        <th class="text-center no-print" style="width: 140px; padding: 10px 8px;">Actions</th>
                                    </tr>
                                </thead>
                                <tbody style="font-size: 12.5px;">
                                    @php
                                        $tot_settled_tab = 0;
                                    @endphp
                                    @forelse($settlement_history as $st)
                                        @php
                                            if ($st->status != 'reversed' && $st->status != 'pending_inventory_confirmation') {
                                                $tot_settled_tab += $st->amount;
                                            }
                                        @endphp
                                        <tr style="{{ $st->status == 'reversed' ? 'opacity: 0.6; background-color: #fef2f2;' : '' }}">
                                            <td style="padding: 9px 8px;"><strong>{{ @format_date($st->settlement_date) }}</strong></td>
                                            <td style="padding: 9px 8px;">
                                                <a href="{{ action([\App\Http\Controllers\DealershipController::class, 'claimsSettlementShow'], [$st->id]) }}" class="text-primary font-bold" target="_blank" title="View Official Settlement Voucher">
                                                    #STLM-{{ str_pad($st->id, 5, '0', STR_PAD_LEFT) }}
                                                </a>
                                            </td>
                                            <td style="padding: 9px 8px;">{{ $st->company->name ?? 'N/A' }}</td>
                                            <td style="padding: 9px 8px;">
                                                @php
                                                    $method_labels = [
                                                        'cash' => ['label' => 'Cash', 'class' => 'label-default'],
                                                        'bank_transfer' => ['label' => 'Bank Transfer' . (!empty($st->bank_name) ? ' (' . $st->bank_name . ')' : ''), 'class' => 'label-info'],
                                                        'mobile_banking' => ['label' => 'Mobile Banking' . (!empty($st->provider) ? ' (' . ucfirst($st->provider) . ')' : ''), 'class' => 'label-primary'],
                                                        'credit_note' => ['label' => 'Credit Note' . (!empty($st->credit_note_number) ? ' #' . $st->credit_note_number : ''), 'class' => 'label-warning'],
                                                        'purchase_adjustment' => ['label' => 'Purchase Adj.', 'class' => 'label-success'],
                                                        'product_replacement' => ['label' => 'Product Repl.' . ($st->items->count() > 0 ? ' (' . $st->items->count() . ' SKUs)' : ''), 'class' => 'label-info'],
                                                        'other' => ['label' => 'Other', 'class' => 'label-default'],
                                                    ];
                                                    $m_info = $method_labels[$st->settlement_method] ?? ['label' => ucfirst($st->settlement_method), 'class' => 'label-default'];
                                                @endphp
                                                <span class="label {{ $m_info['class'] }}" style="font-size: 11px; padding: 3px 6px;">{{ $m_info['label'] }}</span>
                                            </td>
                                            <td style="padding: 9px 8px;">
                                                <code>{{ $st->reference_number ?? '—' }}</code>
                                            </td>
                                            <td style="padding: 9px 8px;">{{ $st->account->name ?? '—' }}</td>
                                            <td class="text-right font-bold {{ $st->status == 'reversed' ? 'text-muted' : ($st->status == 'pending_inventory_confirmation' ? 'text-warning' : 'text-success') }}" style="font-family: monospace; font-size: 13px; padding: 9px 8px;">
                                                {{ $st->status == 'reversed' ? '—' : '৳ ' . number_format($st->amount, 2) }}
                                            </td>
                                            <td class="text-center" style="padding: 9px 8px;">
                                                @if($st->status == 'received')
                                                    <span class="label label-success" style="font-size: 11px; padding: 3px 6px;" title="Payment Received & Confirmed"><i class="fa fa-check"></i> Received</span>
                                                @elseif($st->status == 'pending_inventory_confirmation')
                                                    <span class="label label-warning" style="font-size: 11px; padding: 3px 6px;" title="Awaiting Physical Product Confirmation in Warehouse"><i class="fa fa-clock"></i> Pending Inv.</span>
                                                @elseif($st->status == 'applied')
                                                    <span class="label label-primary" style="font-size: 11px; padding: 3px 6px;" title="Credit Note Applied to Ledger"><i class="fa fa-check-double"></i> Applied</span>
                                                @elseif($st->status == 'reversed')
                                                    <span class="label label-danger" style="font-size: 11px; padding: 3px 6px;" title="Reversed by {{ $st->reverser->name ?? 'User' }} on {{ @format_datetime($st->reversed_at) }}: {{ $st->reversal_reason }}"><i class="fa fa-undo"></i> Reversed</span>
                                                @else
                                                    <span class="label label-default" style="font-size: 11px; padding: 3px 6px;">{{ ucfirst($st->status) }}</span>
                                                @endif
                                            </td>
                                            <td style="padding: 9px 8px;"><small>{{ $st->creator->name ?? 'Admin' }}</small></td>
                                            <td class="text-center" style="padding: 9px 8px;">
                                                @if(!empty($st->document))
                                                    <a href="{{ asset($st->document) }}" target="_blank" class="btn btn-xs btn-default" title="View Attached Document">
                                                        <i class="fa fa-paperclip text-primary"></i>
                                                    </a>
                                                @else
                                                    <span class="text-muted">—</span>
                                                @endif
                                            </td>
                                            <td class="text-center no-print" style="padding: 9px 8px;">
                                                <div class="btn-group">
                                                    <a href="{{ action([\App\Http\Controllers\DealershipController::class, 'claimsSettlementShow'], [$st->id]) }}" class="btn btn-xs btn-default" title="View Full Voucher" target="_blank">
                                                        <i class="fa fa-eye text-primary"></i>
                                                    </a>
                                                    @if($st->status == 'pending_inventory_confirmation')
                                                        <button type="button" class="btn btn-xs btn-success btn-confirm-received" data-id="{{ $st->id }}" data-amount="{{ $st->amount }}" title="Confirm Product Received">
                                                            <i class="fa fa-check"></i>
                                                        </button>
                                                    @endif
                                                    @if($st->status == 'received' && $st->settlement_method == 'credit_note')
                                                        <button type="button" class="btn btn-xs btn-info btn-mark-applied" data-id="{{ $st->id }}" title="Mark Applied">
                                                            <i class="fa fa-check-double"></i>
                                                        </button>
                                                    @endif
                                                    @if($st->status != 'reversed')
                                                        <button type="button" class="btn btn-xs btn-danger btn-reverse-settlement" data-id="{{ $st->id }}" data-amount="{{ $st->amount }}" title="Reverse Settlement">
                                                            <i class="fa fa-undo"></i>
                                                        </button>
                                                    @endif
                                                </div>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="11" class="text-center text-muted" style="padding: 20px 16px;">
                                                No principal settlements or credit notes recorded for this period.
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                                <tfoot>
                                    <tr class="bg-gray font-bold" style="background-color: #f1f5f9; font-weight: 900; font-size: 12.5px;">
                                        <td colspan="6" class="text-right" style="padding: 10px 8px;">TOTAL CONFIRMED SETTLEMENTS:</td>
                                        <td class="text-right text-success" style="font-size: 13px; font-family: monospace; padding: 10px 8px;">৳ {{ number_format($tot_settled_tab, 2) }}</td>
                                        <td colspan="4" style="padding: 10px 8px;"></td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- ==================== 5. GRAND TOTAL SETTLEMENT SUMMARY ==================== -->
    <div style="margin-top: 16px; border: 1.5px solid #cbd5e1; background: #f8fafc; padding: 16px 20px; border-radius: 8px; box-shadow: 0 1px 2px rgba(0,0,0,0.03);">
        <div class="row" style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 10px;">
            <div class="col-xs-12 col-sm-8">
                <h4 style="margin: 0; font-weight: 800; font-size: 14px; text-transform: uppercase; color: #0e2a5c; letter-spacing: 0.3px;">
                    Total Monthly Settlement Claim from {{ $selected_company ? $selected_company->name : 'Principal Company' }}
                </h4>
                <p style="margin: 4px 0 0 0; font-size: 12px; color: #64748b;">
                    Combined damaged products valuation (at DP cost) plus trade discount subsidies issued to retailers on behalf of the company.
                </p>
            </div>
            <div class="col-xs-12 col-sm-4 text-right">
                <div style="font-size: 11px; font-weight: 700; color: #64748b; text-transform: uppercase;">Total Credit Note Required</div>
                <div style="font-size: 22px; font-weight: 900; font-family: monospace; color: #0e2a5c; margin-top: 2px;">৳ {{ number_format($total_claimable_amount, 2) }}</div>
            </div>
        </div>
    </div>

    <!-- ==================== 6. FORMAL PRINCIPAL APPROVAL SIGNATURES ==================== -->
    <div class="signatures-wrap" style="margin-top: 24px;">
        <div class="row" style="text-align: center;">
            <div class="col-xs-4">
                <div style="border-top: 1px solid #475569; width: 80%; margin: 36px auto 4px auto;"></div>
                <strong style="font-size: 11px;">Dealer Principal Signature</strong>
                <div style="font-size: 9.5px; color: #64748b;">(Submitted by Dealer)</div>
            </div>
            <div class="col-xs-4">
                <div style="border-top: 1px solid #475569; width: 80%; margin: 36px auto 4px auto;"></div>
                <strong style="font-size: 11px;">Company Sales Officer (TSO / TSM)</strong>
                <div style="font-size: 9.5px; color: #64748b;">(Physical Damage & Claims Verified)</div>
            </div>
            <div class="col-xs-4">
                <div style="border-top: 1px solid #475569; width: 80%; margin: 36px auto 4px auto;"></div>
                <strong style="font-size: 11px;">Area Sales Manager (ASM) Approval</strong>
                <div style="font-size: 9.5px; color: #64748b;">(Credit Note / Replacement Approved)</div>
            </div>
        </div>
    </div>

    <!-- ==================== MODAL CONTAINER ==================== -->
    <div class="modal fade settlement_modal" tabindex="-1" role="dialog" aria-labelledby="gridSystemModalLabel"></div>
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
            $('#claim_date_range').daterangepicker(
                currentSettings,
                function(start, end) {
                    $('#claim_date_range').val(start.format(moment_date_format) + ' ~ ' + end.format(moment_date_format));
                    $('#claim_start_date').val(start.format('YYYY-MM-DD'));
                    $('#claim_end_date').val(end.format('YYYY-MM-DD'));
                }
            );
            $('#claim_date_range').on('apply.daterangepicker', function(ev, picker) {
                $(this).val(picker.startDate.format(moment_date_format) + ' ~ ' + picker.endDate.format(moment_date_format));
                $('#claim_start_date').val(picker.startDate.format('YYYY-MM-DD'));
                $('#claim_end_date').val(picker.endDate.format('YYYY-MM-DD'));
            });
            $('#claim_date_range').on('cancel.daterangepicker', function(ev, picker) {
                $('#claim_date_range').val('');
                $('#claim_start_date').val('');
                $('#claim_end_date').val('');
            });
        }

        // Open Record Settlement Modal
        $(document).on('click', '.btn-record-settlement', function(e) {
            e.preventDefault();
            var company_id = $(this).data('company-id');
            var start_date = $(this).data('start-date');
            var end_date = $(this).data('end-date');

            $.ajax({
                url: "{{ action([\App\Http\Controllers\DealershipController::class, 'claimsSettlementCreate']) }}",
                type: 'GET',
                data: {
                    company_id: company_id,
                    start_date: start_date,
                    end_date: end_date
                },
                dataType: 'html',
                success: function(result) {
                    $('.settlement_modal').html(result).modal('show');
                },
                error: function() {
                    toastr.error('Failed to load settlement form.');
                }
            });
        });

        // Confirm Product Replacement Received
        $(document).on('click', '.btn-confirm-received', function(e) {
            e.preventDefault();
            var id = $(this).data('id');
            var amount = $(this).data('amount');

            swal({
                title: 'Confirm Replacement Goods Received?',
                text: 'Settlement value: ৳ ' + parseFloat(amount).toFixed(2) + '. This will confirm physical inventory receipt and update the Outstanding Receivable balance.',
                icon: 'info',
                buttons: true,
                content: {
                    element: "input",
                    attributes: {
                        placeholder: "GRN / Delivery Challan Ref (e.g. GRN-2026-081)",
                        type: "text",
                    },
                },
            }).then((grn) => {
                if (grn !== null && grn !== false) {
                    $.ajax({
                        url: "/dealership/claims/settlements/" + id + "/confirm-received",
                        type: 'POST',
                        data: {
                            _token: "{{ csrf_token() }}",
                            grn_reference: grn
                        },
                        dataType: 'json',
                        success: function(result) {
                            if (result.success) {
                                toastr.success(result.msg);
                                setTimeout(function() { location.reload(); }, 800);
                            } else {
                                toastr.error(result.msg);
                            }
                        },
                        error: function() {
                            toastr.error('Failed to confirm replacement receipt.');
                        }
                    });
                }
            });
        });

        // Mark Credit Note Applied
        $(document).on('click', '.btn-mark-applied', function(e) {
            e.preventDefault();
            var id = $(this).data('id');

            swal({
                title: 'Mark Credit Note as Applied?',
                text: 'This indicates the credit note has been utilized against purchase bills / company ledger.',
                icon: 'info',
                buttons: true
            }).then((willApply) => {
                if (willApply) {
                    $.ajax({
                        url: "/dealership/claims/settlements/" + id + "/mark-applied",
                        type: 'POST',
                        data: {
                            _token: "{{ csrf_token() }}"
                        },
                        dataType: 'json',
                        success: function(result) {
                            if (result.success) {
                                toastr.success(result.msg);
                                setTimeout(function() { location.reload(); }, 800);
                            } else {
                                toastr.error(result.msg);
                            }
                        },
                        error: function() {
                            toastr.error('Failed to mark credit note as applied.');
                        }
                    });
                }
            });
        });

        // Reverse Settlement Action
        $(document).on('click', '.btn-reverse-settlement', function(e) {
            e.preventDefault();
            var id = $(this).data('id');
            var amount = $(this).data('amount');

            swal({
                title: 'Reverse Settlement of ৳ ' + parseFloat(amount).toFixed(2) + '?',
                text: 'This will restore the Outstanding Receivable balance.',
                icon: 'warning',
                buttons: true,
                dangerMode: true,
                content: {
                    element: "input",
                    attributes: {
                        placeholder: "Reason for reversal (mandatory)",
                        type: "text",
                    },
                },
            }).then((willReverse) => {
                if (willReverse !== null && willReverse !== false) {
                    var reason = typeof willReverse === 'string' ? willReverse.trim() : '';
                    if (!reason) {
                        toastr.error('Reversal reason is required.');
                        return;
                    }
                    $.ajax({
                        url: "/dealership/claims/settlements/" + id + "/reverse",
                        type: 'POST',
                        data: {
                            _token: "{{ csrf_token() }}",
                            reversal_reason: reason
                        },
                        dataType: 'json',
                        success: function(result) {
                            if (result.success) {
                                toastr.success(result.msg);
                                setTimeout(function() {
                                    location.reload();
                                }, 800);
                            } else {
                                toastr.error(result.msg);
                            }
                        },
                        error: function() {
                            toastr.error('Failed to reverse settlement.');
                        }
                    });
                }
            });
        });
    });
</script>
@endsection
