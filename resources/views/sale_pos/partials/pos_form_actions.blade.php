<!-- Modern Fixed Bottom POS Action Bar -->
@php
    $is_mobile = isMobile();
@endphp

<div class="pos-fixed-bottom-bar no-print">
    <!-- Left: POS Quick Actions -->
    <div class="pos-bottom-buttons-group">
        <!-- Draft [F6] -->
        @if (!Gate::check('disable_draft') || auth()->user()->can('superadmin') || auth()->user()->can('admin'))
            <button type="button" class="pos-action-btn btn-draft @if ($pos_settings['disable_draft'] != 0) hide @endif" id="pos-draft" @if (!empty($only_payment)) disabled @endif title="Save as Draft [F6]">
                <i class="fas fa-file-alt"></i>
                <span>Draft <small style="opacity: 0.7;">(F6)</small></span>
            </button>
        @endif

        <!-- Quotation [F7] -->
        @if (!Gate::check('disable_quotation') || auth()->user()->can('superadmin') || auth()->user()->can('admin'))
            <button type="button" class="pos-action-btn btn-quotation" id="pos-quotation" @if (!empty($only_payment)) disabled @endif title="Quotation [F7]">
                <i class="fas fa-file-invoice"></i>
                <span>Quote <small style="opacity: 0.7;">(F7)</small></span>
            </button>
        @endif

        <!-- Suspend / Hold [F8] -->
        @if (!Gate::check('disable_suspend_sale') || auth()->user()->can('superadmin') || auth()->user()->can('admin'))
            @if (empty($pos_settings['disable_suspend']))
                <button type="button" class="pos-action-btn btn-suspend pos-express-finalize" data-pay_method="suspend" title="@lang('lang_v1.tooltip_suspend') [F8]" @if (!empty($only_payment)) disabled @endif>
                    <i class="fas fa-pause-circle"></i>
                    <span>Hold <small style="opacity: 0.7;">(F8)</small></span>
                </button>
            @endif
        @endif

        <!-- Credit Sale [F9] -->
        @if (!Gate::check('disable_credit_sale') || auth()->user()->can('superadmin') || auth()->user()->can('admin'))
            @if (empty($pos_settings['disable_credit_sale_button']))
                <input type="hidden" name="is_credit_sale" value="0" id="is_credit_sale">
                <button type="button" class="pos-action-btn btn-credit pos-express-finalize" data-pay_method="credit_sale" title="@lang('lang_v1.tooltip_credit_sale') [F9]" @if (!empty($only_payment)) disabled @endif>
                    <i class="fas fa-user-clock"></i>
                    <span>Credit <small style="opacity: 0.7;">(F9)</small></span>
                </button>
            @endif
        @endif

        <!-- Card Payment -->
        @if (!Gate::check('disable_card') || auth()->user()->can('superadmin') || auth()->user()->can('admin'))
            <button type="button" class="pos-action-btn btn-card pos-express-finalize @if (!array_key_exists('card', $payment_types)) hide @endif" data-pay_method="card" title="@lang('lang_v1.tooltip_express_checkout_card')">
                <i class="fas fa-credit-card"></i>
                <span>Card</span>
            </button>
        @endif

        <!-- Multi Pay (Checkout) -->
        @if (!Gate::check('disable_pay_checkout') || auth()->user()->can('superadmin') || auth()->user()->can('admin'))
            <button type="button" class="pos-action-btn btn-multi-pay @if ($pos_settings['disable_pay_checkout'] != 0) hide @endif" id="pos-finalize" title="@lang('lang_v1.tooltip_checkout_multi_pay') [F10]">
                <i class="fas fa-wallet"></i>
                <span>Multi-Pay</span>
            </button>
        @endif

        <!-- Express Cash Payment -->
        @if (!Gate::check('disable_express_checkout') || auth()->user()->can('superadmin') || auth()->user()->can('admin'))
            <button type="button" class="pos-action-btn btn-cash pos-express-finalize @if ($pos_settings['disable_express_checkout'] != 0 || !array_key_exists('cash', $payment_types)) hide @endif" data-pay_method="cash" title="@lang('tooltip.express_checkout')">
                <i class="fas fa-money-bill-wave"></i>
                <span>Cash Pay</span>
            </button>
        @endif

        <!-- Cancel / Delete -->
        @if (empty($edit))
            <button type="button" class="pos-action-btn btn-cancel" id="pos-cancel" title="Clear / Cancel">
                <i class="fas fa-times-circle"></i>
                <span>Cancel</span>
            </button>
        @else
            <button type="button" class="pos-action-btn btn-cancel hide" id="pos-delete" @if (!empty($only_payment)) disabled @endif>
                <i class="fas fa-trash-alt"></i>
                <span>@lang('messages.delete')</span>
            </button>
        @endif
    </div>

    <!-- Center / Right: Total Payable Highlight Card -->
    <div style="display: flex; align-items: center; gap: 12px;">
        <div class="pos-total-payable-card pos-total">
            <div>
                <div class="payable-label">Total Payable</div>
                <small style="font-size: 9.5px; color: #166534; font-weight: 700;">(Incl. all taxes)</small>
            </div>
            <input type="hidden" name="final_total" id="final_total_input" value="0.00">
            <span class="payable-amount number" id="total_payable">0.00</span>
        </div>

        @if(isset($transaction))
            <div class="tw-flex tw-items-center tw-gap-2">
                <button type="button" class="pos-btn-tool" id="pos-invoice-view" onclick="window.open('{{ url('/invoice/'.$transaction->invoice_token) }}', '_blank')">
                    <i class="fas fa-eye text-primary"></i> Invoice
                </button>
                <button type="button" class="pos-btn-tool" id="pos-print-preview" onclick="window.open('{{ url('/invoice/'.$transaction->invoice_token.'?print_on_load=1') }}', '_blank')">
                    <i class="fas fa-print text-success"></i> Print
                </button>
            </div>
        @endif

        <!-- Recent Transactions Modal Trigger -->
        @if (!isset($pos_settings['hide_recent_trans']) || $pos_settings['hide_recent_trans'] == 0)
            <button type="button" class="pos-btn-tool" style="background: #eef2ff; border-color: #c7d2fe; color: #4338ca; height: 42px; padding: 0 12px; font-weight: 700;" data-toggle="modal" data-target="#recent_transactions_modal" id="recent-transactions">
                <i class="fas fa-history"></i>
                <span>Recent [F4]</span>
            </button>
        @endif
    </div>
</div>
