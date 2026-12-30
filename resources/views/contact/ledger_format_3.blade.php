@php
    $for_pdf = !empty($for_pdf);
    $currency_symbol = session('currency')['symbol'] ?? '৳';
    $beginning_balance = (float)($ledger_details['beginning_balance'] ?? 0);
    $total_invoice = (float)($ledger_details['total_invoice'] ?? 0);
    $total_purchase = (float)($ledger_details['total_purchase'] ?? 0);
    $total_paid = (float)($ledger_details['total_paid'] ?? 0);
    $balance_due = (float)($ledger_details['balance_due'] ?? $ledger_details['total_due'] ?? 0);
    $ledger_discount = (float)($ledger_details['ledger_discount'] ?? $ledger_details['total_discount'] ?? 0);
    $damage_amount = (float)($ledger_details['products_damage_amount'] ?? 0);
    $company_discount = (float)($ledger_details['company_discount_amount'] ?? 0);
    $dealer_discount = (float)($ledger_details['dealer_discount_amount'] ?? 0);
    $advance_balance = (float)($contact->balance ?? 0) - (float)($ledger_details['total_reverse_payment'] ?? 0);
    $net_due = $balance_due - $ledger_discount;
@endphp

<!-- Format 3 Customer Account Statement -->
<div class="ledger-format-3-container" id="ledger_format_3_content">
    <style>
        .ledger-format-3-container {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif;
            color: #1e293b;
            background: #ffffff;
            padding: {{ $for_pdf ? '0' : '5px 0 15px 0' }};
        }
        .f3-header-card {
            background: #f8fafc;
            border: 1px solid #cbd5e1;
            border-radius: 6px;
            padding: 12px 16px;
            margin-bottom: 14px;
        }
        .f3-avatar-circle {
            width: 42px;
            height: 42px;
            border-radius: 50%;
            background: #0284c7;
            color: #ffffff;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 18px;
            font-weight: 700;
            margin-right: 12px;
            float: left;
        }
        .f3-status-badge {
            display: inline-block;
            padding: 3px 10px;
            font-size: 11px;
            font-weight: 700;
            border-radius: 4px;
            letter-spacing: 0.3px;
        }
        .f3-status-due {
            background: #fef2f2;
            color: #dc2626;
            border: 1px solid #fecaca;
        }
        .f3-status-advance {
            background: #f0fdf4;
            color: #16a34a;
            border: 1px solid #bbf7d0;
        }
        .f3-status-settled {
            background: #f0f9ff;
            color: #0284c7;
            border: 1px solid #bae6fd;
        }
        .f3-kpi-grid {
            display: flex;
            flex-wrap: nowrap;
            gap: 8px;
            margin-bottom: 15px;
        }
        .f3-kpi-card {
            background: #ffffff;
            border: 1px solid #cbd5e1;
            border-radius: 6px;
            padding: 8px 10px;
            box-shadow: 0 1px 2px rgba(0, 0, 0, 0.03);
            flex: 1 1 0;
            min-width: 0;
        }
        .f3-kpi-card.hero-due {
            background: #fff5f5;
            border-color: #fca5a5;
        }
        .f3-kpi-card.hero-settled {
            background: #f0fdf4;
            border-color: #86efac;
        }
        .f3-kpi-label {
            font-size: 10px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.4px;
            color: #64748b;
            margin-bottom: 3px;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .f3-kpi-value {
            font-size: 14px;
            font-weight: 700;
            color: #0f172a;
            white-space: nowrap;
        }
        .f3-kpi-card.hero-due .f3-kpi-value {
            color: #b91c1c;
            font-size: 16px;
        }
        .f3-kpi-card.hero-settled .f3-kpi-value {
            color: #15803d;
            font-size: 16px;
        }
        .f3-table-wrapper {
            background: #ffffff;
            border: 1px solid #cbd5e1;
            border-radius: 6px;
            overflow-x: auto;
            box-shadow: 0 1px 3px rgba(0,0,0,0.03);
        }
        .f3-statement-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 11px;
        }
        .f3-statement-table thead th {
            background: #0f172a;
            color: #f8fafc;
            font-weight: 700;
            font-size: 10px;
            text-transform: uppercase;
            letter-spacing: 0.4px;
            padding: 8px 6px;
            border: 1px solid #334155;
            white-space: nowrap;
        }
        .f3-statement-table tbody tr.f3-tx-row {
            border-bottom: 1px solid #cbd5e1;
        }
        .f3-statement-table tbody tr.f3-tx-row:hover {
            background: #f8fafc;
        }
        .f3-statement-table tbody tr.f3-tx-row.f3-row-sell {
            background: #ffffff;
        }
        .f3-statement-table tbody tr.f3-tx-row.f3-row-payment {
            background: #f8fafc;
        }
        .f3-statement-table tbody tr.f3-tx-row.f3-row-return {
            background: #fffbeb;
        }
        .f3-statement-table td {
            padding: 7px 6px;
            vertical-align: middle;
            border: 1px solid #e2e8f0;
        }
        .f3-pill {
            display: inline-block;
            padding: 2px 6px;
            border-radius: 4px;
            font-size: 10px;
            font-weight: 600;
            white-space: nowrap;
        }
        .f3-pill-sell { background: #e0f2fe; color: #0369a1; }
        .f3-pill-payment { background: #dcfce7; color: #15803d; }
        .f3-pill-return { background: #fef3c7; color: #b45309; }
        .f3-pill-ob { background: #f1f5f9; color: #475569; }
        .f3-pill-discount { background: #f3e8ff; color: #7e22ce; }
        
        .f3-status-paid { color: #16a34a; font-weight: 600; }
        .f3-status-partial { color: #d97706; font-weight: 600; }
        .f3-status-due { color: #dc2626; font-weight: 600; }

        .f3-btn-toggle-products {
            background: #f1f5f9;
            border: 1px solid #cbd5e1;
            color: #0f172a;
            padding: 2px 6px;
            border-radius: 4px;
            font-size: 10px;
            font-weight: 600;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 3px;
            white-space: nowrap;
        }
        .f3-btn-toggle-products:hover {
            background: #e2e8f0;
        }
        .f3-product-drawer {
            display: {{ $for_pdf ? 'table-row' : 'none' }};
            background: #f8fafc;
        }

        @if($for_pdf)
            body { font-size: 9pt; color: #0f172a; }
            table { width: 100%; border-collapse: collapse; }
            .f3-kpi-grid { display: table; width: 100%; table-layout: fixed; }
            .f3-kpi-card { display: table-cell; vertical-align: top; border: 1px solid #cbd5e1; padding: 5px 6px; }
            .f3-statement-table th { background: #0f172a; color: #ffffff; padding: 5px 4px; font-size: 8.5pt; }
            .f3-statement-table td { padding: 4px 5px; font-size: 8.5pt; }
            .f3-col-details { display: none !important; }
        @endif
    </style>

    <!-- Statement Header -->
    <div class="f3-header-card">
        <table style="width: 100%; border: none; border-collapse: collapse;">
            <tr>
                <td style="width: 60%; border: none; vertical-align: top; padding: 0;">
                    @if(!$for_pdf)
                        <div class="f3-avatar-circle">
                            {{ strtoupper(substr($contact->name ?? 'C', 0, 1)) }}
                        </div>
                    @endif
                    <div>
                        <h3 style="margin: 0 0 3px 0; font-size: 16px; font-weight: 700; color: #0f172a;">
                            {{ $contact->name }}
                            <span style="font-size: 11px; font-weight: 600; color: #64748b; margin-left: 4px;">({{ $contact->contact_id ?? 'N/A' }})</span>
                        </h3>
                        <div style="font-size: 11px; color: #475569; line-height: 1.3;">
                            @if(!empty($contact->mobile))
                                <span><strong>Phone:</strong> {{ $contact->mobile }}</span> &nbsp;|&nbsp;
                            @endif
                            @if(!empty($contact->email))
                                <span><strong>Email:</strong> {{ $contact->email }}</span> &nbsp;|&nbsp;
                            @endif
                            <span><strong>Address:</strong> {!! $contact->contact_address ?? 'N/A' !!}</span>
                        </div>
                    </div>
                </td>
                <td style="width: 40%; border: none; vertical-align: top; text-align: right; padding: 0;">
                    <div style="margin-bottom: 4px;">
                        @if($net_due > 0)
                            <span class="f3-status-badge f3-status-due">
                                Outstanding Due: @format_currency($net_due)
                            </span>
                        @elseif($net_due < 0)
                            <span class="f3-status-badge f3-status-advance">
                                Advance Available: @format_currency(abs($net_due))
                            </span>
                        @else
                            <span class="f3-status-badge f3-status-settled">
                                Account Settled
                            </span>
                        @endif
                    </div>
                    <div style="font-size: 11px; color: #64748b; line-height: 1.3;">
                        <strong style="color: #0f172a; font-size: 12px;">{{ $contact->business->name ?? '' }}</strong>
                        @if(!empty($location))
                            &bull; {{ $location->name }}
                        @endif
                        <br>
                        <span>Statement Period: <strong>{{ $ledger_details['start_date'] ?? '' }}</strong> to <strong>{{ $ledger_details['end_date'] ?? '' }}</strong></span>
                    </div>
                </td>
            </tr>
        </table>
    </div>

    <!-- Account Summary KPI Cards -->
    <div class="f3-kpi-grid">
        <div class="f3-kpi-card">
            <div class="f3-kpi-label">@lang('lang_v1.opening_balance')</div>
            <div class="f3-kpi-value">@format_currency($beginning_balance)</div>
        </div>

        @if($contact->type == 'customer' || $contact->type == 'both')
            <div class="f3-kpi-card">
                <div class="f3-kpi-label">@lang('lang_v1.total_invoice')</div>
                <div class="f3-kpi-value">@format_currency($total_invoice)</div>
            </div>
        @endif

        @if($contact->type == 'supplier' || $contact->type == 'both')
            <div class="f3-kpi-card">
                <div class="f3-kpi-label">@lang('report.total_purchase')</div>
                <div class="f3-kpi-value">@format_currency($total_purchase)</div>
            </div>
        @endif

        @if($dealer_discount > 0)
            <div class="f3-kpi-card">
                <div class="f3-kpi-label">Dealer Disc</div>
                <div class="f3-kpi-value" style="color: #0284c7;">@format_currency($dealer_discount)</div>
            </div>
        @endif

        @if($company_discount > 0)
            <div class="f3-kpi-card">
                <div class="f3-kpi-label">Company Disc</div>
                <div class="f3-kpi-value" style="color: #7e22ce;">@format_currency($company_discount)</div>
            </div>
        @endif

        @if($damage_amount > 0)
            <div class="f3-kpi-card">
                <div class="f3-kpi-label">Damage</div>
                <div class="f3-kpi-value" style="color: #ea580c;">@format_currency($damage_amount)</div>
            </div>
        @endif

        @if($ledger_discount > 0)
            <div class="f3-kpi-card">
                <div class="f3-kpi-label">Ledger Disc</div>
                <div class="f3-kpi-value" style="color: #6366f1;">@format_currency($ledger_discount)</div>
            </div>
        @endif

        <div class="f3-kpi-card">
            <div class="f3-kpi-label">@lang('sale.total_paid')</div>
            <div class="f3-kpi-value" style="color: #16a34a;">@format_currency($total_paid)</div>
        </div>

        <div class="f3-kpi-card {{ $net_due > 0 ? 'hero-due' : 'hero-settled' }}">
            <div class="f3-kpi-label" style="color: {{ $net_due > 0 ? '#dc2626' : '#16a34a' }};">
                {{ $net_due >= 0 ? __('lang_v1.balance_due') : 'Advance' }}
            </div>
            <div class="f3-kpi-value">
                @format_currency(abs($net_due))
            </div>
        </div>
    </div>

    <!-- Statement Table -->
    <div class="f3-table-wrapper">
        <table class="f3-statement-table" id="f3_statement_table">
            <thead>
                <tr>
                    <th width="12%">@lang('lang_v1.date')</th>
                    <th width="11%">Ref / Invoice</th>
                    <th width="7%">@lang('lang_v1.type')</th>
                    <th width="8%">Status</th>
                    <th width="8%" class="text-right">Dealer Disc</th>
                    <th width="9%" class="text-right">Company Disc</th>
                    <th width="8%" class="text-right">Damage</th>
                    <th width="11%" class="text-right">@lang('account.debit')</th>
                    <th width="11%" class="text-right">@lang('account.credit')</th>
                    <th width="12%" class="text-right">@lang('lang_v1.balance')</th>
                    @if(!$for_pdf)
                        <th width="5%" class="text-center f3-col-details">Details</th>
                    @endif
                </tr>
            </thead>
            <tbody>
                @forelse($ledger_details['ledger'] as $index => $data)
                    @php
                        $tx_type = $data['transaction_type'] ?? '';
                        $is_sell = ($tx_type == 'sell');
                        $is_purchase = ($tx_type == 'purchase');
                        $is_payment = ($tx_type == 'payment' || ($data['type'] ?? '') == __('lang_v1.payment') || ($data['type'] ?? '') == 'Payment');
                        $is_return = in_array($tx_type, ['sell_return', 'purchase_return']);
                        $is_ob = ($tx_type == 'opening_balance' || ($data['type'] ?? '') == __('lang_v1.opening_balance'));

                        $row_class = 'f3-tx-row';
                        if ($is_sell) $row_class .= ' f3-row-sell';
                        elseif ($is_payment) $row_class .= ' f3-row-payment';
                        elseif ($is_return) $row_class .= ' f3-row-return';

                        $row_dealer_disc = (float)($data['dealer_discount_amount'] ?? 0);
                        $row_company_disc = (float)($data['company_discount_amount'] ?? 0);
                        $row_damage = (float)($data['products_damage_amount'] ?? 0);

                        $sell_lines_count = !empty($data['sell_lines']) ? count($data['sell_lines']) : 0;
                        $purchase_lines_count = !empty($data['purchase_lines']) ? count($data['purchase_lines']) : 0;
                        $has_lines = ($sell_lines_count > 0 || $purchase_lines_count > 0);
                        $drawer_id = 'drawer_' . ($data['transaction_id'] ?? $index);
                        $total_cols = $for_pdf ? 10 : 11;
                    @endphp

                    <tr class="{{ $row_class }}">
                        <td>
                            <strong>{{ @format_datetime($data['date']) }}</strong>
                            @if(!empty($data['location']))
                                <br><small style="color: #64748b;">{{ $data['location'] }}</small>
                            @endif
                        </td>
                        <td>
                            <strong>{{ $data['ref_no'] ?? '--' }}</strong>
                            @if(!empty($data['payment_method']))
                                <br><small style="color: #64748b;">{{ $data['payment_method'] }}</small>
                            @endif
                        </td>
                        <td>
                            @if($is_sell)
                                <span class="f3-pill f3-pill-sell">Sale</span>
                            @elseif($is_payment)
                                <span class="f3-pill f3-pill-payment">Payment</span>
                            @elseif($is_return)
                                <span class="f3-pill f3-pill-return">Return</span>
                            @elseif($is_ob)
                                <span class="f3-pill f3-pill-ob">Opening Bal</span>
                            @else
                                <span class="f3-pill f3-pill-ob">{{ $data['type'] ?? 'General' }}</span>
                            @endif
                        </td>
                        <td>
                            @if(!empty($data['payment_status']))
                                @php
                                    $ps = strtolower($data['payment_status']);
                                    $ps_class = 'f3-status-due';
                                    if(str_contains($ps, 'paid')) $ps_class = 'f3-status-paid';
                                    elseif(str_contains($ps, 'partial')) $ps_class = 'f3-status-partial';
                                @endphp
                                <span class="{{ $ps_class }}">{{ ucfirst($data['payment_status']) }}</span>
                            @else
                                <span class="text-muted">--</span>
                            @endif
                        </td>
                        <td class="text-right">
                            @if($row_dealer_disc > 0)
                                <span style="color: #0284c7; font-weight: 600;">@format_currency($row_dealer_disc)</span>
                            @else
                                <span style="color: #94a3b8;">-</span>
                            @endif
                        </td>
                        <td class="text-right">
                            @if($row_company_disc > 0)
                                <span style="color: #7e22ce; font-weight: 600;">@format_currency($row_company_disc)</span>
                            @else
                                <span style="color: #94a3b8;">-</span>
                            @endif
                        </td>
                        <td class="text-right">
                            @if($row_damage > 0)
                                <span style="color: #ea580c; font-weight: 600;">@format_currency($row_damage)</span>
                            @else
                                <span style="color: #94a3b8;">-</span>
                            @endif
                        </td>
                        <td class="text-right">
                            @if($data['debit'] !== '' && $data['debit'] !== null)
                                <strong style="color: #0f172a;">@format_currency($data['debit'])</strong>
                            @else
                                <span style="color: #94a3b8;">-</span>
                            @endif
                        </td>
                        <td class="text-right">
                            @if($data['credit'] !== '' && $data['credit'] !== null)
                                <strong style="color: #16a34a;">@format_currency($data['credit'])</strong>
                            @else
                                <span style="color: #94a3b8;">-</span>
                            @endif
                        </td>
                        <td class="text-right">
                            <strong style="font-size: 11px;">{{ $data['balance'] ?? '--' }}</strong>
                        </td>
                        @if(!$for_pdf)
                            <td class="text-center f3-col-details">
                                @if($has_lines)
                                    <button type="button" class="f3-btn-toggle-products" data-target="#{{ $drawer_id }}" title="Toggle Items">
                                        <i class="fas fa-box-open"></i> {{ $sell_lines_count ?: $purchase_lines_count }} <i class="fas fa-chevron-down"></i>
                                    </button>
                                @elseif(!empty($data['others']))
                                    <small class="text-muted">{!! $data['others'] !!}</small>
                                @else
                                    <span class="text-muted">--</span>
                                @endif
                            </td>
                        @endif
                    </tr>

                    <!-- Invoiced Products Detail Row -->
                    @if($has_lines)
                        <tr class="f3-product-drawer" id="{{ $drawer_id }}" style="{{ $for_pdf ? 'display: table-row;' : '' }}">
                            <td colspan="{{ $total_cols }}" style="padding: 6px 12px; background: #f8fafc;">
                                @if($is_sell && !empty($data['sell_lines']))
                                    <div style="font-weight: 600; font-size: 10px; margin-bottom: 3px; color: #475569;">
                                        Invoiced Products for Ref #{{ $data['ref_no'] }}
                                    </div>
                                    @include('sale_pos.partials.sale_line_details', ['sell' => (object)$data, 'enabled_modules' => [], 'is_warranty_enabled' => false, 'for_ledger' => true, 'for_pdf' => $for_pdf])
                                @elseif($is_purchase && !empty($data['purchase_lines']))
                                    <div style="font-weight: 600; font-size: 10px; margin-bottom: 3px; color: #475569;">
                                        Purchased Products for Ref #{{ $data['ref_no'] }}
                                    </div>
                                    @include('contact.partials.ledger_purchase_lines_details', ['purchase' => (object)$data])
                                @endif
                            </td>
                        </tr>
                    @endif
                @empty
                    <tr>
                        <td colspan="{{ $total_cols }}" class="text-center" style="padding: 25px; color: #64748b;">
                            No transactions found for the selected period.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($for_pdf)
        <div style="margin-top: 10px; padding-top: 6px; border-top: 1px dashed #cbd5e1; font-size: 8pt; color: #64748b; text-align: right;">
            Dealer OS &bull; Customer Account Statement &bull; Generated on: {{ @format_datetime('now') }}
        </div>
    @endif
</div>

@if(!$for_pdf)
    <!-- Print Statement Customizer Modal -->
    <div class="modal fade" id="f3_print_customizer_modal" tabindex="-1" role="dialog">
        <div class="modal-dialog modal-md" role="document">
            <div class="modal-content" style="border-radius: 8px;">
                <div class="modal-header" style="background: #0f172a; color: #ffffff; border-radius: 7px 7px 0 0;">
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close" style="color: #ffffff; opacity: 0.8;"><span aria-hidden="true">&times;</span></button>
                    <h4 class="modal-title"><i class="fas fa-print" style="margin-right: 8px;"></i> Print Account Statement</h4>
                </div>
                <div class="modal-body" style="padding: 20px;">
                    <div class="form-group">
                        <label style="font-weight: 700; margin-bottom: 8px; display: block;">Statement Detail Mode:</label>
                        <div class="row">
                            <div class="col-xs-6">
                                <label style="font-weight: normal; cursor: pointer; border: 1px solid #cbd5e1; padding: 10px; border-radius: 6px; display: block;">
                                    <input type="radio" name="f3_print_mode" value="summary" checked>
                                    <strong>Summary Statement</strong><br>
                                    <small class="text-muted">Compact accounting overview (fewer pages).</small>
                                </label>
                            </div>
                            <div class="col-xs-6">
                                <label style="font-weight: normal; cursor: pointer; border: 1px solid #cbd5e1; padding: 10px; border-radius: 6px; display: block;">
                                    <input type="radio" name="f3_print_mode" value="detailed">
                                    <strong>Detailed Statement</strong><br>
                                    <small class="text-muted">Complete breakdown with itemized products.</small>
                                </label>
                            </div>
                        </div>
                    </div>

                    <div class="form-group" style="margin-top: 15px;">
                        <label style="font-weight: 700; margin-bottom: 8px; display: block;">Include Sections:</label>
                        <div class="row">
                            <div class="col-xs-6">
                                <label><input type="checkbox" id="f3_print_show_header" checked> Business & Customer Header</label><br>
                                <label><input type="checkbox" id="f3_print_show_kpi" checked> Account Summary Cards</label>
                            </div>
                            <div class="col-xs-6">
                                <label><input type="checkbox" id="f3_print_show_payments" checked> Payment Breakdown</label><br>
                                <label><input type="checkbox" id="f3_print_show_running_balance" checked> Running Balance</label>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer" style="background: #f8fafc; border-radius: 0 0 7px 7px;">
                    <button type="button" class="btn btn-default" data-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-primary" id="f3_execute_print" style="background: #0284c7; border-color: #0284c7;">
                        <i class="fas fa-print"></i> Proceed to Print
                    </button>
                </div>
            </div>
        </div>
    </div>

    <script>
        $(document).ready(function() {
            // Toggle product line details drawer
            $(document).off('click', '.f3-btn-toggle-products').on('click', '.f3-btn-toggle-products', function(e) {
                e.preventDefault();
                var target = $(this).data('target');
                var icon = $(this).find('.fa-chevron-down, .fa-chevron-up');
                
                $(target).slideToggle(200, function() {
                    if ($(target).is(':visible')) {
                        icon.removeClass('fa-chevron-down').addClass('fa-chevron-up');
                    } else {
                        icon.removeClass('fa-chevron-up').addClass('fa-chevron-down');
                    }
                });
            });

            // Open print modal
            $(document).off('click', '#f3_open_print_modal').on('click', '#f3_open_print_modal', function(e) {
                e.preventDefault();
                $('#f3_print_customizer_modal').modal('show');
            });

            // Execute print with configured options
            $(document).off('click', '#f3_execute_print').on('click', '#f3_execute_print', function() {
                var mode = $('input[name="f3_print_mode"]:checked').val();
                var showHeader = $('#f3_print_show_header').is(':checked');
                var showKpi = $('#f3_print_show_kpi').is(':checked');

                $('#f3_print_customizer_modal').modal('hide');

                var $clone = $('#ledger_format_3_content').clone();
                $clone.find('#f3_print_customizer_modal, .no-print, .f3-btn-toggle-products, .f3-col-details').remove();

                if (mode === 'detailed') {
                    $clone.find('.f3-product-drawer').css('display', 'table-row');
                } else {
                    $clone.find('.f3-product-drawer').remove();
                }

                if (!showHeader) {
                    $clone.find('.f3-header-card').remove();
                }
                if (!showKpi) {
                    $clone.find('.f3-kpi-grid').remove();
                }

                var printHtml = $clone.html();

                // Create isolated print iframe
                var iframe = document.createElement('iframe');
                iframe.style.position = 'fixed';
                iframe.style.right = '0';
                iframe.style.bottom = '0';
                iframe.style.width = '0';
                iframe.style.height = '0';
                iframe.style.border = 'none';
                document.body.appendChild(iframe);

                var doc = iframe.contentWindow.document;
                doc.open();
                doc.write('<!DOCTYPE html><html><head><title>Customer Account Statement</title>');
                $('link[rel="stylesheet"]').each(function() {
                    var href = $(this).attr('href');
                    if (href) {
                        doc.write('<link rel="stylesheet" href="' + href + '">');
                    }
                });
                $('style').each(function() {
                    doc.write('<style>' + $(this).html() + '</style>');
                });
                doc.write('<style>');
                doc.write('@page { size: A4 landscape; margin: 8mm 8mm 10mm 8mm; }');
                doc.write('body { background: #ffffff !important; color: #0f172a !important; padding: 0 !important; margin: 0 !important; font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Arial, sans-serif !important; font-size: 10px !important; }');
                doc.write('.f3-header-card { background: #ffffff !important; border: 1px solid #cbd5e1 !important; border-radius: 6px !important; padding: 10px 14px !important; margin-bottom: 10px !important; }');
                doc.write('.f3-avatar-circle { display: none !important; }');
                doc.write('.f3-status-badge { font-size: 11px !important; padding: 3px 8px !important; border-radius: 4px !important; }');
                doc.write('.f3-kpi-grid { display: flex !important; flex-wrap: nowrap !important; gap: 6px !important; margin-bottom: 10px !important; }');
                doc.write('.f3-kpi-card { border: 1px solid #cbd5e1 !important; border-radius: 4px !important; padding: 6px 8px !important; flex: 1 1 auto !important; background: #f8fafc !important; }');
                doc.write('.f3-kpi-label { font-size: 9px !important; font-weight: 700 !important; color: #475569 !important; margin-bottom: 2px !important; }');
                doc.write('.f3-kpi-value { font-size: 13px !important; font-weight: 800 !important; }');
                doc.write('.f3-kpi-card.hero-due { background: #fef2f2 !important; border-color: #f87171 !important; }');
                doc.write('.f3-kpi-card.hero-settled { background: #f0fdf4 !important; border-color: #4ade80 !important; }');
                doc.write('.f3-table-wrapper { border: 1px solid #94a3b8 !important; border-radius: 4px !important; box-shadow: none !important; margin-bottom: 10px !important; }');
                doc.write('.f3-statement-table { width: 100% !important; border-collapse: collapse !important; font-size: 10px !important; }');
                doc.write('.f3-statement-table thead { display: table-header-group !important; }');
                doc.write('.f3-statement-table thead th { background: #0f172a !important; color: #ffffff !important; -webkit-print-color-adjust: exact !important; print-color-adjust: exact !important; border: 1px solid #475569 !important; padding: 5px 6px !important; font-size: 9px !important; font-weight: 700 !important; }');
                doc.write('.f3-statement-table tbody tr { page-break-inside: avoid !important; }');
                doc.write('.f3-statement-table td { border: 1px solid #cbd5e1 !important; padding: 4px 6px !important; font-size: 10px !important; line-height: 1.3 !important; }');
                doc.write('.f3-row-sell { background: #ffffff !important; }');
                doc.write('.f3-row-payment { background: #f8fafc !important; }');
                doc.write('.f3-row-return { background: #fefce8 !important; }');
                doc.write('.f3-pill { font-size: 9px !important; padding: 1px 4px !important; border: 1px solid #cbd5e1 !important; }');
                doc.write('.f3-product-drawer { display: ' + (mode === "detailed" ? "table-row" : "none") + ' !important; page-break-inside: avoid !important; }');
                doc.write('.f3-product-drawer td { background: #f8fafc !important; padding: 6px 10px !important; }');
                doc.write('.f3-product-drawer table { width: 100% !important; font-size: 9px !important; border-collapse: collapse !important; }');
                doc.write('.f3-product-drawer table th { background: #e2e8f0 !important; color: #334155 !important; padding: 3px 5px !important; font-size: 8.5px !important; }');
                doc.write('.f3-product-drawer table td { padding: 3px 5px !important; font-size: 9px !important; }');
                doc.write('.f3-col-details { display: none !important; }');
                doc.write('</style>');
                doc.write('</head><body>');
                doc.write(printHtml);
                doc.write('<div style="margin-top: 15px; padding-top: 8px; border-top: 1px dashed #cbd5e1; font-size: 9px; color: #64748b; display: flex; justify-content: space-between;">');
                doc.write('<span>Dealer OS &bull; Customer Account Statement</span>');
                doc.write('<span>Generated on: ' + new Date().toLocaleString() + '</span>');
                doc.write('</div>');
                doc.write('</body></html>');
                doc.close();

                setTimeout(function() {
                    iframe.contentWindow.focus();
                    iframe.contentWindow.print();
                    setTimeout(function() {
                        if (iframe.parentNode) {
                            iframe.parentNode.removeChild(iframe);
                        }
                    }, 2000);
                }, 400);
            });
        });
    </script>
@endif