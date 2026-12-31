@extends('layouts.app')
@section('title', 'Free Goods Claim & Company Return')

@section('content')
<!-- Screen Header -->
<section class="content-header no-print">
    <div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 10px;">
        <div>
            <h1 class="tw-text-xl md:tw-text-3xl tw-font-bold tw-text-black" style="margin: 0;">
                <i class="fa fa-gift text-success"></i> Free Goods Claim &amp; Company Return
            </h1>
            <p class="tw-text-xs md:tw-text-sm tw-text-gray-600 tw-font-medium" style="margin: 4px 0 0 0;">
                Track Free / Bonus Products Given in POS, Deducted from Stock &amp; Returned by Principal Company
            </p>
        </div>
        <div style="display: flex; gap: 8px; flex-wrap: wrap;">
            <button type="button" class="btn btn-success" id="btn_add_free_amount" style="font-weight: 700; border-radius: 8px;">
                <i class="fa fa-money-bill-wave"></i> + Add Free Goods Amount (Inventory +)
            </button>
            <a href="{{ action([\App\Http\Controllers\DealershipController::class, 'reportCompanyClaimsStatement']) }}" class="btn btn-default" style="font-weight: 700; border-radius: 8px;">
                <i class="fa fa-file-invoice-dollar text-primary"></i> Damage &amp; Discount Claims
            </a>
            <button type="button" class="btn btn-primary" onclick="window.print();" style="font-weight: 700; border-radius: 8px;">
                <i class="fa fa-print"></i> Print Claim Statement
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
            Company Free Goods / Bonus Scheme Claim Statement
        </h4>
        <div style="margin-top: 6px; font-size: 11px; color: #475569; display: flex; justify-content: space-between;">
            <span><strong>Company:</strong> {{ !empty($company_id) && isset($companies[$company_id]) ? $companies[$company_id] : 'All Companies' }}</span>
            <span><strong>Period:</strong> {{ $preset === 'all' ? 'All Time' : (\Carbon\Carbon::parse($start_date)->format('d/m/Y') . ' – ' . \Carbon\Carbon::parse($end_date)->format('d/m/Y')) }}</span>
            <span><strong>Printed:</strong> {{ date('d/m/Y, h:i A') }}</span>
        </div>
    </div>
</div>

<section class="content" style="padding-top: 10px;">
    <!-- Filter Card -->
    <div class="box box-solid no-print" style="border-radius: 12px; border: 1px solid #e2e8f0; margin-bottom: 14px;">
        <div class="box-body" style="padding: 14px 18px;">
            {!! Form::open(['url' => action([\App\Http\Controllers\DealershipController::class, 'reportFreeGoods']), 'method' => 'GET', 'id' => 'free_goods_filter_form']) !!}
            <div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 8px; margin-bottom: 12px;">
                <div class="btn-group btn-group-sm">
                    <a href="{{ action([\App\Http\Controllers\DealershipController::class, 'reportFreeGoods'], ['preset' => 'today', 'company_id' => $company_id, 'location_id' => $location_id]) }}" class="btn {{ $preset === 'today' ? 'btn-primary' : 'btn-default' }}" style="font-weight: 700;">⚡ Today</a>
                    <a href="{{ action([\App\Http\Controllers\DealershipController::class, 'reportFreeGoods'], ['preset' => 'yesterday', 'company_id' => $company_id, 'location_id' => $location_id]) }}" class="btn {{ $preset === 'yesterday' ? 'btn-primary' : 'btn-default' }}" style="font-weight: 700;">Yesterday</a>
                    <a href="{{ action([\App\Http\Controllers\DealershipController::class, 'reportFreeGoods'], ['company_id' => $company_id, 'location_id' => $location_id]) }}" class="btn {{ empty($preset) ? 'btn-primary' : 'btn-default' }}" style="font-weight: 700;">📅 This Month</a>
                    <a href="{{ action([\App\Http\Controllers\DealershipController::class, 'reportFreeGoods'], ['preset' => 'all', 'company_id' => $company_id, 'location_id' => $location_id]) }}" class="btn {{ $preset === 'all' ? 'btn-primary' : 'btn-default' }}" style="font-weight: 700;">All Time</a>
                </div>
                <span style="font-size: 12px; font-weight: 700; color: #475569;">
                    Active Period: {{ $preset === 'all' ? 'All Time' : (\Carbon\Carbon::parse($start_date)->format('d M Y') . ' – ' . \Carbon\Carbon::parse($end_date)->format('d M Y')) }}
                </span>
            </div>

            <div class="row">
                <div class="col-md-3 col-sm-6">
                    <div class="form-group" style="margin-bottom: 8px;">
                        <label style="font-size: 11.5px; font-weight: 700; color: #475569;">Date Range:</label>
                        {!! Form::text('date_range', $date_range, ['class' => 'form-control input-sm', 'id' => 'fg_date_range', 'placeholder' => 'Select Date Range', 'readonly']) !!}
                        {!! Form::hidden('start_date', $start_date, ['id' => 'fg_start_date']) !!}
                        {!! Form::hidden('end_date', $end_date, ['id' => 'fg_end_date']) !!}
                    </div>
                </div>
                <div class="col-md-3 col-sm-6">
                    <div class="form-group" style="margin-bottom: 8px;">
                        <label style="font-size: 11.5px; font-weight: 700; color: #475569;">Company / Principal:</label>
                        {!! Form::select('company_id', $companies, $company_id, ['class' => 'form-control input-sm select2', 'style' => 'width: 100%;']) !!}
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
                        <label style="font-size: 11.5px; font-weight: 700; color: #475569;">Search Product / Invoice:</label>
                        <input type="text" name="search" class="form-control input-sm" value="{{ $search }}" placeholder="Product, SKU, Inv#">
                    </div>
                </div>
                <div class="col-md-2 col-sm-12">
                    <label style="font-size: 11.5px;">&nbsp;</label>
                    <div style="display: flex; gap: 6px;">
                        <button type="submit" class="btn btn-sm btn-primary btn-block" style="font-weight: 700;"><i class="fa fa-filter"></i> Filter</button>
                        <a href="{{ action([\App\Http\Controllers\DealershipController::class, 'reportFreeGoods']) }}" class="btn btn-sm btn-default" title="Reset"><i class="fa fa-sync"></i></a>
                    </div>
                </div>
            </div>
            {!! Form::close() !!}
        </div>
    </div>

    <!-- KPI Cards -->
    <div class="row no-print" style="margin-bottom: 8px;">
        <div class="col-md-3 col-sm-6 col-xs-12" style="margin-bottom: 10px;">
            <div style="background: #ffffff; border: 1px solid #cbd5e1; border-top: 3px solid #2563eb; border-radius: 10px; padding: 13px 15px;">
                <span style="font-size: 10.5px; font-weight: 800; color: #64748b; text-transform: uppercase;">POS Free Given (Period / All)</span>
                <h3 style="margin: 4px 0 2px 0; font-size: 20px; font-weight: 900; color: #1d4ed8;">{{ number_format($kpis['period_free_qty'], 2) }} <small style="font-size: 11px; color: #64748b;">/ {{ number_format($kpis['all_time_free_qty'], 2) }} Units</small></h3>
                <small style="font-size: 11px; color: #475569;">Period DP: <strong>৳ {{ number_format($kpis['period_free_value'], 2) }}</strong> &bull; {{ $kpis['invoice_count'] }} Invoices</small>
            </div>
        </div>
        <div class="col-md-3 col-sm-6 col-xs-12" style="margin-bottom: 10px;">
            <div style="background: #f0fdf4; border: 1px solid #bbf7d0; border-top: 3px solid #16a34a; border-radius: 10px; padding: 13px 15px;">
                <span style="font-size: 10.5px; font-weight: 800; color: #166534; text-transform: uppercase;">Purchase Free Received (Period)</span>
                <h3 style="margin: 4px 0 2px 0; font-size: 20px; font-weight: 900; color: #15803d;">+{{ number_format($kpis['purchase_free_qty'] ?? 0, 2) }} <small style="font-size: 11px; color: #166534;">Units</small></h3>
                <small style="font-size: 11px; color: #166534;">Bonus Stock Value: <strong>৳ {{ number_format($kpis['purchase_free_value'] ?? 0, 2) }}</strong></small>
            </div>
        </div>
        <div class="col-md-3 col-sm-6 col-xs-12" style="margin-bottom: 10px;">
            <div style="background: #ecfeff; border: 1px solid #a5f3fc; border-top: 3px solid #0891b2; border-radius: 10px; padding: 13px 15px;">
                <span style="font-size: 10.5px; font-weight: 800; color: #0e7490; text-transform: uppercase;">Company Cash/Amt (Inventory +)</span>
                <h3 style="margin: 4px 0 2px 0; font-size: 20px; font-weight: 900; color: #0e7490;">৳ {{ number_format($kpis['total_amount_settled'] ?? 0, 2) }}</h3>
                <small style="font-size: 11px; color: #155e75;">Added to Inventory Value &bull; Product Ret: <strong>{{ number_format($kpis['total_returned_qty'], 2) }}</strong></small>
            </div>
        </div>
        <div class="col-md-3 col-sm-6 col-xs-12" style="margin-bottom: 10px;">
            <div style="background: {{ $kpis['pending_qty'] > 0 ? '#fffbeb' : '#f8fafc' }}; border: 1px solid {{ $kpis['pending_qty'] > 0 ? '#fde68a' : '#cbd5e1' }}; border-top: 3px solid {{ $kpis['pending_qty'] > 0 ? '#d97706' : '#64748b' }}; border-radius: 10px; padding: 13px 15px;">
                <span style="font-size: 10.5px; font-weight: 800; color: #b45309; text-transform: uppercase;">Pending Receivable from Company</span>
                <h3 style="margin: 4px 0 2px 0; font-size: 20px; font-weight: 900; color: {{ $kpis['pending_qty'] > 0 ? '#d97706' : '#475569' }};">{{ number_format($kpis['pending_qty'], 2) }} <small style="font-size: 11px;">Units</small></h3>
                <small style="font-size: 11px; color: #92400e;">Claim Value (DP): <strong>৳ {{ number_format($kpis['pending_value'], 2) }}</strong></small>
            </div>
        </div>
    </div>

    <!-- Tabs -->
    <div class="nav-tabs-custom" style="border-radius: 10px; overflow: hidden; border: 1px solid #e2e8f0;">
        <ul class="nav nav-tabs no-print" style="background: #f8fafc;">
            <li class="active">
                <a href="#tab_product_summary" data-toggle="tab" style="font-weight: 700;">
                    <i class="fa fa-boxes text-primary"></i> Product-wise Company Claim ({{ count($product_summary) }})
                </a>
            </li>
            <li>
                <a href="#tab_invoice_ledger" data-toggle="tab" style="font-weight: 700;">
                    <i class="fa fa-file-invoice text-success"></i> POS Invoice Free Goods ({{ count($invoice_lines) }})
                </a>
            </li>
            <li>
                <a href="#tab_purchase_free" data-toggle="tab" style="font-weight: 700;">
                    <i class="fa fa-truck-loading text-info"></i> Purchase Free Received ({{ count($purchase_free_lines ?? []) }})
                </a>
            </li>
            <li>
                <a href="#tab_return_history" data-toggle="tab" style="font-weight: 700;">
                    <i class="fa fa-history text-warning"></i> Company Return &amp; Amount History ({{ count($settlements) }})
                </a>
            </li>
        </ul>

        <div class="tab-content" style="padding: 0;">
            <!-- TAB 1: Product-wise Summary -->
            <div class="tab-pane active" id="tab_product_summary">
                <div class="table-responsive">
                    <table class="table table-bordered table-striped table-hover" id="fg_summary_table" style="margin-bottom: 0; font-size: 12px;">
                        <thead>
                            <tr style="background: #0f172a; color: #ffffff;">
                                <th style="width: 4%; text-align: center;">#</th>
                                <th style="width: 22%;">Product / SKU</th>
                                <th style="width: 13%;">Company</th>
                                <th style="width: 9%; text-align: right;">Period Sold</th>
                                <th style="width: 9%; text-align: right;">Period Free</th>
                                <th style="width: 9%; text-align: right;">All-Time Free</th>
                                <th style="width: 9%; text-align: right;">Returned</th>
                                <th style="width: 9%; text-align: right;">Pending Claim</th>
                                <th style="width: 9%; text-align: right;">Pending DP (৳)</th>
                                <th style="width: 7%; text-align: center;" class="no-print">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($product_summary as $idx => $item)
                                <tr>
                                    <td class="text-center text-muted">{{ $idx + 1 }}</td>
                                    <td>
                                        <strong style="color: #0f172a;">{{ $item->product_name }}</strong>
                                        <div style="font-size: 10.5px; color: #64748b;">SKU: <code>{{ $item->sku }}</code> &bull; DP: ৳{{ number_format($item->unit_dp, 2) }}</div>
                                    </td>
                                    <td><span class="label label-default" style="border: 1px solid #cbd5e1;">{{ $item->company_name }}</span></td>
                                    <td class="text-right">{{ number_format($item->period_sold_qty, 2) }} {{ $item->unit_name }}</td>
                                    <td class="text-right" style="font-weight: 800; color: #1d4ed8;">{{ number_format($item->period_free_qty, 2) }} {{ $item->unit_name }}</td>
                                    <td class="text-right" style="font-weight: 700;">{{ number_format($item->all_time_free_qty, 2) }} {{ $item->unit_name }}</td>
                                    <td class="text-right" style="font-weight: 700; color: #15803d;">{{ number_format($item->total_returned_qty, 2) }} {{ $item->unit_name }}</td>
                                    <td class="text-right" style="font-weight: 900; color: {{ $item->pending_qty > 0 ? '#d97706' : '#16a34a' }};">
                                        {{ number_format($item->pending_qty, 2) }} {{ $item->unit_name }}
                                    </td>
                                    <td class="text-right" style="font-weight: 800; color: {{ $item->pending_value > 0 ? '#b45309' : '#64748b' }};">
                                        ৳ {{ number_format($item->pending_value, 2) }}
                                    </td>
                                    <td class="text-center no-print">
                                        @if($item->pending_qty > 0)
                                            <button type="button"
                                                class="btn btn-xs btn-success btn-receive-free-goods"
                                                style="font-weight: 700; border-radius: 5px;"
                                                data-product-id="{{ $item->product_id }}"
                                                data-variation-id="{{ $item->variation_id }}"
                                                data-company-id="{{ $item->company_id }}"
                                                data-product-name="{{ $item->product_name }}"
                                                data-company-name="{{ $item->company_name }}"
                                                data-unit-name="{{ $item->unit_name }}"
                                                data-unit-dp="{{ $item->unit_dp }}"
                                                data-pending-qty="{{ $item->pending_qty }}">
                                                <i class="fa fa-check-circle"></i> Settle
                                            </button>
                                        @else
                                            <span class="label bg-green" style="font-size: 10px;">Settled</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="10" class="text-center text-muted" style="padding: 28px;">
                                        <i class="fa fa-gift fa-2x" style="color: #cbd5e1; margin-bottom: 6px;"></i><br>
                                        No free goods recorded yet. Add Free Qty on any product in POS to track Company Claims automatically.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                        @if(count($product_summary) > 0)
                        <tfoot>
                            <tr style="background: #f1f5f9; font-weight: 900; border-top: 2px solid #0f172a;">
                                <td colspan="4" class="text-right">TOTAL:</td>
                                <td class="text-right" style="color: #1d4ed8;">{{ number_format($kpis['period_free_qty'], 2) }}</td>
                                <td class="text-right">{{ number_format($kpis['all_time_free_qty'], 2) }}</td>
                                <td class="text-right" style="color: #15803d;">{{ number_format($kpis['total_returned_qty'], 2) }}</td>
                                <td class="text-right" style="color: #d97706;">{{ number_format($kpis['pending_qty'], 2) }}</td>
                                <td class="text-right" style="color: #b45309;">৳ {{ number_format($kpis['pending_value'], 2) }}</td>
                                <td class="no-print"></td>
                            </tr>
                        </tfoot>
                        @endif
                    </table>
                </div>
            </div>

            <!-- TAB 2: Invoice-wise Ledger -->
            <div class="tab-pane no-print" id="tab_invoice_ledger">
                <div class="table-responsive">
                    <table class="table table-bordered table-striped table-hover" style="margin-bottom: 0; font-size: 12px;">
                        <thead>
                            <tr style="background: #1e293b; color: #ffffff;">
                                <th>Date</th>
                                <th>Invoice No.</th>
                                <th>DSR / Customer</th>
                                <th>Company</th>
                                <th>Product</th>
                                <th class="text-right">Sold Qty</th>
                                <th class="text-right">Free Qty</th>
                                <th class="text-right">DP Cost (৳)</th>
                                <th class="text-right">Free Value (৳)</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($invoice_lines as $il)
                                <tr>
                                    <td>{{ \Carbon\Carbon::parse($il->transaction_date)->format('d/m/Y h:i A') }}</td>
                                    <td><strong>{{ $il->invoice_no }}</strong></td>
                                    <td>
                                        {{ $il->dsr_name ?? '-' }}
                                        @if(!empty($il->dsr_mobile))
                                            <div style="font-size: 10.5px; color: #64748b;">{{ $il->dsr_mobile }}</div>
                                        @endif
                                    </td>
                                    <td>{{ $il->company_name ?? 'General' }}</td>
                                    <td>
                                        <strong>{{ $il->product_name }}</strong>
                                        <span style="font-size: 10.5px; color: #64748b;">({{ $il->sku }})</span>
                                    </td>
                                    <td class="text-right">{{ number_format($il->sold_qty, 2) }} {{ $il->unit_name }}</td>
                                    <td class="text-right" style="font-weight: 800; color: #059669;">+{{ number_format($il->free_qty, 2) }} {{ $il->unit_name }}</td>
                                    <td class="text-right">৳ {{ number_format($il->unit_dp, 2) }}</td>
                                    <td class="text-right" style="font-weight: 700;">৳ {{ number_format($il->free_qty * $il->unit_dp, 2) }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="9" class="text-center text-muted" style="padding: 24px;">No free goods invoices found in the selected period.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- TAB 3: Purchase Free Qty Received from Company -->
            <div class="tab-pane no-print" id="tab_purchase_free">
                <div class="table-responsive">
                    <table class="table table-bordered table-striped table-hover" style="margin-bottom: 0; font-size: 12px;">
                        <thead>
                            <tr style="background: #0f766e; color: #ffffff;">
                                <th>Date</th>
                                <th>Purchase Ref#</th>
                                <th>Company / Supplier</th>
                                <th>Location</th>
                                <th>Product</th>
                                <th class="text-right">Billed Qty</th>
                                <th class="text-right">Free Qty (+)</th>
                                <th class="text-right">Total Stock In</th>
                                <th class="text-right">Bonus Value (DP ৳)</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse(($purchase_free_lines ?? []) as $pfl)
                                <tr>
                                    <td>{{ \Carbon\Carbon::parse($pfl->transaction_date)->format('d/m/Y h:i A') }}</td>
                                    <td><strong>{{ $pfl->ref_no ?? ('#' . $pfl->transaction_id) }}</strong></td>
                                    <td>
                                        {{ $pfl->company_name ?? 'General' }}
                                        @if(!empty($pfl->supplier_name))
                                            <div style="font-size: 10.5px; color: #64748b;">{{ $pfl->supplier_name }}</div>
                                        @endif
                                    </td>
                                    <td>{{ $pfl->location_name ?? '-' }}</td>
                                    <td>
                                        <strong>{{ $pfl->product_name }}</strong>
                                        <span style="font-size: 10.5px; color: #64748b;">({{ $pfl->sku }})</span>
                                    </td>
                                    <td class="text-right">{{ number_format($pfl->billed_qty, 2) }} {{ $pfl->unit_name }}</td>
                                    <td class="text-right" style="font-weight: 800; color: #059669;">+{{ number_format($pfl->free_qty, 2) }} {{ $pfl->unit_name }}</td>
                                    <td class="text-right" style="font-weight: 700; color: #1d4ed8;">{{ number_format($pfl->billed_qty + $pfl->free_qty, 2) }} {{ $pfl->unit_name }}</td>
                                    <td class="text-right" style="font-weight: 700;">৳ {{ number_format($pfl->free_qty * $pfl->unit_dp, 2) }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="9" class="text-center text-muted" style="padding: 24px;">No free bonus items received in Purchases during the selected period.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- TAB 4: Company Return / Amount Settlement History -->
            <div class="tab-pane no-print" id="tab_return_history">
                <div class="table-responsive">
                    <table class="table table-bordered table-striped table-hover" style="margin-bottom: 0; font-size: 12px;">
                        <thead>
                            <tr style="background: #1e293b; color: #ffffff;">
                                <th>Date</th>
                                <th>Type</th>
                                <th>Ref / Challan No.</th>
                                <th>Company</th>
                                <th>Product</th>
                                <th>Location</th>
                                <th class="text-right">Qty Settled</th>
                                <th class="text-right">Value / Amount (৳)</th>
                                <th>Notes</th>
                                <th>Recorded By</th>
                                <th class="text-center">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($settlements as $st)
                                @php $is_amt = ($st->settlement_type === 'amount'); @endphp
                                <tr>
                                    <td>{{ \Carbon\Carbon::parse($st->settlement_date)->format('d/m/Y') }}</td>
                                    <td>
                                        @if($is_amt)
                                            <span class="label" style="background: #cffafe; color: #0e7490; border: 1px solid #67e8f9; font-size: 10.5px;">
                                                <i class="fa fa-money-bill-wave"></i> Amount (+Inventory)
                                            </span>
                                        @else
                                            <span class="label" style="background: #dcfce7; color: #166534; border: 1px solid #86efac; font-size: 10.5px;">
                                                <i class="fa fa-box"></i> Product (+Stock)
                                            </span>
                                        @endif
                                    </td>
                                    <td><code>{{ $st->reference_no ?? '-' }}</code></td>
                                    <td>{{ $st->company->name ?? 'General' }}</td>
                                    <td><strong>{{ $st->product ? $st->product->name : 'Company-wide Free Goods' }}</strong></td>
                                    <td>{{ $st->location->name ?? '-' }}</td>
                                    <td class="text-right" style="font-weight: 800; color: {{ $is_amt ? '#0e7490' : '#15803d' }};">
                                        @if($st->returned_quantity > 0)
                                            {{ $is_amt ? '' : '+' }}{{ number_format($st->returned_quantity, 2) }} {{ $st->product->unit->short_name ?? 'Pcs' }}
                                        @else
                                            —
                                        @endif
                                    </td>
                                    <td class="text-right" style="font-weight: 800; color: {{ $is_amt ? '#0e7490' : '#0f172a' }};">
                                        ৳ {{ number_format($is_amt ? ($st->settlement_amount > 0 ? $st->settlement_amount : $st->total_value) : $st->total_value, 2) }}
                                    </td>
                                    <td>{{ $st->notes ?? '-' }}</td>
                                    <td>{{ $st->createdByUser ? trim($st->createdByUser->first_name . ' ' . $st->createdByUser->last_name) : '-' }}</td>
                                    <td class="text-center">
                                        <button type="button"
                                            class="btn btn-xs btn-danger btn-delete-fg-settlement"
                                            data-url="{{ action([\App\Http\Controllers\DealershipController::class, 'destroyFreeGoodsReturn'], [$st->id]) }}"
                                            data-type="{{ $st->settlement_type ?? 'product' }}"
                                            title="Reverse Entry">
                                            <i class="fa fa-undo"></i> Reverse
                                        </button>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="11" class="text-center text-muted" style="padding: 24px;">No company free goods returns or amount reimbursements recorded yet.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Print Only Signatures -->
    <div class="print-signatures" style="display: none; margin-top: 40px; page-break-inside: avoid;">
        <table style="width: 100%; border: none;">
            <tr>
                <td style="width: 30%; text-align: center; border-top: 1px dashed #0f172a; padding-top: 6px; font-size: 11px;"><strong>Prepared By</strong></td>
                <td style="width: 5%;"></td>
                <td style="width: 30%; text-align: center; border-top: 1px dashed #0f172a; padding-top: 6px; font-size: 11px;"><strong>Company Representative</strong></td>
                <td style="width: 5%;"></td>
                <td style="width: 30%; text-align: center; border-top: 1px dashed #0f172a; padding-top: 6px; font-size: 11px;"><strong>Authorized Signature</strong></td>
            </tr>
        </table>
    </div>
</section>

<!-- Receive Free Goods Return / Cash Amount Reimbursement Modal -->
<div class="modal fade no-print" id="receive_free_goods_modal" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content" style="border-radius: 10px; overflow: hidden;">
            <form id="receive_free_goods_form" method="POST" action="{{ action([\App\Http\Controllers\DealershipController::class, 'storeFreeGoodsReturn']) }}">
                @csrf
                <input type="hidden" name="product_id" id="fg_modal_product_id">
                <input type="hidden" name="variation_id" id="fg_modal_variation_id">
                <input type="hidden" name="company_id" id="fg_modal_company_id_hidden">

                <div class="modal-header" style="background: #064e3b; color: #ffffff;">
                    <button type="button" class="close" data-dismiss="modal" style="color: #ffffff; opacity: 0.9;">&times;</button>
                    <h4 class="modal-title" id="fg_modal_title" style="font-weight: 800; margin: 0;">
                        <i class="fa fa-gift"></i> Settle Company Free Goods (Stock or Amount)
                    </h4>
                </div>

                <div class="modal-body">
                    <!-- Settlement Mode Selector -->
                    <div class="form-group" id="fg_mode_selector_wrap">
                        <label><strong>Settlement Type: *</strong></label>
                        <div style="display: flex; gap: 10px;">
                            <label id="fg_mode_product_lbl" style="flex: 1; border: 2px solid #16a34a; background: #f0fdf4; border-radius: 8px; padding: 8px 10px; cursor: pointer; margin: 0;">
                                <input type="radio" name="settlement_type" value="product" id="fg_type_product" checked>
                                <strong style="color: #166534;">📦 Product Return</strong>
                                <div style="font-size: 10.5px; color: #475569; margin-top: 2px;">Adds physical qty back to warehouse stock</div>
                            </label>
                            <label id="fg_mode_amount_lbl" style="flex: 1; border: 2px solid #cbd5e1; background: #f8fafc; border-radius: 8px; padding: 8px 10px; cursor: pointer; margin: 0;">
                                <input type="radio" name="settlement_type" value="amount" id="fg_type_amount">
                                <strong style="color: #0e7490;">💰 Cash / Amount (৳)</strong>
                                <div style="font-size: 10.5px; color: #475569; margin-top: 2px;">Adds amount to Total Inventory Value</div>
                            </label>
                        </div>
                    </div>

                    <!-- Product banner (when settling from a specific product row) -->
                    <div id="fg_modal_product_banner" style="background: #f0fdf4; border: 1px solid #bbf7d0; border-radius: 8px; padding: 10px 14px; margin-bottom: 14px;">
                        <div style="font-size: 13px; font-weight: 800; color: #0f172a;" id="fg_modal_product_label"></div>
                        <div style="font-size: 11.5px; color: #166534; margin-top: 2px;">
                            Company: <strong id="fg_modal_company_label"></strong> &nbsp;|&nbsp;
                            Pending Receivable: <strong id="fg_modal_pending_label"></strong>
                        </div>
                    </div>

                    <!-- Standalone Company dropdown (when clicking + Add Free Goods Amount) -->
                    <div class="form-group" id="fg_modal_company_select_wrap" style="display: none;">
                        <label><strong>Company / Principal:</strong></label>
                        {!! Form::select('company_id_select', ['' => 'General / All Companies'] + (is_array($companies_only ?? []) ? ($companies_only ?? []) : ($companies_only ?? collect())->toArray()), $company_id, ['class' => 'form-control', 'id' => 'fg_modal_company_select']) !!}
                    </div>

                    <div class="row">
                        <div class="col-md-6" id="fg_modal_qty_group">
                            <div class="form-group">
                                <label><strong id="fg_modal_qty_title">Returned Quantity (<span id="fg_modal_unit_label">Pcs</span>): *</strong></label>
                                <input type="number" step="0.01" min="0" name="returned_quantity" id="fg_modal_returned_qty" class="form-control">
                                <small class="text-muted" id="fg_modal_qty_help">This quantity will be added directly back to warehouse stock.</small>
                            </div>
                        </div>
                        <div class="col-md-6" id="fg_modal_amount_group" style="display: none;">
                            <div class="form-group">
                                <label style="color: #0e7490;"><strong>Reimbursement Amount (৳): *</strong></label>
                                <input type="number" step="0.01" min="0.01" name="settlement_amount" id="fg_modal_settlement_amount" class="form-control" placeholder="e.g. 5000.00">
                                <small style="color: #0e7490;">Added directly to Total Inventory Value (Stock Value by Purchase Price).</small>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label><strong>Warehouse Location: *</strong></label>
                                @php
                                    $loc_arr = is_array($locations_only) ? $locations_only : $locations_only->toArray();
                                    $default_loc_id = $location_id ?: array_key_first($loc_arr);
                                @endphp
                                {!! Form::select('location_id', $locations_only, $default_loc_id, ['class' => 'form-control', 'id' => 'fg_modal_location_id', 'required']) !!}
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label><strong>Settlement Date: *</strong></label>
                                <input type="date" name="settlement_date" id="fg_modal_settlement_date" class="form-control" value="{{ date('Y-m-d') }}" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label><strong>Company Challan / Ref No.:</strong></label>
                                <input type="text" name="reference_no" id="fg_modal_reference_no" class="form-control" placeholder="e.g. CHL-2026-001">
                            </div>
                        </div>
                    </div>

                    <div class="form-group" style="margin-bottom: 0;">
                        <label><strong>Notes:</strong></label>
                        <textarea name="notes" id="fg_modal_notes" class="form-control" rows="2" placeholder="Optional remarks (e.g. Month-end SMC saline free goods cash settlement)"></textarea>
                    </div>
                </div>

                <div class="modal-footer" style="background: #f8fafc;">
                    <button type="button" class="btn btn-default" data-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-success" id="fg_modal_submit_btn" style="font-weight: 700;">
                        <i class="fa fa-check"></i> Confirm Receipt &amp; Add to Stock
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@section('css')
<style>
@media print {
    @page { size: A4 landscape; margin: 10mm; }
    .main-header, .main-sidebar, .content-header, .no-print, .main-footer, .nav-tabs { display: none !important; }
    .print-only-header, .print-signatures { display: block !important; }
    .content-wrapper, .content { margin: 0 !important; padding: 0 !important; background: #fff !important; }
    .nav-tabs-custom { border: none !important; box-shadow: none !important; }
    #tab_product_summary { display: block !important; }
    table#fg_summary_table { width: 100% !important; border-collapse: collapse !important; font-size: 10px !important; }
    table#fg_summary_table th, table#fg_summary_table td { border: 1px solid #475569 !important; padding: 4px 6px !important; }
    table#fg_summary_table thead tr { background: #e2e8f0 !important; color: #0f172a !important; }
}
</style>
@endsection

@section('javascript')
<script type="text/javascript">
$(document).ready(function() {
    if (typeof dateRangeSettings !== 'undefined' && $('#fg_date_range').length) {
        var cfg = Object.assign({}, dateRangeSettings);
        @if(!empty($start_date) && !empty($end_date) && $preset !== 'all')
            cfg.startDate = moment("{{ $start_date }}", "YYYY-MM-DD");
            cfg.endDate = moment("{{ $end_date }}", "YYYY-MM-DD");
        @endif
        $('#fg_date_range').daterangepicker(cfg, function(start, end) {
            $('#fg_date_range').val(start.format(moment_date_format) + ' ~ ' + end.format(moment_date_format));
            $('#fg_start_date').val(start.format('YYYY-MM-DD'));
            $('#fg_end_date').val(end.format('YYYY-MM-DD'));
        });
    }

    var fgModalState = { isStandalone: false, unitDp: 0, pendingQty: 0, unitName: 'Pcs' };

    function syncFgModalMode() {
        var mode = $('input[name="settlement_type"]:checked').val() || 'product';
        if (mode === 'amount') {
            $('#fg_mode_product_lbl').css({ 'border-color': '#cbd5e1', 'background': '#f8fafc' });
            $('#fg_mode_amount_lbl').css({ 'border-color': '#0891b2', 'background': '#ecfeff' });
            $('#fg_modal_amount_group').show();
            $('#fg_modal_settlement_amount').prop('required', true);
            if (fgModalState.isStandalone) {
                $('#fg_modal_qty_group').hide();
                $('#fg_modal_returned_qty').prop('required', false).val(0);
            } else {
                $('#fg_modal_qty_group').show();
                $('#fg_modal_qty_title').text('Qty Covered by Amount (' + fgModalState.unitName + '):');
                $('#fg_modal_qty_help').text('Optional — deducts from pending claim without changing physical stock.');
                $('#fg_modal_returned_qty').prop('required', false).attr('min', '0');
                var curQty = parseFloat($('#fg_modal_returned_qty').val()) || 0;
                if (!$('#fg_modal_settlement_amount').val() && curQty > 0 && fgModalState.unitDp > 0) {
                    $('#fg_modal_settlement_amount').val((curQty * fgModalState.unitDp).toFixed(2));
                }
            }
            $('#fg_modal_submit_btn').removeClass('btn-success').addClass('btn-info')
                .html('<i class="fa fa-check"></i> Add Amount to Inventory Value');
        } else {
            $('#fg_mode_product_lbl').css({ 'border-color': '#16a34a', 'background': '#f0fdf4' });
            $('#fg_mode_amount_lbl').css({ 'border-color': '#cbd5e1', 'background': '#f8fafc' });
            $('#fg_modal_amount_group').hide();
            $('#fg_modal_settlement_amount').prop('required', false);
            $('#fg_modal_qty_group').show();
            $('#fg_modal_qty_title').text('Returned Quantity (' + fgModalState.unitName + '): *');
            $('#fg_modal_qty_help').text('This quantity will be added directly back to warehouse stock.');
            $('#fg_modal_returned_qty').prop('required', true).attr('min', '0.01');
            $('#fg_modal_submit_btn').removeClass('btn-info').addClass('btn-success')
                .html('<i class="fa fa-check"></i> Confirm Receipt &amp; Add to Stock');
        }
    }

    $(document).on('change', 'input[name="settlement_type"]', syncFgModalMode);

    $(document).on('input', '#fg_modal_returned_qty', function() {
        if ($('input[name="settlement_type"]:checked').val() === 'amount' && !fgModalState.isStandalone && fgModalState.unitDp > 0) {
            var q = parseFloat($(this).val()) || 0;
            $('#fg_modal_settlement_amount').val((q * fgModalState.unitDp).toFixed(2));
        }
    });

    $(document).on('change', '#fg_modal_company_select', function() {
        $('#fg_modal_company_id_hidden').val($(this).val());
    });

    // Top button: Standalone Company Free Goods Cash/Amount Reimbursement (+ Inventory Value)
    $(document).on('click', '#btn_add_free_amount', function() {
        fgModalState = { isStandalone: true, unitDp: 0, pendingQty: 0, unitName: 'Pcs' };
        $('#fg_modal_product_id').val('');
        $('#fg_modal_variation_id').val('');
        $('#fg_modal_company_id_hidden').val($('#fg_modal_company_select').val() || '');
        $('#fg_modal_product_banner').hide();
        $('#fg_modal_company_select_wrap').show();
        $('#fg_mode_product_lbl').hide();
        $('#fg_type_amount').prop('checked', true);
        $('#fg_modal_returned_qty').val(0).removeAttr('max');
        $('#fg_modal_settlement_amount').val('');
        $('#fg_modal_reference_no').val('');
        $('#fg_modal_notes').val('');
        syncFgModalMode();
        $('#receive_free_goods_modal').modal('show');
    });

    // Row button: Product-specific Free Goods Settlement (Product Return OR Cash Amount)
    $(document).on('click', '.btn-receive-free-goods', function() {
        var btn = $(this);
        var pending = parseFloat(btn.data('pending-qty')) || 0;
        var unit = btn.data('unit-name') || 'Pcs';
        var unitDp = parseFloat(btn.data('unit-dp')) || 0;

        fgModalState = { isStandalone: false, unitDp: unitDp, pendingQty: pending, unitName: unit };
        $('#fg_modal_product_id').val(btn.data('product-id'));
        $('#fg_modal_variation_id').val(btn.data('variation-id'));
        $('#fg_modal_company_id_hidden').val(btn.data('company-id') || '');
        $('#fg_modal_product_label').text(btn.data('product-name'));
        $('#fg_modal_company_label').text(btn.data('company-name') || 'General');
        $('#fg_modal_pending_label').text(pending.toFixed(2) + ' ' + unit + ' (DP: ৳' + (pending * unitDp).toFixed(2) + ')');
        $('#fg_modal_product_banner').show();
        $('#fg_modal_company_select_wrap').hide();
        $('#fg_mode_product_lbl').show();
        $('#fg_type_product').prop('checked', true);
        $('#fg_modal_returned_qty').val(pending).attr('max', pending);
        $('#fg_modal_settlement_amount').val((pending * unitDp).toFixed(2));
        $('#fg_modal_reference_no').val('');
        $('#fg_modal_notes').val('');
        syncFgModalMode();
        $('#receive_free_goods_modal').modal('show');
    });

    $('#receive_free_goods_form').on('submit', function(e) {
        e.preventDefault();
        var form = $(this);
        var submitBtn = $('#fg_modal_submit_btn');
        var origBtnHtml = submitBtn.html();
        submitBtn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Processing...');

        $.ajax({
            method: 'POST',
            url: form.attr('action'),
            data: form.serialize(),
            dataType: 'json',
            success: function(res) {
                if (res.success) {
                    toastr.success(res.msg);
                    $('#receive_free_goods_modal').modal('hide');
                    window.location.reload();
                } else {
                    toastr.error(res.msg || 'Failed to save settlement.');
                    submitBtn.prop('disabled', false).html(origBtnHtml);
                }
            },
            error: function(xhr) {
                var msg = (xhr.responseJSON && xhr.responseJSON.msg) ? xhr.responseJSON.msg : 'Something went wrong.';
                toastr.error(msg);
                submitBtn.prop('disabled', false).html(origBtnHtml);
            }
        });
    });

    $(document).on('click', '.btn-delete-fg-settlement', function() {
        var url = $(this).data('url');
        var stType = $(this).data('type') || 'product';
        var confirmText = (stType === 'amount')
            ? 'This Free Goods Amount will be removed from Total Inventory Value and any covered pending claim will be restored.'
            : 'The restocked quantity will be deducted back from warehouse stock and pending claim will be restored.';
        swal({
            title: 'Reverse this Company Settlement?',
            text: confirmText,
            icon: 'warning',
            buttons: true,
            dangerMode: true,
        }).then(function(willDelete) {
            if (!willDelete) return;
            $.ajax({
                method: 'DELETE',
                url: url,
                data: { _token: $('meta[name="csrf-token"]').attr('content') },
                dataType: 'json',
                success: function(res) {
                    if (res.success) {
                        toastr.success(res.msg);
                        window.location.reload();
                    } else {
                        toastr.error(res.msg || 'Unable to reverse.');
                    }
                },
                error: function(xhr) {
                    var msg = (xhr.responseJSON && xhr.responseJSON.msg) ? xhr.responseJSON.msg : 'Something went wrong.';
                    toastr.error(msg);
                }
            });
        });
    });
});
</script>
@endsection
