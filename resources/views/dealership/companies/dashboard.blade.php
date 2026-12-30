@extends('layouts.app')
@section('title', $company->name . ' - ' . __('dealership.company_statement'))

@section('content')
<section class="content-header no-print">
    <div class="row">
        <div class="col-md-8">
            <h1 class="tw-text-xl md:tw-text-3xl tw-font-bold tw-text-black" style="margin-top: 0;">
                {{ $company->name }}
                <span class="label label-primary" style="font-size: 13px; vertical-align: middle;">{{ $company->code ?? 'COMP' }}</span>
                <small class="tw-text-sm md:tw-text-base tw-text-gray-700 tw-font-semibold block" style="margin-top: 4px;">
                    Company Statement, Real-Time Stock Valuation & Dealership Analytics
                </small>
            </h1>
        </div>
        <div class="col-md-5 text-right">
            <a href="{{ action([\App\Http\Controllers\ReportController::class, 'getproductSellReport'], ['company_id' => $company->id]) }}" class="btn btn-sm btn-success" style="font-weight: 700;">
                <i class="fa fa-chart-line"></i> Product Sell Report
            </a>
            <a href="{{ action([\App\Http\Controllers\DealershipController::class, 'reportCompanyStock'], ['company_id' => $company->id]) }}" class="btn btn-sm btn-info">
                <i class="fa fa-boxes"></i> Stock Report
            </a>
            <a href="{{ action([\App\Http\Controllers\DealershipController::class, 'priceManagerIndex'], ['company_id' => $company->id]) }}" class="btn btn-sm btn-warning">
                <i class="fa fa-tags"></i> Price Manager
            </a>
            <a href="{{ action([\App\Http\Controllers\DealershipController::class, 'companiesIndex']) }}" class="btn btn-sm btn-default">
                <i class="fa fa-arrow-left"></i> All Companies
            </a>
        </div>
    </div>
</section>

<section class="content">
    <!-- ==================== 1. TOP STATS BAR ==================== -->
    <div class="row">
        <!-- Stock Valuation (Trade Price) -->
        <div class="col-lg-3 col-md-6 col-sm-6 col-xs-12">
            <div class="info-box bg-green">
                <span class="info-box-icon"><i class="fa fa-warehouse"></i></span>
                <div class="info-box-content">
                    <span class="info-box-text">Current Stock Value (TP)</span>
                    <span class="info-box-number"><span class="display_currency" data-currency_symbol="true">{{ $stock_valuation_tp }}</span></span>
                    <span class="progress-description text-white" style="font-size: 11px;">
                        {{ number_format($total_stock_units, 2) }} total units in stock
                    </span>
                </div>
            </div>
        </div>

        <!-- Stock Valuation (Cost / DP) -->
        <div class="col-lg-3 col-md-6 col-sm-6 col-xs-12">
            <div class="info-box bg-blue">
                <span class="info-box-icon"><i class="fa fa-money-check-alt"></i></span>
                <div class="info-box-content">
                    <span class="info-box-text">Stock Valuation at DP (Cost)</span>
                    <span class="info-box-number"><span class="display_currency" data-currency_symbol="true">{{ $stock_valuation_dp }}</span></span>
                    <span class="progress-description text-white" style="font-size: 11px;">
                        Dealer purchase cost valuation
                    </span>
                </div>
            </div>
        </div>

        <!-- Total Sales Revenue -->
        <div class="col-lg-3 col-md-6 col-sm-6 col-xs-12">
            <div class="info-box bg-aqua">
                <span class="info-box-icon"><i class="fa fa-shopping-cart"></i></span>
                <div class="info-box-content">
                    <span class="info-box-text">Total Company Sales</span>
                    <span class="info-box-number"><span class="display_currency" data-currency_symbol="true">{{ $total_sales }}</span></span>
                    <span class="progress-description text-white" style="font-size: 11px;">
                        Collected: ৳ {{ number_format($total_collected, 2) }}
                    </span>
                </div>
            </div>
        </div>

        <!-- Outstanding Customer Due -->
        <div class="col-lg-3 col-md-6 col-sm-6 col-xs-12">
            <div class="info-box {{ $total_due > 0 ? 'bg-red' : 'bg-green' }}">
                <span class="info-box-icon"><i class="fa fa-clock"></i></span>
                <div class="info-box-content">
                    <span class="info-box-text">Outstanding Due</span>
                    <span class="info-box-number"><span class="display_currency" data-currency_symbol="true">{{ $total_due }}</span></span>
                    <span class="progress-description text-white" style="font-size: 11px;">
                        Uncollected receivables
                    </span>
                </div>
            </div>
        </div>
    </div>

    <!-- ==================== 2. PROFILE & PARAMETERS ==================== -->
    <div class="row">
        <div class="col-md-12">
            <div class="box box-solid" style="border-top: 3px solid #3c8dbc;">
                <div class="box-header with-border">
                    <h3 class="box-title"><i class="fa fa-building text-primary"></i> Company Profile & Dealership Parameters</h3>
                </div>
                <div class="box-body">
                    <div class="row">
                        <div class="col-md-3 col-sm-6">
                            <p><strong>Company Code:</strong> <span class="label label-info">{{ $company->code ?? 'N/A' }}</span></p>
                            <p><strong>Linked Supplier:</strong> {{ $company->supplier ? $company->supplier->name : 'None' }}</p>
                        </div>
                        <div class="col-md-3 col-sm-6">
                            <p><strong>Contact Person:</strong> {{ $company->contact_person ?? 'N/A' }}</p>
                            <p><strong>Mobile:</strong> {{ $company->mobile ?? 'N/A' }}</p>
                        </div>
                        <div class="col-md-3 col-sm-6">
                            <p><strong>Default Commission:</strong> <span class="badge bg-purple">{{ $company->default_commission_percent }}%</span></p>
                            <p><strong>Credit Limit:</strong> <span class="display_currency" data-currency_symbol="true">{{ $company->credit_limit }}</span></p>
                        </div>
                        <div class="col-md-3 col-sm-6">
                            <p><strong>Active Products:</strong> <span class="badge bg-green">{{ $total_products }} Items</span></p>
                            <p><strong>Settled Claims:</strong> <span class="display_currency" data-currency_symbol="true">{{ $settled_claims }}</span></p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- ==================== 3. DETAILED ANALYTICAL TABS ==================== -->
    <div class="row">
        <div class="col-md-12">
            <div class="nav-tabs-custom">
                <ul class="nav nav-tabs">
                    <li class="active"><a href="#tab_stock" data-toggle="tab"><i class="fa fa-boxes text-primary"></i> Current Stock Valuation ({{ $stock_query->count() }})</a></li>
                    <li><a href="#tab_top_products" data-toggle="tab"><i class="fa fa-fire text-danger"></i> Fast Moving Products ({{ $top_products->count() }})</a></li>
                    <li><a href="#tab_customer_dues" data-toggle="tab"><i class="fa fa-users text-warning"></i> Customer Due Ledger ({{ count($customer_dues) }})</a></li>
                    <li><a href="#tab_dsr" data-toggle="tab"><i class="fa fa-user-tie text-success"></i> DSR Sales Contribution ({{ count($dsr_breakdown) }})</a></li>
                    <li><a href="#tab_invoices" data-toggle="tab"><i class="fa fa-file-invoice text-info"></i> Recent Sales Invoices ({{ $recent_invoices->count() }})</a></li>
                </ul>

                <div class="tab-content" style="padding: 16px;">
                    <!-- TAB 1: Current Stock Valuation -->
                    <div class="tab-pane active" id="tab_stock">
                        <div class="table-responsive">
                            <table class="table table-bordered table-striped" id="company_stock_table" style="width: 100%;">
                                <thead>
                                    <tr class="bg-gray">
                                        <th>Product Name</th>
                                        <th>SKU</th>
                                        <th>Category</th>
                                        <th>Current Stock</th>
                                        <th class="text-right">DP (Cost)</th>
                                        <th class="text-right">TP (Trade)</th>
                                        <th class="text-right">MRP</th>
                                        <th class="text-right">Stock Value (DP)</th>
                                        <th class="text-right">Stock Value (TP)</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($stock_query as $item)
                                        @php
                                            $item_dp_val = $item->current_stock * $item->dp;
                                            $item_tp_val = $item->current_stock * $item->tp;
                                        @endphp
                                        <tr>
                                            <td><strong>{{ $item->product_name }}</strong></td>
                                            <td><code>{{ $item->sku }}</code></td>
                                            <td><span class="label label-default">{{ $item->category_name ?? 'General' }}</span></td>
                                            <td class="{{ $item->current_stock <= 0 ? 'text-red font-bold' : 'text-bold' }}">
                                                {{ number_format($item->current_stock, 2) }} {{ $item->unit_name }}
                                            </td>
                                            <td class="text-right"><span class="display_currency" data-currency_symbol="true">{{ $item->dp }}</span></td>
                                            <td class="text-right"><span class="display_currency" data-currency_symbol="true">{{ $item->tp }}</span></td>
                                            <td class="text-right"><span class="display_currency" data-currency_symbol="true">{{ $item->mrp }}</span></td>
                                            <td class="text-right text-blue font-bold"><span class="display_currency" data-currency_symbol="true">{{ $item_dp_val }}</span></td>
                                            <td class="text-right text-green font-bold"><span class="display_currency" data-currency_symbol="true">{{ $item_tp_val }}</span></td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="9" class="text-center text-muted">No products registered under this company.</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                                <tfoot>
                                    <tr class="bg-gray font-bold">
                                        <td colspan="7" class="text-right">Total Valuation:</td>
                                        <td class="text-right text-blue"><span class="display_currency" data-currency_symbol="true">{{ $stock_valuation_dp }}</span></td>
                                        <td class="text-right text-green"><span class="display_currency" data-currency_symbol="true">{{ $stock_valuation_tp }}</span></td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    </div>

                    <!-- TAB 2: Top Products -->
                    <div class="tab-pane" id="tab_top_products">
                        <div class="table-responsive">
                            <table class="table table-bordered table-striped" style="width: 100%;">
                                <thead>
                                    <tr class="bg-gray">
                                        <th>Product Name</th>
                                        <th>SKU</th>
                                        <th class="text-right">Quantity Sold</th>
                                        <th class="text-right">Total Revenue (৳)</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($top_products as $tp)
                                        <tr>
                                            <td><strong>{{ $tp->name }}</strong></td>
                                            <td><code>{{ $tp->sku }}</code></td>
                                            <td class="text-right font-bold text-blue">{{ number_format($tp->total_qty, 2) }}</td>
                                            <td class="text-right font-bold text-green"><span class="display_currency" data-currency_symbol="true">{{ $tp->total_amount }}</span></td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="4" class="text-center text-muted">No sales recorded yet.</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- TAB 3: Customer Dues -->
                    <div class="tab-pane" id="tab_customer_dues">
                        <div class="table-responsive">
                            <table class="table table-bordered table-striped" style="width: 100%;">
                                <thead>
                                    <tr class="bg-gray">
                                        <th>Customer / Retailer</th>
                                        <th>Mobile</th>
                                        <th class="text-center">Invoices</th>
                                        <th class="text-right">Total Sales</th>
                                        <th class="text-right">Total Paid</th>
                                        <th class="text-right">Outstanding Due</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($customer_dues as $cd)
                                        <tr>
                                            <td><strong>{{ $cd['customer_name'] }}</strong></td>
                                            <td>{{ $cd['mobile'] }}</td>
                                            <td class="text-center"><span class="badge bg-blue">{{ $cd['invoices_count'] }}</span></td>
                                            <td class="text-right font-bold"><span class="display_currency" data-currency_symbol="true">{{ $cd['total_sales'] }}</span></td>
                                            <td class="text-right font-bold text-green"><span class="display_currency" data-currency_symbol="true">{{ $cd['total_paid'] }}</span></td>
                                            <td class="text-right font-bold {{ $cd['total_due'] > 0 ? 'text-red' : 'text-green' }}">
                                                <span class="display_currency" data-currency_symbol="true">{{ $cd['total_due'] }}</span>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="6" class="text-center text-muted">No customer transactions for this company.</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- TAB 4: DSR Breakdown -->
                    <div class="tab-pane" id="tab_dsr">
                        <div class="table-responsive">
                            <table class="table table-bordered table-striped" style="width: 100%;">
                                <thead>
                                    <tr class="bg-gray">
                                        <th>DSR Sales Representative</th>
                                        <th class="text-center">Invoices Delivered</th>
                                        <th class="text-right">Total Sales Value</th>
                                        <th class="text-right">Total Collected</th>
                                        <th class="text-right">Outstanding Due</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($dsr_breakdown as $dsr)
                                        <tr>
                                            <td><strong>{{ $dsr['dsr_name'] }}</strong></td>
                                            <td class="text-center"><span class="badge bg-aqua">{{ $dsr['invoices_count'] }}</span></td>
                                            <td class="text-right font-bold"><span class="display_currency" data-currency_symbol="true">{{ $dsr['total_sales'] }}</span></td>
                                            <td class="text-right font-bold text-green"><span class="display_currency" data-currency_symbol="true">{{ $dsr['total_collected'] }}</span></td>
                                            <td class="text-right font-bold {{ $dsr['total_due'] > 0 ? 'text-red' : 'text-green' }}">
                                                <span class="display_currency" data-currency_symbol="true">{{ $dsr['total_due'] }}</span>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="5" class="text-center text-muted">No DSR sales logged yet.</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- TAB 5: Recent Invoices -->
                    <div class="tab-pane" id="tab_invoices">
                        <div class="table-responsive">
                            <table class="table table-bordered table-striped" style="width: 100%;">
                                <thead>
                                    <tr class="bg-gray">
                                        <th>Invoice No</th>
                                        <th>Date</th>
                                        <th>Customer</th>
                                        <th>DSR Rep</th>
                                        <th class="text-right">Invoice Amount</th>
                                        <th class="text-center">Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($recent_invoices as $inv)
                                        <tr>
                                            <td><code>{{ $inv->invoice_no }}</code></td>
                                            <td>{{ @format_datetime($inv->transaction_date) }}</td>
                                            <td><strong>{{ $inv->contact ? $inv->contact->name : 'Walk-In' }}</strong></td>
                                            <td>{{ $inv->sale_commission_agent ? $inv->sale_commission_agent->first_name : 'Direct' }}</td>
                                            <td class="text-right font-bold"><span class="display_currency" data-currency_symbol="true">{{ $inv->final_total }}</span></td>
                                            <td class="text-center">
                                                @if($inv->payment_status == 'paid')
                                                    <span class="label bg-green">PAID</span>
                                                @elseif($inv->payment_status == 'partial')
                                                    <span class="label bg-yellow">PARTIAL</span>
                                                @else
                                                    <span class="label bg-red">DUE</span>
                                                @endif
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="6" class="text-center text-muted">No recent invoices found.</td>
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
</section>
@endsection
