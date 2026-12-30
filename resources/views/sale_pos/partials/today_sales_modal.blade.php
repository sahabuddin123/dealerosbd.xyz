<!-- Today's Customer Sales Modal -->
<div class="modal fade" id="pos_today_sales_modal" tabindex="-1" role="dialog" aria-labelledby="posTodaySalesModalLabel">
    <div class="modal-dialog modal-md" role="document">
        <div class="modal-content" style="border-radius: 8px; overflow: hidden; box-shadow: 0 10px 25px rgba(0,0,0,0.2); border: none;">
            <div class="modal-header" style="background: #1e293b; color: #ffffff; padding: 12px 18px; border-bottom: 1px solid #334155;">
                <button type="button" class="close" data-dismiss="modal" aria-label="Close" style="color: #ffffff; opacity: 0.8; font-size: 22px; text-shadow: none;">
                    <span aria-hidden="true">&times;</span>
                </button>
                <h4 class="modal-title" id="posTodaySalesModalLabel" style="font-weight: 700; font-size: 15px; margin: 0; display: flex; align-items: center; gap: 8px;">
                    <i class="fas fa-receipt text-primary"></i> <span id="pos_today_sales_modal_title">Today's Sales</span>
                </h4>
            </div>
            <div class="modal-body" style="padding: 16px; background: #ffffff;">
                <div id="pos_today_sales_loading" class="text-center" style="display: none; padding: 30px 0;">
                    <i class="fa fa-spinner fa-spin fa-2x text-primary"></i>
                    <p style="margin-top: 10px; color: #64748b; font-weight: 600; font-size: 13px;">Loading today's sales...</p>
                </div>
                <div id="pos_today_sales_content">
                    <div class="table-responsive" id="pos_today_sales_table_wrap">
                        <table class="table table-bordered table-striped table-hover mb-0" id="pos_today_sales_table" style="margin-bottom: 0;">
                            <thead style="background: #f8fafc; font-weight: 700; color: #334155; font-size: 12.5px;">
                                <tr>
                                    <th style="width: 40%;">Invoice No.</th>
                                    <th style="width: 30%;">Time</th>
                                    <th class="text-right" style="width: 30%;">Amount</th>
                                </tr>
                            </thead>
                            <tbody style="font-size: 13px; color: #1e293b;">
                                <!-- Dynamically populated -->
                            </tbody>
                            <tfoot style="background: #f1f5f9; font-weight: 800; color: #0f172a; font-size: 13.5px;">
                                <tr>
                                    <th colspan="2" class="text-right">TOTAL TODAY SALES</th>
                                    <th class="text-right" id="pos_today_sales_total" style="color: #16a34a; font-size: 14px;">৳ 0.00</th>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                    <div id="pos_today_sales_empty" class="text-center" style="display: none; padding: 30px 15px; color: #64748b;">
                        <i class="fas fa-shopping-bag fa-3x" style="color: #cbd5e1; margin-bottom: 12px;"></i>
                        <p style="margin-top: 8px; font-weight: 700; color: #334155; font-size: 14px;">No sales found for this customer today.</p>
                        <p style="font-size: 13px; color: #64748b; margin-bottom: 0;">Total Today Sales: <strong style="color: #0f172a;">৳ 0.00</strong></p>
                    </div>
                </div>
            </div>
            <div class="modal-footer" style="background: #f8fafc; padding: 10px 18px; border-top: 1px solid #e2e8f0;">
                <button type="button" class="btn btn-default btn-flat" data-dismiss="modal" style="border-radius: 4px; font-weight: 600;">Close</button>
            </div>
        </div>
    </div>
</div>
