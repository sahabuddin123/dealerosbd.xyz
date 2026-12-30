@extends('layouts.app')

@section('title', __('lang_v1.add_product_damage'))

@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="box box-primary">
            <div class="box-header with-border">
                <h3 class="box-title">{{ __('lang_v1.add_product_damage') }}</h3>
            </div>

            <div class="box-body">
                <div class="row">
                    <div class="col-md-4">
                        <div class="form-group">
                            <label>{{ __('lang_v1.source_type') }} *</label>
                            <select id="source_type" class="form-control">
                                <option value="invoice">{{ __('lang_v1.from_invoice') }}</option>
                                <option value="inventory">{{ __('lang_v1.from_inventory') }}</option>
                            </select>
                        </div>
                    </div>
                    <div class="col-md-8">
                        <div class="form-group">
                            <label>{{ __('lang_v1.invoice') }} *</label>
                            <select id="invoice_select" style="width:100%"></select>
                        </div>
                    </div>
                </div>

                <div id="invoice_products_section" style="display:none;">
                    <h4>{{ __('lang_v1.invoice_products') ?? 'Invoice Products' }}</h4>
                    <div class="table-responsive">
                        <table class="table table-bordered table-striped" id="invoice_products_table">
                            <thead>
                                <tr>
                                    <th>{{ __('lang_v1.product') }}</th>
                                    <th>{{ __('lang_v1.sold_qty') }}</th>
                                    <th>{{ __('lang_v1.return_qty') }}</th>
                                    <th>{{ __('lang_v1.damage_qty') }}</th>
                                    <th>{{ __('lang_v1.available_qty') }}</th>
                                    <th>{{ __('lang_v1.action') }}</th>
                                </tr>
                            </thead>
                            <tbody></tbody>
                        </table>
                    </div>

                    <!-- Damage Card -->
                    <div id="damage_card" class="panel panel-default" style="margin-top:20px; display:none;">
                        <div class="panel-heading"><strong>{{ __('lang_v1.damage_details') ?? 'Damage Details' }}</strong></div>
                        <div class="panel-body">
                            <form id="damage_form">
                                @csrf
                                <input type="hidden" id="d_invoice_id" name="invoice_id">
                                <input type="hidden" id="d_sell_line_id" name="sell_line_id">
                                <input type="hidden" id="d_product_id" name="product_id">
                                <input type="hidden" id="d_variation_id" name="variation_id">

                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label>{{ __('lang_v1.product_name') }}</label>
                                            <input type="text" id="d_product_name" class="form-control" readonly>
                                        </div>
                                    </div>
                                    <div class="col-md-2">
                                        <div class="form-group">
                                            <label>{{ __('lang_v1.sold_qty') }}</label>
                                            <input type="text" id="d_sold_qty" class="form-control" readonly>
                                        </div>
                                    </div>
                                    <div class="col-md-2">
                                        <div class="form-group">
                                            <label>{{ __('lang_v1.already_returned') }}</label>
                                            <input type="text" id="d_already_returned" class="form-control" readonly>
                                        </div>
                                    </div>
                                    <div class="col-md-2">
                                        <div class="form-group">
                                            <label>{{ __('lang_v1.already_damaged') }}</label>
                                            <input type="text" id="d_already_damaged" class="form-control" readonly>
                                        </div>
                                    </div>
                                </div>

                                <div class="row">
                                    <div class="col-md-2">
                                        <div class="form-group">
                                            <label>{{ __('lang_v1.available_qty') }}</label>
                                            <input type="text" id="d_available_qty" class="form-control" readonly>
                                        </div>
                                    </div>
                                    <div class="col-md-3">
                                        <div class="form-group">
                                            <label>{{ __('lang_v1.quantity_damaged') }} *</label>
                                            <input type="number" step="0.01" min="0.01" id="d_quantity" name="quantity" class="form-control" required>
                                        </div>
                                    </div>
                                    <div class="col-md-3">
                                        <div class="form-group">
                                            <label>{{ __('lang_v1.reason') }}</label>
                                            <select id="d_reason_id" name="reason_id" class="form-control">
                                                <option value="">{{ __('lang_v1.select') }}</option>
                                                @foreach($reasons as $reason)
                                                <option value="{{ $reason->id }}">{{ $reason->name }}</option>
                                                @endforeach
                                                <option value="">{{ __('lang_v1.custom_reason') }}</option>
                                            </select>
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="form-group">
                                            <label>{{ __('lang_v1.remarks') }}</label>
                                            <input type="text" id="d_remarks" name="remarks" class="form-control">
                                        </div>
                                    </div>
                                </div>

                                <div class="row">
                                    <div class="col-md-12 text-right">
                                        <button type="button" id="d_cancel" class="btn btn-default">{{ __('lang_v1.cancel') }}</button>
                                        <button type="button" id="d_save" class="btn btn-primary">{{ __('lang_v1.save') }}</button>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>

                <!-- Inventory Mode -->
                <div id="inventory_section" style="display:none;">
                    <h4>{{ __('lang_v1.inventory') ?? 'Inventory' }}</h4>
                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>{{ __('lang_v1.location') }}</label>
                                <select id="inv_location" class="form-control">
                                    <option value="">{{ __('lang_v1.select') }}</option>
                                    @foreach($locations as $location)
                                    <option value="{{ $location->id }}">{{ $location->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="col-md-8">
                            <div class="form-group">
                                <label>{{ __('lang_v1.search_product') }}</label>
                                <select id="inv_product_select" style="width:100%"></select>
                            </div>
                        </div>
                    </div>

                    <div id="inv_product_card" class="panel panel-default" style="margin-top:15px; display:none;">
                        <div class="panel-heading"><strong>{{ __('lang_v1.product_details') ?? 'Product Details' }}</strong></div>
                        <div class="panel-body">
                            <form id="inv_damage_form">
                                @csrf
                                <input type="hidden" id="inv_product_id" name="product_id">
                                <input type="hidden" id="inv_variation_id" name="variation_id">
                                <input type="hidden" id="inv_location_id" name="location_id">

                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label>{{ __('lang_v1.product_name') }}</label>
                                            <input type="text" id="inv_product_name" class="form-control" readonly>
                                        </div>
                                    </div>
                                    <div class="col-md-3">
                                        <div class="form-group">
                                            <label>{{ __('lang_v1.current_stock') }}</label>
                                            <input type="text" id="inv_current_stock" class="form-control" readonly>
                                        </div>
                                    </div>
                                    <div class="col-md-3">
                                        <div class="form-group">
                                            <label>{{ __('lang_v1.location') }}</label>
                                            <input type="text" id="inv_location_name" class="form-control" readonly>
                                        </div>
                                    </div>
                                </div>

                                <div class="row">
                                    <div class="col-md-3">
                                        <div class="form-group">
                                            <label>{{ __('lang_v1.quantity_damaged') }} *</label>
                                            <input type="number" id="inv_quantity" name="quantity" step="0.01" min="0.01" class="form-control" required>
                                        </div>
                                    </div>
                                    <div class="col-md-3">
                                        <div class="form-group">
                                            <label>{{ __('lang_v1.reason') }}</label>
                                            <select id="inv_reason_id" name="reason_id" class="form-control">
                                                <option value="">{{ __('lang_v1.select') }}</option>
                                                @foreach($reasons as $reason)
                                                <option value="{{ $reason->id }}">{{ $reason->name }}</option>
                                                @endforeach
                                                <option value="">{{ __('lang_v1.custom_reason') }}</option>
                                            </select>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label>{{ __('lang_v1.remarks') }}</label>
                                            <input type="text" id="inv_remarks" name="remarks" class="form-control">
                                        </div>
                                    </div>
                                </div>

                                <div class="row">
                                    <div class="col-md-12 text-right">
                                        <button type="button" id="inv_cancel" class="btn btn-default">{{ __('lang_v1.cancel') }}</button>
                                        <button type="button" id="inv_save" class="btn btn-primary">{{ __('lang_v1.save') }}</button>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>

                <div class="box-footer">
                    <a href="{{ route('product-damage.index') }}" class="btn btn-default">{{ __('lang_v1.cancel') }}</a>
                </div>
            </div>
        </div>
    </div>
</div>

@endsection

@section('javascript')
<script>
$(function() {
    // CSRF for AJAX
    $.ajaxSetup({ headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') } });

    // Invoice select2 (search invoices)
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
            { data: 'available' },
            { data: null, orderable: false, searchable: false }
        ],
        columnDefs: [{
            targets: 5,
            render: function(data, type, row) {
                return '<button class="btn btn-sm btn-warning btn-damage">' + '{{ __("lang_v1.add") }}' + ' ' + '{{ __("lang_v1.product_damage") }}' + '</button>';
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
                var available = sold - returned - damaged;
                return {
                    id: l.id,
                    product_id: l.product_id,
                    variation_id: l.variation_id,
                    product_name: l.product ? l.product.name : '-',
                    quantity: sold,
                    quantity_returned: returned,
                    quantity_damaged: damaged,
                    available: available
                };
            });
            table.clear().rows.add(rows).draw();
            $('#invoice_products_section').show();
        });
    }

    // On invoice selected
    $('#invoice_select').on('select2:select', function(e) {
        var invoice_id = e.params.data.id;
        $('#d_invoice_id').val(invoice_id);
        renderSellLines(invoice_id);
    });

    // Handle damage button click (use delegated handler)
    $('#invoice_products_table tbody').on('click', '.btn-damage', function() {
        var data = table.row($(this).closest('tr')).data();
        if (!data) return;
        // Populate card
        $('#d_invoice_id').val($('#invoice_select').val());
        $('#d_sell_line_id').val(data.id);
        $('#d_product_id').val(data.product_id);
        $('#d_variation_id').val(data.variation_id || '');
        $('#d_product_name').val(data.product_name);
        $('#d_sold_qty').val(data.quantity);
        $('#d_already_returned').val(data.quantity_returned);
        $('#d_already_damaged').val(data.quantity_damaged);
        $('#d_available_qty').val(data.available);
        $('#d_quantity').attr('max', data.available);
        $('#d_quantity').val('');
        $('#damage_card').show();
        $('html, body').animate({ scrollTop: $('#damage_card').offset().top - 100 }, 300);
    });

    // Cancel
    $('#d_cancel').on('click', function() {
        $('#damage_card').hide();
    });

    // Save damage via existing AJAX endpoint
    $('#d_save').on('click', function() {
        var invoice_id = $('#d_invoice_id').val();
        var sell_line_id = $('#d_sell_line_id').val();
        var product_id = $('#d_product_id').val();
        var variation_id = $('#d_variation_id').val();
        var quantity = parseFloat($('#d_quantity').val());
        var available = parseFloat($('#d_available_qty').val());
        var reason_id = $('#d_reason_id').val();
        var remarks = $('#d_remarks').val();
        var custom_reason = '';

        if (!quantity || quantity <= 0) { toastr.error('{{ __('lang_v1.quantity_damaged') }} is required'); return; }
        if (quantity > available) { toastr.error('{{ __('lang_v1.quantity_damaged') }} cannot be greater than available'); return; }

        var payload = {
            invoice_id: invoice_id,
            sell_line_id: sell_line_id,
            product_id: product_id,
            variation_id: variation_id,
            quantity: quantity,
            reason_id: reason_id,
            custom_reason: custom_reason,
            remarks: remarks
        };

        $.post('/invoice/save-damage-from-modal', payload, function(res) {
            if (res && res.success) {
                toastr.success(res.message || 'Damage recorded');
                // Refresh table
                renderSellLines(invoice_id);
                // Hide card
                $('#damage_card').hide();
            } else {
                toastr.error(res.message || 'Error');
            }
        }).fail(function(xhr) {
            var msg = 'Error';
            if (xhr.responseJSON && xhr.responseJSON.message) msg = xhr.responseJSON.message;
            toastr.error(msg);
        });
    });

    // Toggle source type
    function toggleSource() {
        var source = $('#source_type').val();
        if (source === 'invoice') {
            $('#invoice_products_section').show();
            $('#inventory_section').hide();
        } else if (source === 'inventory') {
            $('#invoice_products_section').hide();
            $('#inventory_section').show();
        }
    }

    $('#source_type').on('change', function() {
        toggleSource();
    });

    // Initialize state
    toggleSource();

    // Inventory product select2 (depends on selected location)
    function initInvSelect2() {
        $('#inv_product_select').select2({
            ajax: {
                url: '/products/list',
                dataType: 'json',
                delay: 250,
                data: function(params) {
                    return { term: params.term, location_id: $('#inv_location').val() };
                },
                processResults: function(data) {
                    // `data` is array of variation objects from productUtil->filterProduct
                    return { results: data.map(function(item) {
                        return {
                            id: item.variation_id,
                            text: item.name + (item.variation ? ' - ' + item.variation : ''),
                            product_id: item.product_id,
                            variation_id: item.variation_id,
                            qty_available: item.qty_available || item.qty_available === 0 ? item.qty_available : null,
                            name: item.name,
                            variation: item.variation
                        };
                    }) };
                }
            },
            placeholder: '{{ __('lang_v1.search_product') }}',
            minimumInputLength: 1,
            allowClear: true
        });

        $('#inv_product_select').on('select2:select', function(e) {
            var item = e.params.data;
            $('#inv_product_id').val(item.product_id);
            $('#inv_variation_id').val(item.variation_id);
            $('#inv_product_name').val(item.text || (item.name + (item.variation ? ' - ' + item.variation : '')));
            $('#inv_current_stock').val(item.qty_available != null ? item.qty_available : 'N/A');
            var locText = $('#inv_location option:selected').text() || '';
            $('#inv_location_name').val(locText);
            $('#inv_location_id').val($('#inv_location').val());
            $('#inv_product_card').show();
        });
    }

    initInvSelect2();

    // When location changes, reset product select and card
    $('#inv_location').on('change', function() {
        $('#inv_product_select').val(null).trigger('change');
        $('#inv_product_card').hide();
    });

    // Cancel inventory
    $('#inv_cancel').on('click', function() {
        $('#inv_product_card').hide();
    });

    // Save inventory damage
    $('#inv_save').on('click', function() {
        var product_id = $('#inv_product_id').val();
        var variation_id = $('#inv_variation_id').val();
        var location_id = $('#inv_location_id').val();
        var quantity = parseFloat($('#inv_quantity').val());
        var current_stock = parseFloat($('#inv_current_stock').val());
        var reason_id = $('#inv_reason_id').val();
        var remarks = $('#inv_remarks').val();

        if (!product_id || !location_id) { toastr.error('{{ __('lang_v1.select_product') }} and {{ __('lang_v1.select') }} location'); return; }
        if (!quantity || quantity <= 0) { toastr.error('{{ __('lang_v1.quantity_damaged') }} is required'); return; }
        if (!isNaN(current_stock) && quantity > current_stock) { toastr.error('{{ __('lang_v1.quantity_damaged') }} cannot be greater than current stock'); return; }

        var payload = {
            product_id: product_id,
            variation_id: variation_id,
            location_id: location_id,
            quantity: quantity,
            reason_id: reason_id,
            remarks: remarks,
            source_type: 'inventory'
        };

        $.post('/invoice/save-damage-from-modal', payload, function(res) {
            if (res && res.success) {
                toastr.success(res.message || 'Damage recorded');
                // Refresh current stock via variation endpoint if available
                if (variation_id && location_id) {
                    $.get('/pos/variation/' + variation_id + '/' + location_id, function(data) {
                        try {
                            var val = data.qty_available || data.qty_available === 0 ? data.qty_available : null;
                            if (val !== null) {
                                $('#inv_current_stock').val(val);
                            }
                        } catch (e) {
                            // ignore
                        }
                    });
                }
                // Keep on same page and keep card open or hide based on UX
                $('#inv_quantity').val('');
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
