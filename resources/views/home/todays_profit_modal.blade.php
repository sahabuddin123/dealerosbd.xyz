<div class="modal fade" id="todays_profit_modal" tabindex="-1" role="dialog" aria-labelledby="myModalLabel">
  <div class="modal-dialog modal-lg" role="document" style="width: 90%; max-width: 1000px;">
    <div class="modal-content" style="border-radius: 16px; overflow: hidden; border: none; box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04);">
      
      <!-- Modal Header -->
      <div class="modal-header" style="background: #0f172a; color: #ffffff; padding: 16px 24px; border-bottom: 1px solid #1e293b;">
        <button type="button" class="close" data-dismiss="modal" aria-label="Close" style="color: #94a3b8; opacity: 1; font-size: 24px; text-shadow: none;">
          <span aria-hidden="true">&times;</span>
        </button>
        <div style="display: flex; align-items: center; gap: 10px;">
          <div style="width: 32px; height: 32px; border-radius: 8px; background: #2563eb; color: #fff; display: flex; align-items: center; justify-content: center; font-size: 15px;">
            <i class="fa fa-chart-pie"></i>
          </div>
          <div>
            <h4 class="modal-title" id="myModalLabel" style="font-size: 16px; font-weight: 800; margin: 0; color: #ffffff;">
              Enterprise Dealership Profit & Loss Intelligence
            </h4>
            <small style="font-size: 11.5px; color: #94a3b8;">Real-time Sales, Principal Subsidies, DP Product Cost & Net Margin</small>
          </div>
        </div>
      </div>

      <!-- Quick Date Switcher Bar -->
      <div style="background: #f8fafc; padding: 12px 24px; border-bottom: 1px solid #e2e8f0; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 10px;">
        <div class="btn-group" id="modal_profit_date_presets" role="group" style="box-shadow: 0 1px 3px rgba(0,0,0,0.05); border-radius: 8px; overflow: hidden;">
          <button type="button" class="btn btn-sm btn-default modal-preset-btn" data-range="today" onclick="setModalProfitRange('today')" style="font-weight: 600; padding: 6px 14px;">
            ⚡ Today
          </button>
          <button type="button" class="btn btn-sm btn-default modal-preset-btn" data-range="yesterday" onclick="setModalProfitRange('yesterday')" style="font-weight: 600; padding: 6px 14px;">
            Yesterday
          </button>
          <button type="button" class="btn btn-sm btn-primary modal-preset-btn active" data-range="this_month" onclick="setModalProfitRange('this_month')" style="font-weight: 700; padding: 6px 16px;">
            📅 This Month
          </button>
          <button type="button" class="btn btn-sm btn-default modal-preset-btn" data-range="this_fy" onclick="setModalProfitRange('this_fy')" style="font-weight: 600; padding: 6px 14px;">
            📊 Current FY
          </button>
        </div>

        <div style="display: flex; align-items: center; gap: 8px;">
          <span style="font-size: 12px; font-weight: 700; color: #64748b;" id="modal_selected_date_label">
            {{ date('01 M Y') }} ~ {{ date('t M Y') }}
          </span>
        </div>
      </div>

      <!-- Modal Body -->
      <div class="modal-body" style="padding: 20px 24px; background: #ffffff;">
        <input type="hidden" id="modal_today" value="{{ \Carbon::now()->format('Y-m-d') }}">
        <div id="todays_profit" style="min-height: 250px;">
          <div class="text-center" style="padding: 40px 0;">
            <i class="fa fa-spinner fa-spin fa-2x text-primary"></i>
            <p style="margin-top: 10px; color: #64748b; font-size: 13px;">Computing dealership revenue & margin...</p>
          </div>
        </div>
      </div>

      <!-- Modal Footer -->
      <div class="modal-footer" style="background: #f8fafc; border-top: 1px solid #e2e8f0; padding: 12px 24px; display: flex; align-items: center; justify-content: space-between;">
        <a href="{{ action([\App\Http\Controllers\ReportController::class, 'getProfitLoss']) }}" class="btn btn-sm btn-default text-primary" style="font-weight: 700; border-radius: 8px;">
          <i class="fa fa-external-link-alt"></i> Open Full Profit & Loss Report Matrix &rarr;
        </a>
        <button type="button" class="btn btn-sm btn-default" data-dismiss="modal" style="font-weight: 700; border-radius: 8px; padding: 6px 18px;">
          @lang('messages.close')
        </button>
      </div>

    </div>
  </div>
</div>