<?php

namespace App\Http\Controllers;

use App\BusinessLocation;
use App\Charts\CommonChart;
use App\Currency;
use App\Media;
use App\Transaction;
use App\User;
use App\Utils\BusinessUtil;
use App\Utils\ModuleUtil;
use App\Utils\RestaurantUtil;
use App\Utils\TransactionUtil;
use App\Utils\ProductUtil;
use App\Utils\Util;
use App\VariationLocationDetails;
use Datatables;
use DB;
use Illuminate\Http\Request;
use Illuminate\Notifications\DatabaseNotification;

class HomeController extends Controller
{
    /**
     * All Utils instance.
     */
    protected $businessUtil;

    protected $transactionUtil;

    protected $moduleUtil;

    protected $commonUtil;

    protected $restUtil;
    protected $productUtil;

    /**
     * Create a new controller instance.
     *
     * @return void
     */
    public function __construct(
        BusinessUtil $businessUtil,
        TransactionUtil $transactionUtil,
        ModuleUtil $moduleUtil,
        Util $commonUtil,
        RestaurantUtil $restUtil,
        ProductUtil $productUtil,
    ) {
        $this->businessUtil = $businessUtil;
        $this->transactionUtil = $transactionUtil;
        $this->moduleUtil = $moduleUtil;
        $this->commonUtil = $commonUtil;
        $this->restUtil = $restUtil;
        $this->productUtil = $productUtil;
    }

    /**
     * Show the application dashboard.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        $user = auth()->user();
        if ($user->user_type == 'user_customer') {
            return redirect()->action([\Modules\Crm\Http\Controllers\DashboardController::class, 'index']);
        }

        $business_id = request()->hasSession() ? request()->session()->get('user.business_id') : session('user.business_id');
        if (empty($business_id)) {
            abort(403, 'Unauthorized action.');
        }

        $is_admin = $this->businessUtil->is_admin(auth()->user());

        if (! auth()->user()->can('dashboard.data')) {
            return view('home.index');
        }

        $fy = $this->businessUtil->getCurrentFinancialYear($business_id);

        $currency_id = request()->hasSession() ? request()->session()->get('business.currency_id') : session('business.currency_id');
        $currency = Currency::where('id', $currency_id)->first();
        //ensure start date starts from at least 30 days before to get sells last 30 days
        $least_30_days = \Carbon::parse($fy['start'])->subDays(30)->format('Y-m-d');

        //get all sells
        $sells_this_fy = $this->transactionUtil->getSellsCurrentFy($business_id, $least_30_days, $fy['end']);

        $all_locations = BusinessLocation::forDropdown($business_id)->toArray();

        //Chart for sells last 30 days
        $labels = [];
        $all_sell_values = [];
        $dates = [];
        for ($i = 29; $i >= 0; $i--) {
            $date = \Carbon::now()->subDays($i)->format('Y-m-d');
            $dates[] = $date;

            $labels[] = date('j M Y', strtotime($date));

            $total_sell_on_date = $sells_this_fy->where('date', $date)->sum('total_sells');

            if (! empty($total_sell_on_date)) {
                $all_sell_values[] = (float) $total_sell_on_date;
            } else {
                $all_sell_values[] = 0;
            }
        }

        //Group sells by location
        $location_sells = [];
        foreach ($all_locations as $loc_id => $loc_name) {
            $values = [];
            foreach ($dates as $date) {
                $total_sell_on_date_location = $sells_this_fy->where('date', $date)->where('location_id', $loc_id)->sum('total_sells');

                if (! empty($total_sell_on_date_location)) {
                    $values[] = (float) $total_sell_on_date_location;
                } else {
                    $values[] = 0;
                }
            }
            $location_sells[$loc_id]['loc_label'] = $loc_name;
            $location_sells[$loc_id]['values'] = $values;
        }

        $sells_chart_1 = new CommonChart;

        $sells_chart_1->labels($labels)
                        ->options($this->__chartOptions(__(
                            'home.total_sells',
                            ['currency' => $currency->code]
                            )));

        if (! empty($location_sells)) {
            foreach ($location_sells as $location_sell) {
                $sells_chart_1->dataset($location_sell['loc_label'], 'line', $location_sell['values']);
            }
        }

        if (count($all_locations) > 1) {
            $sells_chart_1->dataset(__('report.all_locations'), 'line', $all_sell_values);
        }

        $labels = [];
        $values = [];
        $date = strtotime($fy['start']);
        $last = date('m-Y', strtotime($fy['end']));
        $fy_months = [];
        do {
            $month_year = date('m-Y', $date);
            $fy_months[] = $month_year;

            $labels[] = \Carbon::createFromFormat('m-Y', $month_year)
                            ->format('M-Y');
            $date = strtotime('+1 month', $date);

            $total_sell_in_month_year = $sells_this_fy->where('yearmonth', $month_year)->sum('total_sells');

            if (! empty($total_sell_in_month_year)) {
                $values[] = (float) $total_sell_in_month_year;
            } else {
                $values[] = 0;
            }
        } while ($month_year != $last);

        $fy_sells_by_location_data = [];

        foreach ($all_locations as $loc_id => $loc_name) {
            $values_data = [];
            foreach ($fy_months as $month) {
                $total_sell_in_month_year_location = $sells_this_fy->where('yearmonth', $month)->where('location_id', $loc_id)->sum('total_sells');

                if (! empty($total_sell_in_month_year_location)) {
                    $values_data[] = (float) $total_sell_in_month_year_location;
                } else {
                    $values_data[] = 0;
                }
            }
            $fy_sells_by_location_data[$loc_id]['loc_label'] = $loc_name;
            $fy_sells_by_location_data[$loc_id]['values'] = $values_data;
        }

        $sells_chart_2 = new CommonChart;
        $sells_chart_2->labels($labels)
                    ->options($this->__chartOptions(__(
                        'home.total_sells',
                        ['currency' => $currency->code]
                            )));
        if (! empty($fy_sells_by_location_data)) {
            foreach ($fy_sells_by_location_data as $location_sell) {
                $sells_chart_2->dataset($location_sell['loc_label'], 'line', $location_sell['values']);
            }
        }
        if (count($all_locations) > 1) {
            $sells_chart_2->dataset(__('report.all_locations'), 'line', $values);
        }

        //Get Dashboard widgets from module
        $module_widgets = $this->moduleUtil->getModuleData('dashboard_widget');

        $widgets = [];

        foreach ($module_widgets as $widget_array) {
            if (! empty($widget_array['position'])) {
                $widgets[$widget_array['position']][] = $widget_array['widget'];
            }
        }

        // Get Dealership OS Statistics
        $total_companies_count = \App\DealershipCompany::where('business_id', $business_id)->count();
        $total_dsrs_count = \App\User::where('business_id', $business_id)->where(function($q) {
            $q->where('is_dsr', 1)->orWhere('is_cmmsn_agnt', 1);
        })->count();
        $total_retailers_count = \App\Contact::where('business_id', $business_id)->whereIn('type', ['customer', 'both'])->count();

        // Total Warehouse Inventory at DP Cost (+ Unsettled Damage Capital)
        $base_stock_dp_value = floatval(\DB::table('products as p')
            ->join('variations as v', 'p.id', '=', 'v.product_id')
            ->leftJoin('variation_location_details as vld', 'v.id', '=', 'vld.variation_id')
            ->where('p.business_id', $business_id)
            ->select(\DB::raw('SUM(COALESCE(vld.qty_available, 0) * COALESCE(NULLIF(v.dp, 0), v.default_purchase_price, 0)) as total_val'))
            ->value('total_val') ?? 0);
        $damage_capital = $this->transactionUtil->getUnsettledDamageCapital($business_id);
        $free_goods_amount_capital = $this->transactionUtil->getFreeGoodsAmountCapital($business_id);
        $total_stock_dp_value = $base_stock_dp_value + $damage_capital + $free_goods_amount_capital;

        // Today's Pulse
        $today_sales = \App\Transaction::where('business_id', $business_id)
            ->where('type', 'sell')
            ->where('status', 'final')
            ->whereDate('transaction_date', date('Y-m-d'))
            ->sum('final_total') ?? 0;

        $today_invoices_count = \App\Transaction::where('business_id', $business_id)
            ->where('type', 'sell')
            ->where('status', 'final')
            ->whereDate('transaction_date', date('Y-m-d'))
            ->count();

        // Dashboard default period (Current Month — matches default date filter)
        $dash_start = date('Y-m-01');
        $dash_end = date('Y-m-d');
        $dash_period_label = date('01 M Y') . ' – ' . date('d M Y');

        // Top Companies by Sales for the Dashboard Period via authoritative P&L/Profitability breakdown
        $company_breakdown = $this->transactionUtil->getCompanyProfitabilityBreakdown($business_id, $dash_start, $dash_end);

        // Live Warehouse Stock per Company (strictly p.company_id — never colliding p.brand_id)
        $stock_by_comp = \DB::table('products as p')
            ->join('variations as v', 'p.id', '=', 'v.product_id')
            ->leftJoin('variation_location_details as vld', 'v.id', '=', 'vld.variation_id')
            ->where('p.business_id', $business_id)
            ->whereNotNull('p.company_id')
            ->groupBy('p.company_id')
            ->select(
                'p.company_id',
                \DB::raw('SUM(COALESCE(vld.qty_available, 0) * COALESCE(NULLIF(v.dp, 0), v.default_purchase_price, 0)) as stock_val_base')
            )
            ->pluck('stock_val_base', 'p.company_id');

        $top_companies = collect($company_breakdown)
            ->sortByDesc('total_sells')
            ->take(8)
            ->map(function ($row) use ($business_id, $stock_by_comp) {
                $cid = $row['id'];
                $stock_base = floatval($stock_by_comp[$cid] ?? 0);
                $comp_dmg = $this->transactionUtil->getUnsettledDamageCapital($business_id, null, null, null, null, $cid);
                $comp_fg = $this->transactionUtil->getFreeGoodsAmountCapital($business_id, null, null, null, $cid);

                return (object) [
                    'id' => $cid,
                    'name' => $row['company'],
                    'code' => $row['code'],
                    'total_sales' => $row['total_sells'],
                    'total_subsidies' => $row['company_subsidies'],
                    'stock_val' => $stock_base + $comp_dmg + $comp_fg,
                    'gross_profit' => $row['net_realized_profit'],
                    'margin_pct' => $row['margin_pct'],
                    'total_invoices' => $row['total_invoices'],
                ];
            })
            ->values();

        // Top DSR Performance for the SAME Dashboard Period (with Advance separated from Due)
        $top_dsrs = \App\User::where('business_id', $business_id)
            ->where(function($q) {
                $q->where('is_dsr', 1)->orWhere('is_cmmsn_agnt', 1);
            })
            ->get()
            ->map(function($dsr) use ($business_id, $dash_start, $dash_end) {
                $txns = \App\Transaction::where('business_id', $business_id)
                    ->where('type', 'sell')
                    ->where('status', 'final')
                    ->whereDate('transaction_date', '>=', $dash_start)
                    ->whereDate('transaction_date', '<=', $dash_end)
                    ->where(function($q) use ($dsr) {
                        $q->where('commission_agent', $dsr->id)->orWhere('dsr_user_id', $dsr->id);
                    })
                    ->with('payment_lines')
                    ->get();
                $sales = floatval($txns->sum('final_total'));
                $collected = 0.0;
                foreach ($txns as $t) {
                    $collected += floatval($t->payment_lines->sum('amount'));
                }
                $due = max(0.0, $sales - $collected);
                $advance = max(0.0, $collected - $sales);
                $target = floatval($dsr->dsr_target ?? 0);
                $pct = $target > 0 ? ($sales / $target) * 100 : 100;
                $collection_pct = $sales > 0 ? min(100.0, ($collected / $sales) * 100) : 0.0;

                return [
                    'id' => $dsr->id,
                    'name' => trim(($dsr->surname ?? '') . ' ' . $dsr->first_name . ' ' . ($dsr->last_name ?? '')),
                    'routes' => $dsr->assigned_routes ?? 'All Routes',
                    'sales' => $sales,
                    'collected' => $collected,
                    'due' => $due,
                    'advance' => $advance,
                    'target' => $target,
                    'achievement_pct' => $pct,
                    'collection_pct' => round($collection_pct, 1),
                ];
            })
            ->filter(function ($d) {
                return $d['sales'] > 0 || $d['collected'] > 0;
            })
            ->sortByDesc('sales')
            ->values()
            ->take(7);

        $common_settings = ! empty(session('business.common_settings')) ? session('business.common_settings') : [];

        return view('home.index', compact(
            'sells_chart_1', 
            'sells_chart_2', 
            'widgets', 
            'all_locations', 
            'common_settings', 
            'is_admin',
            'total_companies_count',
            'total_dsrs_count',
            'total_retailers_count',
            'total_stock_dp_value',
            'base_stock_dp_value',
            'damage_capital',
            'free_goods_amount_capital',
            'today_sales',
            'today_invoices_count',
            'dash_period_label',
            'top_companies',
            'top_dsrs'
        ));
    }

    /**
     * Retrieves purchase and sell details for a given time period.
     *
     * @return \Illuminate\Http\Response
     */
    public function getTotals()
    {
        if (request()->ajax()) {
            $start = request()->start;
            $end = request()->end;
            $location_id = request()->location_id;
            $business_id = request()->hasSession() ? request()->session()->get('user.business_id') : session('user.business_id');
        if (empty($business_id)) {
            abort(403, 'Unauthorized action.');
        }

            // get user id parameter
            $created_by = request()->user_id;

            $purchase_details = $this->transactionUtil->getPurchaseTotals($business_id, $start, $end, $location_id, $created_by);

            $sell_details = $this->transactionUtil->getSellTotals($business_id, $start, $end, $location_id, $created_by);

            $total_ledger_discount = $this->transactionUtil->getTotalLedgerDiscount($business_id, $start, $end);

            $purchase_details['purchase_due'] = $purchase_details['purchase_due'] - $total_ledger_discount['total_purchase_discount'];

            $transaction_types = [
                'purchase_return', 'sell_return', 'expense',
            ];

            $transaction_totals = $this->transactionUtil->getTransactionTotals(
                $business_id,
                $transaction_types,
                $start,
                $end,
                $location_id,
                $created_by
            );

            $total_purchase_inc_tax = ! empty($purchase_details['total_purchase_inc_tax']) ? $purchase_details['total_purchase_inc_tax'] : 0;
            $total_purchase_return_inc_tax = $transaction_totals['total_purchase_return_inc_tax'];

            $output = $purchase_details;
            $output['total_purchase'] = $total_purchase_inc_tax;
            $output['total_purchase_return'] = $total_purchase_return_inc_tax;
            $output['total_purchase_return_paid'] = $this->transactionUtil->getTotalPurchaseReturnPaid($business_id, $start, $end, $location_id);

            $total_sell_inc_tax = ! empty($sell_details['total_sell_inc_tax']) ? $sell_details['total_sell_inc_tax'] : 0;
            $total_sell_return_inc_tax = ! empty($transaction_totals['total_sell_return_inc_tax']) ? $transaction_totals['total_sell_return_inc_tax'] : 0;
            $output['total_sell_return_paid'] = $this->transactionUtil->getTotalSellReturnPaid($business_id, $start, $end, $location_id);

            $output['total_sell'] = $total_sell_inc_tax;
            $output['total_sell_return'] = $total_sell_return_inc_tax;

            $output['invoice_due'] = $sell_details['invoice_due'] - $total_ledger_discount['total_sell_discount'];
            $output['total_expense'] = $transaction_totals['total_expense'];

            //NET = TOTAL SALES - INVOICE DUE - EXPENSE
            $output['net'] = $output['total_sell'] - $output['invoice_due'] - $output['total_expense'];

            // Dealership specific statistics (Subsidies, Damages, Realized Margin) via single authoritative source of truth
            $permitted_locations = auth()->user() ? auth()->user()->permitted_locations() : 'all';
            $pl_data = $this->transactionUtil->getProfitLossDetails($business_id, $location_id, $start, $end, $created_by, $permitted_locations);

            $realized_revenue = floatval($pl_data['realized_revenue'] ?? ($pl_data['net_market_sales'] + $pl_data['realized_subsidies']));
            $true_gross_profit = floatval($pl_data['realized_gross_profit'] ?? (($pl_data['gross_profit'] ?? 0) + ($pl_data['realized_subsidies'] ?? 0)));
            $cogs_val = floatval($pl_data['realized_cogs'] ?? 0);
            $margin_pct = $realized_revenue > 0 ? ($true_gross_profit / $realized_revenue) * 100 : 0;

            $total_principal_recovery = floatval($pl_data['total_principal_claims'] ?? ($pl_data['realized_subsidies'] + $pl_data['outstanding_claims']));
            $realized_subsidies = floatval($pl_data['realized_subsidies'] ?? 0);
            $outstanding_claims = floatval($pl_data['outstanding_claims'] ?? 0);
            $total_company_discount = floatval($pl_data['company_trade_discount'] ?? 0);
            $total_products_damage = floatval($pl_data['damage_claim'] ?? 0);
            $products_damage_deductions = floatval($pl_data['products_damage_deductions'] ?? 0);
            $expected_economic_gross_profit = floatval($pl_data['expected_gross_profit'] ?? ($true_gross_profit + $outstanding_claims));

            // Invoices delivered count
            $dealership_sell_query = Transaction::where('business_id', $business_id)
                ->where('type', 'sell')
                ->where('status', 'final');
            if (!empty($start) && !empty($end)) {
                if ($start == $end) {
                    $dealership_sell_query->whereDate('transaction_date', $start);
                } else {
                    $dealership_sell_query->whereDate('transaction_date', '>=', $start)
                                          ->whereDate('transaction_date', '<=', $end);
                }
            }
            if (!empty($location_id)) {
                $dealership_sell_query->where('location_id', $location_id);
            }
            if (!empty($created_by)) {
                $dealership_sell_query->where(function($q) use ($created_by) {
                    $q->where('created_by', $created_by)
                      ->orWhere('commission_agent', $created_by)
                      ->orWhere('dsr_user_id', $created_by);
                });
            }
            $invoices_delivered_count = $dealership_sell_query->count();

            $output['total_sell'] = floatval($pl_data['net_market_sales'] ?? $total_sell_inc_tax);
            $output['gross_market_sales'] = floatval($pl_data['gross_market_sales'] ?? 0);
            $output['dealer_discount'] = floatval($pl_data['dealer_discount'] ?? 0);
            $output['company_discount'] = $total_company_discount;
            $output['total_company_subsidies'] = $total_principal_recovery;
            $output['total_principal_recovery'] = $total_principal_recovery;
            $output['realized_subsidies'] = $realized_subsidies;
            $output['outstanding_claims'] = $outstanding_claims;
            $output['total_products_damage'] = $total_products_damage;
            $output['products_damage_deductions'] = $products_damage_deductions;
            $output['total_cogs'] = $cogs_val;
            $output['realized_revenue'] = $realized_revenue;
            $output['true_gross_profit'] = $true_gross_profit;
            $output['net_profit'] = floatval($pl_data['net_profit'] ?? 0);
            $output['margin_pct'] = round($margin_pct, 2);
            $output['invoices_delivered_count'] = $invoices_delivered_count;
            $output['expected_economic_inflow'] = $realized_revenue;
            $output['expected_economic_gross_profit'] = $true_gross_profit;

            return $output;
        }
    }

    /**
     * Retrieves sell products whose available quntity is less than alert quntity.
     *
     * @return \Illuminate\Http\Response
     */
    public function getProductStockAlert()
    {
        if (request()->ajax()) {
            $business_id = request()->session()->get('user.business_id');
            $permitted_locations = auth()->user()->permitted_locations();
            $products = $this->productUtil->getProductAlert($business_id, $permitted_locations);

            return Datatables::of($products)
                ->editColumn('product', function ($row) {
                    if ($row->type == 'single') {
                        return $row->product.' ('.$row->sku.')';
                    } else {
                        return $row->product.' - '.$row->product_variation.' - '.$row->variation.' ('.$row->sub_sku.')';
                    }
                })
                ->editColumn('stock', function ($row) {
                    $stock = $row->stock ? $row->stock : 0;

                    return '<span data-is_quantity="true" class="display_currency" data-currency_symbol=false>'.(float) $stock.'</span> '.$row->unit;
                })
                ->removeColumn('sku')
                ->removeColumn('sub_sku')
                ->removeColumn('unit')
                ->removeColumn('type')
                ->removeColumn('product_variation')
                ->removeColumn('variation')
                ->rawColumns([2])
                ->make(false);
        }
    }

    /**
     * Retrieves payment dues for the purchases.
     *
     * @return \Illuminate\Http\Response
     */
    public function getPurchasePaymentDues()
    {
        if (request()->ajax()) {
            $business_id = request()->session()->get('user.business_id');
            $today = \Carbon::now()->format('Y-m-d H:i:s');

            $query = Transaction::join(
                'contacts as c',
                'transactions.contact_id',
                '=',
                'c.id'
            )
                    ->leftJoin(
                        'transaction_payments as tp',
                        'transactions.id',
                        '=',
                        'tp.transaction_id'
                    )
                    ->where('transactions.business_id', $business_id)
                    ->where('transactions.type', 'purchase')
                    ->where('transactions.payment_status', '!=', 'paid')
                    ->whereRaw("DATEDIFF( DATE_ADD( transaction_date, INTERVAL IF(transactions.pay_term_type = 'days', transactions.pay_term_number, 30 * transactions.pay_term_number) DAY), '$today') <= 7");

            //Check for permitted locations of a user
            $permitted_locations = auth()->user()->permitted_locations();
            if ($permitted_locations != 'all') {
                $query->whereIn('transactions.location_id', $permitted_locations);
            }

            if (! empty(request()->input('location_id'))) {
                $query->where('transactions.location_id', request()->input('location_id'));
            }

            $dues = $query->select(
                'transactions.id as id',
                'c.name as supplier',
                'c.supplier_business_name',
                'ref_no',
                'final_total',
                DB::raw('SUM(tp.amount) as total_paid')
            )
                        ->groupBy('transactions.id');

            return Datatables::of($dues)
                ->addColumn('due', function ($row) {
                    $total_paid = ! empty($row->total_paid) ? $row->total_paid : 0;
                    $due = $row->final_total - $total_paid;

                    return '<span class="display_currency" data-currency_symbol="true">'.
                    $due.'</span>';
                })
                ->addColumn('action', '@can("purchase.create") <a href="{{action([\App\Http\Controllers\TransactionPaymentController::class, \'addPayment\'], [$id])}}" class="tw-dw-btn tw-dw-btn-xs tw-dw-btn-outline tw-dw-btn-accent add_payment_modal"><i class="fas fa-money-bill-alt"></i> @lang("purchase.add_payment")</a> @endcan')
                ->removeColumn('supplier_business_name')
                ->editColumn('supplier', '@if(!empty($supplier_business_name)) {{$supplier_business_name}}, <br> @endif {{$supplier}}')
                ->editColumn('ref_no', function ($row) {
                    if (auth()->user()->can('purchase.view')) {
                        return  '<a href="#" data-href="'.action([\App\Http\Controllers\PurchaseController::class, 'show'], [$row->id]).'"
                                    class="btn-modal" data-container=".view_modal">'.$row->ref_no.'</a>';
                    }

                    return $row->ref_no;
                })
                ->removeColumn('id')
                ->removeColumn('final_total')
                ->removeColumn('total_paid')
                ->rawColumns([0, 1, 2, 3])
                ->make(false);
        }
    }

    /**
     * Retrieves payment dues for the purchases.
     *
     * @return \Illuminate\Http\Response
     */
    public function getSalesPaymentDues()
    {
        if (request()->ajax()) {
            $business_id = request()->session()->get('user.business_id');
            $today = \Carbon::now()->format('Y-m-d H:i:s');

            $query = Transaction::join(
                'contacts as c',
                'transactions.contact_id',
                '=',
                'c.id'
            )
                    ->leftJoin(
                        'transaction_payments as tp',
                        'transactions.id',
                        '=',
                        'tp.transaction_id'
                    )
                    ->where('transactions.business_id', $business_id)
                    ->where('transactions.type', 'sell')
                    ->where('transactions.payment_status', '!=', 'paid')
                    ->whereNotNull('transactions.pay_term_number')
                    ->whereNotNull('transactions.pay_term_type')
                    ->whereRaw("DATEDIFF( DATE_ADD( transaction_date, INTERVAL IF(transactions.pay_term_type = 'days', transactions.pay_term_number, 30 * transactions.pay_term_number) DAY), '$today') <= 7");

            //Check for permitted locations of a user
            $permitted_locations = auth()->user()->permitted_locations();
            if ($permitted_locations != 'all') {
                $query->whereIn('transactions.location_id', $permitted_locations);
            }

            if (! empty(request()->input('location_id'))) {
                $query->where('transactions.location_id', request()->input('location_id'));
            }

            $dues = $query->select(
                'transactions.id as id',
                'c.name as customer',
                'c.supplier_business_name',
                'transactions.invoice_no',
                'final_total',
                DB::raw('SUM(tp.amount) as total_paid')
            )
                        ->groupBy('transactions.id');

            return Datatables::of($dues)
                ->addColumn('due', function ($row) {
                    $total_paid = ! empty($row->total_paid) ? $row->total_paid : 0;
                    $due = $row->final_total - $total_paid;

                    return '<span class="display_currency" data-currency_symbol="true">'.
                    $due.'</span>';
                })
                ->editColumn('invoice_no', function ($row) {
                    if (auth()->user()->can('sell.view')) {
                        return  '<a href="#" data-href="'.action([\App\Http\Controllers\SellController::class, 'show'], [$row->id]).'"
                                    class="btn-modal" data-container=".view_modal">'.$row->invoice_no.'</a>';
                    }

                    return $row->invoice_no;
                })
                ->addColumn('action', '@if(auth()->user()->can("sell.create") || auth()->user()->can("direct_sell.access")) <a href="{{action([\App\Http\Controllers\TransactionPaymentController::class, \'addPayment\'], [$id])}}" class="tw-dw-btn tw-dw-btn-xs tw-dw-btn-outline tw-dw-btn-accent add_payment_modal"><i class="fas fa-money-bill-alt"></i> @lang("purchase.add_payment")</a> @endif')
                ->editColumn('customer', '@if(!empty($supplier_business_name)) {{$supplier_business_name}}, <br> @endif {{$customer}}')
                ->removeColumn('supplier_business_name')
                ->removeColumn('id')
                ->removeColumn('final_total')
                ->removeColumn('total_paid')
                ->rawColumns([0, 1, 2, 3])
                ->make(false);
        }
    }

    public function loadMoreNotifications()
    {
        $notifications = auth()->user()->notifications()->orderBy('created_at', 'DESC')->paginate(10);

        if (request()->input('page') == 1) {
            auth()->user()->unreadNotifications->markAsRead();
        }
        $notifications_data = $this->commonUtil->parseNotifications($notifications);

        return view('layouts.partials.notification_list', compact('notifications_data'));
    }

    /**
     * Function to count total number of unread notifications
     *
     * @return json
     */
    public function getTotalUnreadNotifications()
    {
        $unread_notifications = auth()->user()->unreadNotifications;
        $total_unread = $unread_notifications->count();

        $notification_html = '';
        $modal_notifications = [];
        foreach ($unread_notifications as $unread_notification) {
            if (isset($data['show_popup'])) {
                $modal_notifications[] = $unread_notification;
                $unread_notification->markAsRead();
            }
        }
        if (! empty($modal_notifications)) {
            $notification_html = view('home.notification_modal')->with(['notifications' => $modal_notifications])->render();
        }

        return [
            'total_unread' => $total_unread,
            'notification_html' => $notification_html,
        ];
    }

    private function __chartOptions($title)
    {
        return [
            'yAxis' => [
                'title' => [
                    'text' => $title,
                ],
            ],
            'legend' => [
                'align' => 'right',
                'verticalAlign' => 'top',
                'floating' => true,
                'layout' => 'vertical',
                'padding' => 20,
            ],
        ];
    }

    public function getCalendar()
    {
        $business_id = request()->session()->get('user.business_id');
        $is_admin = $this->restUtil->is_admin(auth()->user(), $business_id);
        $is_superadmin = auth()->user()->can('superadmin');
        if (request()->ajax()) {
            $data = [
                'start_date' => request()->start,
                'end_date' => request()->end,
                'user_id' => ($is_admin || $is_superadmin) && ! empty(request()->user_id) ? request()->user_id : auth()->user()->id,
                'location_id' => ! empty(request()->location_id) ? request()->location_id : null,
                'business_id' => $business_id,
                'events' => request()->events ?? [],
                'color' => '#007FFF',
            ];
            $events = [];

            if (in_array('bookings', $data['events'])) {
                $events = $this->restUtil->getBookingsForCalendar($data);
            }

            $module_events = $this->moduleUtil->getModuleData('calendarEvents', $data);

            foreach ($module_events as $module_event) {
                $events = array_merge($events, $module_event);
            }

            return $events;
        }

        $all_locations = BusinessLocation::forDropdown($business_id)->toArray();
        $users = [];
        if ($is_admin) {
            $users = User::forDropdown($business_id, false);
        }

        $event_types = [
            'bookings' => [
                'label' => __('restaurant.bookings'),
                'color' => '#007FFF',
            ],
        ];
        $module_event_types = $this->moduleUtil->getModuleData('eventTypes');
        foreach ($module_event_types as $module_event_type) {
            $event_types = array_merge($event_types, $module_event_type);
        }

        return view('home.calendar')->with(compact('all_locations', 'users', 'event_types'));
    }

    public function showNotification($id)
    {
        $notification = auth()->user()->notifications()->findOrFail($id);

        $data = $notification->data;

        $notification->markAsRead();

        return view('home.notification_modal')->with([
            'notifications' => [$notification],
        ]);
    }

    public function attachMediasToGivenModel(Request $request)
    {
        if ($request->ajax()) {
            try {
                $business_id = request()->session()->get('user.business_id');

                $model_id = $request->input('model_id');
                $model = ltrim((string) $request->input('model_type'), '\\');
                $model_media_type = $request->input('model_media_type');

                $allowed_models = [
                    'App\Transaction',
                    'App\TransactionPayment',
                    'App\DocumentAndNote',
                    'App\Product',
                    'App\Variation',
                    'App\Contact',
                    'App\User',
                    'App\Business',
                    'Modules\Essentials\Entities\Document',
                    'Modules\Essentials\Entities\EssentialsTodoComment',
                    'Modules\Essentials\Entities\ToDo',
                    'Modules\Project\Entities\ProjectTask',
                    'Modules\Repair\Entities\JobSheet',
                ];

                if (! in_array($model, $allowed_models, true) || ! class_exists($model)) {
                    abort(403, 'Unauthorized model type.');
                }

                DB::beginTransaction();

                //find model to which medias are to be attached
                $model_to_be_attached = $model::where('business_id', $business_id)
                                        ->findOrFail($model_id);

                Media::uploadMedia($business_id, $model_to_be_attached, $request, 'file', false, $model_media_type);

                DB::commit();

                $output = [
                    'success' => true,
                    'msg' => __('lang_v1.success'),
                ];
            } catch (Exception $e) {
                DB::rollBack();

                \Log::emergency('File:'.$e->getFile().'Line:'.$e->getLine().'Message:'.$e->getMessage());

                $output = [
                    'success' => false,
                    'msg' => __('messages.something_went_wrong'),
                ];
            }

            return $output;
        }
    }

    public function getUserLocation($latlng)
    {
        $latlng_array = explode(',', $latlng);

        $response = $this->moduleUtil->getLocationFromCoordinates($latlng_array[0], $latlng_array[1]);

        return ['address' => $response];
    }
}
