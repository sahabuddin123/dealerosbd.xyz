@extends('layouts.app')
@section('title', 'Settlement Voucher #STLM-' . str_pad($settlement->id, 5, '0', STR_PAD_LEFT) . ' - ' . session('business.name', 'Dealer OS'))

@section('content')
<style>
    @media print {
        @page {
            size: A4 portrait;
            margin: 8mm 10mm 10mm 10mm;
        }
        body {
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
            background: #ffffff !important;
            color: #0f172a !important;
            font-size: 10px !important;
            line-height: 1.3 !important;
        }
        .main-header, .main-sidebar, .content-header, .no-print, .btn, .main-footer, .alert {
            display: none !important;
        }
        .content-wrapper, .content {
            margin: 0 !important;
            padding: 0 !important;
            background: #ffffff !important;
        }
        .box {
            border: none !important;
            box-shadow: none !important;
            margin: 0 !important;
            padding: 0 !important;
        }
        table {
            width: 100% !important;
            border-collapse: collapse !important;
            page-break-inside: auto;
            font-size: 9.5px !important;
        }
        tr {
            page-break-inside: avoid !important;
        }
        thead {
            display: table-header-group !important;
        }
        tfoot {
            display: table-footer-group !important;
        }
        th, td {
            padding: 4px 6px !important;
            border: 1px solid #94a3b8 !important;
            line-height: 1.25 !important;
        }
        thead th {
            background-color: #f1f5f9 !important;
            color: #0f172a !important;
            font-weight: 800 !important;
            font-size: 10px !important;
            text-transform: uppercase !important;
            border: 1px solid #475569 !important;
        }
        .signatures-wrap {
            page-break-inside: avoid !important;
            margin-top: 36px !important;
            border-top: 1px solid #94a3b8 !important;
            padding-top: 12px !important;
        }
    }

    .voucher-card {
        background: #ffffff;
        border-radius: 8px;
        border: 1px solid #e2e8f0;
        box-shadow: 0 4px 15px rgba(0, 0, 0, 0.05);
        padding: 24px;
        margin-bottom: 20px;
    }
    .voucher-header {
        border-bottom: 2px solid #0e2a5c;
        padding-bottom: 12px;
        margin-bottom: 16px;
    }
    .voucher-meta-box {
        background: #f8fafc;
        border: 1px solid #cbd5e1;
        border-radius: 6px;
        padding: 12px 16px;
        margin-bottom: 16px;
    }
    .voucher-meta-title {
        font-size: 10px;
        font-weight: 700;
        color: #64748b;
        text-transform: uppercase;
        margin-bottom: 2px;
    }
    .voucher-meta-value {
        font-size: 13px;
        font-weight: 800;
        color: #0f172a;
    }
</style>

<section class="content-header no-print">
    <div class="row">
        <div class="col-md-6">
            <h1 class="tw-text-xl md:tw-text-3xl tw-font-bold tw-text-black" style="margin-top: 0;">
                Settlement Voucher #STLM-{{ str_pad($settlement->id, 5, '0', STR_PAD_LEFT) }}
                <small class="tw-text-sm md:tw-text-base tw-text-gray-700 tw-font-semibold block" style="margin-top: 4px;">
                    Principal Claim & Damage Settlement Statement
                </small>
            </h1>
        </div>
        <div class="col-md-6 text-right">
            <button type="button" class="btn btn-sm btn-primary" onclick="window.print();">
                <i class="fa fa-print"></i> Print Voucher
            </button>
            @if($settlement->status == 'pending_inventory_confirmation')
                <button type="button" class="btn btn-sm btn-success btn-confirm-received-page" data-id="{{ $settlement->id }}" data-amount="{{ $settlement->amount }}">
                    <i class="fa fa-check"></i> Confirm Inventory Received
                </button>
            @endif
            @if($settlement->status == 'received' && $settlement->settlement_method == 'credit_note')
                <button type="button" class="btn btn-sm btn-info btn-mark-applied-page" data-id="{{ $settlement->id }}">
                    <i class="fa fa-check-double"></i> Mark Credit Note Applied
                </button>
            @endif
            @if($settlement->status != 'reversed')
                <button type="button" class="btn btn-sm btn-danger btn-reverse-settlement-page" data-id="{{ $settlement->id }}" data-amount="{{ $settlement->amount }}">
                    <i class="fa fa-undo"></i> Reverse
                </button>
            @endif
            <a href="{{ action([\App\Http\Controllers\DealershipController::class, 'reportCompanyClaimsStatement'], ['company_id' => $settlement->company_id, 'start_date' => $start_date, 'end_date' => $end_date]) }}" class="btn btn-sm btn-default">
                <i class="fa fa-arrow-left"></i> Back to Statement
            </a>
        </div>
    </div>
</section>

<section class="content">
    <div class="voucher-card">
        <!-- ==================== VOUCHER HEADER ==================== -->
        <div class="voucher-header">
            <div class="row">
                <div class="col-xs-8">
                    <h2 style="margin: 0; font-size: 20px; font-weight: 900; color: #0e2a5c; letter-spacing: -0.5px;">
                        {{ session('business.name', 'Dealer OS') }}
                    </h2>
                    <div style="font-size: 11px; font-weight: 800; text-transform: uppercase; color: #334155; margin-top: 2px;">
                        Official Principal Claim Settlement & Credit Note Voucher
                    </div>
                    <div style="font-size: 10px; color: #64748b; margin-top: 2px;">
                        Authorized Dealership Distribution Management System
                    </div>
                </div>
                <div class="col-xs-4 text-right">
                    <div style="font-size: 12px; font-weight: 900; color: #0e2a5c;">
                        VOUCHER: <span style="font-family: monospace; font-size: 14px;">#STLM-{{ str_pad($settlement->id, 5, '0', STR_PAD_LEFT) }}</span>
                    </div>
                    <div style="font-size: 10px; color: #475569; margin-top: 2px;">
                        <strong>Settlement Date:</strong> {{ @format_date($settlement->settlement_date) }}
                    </div>
                    <div style="font-size: 10px; color: #475569;">
                        <strong>Claim Period:</strong> {{ @format_date($start_date) }} ~ {{ @format_date($end_date) }}
                    </div>
                </div>
            </div>
        </div>

        <!-- ==================== SETTLEMENT SUMMARY META GRID ==================== -->
        <div class="voucher-meta-box">
            <div class="row">
                <div class="col-xs-3" style="border-right: 1px solid #cbd5e1;">
                    <div class="voucher-meta-title">Principal Company</div>
                    <div class="voucher-meta-value" style="color: #0e2a5c;">
                        {{ $settlement->company ? $settlement->company->name : 'N/A' }}
                    </div>
                    <div style="font-size: 10px; color: #64748b;">
                        Code: <code>{{ $settlement->company->code ?? 'N/A' }}</code>
                    </div>
                </div>
                <div class="col-xs-3" style="border-right: 1px solid #cbd5e1;">
                    <div class="voucher-meta-title">Settlement Method</div>
                    @php
                        $method_labels = [
                            'cash' => ['label' => 'Cash Received', 'color' => '#475569'],
                            'bank_transfer' => ['label' => 'Bank Transfer / Cheque', 'color' => '#0284c7'],
                            'mobile_banking' => ['label' => 'Mobile Banking (' . ($settlement->provider ? ucfirst($settlement->provider) : 'MFS') . ')', 'color' => '#2563eb'],
                            'credit_note' => ['label' => 'Credit Note from Principal', 'color' => '#d97706'],
                            'purchase_adjustment' => ['label' => 'Purchase Bill Adjustment', 'color' => '#16a34a'],
                            'product_replacement' => ['label' => 'Product Replacement', 'color' => '#7c3aed'],
                            'other' => ['label' => 'Other Settlement', 'color' => '#475569'],
                        ];
                        $m_info = $method_labels[$settlement->settlement_method] ?? ['label' => ucfirst($settlement->settlement_method), 'color' => '#0e2a5c'];
                    @endphp
                    <div class="voucher-meta-value" style="color: {{ $m_info['color'] }};">
                        {{ $m_info['label'] }}
                    </div>
                    <div style="font-size: 10px; color: #64748b;">
                        Ref: <code>{{ $settlement->reference_number ?: '—' }}</code>
                    </div>
                </div>
                <div class="col-xs-3" style="border-right: 1px solid #cbd5e1;">
                    <div class="voucher-meta-title">Status & Lifecycle</div>
                    @php
                        $status_colors = [
                            'received' => ['label' => 'Received & Confirmed', 'color' => '#16a34a', 'bg' => '#dcfce7'],
                            'applied' => ['label' => 'Applied to Account', 'color' => '#2563eb', 'bg' => '#dbeafe'],
                            'pending_inventory_confirmation' => ['label' => 'Pending Inv. Confirmation', 'color' => '#d97706', 'bg' => '#fef3c7'],
                            'reversed' => ['label' => 'Reversed', 'color' => '#dc2626', 'bg' => '#fee2e2']
                        ];
                        $s_info = $status_colors[$settlement->status] ?? ['label' => ucfirst($settlement->status), 'color' => '#475569', 'bg' => '#f1f5f9'];
                    @endphp
                    <div style="margin-top: 2px;">
                        <span style="display: inline-block; padding: 2px 8px; border-radius: 4px; font-size: 11px; font-weight: 800; text-transform: uppercase; background: {{ $s_info['bg'] }}; color: {{ $s_info['color'] }};">
                            {{ $s_info['label'] }}
                        </span>
                    </div>
                    @if($settlement->status == 'reversed')
                        <div style="font-size: 9.5px; color: #dc2626; margin-top: 2px;">
                            Reversed: {{ @format_datetime($settlement->reversed_at) }}
                        </div>
                    @endif
                </div>
                <div class="col-xs-3 text-right">
                    <div class="voucher-meta-title">Settlement Gross Value</div>
                    <div style="font-size: 17px; font-weight: 900; color: {{ $settlement->status == 'reversed' ? '#94a3b8; text-decoration: line-through;' : '#0e2a5c;' }}">
                        ৳ {{ number_format($settlement->amount, 2) }}
                    </div>
                    <div style="font-size: 10px; color: #64748b;">
                        Recorded by: <strong>{{ $settlement->creator->name ?? 'Admin' }}</strong>
                    </div>
                </div>
            </div>
        </div>

        <!-- ==================== METHOD SPECIFIC DETAILS ==================== -->
        @if($settlement->settlement_method == 'bank_transfer' || $settlement->settlement_method == 'mobile_banking' || $settlement->settlement_method == 'credit_note' || !empty($settlement->bank_name) || !empty($settlement->credit_note_number))
            <div style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 6px; padding: 10px 14px; margin-bottom: 14px;">
                <div class="row">
                    @if(!empty($settlement->bank_name))
                        <div class="col-xs-4">
                            <strong>Bank Name:</strong> {{ $settlement->bank_name }}
                        </div>
                    @endif
                    @if(!empty($settlement->provider))
                        <div class="col-xs-4">
                            <strong>MFS Provider:</strong> {{ ucfirst($settlement->provider) }}
                        </div>
                    @endif
                    @if(!empty($settlement->credit_note_number))
                        <div class="col-xs-4">
                            <strong>Credit Note No:</strong> <code>{{ $settlement->credit_note_number }}</code>
                        </div>
                    @endif
                    @if(!empty($settlement->credit_note_date))
                        <div class="col-xs-4">
                            <strong>Credit Note Date:</strong> {{ @format_date($settlement->credit_note_date) }}
                        </div>
                    @endif
                    @if(!empty($settlement->expiry_date))
                        <div class="col-xs-4">
                            <strong>CN Expiry Date:</strong> {{ @format_date($settlement->expiry_date) }}
                        </div>
                    @endif
                    @if($settlement->account)
                        <div class="col-xs-4">
                            <strong>Deposit Account:</strong> {{ $settlement->account->name }}
                        </div>
                    @endif
                    @if(!empty($settlement->grn_reference))
                        <div class="col-xs-4">
                            <strong>GRN / Challan Ref:</strong> <code>{{ $settlement->grn_reference }}</code>
                        </div>
                    @endif
                </div>
            </div>
        @endif

        <!-- ==================== PRODUCT REPLACEMENT ITEMS TABLE (IF APPLICABLE) ==================== -->
        @if($settlement->settlement_method == 'product_replacement' && $settlement->items->count() > 0)
            <div style="margin-bottom: 14px;">
                <div style="font-size: 12px; font-weight: 800; text-transform: uppercase; color: #0e2a5c; margin-bottom: 6px; border-bottom: 1px solid #cbd5e1; padding-bottom: 3px;">
                    Replacement Goods Received from Principal
                </div>
                <table class="table table-bordered table-striped" style="width: 100%; margin-bottom: 0;">
                    <thead>
                        <tr style="background-color: #f1f5f9; color: #0f172a; font-weight: 800; font-size: 10px;">
                            <th style="width: 5%; text-align: center;">SL</th>
                            <th style="width: 45%;">Product Description</th>
                            <th style="width: 15%; text-align: center;">SKU</th>
                            <th style="width: 10%; text-align: right;">Qty</th>
                            <th style="width: 10%; text-align: right;">Rate (DP)</th>
                            <th style="width: 15%; text-align: right;">Total (৳)</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($settlement->items as $idx => $item)
                            <tr>
                                <td style="text-align: center; color: #64748b;">{{ $idx + 1 }}</td>
                                <td><strong>{{ $item->product ? $item->product->name : 'Product #' . $item->product_id }}</strong></td>
                                <td style="text-align: center;"><code>{{ $item->product->sku ?? '—' }}</code></td>
                                <td style="text-align: right; font-weight: 800;">{{ number_format($item->quantity, 2) }}</td>
                                <td style="text-align: right;">৳ {{ number_format($item->unit_price, 2) }}</td>
                                <td style="text-align: right; font-weight: 800; color: #0e2a5c;">৳ {{ number_format($item->total_amount, 2) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr style="background-color: #f1f5f9; font-weight: 900; font-size: 11px;">
                            <td colspan="3" style="text-align: right; text-transform: uppercase;">Total Replacement Value:</td>
                            <td style="text-align: right;">{{ number_format($settlement->items->sum('quantity'), 2) }}</td>
                            <td></td>
                            <td style="text-align: right; color: #0e2a5c; font-size: 12px;">৳ {{ number_format($settlement->amount, 2) }}</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        @endif

        <!-- Remarks / Supporting Document -->
        @if(!empty($settlement->notes) || !empty($settlement->document))
            <div style="background: #f8fafc; border: 1px solid #cbd5e1; border-radius: 4px; padding: 10px 14px; margin-bottom: 14px;">
                @if(!empty($settlement->notes))
                    <div style="font-size: 11px; color: #334155; margin-bottom: 4px;">
                        <strong>Settlement Remarks:</strong> {{ $settlement->notes }}
                    </div>
                @endif
                @if(!empty($settlement->document))
                    <div style="font-size: 11px; color: #334155;">
                        <strong>Attached Proof Document:</strong> 
                        <a href="{{ asset($settlement->document) }}" target="_blank" class="btn btn-xs btn-default" style="margin-left: 6px;">
                            <i class="fa fa-paperclip text-primary"></i> View Attached Document
                        </a>
                    </div>
                @endif
            </div>
        @endif

        <!-- ==================== AUDIT TIMELINE ==================== -->
        <div style="border: 1px solid #e2e8f0; border-radius: 6px; padding: 10px 14px; margin-top: 14px; font-size: 10.5px; color: #475569; background: #ffffff;">
            <div style="font-weight: 800; color: #0e2a5c; text-transform: uppercase; margin-bottom: 6px; font-size: 11px;">
                <i class="fa fa-history"></i> Settlement Audit Trail
            </div>
            <div class="row">
                <div class="col-xs-3">
                    <strong>Created:</strong> {{ @format_datetime($settlement->created_at) }}<br>
                    <small>By: {{ $settlement->creator->name ?? 'Admin' }}</small>
                </div>
                <div class="col-xs-3">
                    <strong>Confirmed:</strong> {{ $settlement->confirmed_at ? @format_datetime($settlement->confirmed_at) : '—' }}<br>
                    <small>By: {{ $settlement->confirmedBy->name ?? '—' }}</small>
                </div>
                <div class="col-xs-3">
                    <strong>Applied:</strong> {{ $settlement->applied_at ? @format_datetime($settlement->applied_at) : '—' }}<br>
                    <small>By: {{ $settlement->appliedBy->name ?? '—' }}</small>
                </div>
                <div class="col-xs-3">
                    <strong>Reversal:</strong> {{ $settlement->reversed_at ? @format_datetime($settlement->reversed_at) : 'None' }}<br>
                    <small>{{ $settlement->reverser ? 'By ' . $settlement->reverser->name . ' (' . $settlement->reversal_reason . ')' : '—' }}</small>
                </div>
            </div>
        </div>

        <!-- ==================== 3 FORMAL APPROVAL SIGNATURES ==================== -->
        <div class="signatures-wrap" style="margin-top: 36px;">
            <div class="row" style="text-align: center;">
                <div class="col-xs-4">
                    <div style="border-top: 1px solid #475569; width: 80%; margin: 36px auto 4px auto;"></div>
                    <strong style="font-size: 10.5px; color: #0f172a;">Dealer Principal Signature</strong>
                    <div style="font-size: 9px; color: #64748b;">(Settlement Acknowledged by Dealer)</div>
                </div>
                <div class="col-xs-4">
                    <div style="border-top: 1px solid #475569; width: 80%; margin: 36px auto 4px auto;"></div>
                    <strong style="font-size: 10.5px; color: #0f172a;">Company Sales Officer (TSO / TSM)</strong>
                    <div style="font-size: 9px; color: #64748b;">(Credit Note / Settlement Verified)</div>
                </div>
                <div class="col-xs-4">
                    <div style="border-top: 1px solid #475569; width: 80%; margin: 36px auto 4px auto;"></div>
                    <strong style="font-size: 10.5px; color: #0f172a;">Area Sales Manager (ASM) Approval</strong>
                    <div style="font-size: 9px; color: #64748b;">(Principal Final Approval)</div>
                </div>
            </div>
        </div>
    </div>
</section>
@endsection

@section('javascript')
<script type="text/javascript">
    $(document).ready(function() {
        // Confirm Received
        $('.btn-confirm-received-page').on('click', function() {
            var id = $(this).data('id');
            swal({
                title: 'Confirm Product Inventory Received?',
                text: 'This will confirm physical delivery and update the Outstanding Receivable.',
                icon: 'info',
                buttons: true,
                content: {
                    element: "input",
                    attributes: {
                        placeholder: "GRN / Delivery Challan Reference (e.g. GRN-2026-081)",
                        type: "text",
                    },
                },
            }).then((grn) => {
                if (grn !== null && grn !== false) {
                    $.ajax({
                        url: "/dealership/claims/settlements/" + id + "/confirm-received",
                        type: 'POST',
                        data: {
                            _token: "{{ csrf_token() }}",
                            grn_reference: grn
                        },
                        dataType: 'json',
                        success: function(result) {
                            if (result.success) {
                                toastr.success(result.msg);
                                setTimeout(function() { location.reload(); }, 800);
                            } else {
                                toastr.error(result.msg);
                            }
                        }
                    });
                }
            });
        });

        // Mark Applied
        $('.btn-mark-applied-page').on('click', function() {
            var id = $(this).data('id');
            swal({
                title: 'Mark Credit Note as Applied?',
                text: 'This indicates the credit note has been utilized against company purchases/ledger.',
                icon: 'info',
                buttons: true
            }).then((willApply) => {
                if (willApply) {
                    $.ajax({
                        url: "/dealership/claims/settlements/" + id + "/mark-applied",
                        type: 'POST',
                        data: {
                            _token: "{{ csrf_token() }}"
                        },
                        dataType: 'json',
                        success: function(result) {
                            if (result.success) {
                                toastr.success(result.msg);
                                setTimeout(function() { location.reload(); }, 800);
                            } else {
                                toastr.error(result.msg);
                            }
                        }
                    });
                }
            });
        });

        // Reverse
        $('.btn-reverse-settlement-page').on('click', function() {
            var id = $(this).data('id');
            var amount = $(this).data('amount');
            swal({
                title: 'Reverse Settlement of ৳ ' + parseFloat(amount).toFixed(2) + '?',
                text: 'This will restore the Outstanding Receivable balance.',
                icon: 'warning',
                buttons: true,
                dangerMode: true,
                content: {
                    element: "input",
                    attributes: {
                        placeholder: "Reason for reversal",
                        type: "text",
                    },
                },
            }).then((reason) => {
                if (reason) {
                    $.ajax({
                        url: "/dealership/claims/settlements/" + id + "/reverse",
                        type: 'POST',
                        data: {
                            _token: "{{ csrf_token() }}",
                            reversal_reason: reason
                        },
                        dataType: 'json',
                        success: function(result) {
                            if (result.success) {
                                toastr.success(result.msg);
                                setTimeout(function() { location.reload(); }, 800);
                            } else {
                                toastr.error(result.msg);
                            }
                        }
                    });
                }
            });
        });
    });
</script>
@endsection
