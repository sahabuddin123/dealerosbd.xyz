<div class="table-responsive">
    <table class="table table-bordered table-striped" id="profit_by_day_table" style="width: 100%;">
        <thead>
            <tr class="bg-gray">
                <th>@lang('lang_v1.days')</th>
                <th class="text-right">Total Sales (৳)</th>
                <th class="text-right">Purchase Cost (DP ৳)</th>
                <th class="text-right" style="color: #16a34a;">@lang('lang_v1.gross_profit') (৳)</th>
                <th class="text-center">Margin (%)</th>
            </tr>
        </thead>
        <tbody>
            @php
                $tot_day_sales = 0;
                $tot_day_cogs = 0;
                $tot_day_profit = 0;
            @endphp
            @foreach($days as $day)
                @php
                    $d_sale = $sales_by_day[$day] ?? 0;
                    $d_cogs = $cogs_by_day[$day] ?? 0;
                    $d_profit = $profits[$day] ?? 0;
                    $d_margin = $d_sale > 0 ? ($d_profit / $d_sale) * 100 : 0;
                    $tot_day_sales += $d_sale;
                    $tot_day_cogs += $d_cogs;
                    $tot_day_profit += $d_profit;
                @endphp
                <tr>
                    <td><strong>@lang('lang_v1.' . $day)</strong></td>
                    <td class="text-right"><span class="display_currency" data-currency_symbol="true">{{ $d_sale }}</span></td>
                    <td class="text-right"><span class="display_currency" data-currency_symbol="true">{{ $d_cogs }}</span></td>
                    <td class="text-right font-bold text-success">
                        <span class="gross-profit" data-orig-value="{{ $d_profit }}">
                            <span class="display_currency" data-currency_symbol="true">{{ $d_profit }}</span>
                        </span>
                    </td>
                    <td class="text-center">
                        <span class="label {{ $d_margin >= 8 ? 'bg-green' : ($d_margin >= 0 ? 'bg-yellow' : 'bg-red') }}" style="font-size: 11px;">
                            {{ number_format($d_margin, 2) }}%
                        </span>
                    </td>
                </tr>
            @endforeach
        </tbody>
        <tfoot>
            <tr class="bg-gray font-17 footer-total font-bold">
                <td><strong>@lang('sale.total'):</strong></td>
                <td class="text-right"><span class="display_currency" data-currency_symbol="true">{{ $tot_day_sales }}</span></td>
                <td class="text-right"><span class="display_currency" data-currency_symbol="true">{{ $tot_day_cogs }}</span></td>
                <td class="text-right text-success"><span class="display_currency" data-currency_symbol="true">{{ $tot_day_profit }}</span></td>
                <td class="text-center">{{ $tot_day_sales > 0 ? number_format(($tot_day_profit / $tot_day_sales) * 100, 2) : '0.00' }}%</td>
            </tr>
        </tfoot>
    </table>
</div>