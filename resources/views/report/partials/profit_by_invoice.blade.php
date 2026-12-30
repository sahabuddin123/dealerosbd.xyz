<div class="table-responsive">
    <table class="table table-bordered table-striped" id="profit_by_invoice_table" style="width: 100%;">
        <thead>
            <tr class="bg-gray">
                <th>@lang('sale.invoice_no')</th>
                <th>Retailer / Customer</th>
                <th>Date & Time</th>
                <th class="text-right">Invoice Total (৳)</th>
                <th class="text-right" style="color: #2563eb;">Company Subsidy (+)</th>
                <th class="text-right" style="color: #dc2626;">Dealer Disc (-)</th>
                <th class="text-right">Purchase Cost (DP ৳)</th>
                <th class="text-right" style="color: #16a34a;">True Profit (৳)</th>
            </tr>
        </thead>
        <tfoot>
            <tr class="bg-gray font-17 footer-total">
                <td colspan="3"><strong>@lang('sale.total'):</strong></td>
                <td class="footer_total_sales text-right"></td>
                <td class="footer_total_subsidies text-right"></td>
                <td class="footer_total_dealer_disc text-right"></td>
                <td class="footer_total_cogs text-right"></td>
                <td class="footer_total text-right" style="color: #16a34a; font-weight: bold;"></td>
            </tr>
        </tfoot>
    </table>
</div>