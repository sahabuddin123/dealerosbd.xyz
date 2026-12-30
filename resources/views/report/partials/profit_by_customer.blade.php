<div class="table-responsive">
    <table class="table table-bordered table-striped" id="profit_by_customer_table" style="width: 100%;">
        <thead>
            <tr class="bg-gray">
                <th>Retailer / Customer</th>
                <th class="text-right">Total Invoiced Sales (৳)</th>
                <th class="text-right">Purchase Cost (DP ৳)</th>
                <th class="text-right" style="color: #16a34a;">True Profit Generated (৳)</th>
                <th class="text-center">Margin (%)</th>
            </tr>
        </thead>
        <tfoot>
            <tr class="bg-gray font-17 footer-total">
                <td><strong>@lang('sale.total'):</strong></td>
                <td class="footer_total_sales text-right"></td>
                <td class="footer_total_cogs text-right"></td>
                <td class="footer_total text-right" style="color: #16a34a; font-weight: bold;"></td>
                <td></td>
            </tr>
        </tfoot>
    </table>
</div>