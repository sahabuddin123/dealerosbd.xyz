@php
    $currency_symbol = session('currency')['symbol'] ?? '৳';
    $business_name = !empty($receipt_details->display_name) ? $receipt_details->display_name : (!empty($receipt_details->business_name) ? $receipt_details->business_name : 'Dealer OS');
    $business_address = !empty($receipt_details->address) ? trim(strip_tags($receipt_details->address)) : '';
    $business_mobile = !empty($receipt_details->business_mobile) ? $receipt_details->business_mobile : (!empty($receipt_details->mobile) ? $receipt_details->mobile : '');

    $invoice_no = !empty($receipt_details->invoice_no) ? $receipt_details->invoice_no : 'INV-0001';
    $invoice_date = !empty($receipt_details->invoice_date) ? $receipt_details->invoice_date : date('d/m/Y');

    $dsr_name = !empty($receipt_details->customer_name) ? $receipt_details->customer_name : 'Walk-In Customer';
    $dsr_mobile = !empty($receipt_details->customer_mobile) ? $receipt_details->customer_mobile : (!empty($receipt_details->contact_mobile) ? $receipt_details->contact_mobile : '—');

    $sales_person = !empty($receipt_details->sales_person) ? $receipt_details->sales_person : (!empty($receipt_details->prepared_by_name) ? $receipt_details->prepared_by_name : '');

    $total_qty = 0;
    $total_sold_qty = 0;
    $total_ret_qty = 0;
    $total_free_qty = 0;
    $gross_subtotal = 0;

    if (!empty($receipt_details->lines)) {
        foreach ($receipt_details->lines as $l) {
            $q = (float) str_replace(',', '', $l['quantity_uf'] ?? ($l['quantity'] ?? 0));
            $rq = (float) str_replace(',', '', $l['quantity_returned'] ?? 0);
            $fq = (float) str_replace(',', '', $l['free_quantity_uf'] ?? ($l['free_quantity'] ?? 0));
            $sq = (float) str_replace(',', '', $l['sold_quantity_uf'] ?? ($l['sold_quantity'] ?? ($q - $rq)));
            $u_pr = (float) str_replace(',', '', $l['unit_price_inc_tax_uf'] ?? ($l['unit_price_uf'] ?? ($l['unit_price'] ?? 0)));
            $lt = (float) str_replace(',', '', $l['line_total_uf'] ?? ($l['line_total'] ?? 0));

            if ($u_pr == 0 && $sq > 0 && $lt > 0) {
                $u_pr = $lt / $sq;
            }

            // Line total is always Sold Qty * Unit Price (Free qty is ৳0 to customer)
            $line_total_calc = ($u_pr > 0 && $sq >= 0) ? ($sq * $u_pr) : $lt;

            $total_qty += $q;
            $total_ret_qty += $rq;
            $total_sold_qty += $sq;
            $total_free_qty += $fq;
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
    $additional_income = (float) str_replace(',', '', $receipt_details->additional_income_amount_raw ?? ($receipt_details->additional_income_amount ?? 0));
    $additional_income_note = trim((string)($receipt_details->additional_income_note ?? ''));

    $final_payable = (float) str_replace(',', '', $receipt_details->total_payable_raw ?? ($receipt_details->total_unformatted ?? ($receipt_details->total ?? 0)));
    if ($final_payable == 0 && $gross_subtotal > 0) {
        $final_payable = max(0, $subtotal - $dealer_disc - $co_disc - $damage_amt + $additional_income);
    }

    $total_paid = (float) str_replace(',', '', $receipt_details->paid_amount_raw ?? ($receipt_details->total_paid ?? 0));
    $due_amount = max(0, $final_payable - $total_paid);

    $prepared_by_name = !empty($receipt_details->prepared_by_name) ? $receipt_details->prepared_by_name : $sales_person;
@endphp

<style>
    @media print {
        @page {
            size: A4 portrait;
            margin: 8mm 10mm 8mm 10mm;
        }
        html,
        html:has(body:not(.pos-body)),
        body,
        body:not(.pos-body),
        body.pos-body,
        #receipt_section,
        .print_section {
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
            background: #ffffff !important;
            background-color: #ffffff !important;
            background-image: none !important;
            color: #000000 !important;
            font-size: 11px !important;
        }
        .dealer-invoice-wrapper,
        .dealer-invoice-wrapper * {
            background: #ffffff !important;
            background-color: #ffffff !important;
            background-image: none !important;
            color: #000000 !important;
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
        color: #000000;
        background: #ffffff !important;
        font-size: 11.5px;
        line-height: 1.35;
        max-width: 820px;
        margin: 0 auto;
        padding: 18px 20px;
        box-sizing: border-box;
        font-variant-numeric: tabular-nums;
    }

    /* 1. Compact Store Header (Pure B&W) */
    .dealer-store-header {
        text-align: center;
        padding-bottom: 8px;
        margin-bottom: 8px;
        border-bottom: 2px solid #000000;
        background: #ffffff;
    }

    .dealer-brand-name {
        font-size: 20px;
        font-weight: 800;
        color: #000000;
        margin: 0 0 2px 0;
        line-height: 1.15;
    }

    .dealer-brand-address {
        font-size: 11px;
        color: #000000;
        margin-bottom: 2px;
        line-height: 1.3;
    }

    .dealer-brand-mobile {
        font-size: 11.5px;
        font-weight: 700;
        color: #000000;
    }

    /* 2. Compact DSR & Invoice Meta Strip (Pure B&W) */
    .dealer-compact-meta {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        gap: 16px;
        background: #ffffff;
        border: 1px solid #000000;
        padding: 7px 12px;
        margin-bottom: 10px;
    }

    .dealer-compact-col {
        flex: 1;
    }

    .dealer-compact-col-right {
        text-align: right;
    }

    .dealer-compact-row {
        font-size: 11.5px;
        line-height: 1.5;
        color: #000000;
    }

    .dealer-compact-label {
        color: #000000;
        font-weight: 600;
        margin-right: 4px;
    }

    .dealer-compact-val {
        color: #000000;
        font-weight: 800;
    }

    /* 3. Product Table (Pure B&W) */
    .dealer-table {
        width: 100%;
        border-collapse: collapse;
        margin-bottom: 10px;
        font-size: 11px;
        background: #ffffff;
    }

    .dealer-table thead tr {
        background: #ffffff;
        color: #000000;
    }

    .dealer-table thead th {
        padding: 6px 6px;
        font-weight: 800;
        font-size: 10.5px;
        border: 1px solid #000000;
        border-bottom: 2px solid #000000;
        text-transform: uppercase;
        color: #000000;
        background: #ffffff;
    }

    .dealer-table tbody tr {
        border-bottom: 1px solid #000000;
        background: #ffffff !important;
    }

    .dealer-table tbody td {
        padding: 5px 6px;
        border: 1px solid #000000;
        vertical-align: middle;
        color: #000000;
        background: #ffffff;
    }

    .dealer-product-title {
        font-weight: 700;
        color: #000000;
        line-height: 1.2;
    }

    .dealer-product-sku {
        font-size: 9.5px;
        color: #000000;
        font-weight: 500;
        margin-top: 1px;
    }

    .dealer-pack-sub {
        font-size: 9.5px;
        color: #000000;
    }

    .qty-return,
    .qty-sold {
        color: #000000;
        font-weight: 700;
    }

    .dealer-table-total-row {
        background: #ffffff !important;
        font-weight: 800;
        color: #000000;
        border-top: 2px solid #000000 !important;
        border-bottom: 2px solid #000000 !important;
    }

    .dealer-table-total-row td {
        padding: 6px 6px;
        font-weight: 800;
        color: #000000;
    }

    /* 4. Balanced 2-Column Side-by-Side Summary (Left + Right — Zero Wasted Space) */
    .dealer-summary-grid-table {
        width: 100%;
        border-collapse: collapse;
        border: 1px solid #000000;
        background: #ffffff;
        table-layout: fixed;
        page-break-inside: avoid;
    }

    .dealer-summary-grid-table > tbody > tr > td {
        width: 50%;
        vertical-align: top;
        padding: 0;
        border: 1px solid #000000;
        background: #ffffff;
    }

    .dealer-summary-inner {
        width: 100%;
        border-collapse: collapse;
        font-size: 11.5px;
        background: #ffffff;
    }

    .dealer-summary-inner td {
        padding: 5px 10px;
        border-bottom: 1px solid #d4d4d4;
        color: #000000;
        background: #ffffff;
    }

    .dealer-summary-inner tr:last-child td {
        border-bottom: none;
    }

    .dealer-summary-inner tr.dealer-payable-row td {
        border-top: 1.5px solid #000000;
        border-bottom: 1.5px solid #000000;
        padding: 6px 10px;
        font-size: 13px;
        font-weight: 900;
        color: #000000;
        background: #ffffff;
    }

    .text-right {
        text-align: right;
    }

    .text-center {
        text-align: center;
    }
</style>

<div class="dealer-invoice-wrapper">
    <!-- ==================== 1. STORE HEADER ==================== -->
    <div class="dealer-store-header">
        <div class="dealer-brand-name">{{ $business_name }}</div>
        @if(!empty($business_address))
            <div class="dealer-brand-address">{{ $business_address }}</div>
        @endif
        @if(!empty($business_mobile) && $business_mobile !== '—')
            <div class="dealer-brand-mobile">Mobile: {{ $business_mobile }}</div>
        @endif
    </div>

    <!-- ==================== 2. DSR & INVOICE INFORMATION ==================== -->
    <div class="dealer-compact-meta">
        <!-- Left: DSR (Buyer) Info -->
        <div class="dealer-compact-col">
            <div class="dealer-compact-row">
                <span class="dealer-compact-label">DSR Name:</span>
                <span class="dealer-compact-val">{{ $dsr_name }}</span>
            </div>
            <div class="dealer-compact-row">
                <span class="dealer-compact-label">Mobile:</span>
                <span class="dealer-compact-val">{{ $dsr_mobile }}</span>
            </div>
        </div>

        <!-- Right: Invoice Info -->
        <div class="dealer-compact-col dealer-compact-col-right">
            <div class="dealer-compact-row">
                <span class="dealer-compact-label">Invoice No.:</span>
                <span class="dealer-compact-val">{{ $invoice_no }}</span>
            </div>
            <div class="dealer-compact-row">
                <span class="dealer-compact-label">Invoice Date:</span>
                <span class="dealer-compact-val">{{ $invoice_date }}</span>
            </div>
        </div>
    </div>

    <!-- ==================== 3. PRODUCT TABLE ==================== -->
    <table class="dealer-table">
        <thead>
            <tr>
                <th style="width: 4%; text-align: center;">SL</th>
                <th style="width: {{ $total_free_qty > 0 ? '29%' : '33%' }}; text-align: left;">PRODUCT / SKU / UNIT</th>
                <th style="width: 13%; text-align: center;">BATCH / PACK</th>
                <th style="width: 8%; text-align: right;">QTY</th>
                <th style="width: 8%; text-align: right;">RETURN QTY</th>
                <th style="width: 8%; text-align: right;">SOLD QTY</th>
                @if($total_free_qty > 0)
                    <th style="width: 7%; text-align: right;">FREE QTY</th>
                @endif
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
                        $free_num = (float) str_replace(',', '', $line['free_quantity_uf'] ?? ($line['free_quantity'] ?? 0));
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
                        <td style="text-align: center; font-weight: 600;">{{ $index + 1 }}</td>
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
                        @if($total_free_qty > 0)
                            <td style="text-align: right; font-weight: {{ $free_num > 0 ? '800' : '500' }};">
                                {{ $free_num > 0 ? '+' . number_format($free_num, 2) : '0.00' }}
                            </td>
                        @endif
                        <td style="text-align: right;">{{ number_format($unit_pr, 2) }}</td>
                        <td style="text-align: right; font-weight: 800;">{{ number_format($line_total_exact, 2) }}</td>
                    </tr>
                @endforeach
            @else
                <tr>
                    <td colspan="{{ $total_free_qty > 0 ? 9 : 8 }}" style="text-align: center; padding: 12px;">No products in this invoice</td>
                </tr>
            @endif

            <!-- TOTAL ROW -->
            <tr class="dealer-table-total-row">
                <td colspan="3" style="text-align: left; padding-left: 10px;">TOTAL</td>
                <td style="text-align: right;">{{ number_format($total_qty, 2) }}</td>
                <td style="text-align: right;">{{ number_format($total_ret_qty, 2) }}</td>
                <td style="text-align: right;">{{ number_format($total_sold_qty, 2) }}</td>
                @if($total_free_qty > 0)
                    <td style="text-align: right;">+{{ number_format($total_free_qty, 2) }}</td>
                @endif
                <td></td>
                <td style="text-align: right; font-size: 11.5px; font-weight: 900;">{{ number_format($gross_subtotal, 2) }}</td>
            </tr>
        </tbody>
    </table>

    <!-- ==================== 4. BALANCED 2-COLUMN B&W SUMMARY (LEFT + RIGHT) ==================== -->
    <table class="dealer-summary-grid-table">
        <tbody>
            <tr>
                <!-- LEFT HALF: Discounts, Damage & Additional Amount -->
                <td>
                    <table class="dealer-summary-inner">
                        <tr>
                            <td style="font-weight: 600;">(-) Dealer Discount</td>
                            <td class="text-right" style="font-weight: {{ $dealer_disc > 0 ? '800' : '600' }};">
                                @if($dealer_disc > 0)
                                    -{{ $currency_symbol }} {{ number_format($dealer_disc, 2) }}
                                @else
                                    {{ $currency_symbol }} 0.00
                                @endif
                            </td>
                        </tr>
                        <tr>
                            <td style="font-weight: 600;">(-) Company Discount</td>
                            <td class="text-right" style="font-weight: {{ $co_disc > 0 ? '800' : '600' }};">
                                @if($co_disc > 0)
                                    -{{ $currency_symbol }} {{ number_format($co_disc, 2) }}
                                @else
                                    {{ $currency_symbol }} 0.00
                                @endif
                            </td>
                        </tr>
                        <tr>
                            <td style="font-weight: 600;">(-) Damage Amount</td>
                            <td class="text-right" style="font-weight: {{ $damage_amt > 0 ? '800' : '600' }};">
                                @if($damage_amt > 0)
                                    -{{ $currency_symbol }} {{ number_format($damage_amt, 2) }}
                                @else
                                    {{ $currency_symbol }} 0.00
                                @endif
                            </td>
                        </tr>
                        <tr>
                            <td style="font-weight: 600;">
                                (+) Additional Amount
                                @if($additional_income > 0 && !empty($additional_income_note))
                                    <span style="font-size: 9.5px; font-weight: 500;">({{ $additional_income_note }})</span>
                                @endif
                            </td>
                            <td class="text-right" style="font-weight: {{ $additional_income > 0 ? '800' : '600' }};">
                                @if($additional_income > 0)
                                    +{{ $currency_symbol }} {{ number_format($additional_income, 2) }}
                                @else
                                    {{ $currency_symbol }} 0.00
                                @endif
                            </td>
                        </tr>
                    </table>
                </td>

                <!-- RIGHT HALF: Subtotal, Total Payable, Paid & Due -->
                <td>
                    <table class="dealer-summary-inner">
                        <tr>
                            <td style="font-weight: 700;">Subtotal</td>
                            <td class="text-right" style="font-weight: 800;">{{ $currency_symbol }} {{ number_format($subtotal, 2) }}</td>
                        </tr>
                        <tr class="dealer-payable-row">
                            <td>TOTAL PAYABLE</td>
                            <td class="text-right">{{ $currency_symbol }} {{ number_format($final_payable, 2) }}</td>
                        </tr>
                        <tr>
                            <td style="font-weight: 700;">Paid Amount</td>
                            <td class="text-right" style="font-weight: 800;">{{ $currency_symbol }} {{ number_format($total_paid, 2) }}</td>
                        </tr>
                        <tr>
                            <td style="font-weight: 700;">Due Amount</td>
                            <td class="text-right" style="font-weight: 800;">{{ $currency_symbol }} {{ number_format($due_amount, 2) }}</td>
                        </tr>
                    </table>
                </td>
            </tr>
        </tbody>
    </table>
</div>