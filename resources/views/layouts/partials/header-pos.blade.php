<!-- Modern Enterprise POS Header -->
@php
    $go_back_url = action([\App\Http\Controllers\SellPosController::class, 'index']);
    $transaction_sub_type = '';
    $view_suspended_sell_url = action([\App\Http\Controllers\SellController::class, 'index']) . '?suspended=1';
    $pos_redirect_url = action([\App\Http\Controllers\SellPosController::class, 'create']);
@endphp

@if (!empty($pos_module_data))
    @foreach ($pos_module_data as $key => $value)
        @php
            if (!empty($value['go_back_url'])) {
                $go_back_url = $value['go_back_url'];
            }

            if (!empty($value['transaction_sub_type'])) {
                $transaction_sub_type = $value['transaction_sub_type'];
                $view_suspended_sell_url .= '&transaction_sub_type=' . $transaction_sub_type;
                $pos_redirect_url .= '?sub_type=' . $transaction_sub_type;
            }
        @endphp
    @endforeach
@endif
<input type="hidden" name="transaction_sub_type" id="transaction_sub_type" value="{{ $transaction_sub_type }}">
@inject('request', 'Illuminate\Http\Request')

<div class="pos-top-bar no-print">
    <input type="hidden" id="pos_redirect_url" value="{{ $pos_redirect_url }}">

    <!-- Left Side: Brand, Status, Time, Location -->
    <div style="display: flex; align-items: center; gap: 12px;">
        <a href="{{ $go_back_url }}" class="pos-btn-tool" title="{{ __('lang_v1.go_back') }}" style="color: #475569;">
            <i class="fa fa-arrow-left"></i>
        </a>

        <div class="pos-brand-badge">
            <i class="fa fa-cash-register text-primary" style="color: #2563eb;"></i>
            <span>{{ session('business.name') ?? 'Enterprise POS' }}</span>
            <span class="pos-status-online"><span class="dot"></span> Online</span>
        </div>

        <div style="display: flex; align-items: center; gap: 6px; background: #f8fafc; border: 1px solid var(--pos-border); border-radius: 6px; padding: 4px 8px; font-size: 11.5px; font-weight: 600; color: #475569;">
            <i class="fa fa-clock" style="color: #2563eb;"></i>
            <span class="curr_datetime">{{ @format_datetime('now') }}</span>
        </div>

        <div style="display: flex; align-items: center; gap: 6px; background: #f8fafc; border: 1px solid var(--pos-border); border-radius: 6px; padding: 2px 8px;">
            <span style="font-size: 11px; font-weight: 700; color: #64748b; text-transform: uppercase;"><i class="fa fa-map-marker-alt text-danger"></i> Location:</span>
            <div style="min-width: 140px;">
                @if (empty($transaction->location_id))
                    @if (count($business_locations) > 1)
                        {!! Form::select(
                            'select_location_id',
                            $business_locations,
                            $default_location->id ?? null,
                            ['class' => 'form-control input-sm select2', 'id' => 'select_location_id', 'required', 'style' => 'width: 100%; border: none; height: 26px; padding: 0; font-weight: 600; font-size: 12px;'],
                            $bl_attributes,
                        ) !!}
                    @else
                        <span style="font-weight: 700; font-size: 12px; color: #1e293b;">{{ $default_location->name }}</span>
                    @endif
                @else
                    <span style="font-weight: 700; font-size: 12px; color: #1e293b;">{{ $transaction->location->name }}</span>
                @endif
            </div>
        </div>
    </div>

    <!-- Right Side: POS Fast Utilities -->
    <div class="pos-top-actions">
        <!-- Suspended / Hold Sells -->
        <button type="button" id="view_suspended_sales" title="{{ __('lang_v1.view_suspended_sales') }} [F8]"
            class="pos-btn-tool btn-modal" data-container=".view_modal" data-href="{{ $view_suspended_sell_url }}">
            <i class="fa fa-pause-circle" style="color: #f59e0b;"></i>
            <span>Hold Sales</span>
        </button>

        <!-- Calculator -->
        <button title="@lang('lang_v1.calculator') [F5]" id="btnCalculator" type="button"
            class="pos-btn-tool popover-default" data-toggle="popover" data-trigger="click" data-content='@include('layouts.partials.calculator')' data-html="true" data-placement="bottom">
            <i class="fa fa-calculator" style="color: #10b981;"></i>
            <span>Calc</span>
        </button>

        <!-- Sell Return -->
        <button type="button" class="pos-btn-tool popover-default" id="return_sale" title="@lang('lang_v1.sell_return')" data-toggle="popover" data-trigger="click"
            data-content='<div class="m-8"><input type="text" class="form-control" placeholder="@lang('sale.invoice_no')" id="send_for_sell_return_invoice_no"></div><div class="w-100 text-center"><button type="button" class="tw-dw-btn tw-dw-btn-error tw-text-white tw-dw-btn-sm" id="send_for_sell_return">@lang('lang_v1.send')</button></div>'
            data-html="true" data-placement="bottom">
            <i class="fas fa-undo" style="color: #ef4444;"></i>
            <span>Return</span>
        </button>

        @can('view_cash_register')
            <button type="button" id="register_details" title="{{ __('cash_register.register_details') }}"
                class="pos-btn-tool btn-modal" data-container=".register_details_modal"
                data-href="{{ action([\App\Http\Controllers\CashRegisterController::class, 'getRegisterDetails']) }}">
                <i class="fa fa-briefcase" style="color: #6366f1;"></i>
                <span>Register</span>
            </button>
        @endcan

        @can('close_cash_register')
            <button type="button" id="close_register" title="{{ __('cash_register.close_register') }}"
                class="pos-btn-tool btn-modal" data-container=".close_register_modal"
                data-href="{{ action([\App\Http\Controllers\CashRegisterController::class, 'getCloseRegister']) }}" style="color: #dc2626;">
                <i class="fa fa-window-close"></i>
                <span>Close Reg</span>
            </button>
        @endcan

        @can('expense.add')
            <button type="button" title="{{ __('expense.add_expense') }}" class="pos-btn-tool btn-modal" id="add_expense" data-container=".expense_modal">
                <i class="fa fa-minus-circle" style="color: #f43f5e;"></i>
                <span>Expense</span>
            </button>
        @endcan

        @if (!empty($pos_settings['customer_display_screen']))
            <a href="{{route('pos_display')}}" id="customer_display_screen" onclick="window.open(this.href, 'customer_display', 'width='+screen.width+',height='+screen.height+',top=0,left=0'); return false;" title="{{ __('lang_v1.customer_display_screen') }}" class="pos-btn-tool">
                <i class="fa fa-tv" style="color: #0284c7;"></i>
            </a>
        @endif

        <button type="button" title="{{ __('lang_v1.full_screen') }}" class="pos-btn-tool" id="full_screen">
            <i class="fa fa-expand" style="color: #475569;"></i>
        </button>
    </div>
</div>

<div class="modal fade" id="service_staff_modal" tabindex="-1" role="dialog" aria-labelledby="gridSystemModalLabel"></div>
