$(document).ready(function() {
    if ($('#dashboard_date_filter').length == 1) {
        var startOfMonth = moment().startOf('month');
        var endOfMonth = moment().endOf('month');
        dateRangeSettings.startDate = startOfMonth;
        dateRangeSettings.endDate = endOfMonth;
        
        $('#dashboard_date_filter span').html(
            startOfMonth.format(moment_date_format) + ' ~ ' + endOfMonth.format(moment_date_format)
        );

        $('#dashboard_date_filter').daterangepicker(dateRangeSettings, function(start, end) {
            $('#dashboard_date_filter span').html(
                start.format(moment_date_format) + ' ~ ' + end.format(moment_date_format)
            );
            update_statistics(start.format('YYYY-MM-DD'), end.format('YYYY-MM-DD'));
            if ($('#quotation_table').length && $('#dashboard_location').length) {
                quotation_datatable.ajax.reload();
            }
        });

        update_statistics(startOfMonth.format('YYYY-MM-DD'), endOfMonth.format('YYYY-MM-DD'));
    }

    $('#dashboard_location').change( function(e) {
        var start = $('#dashboard_date_filter')
                    .data('daterangepicker')
                    .startDate.format('YYYY-MM-DD');

        var end = $('#dashboard_date_filter')
                    .data('daterangepicker')
                    .endDate.format('YYYY-MM-DD');

        update_statistics(start, end);
    });

    //atock alert datatables
    var stock_alert_table = $('#stock_alert_table').DataTable({
        processing: true,
        serverSide: true,
        ordering: false,
        searching: false,
        scrollY:        "75vh",
        scrollX:        true,
        scrollCollapse: true,
        fixedHeader: false,
        dom: 'Btirp',
        ajax: {
            "url": '/home/product-stock-alert',
            "data": function ( d ) {
                if ($('#stock_alert_location').length > 0) {
                    d.location_id = $('#stock_alert_location').val();
                }
            }
        },
        fnDrawCallback: function(oSettings) {
            __currency_convert_recursively($('#stock_alert_table'));
        },
    });

    $('#stock_alert_location').change( function(){
        stock_alert_table.ajax.reload();
    });
    //payment dues datatables
    purchase_payment_dues_table = $('#purchase_payment_dues_table').DataTable({
        processing: true,
        serverSide: true,
        ordering: false,
        searching: false,
        scrollY:        "75vh",
        scrollX:        true,
        scrollCollapse: true,
        fixedHeader: false,
        dom: 'Btirp',
        ajax: {
            "url": '/home/purchase-payment-dues',
            "data": function ( d ) {
                if ($('#purchase_payment_dues_location').length > 0) {
                    d.location_id = $('#purchase_payment_dues_location').val();
                }
            }
        },
        fnDrawCallback: function(oSettings) {
            __currency_convert_recursively($('#purchase_payment_dues_table'));
        },
    });

    $('#purchase_payment_dues_location').change( function(){
        purchase_payment_dues_table.ajax.reload();
    });

    //Sales dues datatables
    sales_payment_dues_table = $('#sales_payment_dues_table').DataTable({
        processing: true,
        serverSide: true,
        ordering: false,
        searching: false,
        scrollY:        "75vh",
        scrollX:        true,
        scrollCollapse: true,
        fixedHeader: false,
        dom: 'Btirp',
        ajax: {
            "url": '/home/sales-payment-dues',
            "data": function ( d ) {
                if ($('#sales_payment_dues_location').length > 0) {
                    d.location_id = $('#sales_payment_dues_location').val();
                }
            }
        },
        fnDrawCallback: function(oSettings) {
            __currency_convert_recursively($('#sales_payment_dues_table'));
        },
    });

    $('#sales_payment_dues_location').change( function(){
        sales_payment_dues_table.ajax.reload();
    });

    //Stock expiry report table
    stock_expiry_alert_table = $('#stock_expiry_alert_table').DataTable({
        processing: true,
        serverSide: true,
        searching: false,
        scrollY:        "75vh",
        scrollX:        true,
        scrollCollapse: true,
        fixedHeader: false,
        dom: 'Btirp',
        ajax: {
            url: '/reports/stock-expiry',
            data: function(d) {
                d.exp_date_filter = $('#stock_expiry_alert_days').val();
            },
        },
        order: [[3, 'asc']],
        columns: [
            { data: 'product', name: 'p.name' },
            { data: 'location', name: 'l.name' },
            { data: 'stock_left', name: 'stock_left' },
            { data: 'exp_date', name: 'exp_date' },
        ],
        fnDrawCallback: function(oSettings) {
            __show_date_diff_for_human($('#stock_expiry_alert_table'));
            __currency_convert_recursively($('#stock_expiry_alert_table'));
        },
    });

    if ($('#quotation_table').length) {
        quotation_datatable = $('#quotation_table').DataTable({
            processing: true,
            serverSide: true,
            fixedHeader:false,
            aaSorting: [[0, 'desc']],
            "ajax": {
                "url": '/sells/draft-dt?is_quotation=1',
                "data": function ( d ) {
                    if ($('#dashboard_location').length > 0) {
                        d.location_id = $('#dashboard_location').val();
                    }
                }
            },
            columnDefs: [ {
                "targets": 4,
                "orderable": false,
                "searchable": false
            } ],
            columns: [
                { data: 'transaction_date', name: 'transaction_date'  },
                { data: 'invoice_no', name: 'invoice_no'},
                { data: 'name', name: 'contacts.name'},
                { data: 'business_location', name: 'bl.name'},
                { data: 'action', name: 'action'}
            ]            
        });
    }
});

function update_statistics(start, end) {
    var location_id = '';
    if ($('#dashboard_location').length > 0) {
        location_id = $('#dashboard_location').val();
    }
    var data = { start: start, end: end, location_id: location_id };
    //get purchase details
    var loader = '<i class="fas fa-sync fa-spin fa-fw margin-bottom"></i>';
    $('.total_purchase').html(loader);
    $('.purchase_due').html(loader);
    $('.total_sell').html(loader);
    $('.invoice_due').html(loader);
    $('.total_expense').html(loader);
    $('.total_purchase_return').html(loader);
    $('.total_sell_return').html(loader);
    $('.net').html(loader);
    $('.dealership_subsidies').html(loader);
    $('.dealership_realized').html(loader);
    $('.dealership_gross_profit').html(loader);
    $('.dealership_margin_pct').html('...');
    $('.dealership_invoices_count').html('...');
    $('.dealership_cogs').html(loader);

    $.ajax({
        method: 'get',
        url: '/home/get-totals',
        dataType: 'json',
        data: data,
        success: function(data) {
            //purchase details
            $('.total_purchase').html(__currency_trans_from_en(data.total_purchase, true));
            $('.purchase_due').html(__currency_trans_from_en(data.purchase_due, true));

            //sell details
            $('.total_sell').html(__currency_trans_from_en(data.total_sell, true));
            $('.invoice_due').html(__currency_trans_from_en(data.invoice_due, true));
            //expense details
            $('.total_expense').html(__currency_trans_from_en(data.total_expense, true));
            var total_purchase_return = data.total_purchase_return - data.total_purchase_return_paid;
            $('.total_purchase_return').html(__currency_trans_from_en(total_purchase_return, true));
            var total_sell_return_due = data.total_sell_return - data.total_sell_return_paid;
            $('.total_sell_return').html(__currency_trans_from_en(total_sell_return_due, true));
            $('.total_sr').html(__currency_trans_from_en(data.total_sell_return, true));
            $('.total_srp').html(__currency_trans_from_en(data.total_sell_return_paid, true));
            $('.total_pr').html(__currency_trans_from_en(data.total_purchase_return, true));
            $('.total_prp').html(__currency_trans_from_en(data.total_purchase_return_paid, true));
            $('.net').html(__currency_trans_from_en(data.net, true));

            // Dealership OS metrics
            $('.dealership_subsidies').html(__currency_trans_from_en(data.total_principal_recovery, true));
            $('.principal_realized_badge').html(__currency_trans_from_en(data.realized_subsidies, true));
            $('.principal_outstanding_badge').html(__currency_trans_from_en(data.outstanding_claims, true));
            $('.dealership_realized').html(__currency_trans_from_en(data.realized_revenue, true));
            $('.dealership_gross_profit').html(__currency_trans_from_en(data.true_gross_profit, true));
            $('.dealership_margin_pct').html(data.margin_pct + '%');
            $('.dealership_invoices_count').html(data.invoices_delivered_count);
            $('.dealership_cogs').html(__currency_trans_from_en(data.total_cogs, true));

            if (data.true_gross_profit >= 0) {
                $('.dealership_gross_profit').removeClass('text-danger').addClass('text-success');
                $('.dealership_margin_badge').css('background-color', '#16a34a');
            } else {
                $('.dealership_gross_profit').removeClass('text-success').addClass('text-danger');
                $('.dealership_margin_badge').css('background-color', '#dc2626');
            }

            // assign tooltip total_sell_return 
            var total_srp_el = $('#total_srp');
            if (total_srp_el.length > 0) {
                var lang = total_srp_el.attr('data-value') || total_srp_el.data('value');
                if (lang && typeof lang === 'string' && lang.indexOf('-') !== -1) {
                    var splitlang = lang.split('-');
                    var newContent = "<p class='mb-0 text-muted fs-10 mt-5'>" + (splitlang[0] || '') + ": <span class=''>" + __currency_trans_from_en(data.total_sell_return, true) + "</span><br>" + (splitlang[1] || '') + ": <span class=''>" + __currency_trans_from_en(data.total_sell_return_paid, true) + "</span></p>";
                    total_srp_el.attr('data-content', newContent);
                }
            }
            
            // assign tooltip total_purchase_return 
            var total_prp_el = $('#total_prp');
            if (total_prp_el.length > 0) {
                var pr_lang = total_prp_el.attr('data-value') || total_prp_el.data('value');
                if (pr_lang && typeof pr_lang === 'string' && pr_lang.indexOf('-') !== -1) {
                    var pr_splitlang = pr_lang.split('-');
                    var newContent = "<p class='mb-0 text-muted fs-10 mt-5'>" + (pr_splitlang[0] || '') + ": <span class=''>" + __currency_trans_from_en(data.total_purchase_return, true) + "</span><br>" + (pr_splitlang[1] || '') + ": <span class=''>" + __currency_trans_from_en(data.total_purchase_return_paid, true) + "</span></p>";
                    total_prp_el.attr('data-content', newContent);
                }
            }
        },
    });
}
