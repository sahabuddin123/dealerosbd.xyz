@php
    $gross_sales = (float)($data['gross_market_sales'] ?? $data['total_sell'] ?? 0);
    $dealer_disc = (float)($data['dealer_discount'] ?? $data['dealer_own_discount'] ?? 0);
    $company_disc = (float)($data['company_trade_discount'] ?? $data['total_company_subsidies'] ?? 0);
    $damage_deduction = (float)($data['products_damage_deductions'] ?? $data['total_damage_deductions'] ?? 0);
    
    // Net Market Sales (TP billed to customer after all invoice deductions)
    $net_market_sales = (float)($data['net_market_sales'] ?? ($gross_sales - $dealer_disc - $company_disc - $damage_deduction));
    
    // Trading Sales (Excl. Damage): Damage deduction is transferred to Stock Value (By Purchase Price) as Capital, NOT deducted from Profit
    $trading_sales = (float)($data['trading_sales'] ?? ($gross_sales - $dealer_disc - $company_disc));
    
    // Authoritative Delivered COGS at DP
    $cogs_val = (float)($data['realized_cogs'] ?? 0);
    
    // Base Gross Profit = Trading Sales (Excl. Damage) - Delivered COGS (before Company Discount/Subsidy recovery)
    $gross_profit = (float)($data['gross_profit'] ?? ($trading_sales - $cogs_val));
    $margin_pct = $trading_sales > 0 ? ($gross_profit / $trading_sales) * 100 : 0;
    
    // Company-Funded Recoveries in Profit (Company Trade Discount ONLY — Damage goes to Stock Value by Purchase Price, NOT Profit)
    $company_discount_recovery = $company_disc;
    $total_company_recoveries = $company_discount_recovery;
    
    // Realized Revenue = Gross Sales - Dealer Discount (= Trading Sales + Company Discount Recovery)
    $realized_revenue = (float)($data['realized_revenue'] ?? ($gross_sales - $dealer_disc));

    // Realized Gross Profit = Base Gross Profit + Company Discount / Subsidy (= Realized Revenue - Delivered COGS)
    // Matches Dashboard & Company Profitability Matrix identically
    $realized_gross_profit = (float)($data['realized_gross_profit'] ?? ($gross_profit + $total_company_recoveries));
    $realized_gross_margin_pct = $realized_revenue > 0 ? ($realized_gross_profit / $realized_revenue) * 100 : 0;
    
    // Other Incomes (SR Additional Income + Sell Shipping, Round-off, Purchase Discount, Stock Recovered, etc.)
    $additional_income = (float)($data['total_additional_income'] ?? 0);
    $other_incomes_excl_ai = (float)(($data['total_sell_round_off'] ?? 0) + ($data['total_recovered'] ?? 0) + ($data['total_sell_shipping_charge'] ?? 0) + ($data['total_purchase_discount'] ?? 0) + ($data['total_sell_additional_expense'] ?? 0) + ($data['total_sell_return_discount'] ?? 0));
    $other_incomes = $other_incomes_excl_ai + $additional_income;
    
    // Expenses (Operating Expenses & Freight/Delivery Outflows) - Stock adjustments are inventory corrections and excluded from P&L
    $total_expenses = (float)($data['total_expense'] ?? 0);
    $freight_charges = (float)(($data['total_purchase_shipping_charge'] ?? 0) + ($data['total_transfer_shipping_charges'] ?? 0));
    $other_outflows = (float)(($data['total_purchase_additional_expense'] ?? 0) + ($data['total_reward_amount'] ?? 0));
    $all_expenses = $total_expenses + $freight_charges + $other_outflows;
    
    // Stock Valuation by Purchase Price (Product Stock + Unsettled Damage Capital)
    $closing_stock_base = (float)($data['closing_stock_base'] ?? $data['closing_stock'] ?? 0);
    $closing_damage_capital = (float)($data['closing_damage_capital'] ?? 0);
    $closing_stock_total = (float)($data['closing_stock'] ?? ($closing_stock_base + $closing_damage_capital));
    $opening_stock_total = (float)($data['opening_stock'] ?? 0);
    
    // Net Realized Profit = Realized Gross Profit + Other/Additional Incomes - Operating Expenses
    $net_profit = (float)($data['net_profit'] ?? ($realized_gross_profit + $other_incomes - $all_expenses));
    $net_margin_pct = $realized_revenue > 0 ? ($net_profit / $realized_revenue) * 100 : ($trading_sales > 0 ? ($net_profit / $trading_sales) * 100 : 0);

    // Formatted Location & Period for Print Header
    $location_id = request()->input('location_id');
    $location_name = 'All Locations';
    if (!empty($location_id)) {
        $loc = \App\BusinessLocation::find($location_id);
        if ($loc) {
            $location_name = $loc->name;
        }
    }
    $start_date_req = request()->input('start_date');
    $end_date_req = request()->input('end_date');
    if (!empty($start_date_req) && !empty($end_date_req)) {
        $period_display = \Carbon\Carbon::parse($start_date_req)->format('d/m/Y') . ' – ' . \Carbon\Carbon::parse($end_date_req)->format('d/m/Y');
    } else {
        $period_display = date('01/01/Y') . ' – ' . date('31/12/Y');
    }
@endphp

<div class="pl-statement-container" style="width: 100%; box-sizing: border-box; padding: 0;">

<!-- ======================================================================= -->
<!-- ==================== CORPORATE A4 PRINT STATEMENT ===================== -->
<!-- ==================== (RENDERED ON PRINT / PDF ONLY) =================== -->
<!-- ======================================================================= -->
<div class="print-statement-corporate" style="display: none; width: 100%; box-sizing: border-box; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif; color: #0f172a; background: #ffffff;">

    <!-- Statement Header -->
    <div style="text-align: center; border-bottom: 2.5px solid #0f172a; padding-bottom: 10px; margin-bottom: 16px;">
        <h1 style="margin: 0; font-size: 21px; font-weight: 900; color: #0f172a; text-transform: uppercase; letter-spacing: 0.5px;">
            {{ session('business.name') ?? 'RASEL STORE' }}
        </h1>
        <div style="font-size: 13.5px; font-weight: 800; color: #1e293b; margin-top: 3px; text-transform: uppercase; letter-spacing: 0.3px;">
            Dealership Profit &amp; Loss Statement
        </div>
        <div style="font-size: 11.5px; font-weight: 600; color: #475569; margin-top: 2px;">
            Core Trading Profit &bull; Company Recoveries &bull; Net Profit
        </div>
        
        <div style="margin-top: 10px; padding-top: 6px; border-top: 1px solid #cbd5e1; font-size: 11px; color: #334155; display: flex; justify-content: space-between; align-items: center;">
            <span><strong>Location:</strong> {{ $location_name }}</span>
            <span><strong>Period:</strong> {{ $period_display }}</span>
            <span><strong>Generated Date:</strong> {{ date('d/m/Y, h:i A') }}</span>
        </div>
    </div>

    <!-- Main Financial Table -->
    <table style="width: 100%; border-collapse: collapse; table-layout: fixed; margin-bottom: 14px;">
        <colgroup>
            <col style="width: 65%;">
            <col style="width: 35%;">
        </colgroup>

        <!-- SECTION 1 — SALES -->
        <thead>
            <tr style="background: #f1f5f9; border-top: 1.5px solid #0f172a; border-bottom: 1.5px solid #0f172a;">
                <th colspan="2" style="padding: 7px 12px; font-size: 12px; font-weight: 900; text-align: left; color: #0f172a; text-transform: uppercase; letter-spacing: 0.5px;">
                    SECTION 1 — SALES
                </th>
            </tr>
        </thead>
        <tbody>
            <tr style="border-bottom: 1px solid #e2e8f0;">
                <td style="padding: 7px 12px; font-size: 12px; font-weight: 600; color: #1e293b;">Gross Sales (TP)</td>
                <td style="padding: 7px 12px; font-size: 13px; font-weight: 800; text-align: right; color: #0f172a; font-family: monospace;"><span class="display_currency" data-currency_symbol="true">{{ $gross_sales }}</span></td>
            </tr>
            <tr style="border-bottom: 1px solid #e2e8f0;">
                <td style="padding: 7px 12px; font-size: 12px; font-weight: 600; color: #dc2626;">&minus; Dealer Discount <span style="font-size: 10.5px; color: #64748b; font-weight: normal;">(Dealer Expense)</span></td>
                <td style="padding: 7px 12px; font-size: 13px; font-weight: 800; text-align: right; color: #dc2626; font-family: monospace;">-<span class="display_currency" data-currency_symbol="true">{{ $dealer_disc }}</span></td>
            </tr>
            <tr style="border-bottom: 1px solid #e2e8f0;">
                <td style="padding: 7px 12px; font-size: 12px; font-weight: 600; color: #2563eb;">&minus; Company Trade Discount <span style="font-size: 10.5px; color: #64748b; font-weight: normal;">(Company Funded)</span></td>
                <td style="padding: 7px 12px; font-size: 13px; font-weight: 800; text-align: right; color: #2563eb; font-family: monospace;">-<span class="display_currency" data-currency_symbol="true">{{ $company_disc }}</span></td>
            </tr>
            <tr style="border-bottom: 1px solid #e2e8f0;">
                <td style="padding: 7px 12px; font-size: 12px; font-weight: 600; color: #d97706;">&minus; Damage Deduction <span style="font-size: 10.5px; color: #64748b; font-weight: normal;">(Transferred to Stock Value by Purchase Price — Excluded from Profit)</span></td>
                <td style="padding: 7px 12px; font-size: 13px; font-weight: 800; text-align: right; color: #d97706; font-family: monospace;">-<span class="display_currency" data-currency_symbol="true">{{ $damage_deduction }}</span></td>
            </tr>
            <tr style="background: #f8fafc; border-top: 1.5px solid #0f172a; border-bottom: 2px solid #0f172a;">
                <td style="padding: 8px 12px; font-size: 12.5px; font-weight: 900; color: #0f172a; text-transform: uppercase;">Net Invoiced Sales</td>
                <td style="padding: 8px 12px; font-size: 14px; font-weight: 900; text-align: right; color: #0f172a; font-family: monospace;"><span class="display_currency" data-currency_symbol="true">{{ $net_market_sales }}</span></td>
            </tr>
        </tbody>

        <!-- Spacer -->
        <tbody><tr><td colspan="2" style="height: 14px; border: none;"></td></tr></tbody>

        <!-- SECTION 2 — CORE BUSINESS PROFIT -->
        <thead>
            <tr style="background: #f1f5f9; border-top: 1.5px solid #0f172a; border-bottom: 1.5px solid #0f172a;">
                <th colspan="2" style="padding: 7px 12px; font-size: 12px; font-weight: 900; text-align: left; color: #0f172a; text-transform: uppercase; letter-spacing: 0.5px;">
                    SECTION 2 — CORE BUSINESS PROFIT
                </th>
            </tr>
        </thead>
        <tbody>
            <tr style="border-bottom: 1px solid #e2e8f0;">
                <td style="padding: 7px 12px; font-size: 12px; font-weight: 600; color: #1e293b;">Trading Sales (Excl. Damage) <span style="font-size: 10.5px; color: #64748b; font-weight: normal;">(Gross Sales &minus; Dealer Disc &minus; Co. Disc)</span></td>
                <td style="padding: 7px 12px; font-size: 13px; font-weight: 800; text-align: right; color: #0f172a; font-family: monospace;"><span class="display_currency" data-currency_symbol="true">{{ $trading_sales }}</span></td>
            </tr>
            <tr style="border-bottom: 1px solid #e2e8f0;">
                <td style="padding: 7px 12px; font-size: 12px; font-weight: 600; color: #6d28d9;">&minus; Delivered COGS <span style="font-size: 10.5px; color: #64748b; font-weight: normal;">(Direct DP Product Cost)</span></td>
                <td style="padding: 7px 12px; font-size: 13px; font-weight: 800; text-align: right; color: #6d28d9; font-family: monospace;">-<span class="display_currency" data-currency_symbol="true">{{ $cogs_val }}</span></td>
            </tr>
            <tr style="background: #f8fafc; border-top: 1px solid #cbd5e1; border-bottom: 1px solid #cbd5e1;">
                <td style="padding: 8px 12px; font-size: 12.5px; font-weight: 800; color: #334155; text-transform: uppercase;">
                    BASE GROSS PROFIT <span style="font-size: 10.5px; font-weight: 700; color: #475569; margin-left: 8px; border: 1px solid #cbd5e1; padding: 1px 6px; border-radius: 4px; background: #ffffff;">Before Subsidy: {{ number_format($margin_pct, 2) }}%</span>
                </td>
                <td style="padding: 8px 12px; font-size: 14px; font-weight: 800; text-align: right; color: #1e293b; font-family: monospace;"><span class="display_currency" data-currency_symbol="true">{{ $gross_profit }}</span></td>
            </tr>
            <tr style="border-bottom: 1px solid #e2e8f0;">
                <td style="padding: 7px 12px; font-size: 12px; font-weight: 700; color: #2563eb;">+ Company Discount / Subsidy <span style="font-size: 10.5px; color: #64748b; font-weight: normal;">(Received from Company — Damage excluded from Profit)</span></td>
                <td style="padding: 7px 12px; font-size: 13px; font-weight: 800; text-align: right; color: #2563eb; font-family: monospace;">+<span class="display_currency" data-currency_symbol="true">{{ $total_company_recoveries }}</span></td>
            </tr>
            <tr style="background: #eff6ff; border-top: 1.5px solid #0d9488; border-bottom: 2px solid #0d9488;">
                <td style="padding: 9px 12px; font-size: 13px; font-weight: 900; color: #0f766e; text-transform: uppercase;">
                    REALIZED GROSS PROFIT <span style="font-size: 11px; font-weight: 800; color: #0d9488; margin-left: 10px; border: 1px solid #5eead4; padding: 2px 7px; border-radius: 4px; background: #ffffff;">{{ number_format($realized_gross_margin_pct, 2) }}%</span>
                </td>
                <td style="padding: 9px 12px; font-size: 15px; font-weight: 900; text-align: right; color: #0f766e; font-family: monospace;"><span class="display_currency" data-currency_symbol="true">{{ $realized_gross_profit }}</span></td>
            </tr>
        </tbody>

        <!-- Spacer -->
        <tbody><tr><td colspan="2" style="height: 14px; border: none;"></td></tr></tbody>

        <!-- SECTION 3 — FINAL NET REALIZED PROFIT -->
        <thead>
            <tr style="background: #f1f5f9; border-top: 1.5px solid #0f172a; border-bottom: 1.5px solid #0f172a;">
                <th colspan="2" style="padding: 7px 12px; font-size: 12px; font-weight: 900; text-align: left; color: #0f172a; text-transform: uppercase; letter-spacing: 0.5px;">
                    SECTION 3 — FINAL NET REALIZED PROFIT
                </th>
            </tr>
        </thead>
        <tbody>
            <tr style="border-bottom: 1px solid #e2e8f0;">
                <td style="padding: 7px 12px; font-size: 12px; font-weight: 700; color: #0f766e;">Realized Gross Profit <span style="font-size: 10.5px; color: #64748b; font-weight: normal;">(Base Gross Profit + Company Discount / Subsidy)</span></td>
                <td style="padding: 7px 12px; font-size: 13px; font-weight: 800; text-align: right; color: #0f766e; font-family: monospace;"><span class="display_currency" data-currency_symbol="true">{{ $realized_gross_profit }}</span></td>
            </tr>
            @if($additional_income > 0)
            <tr style="border-bottom: 1px solid #e2e8f0;">
                <td style="padding: 7px 12px; font-size: 12px; font-weight: 700; color: #059669;">+ Additional Income <span style="font-size: 10.5px; color: #64748b; font-weight: normal;">(SR Market Over-Collection)</span></td>
                <td style="padding: 7px 12px; font-size: 13px; font-weight: 800; text-align: right; color: #059669; font-family: monospace;">+<span class="display_currency" data-currency_symbol="true">{{ $additional_income }}</span></td>
            </tr>
            @endif
            @if(abs($other_incomes_excl_ai) > 0.001)
            <tr style="border-bottom: 1px solid #e2e8f0;">
                <td style="padding: 7px 12px; font-size: 12px; font-weight: 600; color: #059669;">+ Other Income <span style="font-size: 10.5px; color: #64748b; font-weight: normal;">(Shipping, Purchase Discounts &amp; Recoveries)</span></td>
                <td style="padding: 7px 12px; font-size: 13px; font-weight: 800; text-align: right; color: #059669; font-family: monospace;">+<span class="display_currency" data-currency_symbol="true">{{ $other_incomes_excl_ai }}</span></td>
            </tr>
            @endif
            <tr style="border-bottom: 1px solid #e2e8f0;">
                <td style="padding: 7px 12px; font-size: 12px; font-weight: 600; color: #dc2626;">&minus; Operating Expenses</td>
                <td style="padding: 7px 12px; font-size: 13px; font-weight: 800; text-align: right; color: #dc2626; font-family: monospace;">-<span class="display_currency" data-currency_symbol="true">{{ $all_expenses }}</span></td>
            </tr>
            <tr style="background: #0f172a; border-top: 2.5px solid #0f172a; border-bottom: 2.5px solid #0f172a; color: #ffffff;">
                <td style="padding: 11px 14px; font-size: 14px; font-weight: 900; color: #ffffff; text-transform: uppercase; letter-spacing: 0.5px;">
                    NET REALIZED PROFIT <span style="font-size: 11px; font-weight: 800; color: #047857; margin-left: 10px; border: 1px solid #6ee7b7; padding: 2px 7px; border-radius: 4px; background: #ffffff;">Net Margin: {{ number_format($net_margin_pct, 2) }}%</span>
                </td>
                <td style="padding: 11px 14px; font-size: 18px; font-weight: 900; text-align: right; color: #4ade80; font-family: monospace;">
                    <span class="display_currency" data-currency_symbol="true">{{ $net_profit }}</span>
                </td>
            </tr>
        </tbody>

        <!-- Spacer -->
        <tbody><tr><td colspan="2" style="height: 14px; border: none;"></td></tr></tbody>

        <!-- SECTION 5 — STOCK CAPITAL VALUATION (BY PURCHASE PRICE) -->
        <thead>
            <tr style="background: #f1f5f9; border-top: 1.5px solid #0f172a; border-bottom: 1.5px solid #0f172a;">
                <th colspan="2" style="padding: 7px 12px; font-size: 12px; font-weight: 900; text-align: left; color: #0f172a; text-transform: uppercase; letter-spacing: 0.5px;">
                    SECTION 5 — STOCK CAPITAL VALUATION (BY PURCHASE PRICE)
                </th>
            </tr>
        </thead>
        <tbody>
            <tr style="border-bottom: 1px solid #e2e8f0;">
                <td style="padding: 7px 12px; font-size: 12px; font-weight: 600; color: #1e293b;">Closing Product Stock (By Purchase Price / DP)</td>
                <td style="padding: 7px 12px; font-size: 13px; font-weight: 800; text-align: right; color: #0f172a; font-family: monospace;"><span class="display_currency" data-currency_symbol="true">{{ $closing_stock_base }}</span></td>
            </tr>
            <tr style="border-bottom: 1px solid #e2e8f0;">
                <td style="padding: 7px 12px; font-size: 12px; font-weight: 600; color: #d97706;">+ Unsettled Damage Capital (Added to Purchase Stock Value) <span style="font-size: 10.5px; color: #64748b; font-weight: normal;">(Period Damage: ৳{{ number_format($damage_deduction, 2) }})</span></td>
                <td style="padding: 7px 12px; font-size: 13px; font-weight: 800; text-align: right; color: #d97706; font-family: monospace;">+<span class="display_currency" data-currency_symbol="true">{{ $closing_damage_capital }}</span></td>
            </tr>
            <tr style="background: #eff6ff; border-top: 1.5px solid #2563eb; border-bottom: 2px solid #2563eb;">
                <td style="padding: 8px 12px; font-size: 12.5px; font-weight: 900; color: #1e40af; text-transform: uppercase;">Total Closing Stock Value (By Purchase Price)</td>
                <td style="padding: 8px 12px; font-size: 14px; font-weight: 900; text-align: right; color: #1d4ed8; font-family: monospace;"><span class="display_currency" data-currency_symbol="true">{{ $closing_stock_total }}</span></td>
            </tr>
        </tbody>
    </table>

    <!-- Official Signatures -->
    <div style="margin-top: 32px; page-break-inside: avoid;">
        <table style="width: 100%; border: none;">
            <tr>
                <td style="width: 28%; text-align: center; border-top: 1.5px dashed #0f172a; padding-top: 6px; font-size: 11px; font-weight: 700; color: #334155;">
                    Prepared By
                </td>
                <td style="width: 8%;"></td>
                <td style="width: 28%; text-align: center; border-top: 1.5px dashed #0f172a; padding-top: 6px; font-size: 11px; font-weight: 700; color: #334155;">
                    Accounts Officer
                </td>
                <td style="width: 8%;"></td>
                <td style="width: 28%; text-align: center; border-top: 1.5px dashed #0f172a; padding-top: 6px; font-size: 11px; font-weight: 700; color: #334155;">
                    Authorized Signature
                </td>
            </tr>
        </table>
    </div>

    <!-- Footer Note -->
    <div style="margin-top: 20px; text-align: center; font-size: 10px; color: #64748b; border-top: 1px solid #e2e8f0; padding-top: 8px;">
        Computer Generated Financial Statement &bull; {{ session('business.name') ?? 'Rasel Store' }}
    </div>

</div>

<!-- ======================================================================= -->
<!-- ==================== ON-SCREEN INTERACTIVE DASHBOARD ================== -->
<!-- ======================================================================= -->

<!-- AREA 1: SALES & INVOICE DEDUCTIONS -->
<div class="kpi-cards-screen-wrapper no-print" style="margin-bottom: 14px;">
    <div class="pl-sec-title">
        <i class="fa fa-shopping-cart"></i> 1. Sales &amp; Invoice Deductions
    </div>
    <div class="pl-grid-5">
        <!-- Card 1: Gross Sales (TP) -->
        <div class="pl-card">
            <div class="pl-card-top">
                <span class="pl-card-label">Gross Sales (TP)</span>
                <i class="fa fa-info-circle pl-info-ico" data-toggle="tooltip" data-placement="top" title="Total commercial invoice value of delivered goods at Trade Price (TP) before discounts and deductions."></i>
            </div>
            <h3 class="display_currency pl-card-val" data-currency_symbol="true">{{ $gross_sales }}</h3>
            <small class="pl-card-sub">Delivered sales at TP</small>
        </div>

        <!-- Card 2: Dealer Discount (-) -->
        <div class="pl-card pl-card-danger">
            <div class="pl-card-top">
                <span class="pl-card-label pl-txt-danger">Dealer Discount (-)</span>
                <i class="fa fa-info-circle pl-info-ico pl-txt-danger" data-toggle="tooltip" data-placement="top" title="Dealer-funded sales discount. Dealer's own operational expense, non-recoverable from Company."></i>
            </div>
            <h3 class="display_currency pl-card-val pl-txt-danger" data-currency_symbol="true">{{ $dealer_disc }}</h3>
            <small class="pl-card-sub">Dealer expense (your cost)</small>
        </div>

        <!-- Card 3: Company Trade Discount (-) -->
        <div class="pl-card">
            <div class="pl-card-top">
                <span class="pl-card-label pl-txt-accent">Company Discount (-)</span>
                <i class="fa fa-info-circle pl-info-ico pl-txt-accent" data-toggle="tooltip" data-placement="top" title="Principal-funded promotional discount on customer invoice. Reimbursed by Company."></i>
            </div>
            <h3 class="display_currency pl-card-val pl-txt-accent" data-currency_symbol="true">{{ $company_disc }}</h3>
            <small class="pl-card-sub">Company funded</small>
        </div>

        <!-- Card 4: Damage Deduction (-) -->
        <div class="pl-card">
            <div class="pl-card-top">
                <span class="pl-card-label">Damage Deduction (-)</span>
                <i class="fa fa-info-circle pl-info-ico" data-toggle="tooltip" data-placement="top" title="Damaged goods deducted from customer invoice. Added to Stock Value (By Purchase Price) as capital — NOT subtracted from or added to Profit."></i>
            </div>
            <h3 class="display_currency pl-card-val" data-currency_symbol="true">{{ $damage_deduction }}</h3>
            <small class="pl-card-sub">Added to Stock Capital (PP)</small>
        </div>

        <!-- Card 5: Net Invoiced Sales -->
        <div class="pl-card pl-card-accent">
            <div class="pl-card-top">
                <span class="pl-card-label">Net Invoiced Sales</span>
                <i class="fa fa-info-circle pl-info-ico" data-toggle="tooltip" data-placement="top" title="Actual billed invoice value receivable from retailers [Gross Sales - Dealer Disc - Company Disc - Damage = Net Invoiced Sales]."></i>
            </div>
            <h3 class="display_currency pl-card-val" data-currency_symbol="true">{{ $net_market_sales }}</h3>
            <small class="pl-card-sub">Billed customer receivables</small>
        </div>
    </div>
</div>

<!-- AREA 2: CORE TRADING PROFIT & COMPANY RECOVERIES -->
<div class="kpi-cards-screen-wrapper no-print" style="margin-bottom: 14px;">
    <div class="pl-sec-title">
        <i class="fa fa-chart-line"></i> 2. Core Trading Profit &amp; Company Recoveries
    </div>
    <div class="pl-grid-5">
        <!-- Card 6: Delivered COGS (DP Cost) -->
        <div class="pl-card">
            <div class="pl-card-top">
                <span class="pl-card-label">Delivered COGS (-)</span>
                <i class="fa fa-info-circle pl-info-ico" data-toggle="tooltip" data-placement="top" title="Direct product cost evaluated at Dealer Purchase Price (DP) for delivered goods."></i>
            </div>
            <h3 class="display_currency pl-card-val" data-currency_symbol="true">{{ $cogs_val }}</h3>
            <small class="pl-card-sub">Direct product cost (DP)</small>
        </div>

        <!-- Card 7: BASE GROSS PROFIT (Before Company Subsidy) -->
        <div class="pl-card">
            <div class="pl-card-top">
                <span class="pl-card-label">Base Gross Profit</span>
                <span class="pl-pill pl-pill-neutral">{{ number_format($margin_pct, 2) }}%</span>
            </div>
            <h3 class="display_currency pl-card-val" data-currency_symbol="true">{{ $gross_profit }}</h3>
            <small class="pl-card-sub">Trading Sales &minus; COGS</small>
        </div>

        <!-- Card 8: Company Discount / Subsidy (+) -->
        <div class="pl-card">
            <div class="pl-card-top">
                <span class="pl-card-label pl-txt-accent">Co. Discount / Subsidy (+)</span>
                <i class="fa fa-info-circle pl-info-ico pl-txt-accent" data-toggle="tooltip" data-placement="top" title="Company Trade Discount / Subsidy received from Company. (Damage Amount goes to Stock Value by Purchase Price, NOT Profit.)"></i>
            </div>
            <h3 class="display_currency pl-card-val pl-txt-accent" data-currency_symbol="true">{{ $company_discount_recovery }}</h3>
            <small class="pl-card-sub">Received from Company</small>
        </div>

        <!-- Card 9: REALIZED GROSS PROFIT (Matches Dashboard & Company Profitability) -->
        <div class="pl-card pl-card-realized">
            <div class="pl-card-top">
                <span class="pl-card-label pl-txt-accent">Realized Gross Profit</span>
                <span class="pl-pill pl-pill-accent">{{ number_format($realized_gross_margin_pct, 2) }}%</span>
            </div>
            <h3 class="display_currency pl-card-val pl-txt-accent" data-currency_symbol="true">{{ $realized_gross_profit }}</h3>
            <small class="pl-card-sub">Base Gross + Co. Subsidy</small>
        </div>

        <!-- Card 10: NET REALIZED PROFIT (Incl. Other Income - OpEx) -->
        <div class="pl-card pl-card-net">
            <div class="pl-card-top">
                <span class="pl-card-label pl-txt-success">Net Realized Profit</span>
                <span class="pl-pill pl-pill-success">{{ number_format($net_margin_pct, 2) }}%</span>
            </div>
            <h3 class="display_currency pl-card-val pl-txt-success" data-currency_symbol="true">{{ $net_profit }}</h3>
            <small class="pl-card-sub">
                Realized @if($other_incomes != 0)+ ৳{{ number_format($other_incomes, 0) }} other @endif&minus; OpEx
            </small>
        </div>
    </div>
</div>

<!-- AREA 3: OPERATING EXPENSES & OVERHEADS -->
<div class="kpi-cards-screen-wrapper no-print" style="margin-bottom: 14px;">
    <div class="pl-sec-title pl-sec-title-danger">
        <i class="fa fa-money-bill-wave"></i> 3. Expenses &amp; Overheads
    </div>
    <div class="pl-grid-3">
        <!-- Card 11: Business Operating Expenses -->
        <div class="pl-card">
            <div class="pl-card-top">
                <span class="pl-card-label">Operating Expenses</span>
                <i class="fa fa-info-circle pl-info-ico" data-toggle="tooltip" data-placement="top" title="Daily running business expenses (rent, salaries, utilities, marketing)."></i>
            </div>
            <h3 class="display_currency pl-card-val {{ $total_expenses > 0 ? 'pl-txt-danger' : '' }}" data-currency_symbol="true">{{ $total_expenses }}</h3>
            <small class="pl-card-sub">Operational overheads</small>
        </div>

        <!-- Card 12: Freight & Delivery -->
        <div class="pl-card">
            <div class="pl-card-top">
                <span class="pl-card-label">Freight &amp; Shipping</span>
                <i class="fa fa-info-circle pl-info-ico" data-toggle="tooltip" data-placement="top" title="Transport, courier, and shipping charges."></i>
            </div>
            <h3 class="display_currency pl-card-val" data-currency_symbol="true">{{ $freight_charges }}</h3>
            <small class="pl-card-sub">Transport &amp; shipping</small>
        </div>

        <!-- Card 13: Total Expenses -->
        <div class="pl-card pl-card-danger">
            <div class="pl-card-top">
                <span class="pl-card-label pl-txt-danger">Total Expenses</span>
                <i class="fa fa-info-circle pl-info-ico pl-txt-danger" data-toggle="tooltip" data-placement="top" title="Total business expenses deducted to arrive at Net Profit."></i>
            </div>
            <h3 class="display_currency pl-card-val pl-txt-danger" data-currency_symbol="true">{{ $all_expenses }}</h3>
            <small class="pl-card-sub">Deducted from Profit</small>
        </div>
    </div>
</div>

<!-- ==================== SALES WATERFALL RECONCILIATION BAR ==================== -->
<div class="sales-waterfall-box no-print">
    <div class="pl-flow-title">
        <i class="fa fa-stream"></i> Trading &amp; Profit Flow
    </div>
    <div class="pl-flow-items">
        <span class="pl-flow-chip">Gross Sales: <strong class="display_currency" data-currency_symbol="true">{{ $gross_sales }}</strong></span>
        <span class="pl-flow-op">&minus;</span>
        <span class="pl-flow-chip pl-txt-danger">Dealer Disc: <strong class="display_currency" data-currency_symbol="true">{{ $dealer_disc }}</strong></span>
        <span class="pl-flow-op">&minus;</span>
        <span class="pl-flow-chip pl-txt-accent">Co. Disc: <strong class="display_currency" data-currency_symbol="true">{{ $company_disc }}</strong></span>
        <span class="pl-flow-op">=</span>
        <span class="pl-flow-chip">Trading Sales: <strong class="display_currency" data-currency_symbol="true">{{ $trading_sales }}</strong></span>
        <span class="pl-flow-op">&minus;</span>
        <span class="pl-flow-chip">COGS: <strong class="display_currency" data-currency_symbol="true">{{ $cogs_val }}</strong></span>
        <span class="pl-flow-op">=</span>
        <span class="pl-flow-chip">Base Gross Profit: <strong class="display_currency" data-currency_symbol="true">{{ $gross_profit }}</strong></span>
        <span class="pl-flow-op">+</span>
        <span class="pl-flow-chip pl-txt-accent">Co. Discount / Subsidy: <strong class="display_currency" data-currency_symbol="true">{{ $company_discount_recovery }}</strong></span>
        <span class="pl-flow-op">=</span>
        <span class="pl-flow-chip pl-flow-hi-accent">REALIZED GROSS PROFIT: <strong class="display_currency" data-currency_symbol="true">{{ $realized_gross_profit }}</strong> ({{ number_format($realized_gross_margin_pct, 2) }}%)</span>
        @if($additional_income > 0)
        <span class="pl-flow-op">+</span>
        <span class="pl-flow-chip pl-txt-success">Additional Inc. (SR): <strong class="display_currency" data-currency_symbol="true">{{ $additional_income }}</strong></span>
        @endif
        @if(abs($other_incomes_excl_ai) > 0.001)
        <span class="pl-flow-op">+</span>
        <span class="pl-flow-chip pl-txt-success">Other Income: <strong class="display_currency" data-currency_symbol="true">{{ $other_incomes_excl_ai }}</strong></span>
        @endif
        @if(abs($all_expenses) > 0.001)
        <span class="pl-flow-op">&minus;</span>
        <span class="pl-flow-chip pl-txt-danger">OpEx: <strong class="display_currency" data-currency_symbol="true">{{ $all_expenses }}</strong></span>
        @endif
        <span class="pl-flow-op">=</span>
        <span class="pl-flow-chip pl-flow-hi-success">NET REALIZED PROFIT: <strong class="display_currency" data-currency_symbol="true">{{ $net_profit }}</strong></span>
        @if($damage_deduction > 0)
        <span class="pl-flow-chip pl-flow-note">Damage (<strong class="display_currency" data-currency_symbol="true">{{ $damage_deduction }}</strong>) &rarr; Stock Value (PP)</span>
        @endif
    </div>
</div>

<!-- ==================== EXECUTIVE PROFIT SUMMARY STRIP (SCREEN ONLY) ==================== -->
<div class="executive-profit-banner no-print">
    <div class="pl-exec-col">
        <div class="pl-exec-label">Base Gross Profit + Co. Discount / Subsidy</div>
        <div class="pl-exec-eq">
            <span class="display_currency" data-currency_symbol="true">{{ $gross_profit }}</span>
            <span class="pl-exec-plus">+</span>
            <span class="display_currency pl-txt-accent" data-currency_symbol="true">{{ $total_company_recoveries }}</span>
        </div>
        <div class="pl-exec-sub">
            Base margin {{ number_format($margin_pct, 2) }}% &bull; Damage (৳{{ number_format($damage_deduction, 2) }}) &rarr; Stock Capital (PP)
        </div>
    </div>

    <div class="pl-exec-col pl-exec-div">
        <div class="pl-exec-label pl-txt-accent">Realized Gross Profit (Incl. Subsidy)</div>
        <div class="pl-exec-val-row">
            <h2 class="display_currency pl-exec-val pl-txt-accent" data-currency_symbol="true">{{ $realized_gross_profit }}</h2>
            <span class="pl-pill pl-pill-accent">{{ number_format($realized_gross_margin_pct, 2) }}% Margin</span>
        </div>
        <div class="pl-exec-sub">
            Reconciles 100% with Dashboard &amp; Company Profitability Matrix.
        </div>
    </div>

    <div class="pl-exec-col pl-exec-div">
        <div class="pl-exec-label pl-txt-success">Net Realized Profit (Incl. Other Inc. &minus; OpEx)</div>
        <div class="pl-exec-val-row">
            <h2 class="display_currency pl-exec-val pl-txt-success" data-currency_symbol="true">{{ $net_profit }}</h2>
            <span class="pl-pill pl-pill-success">{{ number_format($net_margin_pct, 2) }}% Margin</span>
        </div>
        <div class="pl-exec-sub">
            Includes +৳{{ number_format($other_incomes, 2) }} other/additional income &minus; ৳{{ number_format($all_expenses, 2) }} OpEx.
        </div>
    </div>
</div>

<!-- ==================== 2-COLUMN BREAKDOWN (SCREEN ONLY) ==================== -->
<div class="breakdown-wrapper no-print pl-breakdown-grid">
    <!-- Left Column: Revenue & Company Recoveries Inflow -->
    <div class="pl-panel">
        <div class="pl-panel-head">
            <h4><i class="fa fa-arrow-alt-circle-up pl-txt-success"></i> Revenue &amp; Company Recoveries (Inflow)</h4>
        </div>
        <div class="pl-panel-body">
            <table class="table pl-mini-table">
                <tbody>
                    <tr>
                        <td><strong>Gross Market Sales (Delivered TP)</strong></td>
                        <td class="text-right pl-num"><strong><span class="display_currency" data-currency_symbol="true">{{ $gross_sales }}</span></strong></td>
                    </tr>
                    <tr>
                        <td>Dealer Discount (-) <span class="pl-muted-note">&bull; Dealer Expense</span></td>
                        <td class="text-right pl-num pl-txt-danger">-<span class="display_currency" data-currency_symbol="true">{{ $dealer_disc }}</span></td>
                    </tr>
                    <tr>
                        <td>Company Trade Discount (-) <span class="pl-muted-note">&bull; Company Funded</span></td>
                        <td class="text-right pl-num pl-txt-accent">-<span class="display_currency" data-currency_symbol="true">{{ $company_disc }}</span></td>
                    </tr>
                    <tr>
                        <td>Products Damage Deductions (-) <span class="pl-muted-note">&bull; Stock Capital (PP)</span></td>
                        <td class="text-right pl-num">-<span class="display_currency" data-currency_symbol="true">{{ $damage_deduction }}</span></td>
                    </tr>
                    <tr class="pl-subtotal-row">
                        <td><strong>Net Market Invoiced Deliveries (TP)</strong></td>
                        <td class="text-right pl-num"><strong><span class="display_currency" data-currency_symbol="true">{{ $net_market_sales }}</span></strong></td>
                    </tr>
                    <tr>
                        <td>Trading Sales (Excl. Damage Capital)</td>
                        <td class="text-right pl-num"><strong><span class="display_currency" data-currency_symbol="true">{{ $trading_sales }}</span></strong></td>
                    </tr>
                    <tr>
                        <td>Company Trade Discount Received (+)</td>
                        <td class="text-right pl-num pl-txt-accent">+<span class="display_currency" data-currency_symbol="true">{{ $company_discount_recovery }}</span></td>
                    </tr>
                    <tr style="{{ $additional_income > 0 ? 'background: #f0fdf4;' : '' }}">
                        <td>Additional Income (SR Market Extra) (+)</td>
                        <td class="text-right pl-num pl-txt-success">+<span class="display_currency" data-currency_symbol="true">{{ $additional_income }}</span></td>
                    </tr>
                    <tr>
                        <td>Other Income (Shipping, Purchase Disc. &amp; Recoveries) (+)</td>
                        <td class="text-right pl-num pl-txt-success">+<span class="display_currency" data-currency_symbol="true">{{ $other_incomes_excl_ai }}</span></td>
                    </tr>
                </tbody>
            </table>
        </div>
        <div class="pl-panel-foot">
            <span>TOTAL REALIZED INFLOW &amp; REVENUE</span>
            <span class="pl-num pl-txt-success"><span class="display_currency" data-currency_symbol="true">{{ $realized_revenue + $other_incomes }}</span></span>
        </div>
    </div>

    <!-- Right Column: Costs, Expenses & Outflow -->
    <div class="pl-panel">
        <div class="pl-panel-head">
            <h4><i class="fa fa-arrow-alt-circle-down pl-txt-danger"></i> Product Costs &amp; Operating Expenses (Outflow)</h4>
        </div>
        <div class="pl-panel-body">
            <table class="table pl-mini-table">
                <tbody>
                    <tr>
                        <td><strong>Cost of Goods Sold (Delivered COGS at DP)</strong></td>
                        <td class="text-right pl-num"><strong><span class="display_currency" data-currency_symbol="true">{{ $cogs_val }}</span></strong></td>
                    </tr>
                    <tr>
                        <td>Business Operating Expenses</td>
                        <td class="text-right pl-num {{ $total_expenses > 0 ? 'pl-txt-danger' : '' }}"><span class="display_currency" data-currency_symbol="true">{{ $total_expenses }}</span></td>
                    </tr>
                    <tr>
                        <td>Freight &amp; Delivery Charges</td>
                        <td class="text-right pl-num"><span class="display_currency" data-currency_symbol="true">{{ $freight_charges }}</span></td>
                    </tr>
                </tbody>
            </table>
        </div>
        <div class="pl-panel-foot">
            <span>TOTAL COST &amp; EXPENSES</span>
            <span class="pl-num pl-txt-danger"><span class="display_currency" data-currency_symbol="true">{{ $cogs_val + $all_expenses }}</span></span>
        </div>
    </div>
</div>

<!-- ==================== WAREHOUSE INVENTORY VALUATION (SCREEN ONLY) ==================== -->
<div class="warehouse-valuation-box no-print pl-stock-bar">
    <div class="pl-stock-left">
        <div class="pl-stock-ico">
            <i class="fa fa-warehouse"></i>
        </div>
        <div class="pl-stock-text">
            <strong>Warehouse Capital Valuation (DP):</strong>
            <span>
                Opening: <strong class="display_currency pl-num" data-currency_symbol="true">{{ $opening_stock_total }}</strong> &nbsp;&bull;&nbsp;
                Purchases: <strong class="display_currency pl-num" data-currency_symbol="true">{{ $data['total_purchase'] }}</strong> &nbsp;&bull;&nbsp;
                Product Stock (PP): <strong class="display_currency pl-num" data-currency_symbol="true">{{ $closing_stock_base }}</strong>
                + Damage Capital: <strong class="display_currency pl-num" data-currency_symbol="true">{{ $closing_damage_capital }}</strong>
                @if($damage_deduction > 0)
                    <span class="pl-muted-note">(Period: +<span class="display_currency" data-currency_symbol="true">{{ $damage_deduction }}</span>)</span>
                @endif
                = Total Stock Value (PP): <strong class="display_currency pl-num pl-txt-accent" data-currency_symbol="true">{{ $closing_stock_total }}</strong>
            </span>
        </div>
    </div>
    <a href="{{ action([\App\Http\Controllers\DealershipController::class, 'reportCompanyStock']) }}" class="pl-stock-link">
        <i class="fa fa-boxes"></i> Full Stock Valuation &rarr;
    </a>
</div>

<!-- User-Facing Help & Explanation Box (Compact) -->
<div class="no-print pl-rules-box">
    <strong><i class="fa fa-info-circle pl-txt-accent"></i> Accounting Rules:</strong>
    <span>
        <strong>Dealer Discount</strong> = Dealer expense &bull; 
        <strong>Company Discount</strong> = Reimbursed by Company (Profit Recovery) &bull; 
        <strong>Damage Amount</strong> = Transferred to Stock Value (By Purchase Price) as Capital (NOT Profit) &bull; 
        <strong>Base Gross Profit</strong> = Trading Sales (Excl. Damage) &minus; Delivered COGS &bull; 
        <strong>Realized Gross Profit</strong> = Base Gross Profit + Company Discount / Subsidy (= Realized Revenue &minus; Delivered COGS; matches Dashboard &amp; Company Profitability) &bull; 
        <strong>Net Realized Profit</strong> = Realized Gross Profit + Other/Additional Income &minus; Operating Expenses.
    </span>
</div>

</div>

<script>
    if (typeof $ !== 'undefined' && $.fn.tooltip) {
        $('[data-toggle="tooltip"]').tooltip();
    }
</script>

<style>
/* ==================== GLASS WATER P&L ON-SCREEN LAYOUT ==================== */
.pl-statement-container .pl-sec-title {
    font-size: 11.5px;
    font-weight: 800;
    color: #0e7490;
    text-transform: uppercase;
    letter-spacing: 0.04em;
    margin-bottom: 8px;
    display: flex;
    align-items: center;
    gap: 6px;
}
.pl-statement-container .pl-sec-title-danger {
    color: #b91c1c;
}
.pl-statement-container .pl-grid-5 {
    display: grid;
    grid-template-columns: repeat(5, minmax(0, 1fr));
    gap: 10px;
    align-items: stretch;
}
.pl-statement-container .pl-grid-3 {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 10px;
    align-items: stretch;
}
.pl-statement-container .pl-card {
    background: #ffffff;
    border: 1px solid #d9edf2;
    border-top: 2.5px solid #cbd5e1;
    border-radius: 12px;
    padding: 11px 13px;
    box-shadow: 0 2px 6px rgba(8, 47, 73, 0.04);
    display: flex;
    flex-direction: column;
    height: 100%;
    min-width: 0;
}
.pl-statement-container .pl-card-accent {
    border-top-color: #0891b2;
}
.pl-statement-container .pl-card-danger {
    border-top-color: #dc2626;
    background: #fffcfc;
}
.pl-statement-container .pl-card-realized {
    background: linear-gradient(180deg, #ecfeff 0%, #ffffff 100%);
    border: 1px solid rgba(8, 145, 178, 0.35);
    border-top: 3px solid #0891b2;
}
.pl-statement-container .pl-card-net {
    background: linear-gradient(180deg, #ecfdf5 0%, #ffffff 100%);
    border: 1px solid rgba(5, 150, 105, 0.32);
    border-top: 3px solid #059669;
}
.pl-statement-container .pl-card-top {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    gap: 6px;
    min-height: 28px;
}
.pl-statement-container .pl-card-label {
    font-size: 10.5px;
    font-weight: 800;
    color: #334155;
    text-transform: uppercase;
    line-height: 1.25;
}
.pl-statement-container .pl-info-ico {
    font-size: 12px;
    color: #64748b;
    flex-shrink: 0;
    margin-top: 1px;
}
.pl-statement-container .pl-card-val {
    margin: 6px 0 4px 0;
    font-size: clamp(14px, 1.18vw, 17px);
    font-weight: 800;
    color: #083344;
    line-height: 1.2;
    white-space: nowrap;
    font-variant-numeric: tabular-nums;
}
.pl-statement-container .pl-card-sub {
    margin-top: auto;
    padding-top: 4px;
    font-size: 11px;
    color: #52707d;
    line-height: 1.3;
    display: block;
}
.pl-statement-container .pl-txt-accent { color: #0891b2 !important; }
.pl-statement-container .pl-txt-success { color: #047857 !important; }
.pl-statement-container .pl-txt-danger { color: #dc2626 !important; }
.pl-statement-container .pl-pill {
    font-size: 10px;
    font-weight: 800;
    padding: 2px 7px;
    border-radius: 999px;
    white-space: nowrap;
    flex-shrink: 0;
    font-variant-numeric: tabular-nums;
}
.pl-statement-container .pl-pill-neutral {
    background: #eef4f7;
    color: #334155;
}
.pl-statement-container .pl-pill-accent {
    background: rgba(8, 145, 178, 0.14);
    color: #0e7490;
}
.pl-statement-container .pl-pill-success {
    background: rgba(5, 150, 105, 0.14);
    color: #047857;
}

/* Flow Reconciliation Bar */
.pl-statement-container .sales-waterfall-box {
    background: #f2f9fb;
    border: 1px solid #cce7ee;
    border-radius: 12px;
    padding: 11px 14px;
    margin-bottom: 14px;
}
.pl-statement-container .pl-flow-title {
    font-size: 11px;
    font-weight: 800;
    color: #083344;
    text-transform: uppercase;
    margin-bottom: 6px;
    display: flex;
    align-items: center;
    gap: 6px;
}
.pl-statement-container .pl-flow-title i { color: #0891b2; }
.pl-statement-container .pl-flow-items {
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 5px 6px;
    font-size: 11.5px;
    color: #334155;
    font-variant-numeric: tabular-nums;
}
.pl-statement-container .pl-flow-chip {
    white-space: nowrap;
}
.pl-statement-container .pl-flow-op {
    color: #94a3b8;
    font-weight: 700;
}
.pl-statement-container .pl-flow-hi-accent {
    background: rgba(8, 145, 178, 0.12);
    color: #0e7490;
    padding: 2px 8px;
    border-radius: 6px;
    font-weight: 800;
}
.pl-statement-container .pl-flow-hi-success {
    background: rgba(5, 150, 105, 0.12);
    color: #047857;
    padding: 2px 8px;
    border-radius: 6px;
    font-weight: 800;
}
.pl-statement-container .pl-flow-note {
    background: #fffbeb;
    border: 1px solid #fde68a;
    color: #92400e;
    padding: 1px 7px;
    border-radius: 6px;
    font-size: 11px;
}

/* Executive Summary Strip (3 Equal Columns — No Wrapping Currency) */
.pl-statement-container .executive-profit-banner {
    background: linear-gradient(135deg, #f0f9ff 0%, #ecfeff 50%, #f0fdfa 100%);
    border: 1.5px solid #bae6fd;
    border-radius: 14px;
    padding: 16px 18px;
    margin-bottom: 14px;
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 16px;
    align-items: center;
}
.pl-statement-container .pl-exec-col {
    min-width: 0;
}
.pl-statement-container .pl-exec-div {
    border-left: 1px solid rgba(8, 145, 178, 0.22);
    padding-left: 16px;
}
.pl-statement-container .pl-exec-label {
    font-size: 11px;
    font-weight: 800;
    color: #334155;
    text-transform: uppercase;
    letter-spacing: 0.03em;
    margin-bottom: 6px;
}
.pl-statement-container .pl-exec-eq {
    display: flex;
    align-items: baseline;
    flex-wrap: nowrap;
    gap: 6px;
    font-size: clamp(14px, 1.25vw, 17px);
    font-weight: 800;
    color: #083344;
    white-space: nowrap;
    font-variant-numeric: tabular-nums;
}
.pl-statement-container .pl-exec-plus {
    color: #0891b2;
    font-weight: 900;
}
.pl-statement-container .pl-exec-val-row {
    display: flex;
    align-items: center;
    flex-wrap: nowrap;
    gap: 8px;
}
.pl-statement-container .pl-exec-val {
    margin: 0;
    font-size: clamp(17px, 1.55vw, 22px);
    font-weight: 900;
    line-height: 1.15;
    white-space: nowrap;
    font-variant-numeric: tabular-nums;
}
.pl-statement-container .pl-exec-sub {
    font-size: 11px;
    color: #476876;
    margin-top: 5px;
    line-height: 1.35;
}

/* 2-Column Breakdown Panels & Warehouse Strip */
.pl-statement-container .pl-breakdown-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 12px;
    margin-bottom: 12px;
    align-items: stretch;
}
.pl-statement-container .pl-panel {
    background: #ffffff;
    border: 1px solid #d9edf2;
    border-radius: 13px;
    overflow: hidden;
    box-shadow: 0 2px 8px rgba(8, 47, 73, 0.04);
    display: flex;
    flex-direction: column;
}
.pl-statement-container .pl-panel-head {
    background: linear-gradient(135deg, #f0f9ff 0%, #f4fbfc 100%);
    padding: 10px 14px;
    border-bottom: 1px solid #d9edf2;
}
.pl-statement-container .pl-panel-head h4 {
    margin: 0;
    font-size: 12.5px;
    font-weight: 800;
    color: #083344;
    display: flex;
    align-items: center;
    gap: 7px;
}
.pl-statement-container .pl-panel-body {
    flex: 1;
}
.pl-statement-container .pl-mini-table {
    margin-bottom: 0;
    width: 100%;
    font-size: 12px;
}
.pl-statement-container .pl-panel-foot {
    margin-top: auto;
    background: #eff8fb;
    border-top: 1.5px solid #bae6fd;
    padding: 9px 14px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
    font-weight: 800;
    color: #083344;
    font-size: 12px;
}
.pl-statement-container .pl-mini-table td {
    padding: 7px 14px !important;
    border-top: 1px solid #edf5f7 !important;
    color: #1e3a4c;
    vertical-align: middle;
}
.pl-statement-container .pl-mini-table tbody tr:first-child td {
    border-top: none !important;
}
.pl-statement-container .pl-mini-table .pl-subtotal-row td {
    background: #f6fbfd;
    border-top: 1px solid #cce7ee !important;
    border-bottom: 1px solid #cce7ee !important;
    color: #083344;
}
.pl-statement-container .pl-mini-table .pl-total-row td {
    background: #eff8fb;
    border-top: 1.5px solid #bae6fd !important;
    font-weight: 800;
    color: #083344;
    font-size: 12px;
    padding: 9px 14px !important;
}
.pl-statement-container .pl-num {
    white-space: nowrap;
    font-variant-numeric: tabular-nums;
    font-weight: 700;
}
.pl-statement-container .pl-muted-note {
    font-size: 10.5px;
    color: #64828f;
    font-weight: 500;
}
.pl-statement-container .pl-stock-bar {
    background: #ffffff;
    border: 1px solid #d9edf2;
    border-radius: 12px;
    padding: 10px 14px;
    margin-bottom: 10px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: nowrap;
    gap: 12px;
    box-shadow: 0 2px 6px rgba(8, 47, 73, 0.03);
}
.pl-statement-container .pl-stock-left {
    display: flex;
    align-items: center;
    gap: 10px;
    flex-wrap: nowrap;
    flex: 1;
    min-width: 0;
    font-size: 12px;
    color: #335563;
    line-height: 1.45;
}
.pl-statement-container .pl-stock-ico {
    width: 30px;
    height: 30px;
    border-radius: 8px;
    background: rgba(8, 145, 178, 0.12);
    color: #0891b2;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 13px;
    flex-shrink: 0;
}
.pl-statement-container .pl-stock-text strong:first-child {
    color: #083344;
    margin-right: 6px;
}
.pl-statement-container .pl-stock-link {
    padding: 5px 12px;
    border-radius: 8px;
    background: rgba(8, 145, 178, 0.10);
    border: 1px solid rgba(8, 145, 178, 0.20);
    color: #0891b2 !important;
    font-size: 11.5px;
    font-weight: 700;
    text-decoration: none !important;
    white-space: nowrap;
}
.pl-statement-container .pl-stock-link:hover {
    background: rgba(8, 145, 178, 0.18);
}
.pl-statement-container .pl-rules-box {
    background: rgba(255, 255, 255, 0.78);
    border: 1px solid #d9edf2;
    border-radius: 10px;
    padding: 8px 14px;
    margin-bottom: 8px;
    font-size: 11px;
    color: #52707d;
    line-height: 1.45;
}
.pl-statement-container .pl-rules-box strong:first-child {
    color: #083344;
    margin-right: 4px;
}

@media (max-width: 991px) {
    .pl-statement-container .pl-grid-5 {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
    .pl-statement-container .pl-grid-3,
    .pl-statement-container .pl-breakdown-grid,
    .pl-statement-container .executive-profit-banner {
        grid-template-columns: 1fr;
    }
    .pl-statement-container .pl-exec-div {
        border-left: none;
        border-top: 1px solid rgba(8, 145, 178, 0.22);
        padding-left: 0;
        padding-top: 12px;
    }
}

/* ==================== BULLETPROOF CORPORATE A4 PRINT STYLES ==================== */
@media print {
    @page {
        size: A4 portrait !important;
        margin: 10mm 12mm 10mm 12mm !important;
    }
    html, body {
        background: #ffffff !important;
        font-size: 11px !important;
        color: #0f172a !important;
        margin: 0 !important;
        padding: 0 !important;
        width: 100% !important;
        -webkit-print-color-adjust: exact !important;
        print-color-adjust: exact !important;
    }
    .main-header, .main-sidebar, .content-header, .no-print, .btn, .select2, .box-header-tools, .main-footer, .print_section, .nav-tabs-custom, .kpi-cards-screen-wrapper, .sales-waterfall-box, .executive-profit-banner, .breakdown-wrapper, .warehouse-valuation-box {
        display: none !important;
    }
    .wrapper, .content-wrapper, .content, .row, .pl-statement-container {
        margin: 0 !important;
        padding: 0 !important;
        background: #ffffff !important;
        border: none !important;
        left: 0 !important;
        width: 100% !important;
        box-sizing: border-box !important;
    }
    .print-statement-corporate {
        display: block !important;
        width: 100% !important;
        page-break-inside: auto !important;
    }
    table {
        border-collapse: collapse !important;
        width: 100% !important;
        box-sizing: border-box !important;
    }
}
</style>
