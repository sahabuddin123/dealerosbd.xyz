@extends('layouts.app')
@section('title', 'Discount Report')

@section('content')
<section class="content-header no-print">
    <h1 class="tw-text-xl md:tw-text-3xl tw-font-bold tw-text-black">Discount Report</h1>
</section>

<section class="content no-print">
    @component('components.filters', ['title' => __('report.filters')])
        @include('sell.partials.sell_list_filters')
    @endcomponent

    @component('components.widget', ['class' => 'box-primary'])
        <div class="table-responsive">
            <table class="table table-bordered table-striped ajax_view" id="discount_report_table">
                <thead>
                    <tr>
                        <th>@lang('sale.invoice_no')</th>
                        <th>@lang('messages.date')</th>
                        <th>@lang('sale.customer_name')</th>
                        <th>Dealer Discount</th>
                        <th>Company Discount</th>
                        <th>Total Discount</th>
                    </tr>
                </thead>
            </table>
        </div>
    @endcomponent
</section>
@stop

@section('javascript')
<script type="text/javascript">
    $(document).ready(function() {
        $('#sell_list_filter_date_range').daterangepicker(
            dateRangeSettings,
            function(start, end) {
                $('#sell_list_filter_date_range').val(start.format(moment_date_format) + ' ~ ' + end.format(moment_date_format));
                discount_report_table.ajax.reload();
            }
        );
        $('#sell_list_filter_date_range').on('cancel.daterangepicker', function(ev, picker) {
            $('#sell_list_filter_date_range').val('');
            discount_report_table.ajax.reload();
        });

        discount_report_table = $('#discount_report_table').DataTable({
            processing: true,
            serverSide: true,
            aaSorting: [[1, 'desc']],
            ajax: {
                url: '/reports/discount-report-data',
                data: function(d) {
                    if ($('#sell_list_filter_date_range').val()) {
                        var start = $('#sell_list_filter_date_range').data('daterangepicker').startDate.format('YYYY-MM-DD');
                        var end = $('#sell_list_filter_date_range').data('daterangepicker').endDate.format('YYYY-MM-DD');
                        d.start_date = start;
                        d.end_date = end;
                    }
                    d.location_id = $('#sell_list_filter_location_id').val();
                    d.customer_id = $('#sell_list_filter_customer_id').val();
                    d = __datatable_ajax_callback(d);
                }
            },
            columns: [
                { data: 'invoice_no', name: 'transactions.invoice_no' },
                { data: 'transaction_date', name: 'transactions.transaction_date' },
                { data: 'customer', name: 'c.name' },
                { data: 'dealer_discount_amount', name: 'dealer_discount_amount' },
                { data: 'company_discount_amount', name: 'company_discount_amount' },
                { data: 'total_discount_amount', name: 'total_discount_amount' },
            ],
            fnDrawCallback: function() {
                __currency_convert_recursively($('#discount_report_table'));
            }
        });

        $(document).on('change', '#sell_list_filter_location_id, #sell_list_filter_customer_id', function() {
            discount_report_table.ajax.reload();
        });
    });
</script>
@endsection
