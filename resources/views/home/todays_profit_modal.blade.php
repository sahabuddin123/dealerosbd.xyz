<div class="modal fade" id="todays_profit_modal" tabindex="-1" role="dialog" aria-labelledby="myModalLabel">
  <div class="modal-dialog modal-lg" role="document" style="width: 94%; max-width: 1140px; margin: 14px auto;">
    <div class="modal-content" style="border-radius: 18px; overflow: hidden; border: 1px solid rgba(8, 145, 178, 0.22); background: #f8fcfd; box-shadow: 0 24px 54px rgba(8, 47, 73, 0.22);">
      
      <!-- Modal Header (Calm Glass Water) -->
      <div class="modal-header" style="background: linear-gradient(135deg, #ecfeff 0%, #f0fdfa 100%); color: #083344; padding: 12px 20px; border-bottom: 1px solid rgba(8, 145, 178, 0.16); display: flex; align-items: center; justify-content: space-between;">
        <div style="display: flex; align-items: center; gap: 11px;">
          <div style="width: 34px; height: 34px; border-radius: 10px; background: linear-gradient(135deg, #0891b2, #0d9488); color: #ffffff; display: flex; align-items: center; justify-content: center; font-size: 14px; flex-shrink: 0; box-shadow: 0 4px 10px rgba(8, 145, 178, 0.22);">
            <i class="fa fa-chart-pie"></i>
          </div>
          <div>
            <h4 class="modal-title" id="myModalLabel" style="font-size: 15.5px; font-weight: 800; margin: 0; color: #083344; line-height: 1.2;">
              Dealership Profit &amp; Loss Overview
            </h4>
            <small style="font-size: 11.5px; color: #155e75; font-weight: 500;">Real-time Sales, Company Subsidies, Delivered COGS &amp; Net Margin</small>
          </div>
        </div>
        <button type="button" class="close" data-dismiss="modal" aria-label="Close" style="width: 30px; height: 30px; border-radius: 8px; background: rgba(8, 145, 178, 0.08); color: #0e7490; opacity: 1; font-size: 20px; line-height: 1; text-shadow: none; margin: 0; display: inline-flex; align-items: center; justify-content: center;">
          <span aria-hidden="true">&times;</span>
        </button>
      </div>

      <!-- Quick Date Switcher Bar -->
      <div style="background: #ffffff; padding: 9px 20px; border-bottom: 1px solid #e2eff3; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 10px;">
        <div class="btn-group" id="modal_profit_date_presets" role="group" style="display: inline-flex; gap: 4px; background: #f1f8fa; padding: 3px; border-radius: 10px; border: 1px solid #d9edf2;">
          <button type="button" class="btn btn-sm btn-default modal-preset-btn" data-range="today" onclick="setModalProfitRange('today')" style="font-weight: 600; padding: 4px 12px; border: none; border-radius: 7px;">
            Today
          </button>
          <button type="button" class="btn btn-sm btn-default modal-preset-btn" data-range="yesterday" onclick="setModalProfitRange('yesterday')" style="font-weight: 600; padding: 4px 12px; border: none; border-radius: 7px;">
            Yesterday
          </button>
          <button type="button" class="btn btn-sm btn-primary modal-preset-btn active" data-range="this_month" onclick="setModalProfitRange('this_month')" style="font-weight: 700; padding: 4px 14px; border: none; border-radius: 7px;">
            This Month
          </button>
          <button type="button" class="btn btn-sm btn-default modal-preset-btn" data-range="this_fy" onclick="setModalProfitRange('this_fy')" style="font-weight: 600; padding: 4px 12px; border: none; border-radius: 7px;">
            Current FY
          </button>
        </div>

        <div style="display: flex; align-items: center; gap: 6px; padding: 4px 12px; border-radius: 999px; background: rgba(8, 145, 178, 0.08); border: 1px solid rgba(8, 145, 178, 0.16);">
          <i class="fa fa-calendar-alt" style="font-size: 11px; color: #0891b2;"></i>
          <span style="font-size: 11.5px; font-weight: 700; color: #0e7490; font-variant-numeric: tabular-nums;" id="modal_selected_date_label">
            {{ date('01 M Y') }} ~ {{ date('t M Y') }}
          </span>
        </div>
      </div>

      <!-- Modal Body -->
      <div class="modal-body" style="padding: 14px 20px; background: #f8fcfd; max-height: 78vh; overflow-y: auto;">
        <input type="hidden" id="modal_today" value="{{ \Carbon::now()->format('Y-m-d') }}">
        <div id="todays_profit" style="min-height: 240px;">
          <div class="text-center" style="padding: 40px 0;">
            <i class="fa fa-spinner fa-spin fa-2x" style="color: #0891b2;"></i>
            <p style="margin-top: 10px; color: #155e75; font-size: 13px;">Computing dealership revenue &amp; margin...</p>
          </div>
        </div>
      </div>

      <!-- Modal Footer -->
      <div class="modal-footer" style="background: #ffffff; border-top: 1px solid #e2eff3; padding: 10px 20px; display: flex; align-items: center; justify-content: space-between;">
        <a href="{{ action([\App\Http\Controllers\ReportController::class, 'getProfitLoss']) }}" class="btn btn-sm" style="background: rgba(8, 145, 178, 0.10); color: #0891b2; border: 1px solid rgba(8, 145, 178, 0.22); font-weight: 700; border-radius: 9px; padding: 5px 14px;">
          <i class="fa fa-external-link-alt"></i> Open Full Profit &amp; Loss Report &rarr;
        </a>
        <button type="button" class="btn btn-sm btn-default" data-dismiss="modal" style="font-weight: 700; border-radius: 9px; padding: 5px 18px; border: 1px solid #cbd5e1; color: #334155;">
          @lang('messages.close')
        </button>
      </div>

    </div>
  </div>
</div>
<style>
  #todays_profit_modal #modal_profit_date_presets .modal-preset-btn.btn-default {
    background: transparent;
    color: #155e75;
    box-shadow: none;
  }
  #todays_profit_modal #modal_profit_date_presets .modal-preset-btn.btn-default:hover {
    background: rgba(8, 145, 178, 0.10);
    color: #083344;
  }
  #todays_profit_modal #modal_profit_date_presets .modal-preset-btn.btn-primary,
  #todays_profit_modal #modal_profit_date_presets .modal-preset-btn.active {
    background: linear-gradient(135deg, #0891b2, #0d9488) !important;
    color: #ffffff !important;
    box-shadow: 0 3px 8px rgba(8, 145, 178, 0.24) !important;
  }
  #todays_profit_modal .modal-header::before,
  #todays_profit_modal .modal-header::after,
  #todays_profit_modal .modal-footer::before,
  #todays_profit_modal .modal-footer::after {
    display: none;
    content: none;
  }
  /* Compact vertical rhythm inside modal so KPI cards, Flow & Executive strip sit cleanly in view */
  #todays_profit_modal .kpi-cards-screen-wrapper {
    margin-bottom: 10px !important;
  }
  #todays_profit_modal .pl-statement-container .pl-sec-title {
    margin-bottom: 5px;
    font-size: 11px;
  }
  #todays_profit_modal .pl-statement-container .pl-card {
    padding: 9px 11px;
  }
  #todays_profit_modal .pl-statement-container .pl-card-top {
    min-height: 22px;
  }
  #todays_profit_modal .pl-statement-container .pl-card-val {
    margin: 4px 0 2px 0;
  }
  #todays_profit_modal .pl-statement-container .sales-waterfall-box {
    padding: 9px 12px;
    margin-bottom: 10px;
  }
  #todays_profit_modal .pl-statement-container .executive-profit-banner {
    padding: 12px 16px;
    margin-bottom: 10px;
  }
</style>