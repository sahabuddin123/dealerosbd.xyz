@php
    $currency_symbol = session('currency')['symbol'] ?? '৳';
    $business_name = !empty($receipt_details->display_name) ? $receipt_details->display_name : (!empty($receipt_details->business_name) ? $receipt_details->business_name : 'Dealer OS');
    $location_name = !empty($receipt_details->location_name) ? $receipt_details->location_name : (!empty($receipt_details->branch_name) ? $receipt_details->branch_name : 'Main Branch');
    $business_address = !empty($receipt_details->address) ? $receipt_details->address : 'BD, Noakhali 3813, Bangladesh';
    $business_mobile = !empty($receipt_details->business_mobile) ? $receipt_details->business_mobile : (!empty($receipt_details->contact_mobile) ? $receipt_details->contact_mobile : (!empty($receipt_details->mobile) ? $receipt_details->mobile : '01812345678'));
    $business_email = !empty($receipt_details->business_email) ? $receipt_details->business_email : (!empty($receipt_details->email) ? $receipt_details->email : 'dealer@store.com');

    $invoice_no = !empty($receipt_details->invoice_no) ? $receipt_details->invoice_no : 'INV-0001';
    $invoice_date = !empty($receipt_details->invoice_date) ? $receipt_details->invoice_date : date('F d, Y');
    $invoice_time = !empty($receipt_details->invoice_time_formatted) ? $receipt_details->invoice_time_formatted : (!empty($receipt_details->invoice_time) ? $receipt_details->invoice_time : date('h:i A'));
    $payment_status = !empty($receipt_details->payment_status) ? $receipt_details->payment_status : 'paid';

    $customer_name = !empty($receipt_details->customer_name) ? $receipt_details->customer_name : 'Walk-In Customer';
    $customer_mobile = !empty($receipt_details->customer_mobile) ? $receipt_details->customer_mobile : (!empty($receipt_details->contact_mobile) ? $receipt_details->contact_mobile : '—');
    $customer_address = !empty($receipt_details->customer_address) ? $receipt_details->customer_address : (!empty($receipt_details->client_id) ? $receipt_details->client_id : '—');
    $customer_due = (float) str_replace(',', '', $receipt_details->customer_due ?? ($receipt_details->all_due ?? 0));

    $sales_person = !empty($receipt_details->sales_person) ? $receipt_details->sales_person : (!empty($receipt_details->prepared_by_name) ? $receipt_details->prepared_by_name : 'Sales Representative');
    $dsr_id = !empty($receipt_details->dsr_id) ? $receipt_details->dsr_id : 'DSR-001';
    $company_name = !empty($receipt_details->company_name) ? $receipt_details->company_name : 'SMC PHARMA';
    $price_level = !empty($receipt_details->price_level) ? $receipt_details->price_level : 'TP (Trade Price)';

    $total_qty = 0;
    $total_sold_qty = 0;
    $total_ret_qty = 0;
    $gross_subtotal = 0;

    if (!empty($receipt_details->lines)) {
        foreach ($receipt_details->lines as $l) {
            $q = (float) str_replace(',', '', $l['quantity_uf'] ?? ($l['quantity'] ?? 0));
            $rq = (float) str_replace(',', '', $l['quantity_returned'] ?? 0);
            $sq = (float) str_replace(',', '', $l['sold_quantity_uf'] ?? ($l['sold_quantity'] ?? ($q - $rq)));
            $u_pr = (float) str_replace(',', '', $l['unit_price_inc_tax_uf'] ?? ($l['unit_price_uf'] ?? ($l['unit_price'] ?? 0)));
            $lt = (float) str_replace(',', '', $l['line_total_uf'] ?? ($l['line_total'] ?? 0));

            if ($u_pr == 0 && $sq > 0 && $lt > 0) {
                $u_pr = $lt / $sq;
            }

            // Line total is always Sold Qty * Unit Price
            $line_total_calc = ($u_pr > 0 && $sq >= 0) ? ($sq * $u_pr) : $lt;

            $total_qty += $q;
            $total_ret_qty += $rq;
            $total_sold_qty += $sq;
            $gross_subtotal += $line_total_calc;
        }
    }

    if (isset($receipt_details->gross_product_subtotal_raw) && $receipt_details->gross_product_subtotal_raw > 0) {
        $gross_subtotal = (float) $receipt_details->gross_product_subtotal_raw;
    }

    $shipping = (float) str_replace(',', '', $receipt_details->shipping_charges_raw ?? ($receipt_details->shipping_charges ?? 0));
    $tax = (float) str_replace(',', '', $receipt_details->tax_amount_raw ?? ($receipt_details->tax ?? 0));
    $subtotal = $gross_subtotal + $shipping + $tax;

    $dealer_disc = (float) str_replace(',', '', $receipt_details->dealer_discount_amount_raw ?? ($receipt_details->dealer_discount_amount ?? 0));
    $co_disc = (float) str_replace(',', '', $receipt_details->company_discount_amount_raw ?? ($receipt_details->company_discount_amount ?? 0));
    $damage_amt = (float) str_replace(',', '', $receipt_details->products_damage_amount_raw ?? ($receipt_details->products_damage_amount ?? 0));

    $final_payable = (float) str_replace(',', '', $receipt_details->total_payable_raw ?? ($receipt_details->total_unformatted ?? ($receipt_details->total ?? 0)));
    if ($final_payable == 0 && $gross_subtotal > 0) {
        $final_payable = max(0, $subtotal - $dealer_disc - $co_disc - $damage_amt);
    }

    $total_paid = (float) str_replace(',', '', $receipt_details->paid_amount_raw ?? ($receipt_details->total_paid ?? 0));
    $due_amount = max(0, $final_payable - $total_paid);

    $prepared_by_name = !empty($receipt_details->prepared_by_name) ? $receipt_details->prepared_by_name : $sales_person;
@endphp

<style>
    @media print {
        @page {
            size: A4 portrait;
            margin: 10mm 12mm 12mm 12mm;
        }
        body {
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
            background: #ffffff !important;
            color: #0f172a !important;
            font-size: 11px !important;
        }
        .dealer-invoice-wrapper {
            width: 100% !important;
            max-width: 100% !important;
            margin: 0 !important;
            padding: 0 !important;
            box-shadow: none !important;
            border: none !important;
        }
        .no-print {
            display: none !important;
        }
        table {
            page-break-inside: auto;
        }
        tr {
            page-break-inside: avoid;
            page-break-after: auto;
        }
        thead {
            display: table-header-group;
        }
        tfoot {
            display: table-footer-group;
        }
    }

    .dealer-invoice-wrapper {
        font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
        color: #1e293b;
        background: #ffffff;
        font-size: 11.5px;
        line-height: 1.4;
        max-width: 820px;
        margin: 0 auto;
        padding: 24px;
        box-sizing: border-box;
    }

    /* 1. Header Grid */
    .dealer-header-grid {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        gap: 20px;
        margin-bottom: 16px;
    }

    .dealer-brand-col {
        flex: 1;
    }

    .dealer-logo-wrap {
        display: flex;
        align-items: center;
        gap: 8px;
        margin-bottom: 6px;
    }

    .dealer-brand-name {
        font-size: 22px;
        font-weight: 800;
        color: #0e2a5c;
        letter-spacing: -0.5px;
        margin: 0;
        line-height: 1.1;
    }

    .dealer-brand-details {
        font-size: 11.5px;
        color: #475569;
        line-height: 1.45;
    }

    .dealer-brand-details div {
        margin-bottom: 2px;
    }

    .dealer-brand-details i {
        color: #2563eb;
        width: 14px;
        text-align: center;
        margin-right: 4px;
    }

    /* Invoice Info Box (Navy Card) */
    .dealer-info-card {
        background: #0e2a5c;
        color: #ffffff;
        border-radius: 8px;
        padding: 12px 16px;
        min-width: 260px;
        box-shadow: 0 2px 6px rgba(14, 42, 92, 0.15);
    }

    .dealer-info-card-title {
        font-size: 11px;
        font-weight: 800;
        letter-spacing: 1.5px;
        color: #93c5fd;
        text-transform: uppercase;
        margin-bottom: 8px;
        border-bottom: 1px solid rgba(255, 255, 255, 0.15);
        padding-bottom: 4px;
    }

    .dealer-info-row {
        display: flex;
        justify-content: space-between;
        align-items: center;
        font-size: 11.5px;
        margin-bottom: 4px;
    }

    .dealer-info-row:last-child {
        margin-bottom: 0;
    }

    .dealer-info-label {
        color: #cbd5e1;
        font-weight: 500;
    }

    .dealer-info-val {
        color: #ffffff;
        font-weight: 700;
    }

    .dealer-status-badge {
        display: inline-block;
        padding: 2px 8px;
        border-radius: 4px;
        font-size: 10px;
        font-weight: 800;
        letter-spacing: 0.5px;
        text-transform: uppercase;
        background: #16a34a;
        color: #ffffff;
    }

    .dealer-status-badge.status-due {
        background: #dc2626;
    }

    .dealer-status-badge.status-partial {
        background: #d97706;
    }

    /* Document Title Banner */
    .dealer-doc-title-wrap {
        text-align: center;
        margin: 12px 0 16px 0;
        position: relative;
    }

    .dealer-doc-title-wrap::before {
        content: "";
        position: absolute;
        top: 50%;
        left: 0;
        right: 0;
        height: 1px;
        background: #e2e8f0;
        z-index: 1;
    }

    .dealer-doc-title {
        display: inline-block;
        position: relative;
        z-index: 2;
        background: #ffffff;
        padding: 0 16px;
        font-size: 16px;
        font-weight: 900;
        color: #0e2a5c;
        letter-spacing: 2px;
        text-transform: uppercase;
    }

    /* 2. Customer & Sales Grid */
    .dealer-meta-grid {
        display: flex;
        gap: 16px;
        margin-bottom: 16px;
    }

    .dealer-meta-box {
        flex: 1;
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 6px;
        padding: 10px 14px;
    }

    .dealer-meta-header {
        font-size: 11px;
        font-weight: 800;
        color: #0e2a5c;
        text-transform: uppercase;
        letter-spacing: 0.8px;
        margin-bottom: 6px;
        border-bottom: 1px solid #e2e8f0;
        padding-bottom: 4px;
    }

    .dealer-meta-row {
        display: flex;
        justify-content: space-between;
        font-size: 11.5px;
        margin-bottom: 3px;
    }

    .dealer-meta-row:last-child {
        margin-bottom: 0;
    }

    .dealer-meta-label {
        color: #64748b;
        font-weight: 600;
    }

    .dealer-meta-val {
        color: #0f172a;
        font-weight: 700;
        text-align: right;
    }

    /* 3. Product Table */
    .dealer-table {
        width: 100%;
        border-collapse: collapse;
        margin-bottom: 16px;
        font-size: 11.5px;
    }

    .dealer-table thead tr {
        background: #0e2a5c;
        color: #ffffff;
    }

    .dealer-table thead th {
        padding: 8px 6px;
        font-weight: 700;
        font-size: 10.5px;
        letter-spacing: 0.3px;
        border: 1px solid #0e2a5c;
        text-transform: uppercase;
    }

    .dealer-table tbody tr {
        border-bottom: 1px solid #e2e8f0;
    }

    .dealer-table tbody tr:nth-child(even) {
        background: #f8fafc;
    }

    .dealer-table tbody td {
        padding: 7px 6px;
        border-left: 1px solid #e2e8f0;
        border-right: 1px solid #e2e8f0;
        vertical-align: middle;
    }

    .dealer-product-title {
        font-weight: 700;
        color: #0f172a;
        line-height: 1.25;
    }

    .dealer-product-sku {
        font-size: 10px;
        color: #64748b;
        font-weight: 600;
        margin-top: 2px;
    }

    .dealer-pack-sub {
        font-size: 10px;
        color: #64748b;
    }

    .qty-return {
        color: #dc2626;
        font-weight: 700;
    }

    .qty-sold {
        color: #16a34a;
        font-weight: 800;
    }

    .dealer-table-total-row {
        background: #f1f5f9 !important;
        font-weight: 800;
        color: #0f172a;
        border-top: 2px solid #cbd5e1 !important;
        border-bottom: 2px solid #cbd5e1 !important;
    }

    .dealer-table-total-row td {
        padding: 8px 6px;
    }

    /* 4. Bottom Grid (Left: Summaries, Right: Order Summary) */
    .dealer-bottom-grid {
        display: flex;
        gap: 16px;
        align-items: flex-start;
        margin-bottom: 20px;
    }

    .dealer-bottom-left {
        flex: 1;
        display: flex;
        flex-direction: column;
        gap: 12px;
    }

    .dealer-bottom-right {
        flex: 1;
    }

    .dealer-summary-box {
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 6px;
        overflow: hidden;
    }

    .dealer-summary-header {
        background: #e2e8f0;
        color: #0e2a5c;
        font-size: 11px;
        font-weight: 800;
        letter-spacing: 0.8px;
        text-transform: uppercase;
        padding: 6px 12px;
    }

    .dealer-summary-body {
        padding: 8px 12px;
    }

    .dealer-summary-table {
        width: 100%;
        font-size: 11.5px;
        border-collapse: collapse;
    }

    .dealer-summary-table td {
        padding: 3.5px 0;
    }

    .dealer-divider-dashed {
        height: 1px;
        border-top: 1px dashed #cbd5e1;
        margin: 5px 0;
    }

    .deduction-label {
        color: #475569;
    }

    .deduction-active {
        color: #dc2626;
        font-weight: 700;
    }

    .deduction-zero {
        color: #64748b;
    }

    /* Total Payable Navy Banner */
    .dealer-payable-banner {
        background: #0e2a5c;
        color: #ffffff;
        padding: 10px 14px;
        display: flex;
        justify-content: space-between;
        align-items: center;
        border-radius: 4px;
        margin: 8px 0 6px 0;
    }

    .dealer-payable-title {
        font-size: 12.5px;
        font-weight: 900;
        letter-spacing: 0.8px;
        text-transform: uppercase;
    }

    .dealer-payable-val {
        font-size: 18px;
        font-weight: 900;
        letter-spacing: -0.3px;
    }

    .paid-highlight {
        color: #16a34a;
        font-weight: 800;
    }

    .due-highlight {
        color: #dc2626;
        font-weight: 800;
    }

    /* 5. Footer Section */
    .dealer-footer-grid {
        display: flex;
        justify-content: space-between;
        align-items: flex-end;
        border-top: 1px solid #e2e8f0;
        padding-top: 18px;
        margin-top: 12px;
        font-size: 11px;
    }

    .dealer-footer-col {
        flex: 1;
    }

    .dealer-footer-left {
        text-align: left;
    }

    .dealer-footer-center {
        text-align: center;
        color: #64748b;
        line-height: 1.35;
    }

    .dealer-footer-right {
        text-align: right;
    }

    .signature-line-box {
        display: inline-block;
        min-width: 150px;
    }

    .signature-line {
        border-top: 1px solid #94a3b8;
        margin-top: 36px;
        margin-bottom: 4px;
    }

    .signature-label {
        font-size: 10.5px;
        font-weight: 700;
        color: #475569;
        text-transform: uppercase;
    }

    .signature-name {
        font-size: 11px;
        font-weight: 600;
        color: #0f172a;
    }

    .barcode-wrap {
        margin-top: 4px;
    }

    .text-right {
        text-align: right;
    }

    .text-center {
        text-align: center;
    }
</style>

<div class="dealer-invoice-wrapper">
    <!-- ==================== 1. HEADER ==================== -->
    <div class="dealer-header-grid">
        <!-- Left: Dealer / Store Identity -->
        <div class="dealer-brand-col">
            <div class="dealer-logo-wrap">
                <span class="dealer-brand-name">{{ $business_name }}</span>
            </div>
            <div class="dealer-brand-details">
                <div><strong>Branch:</strong> {{ $location_name }}</div>
                <div><i class="fa fa-map-marker-alt"></i> {{ $business_address }}</div>
                <div><i class="fa fa-phone"></i> {{ $business_mobile }}</div>
                <div><i class="fa fa-envelope"></i> {{ $business_email }}</div>
            </div>
        </div>

        <!-- Right: Invoice Metadata Navy Card -->
        <div class="dealer-info-card">
            <div class="dealer-info-card-title">INVOICE</div>
            <div class="dealer-info-row">
                <span class="dealer-info-label">Invoice No. :</span>
                <span class="dealer-info-val">{{ $invoice_no }}</span>
            </div>
            <div class="dealer-info-row">
                <span class="dealer-info-label">Invoice Date :</span>
                <span class="dealer-info-val">{{ $invoice_date }}</span>
            </div>
            <div class="dealer-info-row">
                <span class="dealer-info-label">Invoice Time :</span>
                <span class="dealer-info-val">{{ $invoice_time }}</span>
            </div>
            <div class="dealer-info-row" style="margin-top: 4px;">
                <span class="dealer-info-label">Status :</span>
                <span>
                    @if(strtolower($payment_status) == 'paid')
                        <span class="dealer-status-badge">PAID</span>
                    @elseif(strtolower($payment_status) == 'partial')
                        <span class="dealer-status-badge status-partial">PARTIAL</span>
                    @else
                        <span class="dealer-status-badge status-due">DUE</span>
                    @endif
                </span>
            </div>
        </div>
    </div>

    <!-- Centered Document Title -->
    <div class="dealer-doc-title-wrap">
        <span class="dealer-doc-title">INVOICE</span>
    </div>

    <!-- ==================== 2. CUSTOMER & SALES INFORMATION ==================== -->
    <div class="dealer-meta-grid">
        <!-- Left: BILL TO -->
        <div class="dealer-meta-box">
            <div class="dealer-meta-header">BILL TO</div>
            <div class="dealer-meta-row">
                <span class="dealer-meta-label">Customer Name:</span>
                <span class="dealer-meta-val">{{ $customer_name }}</span>
            </div>
            <div class="dealer-meta-row">
                <span class="dealer-meta-label">Mobile:</span>
                <span class="dealer-meta-val">{{ $customer_mobile }}</span>
            </div>
            <div class="dealer-meta-row">
                <span class="dealer-meta-label">Address:</span>
                <span class="dealer-meta-val">{{ $customer_address }}</span>
            </div>
            <div class="dealer-meta-row">
                <span class="dealer-meta-label">Customer Due:</span>
                <span class="dealer-meta-val" style="color: {{ $customer_due > 0 ? '#dc2626' : '#059669' }}; font-weight: 800;">
                    {{ $currency_symbol }} {{ number_format($customer_due, 2) }}
                </span>
            </div>
        </div>

        <!-- Right: SALES INFORMATION -->
        <div class="dealer-meta-box">
            <div class="dealer-meta-header">SALES INFORMATION</div>
            <div class="dealer-meta-row">
                <span class="dealer-meta-label">Sales Person:</span>
                <span class="dealer-meta-val">{{ $sales_person }}</span>
            </div>
            <div class="dealer-meta-row">
                <span class="dealer-meta-label">DSR ID:</span>
                <span class="dealer-meta-val">{{ $dsr_id }}</span>
            </div>
            <div class="dealer-meta-row">
                <span class="dealer-meta-label">Company:</span>
                <span class="dealer-meta-val">{{ $company_name }}</span>
            </div>
            <div class="dealer-meta-row">
                <span class="dealer-meta-label">Price Level:</span>
                <span class="dealer-meta-val">{{ $price_level }}</span>
            </div>
        </div>
    </div>

    <!-- ==================== 3. PRODUCT TABLE ==================== -->
    <table class="dealer-table">
        <thead>
            <tr>
                <th style="width: 5%; text-align: center;">SL</th>
                <th style="width: 33%; text-align: left;">PRODUCT / SKU / UNIT</th>
                <th style="width: 14%; text-align: center;">BATCH / PACK</th>
                <th style="width: 8%; text-align: right;">QTY</th>
                <th style="width: 9%; text-align: right;">RETURN QTY</th>
                <th style="width: 8%; text-align: right;">SOLD QTY</th>
                <th style="width: 11%; text-align: right;">UNIT PRICE ({{ $currency_symbol }})</th>
                <th style="width: 12%; text-align: right;">LINE TOTAL ({{ $currency_symbol }})</th>
            </tr>
        </thead>
        <tbody>
            @if(!empty($receipt_details->lines))
                @foreach($receipt_details->lines as $index => $line)
                    @php
                        $qty_num = (float) str_replace(',', '', $line['quantity_uf'] ?? ($line['quantity'] ?? 0));
                        $ret_num = (float) str_replace(',', '', $line['quantity_returned'] ?? 0);
                        $sold_num = (float) str_replace(',', '', $line['sold_quantity_uf'] ?? ($line['sold_quantity'] ?? ($qty_num - $ret_num)));
                        $unit_pr = (float) str_replace(',', '', $line['unit_price_inc_tax_uf'] ?? ($line['unit_price_inc_tax'] ?? ($line['unit_price'] ?? 0)));
                        $line_tot = (float) str_replace(',', '', $line['line_total_uf'] ?? ($line['line_total'] ?? ($sold_num * $unit_pr)));

                        if ($unit_pr == 0 && $sold_num > 0 && $line_tot > 0) {
                            $unit_pr = $line_tot / $sold_num;
                        }

                        // Exact specification: Line Total = Sold Qty * Unit Price
                        $line_total_exact = ($unit_pr > 0 && $sold_num >= 0) ? ($sold_num * $unit_pr) : $line_tot;

                        $pack_info = !empty($line['units']) ? $line['units'] : 'Pcs';
                        $base_pack = !empty($line['base_unit_multiplier']) && $line['base_unit_multiplier'] > 1 ? '(' . number_format($line['base_unit_multiplier'], 0) . ' ' . ($line['base_unit_name'] ?? 'pcs') . ')' : '';
                    @endphp
                    <tr>
                        <td style="text-align: center; color: #64748b; font-weight: 600;">{{ $index + 1 }}</td>
                        <td>
                            <div class="dealer-product-title">{{ $line['name'] ?? 'Product' }}</div>
                            @if(!empty($line['sub_sku']))
                                <div class="dealer-product-sku">SKU: {{ $line['sub_sku'] }}</div>
                            @endif
                        </td>
                        <td style="text-align: center;">
                            <div>{{ $pack_info }}</div>
                            @if(!empty($base_pack))
                                <div class="dealer-pack-sub">{{ $base_pack }}</div>
                            @endif
                        </td>
                        <td style="text-align: right; font-weight: 600;">{{ number_format($qty_num, 2) }}</td>
                        <td style="text-align: right;" class="qty-return">{{ number_format($ret_num, 2) }}</td>
                        <td style="text-align: right;" class="qty-sold">{{ number_format($sold_num, 2) }}</td>
                        <td style="text-align: right;">{{ number_format($unit_pr, 2) }}</td>
                        <td style="text-align: right; font-weight: 800; color: #0f172a;">{{ number_format($line_total_exact, 2) }}</td>
                    </tr>
                @endforeach
            @else
                <tr>
                    <td colspan="8" style="text-align: center; padding: 14px; color: #64748b;">No products in this invoice</td>
                </tr>
            @endif

            <!-- TOTAL ROW -->
            <tr class="dealer-table-total-row">
                <td colspan="3" style="text-align: left; padding-left: 12px; letter-spacing: 0.5px;">TOTAL</td>
                <td style="text-align: right;">{{ number_format($total_qty, 2) }}</td>
                <td style="text-align: right;" class="qty-return">{{ number_format($total_ret_qty, 2) }}</td>
                <td style="text-align: right;" class="qty-sold">{{ number_format($total_sold_qty, 2) }}</td>
                <td></td>
                <td style="text-align: right; font-size: 12px; font-weight: 900;">{{ number_format($gross_subtotal, 2) }}</td>
            </tr>
        </tbody>
    </table>

    <!-- ==================== 4. SUMMARIES & ORDER SUMMARY ==================== -->
    <div class="dealer-bottom-grid">
        <!-- LEFT COLUMN: Product Summary + Payment Details -->
        <div class="dealer-bottom-left">
            <!-- Product Summary -->
            <div class="dealer-summary-box">
                <div class="dealer-summary-header">PRODUCT SUMMARY</div>
                <div class="dealer-summary-body">
                    <table class="dealer-summary-table">
                        <tr>
                            <td style="color: #475569; font-weight: 600;">Total Product Quantity</td>
                            <td class="text-right" style="font-weight: 700; color: #0f172a;">{{ number_format($total_qty, 2) }}</td>
                        </tr>
                        <tr>
                            <td style="color: #475569; font-weight: 600;">Total Return Quantity</td>
                            <td class="text-right qty-return">{{ number_format($total_ret_qty, 2) }}</td>
                        </tr>
                        <tr>
                            <td style="color: #475569; font-weight: 600;">Total Sold Quantity</td>
                            <td class="text-right qty-sold">{{ number_format($total_sold_qty, 2) }}</td>
                        </tr>
                        <tr>
                            <td colspan="2"><div class="dealer-divider-dashed"></div></td>
                        </tr>
                        <tr>
                            <td style="color: #0e2a5c; font-weight: 800;">Gross Product Subtotal</td>
                            <td class="text-right" style="font-weight: 900; color: #0e2a5c;">{{ $currency_symbol }} {{ number_format($gross_subtotal, 2) }}</td>
                        </tr>
                    </table>
                </div>
            </div>

            <!-- Payment Details -->
            <div class="dealer-summary-box">
                <div class="dealer-summary-header">PAYMENT DETAILS</div>
                <div class="dealer-summary-body">
                    <table class="dealer-summary-table">
                        @if(!empty($receipt_details->payments))
                            @foreach($receipt_details->payments as $payment)
                                <tr>
                                    <td style="color: #475569; font-weight: 600;">{{ $payment['method'] ?? 'Payment' }}</td>
                                    <td class="text-right" style="font-weight: 700; color: #0f172a;">{{ $payment['amount'] ?? '0.00' }}</td>
                                </tr>
                            @endforeach
                        @else
                            <tr>
                                <td style="color: #475569; font-weight: 600;">Cash</td>
                                <td class="text-right" style="font-weight: 700; color: #0f172a;">{{ $currency_symbol }} {{ number_format($total_paid, 2) }}</td>
                            </tr>
                        @endif

                        <tr>
                            <td colspan="2"><div class="dealer-divider-dashed"></div></td>
                        </tr>
                        <tr>
                            <td style="color: #16a34a; font-weight: 800;">Total Paid</td>
                            <td class="text-right paid-highlight">{{ $currency_symbol }} {{ number_format($total_paid, 2) }}</td>
                        </tr>
                        <tr>
                            <td style="color: #dc2626; font-weight: 800;">Due Amount</td>
                            <td class="text-right due-highlight">{{ $currency_symbol }} {{ number_format($due_amount, 2) }}</td>
                        </tr>
                    </table>
                </div>
            </div>
        </div>

        <!-- RIGHT COLUMN: ORDER SUMMARY -->
        <div class="dealer-bottom-right">
            <div class="dealer-summary-box">
                <div class="dealer-summary-header">ORDER SUMMARY</div>
                <div class="dealer-summary-body">
                    <table class="dealer-summary-table">
                        <tr>
                            <td style="color: #334155; font-weight: 600;">Gross Product Subtotal</td>
                            <td class="text-right" style="font-weight: 800; color: #0f172a;">{{ $currency_symbol }} {{ number_format($gross_subtotal, 2) }}</td>
                        </tr>
                        <tr>
                            <td style="color: #475569;">(+) Shipping Charge</td>
                            <td class="text-right" style="color: {{ $shipping > 0 ? '#0f172a' : '#64748b' }};">{{ $currency_symbol }} {{ number_format($shipping, 2) }}</td>
                        </tr>
                        <tr>
                            <td style="color: #475569;">(+) Order Tax</td>
                            <td class="text-right" style="color: {{ $tax > 0 ? '#0f172a' : '#64748b' }};">{{ $currency_symbol }} {{ number_format($tax, 2) }}</td>
                        </tr>

                        <tr>
                            <td colspan="2"><div class="dealer-divider-dashed"></div></td>
                        </tr>

                        <tr>
                            <td style="font-weight: 800; color: #0f172a;">Subtotal</td>
                            <td class="text-right" style="font-weight: 900; color: #0f172a;">{{ $currency_symbol }} {{ number_format($subtotal, 2) }}</td>
                        </tr>

                        <tr>
                            <td class="deduction-label">(-) Dealer Discount</td>
                            <td class="text-right {{ $dealer_disc > 0 ? 'deduction-active' : 'deduction-zero' }}">
                                @if($dealer_disc > 0)
                                    -{{ $currency_symbol }} {{ number_format($dealer_disc, 2) }}
                                @else
                                    {{ $currency_symbol }} 0.00
                                @endif
                            </td>
                        </tr>

                        <tr>
                            <td class="deduction-label">(-) Company Discount</td>
                            <td class="text-right {{ $co_disc > 0 ? 'deduction-active' : 'deduction-zero' }}">
                                @if($co_disc > 0)
                                    -{{ $currency_symbol }} {{ number_format($co_disc, 2) }}
                                @else
                                    {{ $currency_symbol }} 0.00
                                @endif
                            </td>
                        </tr>

                        <tr>
                            <td class="deduction-label">(-) Damage Amount</td>
                            <td class="text-right {{ $damage_amt > 0 ? 'deduction-active' : 'deduction-zero' }}">
                                @if($damage_amt > 0)
                                    -{{ $currency_symbol }} {{ number_format($damage_amt, 2) }}
                                @else
                                    {{ $currency_symbol }} 0.00
                                @endif
                            </td>
                        </tr>
                    </table>

                    <!-- Prominent Total Payable Banner -->
                    <div class="dealer-payable-banner">
                        <span class="dealer-payable-title">TOTAL PAYABLE</span>
                        <span class="dealer-payable-val">{{ $currency_symbol }} {{ number_format($final_payable, 2) }}</span>
                    </div>

                    <!-- Settlement Breakdown below Total Payable -->
                    <table class="dealer-summary-table" style="margin-top: 4px;">
                        <tr>
                            <td style="color: #16a34a; font-weight: 700;">Paid Amount</td>
                            <td class="text-right paid-highlight">{{ $currency_symbol }} {{ number_format($total_paid, 2) }}</td>
                        </tr>
                        <tr>
                            <td style="color: #dc2626; font-weight: 700;">Due Amount</td>
                            <td class="text-right due-highlight">{{ $currency_symbol }} {{ number_format($due_amount, 2) }}</td>
                        </tr>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- ==================== 5. FOOTER ==================== -->
    <div class="dealer-footer-grid">
        <!-- Left: Prepared By / Authorized Signature -->
        <div class="dealer-footer-col dealer-footer-left">
            <div class="signature-line-box">
                <div class="signature-name">{{ $prepared_by_name }}</div>
                <div class="signature-line"></div>
                <div class="signature-label">Authorized Signature</div>
            </div>
        </div>

        <!-- Center: Thank You Note & Barcode -->
        <div class="dealer-footer-col dealer-footer-center">
            <div>Thank you for your business!</div>
            <div>Please come again.</div>
            <div style="font-size: 10px; color: #94a3b8; margin-top: 2px;">This is a computer generated invoice.</div>
            <div class="barcode-wrap">
                @if(!empty($receipt_details->barcode))
                    <img src="data:image/png;base64,{{ DNS1D::getBarcodePNG($receipt_details->invoice_no, 'C128', 1, 22) }}" alt="barcode">
                @endif
                <div style="font-size: 10px; font-weight: 700; color: #475569;">{{ $invoice_no }}</div>
            </div>
        </div>

        <!-- Right: Customer Signature -->
        <div class="dealer-footer-col dealer-footer-right">
            <div class="signature-line-box">
                <div class="signature-line"></div>
                <div class="signature-label">Customer Signature</div>
            </div>
        </div>
    </div>
</div>