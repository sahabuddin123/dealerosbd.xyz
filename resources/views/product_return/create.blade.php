@extends('layouts.app')

@section('title', __('lang_v1.add_product_return'))

@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="box box-primary">
            <div class="box-header with-border">
                <h3 class="box-title">{{ __('lang_v1.add_product_return') }}</h3>
            </div>

            <div class="box-body">
                <div class="row">
                    <div class="col-md-6">
                        <div class="form-group">
                            <label>{{ __('lang_v1.invoice') }} *</label>
                            <select id="invoice_select" style="width:100%"></select>
                        </div>
                    </div>
                </div>

                <div id="invoice_products_section" style="display:none; margin-top:10px;">
                    <h4>{{ __('lang_v1.invoice_products') ?? 'Invoice Products' }}</h4>
                    <div class="table-responsive">
                        <table class="table table-bordered table-striped" id="invoice_products_table">
                            <thead>
                                <tr>
                                    <th>{{ __('lang_v1.product') }}</th>
                                    <th>{{ __('lang_v1.sold_qty') }}</th>
                                    <th>{{ __('lang_v1.return_qty') }}</th>
                                    <th>{{ __('lang_v1.damage_qty') }}</th>
                                    <th>{{ __('lang_v1.returnable_qty') }}</th>
                                    <th>{{ __('lang_v1.action') }}</th>
                                </tr>
                            </thead>
                            <tbody></tbody>
                        </table>
                    </div>

                    <!-- Return Card -->
                    <div id="return_card" class="panel panel-default" style="margin-top:20px; display:none;">
                        <div class="panel-heading"><strong>{{ __('lang_v1.return_details') ?? 'Return Details' }}</strong></div>
                        <div class="panel-body">
                            <form id="return_form">
                                @csrf
                                <input type="hidden" id="r_invoice_id" name="invoice_id">
                                <input type="hidden" id="r_sell_line_id" name="sell_line_id">
                                <input type="hidden" id="r_product_id" name="product_id">
                                <input type="hidden" id="r_variation_id" name="variation_id">

                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label>{{ __('lang_v1.product_name') }}</label>
                                            <input type="text" id="r_product_name" class="form-control" readonly>
                                        </div>
                                    </div>
                                    <div class="col-md-2">
                                        <div class="form-group">
                                            <label>{{ __('lang_v1.sold_qty') }}</label>
                                            <input type="text" id="r_sold_qty" class="form-control" readonly>
                                        </div>
                                    </div>
                                    <div class="col-md-2">
                                        <div class="form-group">
                                            <label>{{ __('lang_v1.already_returned') }}</label>
                                            <input type="text" id="r_already_returned" class="form-control" readonly>
                                        </div>
                                    </div>
                                    <div class="col-md-2">
                                        <div class="form-group">
                                            <label>{{ __('lang_v1.already_damaged') }}</label>
                                            <input type="text" id="r_already_damaged" class="form-control" readonly>
                                        </div>
                                    </div>
                                </div>

                                <div class="row">
                                    <div class="col-md-2">
                                        <div class="form-group">
                                            <label>{{ __('lang_v1.returnable_qty') }}</label>
                                            <input type="text" id="r_returnable_qty" class="form-control" readonly>
                                        </div>
                                    </div>
                                    <div class="col-md-3">
                                        <div class="form-group">
                                            <label>{{ __('lang_v1.return_quantity') }} *</label>
                                            <input type="number" step="0.01" min="0.01" id="r_quantity" name="quantity" class="form-control" required>
                                        </div>
                                    </div>
                                    <div class="col-md-7">
                                        <div class="form-group">
                                            <label>{{ __('lang_v1.remarks') }}</label>
                                            <input type="text" id="r_remarks" name="remarks" class="form-control">
                                        </div>
                                    </div>
                                </div>

                                <div class="row">
                                    <div class="col-md-12 text-right">
                                        <button type="button" id="r_cancel" class="btn btn-default">{{ __('lang_v1.cancel') }}</button>
                                        <button type="button" id="r_save" class="btn btn-primary">{{ __('lang_v1.save') }}</button>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>

                <div class="box-footer">
                    <a href="{{ route('product-return.index') }}" class="btn btn-default">{{ __('lang_v1.cancel') }}</a>
                </div>
            </div>
        </div>
    </div>
</div>

@endsection

@section('javascript')
<script>
$(function() {
    $.ajaxSetup({ headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') } });

    // Invoice select2
    $('#invoice_select').select2({
        ajax: {
            url: '{{ route("product-return.getSales") }}',
            dataType: 'json',
            delay: 250,
            data: function(params) { return { search: params.term }; },
            processResults: function(data) { return { results: data }; }
        },
        placeholder: '{{ __('lang_v1.select_invoice') }}',
        minimumInputLength: 1
    });

    var table = $('#invoice_products_table').DataTable({
        columns: [
            { data: 'product_name' },
            { data: 'quantity' },
            { data: 'quantity_returned' },
            { data: 'quantity_damaged' },
            { data: 'returnable' },
            { data: null, orderable: false, searchable: false }
        ],
        columnDefs: [{
            targets: 5,
            render: function(data, type, row) {
                return '<button class="btn btn-sm btn-primary btn-return">' + '{{ __("lang_v1.return") }}' + '</button>';
            }
        }],
        paging: false,
        searching: false,
        info: false,
        autoWidth: false
    });

    function renderSellLines(invoice_id) {
        $.get('/product-return/get-sell-lines/' + invoice_id, function(res) {
            if (!res.success) return;
            var rows = res.data.map(function(l) {
                var sold = parseFloat(l.quantity) || 0;
                var returned = parseFloat(l.quantity_returned) || 0;
                var damaged = parseFloat(l.quantity_damaged) || 0;
                var returnable = sold - returned - damaged;
                return {
                    id: l.id,
                    product_id: l.product_id,
                    variation_id: l.variation_id,
                    product_name: l.product ? l.product.name : '-',
                    quantity: sold,
                    quantity_returned: returned,
                    quantity_damaged: damaged,
                    returnable: returnable
                };
            });
            table.clear().rows.add(rows).draw();
            $('#invoice_products_section').show();
        });
    }

    // On invoice selected
    $('#invoice_select').on('select2:select', function(e) {
        var invoice_id = e.params.data.id;
        $('#r_invoice_id').val(invoice_id);
        renderSellLines(invoice_id);
    });

    // Handle return button
    $('#invoice_products_table tbody').on('click', '.btn-return', function() {
        var data = table.row($(this).closest('tr')).data();
        if (!data) return;
        $('#r_invoice_id').val($('#invoice_select').val());
        $('#r_sell_line_id').val(data.id);
        $('#r_product_id').val(data.product_id);
        $('#r_variation_id').val(data.variation_id || '');
        $('#r_product_name').val(data.product_name);
        $('#r_sold_qty').val(data.quantity);
        $('#r_already_returned').val(data.quantity_returned);
        $('#r_already_damaged').val(data.quantity_damaged);
        $('#r_returnable_qty').val(data.returnable);
        $('#r_quantity').attr('max', data.returnable);
        $('#r_quantity').val('');
        $('#return_card').show();
        $('html, body').animate({ scrollTop: $('#return_card').offset().top - 100 }, 300);
    });

    // Cancel
    $('#r_cancel').on('click', function() {
        $('#return_card').hide();
    });

    // Save return via existing AJAX endpoint
    $('#r_save').on('click', function() {
        var invoice_id = $('#r_invoice_id').val();
        var sell_line_id = $('#r_sell_line_id').val();
        var quantity = parseFloat($('#r_quantity').val());
        var returnable = parseFloat($('#r_returnable_qty').val());
        var remarks = $('#r_remarks').val();

        if (!quantity || quantity <= 0) { toastr.error('{{ __('lang_v1.return_quantity') }} is required'); return; }
        if (quantity > returnable) { toastr.error('{{ __('lang_v1.return_quantity') }} cannot be greater than returnable quantity'); return; }

        var payload = { invoice_id: invoice_id, sell_line_id: sell_line_id, quantity: quantity, remarks: remarks };

        $.post('/invoice/save-return-from-modal', payload, function(res) {
            if (res && res.success) {
                toastr.success(res.message || 'Return created');
                renderSellLines(invoice_id);
                $('#return_card').hide();
            } else {
                toastr.error(res.message || 'Error');
            }
        }).fail(function(xhr) {
            var msg = 'Error';
            if (xhr.responseJSON && xhr.responseJSON.message) msg = xhr.responseJSON.message;
            toastr.error(msg);
        });
    });

});
</script>
@endsection
