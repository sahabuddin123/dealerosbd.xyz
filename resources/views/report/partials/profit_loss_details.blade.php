@php
    $gross_sales = (float)($data['gross_market_sales'] ?? $data['total_sell'] ?? 0);
    $dealer_disc = (float)($data['dealer_discount'] ?? $data['dealer_own_discount'] ?? 0);
    $company_disc = (float)($data['company_trade_discount'] ?? $data['total_company_subsidies'] ?? 0);
    $damage_deduction = (float)($data['products_damage_deductions'] ?? $data['total_damage_deductions'] ?? 0);
    
    // Net Market Sales (TP)
    $net_market_sales = (float)($data['net_market_sales'] ?? ($gross_sales - $dealer_disc - $company_disc - $damage_deduction));
    
    // Authoritative Delivered COGS at DP
    $cogs_val = (float)($data['realized_cogs'] ?? 0);
    
    // Core Trading Gross Profit = Net Invoiced Sales - Delivered COGS
    $gross_profit = (float)($data['gross_profit'] ?? ($net_market_sales - $cogs_val));
    $margin_pct = $net_market_sales > 0 ? ($gross_profit / $net_market_sales) * 100 : 0;
    
    // Company-Funded Recoveries (Company Trade Discount + Damage Recovery)
    $company_discount_recovery = $company_disc;
    $damage_recovery = $damage_deduction;
    $total_company_recoveries = $company_discount_recovery + $damage_recovery;
    
    // Realized Revenue = Gross Sales - Dealer Discount
    $realized_revenue = (float)($data['realized_revenue'] ?? ($gross_sales - $dealer_disc));
    
    // Expenses (Operating Expenses & Freight/Delivery Outflows) - Stock adjustments are inventory corrections and excluded from P&L
    $total_expenses = (float)($data['total_expense'] ?? 0);
    $freight_charges = (float)(($data['total_purchase_shipping_charge'] ?? 0) + ($data['total_transfer_shipping_charges'] ?? 0));
    $other_outflows = (float)(($data['total_purchase_additional_expense'] ?? 0) + ($data['total_reward_amount'] ?? 0));
    $all_expenses = $total_expenses + $freight_charges + $other_outflows;
    
    // Net Realized Profit = Core Gross Profit + Company Recoveries - Operating Expenses
    $net_profit = (float)($data['net_profit'] ?? ($gross_profit + $total_company_recoveries - $all_expenses));
    $net_margin_pct = $realized_revenue > 0 ? ($net_profit / $realized_revenue) * 100 : ($net_market_sales > 0 ? ($net_profit / $net_market_sales) * 100 : 0);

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
                <td style="padding: 7px 12px; font-size: 12px; font-weight: 600; color: #d97706;">&minus; Damage Deduction <span style="font-size: 10.5px; color: #64748b; font-weight: normal;">(Company Funded)</span></td>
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
                <td style="padding: 7px 12px; font-size: 12px; font-weight: 600; color: #1e293b;">Net Invoiced Sales</td>
                <td style="padding: 7px 12px; font-size: 13px; font-weight: 800; text-align: right; color: #0f172a; font-family: monospace;"><span class="display_currency" data-currency_symbol="true">{{ $net_market_sales }}</span></td>
            </tr>
            <tr style="border-bottom: 1px solid #e2e8f0;">
                <td style="padding: 7px 12px; font-size: 12px; font-weight: 600; color: #6d28d9;">&minus; Delivered COGS <span style="font-size: 10.5px; color: #64748b; font-weight: normal;">(Direct DP Product Cost)</span></td>
                <td style="padding: 7px 12px; font-size: 13px; font-weight: 800; text-align: right; color: #6d28d9; font-family: monospace;">-<span class="display_currency" data-currency_symbol="true">{{ $cogs_val }}</span></td>
            </tr>
            <tr style="background: #eff6ff; border-top: 1.5px solid #2563eb; border-bottom: 2px solid #2563eb;">
                <td style="padding: 9px 12px; font-size: 13px; font-weight: 900; color: #1e40af; text-transform: uppercase;">
                    GROSS PROFIT <span style="font-size: 11px; font-weight: 800; color: #2563eb; margin-left: 10px; border: 1px solid #93c5fd; padding: 2px 7px; border-radius: 4px; background: #ffffff;">Core Trading Margin: {{ number_format($margin_pct, 2) }}%</span>
                </td>
                <td style="padding: 9px 12px; font-size: 15px; font-weight: 900; text-align: right; color: #1d4ed8; font-family: monospace;"><span class="display_currency" data-currency_symbol="true">{{ $gross_profit }}</span></td>
            </tr>
        </tbody>

        <!-- Spacer -->
        <tbody><tr><td colspan="2" style="height: 14px; border: none;"></td></tr></tbody>

        <!-- SECTION 3 — COMPANY RECOVERIES -->
        <thead>
            <tr style="background: #f1f5f9; border-top: 1.5px solid #0f172a; border-bottom: 1.5px solid #0f172a;">
                <th colspan="2" style="padding: 7px 12px; font-size: 12px; font-weight: 900; text-align: left; color: #0f172a; text-transform: uppercase; letter-spacing: 0.5px;">
                    SECTION 3 — COMPANY RECOVERIES
                </th>
            </tr>
        </thead>
        <tbody>
            <tr style="border-bottom: 1px solid #e2e8f0;">
                <td style="padding: 7px 12px; font-size: 12px; font-weight: 600; color: #2563eb;">Company Trade Discount Recovery (+) <span style="font-size: 10.5px; color: #64748b; font-weight: normal;">(Received from Company)</span></td>
                <td style="padding: 7px 12px; font-size: 13px; font-weight: 800; text-align: right; color: #2563eb; font-family: monospace;">+<span class="display_currency" data-currency_symbol="true">{{ $company_discount_recovery }}</span></td>
            </tr>
            <tr style="border-bottom: 1px solid #e2e8f0;">
                <td style="padding: 7px 12px; font-size: 12px; font-weight: 600; color: #d97706;">Damage Recovery (+) <span style="font-size: 10.5px; color: #64748b; font-weight: normal;">(Received from Company)</span></td>
                <td style="padding: 7px 12px; font-size: 13px; font-weight: 800; text-align: right; color: #d97706; font-family: monospace;">+<span class="display_currency" data-currency_symbol="true">{{ $damage_recovery }}</span></td>
            </tr>
            <tr style="background: #f0fdfa; border-top: 1.5px solid #0d9488; border-bottom: 2px solid #0d9488;">
                <td style="padding: 8px 12px; font-size: 12.5px; font-weight: 900; color: #0f766e; text-transform: uppercase;">Total Company Recoveries</td>
                <td style="padding: 8px 12px; font-size: 14px; font-weight: 900; text-align: right; color: #0d9488; font-family: monospace;">+<span class="display_currency" data-currency_symbol="true">{{ $total_company_recoveries }}</span></td>
            </tr>
        </tbody>

        <!-- Spacer -->
        <tbody><tr><td colspan="2" style="height: 14px; border: none;"></td></tr></tbody>

        <!-- SECTION 4 — FINAL PROFIT -->
        <thead>
            <tr style="background: #f1f5f9; border-top: 1.5px solid #0f172a; border-bottom: 1.5px solid #0f172a;">
                <th colspan="2" style="padding: 7px 12px; font-size: 12px; font-weight: 900; text-align: left; color: #0f172a; text-transform: uppercase; letter-spacing: 0.5px;">
                    SECTION 4 — FINAL PROFIT
                </th>
            </tr>
        </thead>
        <tbody>
            <tr style="border-bottom: 1px solid #e2e8f0;">
                <td style="padding: 7px 12px; font-size: 12px; font-weight: 700; color: #1e40af;">Gross Profit</td>
                <td style="padding: 7px 12px; font-size: 13px; font-weight: 800; text-align: right; color: #1d4ed8; font-family: monospace;"><span class="display_currency" data-currency_symbol="true">{{ $gross_profit }}</span></td>
            </tr>
            <tr style="border-bottom: 1px solid #e2e8f0;">
                <td style="padding: 7px 12px; font-size: 12px; font-weight: 700; color: #0d9488;">+ Company Recoveries</td>
                <td style="padding: 7px 12px; font-size: 13px; font-weight: 800; text-align: right; color: #0d9488; font-family: monospace;">+<span class="display_currency" data-currency_symbol="true">{{ $total_company_recoveries }}</span></td>
            </tr>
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
    <div style="font-size: 12px; font-weight: 800; color: #334155; text-transform: uppercase; letter-spacing: 0.5px; margin-bottom: 7px;">
        <i class="fa fa-shopping-cart text-primary" style="margin-right: 5px;"></i> 1. Sales &amp; Invoice Deductions
    </div>
    <div style="display: flex; flex-wrap: wrap; gap: 10px;">
        <!-- Card 1: Gross Sales (TP) -->
        <div style="flex: 1 1 calc(20% - 8px); min-width: 160px;">
            <div style="background: #ffffff; border: 1px solid #cbd5e1; border-top: 3px solid #0f172a; border-radius: 8px; padding: 11px 13px; box-shadow: 0 1px 3px rgba(0,0,0,0.03);">
                <div style="display: flex; justify-content: space-between; align-items: center;">
                    <span style="font-size: 11.5px; font-weight: 700; color: #475569; text-transform: uppercase;">Gross Sales (TP)</span>
                    <i class="fa fa-info-circle text-muted" style="font-size: 12px;" data-toggle="tooltip" data-placement="top" title="Total commercial invoice value of delivered goods at Trade Price (TP) before discounts and deductions."></i>
                </div>
                <h3 class="display_currency" data-currency_symbol="true" style="margin: 4px 0 2px 0; font-size: 18px; font-weight: 900; color: #0f172a;">{{ $gross_sales }}</h3>
                <small style="font-size: 11px; color: #64748b; display: block; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; line-height: 1.3;">Delivered product sales at TP</small>
            </div>
        </div>

        <!-- Card 2: Dealer Discount (-) -->
        <div style="flex: 1 1 calc(20% - 8px); min-width: 160px;">
            <div style="background: #fffafa; border: 1px solid #fecaca; border-top: 3px solid #dc2626; border-radius: 8px; padding: 11px 13px; box-shadow: 0 1px 3px rgba(0,0,0,0.03);">
                <div style="display: flex; justify-content: space-between; align-items: center;">
                    <span style="font-size: 11.5px; font-weight: 700; color: #dc2626; text-transform: uppercase;">Dealer Discount (-)</span>
                    <i class="fa fa-info-circle text-danger" style="font-size: 12px;" data-toggle="tooltip" data-placement="top" title="Dealer-funded sales discount. Dealer's own operational expense, non-recoverable from Company."></i>
                </div>
                <h3 class="display_currency" data-currency_symbol="true" style="margin: 4px 0 2px 0; font-size: 18px; font-weight: 900; color: #b91c1c;">{{ $dealer_disc }}</h3>
                <small style="font-size: 11px; color: #991b1b; display: block; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; line-height: 1.3;">Dealer expense — your cost</small>
            </div>
        </div>

        <!-- Card 3: Company Trade Discount (-) -->
        <div style="flex: 1 1 calc(20% - 8px); min-width: 160px;">
            <div style="background: #eff6ff; border: 1px solid #bfdbfe; border-top: 3px solid #2563eb; border-radius: 8px; padding: 11px 13px; box-shadow: 0 1px 3px rgba(0,0,0,0.03);">
                <div style="display: flex; justify-content: space-between; align-items: center;">
                    <span style="font-size: 11.5px; font-weight: 700; color: #2563eb; text-transform: uppercase;">Company Discount (-)</span>
                    <i class="fa fa-info-circle text-primary" style="font-size: 12px;" data-toggle="tooltip" data-placement="top" title="Principal-funded promotional discount on customer invoice. Reimbursed by Company."></i>
                </div>
                <h3 class="display_currency" data-currency_symbol="true" style="margin: 4px 0 2px 0; font-size: 18px; font-weight: 900; color: #1d4ed8;">{{ $company_disc }}</h3>
                <small style="font-size: 11px; color: #1e40af; display: block; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; line-height: 1.3;">Company funded</small>
            </div>
        </div>

        <!-- Card 4: Damage Deduction (-) -->
        <div style="flex: 1 1 calc(20% - 8px); min-width: 160px;">
            <div style="background: #fffbeb; border: 1px solid #fde68a; border-top: 3px solid #d97706; border-radius: 8px; padding: 11px 13px; box-shadow: 0 1px 3px rgba(0,0,0,0.03);">
                <div style="display: flex; justify-content: space-between; align-items: center;">
                    <span style="font-size: 11.5px; font-weight: 700; color: #b45309; text-transform: uppercase;">Damage Deduction (-)</span>
                    <i class="fa fa-info-circle text-warning" style="font-size: 12px;" data-toggle="tooltip" data-placement="top" title="Damaged goods deducted from customer invoice upon delivery. Reimbursed by Company."></i>
                </div>
                <h3 class="display_currency" data-currency_symbol="true" style="margin: 4px 0 2px 0; font-size: 18px; font-weight: 900; color: #d97706;">{{ $damage_deduction }}</h3>
                <small style="font-size: 11px; color: #92400e; display: block; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; line-height: 1.3;">Company funded</small>
            </div>
        </div>

        <!-- Card 5: Net Invoiced Sales -->
        <div style="flex: 1 1 calc(20% - 8px); min-width: 160px;">
            <div style="background: #ffffff; border: 1px solid #cbd5e1; border-top: 3px solid #334155; border-radius: 8px; padding: 11px 13px; box-shadow: 0 1px 3px rgba(0,0,0,0.03);">
                <div style="display: flex; justify-content: space-between; align-items: center;">
                    <span style="font-size: 11.5px; font-weight: 700; color: #334155; text-transform: uppercase;">Net Invoiced Sales</span>
                    <i class="fa fa-info-circle text-muted" style="font-size: 12px;" data-toggle="tooltip" data-placement="top" title="Actual billed invoice value receivable from retailers [Gross Sales - Dealer Disc - Company Disc - Damage = Net Invoiced Sales]."></i>
                </div>
                <h3 class="display_currency" data-currency_symbol="true" style="margin: 4px 0 2px 0; font-size: 18px; font-weight: 900; color: #0f172a;">{{ $net_market_sales }}</h3>
                <small style="font-size: 11px; color: #64748b; display: block; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; line-height: 1.3;">Billed customer receivables</small>
            </div>
        </div>
    </div>
</div>

<!-- AREA 2: CORE TRADING PROFIT & COMPANY RECOVERIES -->
<div class="kpi-cards-screen-wrapper no-print" style="margin-bottom: 14px;">
    <div style="font-size: 12px; font-weight: 800; color: #166534; text-transform: uppercase; letter-spacing: 0.5px; margin-bottom: 7px;">
        <i class="fa fa-chart-line text-success" style="margin-right: 5px;"></i> 2. Core Trading Profit &amp; Company Recoveries
    </div>
    <div style="display: flex; flex-wrap: wrap; gap: 10px;">
        <!-- Card 6: Delivered COGS (DP Cost) -->
        <div style="flex: 1 1 calc(20% - 8px); min-width: 160px;">
            <div style="background: #f5f3ff; border: 1px solid #ddd6fe; border-top: 3px solid #7c3aed; border-radius: 8px; padding: 11px 13px; box-shadow: 0 1px 3px rgba(0,0,0,0.03);">
                <div style="display: flex; justify-content: space-between; align-items: center;">
                    <span style="font-size: 11px; font-weight: 700; color: #6d28d9; text-transform: uppercase;">Delivered COGS (-)</span>
                    <i class="fa fa-info-circle text-primary" style="font-size: 12px;" data-toggle="tooltip" data-placement="top" title="Direct product cost evaluated at Dealer Purchase Price (DP) for delivered goods."></i>
                </div>
                <h3 class="display_currency" data-currency_symbol="true" style="margin: 4px 0 2px 0; font-size: 17px; font-weight: 900; color: #6d28d9;">{{ $cogs_val }}</h3>
                <small style="font-size: 10.5px; color: #5b21b6; display: block; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; line-height: 1.3;">Direct product cost (DP)</small>
            </div>
        </div>

        <!-- Card 7: GROSS PROFIT (Core Trading Profit) -->
        <div style="flex: 1 1 calc(20% - 8px); min-width: 160px;">
            <div style="background: #0f172a; border: 1px solid #334155; border-top: 3px solid #3b82f6; border-radius: 8px; padding: 11px 13px; box-shadow: 0 1px 3px rgba(0,0,0,0.08); color: #ffffff;">
                <div style="display: flex; justify-content: space-between; align-items: center;">
                    <span style="font-size: 11px; font-weight: 800; color: #93c5fd; text-transform: uppercase;">Gross Profit</span>
                    <span class="badge bg-blue" style="font-size: 10px; padding: 2px 5px;">{{ number_format($margin_pct, 2) }}%</span>
                </div>
                <h3 class="display_currency" data-currency_symbol="true" style="margin: 4px 0 2px 0; font-size: 18px; font-weight: 900; color: #60a5fa; font-family: monospace;">{{ $gross_profit }}</h3>
                <small style="font-size: 10px; color: #cbd5e1; display: block; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; line-height: 1.3;">Net Invoiced Sales &minus; COGS</small>
            </div>
        </div>

        <!-- Card 8: Company Trade Discount Recovery (+) -->
        <div style="flex: 1 1 calc(20% - 8px); min-width: 160px;">
            <div style="background: #eff6ff; border: 1px solid #bfdbfe; border-top: 3px solid #2563eb; border-radius: 8px; padding: 11px 13px; box-shadow: 0 1px 3px rgba(0,0,0,0.03);">
                <div style="display: flex; justify-content: space-between; align-items: center;">
                    <span style="font-size: 11px; font-weight: 700; color: #2563eb; text-transform: uppercase;">Co. Discount Recv. (+)</span>
                    <i class="fa fa-info-circle text-primary" style="font-size: 12px;" data-toggle="tooltip" data-placement="top" title="Company Trade Discount recovery received from Company."></i>
                </div>
                <h3 class="display_currency" data-currency_symbol="true" style="margin: 4px 0 2px 0; font-size: 17px; font-weight: 900; color: #1d4ed8;">{{ $company_discount_recovery }}</h3>
                <small style="font-size: 10.5px; color: #1e40af; display: block; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; line-height: 1.3;">Received from Company</small>
            </div>
        </div>

        <!-- Card 9: Damage Recovery Received (+) -->
        <div style="flex: 1 1 calc(20% - 8px); min-width: 160px;">
            <div style="background: #fffbeb; border: 1px solid #fde68a; border-top: 3px solid #d97706; border-radius: 8px; padding: 11px 13px; box-shadow: 0 1px 3px rgba(0,0,0,0.03);">
                <div style="display: flex; justify-content: space-between; align-items: center;">
                    <span style="font-size: 11px; font-weight: 700; color: #b45309; text-transform: uppercase;">Damage Recv. (+)</span>
                    <i class="fa fa-info-circle text-warning" style="font-size: 12px;" data-toggle="tooltip" data-placement="top" title="Damage deduction recovery received from Company."></i>
                </div>
                <h3 class="display_currency" data-currency_symbol="true" style="margin: 4px 0 2px 0; font-size: 17px; font-weight: 900; color: #d97706;">{{ $damage_recovery }}</h3>
                <small style="font-size: 10.5px; color: #92400e; display: block; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; line-height: 1.3;">Received from Company</small>
            </div>
        </div>

        <!-- Card 10: NET REALIZED PROFIT -->
        <div style="flex: 1 1 calc(20% - 8px); min-width: 160px;">
            <div style="background: #064e3b; border: 1px solid #047857; border-top: 3px solid #34d399; border-radius: 8px; padding: 11px 13px; box-shadow: 0 1px 3px rgba(0,0,0,0.08); color: #ffffff;">
                <div style="display: flex; justify-content: space-between; align-items: center;">
                    <span style="font-size: 11px; font-weight: 800; color: #a7f3d0; text-transform: uppercase;">Net Realized Profit</span>
                    <span class="badge bg-green" style="font-size: 10px; padding: 2px 5px;">{{ number_format($net_margin_pct, 2) }}%</span>
                </div>
                <h3 class="display_currency" data-currency_symbol="true" style="margin: 4px 0 2px 0; font-size: 18px; font-weight: 900; color: #6ee7b7; font-family: monospace;">{{ $net_profit }}</h3>
                <small style="font-size: 10px; color: #a7f3d0; display: block; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; line-height: 1.3;">Gross Profit + Recoveries &minus; OpEx</small>
            </div>
        </div>
    </div>
</div>

<!-- AREA 3: OPERATING EXPENSES & OVERHEADS -->
<div class="kpi-cards-screen-wrapper no-print" style="margin-bottom: 14px;">
    <div style="font-size: 12px; font-weight: 800; color: #991b1b; text-transform: uppercase; letter-spacing: 0.5px; margin-bottom: 7px;">
        <i class="fa fa-money-bill-wave text-danger" style="margin-right: 5px;"></i> 3. Expenses &amp; Overheads
    </div>
    <div style="display: flex; flex-wrap: wrap; gap: 10px;">
        <!-- Card 11: Business Operating Expenses -->
        <div style="flex: 1 1 calc(33.333% - 8px); min-width: 180px;">
            <div style="background: #ffffff; border: 1px solid #cbd5e1; border-top: 3px solid #ef4444; border-radius: 8px; padding: 11px 13px; box-shadow: 0 1px 3px rgba(0,0,0,0.03);">
                <div style="display: flex; justify-content: space-between; align-items: center;">
                    <span style="font-size: 11px; font-weight: 700; color: #475569; text-transform: uppercase;">Operating Expenses</span>
                    <i class="fa fa-info-circle text-muted" style="font-size: 12px;" data-toggle="tooltip" data-placement="top" title="Daily running business expenses (rent, salaries, utilities, marketing)."></i>
                </div>
                <h3 class="display_currency" data-currency_symbol="true" style="margin: 4px 0 2px 0; font-size: 17px; font-weight: 900; color: #b91c1c;">{{ $total_expenses }}</h3>
                <small style="font-size: 10.5px; color: #64748b; display: block; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; line-height: 1.3;">Operational overheads</small>
            </div>
        </div>

        <!-- Card 12: Freight & Delivery -->
        <div style="flex: 1 1 calc(33.333% - 8px); min-width: 180px;">
            <div style="background: #ffffff; border: 1px solid #cbd5e1; border-top: 3px solid #64748b; border-radius: 8px; padding: 11px 13px; box-shadow: 0 1px 3px rgba(0,0,0,0.03);">
                <div style="display: flex; justify-content: space-between; align-items: center;">
                    <span style="font-size: 11px; font-weight: 700; color: #475569; text-transform: uppercase;">Freight &amp; Shipping</span>
                    <i class="fa fa-info-circle text-muted" style="font-size: 12px;" data-toggle="tooltip" data-placement="top" title="Transport, courier, and shipping charges."></i>
                </div>
                <h3 class="display_currency" data-currency_symbol="true" style="margin: 4px 0 2px 0; font-size: 17px; font-weight: 900; color: #334155;">{{ $freight_charges }}</h3>
                <small style="font-size: 10.5px; color: #64748b; display: block; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; line-height: 1.3;">Transport &amp; shipping</small>
            </div>
        </div>

        <!-- Card 13: Total Expenses -->
        <div style="flex: 1 1 calc(33.333% - 8px); min-width: 180px;">
            <div style="background: #fef2f2; border: 1px solid #fecaca; border-top: 3px solid #b91c1c; border-radius: 8px; padding: 11px 13px; box-shadow: 0 1px 3px rgba(0,0,0,0.03);">
                <div style="display: flex; justify-content: space-between; align-items: center;">
                    <span style="font-size: 11px; font-weight: 700; color: #991b1b; text-transform: uppercase;">Total Expenses</span>
                    <i class="fa fa-info-circle text-danger" style="font-size: 12px;" data-toggle="tooltip" data-placement="top" title="Total business expenses deducted to arrive at Net Profit."></i>
                </div>
                <h3 class="display_currency" data-currency_symbol="true" style="margin: 4px 0 2px 0; font-size: 17px; font-weight: 900; color: #991b1b;">{{ $all_expenses }}</h3>
                <small style="font-size: 10.5px; color: #7f1d1d; display: block; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; line-height: 1.3;">Deducted from Profit</small>
            </div>
        </div>
    </div>
</div>

<!-- ==================== SALES WATERFALL RECONCILIATION BAR ==================== -->
<div class="sales-waterfall-box no-print" style="background: #f8fafc; border: 1px solid #cbd5e1; border-radius: 8px; padding: 11px 15px; margin-bottom: 15px;">
    <div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 8px; font-size: 12px;">
        <span style="font-weight: 800; color: #0f172a; text-transform: uppercase;">
            <i class="fa fa-stream text-primary" style="margin-right: 5px;"></i> Trading &amp; Profit Flow:
        </span>
        <div style="display: flex; align-items: center; gap: 7px; flex-wrap: wrap; font-weight: 500;">
            <span>Gross Sales: <strong class="display_currency" data-currency_symbol="true" style="font-weight: 700;">{{ $gross_sales }}</strong></span>
            <span style="color: #dc2626;">&minus; Dealer Disc: <strong class="display_currency" data-currency_symbol="true" style="font-weight: 700;">{{ $dealer_disc }}</strong></span>
            <span style="color: #2563eb;">&minus; Co. Disc: <strong class="display_currency" data-currency_symbol="true" style="font-weight: 700;">{{ $company_disc }}</strong></span>
            <span style="color: #d97706;">&minus; Damage: <strong class="display_currency" data-currency_symbol="true" style="font-weight: 700;">{{ $damage_deduction }}</strong></span>
            <span style="color: #64748b;">=</span>
            <span>Net Invoiced Sales: <strong class="display_currency" data-currency_symbol="true" style="color: #0f172a; font-weight: 800;">{{ $net_market_sales }}</strong></span>
            <span style="color: #6d28d9;">&minus; COGS: <strong class="display_currency" data-currency_symbol="true" style="font-weight: 700;">{{ $cogs_val }}</strong></span>
            <span style="color: #64748b;">=</span>
            <span style="color: #2563eb; font-weight: 800;">GROSS PROFIT: <strong class="display_currency" data-currency_symbol="true" style="font-weight: 900;">{{ $gross_profit }}</strong></span>
            <span style="color: #2563eb;">+ Co. Disc: <strong class="display_currency" data-currency_symbol="true" style="font-weight: 700;">{{ $company_discount_recovery }}</strong></span>
            <span style="color: #d97706;">+ Damage: <strong class="display_currency" data-currency_symbol="true" style="font-weight: 700;">{{ $damage_recovery }}</strong></span>
            <span style="color: #64748b;">=</span>
            <span style="color: #047857; font-weight: 900;">NET REALIZED PROFIT: <strong class="display_currency" data-currency_symbol="true" style="font-weight: 900;">{{ $net_profit }}</strong></span>
        </div>
    </div>
</div>

<!-- ==================== EXECUTIVE PROFIT BANNER (SCREEN ONLY) ==================== -->
<div class="executive-profit-banner no-print" style="background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%); border-radius: 12px; padding: 16px 20px; color: #ffffff; margin-bottom: 16px; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 14px;">
    <div style="flex: 1; min-width: 230px;">
        <div style="font-size: 12px; color: #94a3b8; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px;">
            Gross Profit (Net Invoiced Sales &minus; Delivered COGS)
        </div>
        <div style="display: flex; align-items: baseline; gap: 10px; margin-top: 4px;">
            <h2 style="margin: 0; font-size: 26px; font-weight: 900; color: {{ $gross_profit >= 0 ? '#60a5fa' : '#f87171' }}; font-family: monospace;" class="display_currency" data-currency_symbol="true">
                {{ $gross_profit }}
            </h2>
            <span class="badge bg-blue" style="font-size: 12px; font-weight: 700; padding: 4px 9px; border-radius: 5px;">
                {{ number_format($margin_pct, 2) }}% Margin
            </span>
        </div>
        <div style="font-size: 11.5px; color: #94a3b8; margin-top: 5px;">
            Core trading profit generated before company-funded recoveries.
        </div>
    </div>

    <div style="border-left: 2px solid rgba(255,255,255,0.15); padding-left: 20px; flex: 1; min-width: 230px;">
        <div style="font-size: 12px; color: #a7f3d0; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px;">
            + Company Recoveries (Discount + Damage)
        </div>
        <h3 style="margin: 4px 0 0 0; font-size: 22px; font-weight: 900; color: #34d399; font-family: monospace;" class="display_currency" data-currency_symbol="true">
            {{ $total_company_recoveries }}
        </h3>
        <div style="font-size: 11.5px; color: #94a3b8; margin-top: 3px;">
            Co. Discount (৳{{ number_format($company_discount_recovery, 2) }}) + Damage (৳{{ number_format($damage_recovery, 2) }})
        </div>
    </div>

    <div style="border-left: 2px solid rgba(255,255,255,0.15); padding-left: 20px; flex: 1; min-width: 230px;">
        <div style="font-size: 12px; color: #94a3b8; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px;">
            Net Realized Profit (Gross Profit + Recoveries &minus; OpEx)
        </div>
        <div style="display: flex; align-items: baseline; gap: 10px; margin-top: 4px;">
            <h2 style="margin: 0; font-size: 26px; font-weight: 900; color: {{ $net_profit >= 0 ? '#6ee7b7' : '#fca5a5' }}; font-family: monospace;" class="display_currency" data-currency_symbol="true">
                {{ $net_profit }}
            </h2>
            <span class="badge bg-green" style="font-size: 12px; font-weight: 700; padding: 4px 9px; border-radius: 5px;">
                {{ number_format($net_margin_pct, 2) }}% Margin
            </span>
        </div>
        <div style="font-size: 11.5px; color: #94a3b8; margin-top: 5px;">
            Final net earnings realized after company reimbursement.
        </div>
    </div>
</div>

<!-- ==================== 2-COLUMN BREAKDOWN (SCREEN ONLY) ==================== -->
<div class="breakdown-wrapper no-print" style="margin-bottom: 10px; width: 100%;">
    <table style="width: 100%; border-collapse: collapse; table-layout: fixed; border: none; box-sizing: border-box;">
        <tr>
            <!-- Left Column: Revenue & Company Recoveries Inflow -->
            <td style="width: 50%; vertical-align: top; padding-right: 5px;">
                <div class="box box-solid" style="border: 1px solid #cbd5e1; border-radius: 8px; overflow: hidden; margin-bottom: 0; box-shadow: none;">
                    <div class="box-header with-border" style="background: #f8fafc; padding: 6px 10px; border-bottom: 1px solid #cbd5e1;">
                        <h4 class="box-title" style="font-size: 12.5px; font-weight: 800; color: #0f172a; margin: 0;">
                            <i class="fa fa-arrow-alt-circle-up text-success" style="margin-right: 4px;"></i> Revenue &amp; Company Recoveries (Inflow)
                        </h4>
                    </div>
                    <div class="box-body" style="padding: 0;">
                        <table class="table table-striped table-hover" style="margin-bottom: 0; font-size: 12px; width: 100%; border-collapse: collapse;">
                            <tbody>
                                <tr style="height: 30px;">
                                    <td style="padding: 6px 8px; width: 60%;"><strong>Gross Market Sales (Delivered TP)</strong></td>
                                    <td class="text-right font-bold" style="padding: 6px 8px; width: 40%; white-space: nowrap;"><span class="display_currency" data-currency_symbol="true">{{ $gross_sales }}</span></td>
                                </tr>
                                <tr style="height: 30px;">
                                    <td style="padding: 6px 8px; width: 60%;"><strong>Dealer Discount (-) &bull; <span class="text-danger" style="font-size: 10.5px;">Dealer Expense</span></strong></td>
                                    <td class="text-right font-bold text-danger" style="padding: 6px 8px; width: 40%; white-space: nowrap;">-<span class="display_currency" data-currency_symbol="true">{{ $dealer_disc }}</span></td>
                                </tr>
                                <tr style="height: 30px;">
                                    <td style="padding: 6px 8px; width: 60%;"><strong>Company Trade Discount (-) &bull; <span class="text-primary" style="font-size: 10.5px;">Company Funded</span></strong></td>
                                    <td class="text-right font-bold text-primary" style="padding: 6px 8px; width: 40%; white-space: nowrap;">-<span class="display_currency" data-currency_symbol="true">{{ $company_disc }}</span></td>
                                </tr>
                                <tr style="height: 30px;">
                                    <td style="padding: 6px 8px; width: 60%;"><strong>Products Damage Deductions (-) &bull; <span class="text-warning" style="font-size: 10.5px; color: #d97706;">Company Funded</span></strong></td>
                                    <td class="text-right font-bold text-warning" style="padding: 6px 8px; width: 40%; color: #d97706; white-space: nowrap;">-<span class="display_currency" data-currency_symbol="true">{{ $damage_deduction }}</span></td>
                                </tr>
                                <tr style="background: #f8fafc; font-weight: 700; border-top: 1px solid #e2e8f0; border-bottom: 1px solid #e2e8f0; height: 30px;">
                                    <td style="padding: 6px 8px; width: 60%; color: #0f172a;"><strong>Net Market Invoiced Deliveries (TP)</strong></td>
                                    <td class="text-right font-bold" style="padding: 6px 8px; width: 40%; white-space: nowrap;"><span class="display_currency" data-currency_symbol="true">{{ $net_market_sales }}</span></td>
                                </tr>
                                <tr style="height: 30px;">
                                    <td style="padding: 6px 8px; width: 60%;"><strong>Company Trade Discount Received (+)</strong></td>
                                    <td class="text-right font-bold text-primary" style="padding: 6px 8px; width: 40%; white-space: nowrap;">+<span class="display_currency" data-currency_symbol="true">{{ $company_discount_recovery }}</span></td>
                                </tr>
                                <tr style="height: 30px;">
                                    <td style="padding: 6px 8px; width: 60%;"><strong>Damage Recovery Received (+)</strong></td>
                                    <td class="text-right font-bold text-warning" style="padding: 6px 8px; width: 40%; color: #d97706; white-space: nowrap;">+<span class="display_currency" data-currency_symbol="true">{{ $damage_recovery }}</span></td>
                                </tr>
                                <tr style="height: 30px;">
                                    <td style="padding: 6px 8px; width: 60%;"><strong>Purchase Discounts &amp; Recoveries (+)</strong></td>
                                    <td class="text-right font-bold text-success" style="padding: 6px 8px; width: 40%; white-space: nowrap;">+<span class="display_currency" data-currency_symbol="true">{{ $data['total_purchase_discount'] + $data['total_recovered'] }}</span></td>
                                </tr>
                                <tr style="background: #f1f5f9; font-weight: 800; border-top: 1px solid #cbd5e1; height: 32px;">
                                    <td style="padding: 6px 8px; color: #0f172a; font-size: 12px;">TOTAL REALIZED INFLOW &amp; REVENUE</td>
                                    <td class="text-right font-bold" style="padding: 6px 8px; color: #059669; font-size: 12px; white-space: nowrap;"><span class="display_currency" data-currency_symbol="true">{{ $realized_revenue + $data['total_purchase_discount'] + $data['total_recovered'] }}</span></td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </td>

            <!-- Right Column: Costs, Expenses & Outflow -->
            <td style="width: 50%; vertical-align: top; padding-left: 5px;">
                <div class="box box-solid" style="border: 1px solid #cbd5e1; border-radius: 8px; overflow: hidden; margin-bottom: 0; box-shadow: none;">
                    <div class="box-header with-border" style="background: #f8fafc; padding: 6px 10px; border-bottom: 1px solid #cbd5e1;">
                        <h4 class="box-title" style="font-size: 12.5px; font-weight: 800; color: #0f172a; margin: 0;">
                            <i class="fa fa-arrow-alt-circle-down text-danger" style="margin-right: 4px;"></i> Product Costs &amp; Operating Expenses (Outflow)
                        </h4>
                    </div>
                    <div class="box-body" style="padding: 0;">
                        <table class="table table-striped table-hover" style="margin-bottom: 0; font-size: 12px; width: 100%; border-collapse: collapse;">
                            <tbody>
                                <tr style="height: 30px;">
                                    <td style="padding: 6px 8px; width: 60%;"><strong>Cost of Goods Sold (Delivered COGS at DP)</strong></td>
                                    <td class="text-right font-bold text-purple" style="padding: 6px 8px; width: 40%; color: #6d28d9; white-space: nowrap;"><span class="display_currency" data-currency_symbol="true">{{ $cogs_val }}</span></td>
                                </tr>
                                <tr style="height: 30px;">
                                    <td style="padding: 6px 8px; width: 60%;"><strong>Business Operating Expenses</strong></td>
                                    <td class="text-right font-bold text-danger" style="padding: 6px 8px; width: 40%; white-space: nowrap;"><span class="display_currency" data-currency_symbol="true">{{ $total_expenses }}</span></td>
                                </tr>
                                <tr style="height: 30px;">
                                    <td style="padding: 6px 8px; width: 60%;"><strong>Freight &amp; Delivery Charges</strong></td>
                                    <td class="text-right font-bold text-muted" style="padding: 6px 8px; width: 40%; white-space: nowrap;"><span class="display_currency" data-currency_symbol="true">{{ $freight_charges }}</span></td>
                                </tr>
                                <tr style="background: #f1f5f9; font-weight: 800; border-top: 1px solid #cbd5e1; height: 32px;">
                                    <td style="padding: 6px 8px; color: #0f172a; font-size: 12px;">TOTAL COST &amp; EXPENSES</td>
                                    <td class="text-right font-bold" style="padding: 6px 8px; color: #dc2626; font-size: 12px; white-space: nowrap;"><span class="display_currency" data-currency_symbol="true">{{ $cogs_val + $all_expenses }}</span></td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </td>
        </tr>
    </table>
</div>

<!-- ==================== WAREHOUSE INVENTORY VALUATION (SCREEN ONLY) ==================== -->
<div class="warehouse-valuation-box no-print" style="background: #f8fafc; border: 1px solid #cbd5e1; border-radius: 8px; padding: 8px 12px; margin-bottom: 10px; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 8px;">
    <div style="display: flex; align-items: center; gap: 8px;">
        <div style="width: 24px; height: 24px; border-radius: 4px; background: #e0e7ff; color: #4338ca; display: flex; align-items: center; justify-content: center; font-size: 11px;">
            <i class="fa fa-warehouse"></i>
        </div>
        <div>
            <strong style="color: #0f172a; font-size: 12px;">Warehouse Valuation (DP Cost):</strong>
            <span style="font-size: 11.5px; color: #64748b; margin-left: 6px;">
                Opening: <strong class="display_currency" data-currency_symbol="true" style="color: #0f172a;">{{ $data['opening_stock'] }}</strong> &nbsp;|&nbsp; 
                Purchases: <strong class="display_currency" data-currency_symbol="true" style="color: #0f172a;">{{ $data['total_purchase'] }}</strong> &nbsp;|&nbsp; 
                Closing in Hand: <strong class="display_currency text-primary" data-currency_symbol="true">{{ $data['closing_stock'] }}</strong>
            </span>
        </div>
    </div>
    <div>
        <a href="{{ action([\App\Http\Controllers\DealershipController::class, 'reportCompanyStock']) }}" class="btn btn-xs btn-default text-primary" style="font-weight: 700; font-size: 11.5px; border-radius: 5px; padding: 3px 8px;">
            <i class="fa fa-boxes"></i> Full Stock Valuation &rarr;
        </a>
    </div>
</div>

<!-- User-Facing Help & Explanation Box (Compact) -->
<div class="no-print" style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 6px; padding: 7px 12px; margin-bottom: 8px; font-size: 11px; color: #64748b; line-height: 1.4;">
    <span style="font-weight: 700; color: #334155;"><i class="fa fa-question-circle text-primary"></i> Accounting Rules:</span>
    <span style="margin-left: 4px;">
        <strong>Dealer Discount</strong> = Dealer expense &bull; 
        <strong>Company Discount</strong> = Reimbursed by Company &bull; 
        <strong>Damage Deduction</strong> = Reimbursed by Company &bull; 
        <strong>Gross Profit</strong> = Net Invoiced Sales &minus; Delivered COGS &bull; 
        <strong>Net Realized Profit</strong> = Gross Profit + Company Recoveries &minus; Operating Expenses.
    </span>
</div>

</div>

<script>
    if (typeof $ !== 'undefined' && $.fn.tooltip) {
        $('[data-toggle="tooltip"]').tooltip();
    }
</script>

<style>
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
