<?php

namespace App\Http\Controllers;

use App\Brands;
use App\BusinessLocation;
use App\Category;
use App\Contact;
use App\DealershipClaim;
use App\DealershipClaimLine;
use App\DealershipClaimSettlement;
use App\DealershipCompany;
use App\FreeGoodsSettlement;
use App\Product;
use App\PurchaseLine;
use App\Transaction;
use App\TransactionPayment;
use App\TransactionSellLine;
use App\User;
use App\Utils\BusinessUtil;
use App\Utils\ContactUtil;
use App\Utils\ModuleUtil;
use App\Utils\ProductUtil;
use App\Utils\TransactionUtil;
use App\Variation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Yajra\DataTables\Facades\DataTables;

class DealershipController extends Controller
{
    protected $businessUtil;
    protected $transactionUtil;
    protected $productUtil;
    protected $moduleUtil;
    protected $contactUtil;

    public function __construct(
        BusinessUtil $businessUtil,
        TransactionUtil $transactionUtil,
        ProductUtil $productUtil,
        ModuleUtil $moduleUtil,
        ContactUtil $contactUtil
    ) {
        $this->businessUtil = $businessUtil;
        $this->transactionUtil = $transactionUtil;
        $this->productUtil = $productUtil;
        $this->moduleUtil = $moduleUtil;
        $this->contactUtil = $contactUtil;
    }

    /**
     * Resolve authenticated tenant business_id or fail closed (403).
     */
    private function resolveBusinessId(): int
    {
        $business_id = request()->hasSession()
            ? request()->session()->get('user.business_id')
            : session('user.business_id');

        if (empty($business_id)) {
            abort(403, 'Unauthorized action.');
        }

        return (int) $business_id;
    }

    /**
     * Require superadmin, business admin, or at least one explicit permission.
     */
    private function authorizeAction(array $permissions): void
    {
        $user = auth()->user();
        if (! $user) {
            abort(403, 'Unauthorized action.');
        }
        if ($user->can('superadmin') || $this->businessUtil->is_admin($user)) {
            return;
        }
        foreach ($permissions as $perm) {
            if ($user->can($perm)) {
                return;
            }
        }
        abort(403, 'Unauthorized action.');
    }

    // ==========================================
    // 1. COMPANY MANAGEMENT
    // ==========================================

    public function companiesIndex(Request $request)
    {
        $business_id = request()->session()->get('user.business_id');

        if ($request->ajax()) {
            $companies = DealershipCompany::where('business_id', $business_id)
                ->with(['supplier'])
                ->select(['id', 'name', 'code', 'supplier_id', 'contact_person', 'mobile', 'default_commission_percent', 'credit_limit', 'is_active', 'created_at']);

            return Datatables::of($companies)
                ->addColumn('supplier_name', function ($row) {
                    return $row->supplier ? $row->supplier->name : '-';
                })
                ->addColumn('current_stock_value', function ($row) use ($business_id) {
                    $stock_value = \Illuminate\Support\Facades\DB::table('products as p')
                        ->join('variations as v', 'p.id', '=', 'v.product_id')
                        ->leftJoin('variation_location_details as vld', 'v.id', '=', 'vld.variation_id')
                        ->where('p.business_id', $business_id)
                        ->where('p.company_id', $row->id)
                        ->selectRaw('COALESCE(SUM(vld.qty_available * COALESCE(NULLIF(v.tp, 0), v.default_sell_price, 0)), 0) as total_val')
                        ->value('total_val') ?? 0;

                    $color = $stock_value > 0 ? '#16a34a' : ($stock_value < 0 ? '#dc2626' : '#64748b');
                    return '<span style="color: ' . $color . '; font-weight: 800; font-size: 12.5px;">৳ ' . number_format($stock_value, 2) . '</span>';
                })
                ->editColumn('is_active', function ($row) {
                    return $row->is_active ? '<span class="label bg-green">Active</span>' : '<span class="label bg-red">Inactive</span>';
                })
                ->addColumn('action', function ($row) {
                    $html = '<div class="btn-group">';
                    $html .= '<a href="' . action([DealershipController::class, 'companyDashboard'], [$row->id]) . '" class="btn btn-xs btn-info" title="Statement & Dashboard"><i class="fa fa-tachometer-alt"></i> Statement</a> ';
                    $html .= '<button type="button" data-href="' . action([DealershipController::class, 'companiesEdit'], [$row->id]) . '" class="btn btn-xs btn-primary edit_company_button"><i class="glyphicon glyphicon-edit"></i> ' . __('messages.edit') . '</button> ';
                    $html .= '<button type="button" data-href="' . action([DealershipController::class, 'companiesDestroy'], [$row->id]) . '" class="btn btn-xs btn-danger delete_company_button"><i class="glyphicon glyphicon-trash"></i> ' . __('messages.delete') . '</button>';
                    $html .= '</div>';
                    return $html;
                })
                ->rawColumns(['current_stock_value', 'is_active', 'action'])
                ->make(true);
        }

        return view('dealership.companies.index');
    }

    public function companiesCreate()
    {
        $business_id = request()->session()->get('user.business_id');
        $suppliers = Contact::where('business_id', $business_id)->whereIn('type', ['supplier', 'both'])->pluck('name', 'id');

        return view('dealership.companies.create', compact('suppliers'));
    }

    public function companiesStore(Request $request)
    {
        $this->authorizeAction(['brand.create', 'product.create', 'business_settings.access']);
        $business_id = $this->resolveBusinessId();

        try {
            $input = $request->only(['name', 'code', 'supplier_id', 'contact_person', 'mobile', 'email', 'address', 'default_commission_percent', 'credit_limit', 'description', 'is_active']);
            $input['business_id'] = $business_id;
            $input['created_by'] = auth()->user()->id;
            $input['is_active'] = !empty($input['is_active']) ? 1 : 0;

            $company = DealershipCompany::create($input);

            // Auto-sync to Brands table and link products
            $this->syncCompanyToBrand($company);
            // Auto-sync to Supplier Contacts table
            $this->syncCompanyToSupplier($company);

            $output = [
                'success' => true,
                'msg' => __('dealership.company_added_success')
            ];
        } catch (\Exception $e) {
            \Log::emergency('File:' . $e->getFile() . 'Line:' . $e->getLine() . 'Message:' . $e->getMessage());
            $output = [
                'success' => false,
                'msg' => __('messages.something_went_wrong')
            ];
        }

        return $output;
    }

    public function companiesEdit($id)
    {
        $business_id = request()->session()->get('user.business_id');
        $company = DealershipCompany::where('business_id', $business_id)->findOrFail($id);
        $suppliers = Contact::where('business_id', $business_id)->whereIn('type', ['supplier', 'both'])->pluck('name', 'id');

        return view('dealership.companies.edit', compact('company', 'suppliers'));
    }

    public function companiesUpdate(Request $request, $id)
    {
        $this->authorizeAction(['brand.update', 'product.update', 'business_settings.access']);
        $business_id = $this->resolveBusinessId();

        try {
            $company = DealershipCompany::where('business_id', $business_id)->findOrFail($id);
            $input = $request->only(['name', 'code', 'supplier_id', 'contact_person', 'mobile', 'email', 'address', 'default_commission_percent', 'credit_limit', 'description', 'is_active']);
            $input['is_active'] = !empty($input['is_active']) ? 1 : 0;

            $company->update($input);

            // Auto-sync to Brands table and link products
            $this->syncCompanyToBrand($company);
            // Auto-sync to Supplier Contacts table
            $this->syncCompanyToSupplier($company);

            $output = [
                'success' => true,
                'msg' => __('dealership.company_updated_success')
            ];
        } catch (\Exception $e) {
            \Log::emergency('File:' . $e->getFile() . 'Line:' . $e->getLine() . 'Message:' . $e->getMessage());
            $output = [
                'success' => false,
                'msg' => __('messages.something_went_wrong')
            ];
        }

        return $output;
    }

    public function syncCompanyToSupplier(DealershipCompany $company)
    {
        $b_id = $company->business_id;
        $comp_name = trim($company->name);

        $supplier = null;
        if (!empty($company->supplier_id)) {
            $supplier = Contact::where('business_id', $b_id)
                ->whereIn('type', ['supplier', 'both'])
                ->find($company->supplier_id);
        }

        if (!$supplier) {
            $supplier = Contact::where('business_id', $b_id)
                ->whereIn('type', ['supplier', 'both'])
                ->where(function ($q) use ($comp_name) {
                    $q->where(DB::raw('LOWER(TRIM(name))'), strtolower($comp_name))
                      ->orWhere(DB::raw('LOWER(TRIM(supplier_business_name))'), strtolower($comp_name));
                })
                ->first();

            if (!$supplier) {
                $commonUtil = new \App\Utils\Util();
                $ref_count = $commonUtil->setAndGetReferenceCount('contacts', $b_id);
                $contact_id = $commonUtil->generateReferenceNumber('contacts', $ref_count, $b_id);

                $supplier = Contact::create([
                    'business_id' => $b_id,
                    'type' => 'supplier',
                    'contact_id' => $contact_id,
                    'name' => $comp_name,
                    'supplier_business_name' => $comp_name,
                    'mobile' => !empty($company->mobile) ? $company->mobile : '',
                    'email' => $company->email ?? null,
                    'address_line_1' => $company->address ?? null,
                    'contact_status' => 'active',
                    'created_by' => auth()->user()->id ?? 1,
                    'is_default' => 0,
                ]);
            }

            $company->supplier_id = $supplier->id;
            $company->save();
        }

        return $supplier;
    }

    public function syncCompanyToBrand(DealershipCompany $company)
    {
        $b_id = $company->business_id;
        $comp_name = trim($company->name);

        $brand = Brands::where('business_id', $b_id)
            ->where(function ($q) use ($comp_name) {
                $q->where(DB::raw('LOWER(TRIM(name))'), strtolower($comp_name));
            })
            ->first();

        if (!$brand) {
            $brand = Brands::create([
                'business_id' => $b_id,
                'name' => $comp_name,
                'description' => $company->description,
                'created_by' => $company->created_by ?? auth()->user()->id ?? 1,
                'company_id' => $company->id,
            ]);
        } else {
            $brand->company_id = $company->id;
            $brand->save();
        }

        // Link products
        Product::where('business_id', $b_id)
            ->where('brand_id', $brand->id)
            ->update(['company_id' => $company->id]);

        Product::where('business_id', $b_id)
            ->where('company_id', $company->id)
            ->whereNull('brand_id')
            ->update(['brand_id' => $brand->id]);

        return $brand;
    }

    public function companiesSyncAllBrands(Request $request)
    {
        $this->authorizeAction(['brand.create', 'brand.update', 'business_settings.access']);
        $business_id = $this->resolveBusinessId();

        try {
            $brands = Brands::where('business_id', $business_id)->get();
            $created_companies = 0;
            $updated_companies = 0;
            $linked_products = 0;

            foreach ($brands as $brand) {
                $brand_name = trim($brand->name);

                $company = DealershipCompany::where('business_id', $business_id)
                    ->where(function ($q) use ($brand_name) {
                        $q->where(DB::raw('LOWER(TRIM(name))'), strtolower($brand_name));
                    })
                    ->first();

                if (!$company) {
                    $clean_code = strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', $brand_name), 0, 4));
                    if (empty($clean_code)) {
                        $clean_code = 'CO' . rand(10, 99);
                    }

                    $company = DealershipCompany::create([
                        'business_id' => $business_id,
                        'name' => $brand_name,
                        'code' => $clean_code,
                        'description' => $brand->description ?? null,
                        'is_active' => 1,
                        'created_by' => auth()->user()->id ?? 1,
                        'default_commission_percent' => 0,
                        'credit_limit' => 0,
                    ]);
                    $created_companies++;
                } else {
                    $updated_companies++;
                }

                if ($brand->company_id != $company->id) {
                    $brand->company_id = $company->id;
                    $brand->save();
                }

                $affected = Product::where('business_id', $business_id)
                    ->where('brand_id', $brand->id)
                    ->where(function ($q) use ($company) {
                        $q->whereNull('company_id')
                          ->orWhere('company_id', '!=', $company->id);
                    })
                    ->update(['company_id' => $company->id]);

                $linked_products += $affected;
            }

            // Also ensure all existing companies have a matching brand
            $companies = DealershipCompany::where('business_id', $business_id)->get();
            foreach ($companies as $comp) {
                $this->syncCompanyToBrand($comp);
            }

            return [
                'success' => true,
                'msg' => "Successfully synchronized {$created_companies} new Companies from Brands ({$updated_companies} existing verified, {$linked_products} products mapped)."
            ];
        } catch (\Exception $e) {
            \Log::emergency('File:' . $e->getFile() . 'Line:' . $e->getLine() . 'Message:' . $e->getMessage());
            return [
                'success' => false,
                'msg' => 'Error: ' . $e->getMessage()
            ];
        }
    }

    public function companiesDestroy($id)
    {
        $this->authorizeAction(['brand.delete', 'business_settings.access']);
        $business_id = $this->resolveBusinessId();

        try {
            $company = DealershipCompany::where('business_id', $business_id)->findOrFail($id);

            $has_transactions = Transaction::where('business_id', $business_id)->where('company_id', $id)->exists();
            $has_products = Product::where('business_id', $business_id)->where('company_id', $id)->exists();
            $has_claims = DealershipClaim::where('business_id', $business_id)->where('company_id', $id)->exists();

            if ($has_transactions || $has_products || $has_claims) {
                return [
                    'success' => false,
                    'msg' => 'Cannot delete company with linked products, claims or transactions. Deactivate the company instead.'
                ];
            }

            $company->delete();

            $output = [
                'success' => true,
                'msg' => __('dealership.company_deleted_success')
            ];
        } catch (\Exception $e) {
            \Log::emergency('File:' . $e->getFile() . 'Line:' . $e->getLine() . 'Message:' . $e->getMessage());
            $output = [
                'success' => false,
                'msg' => __('messages.something_went_wrong')
            ];
        }

        return $output;
    }

    public function companyDashboard($id)
    {
        $business_id = request()->session()->get('user.business_id');
        $company = DealershipCompany::where('business_id', $business_id)->with(['supplier', 'brands'])->findOrFail($id);

        // 1. Basic Stats
        $total_products = Product::where('business_id', $business_id)
            ->where('company_id', $id)
            ->count();

        // 2. Stock Valuation
        $stock_query = Product::where('products.business_id', $business_id)
            ->join('variations as v', 'products.id', '=', 'v.product_id')
            ->leftJoin('variation_location_details as vld', 'v.id', '=', 'vld.variation_id')
            ->leftJoin('units as u', 'products.unit_id', '=', 'u.id')
            ->leftJoin('categories as cat', 'products.category_id', '=', 'cat.id')
            ->where('products.company_id', $id)
            ->select([
                'products.id',
                'products.name as product_name',
                'products.sku',
                'cat.name as category_name',
                'u.short_name as unit_name',
                DB::raw('COALESCE(NULLIF(v.dp, 0), v.default_purchase_price, 0) as dp'),
                DB::raw('COALESCE(NULLIF(v.tp, 0), v.default_sell_price, 0) as tp'),
                DB::raw('COALESCE(NULLIF(v.mrp, 0), v.sell_price_inc_tax, v.default_sell_price, 0) as mrp'),
                DB::raw('COALESCE(SUM(vld.qty_available), 0) as current_stock')
            ])
            ->groupBy('products.id', 'products.name', 'products.sku', 'cat.name', 'u.short_name', 'v.dp', 'v.tp', 'v.mrp', 'v.default_purchase_price', 'v.default_sell_price', 'v.sell_price_inc_tax')
            ->get();

        $stock_valuation_dp = 0;
        $stock_valuation_tp = 0;
        $total_stock_units = 0;
        foreach ($stock_query as $item) {
            $stock_valuation_dp += ($item->current_stock * $item->dp);
            $stock_valuation_tp += ($item->current_stock * $item->tp);
            $total_stock_units += $item->current_stock;
        }

        // 3. Sales & Collections for this company
        $transactions = Transaction::where('business_id', $business_id)
            ->where('type', 'sell')
            ->where('status', 'final')
            ->where(function($q) use ($id) {
                $q->where('company_id', $id)
                  ->orWhereHas('sell_lines.product', function($pq) use ($id) {
                      $pq->where('company_id', $id);
                  });
            })
            ->with(['contact', 'payment_lines', 'sale_commission_agent'])
            ->orderBy('transaction_date', 'desc')
            ->get();

        $total_sales = $transactions->sum('final_total');
        $total_collected = 0;
        foreach ($transactions as $t) {
            $total_collected += $t->payment_lines->sum('amount');
        }
        $total_due = max(0, $total_sales - $total_collected);

        // 4. Purchases
        $total_purchases = Transaction::where('business_id', $business_id)
            ->where('type', 'purchase')
            ->where('status', 'received')
            ->where('company_id', $id)
            ->sum('final_total');

        // 5. Claims & Damages
        $total_claims = DealershipClaim::where('business_id', $business_id)
            ->where('company_id', $id)
            ->sum('total_claim_amount');

        $settled_claims = DealershipClaim::where('business_id', $business_id)
            ->where('company_id', $id)
            ->where('status', 'settled')
            ->sum('settled_amount');

        // 6. Fast Moving Products
        $top_products = TransactionSellLine::join('products as p', 'transaction_sell_lines.product_id', '=', 'p.id')
            ->join('transactions as t', 'transaction_sell_lines.transaction_id', '=', 't.id')
            ->where('t.business_id', $business_id)
            ->where('p.company_id', $id)
            ->where('t.type', 'sell')
            ->where('t.status', 'final')
            ->select('p.name', 'p.sku', DB::raw('SUM(transaction_sell_lines.quantity) as total_qty'), DB::raw('SUM(transaction_sell_lines.quantity * transaction_sell_lines.unit_price) as total_amount'))
            ->groupBy('p.id', 'p.name', 'p.sku')
            ->orderBy('total_amount', 'desc')
            ->limit(10)
            ->get();

        // 7. Customer Due Breakdown for this Company
        $customer_dues = [];
        foreach ($transactions as $t) {
            if ($t->contact) {
                $cid = $t->contact->id;
                if (!isset($customer_dues[$cid])) {
                    $customer_dues[$cid] = [
                        'customer_name' => $t->contact->name,
                        'mobile' => $t->contact->mobile ?? '—',
                        'invoices_count' => 0,
                        'total_sales' => 0,
                        'total_paid' => 0,
                        'total_due' => 0,
                    ];
                }
                $paid = $t->payment_lines->sum('amount');
                $customer_dues[$cid]['invoices_count']++;
                $customer_dues[$cid]['total_sales'] += $t->final_total;
                $customer_dues[$cid]['total_paid'] += $paid;
                $customer_dues[$cid]['total_due'] += ($t->final_total - $paid);
            }
        }

        // 8. DSR Breakdown
        $dsr_breakdown = [];
        foreach ($transactions as $t) {
            $dsr_name = $t->sale_commission_agent ? trim($t->sale_commission_agent->first_name . ' ' . $t->sale_commission_agent->last_name) : 'Direct / Walk-In';
            if (!isset($dsr_breakdown[$dsr_name])) {
                $dsr_breakdown[$dsr_name] = [
                    'dsr_name' => $dsr_name,
                    'invoices_count' => 0,
                    'total_sales' => 0,
                    'total_collected' => 0,
                    'total_due' => 0,
                ];
            }
            $paid = $t->payment_lines->sum('amount');
            $dsr_breakdown[$dsr_name]['invoices_count']++;
            $dsr_breakdown[$dsr_name]['total_sales'] += $t->final_total;
            $dsr_breakdown[$dsr_name]['total_collected'] += $paid;
            $dsr_breakdown[$dsr_name]['total_due'] += ($t->final_total - $paid);
        }

        // Recent Invoices (Last 15)
        $recent_invoices = $transactions->take(15);

        return view('dealership.companies.dashboard', compact(
            'company',
            'total_products',
            'total_stock_units',
            'stock_valuation_dp',
            'stock_valuation_tp',
            'total_sales',
            'total_collected',
            'total_due',
            'total_purchases',
            'total_claims',
            'settled_claims',
            'top_products',
            'stock_query',
            'customer_dues',
            'dsr_breakdown',
            'recent_invoices'
        ));
    }

    // ==========================================
    // 2. DSR MANAGEMENT & DAILY SHEET
    // ==========================================

    public function dsrsIndex(Request $request)
    {
        $business_id = request()->session()->get('user.business_id');
        if (empty($business_id)) {
            abort(403, 'Unauthorized action.');
        }

        if ($request->ajax()) {
            $payment_sub = DB::table('transaction_payments')
                ->select('transaction_id', DB::raw('SUM(amount) as total_paid'))
                ->groupBy('transaction_id');

            $tx_stats = DB::table('transactions as t')
                ->leftJoinSub($payment_sub, 'tp', 't.id', '=', 'tp.transaction_id')
                ->where('t.business_id', $business_id)
                ->where('t.type', 'sell')
                ->where('t.status', 'final')
                ->select([
                    DB::raw('COALESCE(t.dsr_user_id, t.commission_agent) as dsr_id'),
                    DB::raw('SUM(t.final_total) as total_sales'),
                    DB::raw('SUM(COALESCE(tp.total_paid, 0)) as total_paid'),
                    DB::raw('SUM(GREATEST(0, t.final_total - COALESCE(tp.total_paid, 0))) as total_due'),
                    DB::raw('SUM(GREATEST(0, COALESCE(tp.total_paid, 0) - t.final_total)) as total_advance')
                ])
                ->groupBy(DB::raw('COALESCE(t.dsr_user_id, t.commission_agent)'));

            $users = User::where('users.business_id', $business_id)
                ->leftJoinSub($tx_stats, 'tx', 'users.id', '=', 'tx.dsr_id')
                ->where(function($q) {
                    $q->where('users.is_dsr', 1)->orWhere('users.is_cmmsn_agnt', 1);
                })
                ->select([
                    'users.id',
                    'users.username',
                    'users.surname',
                    'users.first_name',
                    'users.last_name',
                    'users.email',
                    'users.contact_number',
                    'users.cmmsn_percent',
                    'users.dsr_target',
                    'users.assigned_routes',
                    'users.status',
                    DB::raw('COALESCE(tx.total_sales, 0) as total_sales'),
                    DB::raw('COALESCE(tx.total_due, 0) as total_due'),
                    DB::raw('COALESCE(tx.total_advance, 0) as total_advance')
                ]);

            return Datatables::of($users)
                ->addColumn('full_name', function ($row) {
                    return trim($row->surname . ' ' . $row->first_name . ' ' . $row->last_name);
                })
                ->filterColumn('full_name', function ($query, $keyword) {
                    $query->whereRaw(
                        "CONCAT_WS(' ', COALESCE(users.surname, ''), COALESCE(users.first_name, ''), COALESCE(users.last_name, '')) LIKE ?",
                        ["%{$keyword}%"]
                    );
                })
                ->editColumn('cmmsn_percent', function ($row) {
                    return number_format($row->cmmsn_percent ?? 0, 2) . '%';
                })
                ->editColumn('dsr_target', function ($row) {
                    return '<span class="display_currency" data-currency_symbol="true">' . floatval($row->dsr_target ?? 0) . '</span>';
                })
                ->editColumn('total_sales', function ($row) {
                    return '<span class="display_currency font-bold" data-currency_symbol="true">' . floatval($row->total_sales ?? 0) . '</span>';
                })
                ->editColumn('total_due', function ($row) {
                    $due = floatval($row->total_due ?? 0);
                    $adv = floatval($row->total_advance ?? 0);
                    $color = $due > 0 ? 'text-danger font-bold' : 'text-muted';
                    $html = '<span class="display_currency ' . $color . '" data-currency_symbol="true">' . $due . '</span>';
                    if ($adv > 0.009) {
                        $html .= '<br><small class="label bg-teal" style="font-size:10px;">Adv: <span class="display_currency" data-currency_symbol="true">' . $adv . '</span></small>';
                    }
                    return $html;
                })
                ->editColumn('status', function ($row) {
                    return $row->status == 'active' ? '<span class="label bg-green">Active</span>' : '<span class="label bg-red">Inactive</span>';
                })
                ->addColumn('action', function ($row) {
                    $html = '<div class="btn-group">';
                    $html .= '<a href="' . action([DealershipController::class, 'dsrDailySheet'], ['dsr_id' => $row->id]) . '" class="btn btn-xs btn-info" title="Daily Sheet"><i class="fa fa-file-invoice"></i> Daily Sheet</a> ';
                    $html .= '<button type="button" data-href="' . action([DealershipController::class, 'dsrsEdit'], [$row->id]) . '" class="btn btn-xs btn-primary edit_dsr_button"><i class="glyphicon glyphicon-edit"></i> ' . __('messages.edit') . '</button> ';
                    $html .= '<button type="button" data-href="' . action([DealershipController::class, 'dsrsDestroy'], [$row->id]) . '" class="btn btn-xs btn-danger delete_dsr_button"><i class="glyphicon glyphicon-trash"></i> ' . __('messages.delete') . '</button>';
                    $html .= '</div>';
                    return $html;
                })
                ->rawColumns(['dsr_target', 'total_sales', 'total_due', 'status', 'action'])
                ->make(true);
        }

        return view('dealership.dsrs.index');
    }

    public function dsrsCreate()
    {
        $business_id = request()->session()->get('user.business_id');
        $companies = DealershipCompany::where('business_id', $business_id)->where('is_active', 1)->pluck('name', 'id');

        return view('dealership.dsrs.create', compact('companies'));
    }

    public function dsrsStore(Request $request)
    {
        $this->authorizeAction(['user.create', 'business_settings.access']);
        $business_id = $this->resolveBusinessId();

        try {
            $input = $request->only(['surname', 'first_name', 'last_name', 'email', 'contact_number', 'address_line_1', 'cmmsn_percent', 'dsr_target', 'assigned_routes']);
            $input['business_id'] = $business_id;
            $input['is_dsr'] = 1;
            $input['is_cmmsn_agnt'] = 1;
            $input['status'] = 'active';

            if (!empty($request->input('assigned_company_ids'))) {
                $input['assigned_company_ids'] = json_encode($request->input('assigned_company_ids'));
            }

            if (!empty($request->input('username')) && !empty($request->input('password'))) {
                $input['username'] = $request->input('username');
                $input['password'] = Hash::make($request->input('password'));
                $input['allow_login'] = 1;
            } else {
                $input['allow_login'] = 0;
                $input['username'] = 'dsr_' . time() . '_' . rand(10, 99);
                $input['password'] = Hash::make(rand(100000, 999999));
            }

            $user = User::create($input);

            // Auto-sync DSR to Customer Contacts
            $this->syncDsrToCustomer($user);

            $output = [
                'success' => true,
                'msg' => __('dealership.dsr_added_success')
            ];
        } catch (\Exception $e) {
            \Log::emergency('File:' . $e->getFile() . 'Line:' . $e->getLine() . 'Message:' . $e->getMessage());
            $output = [
                'success' => false,
                'msg' => __('messages.something_went_wrong')
            ];
        }

        return $output;
    }

    public function dsrsEdit($id)
    {
        $business_id = request()->session()->get('user.business_id');
        $dsr = User::where('business_id', $business_id)->findOrFail($id);
        $companies = DealershipCompany::where('business_id', $business_id)->where('is_active', 1)->pluck('name', 'id');

        $assigned_companies = [];
        if (!empty($dsr->assigned_company_ids)) {
            $assigned_companies = is_array($dsr->assigned_company_ids) ? $dsr->assigned_company_ids : json_decode($dsr->assigned_company_ids, true);
        }

        return view('dealership.dsrs.edit', compact('dsr', 'companies', 'assigned_companies'));
    }

    public function dsrsUpdate(Request $request, $id)
    {
        $this->authorizeAction(['user.update', 'business_settings.access']);
        $business_id = $this->resolveBusinessId();

        try {
            $dsr = User::where('business_id', $business_id)
                ->where(function ($q) {
                    $q->where('is_dsr', 1)->orWhere('is_cmmsn_agnt', 1);
                })
                ->findOrFail($id);
            $input = $request->only(['surname', 'first_name', 'last_name', 'email', 'contact_number', 'address_line_1', 'cmmsn_percent', 'dsr_target', 'assigned_routes']);

            if (!empty($request->input('assigned_company_ids'))) {
                $input['assigned_company_ids'] = json_encode($request->input('assigned_company_ids'));
            } else {
                $input['assigned_company_ids'] = null;
            }

            if (!empty($request->input('password'))) {
                $input['password'] = Hash::make($request->input('password'));
            }

            $dsr->update($input);

            // Auto-sync DSR to Customer Contacts
            $this->syncDsrToCustomer($dsr);

            $output = [
                'success' => true,
                'msg' => __('dealership.dsr_updated_success')
            ];
        } catch (\Exception $e) {
            \Log::emergency('File:' . $e->getFile() . 'Line:' . $e->getLine() . 'Message:' . $e->getMessage());
            $output = [
                'success' => false,
                'msg' => __('messages.something_went_wrong')
            ];
        }

        return $output;
    }

    public function syncDsrToCustomer(User $user)
    {
        $b_id = $user->business_id;
        $full_name = trim($user->first_name . ' ' . $user->last_name);
        if (empty($full_name)) {
            $full_name = $user->username ?? 'DSR User #' . $user->id;
        }

        $contact = Contact::where('business_id', $b_id)
            ->whereIn('type', ['customer', 'both'])
            ->where(function ($q) use ($user, $full_name) {
                if (!empty($user->contact_number)) {
                    $q->where('mobile', $user->contact_number);
                }
                $q->orWhere('name', $full_name)
                  ->orWhere('name', $user->first_name);
            })
            ->first();

        if ($contact) {
            $contact->name = $full_name;
            $contact->first_name = $user->first_name;
            $contact->last_name = $user->last_name;
            $contact->prefix = $user->surname ?? 'Mr.';
            if (!empty($user->contact_number)) {
                $contact->mobile = $user->contact_number;
            }
            if (!empty($user->email)) {
                $contact->email = $user->email;
            }
            if (!empty($user->address_line_1)) {
                $contact->address_line_1 = $user->address_line_1;
            }
            $contact->contact_status = $user->status ?? 'active';
            $contact->save();
            return $contact;
        } else {
            $commonUtil = new \App\Utils\Util();
            $ref_count = $commonUtil->setAndGetReferenceCount('contacts', $b_id);
            $contact_id = $commonUtil->generateReferenceNumber('contacts', $ref_count, $b_id);

            return Contact::create([
                'business_id' => $b_id,
                'type' => 'customer',
                'contact_id' => $contact_id,
                'name' => $full_name,
                'prefix' => $user->surname ?? 'Mr.',
                'first_name' => $user->first_name,
                'last_name' => $user->last_name,
                'mobile' => !empty($user->contact_number) ? $user->contact_number : '',
                'email' => $user->email ?? null,
                'address_line_1' => $user->address_line_1 ?? null,
                'contact_status' => $user->status ?? 'active',
                'created_by' => $user->id,
                'is_default' => 0,
                'credit_limit' => 0,
            ]);
        }
    }

    public function dsrsConvertCustomers(Request $request)
    {
        $this->authorizeAction(['user.create', 'business_settings.access']);
        $business_id = $this->resolveBusinessId();

        try {
            // Fetch all customers except Walk-in customer
            $customers = Contact::where('business_id', $business_id)
                ->whereIn('type', ['customer', 'both'])
                ->where(function ($q) {
                    $q->whereNull('is_default')->orWhere('is_default', 0);
                })
                ->where(function ($q) {
                    $q->whereRaw('LOWER(name) NOT LIKE ?', ['%walk-in%'])
                      ->whereRaw('LOWER(name) NOT LIKE ?', ['%walk in%'])
                      ->whereRaw('LOWER(name) NOT LIKE ?', ['%walkin%']);
                })
                ->get();

            $created_count = 0;
            $updated_count = 0;

            foreach ($customers as $customer) {
                $raw_name = trim($customer->name);
                $prefix = $customer->prefix ?? 'Mr.';
                $first_name = $customer->first_name;
                $last_name = $customer->last_name;

                if (empty($first_name)) {
                    $name_parts = preg_split('/\s+/', $raw_name);
                    if (count($name_parts) == 1) {
                        $first_name = $name_parts[0];
                        $last_name = '';
                    } else {
                        $first_name = $name_parts[0];
                        $last_name = implode(' ', array_slice($name_parts, 1));
                    }
                }

                $route = $customer->city;
                if (!empty($customer->address_line_1)) {
                    $route = !empty($route) ? $route . ', ' . $customer->address_line_1 : $customer->address_line_1;
                }
                if (empty($route) && !empty($customer->supplier_business_name)) {
                    $route = $customer->supplier_business_name;
                }

                $dsr_user = User::where('business_id', $business_id)
                    ->where(function ($q) use ($customer, $raw_name, $first_name) {
                        if (!empty($customer->mobile)) {
                            $q->where('contact_number', $customer->mobile);
                        }
                        $q->orWhere(function ($subQ) use ($raw_name, $first_name) {
                            $subQ->where(DB::raw("TRIM(CONCAT(COALESCE(first_name,''), ' ', COALESCE(last_name,'')))"), $raw_name)
                                 ->orWhere('first_name', $first_name);
                        });
                    })
                    ->first();

                if ($dsr_user) {
                    $dsr_user->is_dsr = 1;
                    $dsr_user->is_cmmsn_agnt = 1;
                    if (empty($dsr_user->contact_number) && !empty($customer->mobile)) {
                        $dsr_user->contact_number = $customer->mobile;
                    }
                    if (empty($dsr_user->assigned_routes) && !empty($route)) {
                        $dsr_user->assigned_routes = $route;
                    }
                    if (empty($dsr_user->address_line_1) && !empty($customer->address_line_1)) {
                        $dsr_user->address_line_1 = $customer->address_line_1;
                    }
                    $dsr_user->save();
                    $updated_count++;
                } else {
                    $clean_name = strtolower(preg_replace('/[^a-zA-Z0-9]/', '', $first_name));
                    if (empty($clean_name)) {
                        $clean_name = 'dsr';
                    }
                    $username = $clean_name . '_' . rand(100, 999);
                    while (User::where('username', $username)->exists()) {
                        $username = $clean_name . '_' . rand(1000, 9999);
                    }

                    $email = !empty($customer->email) ? $customer->email : null;
                    if (!empty($email) && User::where('email', $email)->exists()) {
                        $email = null;
                    }

                    $dsr_user = User::create([
                        'business_id' => $business_id,
                        'surname' => $prefix,
                        'first_name' => $first_name,
                        'last_name' => $last_name,
                        'username' => $username,
                        'email' => $email,
                        'password' => Hash::make(rand(100000, 999999)),
                        'contact_number' => $customer->mobile,
                        'address_line_1' => $customer->address_line_1,
                        'user_type' => 'user',
                        'is_dsr' => 1,
                        'is_cmmsn_agnt' => 1,
                        'cmmsn_percent' => 0,
                        'dsr_target' => 0,
                        'assigned_routes' => $route,
                        'status' => 'active',
                        'allow_login' => 0,
                    ]);
                    $created_count++;
                }

                // Link existing transactions
                Transaction::where('business_id', $business_id)
                    ->where('contact_id', $customer->id)
                    ->whereNull('dsr_user_id')
                    ->update([
                        'dsr_user_id' => $dsr_user->id,
                        'commission_agent' => $dsr_user->id
                    ]);
            }

            return [
                'success' => true,
                'msg' => "Successfully converted {$created_count} customers to new DSRs and updated {$updated_count} existing representatives."
            ];
        } catch (\Exception $e) {
            \Log::emergency('File:' . $e->getFile() . 'Line:' . $e->getLine() . 'Message:' . $e->getMessage());
            return [
                'success' => false,
                'msg' => 'Error: ' . $e->getMessage()
            ];
        }
    }

    public function dsrsDestroy($id)
    {
        $this->authorizeAction(['user.delete', 'business_settings.access']);
        $business_id = $this->resolveBusinessId();

        try {
            $dsr = User::where('business_id', $business_id)
                ->where(function ($q) {
                    $q->where('is_dsr', 1)->orWhere('is_cmmsn_agnt', 1);
                })
                ->findOrFail($id);

            $has_transactions = Transaction::where('business_id', $business_id)
                ->where(function($q) use ($id) {
                    $q->where('dsr_user_id', $id)
                      ->orWhere('commission_agent', $id);
                })->exists();

            $has_claims = DealershipClaim::where('business_id', $business_id)->where('dsr_user_id', $id)->exists();

            if ($has_transactions || $has_claims) {
                return [
                    'success' => false,
                    'msg' => 'Cannot delete DSR with existing sales, claims or collections history. Deactivate the user instead.'
                ];
            }

            $dsr->delete();

            $output = [
                'success' => true,
                'msg' => __('dealership.dsr_deleted_success')
            ];
        } catch (\Exception $e) {
            \Log::emergency('File:' . $e->getFile() . 'Line:' . $e->getLine() . 'Message:' . $e->getMessage());
            $output = [
                'success' => false,
                'msg' => __('messages.something_went_wrong')
            ];
        }

        return $output;
    }

    public function parseDateRange(Request $request, $default_start = null, $default_end = null)
    {
        $start_date = $request->input('start_date');
        $end_date = $request->input('end_date');
        $date_range = $request->input('date_range') ?: $request->input('claim_date_range');

        $commonUtil = new \App\Utils\Util();

        // 1. If start_date and end_date are provided as YYYY-MM-DD
        if (!empty($start_date) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $start_date) &&
            !empty($end_date) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $end_date)) {
            // Valid ISO format
        } else {
            // 2. Parse date_range string if available
            if (!empty($date_range)) {
                $separator = strpos($date_range, ' ~ ') !== false ? ' ~ ' : (strpos($date_range, ' - ') !== false ? ' - ' : null);
                if ($separator) {
                    $dates = explode($separator, $date_range);
                    if (count($dates) == 2) {
                        $raw_start = trim($dates[0]);
                        $raw_end = trim($dates[1]);
                        $parsed_start = preg_match('/^\d{4}-\d{2}-\d{2}$/', $raw_start) ? $raw_start : $commonUtil->uf_date($raw_start);
                        $parsed_end = preg_match('/^\d{4}-\d{2}-\d{2}$/', $raw_end) ? $raw_end : $commonUtil->uf_date($raw_end);

                        if (!empty($parsed_start)) {
                            $start_date = $parsed_start;
                        }
                        if (!empty($parsed_end)) {
                            $end_date = $parsed_end;
                        }
                    }
                }
            }

            // 3. Fallback check for user format
            if (!empty($start_date) && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $start_date)) {
                $start_date = $commonUtil->uf_date($start_date);
            }
            if (!empty($end_date) && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $end_date)) {
                $end_date = $commonUtil->uf_date($end_date);
            }
        }

        if (empty($start_date) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $start_date)) {
            $start_date = $default_start ?? date('Y-m-01');
        }
        if (empty($end_date) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $end_date)) {
            $end_date = $default_end ?? date('Y-m-d');
        }

        $user_date_format = session('business.date_format', 'd/m/Y');
        $date_range_formatted = \Carbon\Carbon::parse($start_date)->format($user_date_format) . ' ~ ' . \Carbon\Carbon::parse($end_date)->format($user_date_format);

        return [
            'start_date' => $start_date,
            'end_date' => $end_date,
            'date_range' => $date_range_formatted,
        ];
    }

    public function dsrDailySheet(Request $request)
    {
        $business_id = request()->session()->get('user.business_id');

        $dsr_id = $request->input('dsr_id');
        $company_id = $request->input('company_id');

        $parsed = $this->parseDateRange($request, date('Y-01-01'), date('Y-12-31'));
        $start_date = $parsed['start_date'];
        $end_date = $parsed['end_date'];
        $date_range = $parsed['date_range'];

        $dsrs = User::dsrDropdown($business_id, true, false);
        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $start_date)) {
            $start_date = date('Y-m-01');
        }
        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $end_date)) {
            $end_date = date('Y-m-d');
        }

        $companies = DealershipCompany::forDropdown($business_id, true, true);
        $selected_dsr = !empty($dsr_id) ? User::where('business_id', $business_id)->find($dsr_id) : null;

        $query = Transaction::where('transactions.business_id', $business_id)
            ->where('transactions.type', 'sell')
            ->where('transactions.status', 'final')
            ->with(['contact', 'sale_commission_agent', 'company', 'payment_lines', 'sell_lines.product']);

        if (!empty($start_date)) {
            $query->whereDate('transactions.transaction_date', '>=', $start_date);
        }
        if (!empty($end_date)) {
            $query->whereDate('transactions.transaction_date', '<=', $end_date);
        }

        if (!empty($dsr_id)) {
            $dsr_user = User::find($dsr_id);
            $matching_contact_ids = [];
            if ($dsr_user) {
                $matching_contact_ids = \App\Contact::where('business_id', $business_id)
                    ->where(function($q) use ($dsr_user) {
                        $q->where('name', $dsr_user->first_name);
                        if (!empty($dsr_user->contact_number)) {
                            $q->orWhere('mobile', $dsr_user->contact_number);
                        }
                    })->pluck('id')->toArray();
            }

            $query->where(function($q) use ($dsr_id, $matching_contact_ids) {
                $q->where('transactions.commission_agent', $dsr_id)
                  ->orWhere('transactions.dsr_user_id', $dsr_id);
                if (!empty($matching_contact_ids)) {
                    $q->orWhereIn('transactions.contact_id', $matching_contact_ids);
                }
            });
        }

        if (!empty($company_id)) {
            $query->where(function($q) use ($company_id) {
                $q->where('transactions.company_id', $company_id)
                  ->orWhereHas('sell_lines.product', function($pq) use ($company_id) {
                      $pq->where('products.company_id', $company_id);
                  });
            });
        }

        $transactions = $query->orderBy('transactions.transaction_date', 'desc')->get();
        $tx_ids = $transactions->pluck('id')->toArray();

        // Financial KPIs
        $total_sales = $transactions->sum('final_total');
        $cash_collected = 0;
        $bank_mfs_collected = 0;
        $total_collected = 0;

        $total_dealer_discount = 0;
        $total_company_discount = 0;
        $total_damage_amount = 0;

        foreach ($transactions as $t) {
            $t_disc = ($t->discount_type === 'percentage')
                ? (floatval($t->total_before_tax ?? 0) * floatval($t->discount_amount ?? 0) / 100.0)
                : floatval($t->discount_amount ?? 0);
            $total_dealer_discount += ($t_disc + floatval($t->dealer_discount_amount ?? 0));
            $total_company_discount += floatval($t->company_discount_amount ?? 0);
            $total_damage_amount += floatval($t->products_damage_amount ?? 0);

            foreach ($t->payment_lines as $pl) {
                $amount = floatval($pl->amount);
                $total_collected += $amount;
                if ($pl->method == 'cash') {
                    $cash_collected += $amount;
                } else {
                    $bank_mfs_collected += $amount;
                }
            }
        }

        $total_due = max(0, $total_sales - $total_collected);
        $total_advance = max(0, $total_collected - $total_sales);

        // 1. Truck / Van Item-wise Load Sheet
        $items_load_sheet = collect();
        if (!empty($tx_ids)) {
            $items_query = TransactionSellLine::join('products as p', 'transaction_sell_lines.product_id', '=', 'p.id')
                ->leftJoin('dealership_companies as c', 'p.company_id', '=', 'c.id')
                ->leftJoin('units as u', 'p.unit_id', '=', 'u.id')
                ->whereIn('transaction_sell_lines.transaction_id', $tx_ids);

            if (!empty($company_id)) {
                $items_query->where('p.company_id', $company_id);
            }

            $items_load_sheet = $items_query->select([
                    'p.name as product_name',
                    'p.sku',
                    'c.name as company_name',
                    'u.short_name as unit_name',
                    DB::raw('SUM(transaction_sell_lines.quantity) as total_delivered_qty'),
                    DB::raw('SUM(transaction_sell_lines.quantity_returned) as total_returned_qty'),
                    DB::raw('SUM(transaction_sell_lines.quantity - COALESCE(transaction_sell_lines.quantity_returned, 0)) as total_sold_qty'),
                    DB::raw('AVG(transaction_sell_lines.unit_price_inc_tax) as avg_unit_price'),
                    DB::raw('SUM((transaction_sell_lines.quantity - COALESCE(transaction_sell_lines.quantity_returned, 0)) * transaction_sell_lines.unit_price_inc_tax) as total_value')
                ])
                ->groupBy('p.id', 'p.name', 'p.sku', 'c.name', 'u.short_name')
                ->orderBy('total_value', 'desc')
                ->get();
        }

        // Reconcile Gross Delivery Sales with authoritative item-level delivered value
        $items_load_total = floatval($items_load_sheet->sum('total_value'));
        $gross_delivery_sales = $items_load_total > 0
            ? $items_load_total
            : ($total_sales + $total_dealer_discount + $total_company_discount + $total_damage_amount);

        // 2. Retailer Summary
        $retailer_summary = [];
        foreach ($transactions as $t) {
            if ($t->contact) {
                $cid = $t->contact->id;
                if (!isset($retailer_summary[$cid])) {
                    $retailer_summary[$cid] = [
                        'customer_name' => $t->contact->name,
                        'mobile' => $t->contact->mobile ?? '—',
                        'address' => $t->contact->city ?? ($t->contact->landmark ?? '—'),
                        'invoices_count' => 0,
                        'total_sales' => 0,
                        'total_paid' => 0,
                        'total_due' => 0,
                        'total_advance' => 0,
                    ];
                }
                $paid = $t->payment_lines->sum('amount');
                $retailer_summary[$cid]['invoices_count']++;
                $retailer_summary[$cid]['total_sales'] += $t->final_total;
                $retailer_summary[$cid]['total_paid'] += $paid;
            }
        }
        foreach ($retailer_summary as $cid => $rs) {
            $retailer_summary[$cid]['total_due'] = max(0, $rs['total_sales'] - $rs['total_paid']);
            $retailer_summary[$cid]['total_advance'] = max(0, $rs['total_paid'] - $rs['total_sales']);
        }

        // 3. Company Summary
        $company_summary = [];
        foreach ($transactions as $t) {
            $comp_name = $t->company ? $t->company->name : 'General Dealership';
            if (!isset($company_summary[$comp_name])) {
                $company_summary[$comp_name] = [
                    'company_name' => $comp_name,
                    'invoices_count' => 0,
                    'total_sales' => 0,
                    'total_collected' => 0,
                    'total_due' => 0,
                    'total_advance' => 0
                ];
            }
            $paid = $t->payment_lines->sum('amount');
            $company_summary[$comp_name]['invoices_count']++;
            $company_summary[$comp_name]['total_sales'] += $t->final_total;
            $company_summary[$comp_name]['total_collected'] += $paid;
        }
        foreach ($company_summary as $cname => $cs) {
            $company_summary[$cname]['total_due'] = max(0, $cs['total_sales'] - $cs['total_collected']);
            $company_summary[$cname]['total_advance'] = max(0, $cs['total_collected'] - $cs['total_sales']);
        }

        return view('dealership.dsrs.daily_sheet', compact(
            'dsrs',
            'companies',
            'selected_dsr',
            'transactions',
            'dsr_id',
            'company_id',
            'start_date',
            'end_date',
            'date_range',
            'gross_delivery_sales',
            'items_load_total',
            'total_dealer_discount',
            'total_company_discount',
            'total_damage_amount',
            'total_sales',
            'cash_collected',
            'bank_mfs_collected',
            'total_collected',
            'total_due',
            'total_advance',
            'items_load_sheet',
            'retailer_summary',
            'company_summary'
        ));
    }

    // ==========================================
    // 3. MULTI-TIER PRICE MANAGER (MRP, DP, TP)
    // ==========================================

    public function priceManagerIndex(Request $request)
    {
        $business_id = request()->session()->get('user.business_id');

        $company_id = $request->input('company_id');
        $search = $request->input('search');
        $only_anomalies = (bool) $request->input('only_anomalies', false);

        $companies = DealershipCompany::forDropdown($business_id, true, true);

        // Detect price anomalies (DP > TP or TP > MRP) and duplicate SKUs across this business
        $anomaly_count = DB::table('variations as v')
            ->join('products as p', 'p.id', '=', 'v.product_id')
            ->where('p.business_id', $business_id)
            ->where(function ($q) {
                $q->whereRaw('COALESCE(NULLIF(v.dp, 0), v.default_purchase_price, 0) > COALESCE(NULLIF(v.tp, 0), v.sell_price_inc_tax, v.default_sell_price, 0)')
                  ->orWhereRaw('(COALESCE(v.mrp, 0) > 0 AND COALESCE(NULLIF(v.tp, 0), v.sell_price_inc_tax, v.default_sell_price, 0) > v.mrp)');
            })
            ->count();

        $duplicate_skus = DB::table('products')
            ->where('business_id', $business_id)
            ->whereNotNull('sku')
            ->where('sku', '!=', '')
            ->select('sku')
            ->groupBy('sku')
            ->havingRaw('COUNT(*) > 1')
            ->pluck('sku')
            ->toArray();

        $query = Product::where('products.business_id', $business_id)
            ->join('variations as v', 'products.id', '=', 'v.product_id')
            ->leftJoin('dealership_companies as c', 'products.company_id', '=', 'c.id')
            ->leftJoin('brands as b', 'products.brand_id', '=', 'b.id')
            ->leftJoin('categories as cat', 'products.category_id', '=', 'cat.id')
            ->select([
                'products.id as product_id',
                'products.name as product_name',
                'products.sku',
                'v.id as variation_id',
                'v.name as variation_name',
                'v.default_purchase_price',
                'v.sell_price_inc_tax',
                'v.mrp',
                'v.dp',
                'v.tp',
                'c.name as company_name',
                'b.name as brand_name',
                'cat.name as category_name'
            ]);

        if (!empty($company_id)) {
            $query->where('products.company_id', $company_id);
        }

        if (!empty($search)) {
            $query->where(function($q) use ($search) {
                $q->where('products.name', 'like', "%{$search}%")
                  ->orWhere('products.sku', 'like', "%{$search}%")
                  ->orWhere('v.sub_sku', 'like', "%{$search}%");
            });
        }

        if ($only_anomalies) {
            $query->where(function ($q) {
                $q->whereRaw('COALESCE(NULLIF(v.dp, 0), v.default_purchase_price, 0) > COALESCE(NULLIF(v.tp, 0), v.sell_price_inc_tax, v.default_sell_price, 0)')
                  ->orWhereRaw('(COALESCE(v.mrp, 0) > 0 AND COALESCE(NULLIF(v.tp, 0), v.sell_price_inc_tax, v.default_sell_price, 0) > v.mrp)');
            });
        }

        $products = $query->paginate(50);

        return view('dealership.pricing.index', compact('companies', 'products', 'company_id', 'search', 'only_anomalies', 'anomaly_count', 'duplicate_skus'));
    }

    public function priceManagerUpdate(Request $request)
    {
        $this->authorizeAction(['product.update', 'business_settings.access']);
        $business_id = $this->resolveBusinessId();

        try {
            $prices = $request->input('prices', []);
            $anomaly_errors = [];

            // Validate DP <= TP and TP <= MRP (when MRP > 0) before saving
            foreach ($prices as $variation_id => $price_data) {
                $mrp = isset($price_data['mrp']) && $price_data['mrp'] !== '' ? (float) $price_data['mrp'] : 0.0;
                $dp = isset($price_data['dp']) && $price_data['dp'] !== '' ? (float) $price_data['dp'] : 0.0;
                $tp = isset($price_data['tp']) && $price_data['tp'] !== '' ? (float) $price_data['tp'] : 0.0;
                if ($dp < 0 || $tp < 0 || $mrp < 0) {
                    $anomaly_errors[] = "Variation #{$variation_id}: Negative price is not allowed.";
                } elseif ($dp > 0 && $tp > 0 && $dp > $tp) {
                    $anomaly_errors[] = "Variation #{$variation_id}: DP ({$dp}) cannot exceed TP ({$tp}).";
                } elseif ($mrp > 0 && $tp > 0 && $tp > $mrp) {
                    $anomaly_errors[] = "Variation #{$variation_id}: TP ({$tp}) cannot exceed MRP ({$mrp}).";
                }
            }
            if (!empty($anomaly_errors)) {
                $sample = implode(' | ', array_slice($anomaly_errors, 0, 4));
                return redirect()->back()->with('status', [
                    'success' => false,
                    'msg' => 'Price anomaly blocked (' . count($anomaly_errors) . ' item(s)): ' . $sample,
                ]);
            }

            DB::beginTransaction();
            foreach ($prices as $variation_id => $price_data) {
                $variation = Variation::whereHas('product', function($q) use ($business_id) {
                    $q->where('business_id', $business_id);
                })->find($variation_id);

                if ($variation) {
                    $mrp = !empty($price_data['mrp']) ? (float) $price_data['mrp'] : 0;
                    $dp = !empty($price_data['dp']) ? (float) $price_data['dp'] : 0;
                    $tp = !empty($price_data['tp']) ? (float) $price_data['tp'] : 0;

                    $variation->mrp = $mrp;
                    $variation->dp = $dp;
                    $variation->tp = $tp;

                    if ($dp > 0) {
                        $variation->default_purchase_price = $dp;
                        $variation->dpp_inc_tax = $dp;
                    }

                    if ($tp > 0) {
                        $variation->default_sell_price = $tp;
                        $variation->sell_price_inc_tax = $tp;
                    }

                    $variation->save();
                }
            }
            DB::commit();

            $output = [
                'success' => true,
                'msg' => __('dealership.prices_updated_success')
            ];
        } catch (\Exception $e) {
            DB::rollBack();
            \Log::emergency('File:' . $e->getFile() . 'Line:' . $e->getLine() . 'Message:' . $e->getMessage());
            $output = [
                'success' => false,
                'msg' => __('messages.something_went_wrong')
            ];
        }

        return redirect()->back()->with('status', $output);
    }

    // ==========================================
    // 4. DAMAGE & CLAIMS MANAGEMENT
    // ==========================================

    public function claimsIndex(Request $request)
    {
        $business_id = request()->session()->get('user.business_id');

        if ($request->ajax()) {
            $claims = DealershipClaim::where('dealership_claims.business_id', $business_id)
                ->leftJoin('dealership_companies as c', 'dealership_claims.company_id', '=', 'c.id')
                ->leftJoin('users as u', 'dealership_claims.dsr_user_id', '=', 'u.id')
                ->leftJoin('contacts as con', 'dealership_claims.contact_id', '=', 'con.id')
                ->select([
                    'dealership_claims.id',
                    'dealership_claims.claim_no',
                    DB::raw("COALESCE(c.name, '—') as company_name"),
                    'dealership_claims.claim_type',
                    'dealership_claims.total_claim_amount',
                    'dealership_claims.settled_amount',
                    'dealership_claims.status',
                    'dealership_claims.claim_date',
                    'dealership_claims.created_at',
                    DB::raw("TRIM(CONCAT_WS(' ', COALESCE(u.surname, ''), COALESCE(u.first_name, ''), COALESCE(u.last_name, ''))) as dsr_name"),
                    'con.name as customer_name'
                ]);

            return Datatables::of($claims)
                ->filterColumn('dsr_name', function ($query, $keyword) {
                    $query->whereRaw(
                        "CONCAT_WS(' ', COALESCE(u.surname, ''), COALESCE(u.first_name, ''), COALESCE(u.last_name, '')) LIKE ?",
                        ["%{$keyword}%"]
                    );
                })
                ->editColumn('status', function ($row) {
                    $badges = [
                        'pending' => 'bg-yellow',
                        'approved' => 'bg-blue',
                        'settled' => 'bg-green',
                        'rejected' => 'bg-red'
                    ];
                    $badge = $badges[$row->status] ?? 'bg-gray';
                    return '<span class="label ' . $badge . '">' . ucfirst($row->status) . '</span>';
                })
                ->addColumn('action', function ($row) {
                    $html = '<div class="btn-group">';
                    $html .= '<a href="' . action([DealershipController::class, 'claimsShow'], [$row->id]) . '" class="btn btn-xs btn-info"><i class="fa fa-eye"></i> View</a> ';
                    if ($row->status != 'settled') {
                        $html .= '<button type="button" data-id="' . $row->id . '" data-status="settled" class="btn btn-xs btn-success update_claim_status"><i class="fa fa-check"></i> Settle</button> ';
                    }
                    if ($row->status === 'pending' && floatval($row->settled_amount ?? 0) <= 0) {
                        $html .= '<button type="button" data-href="' . action([DealershipController::class, 'claimsDestroy'], [$row->id]) . '" class="btn btn-xs btn-danger delete_claim_btn"><i class="fa fa-trash"></i></button>';
                    }
                    $html .= '</div>';
                    return $html;
                })
                ->rawColumns(['status', 'action'])
                ->make(true);
        }

        return view('dealership.claims.index');
    }

    public function claimsDestroy($id)
    {
        if (! auth()->user()->can('sell.delete') && ! auth()->user()->can('purchase.delete') && ! auth()->user()->can('superadmin')) {
            abort(403, 'Unauthorized action.');
        }

        $business_id = request()->session()->get('user.business_id');
        if (empty($business_id)) {
            abort(403, 'Unauthorized action.');
        }

        try {
            $claim = DealershipClaim::where('business_id', $business_id)->findOrFail($id);
            if ($claim->status === 'settled' || floatval($claim->settled_amount ?? 0) > 0) {
                return response()->json([
                    'success' => false,
                    'msg' => 'Settled claims cannot be deleted. Reverse the settlement first.',
                ]);
            }

            DB::beginTransaction();
            DealershipClaimLine::where('claim_id', $claim->id)->delete();
            $claim->forceDelete();
            DB::commit();

            return response()->json([
                'success' => true,
                'msg' => 'Claim deleted successfully.',
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            \Log::emergency('claimsDestroy error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'msg' => __('messages.something_went_wrong'),
            ], 500);
        }
    }

    public function claimsCreate()
    {
        $business_id = request()->session()->get('user.business_id');
        $companies = DealershipCompany::forDropdown($business_id, true);
        $dsrs = User::dsrDropdown($business_id, true);
        $customers = Contact::where('business_id', $business_id)->whereIn('type', ['customer', 'both'])->pluck('name', 'id');
        $products = Product::where('business_id', $business_id)->pluck('name', 'id');

        return view('dealership.claims.create', compact('companies', 'dsrs', 'customers', 'products'));
    }

    public function claimsStore(Request $request)
    {
        $this->authorizeAction(['sell.create', 'sell.update', 'purchase.create']);
        $business_id = $this->resolveBusinessId();

        try {
            $input = $request->only(['company_id', 'dsr_user_id', 'contact_id', 'claim_type', 'claim_date', 'notes']);
            $input['business_id'] = $business_id;
            $input['created_by'] = auth()->user()->id;
            $input['claim_no'] = 'CLM-' . strtoupper(uniqid());
            $input['status'] = 'pending';

            $line_items = $request->input('lines', []);
            $valid_lines_count = 0;
            foreach ($line_items as $line) {
                if (!empty($line['product_id']) && !empty($line['quantity']) && $line['quantity'] > 0) {
                    $valid_lines_count++;
                }
            }

            if ($valid_lines_count == 0) {
                return redirect()->back()->with('status', [
                    'success' => false,
                    'msg' => 'Please add at least one product with a valid quantity to submit a claim.'
                ]);
            }

            $total_amount = 0;

            DB::beginTransaction();
            $claim = DealershipClaim::create($input);

            foreach ($line_items as $line) {
                if (!empty($line['product_id']) && !empty($line['quantity'])) {
                    $variation = Variation::where('product_id', $line['product_id'])->first();
                    $variation_id = $variation ? $variation->id : 0;
                    $unit_price = !empty($line['unit_price']) ? $line['unit_price'] : ($variation ? ($variation->dp > 0 ? $variation->dp : $variation->default_purchase_price) : 0);
                    $subtotal = $unit_price * $line['quantity'];
                    $total_amount += $subtotal;

                    DealershipClaimLine::create([
                        'claim_id' => $claim->id,
                        'product_id' => $line['product_id'],
                        'variation_id' => $variation_id,
                        'quantity' => $line['quantity'],
                        'unit_price' => $unit_price,
                        'total_amount' => $subtotal,
                        'reason' => $line['reason'] ?? null
                    ]);
                }
            }

            $claim->total_claim_amount = $total_amount;
            $claim->save();
            DB::commit();

            $output = [
                'success' => true,
                'msg' => __('dealership.claim_added_success')
            ];
        } catch (\Exception $e) {
            DB::rollBack();
            \Log::emergency('File:' . $e->getFile() . 'Line:' . $e->getLine() . 'Message:' . $e->getMessage());
            $output = [
                'success' => false,
                'msg' => __('messages.something_went_wrong')
            ];
        }

        return redirect()->action([DealershipController::class, 'claimsIndex'])->with('status', $output);
    }

    public function claimsShow($id)
    {
        $business_id = $this->resolveBusinessId();
        $claim = DealershipClaim::where('business_id', $business_id)
            ->with(['company', 'dsr', 'contact', 'lines.product', 'lines.variation'])
            ->findOrFail($id);

        return view('dealership.claims.show', compact('claim'));
    }

    public function claimsUpdateStatus(Request $request, $id)
    {
        $this->authorizeAction(['sell.update', 'purchase.update', 'business_settings.access']);
        $business_id = $this->resolveBusinessId();

        try {
            $claim = DealershipClaim::where('business_id', $business_id)->findOrFail($id);
            $status = $request->input('status');
            $settled_amount = $request->input('settled_amount', $claim->total_claim_amount);

            $claim->status = $status;
            if ($status == 'settled') {
                $claim->settled_amount = $settled_amount;
                $claim->settlement_date = date('Y-m-d');
            }
            $claim->save();

            $output = [
                'success' => true,
                'msg' => __('dealership.claim_updated_success')
            ];
        } catch (\Exception $e) {
            \Log::emergency('File:' . $e->getFile() . 'Line:' . $e->getLine() . 'Message:' . $e->getMessage());
            $output = [
                'success' => false,
                'msg' => __('messages.something_went_wrong')
            ];
        }

        return $output;
    }

    public function claimsSettlementCreate(Request $request)
    {
        $this->authorizeAction(['sell.update', 'purchase.update', 'business_settings.access']);
        $business_id = $this->resolveBusinessId();
        $company_id = $request->input('company_id');
        $start_date = $request->input('start_date', date('Y-m-01'));
        $end_date = $request->input('end_date', date('Y-m-d'));

        $company = DealershipCompany::where('business_id', $business_id)->findOrFail($company_id);

        // Compute authoritative subsidy & outstanding
        $damage_total = floatval(DB::table('dealership_claims as dc')
            ->leftJoin('transactions as t', 'dc.transaction_id', '=', 't.id')
            ->where('dc.business_id', $business_id)
            ->where('dc.claim_type', 'damage')
            ->where('dc.company_id', $company_id)
            ->where(function($q) use ($start_date, $end_date) {
                $q->whereBetween(DB::raw('COALESCE(dc.claim_date, DATE(t.transaction_date))'), [$start_date, $end_date]);
            })
            ->sum('dc.total_claim_amount') ?? 0);

        $discount_total = floatval(DB::table('transaction_sell_lines as tsl')
            ->join('transactions as t', 'tsl.transaction_id', '=', 't.id')
            ->join('products as p', 'tsl.product_id', '=', 'p.id')
            ->where('t.business_id', $business_id)
            ->where('t.type', 'sell')
            ->where('t.status', 'final')
            ->where('p.company_id', $company_id)
            ->whereDate('t.transaction_date', '>=', $start_date)
            ->whereDate('t.transaction_date', '<=', $end_date)
            ->sum(DB::raw('
                CASE 
                    WHEN tsl.company_discount_amount > 0 THEN tsl.company_discount_amount
                    WHEN t.total_before_tax > 0 THEN ROUND(t.company_discount_amount * (tsl.quantity * tsl.unit_price) / t.total_before_tax, 2)
                    ELSE 0
                END
            ')) ?? 0);

        $total_claimable = $discount_total + $damage_total;

        $settlements_calc = DealershipClaimSettlement::where('business_id', $business_id)
            ->where('company_id', $company_id)
            ->whereBetween('settlement_date', [$start_date, $end_date])
            ->get();

        $total_confirmed_settled = floatval($settlements_calc->whereIn('status', ['received', 'applied'])->sum('amount'));
        $total_pending_settled = floatval($settlements_calc->where('status', 'pending_inventory_confirmation')->sum('amount'));
        $outstanding = max(0, $total_claimable - $total_confirmed_settled);

        $accounts = [];
        if ($this->moduleUtil->isModuleEnabled('account')) {
            $accounts = \App\Account::forDropdown($business_id, true, false);
        }

        // Fetch company products with variation and DP price for product replacement lines
        $products = Product::where('products.business_id', $business_id)
            ->where('products.company_id', $company_id)
            ->join('variations as v', 'products.id', '=', 'v.product_id')
            ->leftJoin('units as u', 'products.unit_id', '=', 'u.id')
            ->select([
                'products.id as product_id',
                'products.name as product_name',
                'products.sku',
                'v.id as variation_id',
                'u.short_name as unit_name',
                DB::raw('COALESCE(NULLIF(v.dp, 0), v.default_purchase_price, 0) as dp_cost')
            ])
            ->orderBy('products.name', 'asc')
            ->get();

        return view('dealership.claims.partials.settlement_modal', compact(
            'company',
            'company_id',
            'start_date',
            'end_date',
            'total_claimable',
            'total_confirmed_settled',
            'total_pending_settled',
            'outstanding',
            'accounts',
            'products'
        ));
    }

    public function claimsSettlementStore(Request $request)
    {
        $this->authorizeAction(['sell.update', 'purchase.update', 'business_settings.access']);
        $business_id = $this->resolveBusinessId();
        $user_id = auth()->id();

        try {
            $company_id = $request->input('company_id');
            $settlement_date = $request->input('settlement_date', date('Y-m-d'));
            $settlement_method = $request->input('settlement_method', 'cash');
            $amount = floatval($request->input('amount', 0));
            $reference_number = $request->input('reference_number');
            $payment_account_id = $request->input('payment_account_id');
            $bank_name = $request->input('bank_name');
            $provider = $request->input('provider');
            $credit_note_number = $request->input('credit_note_number');
            $credit_note_date = $request->input('credit_note_date');
            $expiry_date = $request->input('expiry_date');
            $notes = $request->input('notes');
            $start_date = $request->input('start_date', date('Y-m-01'));
            $end_date = $request->input('end_date', date('Y-m-d'));

            // 1. Validation: Business ownership of company
            $company = DealershipCompany::where('business_id', $business_id)->find($company_id);
            if (!$company) {
                return [
                    'success' => false,
                    'msg' => 'Invalid company selection or unauthorized access.'
                ];
            }

            // 2. Validation: Amount > 0
            if ($amount <= 0) {
                return [
                    'success' => false,
                    'msg' => 'Settlement amount must be greater than zero.'
                ];
            }

            // 3. Validation: Settlement Method
            $valid_methods = ['cash', 'bank_transfer', 'mobile_banking', 'credit_note', 'purchase_adjustment', 'product_replacement', 'other'];
            if (!in_array($settlement_method, $valid_methods)) {
                return [
                    'success' => false,
                    'msg' => 'Invalid settlement method selected.'
                ];
            }

            // Method-specific input mapping
            if ($settlement_method == 'bank_transfer') {
                $reference_number = $reference_number ?: $request->input('cheque_number');
            } elseif ($settlement_method == 'mobile_banking') {
                $reference_number = $reference_number ?: $request->input('trx_id');
            } elseif ($settlement_method == 'credit_note') {
                $reference_number = $credit_note_number ?: $reference_number;
                $credit_note_date = $credit_note_date ?: $settlement_date;
            }

            // Product replacement line items validation
            $replacement_items = [];
            if ($settlement_method == 'product_replacement' && $request->has('items')) {
                $raw_items = $request->input('items');
                $items_total = 0;
                foreach ($raw_items as $item) {
                    if (!empty($item['product_id']) && floatval($item['quantity'] ?? 0) > 0) {
                        $qty = floatval($item['quantity']);
                        $rate = floatval($item['unit_price'] ?? 0);
                        $line_total = $qty * $rate;
                        $items_total += $line_total;
                        $replacement_items[] = [
                            'product_id' => $item['product_id'],
                            'variation_id' => $item['variation_id'] ?? null,
                            'quantity' => $qty,
                            'unit_price' => $rate,
                            'total_amount' => $line_total,
                            'notes' => $item['notes'] ?? null
                        ];
                    }
                }
                if (!empty($replacement_items) && abs($items_total - $amount) > 0.05) {
                    $amount = $items_total; // Reconcile amount with line sum
                }
            }

            // 4. Server-side outstanding recalculation inside transaction with row locking
            DB::beginTransaction();

            $damage_total = floatval(DB::table('dealership_claims as dc')
                ->leftJoin('transactions as t', 'dc.transaction_id', '=', 't.id')
                ->where('dc.business_id', $business_id)
                ->where('dc.claim_type', 'damage')
                ->where('dc.company_id', $company_id)
                ->where(function($q) use ($start_date, $end_date) {
                    $q->whereBetween(DB::raw('COALESCE(dc.claim_date, DATE(t.transaction_date))'), [$start_date, $end_date]);
                })
                ->sum('dc.total_claim_amount') ?? 0);

            $discount_total = floatval(DB::table('transaction_sell_lines as tsl')
                ->join('transactions as t', 'tsl.transaction_id', '=', 't.id')
                ->join('products as p', 'tsl.product_id', '=', 'p.id')
                ->where('t.business_id', $business_id)
                ->where('t.type', 'sell')
                ->where('t.status', 'final')
                ->where('p.company_id', $company_id)
                ->whereDate('t.transaction_date', '>=', $start_date)
                ->whereDate('t.transaction_date', '<=', $end_date)
                ->sum(DB::raw('
                    CASE 
                        WHEN tsl.company_discount_amount > 0 THEN tsl.company_discount_amount
                        WHEN t.total_before_tax > 0 THEN ROUND(t.company_discount_amount * (tsl.quantity * tsl.unit_price) / t.total_before_tax, 2)
                        ELSE 0
                    END
                ')) ?? 0);

            $total_claimable = $discount_total + $damage_total;

            $total_confirmed_settled = floatval(DealershipClaimSettlement::where('business_id', $business_id)
                ->where('company_id', $company_id)
                ->whereIn('status', ['received', 'applied'])
                ->whereBetween('settlement_date', [$start_date, $end_date])
                ->lockForUpdate()
                ->sum('amount') ?? 0);

            $outstanding = max(0, $total_claimable - $total_confirmed_settled);

            if ($amount > ($outstanding + 0.05)) {
                DB::rollBack();
                return [
                    'success' => false,
                    'msg' => 'Settlement amount (৳ ' . number_format($amount, 2) . ') exceeds current outstanding balance (৳ ' . number_format($outstanding, 2) . ').'
                ];
            }

            $document_path = null;
            if ($request->hasFile('document')) {
                $file = $request->file('document');
                if ($file->isValid()) {
                    $validated = \App\Utils\UploadSecurity::validateUploadedFile($file, 'document');
                    $file_name = 'claim_settlement_' . $validated['filename'];
                    $file->move(public_path('uploads/documents'), $file_name);
                    $document_path = 'uploads/documents/' . $file_name;
                }
            }

            // Lifecycle status mapping
            if ($settlement_method == 'product_replacement') {
                $status = 'pending_inventory_confirmation';
            } elseif ($settlement_method == 'purchase_adjustment') {
                $status = 'applied';
            } else {
                $status = 'received';
            }

            $settlement = DealershipClaimSettlement::create([
                'business_id' => $business_id,
                'company_id' => $company_id,
                'settlement_date' => $settlement_date,
                'settlement_method' => $settlement_method,
                'amount' => $amount,
                'reference_number' => $reference_number,
                'payment_account_id' => !empty($payment_account_id) ? $payment_account_id : null,
                'bank_name' => $bank_name,
                'provider' => $provider,
                'mobile_banking_provider' => $provider,
                'credit_note_number' => $credit_note_number,
                'credit_note_date' => $credit_note_date,
                'expiry_date' => $expiry_date,
                'credit_note_expiry_date' => $expiry_date,
                'applied_at' => ($status == 'applied') ? now() : null,
                'applied_by' => ($status == 'applied') ? $user_id : null,
                'status' => $status,
                'document' => $document_path,
                'notes' => $notes,
                'claim_start_date' => $start_date,
                'claim_end_date' => $end_date,
                'items_detail' => !empty($replacement_items) ? json_encode($replacement_items) : null,
                'replacement_items' => !empty($replacement_items) ? json_encode($replacement_items) : null,
                'created_by' => $user_id
            ]);

            // Save individual items
            foreach ($replacement_items as $item_row) {
                \App\DealershipClaimSettlementItem::create([
                    'settlement_id' => $settlement->id,
                    'product_id' => $item_row['product_id'],
                    'variation_id' => $item_row['variation_id'],
                    'quantity' => $item_row['quantity'],
                    'unit_price' => $item_row['unit_price'],
                    'total_amount' => $item_row['total_amount'],
                    'notes' => $item_row['notes']
                ]);
            }

            DB::commit();

            return [
                'success' => true,
                'msg' => 'Principal Claim Settlement of ৳ ' . number_format($amount, 2) . ' recorded successfully (' . ucfirst(str_replace('_', ' ', $status)) . ').'
            ];
        } catch (\Exception $e) {
            DB::rollBack();
            \Log::emergency('File:' . $e->getFile() . 'Line:' . $e->getLine() . 'Message:' . $e->getMessage());
            return [
                'success' => false,
                'msg' => __('messages.something_went_wrong') . ': ' . $e->getMessage()
            ];
        }
    }

    public function claimsSettlementShow($id)
    {
        $business_id = $this->resolveBusinessId();

        $settlement = DealershipClaimSettlement::where('business_id', $business_id)
            ->with([
                'company',
                'creator',
                'account',
                'reverser',
                'appliedBy',
                'confirmedBy',
                'items.product',
                'items.variation'
            ])
            ->findOrFail($id);

        $start_date = $settlement->claim_start_date ?? date('Y-m-01', strtotime($settlement->settlement_date));
        $end_date = $settlement->claim_end_date ?? date('Y-m-t', strtotime($settlement->settlement_date));

        // Compute company statement context
        $damage_total = floatval(DB::table('dealership_claims as dc')
            ->leftJoin('transactions as t', 'dc.transaction_id', '=', 't.id')
            ->where('dc.business_id', $business_id)
            ->where('dc.claim_type', 'damage')
            ->where('dc.company_id', $settlement->company_id)
            ->where(function($q) use ($start_date, $end_date) {
                $q->whereBetween(DB::raw('COALESCE(dc.claim_date, DATE(t.transaction_date))'), [$start_date, $end_date]);
            })
            ->sum('dc.total_claim_amount') ?? 0);

        $discount_total = floatval(DB::table('transaction_sell_lines as tsl')
            ->join('transactions as t', 'tsl.transaction_id', '=', 't.id')
            ->join('products as p', 'tsl.product_id', '=', 'p.id')
            ->where('t.business_id', $business_id)
            ->where('t.type', 'sell')
            ->where('t.status', 'final')
            ->where('p.company_id', $settlement->company_id)
            ->whereDate('t.transaction_date', '>=', $start_date)
            ->whereDate('t.transaction_date', '<=', $end_date)
            ->sum(DB::raw('
                CASE 
                    WHEN tsl.company_discount_amount > 0 THEN tsl.company_discount_amount
                    WHEN t.total_before_tax > 0 THEN ROUND(t.company_discount_amount * (tsl.quantity * tsl.unit_price) / t.total_before_tax, 2)
                    ELSE 0
                END
            ')) ?? 0);

        $total_claimable = $discount_total + $damage_total;

        $total_confirmed_settled = floatval(DealershipClaimSettlement::where('business_id', $business_id)
            ->where('company_id', $settlement->company_id)
            ->whereIn('status', ['received', 'applied'])
            ->whereBetween('settlement_date', [$start_date, $end_date])
            ->sum('amount') ?? 0);

        $outstanding = max(0, $total_claimable - $total_confirmed_settled);

        return view('dealership.claims.settlements.show', compact(
            'settlement',
            'total_claimable',
            'total_confirmed_settled',
            'outstanding',
            'start_date',
            'end_date'
        ));
    }

    public function claimsSettlementConfirmReceived(Request $request, $id)
    {
        $this->authorizeAction(['sell.update', 'purchase.update', 'business_settings.access']);
        $business_id = $this->resolveBusinessId();
        $user_id = auth()->id();

        try {
            DB::beginTransaction();

            $settlement = DealershipClaimSettlement::where('business_id', $business_id)
                ->lockForUpdate()
                ->findOrFail($id);

            if ($settlement->status != 'pending_inventory_confirmation') {
                DB::rollBack();
                return [
                    'success' => false,
                    'msg' => 'Only pending product replacement settlements can be confirmed as received.'
                ];
            }

            $grn_reference = $request->input('grn_reference', 'GRN-' . time());
            $confirm_notes = $request->input('confirm_notes');

            $settlement->status = 'received';
            $settlement->confirmed_by = $user_id;
            $settlement->confirmed_at = now();
            $settlement->grn_reference = $grn_reference;
            if (!empty($confirm_notes)) {
                $settlement->confirmation_notes = $confirm_notes;
                $settlement->notes = trim($settlement->notes . "\n[Received Confirmation: " . $confirm_notes . ']');
            }
            $settlement->save();

            DB::commit();

            return [
                'success' => true,
                'msg' => 'Product Replacement confirmed as received. Outstanding Receivable updated.'
            ];
        } catch (\Exception $e) {
            DB::rollBack();
            \Log::emergency('File:' . $e->getFile() . 'Line:' . $e->getLine() . 'Message:' . $e->getMessage());
            return [
                'success' => false,
                'msg' => __('messages.something_went_wrong')
            ];
        }
    }

    public function claimsSettlementMarkApplied(Request $request, $id)
    {
        $this->authorizeAction(['sell.update', 'purchase.update', 'business_settings.access']);
        $business_id = $this->resolveBusinessId();
        $user_id = auth()->id();

        try {
            $settlement = DealershipClaimSettlement::where('business_id', $business_id)->findOrFail($id);

            if ($settlement->status == 'applied') {
                return [
                    'success' => false,
                    'msg' => 'This settlement is already marked as applied.'
                ];
            }

            if ($settlement->status == 'reversed') {
                return [
                    'success' => false,
                    'msg' => 'Reversed settlements cannot be marked as applied.'
                ];
            }

            $settlement->status = 'applied';
            $settlement->applied_by = $user_id;
            $settlement->applied_at = now();
            $settlement->save();

            return [
                'success' => true,
                'msg' => 'Settlement / Credit Note successfully marked as applied.'
            ];
        } catch (\Exception $e) {
            \Log::emergency('File:' . $e->getFile() . 'Line:' . $e->getLine() . 'Message:' . $e->getMessage());
            return [
                'success' => false,
                'msg' => __('messages.something_went_wrong')
            ];
        }
    }

    public function claimsSettlementReverse(Request $request, $id)
    {
        $this->authorizeAction(['sell.delete', 'purchase.delete', 'business_settings.access']);
        $business_id = $this->resolveBusinessId();
        $user_id = auth()->id();

        try {
            $settlement = DealershipClaimSettlement::where('business_id', $business_id)->findOrFail($id);

            if ($settlement->status == 'reversed') {
                return [
                    'success' => false,
                    'msg' => 'This settlement is already reversed.'
                ];
            }

            $reversal_reason = trim($request->input('reversal_reason', ''));
            if (empty($reversal_reason)) {
                return [
                    'success' => false,
                    'msg' => 'Reversal reason is required.'
                ];
            }

            $settlement->status = 'reversed';
            $settlement->reversed_by = $user_id;
            $settlement->reversed_at = now();
            $settlement->reversal_reason = $reversal_reason;
            $settlement->save();

            return [
                'success' => true,
                'msg' => 'Claim Settlement reversed successfully. Receivable balance restored.'
            ];
        } catch (\Exception $e) {
            \Log::emergency('File:' . $e->getFile() . 'Line:' . $e->getLine() . 'Message:' . $e->getMessage());
            return [
                'success' => false,
                'msg' => __('messages.something_went_wrong')
            ];
        }
    }

    // ==========================================
    // 5. DEALERSHIP REPORTS
    // ==========================================

    public function reportCompanyProfitability(Request $request)
    {
        $business_id = request()->session()->get('user.business_id');
        if (empty($business_id)) {
            abort(403, 'Unauthorized action.');
        }

        $parsed = $this->parseDateRange($request, date('Y-m-01'), date('Y-m-d'));
        $start_date = $parsed['start_date'];
        $end_date = $parsed['end_date'];
        $date_range = $parsed['date_range'];

        // Use the single authoritative COGS & Profit breakdown shared with Dashboard and P&L
        $breakdown = $this->transactionUtil->getCompanyProfitabilityBreakdown($business_id, $start_date, $end_date);

        $purchases_by_comp = Transaction::where('business_id', $business_id)
            ->where('type', 'purchase')
            ->where('status', 'received')
            ->whereNotNull('company_id')
            ->whereDate('transaction_date', '>=', $start_date)
            ->whereDate('transaction_date', '<=', $end_date)
            ->select('company_id', DB::raw('SUM(final_total) as total_purchases'))
            ->groupBy('company_id')
            ->pluck('total_purchases', 'company_id');

        $damages_by_comp = DB::table('dealership_claims as dc')
            ->leftJoin('transactions as t', 'dc.transaction_id', '=', 't.id')
            ->where('dc.business_id', $business_id)
            ->where('dc.claim_type', 'damage')
            ->whereBetween(DB::raw('COALESCE(dc.claim_date, DATE(t.transaction_date))'), [$start_date, $end_date])
            ->select('dc.company_id', DB::raw('SUM(dc.total_claim_amount) as total_damages'))
            ->groupBy('dc.company_id')
            ->pluck('total_damages', 'company_id');

        $report_data = [];
        foreach ($breakdown as $cid => $row) {
            $row['total_purchases'] = floatval($purchases_by_comp[$cid] ?? 0);
            $row['total_damages'] = floatval($damages_by_comp[$cid] ?? 0);
            $report_data[] = $row;
        }

        return view('dealership.reports.company_profitability', compact('report_data', 'start_date', 'end_date', 'date_range'));
    }

    public function reportCompanyClaimsStatement(Request $request)
    {
        $business_id = $this->resolveBusinessId();
        $company_id = $request->input('company_id');

        $parsed = $this->parseDateRange($request, date('Y-m-01'), date('Y-m-d'));
        $start_date = $parsed['start_date'];
        $end_date = $parsed['end_date'];
        $date_range = $parsed['date_range'];

        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $start_date)) {
            $start_date = date('Y-m-01');
        }
        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $end_date)) {
            $end_date = date('Y-m-d');
        }

        $companies = DealershipCompany::forDropdown($business_id, true, true);
        $selected_company = !empty($company_id) ? DealershipCompany::where('business_id', $business_id)->find($company_id) : null;

        // 1. Item-wise Damaged Products Summary (from dealership_claims & dealership_claim_lines where claim_type = 'damage')
        $damaged_items = DB::table('dealership_claim_lines as dcl')
            ->join('dealership_claims as dc', 'dcl.claim_id', '=', 'dc.id')
            ->leftJoin('transactions as t', 'dc.transaction_id', '=', 't.id')
            ->join('products as p', 'dcl.product_id', '=', 'p.id')
            ->join('variations as v', 'dcl.variation_id', '=', 'v.id')
            ->leftJoin('dealership_companies as c', 'dc.company_id', '=', 'c.id')
            ->leftJoin('units as u', 'p.unit_id', '=', 'u.id')
            ->where('dc.business_id', $business_id)
            ->where('dc.claim_type', 'damage')
            ->where(function($q) use ($start_date, $end_date) {
                $q->whereBetween(DB::raw('COALESCE(dc.claim_date, DATE(t.transaction_date))'), [$start_date, $end_date]);
            })
            ->when(!empty($company_id), function($q) use ($company_id) {
                $q->where('dc.company_id', $company_id);
            })
            ->select([
                'p.id as product_id',
                'p.name as product_name',
                'p.sku',
                'c.name as company_name',
                'u.short_name as unit_name',
                DB::raw('COALESCE(NULLIF(v.dp, 0), v.default_purchase_price, dcl.unit_price, 0) as unit_dp_cost'),
                DB::raw('SUM(dcl.quantity) as total_damage_qty'),
                DB::raw('SUM(dcl.total_amount) as total_damage_amount')
            ])
            ->groupBy('p.id', 'p.name', 'p.sku', 'c.name', 'u.short_name', 'v.dp', 'v.default_purchase_price', 'dcl.unit_price')
            ->orderBy('total_damage_amount', 'desc')
            ->get();

        // 2. Item-wise Company Discount Subsidies Breakdown
        $item_discounts_query = DB::table('transaction_sell_lines as tsl')
            ->join('transactions as t', 'tsl.transaction_id', '=', 't.id')
            ->join('products as p', 'tsl.product_id', '=', 'p.id')
            ->join('variations as v', 'tsl.variation_id', '=', 'v.id')
            ->leftJoin('dealership_companies as c', 'p.company_id', '=', 'c.id')
            ->leftJoin('units as u', 'p.unit_id', '=', 'u.id')
            ->where('t.business_id', $business_id)
            ->where('t.type', 'sell')
            ->where('t.status', 'final')
            ->where('t.company_discount_amount', '>', 0)
            ->whereDate('t.transaction_date', '>=', $start_date)
            ->whereDate('t.transaction_date', '<=', $end_date)
            ->when(!empty($company_id), function($q) use ($company_id) {
                $q->where('p.company_id', $company_id);
            });

        $discounted_items = $item_discounts_query->select([
            'p.id as product_id',
            'p.name as product_name',
            'p.sku',
            'c.name as company_name',
            'u.short_name as unit_name',
            DB::raw('SUM(tsl.quantity) as total_sold_qty'),
            DB::raw('SUM(tsl.quantity * tsl.unit_price) as total_sales_val'),
            DB::raw('SUM(
                CASE 
                    WHEN tsl.company_discount_amount > 0 THEN tsl.company_discount_amount
                    WHEN t.total_before_tax > 0 THEN ROUND(t.company_discount_amount * (tsl.quantity * tsl.unit_price) / t.total_before_tax, 2)
                    ELSE 0
                END
            ) as total_company_discount_subsidy')
        ])
        ->groupBy('p.id', 'p.name', 'p.sku', 'c.name', 'u.short_name')
        ->orderBy('total_company_discount_subsidy', 'desc')
        ->get();

        // 3. Invoiced Claims & Subsidies Register (Filtered correctly per company if company_id is provided)
        if (!empty($company_id)) {
            // Proportional Item-level Company Discounts Subquery for this specific company
            $item_co_disc_sub = DB::table('transaction_sell_lines as tsl')
                ->join('products as p', 'tsl.product_id', '=', 'p.id')
                ->join('transactions as t', 'tsl.transaction_id', '=', 't.id')
                ->where('t.business_id', $business_id)
                ->where('t.type', 'sell')
                ->where('t.status', 'final')
                ->where('p.company_id', $company_id)
                ->select([
                    'tsl.transaction_id',
                    DB::raw('SUM(
                        CASE 
                            WHEN tsl.company_discount_amount > 0 THEN tsl.company_discount_amount
                            WHEN t.total_before_tax > 0 THEN ROUND(t.company_discount_amount * (tsl.quantity * tsl.unit_price) / t.total_before_tax, 2)
                            ELSE 0
                        END
                    ) as allocated_company_discount')
                ])
                ->groupBy('tsl.transaction_id');

            // Authoritative Reimbursable Damage Claims Subquery for this specific company
            $reimbursable_dmg_sub = DB::table('dealership_claims as dc')
                ->leftJoin('transactions as t', 'dc.transaction_id', '=', 't.id')
                ->where('dc.business_id', $business_id)
                ->where('dc.claim_type', 'damage')
                ->where('dc.company_id', $company_id)
                ->where(function($q) use ($start_date, $end_date) {
                    $q->whereBetween(DB::raw('COALESCE(dc.claim_date, DATE(t.transaction_date))'), [$start_date, $end_date]);
                })
                ->select([
                    'dc.transaction_id',
                    DB::raw('SUM(dc.total_claim_amount) as reimbursable_damage_amount')
                ])
                ->groupBy('dc.transaction_id');

            $sales_discount_query = DB::table('transactions as t')
                ->join('contacts as c', 't.contact_id', '=', 'c.id')
                ->leftJoinSub($item_co_disc_sub, 'icd', function($join) {
                    $join->on('t.id', '=', 'icd.transaction_id');
                })
                ->leftJoinSub($reimbursable_dmg_sub, 'rd', function($join) {
                    $join->on('t.id', '=', 'rd.transaction_id');
                })
                ->where('t.business_id', $business_id)
                ->where('t.type', 'sell')
                ->where('t.status', 'final')
                ->where(function($q) use ($company_id) {
                    $q->where('icd.allocated_company_discount', '>', 0)
                      ->orWhereNotNull('rd.reimbursable_damage_amount')
                      ->orWhere(function($subQ) use ($company_id) {
                          $subQ->where('t.company_id', $company_id)
                               ->where('t.products_damage_amount', '>', 0);
                      });
                })
                ->whereDate('t.transaction_date', '>=', $start_date)
                ->whereDate('t.transaction_date', '<=', $end_date)
                ->select([
                    't.id',
                    't.invoice_no',
                    't.transaction_date',
                    't.final_total',
                    DB::raw('COALESCE(icd.allocated_company_discount, 0) as company_discount_amount'),
                    't.products_damage_amount',
                    'c.name as customer_name',
                    DB::raw("'" . addslashes($selected_company->name) . "' as company_name"),
                    DB::raw('COALESCE(rd.reimbursable_damage_amount, IF(t.company_id = ' . intval($company_id) . ', t.products_damage_amount, 0), 0) as reimbursable_damage_amount')
                ])
                ->orderBy('t.transaction_date', 'desc');
        } else {
            // All Companies Register
            $item_co_disc_sub = DB::table('transaction_sell_lines as tsl')
                ->join('products as p', 'tsl.product_id', '=', 'p.id')
                ->join('transactions as t', 'tsl.transaction_id', '=', 't.id')
                ->where('t.business_id', $business_id)
                ->where('t.type', 'sell')
                ->where('t.status', 'final')
                ->select([
                    'tsl.transaction_id',
                    DB::raw('SUM(
                        CASE 
                            WHEN tsl.company_discount_amount > 0 THEN tsl.company_discount_amount
                            WHEN t.total_before_tax > 0 THEN ROUND(t.company_discount_amount * (tsl.quantity * tsl.unit_price) / t.total_before_tax, 2)
                            ELSE 0
                        END
                    ) as allocated_company_discount')
                ])
                ->groupBy('tsl.transaction_id');

            $reimbursable_dmg_sub = DB::table('dealership_claims as dc')
                ->leftJoin('transactions as t', 'dc.transaction_id', '=', 't.id')
                ->where('dc.business_id', $business_id)
                ->where('dc.claim_type', 'damage')
                ->where(function($q) use ($start_date, $end_date) {
                    $q->whereBetween(DB::raw('COALESCE(dc.claim_date, DATE(t.transaction_date))'), [$start_date, $end_date]);
                })
                ->select([
                    'dc.transaction_id',
                    DB::raw('SUM(dc.total_claim_amount) as reimbursable_damage_amount')
                ])
                ->groupBy('dc.transaction_id');

            $sales_discount_query = DB::table('transactions as t')
                ->join('contacts as c', 't.contact_id', '=', 'c.id')
                ->leftJoin('dealership_companies as comp', 't.company_id', '=', 'comp.id')
                ->leftJoinSub($item_co_disc_sub, 'icd', function($join) {
                    $join->on('t.id', '=', 'icd.transaction_id');
                })
                ->leftJoinSub($reimbursable_dmg_sub, 'rd', function($join) {
                    $join->on('t.id', '=', 'rd.transaction_id');
                })
                ->where('t.business_id', $business_id)
                ->where('t.type', 'sell')
                ->where('t.status', 'final')
                ->where(function($q) {
                    $q->where('t.company_discount_amount', '>', 0)
                      ->orWhere('t.products_damage_amount', '>', 0)
                      ->orWhere('icd.allocated_company_discount', '>', 0)
                      ->orWhereNotNull('rd.reimbursable_damage_amount');
                })
                ->whereDate('t.transaction_date', '>=', $start_date)
                ->whereDate('t.transaction_date', '<=', $end_date)
                ->select([
                    't.id',
                    't.invoice_no',
                    't.transaction_date',
                    't.final_total',
                    't.company_discount_amount',
                    't.products_damage_amount',
                    'c.name as customer_name',
                    'comp.name as company_name',
                    DB::raw('COALESCE(rd.reimbursable_damage_amount, t.products_damage_amount, 0) as reimbursable_damage_amount')
                ])
                ->orderBy('t.transaction_date', 'desc');
        }

        $company_discounts_log = $sales_discount_query->get();

        $damage_transactions = $company_discounts_log->filter(function($item) {
            return floatval($item->reimbursable_damage_amount) > 0;
        })->values();

        $claimed_transaction_ids = DB::table('dealership_claims')
            ->where('business_id', $business_id)
            ->where('claim_type', 'damage')
            ->whereNotNull('transaction_id')
            ->pluck('transaction_id')
            ->toArray();

        $unclaimed_damage_transactions = $damage_transactions->filter(function($item) use ($claimed_transaction_ids) {
            return !in_array($item->id, $claimed_transaction_ids);
        })->values();

        $total_damage_val = floatval($damaged_items->sum('total_damage_amount'));
        $total_damage_pcs = floatval($damaged_items->sum('total_damage_qty'));
        $total_unclaimed_damage_val = floatval($unclaimed_damage_transactions->sum('reimbursable_damage_amount'));
        $total_damage_display = $total_damage_val + $total_unclaimed_damage_val;

        $total_company_discounts = empty($company_id)
            ? floatval($company_discounts_log->sum('company_discount_amount'))
            : floatval($discounted_items->sum('total_company_discount_subsidy'));

        $total_claimable_amount = $total_damage_display + $total_company_discounts;

        // 4. Principal Settlements & Receivables Ledger
        $settlements_query = DealershipClaimSettlement::where('business_id', $business_id)
            ->when(!empty($company_id), function($q) use ($company_id) {
                $q->where('company_id', $company_id);
            })
            ->where(function($q) use ($start_date, $end_date) {
                $q->whereBetween('settlement_date', [$start_date, $end_date]);
            })
            ->with(['company', 'creator', 'account', 'reverser', 'appliedBy', 'confirmedBy', 'items.product', 'items.variation'])
            ->orderBy('settlement_date', 'desc');

        $settlement_history = $settlements_query->get();
        $total_confirmed_settled = floatval($settlement_history->whereIn('status', ['received', 'applied'])->sum('amount'));
        $total_pending_settled = floatval($settlement_history->where('status', 'pending_inventory_confirmation')->sum('amount'));
        $total_reversed_settled = floatval($settlement_history->where('status', 'reversed')->sum('amount'));

        $total_settled_amount = $total_confirmed_settled;
        $outstanding_receivable = max(0, $total_claimable_amount - $total_confirmed_settled);
        $settlement_progress_pct = $total_claimable_amount > 0 ? min(100, round(($total_confirmed_settled / $total_claimable_amount) * 100, 2)) : 0;

        return view('dealership.reports.company_claims_statement', compact(
            'companies',
            'selected_company',
            'company_id',
            'start_date',
            'end_date',
            'date_range',
            'damaged_items',
            'damage_transactions',
            'unclaimed_damage_transactions',
            'total_unclaimed_damage_val',
            'discounted_items',
            'company_discounts_log',
            'total_damage_val',
            'total_damage_pcs',
            'total_damage_display',
            'total_company_discounts',
            'total_claimable_amount',
            'settlement_history',
            'total_settled_amount',
            'total_confirmed_settled',
            'total_pending_settled',
            'total_reversed_settled',
            'outstanding_receivable',
            'settlement_progress_pct'
        ));
    }

    public function reportDsrPerformance(Request $request)
    {
        $business_id = request()->session()->get('user.business_id');
        $dsrs = User::where('business_id', $business_id)
            ->where(function($q) {
                $q->where('is_dsr', 1)->orWhere('is_cmmsn_agnt', 1);
            })->get();

        $start_date = $request->input('start_date', date('Y-m-01'));
        $end_date = $request->input('end_date', date('Y-m-d'));

        $report_data = [];

        foreach ($dsrs as $dsr) {
            $sales_txns = Transaction::where('business_id', $business_id)
                ->where('type', 'sell')
                ->where('status', 'final')
                ->where(function($q) use ($dsr) {
                    $q->where('commission_agent', $dsr->id)
                      ->orWhere('dsr_user_id', $dsr->id);
                })
                ->whereDate('transaction_date', '>=', $start_date)
                ->whereDate('transaction_date', '<=', $end_date)
                ->with(['payment_lines'])
                ->get();

            $total_sales = $sales_txns->sum('final_total');
            $total_subsidies = $sales_txns->sum('company_discount_amount') + $sales_txns->sum('products_damage_amount');
            $customer_payable_sales = max(0, $total_sales - $total_subsidies);
            $total_collected = 0;
            foreach ($sales_txns as $t) {
                $total_collected += $t->payment_lines->sum('amount');
            }
            $due = max(0, $customer_payable_sales - $total_collected);
            $commission = ($total_sales * ($dsr->cmmsn_percent ?? 0)) / 100;
            $target = $dsr->dsr_target ?? 0;
            $achievement_pct = $target > 0 ? ($total_sales / $target) * 100 : 100;

            $report_data[] = [
                'name' => trim($dsr->surname . ' ' . $dsr->first_name . ' ' . $dsr->last_name),
                'routes' => $dsr->assigned_routes ?? 'All',
                'target' => $target,
                'sales' => $total_sales,
                'collected' => $total_collected,
                'due' => $due,
                'commission_percent' => $dsr->cmmsn_percent ?? 0,
                'commission_earned' => $commission,
                'achievement_pct' => $achievement_pct
            ];
        }

        return view('dealership.reports.dsr_performance', compact('report_data', 'start_date', 'end_date'));
    }

    public function reportCompanyStock(Request $request)
    {
        $business_id = request()->session()->get('user.business_id');
        $company_id = $request->input('company_id');
        $expiry_filter = $request->input('expiry_filter', '');
        $companies = DealershipCompany::forDropdown($business_id, true, true);

        // Nearest active lot expiry date per variation from purchase_lines
        $expiry_sub = DB::table('purchase_lines as pl')
            ->join('transactions as pt', 'pt.id', '=', 'pl.transaction_id')
            ->where('pt.business_id', $business_id)
            ->whereIn('pt.type', ['purchase', 'opening_stock', 'purchase_transfer'])
            ->where('pt.status', 'received')
            ->whereNotNull('pl.exp_date')
            ->whereRaw('(pl.quantity + COALESCE(pl.free_quantity, 0) - pl.quantity_sold - pl.quantity_adjusted - pl.quantity_returned - COALESCE(pl.mfg_quantity_used, 0)) > 0')
            ->groupBy('pl.variation_id')
            ->select([
                'pl.variation_id',
                DB::raw('MIN(pl.exp_date) as nearest_expiry'),
                DB::raw('SUM(CASE WHEN pl.exp_date < CURDATE() THEN 1 ELSE 0 END) as expired_lots'),
                DB::raw('SUM(CASE WHEN pl.exp_date >= CURDATE() AND pl.exp_date <= DATE_ADD(CURDATE(), INTERVAL 30 DAY) THEN 1 ELSE 0 END) as expiring_30d_lots'),
            ]);

        $query = Product::where('products.business_id', $business_id)
            ->join('variations as v', 'products.id', '=', 'v.product_id')
            ->leftJoin('variation_location_details as vld', 'v.id', '=', 'vld.variation_id')
            ->leftJoinSub($expiry_sub, 'exp_info', 'v.id', '=', 'exp_info.variation_id')
            ->leftJoin('dealership_companies as c', 'products.company_id', '=', 'c.id')
            ->leftJoin('units as u', 'products.unit_id', '=', 'u.id')
            ->select([
                'products.name as product_name',
                'products.sku',
                'c.name as company_name',
                'u.short_name as unit_name',
                DB::raw('COALESCE(NULLIF(v.dp, 0), v.default_purchase_price, 0) as dp'),
                DB::raw('COALESCE(NULLIF(v.tp, 0), v.default_sell_price, 0) as tp'),
                DB::raw('COALESCE(NULLIF(v.mrp, 0), v.sell_price_inc_tax, v.default_sell_price, 0) as mrp'),
                DB::raw('COALESCE(SUM(vld.qty_available), 0) as current_stock'),
                DB::raw('MIN(exp_info.nearest_expiry) as nearest_expiry'),
                DB::raw('COALESCE(MAX(exp_info.expired_lots), 0) as expired_lots'),
                DB::raw('COALESCE(MAX(exp_info.expiring_30d_lots), 0) as expiring_30d_lots')
            ])
            ->groupBy('products.id', 'products.name', 'products.sku', 'c.name', 'u.short_name', 'v.dp', 'v.tp', 'v.mrp', 'v.default_purchase_price', 'v.default_sell_price', 'v.sell_price_inc_tax');

        if (!empty($company_id)) {
            $query->where('products.company_id', $company_id);
        }

        if ($expiry_filter === 'expired') {
            $query->havingRaw('expired_lots > 0');
        } elseif ($expiry_filter === 'expiring_30') {
            $query->havingRaw('expiring_30d_lots > 0');
        } elseif ($expiry_filter === 'has_expiry') {
            $query->havingRaw('nearest_expiry IS NOT NULL');
        }

        $stock_items = $query->get();

        $base_dp_valuation = 0;
        $total_tp_valuation = 0;
        foreach ($stock_items as $item) {
            $base_dp_valuation += ($item->current_stock * $item->dp);
            $total_tp_valuation += ($item->current_stock * $item->tp);
        }

        $damage_capital = $this->transactionUtil->getUnsettledDamageCapital(
            $business_id,
            null,
            null,
            null,
            null,
            !empty($company_id) ? $company_id : null
        );
        $free_goods_amount_capital = $this->transactionUtil->getFreeGoodsAmountCapital(
            $business_id,
            null,
            null,
            null,
            !empty($company_id) ? $company_id : null
        );
        $total_dp_valuation = $base_dp_valuation + $damage_capital + $free_goods_amount_capital;

        return view('dealership.reports.company_stock', compact(
            'companies',
            'stock_items',
            'company_id',
            'expiry_filter',
            'base_dp_valuation',
            'damage_capital',
            'free_goods_amount_capital',
            'total_dp_valuation',
            'total_tp_valuation'
        ));
    }

    public function reportCompanyDueAging(Request $request)
    {
        $business_id = $this->resolveBusinessId();
        $company_id = $request->input('company_id');
        $companies = DealershipCompany::forDropdown($business_id, true, true);

        $query = Transaction::where('transactions.business_id', $business_id)
            ->where('transactions.type', 'sell')
            ->where('transactions.status', 'final')
            ->where('transactions.payment_status', '!=', 'paid')
            ->join('contacts as c', 'transactions.contact_id', '=', 'c.id')
            ->leftJoin('dealership_companies as comp', 'transactions.company_id', '=', 'comp.id')
            ->select([
                'transactions.id',
                'transactions.invoice_no',
                'transactions.transaction_date',
                'transactions.final_total',
                'transactions.total_before_tax',
                'transactions.company_discount_amount',
                'transactions.products_damage_amount',
                'c.name as customer_name',
                'c.mobile',
                'comp.name as company_name',
                DB::raw('DATEDIFF(NOW(), transactions.transaction_date) as days_overdue')
            ])
            ->with(['payment_lines']);

        if (!empty($company_id)) {
            $matching_tx_ids = DB::table('transaction_sell_lines as tsl')
                ->join('products as p', 'tsl.product_id', '=', 'p.id')
                ->where('p.company_id', $company_id)
                ->pluck('tsl.transaction_id')
                ->unique()
                ->toArray();

            $query->whereIn('transactions.id', $matching_tx_ids);
        }

        $due_txns = $query->get();

        $aging_buckets = [
            '0_15' => 0,
            '16_30' => 0,
            '31_60' => 0,
            '60_plus' => 0,
            'total' => 0
        ];

        $items = [];
        foreach ($due_txns as $t) {
            $total_paid = floatval($t->payment_lines->sum('amount'));

            if (!empty($company_id)) {
                // Line sales & discount specifically for this filtered company
                $line_stats = DB::table('transaction_sell_lines as tsl')
                    ->join('transactions as tr', 'tsl.transaction_id', '=', 'tr.id')
                    ->join('products as p', 'tsl.product_id', '=', 'p.id')
                    ->where('tsl.transaction_id', $t->id)
                    ->where('p.company_id', $company_id)
                    ->select([
                        DB::raw('SUM((tsl.quantity - COALESCE(tsl.quantity_returned, 0)) * tsl.unit_price_inc_tax) as co_sales'),
                        DB::raw('SUM(
                            CASE 
                                WHEN tsl.company_discount_amount > 0 THEN tsl.company_discount_amount
                                WHEN tr.total_before_tax > 0 THEN ROUND(tr.company_discount_amount * (tsl.quantity * tsl.unit_price) / tr.total_before_tax, 2)
                                ELSE 0
                            END
                        ) as co_disc')
                    ])->first();

                $co_sales = floatval($line_stats->co_sales ?? 0);
                $co_disc = floatval($line_stats->co_disc ?? 0);
                $co_payable = max(0, $co_sales - $co_disc);

                $tot_subsidies = floatval($t->company_discount_amount) + floatval($t->products_damage_amount);
                $tot_payable = max(0, $t->final_total - $tot_subsidies);

                $co_paid = ($tot_payable > 0) ? ($total_paid * ($co_payable / $tot_payable)) : $total_paid;
                $due = max(0, $co_payable - $co_paid);
                $item_total = $co_sales;
                $item_company_name = DealershipCompany::where('id', $company_id)->value('name') ?? 'Principal';
            } else {
                $subsidies = floatval($t->company_discount_amount) + floatval($t->products_damage_amount);
                $customer_payable = max(0, $t->final_total - $subsidies);
                $due = max(0, $customer_payable - $total_paid);
                $item_total = $t->final_total;
                $item_company_name = $t->company_name ?? 'General / Multi-Brand';
            }

            if ($due > 0.01) {
                $days = $t->days_overdue;
                if ($days <= 15) {
                    $aging_buckets['0_15'] += $due;
                } elseif ($days <= 30) {
                    $aging_buckets['16_30'] += $due;
                } elseif ($days <= 60) {
                    $aging_buckets['31_60'] += $due;
                } else {
                    $aging_buckets['60_plus'] += $due;
                }
                $aging_buckets['total'] += $due;

                $items[] = [
                    'invoice_no' => $t->invoice_no,
                    'customer' => $t->customer_name,
                    'mobile' => $t->mobile,
                    'company' => $item_company_name,
                    'date' => $t->transaction_date,
                    'days' => $days,
                    'total' => $item_total,
                    'due' => $due
                ];
            }
        }

        return view('dealership.reports.company_due_aging', compact('companies', 'items', 'aging_buckets', 'company_id'));
    }

    /**
     * Company Free Goods / Bonus Scheme Claim & Return Management Report
     */
    public function reportFreeGoods(Request $request)
    {
        if (! auth()->user()->can('sell.view') && ! auth()->user()->can('purchase.view') && ! auth()->user()->can('profit_loss_report.view') && ! auth()->user()->can('superadmin')) {
            abort(403, 'Unauthorized action.');
        }

        $business_id = request()->session()->get('user.business_id');
        if (empty($business_id)) {
            abort(403, 'Unauthorized action.');
        }
        $company_id = $request->input('company_id');
        $location_id = $request->input('location_id');
        $search = trim((string) $request->input('search', ''));
        $preset = $request->input('preset', '');

        if ($preset === 'today') {
            $start_date = date('Y-m-d');
            $end_date = date('Y-m-d');
            $date_range = $start_date . ' ~ ' . $end_date;
        } elseif ($preset === 'yesterday') {
            $start_date = date('Y-m-d', strtotime('-1 day'));
            $end_date = $start_date;
            $date_range = $start_date . ' ~ ' . $end_date;
        } elseif ($preset === 'all') {
            $start_date = '2000-01-01';
            $end_date = date('Y-m-d');
            $date_range = '';
        } else {
            $parsed = $this->parseDateRange($request, date('Y-m-01'), date('Y-m-d'));
            $start_date = $parsed['start_date'];
            $end_date = $parsed['end_date'];
            $date_range = $parsed['date_range'];
        }

        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $start_date)) {
            $start_date = date('Y-m-01');
        }
        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $end_date)) {
            $end_date = date('Y-m-d');
        }

        $companies = DealershipCompany::forDropdown($business_id, true, true);
        $companies_only = DealershipCompany::forDropdown($business_id, false, false);
        $locations = BusinessLocation::forDropdown($business_id, true);
        $locations_only = BusinessLocation::forDropdown($business_id, false);

        // 1. All-time Free Goods given per variation (for authoritative Company Receivable balance)
        $all_time_q = DB::table('transaction_sell_lines as tsl')
            ->join('transactions as t', 'tsl.transaction_id', '=', 't.id')
            ->join('products as p', 'tsl.product_id', '=', 'p.id')
            ->join('variations as v', 'tsl.variation_id', '=', 'v.id')
            ->leftJoin('dealership_companies as dc', 'p.company_id', '=', 'dc.id')
            ->leftJoin('units as u', 'p.unit_id', '=', 'u.id')
            ->where('t.business_id', $business_id)
            ->where('t.type', 'sell')
            ->where('t.status', 'final')
            ->where('tsl.free_quantity', '>', 0);

        if (! empty($company_id)) {
            $all_time_q->where(function ($q) use ($company_id) {
                $q->where('p.company_id', $company_id)->orWhere('t.company_id', $company_id);
            });
        }
        if (! empty($location_id)) {
            $all_time_q->where('t.location_id', $location_id);
        }
        if ($search !== '') {
            $all_time_q->where(function ($q) use ($search) {
                $q->where('p.name', 'like', "%{$search}%")
                  ->orWhere('p.sku', 'like', "%{$search}%")
                  ->orWhere('v.sub_sku', 'like', "%{$search}%");
            });
        }

        $all_time_rows = $all_time_q->select([
            'tsl.product_id',
            'tsl.variation_id',
            'p.name as product_name',
            'p.sku',
            'p.company_id',
            'dc.name as company_name',
            'u.short_name as unit_name',
            DB::raw('COALESCE(NULLIF(v.dp, 0), v.default_purchase_price, 0) as unit_dp'),
            DB::raw('SUM(tsl.free_quantity) as all_time_free_qty'),
            DB::raw('SUM(GREATEST(0, tsl.quantity - COALESCE(tsl.quantity_returned, 0))) as all_time_sold_qty'),
        ])
        ->selectRaw('SUM(CASE WHEN DATE(t.transaction_date) BETWEEN ? AND ? THEN tsl.free_quantity ELSE 0 END) as period_free_qty', [$start_date, $end_date])
        ->selectRaw('SUM(CASE WHEN DATE(t.transaction_date) BETWEEN ? AND ? THEN GREATEST(0, tsl.quantity - COALESCE(tsl.quantity_returned, 0)) ELSE 0 END) as period_sold_qty', [$start_date, $end_date])
        ->selectRaw('COUNT(DISTINCT CASE WHEN DATE(t.transaction_date) BETWEEN ? AND ? THEN t.id END) as period_invoices', [$start_date, $end_date])
        ->groupBy('tsl.product_id', 'tsl.variation_id', 'p.name', 'p.sku', 'p.company_id', 'dc.name', 'u.short_name', 'v.dp', 'v.default_purchase_price')
        ->orderByDesc('period_free_qty')
        ->orderByDesc('all_time_free_qty')
        ->get();

        // 2. Total returned per variation from free_goods_settlements (both product returns and product-linked amount settlements)
        $returned_q = DB::table('free_goods_settlements')
            ->where('business_id', $business_id)
            ->whereNotNull('variation_id');
        if (! empty($location_id)) {
            $returned_q->where('location_id', $location_id);
        }
        $returned_by_var = $returned_q
            ->select([
                'variation_id',
                DB::raw('SUM(returned_quantity) as total_returned'),
            ])
            ->selectRaw('SUM(CASE WHEN settlement_date BETWEEN ? AND ? THEN returned_quantity ELSE 0 END) as period_returned', [$start_date, $end_date])
            ->groupBy('variation_id')
            ->get()
            ->keyBy('variation_id');

        // 2b. Total Cash / Amount reimbursements recorded (adds to Total Inventory Value)
        $amt_q = DB::table('free_goods_settlements')
            ->where('business_id', $business_id)
            ->where('settlement_type', 'amount');
        if (! empty($company_id)) {
            $amt_q->where('company_id', $company_id);
        }
        if (! empty($location_id)) {
            $amt_q->where('location_id', $location_id);
        }
        $total_amount_settled = floatval((clone $amt_q)->sum('settlement_amount') ?? 0);
        $period_amount_settled = floatval((clone $amt_q)->whereBetween('settlement_date', [$start_date, $end_date])->sum('settlement_amount') ?? 0);

        $product_summary = [];
        $kpis = [
            'period_free_qty' => 0,
            'period_free_value' => 0,
            'all_time_free_qty' => 0,
            'all_time_free_value' => 0,
            'total_returned_qty' => 0,
            'total_returned_value' => 0,
            'total_amount_settled' => $total_amount_settled,
            'period_amount_settled' => $period_amount_settled,
            'purchase_free_qty' => 0,
            'purchase_free_value' => 0,
            'pending_qty' => 0,
            'pending_value' => 0,
            'invoice_count' => 0,
        ];

        foreach ($all_time_rows as $r) {
            $ret_row = $returned_by_var->get($r->variation_id);
            $all_returned = floatval($ret_row->total_returned ?? 0);
            $period_returned = floatval($ret_row->period_returned ?? 0);
            $all_free = floatval($r->all_time_free_qty ?? 0);
            $period_free = floatval($r->period_free_qty ?? 0);
            $unit_dp = floatval($r->unit_dp ?? 0);
            $pending = max(0, $all_free - $all_returned);

            $product_summary[] = (object) [
                'product_id' => $r->product_id,
                'variation_id' => $r->variation_id,
                'product_name' => $r->product_name,
                'sku' => $r->sku,
                'company_id' => $r->company_id,
                'company_name' => $r->company_name ?? 'General / Unassigned',
                'unit_name' => $r->unit_name ?? 'Pcs',
                'unit_dp' => $unit_dp,
                'period_sold_qty' => floatval($r->period_sold_qty ?? 0),
                'period_free_qty' => $period_free,
                'period_free_value' => $period_free * $unit_dp,
                'all_time_free_qty' => $all_free,
                'total_returned_qty' => $all_returned,
                'period_returned_qty' => $period_returned,
                'pending_qty' => $pending,
                'pending_value' => $pending * $unit_dp,
                'period_invoices' => intval($r->period_invoices ?? 0),
            ];

            $kpis['period_free_qty'] += $period_free;
            $kpis['period_free_value'] += ($period_free * $unit_dp);
            $kpis['all_time_free_qty'] += $all_free;
            $kpis['all_time_free_value'] += ($all_free * $unit_dp);
            $kpis['total_returned_qty'] += $all_returned;
            $kpis['total_returned_value'] += ($all_returned * $unit_dp);
            $kpis['pending_qty'] += $pending;
            $kpis['pending_value'] += ($pending * $unit_dp);
        }

        // 3. Invoice-wise Free Goods Ledger (for selected date range)
        $inv_q = DB::table('transaction_sell_lines as tsl')
            ->join('transactions as t', 'tsl.transaction_id', '=', 't.id')
            ->join('products as p', 'tsl.product_id', '=', 'p.id')
            ->join('variations as v', 'tsl.variation_id', '=', 'v.id')
            ->leftJoin('contacts as c', 't.contact_id', '=', 'c.id')
            ->leftJoin('dealership_companies as dc', 'p.company_id', '=', 'dc.id')
            ->leftJoin('units as u', 'p.unit_id', '=', 'u.id')
            ->leftJoin('business_locations as bl', 't.location_id', '=', 'bl.id')
            ->where('t.business_id', $business_id)
            ->where('t.type', 'sell')
            ->where('t.status', 'final')
            ->where('tsl.free_quantity', '>', 0)
            ->whereDate('t.transaction_date', '>=', $start_date)
            ->whereDate('t.transaction_date', '<=', $end_date);

        if (! empty($company_id)) {
            $inv_q->where(function ($q) use ($company_id) {
                $q->where('p.company_id', $company_id)->orWhere('t.company_id', $company_id);
            });
        }
        if (! empty($location_id)) {
            $inv_q->where('t.location_id', $location_id);
        }
        if ($search !== '') {
            $inv_q->where(function ($q) use ($search) {
                $q->where('p.name', 'like', "%{$search}%")
                  ->orWhere('p.sku', 'like', "%{$search}%")
                  ->orWhere('t.invoice_no', 'like', "%{$search}%")
                  ->orWhere('c.name', 'like', "%{$search}%");
            });
        }

        $invoice_lines = $inv_q->select([
            't.id as transaction_id',
            't.invoice_no',
            't.transaction_date',
            'c.name as dsr_name',
            'c.mobile as dsr_mobile',
            'bl.name as location_name',
            'dc.name as company_name',
            'p.name as product_name',
            'p.sku',
            'u.short_name as unit_name',
            DB::raw('GREATEST(0, tsl.quantity - COALESCE(tsl.quantity_returned, 0)) as sold_qty'),
            'tsl.free_quantity as free_qty',
            DB::raw('COALESCE(NULLIF(v.dp, 0), v.default_purchase_price, 0) as unit_dp'),
        ])
        ->orderByDesc('t.transaction_date')
        ->orderByDesc('t.id')
        ->limit(500)
        ->get();

        $kpis['invoice_count'] = $invoice_lines->pluck('transaction_id')->unique()->count();

        // 4. Company Return / Amount Settlement History
        $settle_q = FreeGoodsSettlement::with(['company', 'product.unit', 'location', 'createdByUser'])
            ->where('business_id', $business_id);
        if (! empty($company_id)) {
            $settle_q->where('company_id', $company_id);
        }
        if (! empty($location_id)) {
            $settle_q->where('location_id', $location_id);
        }
        $settlements = $settle_q->orderByDesc('settlement_date')->orderByDesc('id')->limit(200)->get();

        // 5. Purchase Free / Bonus Goods Received from Company (purchase_lines.free_quantity > 0)
        $pf_q = DB::table('purchase_lines as pl')
            ->join('transactions as t', 'pl.transaction_id', '=', 't.id')
            ->join('products as p', 'pl.product_id', '=', 'p.id')
            ->join('variations as v', 'pl.variation_id', '=', 'v.id')
            ->leftJoin('contacts as sup', 't.contact_id', '=', 'sup.id')
            ->leftJoin('dealership_companies as dc', 'p.company_id', '=', 'dc.id')
            ->leftJoin('units as u', 'p.unit_id', '=', 'u.id')
            ->leftJoin('business_locations as bl', 't.location_id', '=', 'bl.id')
            ->where('t.business_id', $business_id)
            ->where('t.type', 'purchase')
            ->where('t.status', 'received')
            ->where('pl.free_quantity', '>', 0)
            ->whereDate('t.transaction_date', '>=', $start_date)
            ->whereDate('t.transaction_date', '<=', $end_date);

        if (! empty($company_id)) {
            $pf_q->where(function ($q) use ($company_id) {
                $q->where('p.company_id', $company_id)->orWhere('t.company_id', $company_id);
            });
        }
        if (! empty($location_id)) {
            $pf_q->where('t.location_id', $location_id);
        }
        if ($search !== '') {
            $pf_q->where(function ($q) use ($search) {
                $q->where('p.name', 'like', "%{$search}%")
                  ->orWhere('p.sku', 'like', "%{$search}%")
                  ->orWhere('t.ref_no', 'like', "%{$search}%")
                  ->orWhere('sup.name', 'like', "%{$search}%");
            });
        }

        $purchase_free_lines = $pf_q->select([
            't.id as transaction_id',
            't.ref_no',
            't.transaction_date',
            'sup.name as supplier_name',
            'bl.name as location_name',
            'dc.name as company_name',
            'p.name as product_name',
            'p.sku',
            'u.short_name as unit_name',
            'pl.quantity as billed_qty',
            'pl.free_quantity as free_qty',
            DB::raw('COALESCE(NULLIF(pl.purchase_price_inc_tax, 0), NULLIF(v.dp, 0), v.default_purchase_price, 0) as unit_dp'),
        ])
        ->orderByDesc('t.transaction_date')
        ->orderByDesc('t.id')
        ->limit(500)
        ->get();

        foreach ($purchase_free_lines as $pfl) {
            $kpis['purchase_free_qty'] += floatval($pfl->free_qty);
            $kpis['purchase_free_value'] += (floatval($pfl->free_qty) * floatval($pfl->unit_dp));
        }

        return view('dealership.reports.free_goods', compact(
            'companies',
            'companies_only',
            'locations',
            'locations_only',
            'company_id',
            'location_id',
            'search',
            'preset',
            'start_date',
            'end_date',
            'date_range',
            'product_summary',
            'invoice_lines',
            'settlements',
            'purchase_free_lines',
            'kpis'
        ));
    }

    /**
     * Record Free Goods Replacement / Return received from Company:
     * - settlement_type = 'product': adds physical returned quantity back into warehouse stock
     * - settlement_type = 'amount': records Company Cash / Amount reimbursement added to Total Inventory Value (Capital)
     */
    public function storeFreeGoodsReturn(Request $request)
    {
        if (! auth()->user()->can('sell.create') && ! auth()->user()->can('purchase.create') && ! auth()->user()->can('purchase.update') && ! auth()->user()->can('superadmin')) {
            abort(403, 'Unauthorized action.');
        }

        $business_id = request()->session()->get('user.business_id');
        if (empty($business_id)) {
            abort(403, 'Unauthorized action.');
        }
        $user_id = auth()->id();
        $settlement_type = $request->input('settlement_type', 'product') === 'amount' ? 'amount' : 'product';

        if ($settlement_type === 'amount') {
            $request->validate([
                'location_id' => 'required|integer',
                'settlement_amount' => 'required|numeric|min:0.01',
                'settlement_date' => 'required|date',
                'returned_quantity' => 'nullable|numeric|min:0',
            ]);
        } else {
            $request->validate([
                'product_id' => 'required|integer',
                'variation_id' => 'required|integer',
                'location_id' => 'required|integer',
                'returned_quantity' => 'required|numeric|min:0.0001',
                'settlement_date' => 'required|date',
            ]);
        }

        try {
            $location = BusinessLocation::where('business_id', $business_id)->findOrFail($request->input('location_id'));
            $settlement_date = $request->input('settlement_date');
            $reference_no = trim((string) $request->input('reference_no', ''));
            $notes = trim((string) $request->input('notes', ''));

            if ($settlement_type === 'amount') {
                $settlement_amount = round((float) $request->input('settlement_amount'), 4);
                $returned_qty = round(max(0.0, (float) $request->input('returned_quantity', 0)), 4);
                $product = null;
                $variation = null;
                $unit_dp = 0.0;
                $company_id = $request->input('company_id') ?: null;

                if ($request->filled('product_id') && $request->filled('variation_id')) {
                    $product = Product::where('business_id', $business_id)->find($request->input('product_id'));
                    if ($product) {
                        $variation = Variation::where('product_id', $product->id)->find($request->input('variation_id'));
                        if (empty($company_id)) {
                            $company_id = $product->company_id;
                        }
                        if ($variation) {
                            $unit_dp = (! empty($variation->dp) && $variation->dp > 0)
                                ? (float) $variation->dp
                                : (float) ($variation->default_purchase_price ?? 0);

                            if ($returned_qty > 0) {
                                $total_free_given = floatval(DB::table('transaction_sell_lines as tsl')
                                    ->join('transactions as t', 'tsl.transaction_id', '=', 't.id')
                                    ->where('t.business_id', $business_id)
                                    ->where('t.type', 'sell')
                                    ->where('t.status', 'final')
                                    ->where('tsl.variation_id', $variation->id)
                                    ->sum('tsl.free_quantity') ?? 0);

                                $total_already_returned = floatval(FreeGoodsSettlement::where('business_id', $business_id)
                                    ->where('variation_id', $variation->id)
                                    ->sum('returned_quantity') ?? 0);

                                $pending_qty = max(0, $total_free_given - $total_already_returned);
                                if ($returned_qty > $pending_qty + 0.0001) {
                                    return response()->json([
                                        'success' => false,
                                        'msg' => 'Settled quantity (' . number_format($returned_qty, 2) . ') cannot exceed pending balance (' . number_format($pending_qty, 2) . ').'
                                    ], 422);
                                }
                            }
                        }
                    }
                }

                $ref = $reference_no !== '' ? $reference_no : ('FGA-' . date('YmdHis'));

                $settlement = FreeGoodsSettlement::create([
                    'business_id' => $business_id,
                    'location_id' => $location->id,
                    'company_id' => $company_id ?: null,
                    'settlement_type' => 'amount',
                    'product_id' => $product ? $product->id : null,
                    'variation_id' => $variation ? $variation->id : null,
                    'returned_quantity' => $returned_qty,
                    'unit_dp' => $unit_dp,
                    'total_value' => $settlement_amount,
                    'settlement_amount' => $settlement_amount,
                    'settlement_date' => $settlement_date,
                    'reference_no' => $ref,
                    'stock_transaction_id' => null,
                    'notes' => $notes !== '' ? $notes : null,
                    'created_by' => $user_id,
                ]);

                return response()->json([
                    'success' => true,
                    'msg' => 'Recorded Free Goods Amount reimbursement of ৳ ' . number_format($settlement_amount, 2) . ' — added to Total Inventory Value.',
                    'settlement_id' => $settlement->id,
                ]);
            }

            // Product Replacement Return (adds physical stock back to warehouse)
            $product = Product::where('business_id', $business_id)->findOrFail($request->input('product_id'));
            $variation = Variation::where('product_id', $product->id)->findOrFail($request->input('variation_id'));

            $returned_qty = round((float) $request->input('returned_quantity'), 4);
            $company_id = $request->input('company_id') ?: $product->company_id;

            // Verify against pending claimable balance for this variation
            $total_free_given = floatval(DB::table('transaction_sell_lines as tsl')
                ->join('transactions as t', 'tsl.transaction_id', '=', 't.id')
                ->where('t.business_id', $business_id)
                ->where('t.type', 'sell')
                ->where('t.status', 'final')
                ->where('tsl.variation_id', $variation->id)
                ->sum('tsl.free_quantity') ?? 0);

            $total_already_returned = floatval(FreeGoodsSettlement::where('business_id', $business_id)
                ->where('variation_id', $variation->id)
                ->sum('returned_quantity') ?? 0);

            $pending_qty = max(0, $total_free_given - $total_already_returned);

            if ($returned_qty > $pending_qty + 0.0001) {
                return response()->json([
                    'success' => false,
                    'msg' => 'Return quantity (' . number_format($returned_qty, 2) . ') cannot exceed pending Company Free Goods balance (' . number_format($pending_qty, 2) . ').'
                ], 422);
            }

            $unit_dp = (! empty($variation->dp) && $variation->dp > 0)
                ? (float) $variation->dp
                : (float) ($variation->default_purchase_price ?? 0);
            $total_value = round($returned_qty * $unit_dp, 4);

            DB::beginTransaction();

            // 1. Create opening_stock (sub_type = free_goods_return) transaction so FIFO lots & Stock Value (PP) restore cleanly without inflating Purchases or Supplier Due
            $ref = $reference_no !== '' ? $reference_no : ('FGR-' . date('YmdHis'));
            $stock_tx = Transaction::create([
                'business_id' => $business_id,
                'location_id' => $location->id,
                'type' => 'opening_stock',
                'sub_type' => 'free_goods_return',
                'status' => 'received',
                'payment_status' => 'paid',
                'company_id' => $company_id ?: null,
                'ref_no' => $ref,
                'transaction_date' => $settlement_date . ' ' . date('H:i:s'),
                'total_before_tax' => 0,
                'final_total' => 0,
                'additional_notes' => 'Company Free Goods Replacement Return' . ($notes !== '' ? (' - ' . $notes) : ''),
                'created_by' => $user_id,
            ]);

            PurchaseLine::create([
                'transaction_id' => $stock_tx->id,
                'product_id' => $product->id,
                'variation_id' => $variation->id,
                'quantity' => $returned_qty,
                'pp_without_discount' => $unit_dp,
                'discount_percent' => 0,
                'purchase_price' => $unit_dp,
                'purchase_price_inc_tax' => $unit_dp,
                'item_tax' => 0,
                'quantity_sold' => 0,
                'quantity_adjusted' => 0,
                'quantity_returned' => 0,
            ]);

            // 2. Increase live warehouse stock in variation_location_details
            if ($product->enable_stock == 1) {
                $this->productUtil->updateProductQuantity(
                    $location->id,
                    $product->id,
                    $variation->id,
                    $returned_qty,
                    0,
                    null,
                    false
                );
            }

            // 3. Record settlement entry
            $settlement = FreeGoodsSettlement::create([
                'business_id' => $business_id,
                'location_id' => $location->id,
                'company_id' => $company_id ?: null,
                'settlement_type' => 'product',
                'product_id' => $product->id,
                'variation_id' => $variation->id,
                'returned_quantity' => $returned_qty,
                'unit_dp' => $unit_dp,
                'total_value' => $total_value,
                'settlement_amount' => 0,
                'settlement_date' => $settlement_date,
                'reference_no' => $ref,
                'stock_transaction_id' => $stock_tx->id,
                'notes' => $notes !== '' ? $notes : null,
                'created_by' => $user_id,
            ]);

            DB::commit();

            return response()->json([
                'success' => true,
                'msg' => 'Received ' . number_format($returned_qty, 2) . ' ' . ($product->unit->short_name ?? 'Pcs') . ' of ' . $product->name . ' from Company and added back to warehouse stock.',
                'settlement_id' => $settlement->id,
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            \Log::emergency('FreeGoodsReturn Error: ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());
            return response()->json([
                'success' => false,
                'msg' => __('messages.something_went_wrong')
            ], 500);
        }
    }

    /**
     * Reverse / delete a mistakenly recorded Free Goods Return settlement and revert its stock-in.
     */
    public function destroyFreeGoodsReturn($id)
    {
        if (! auth()->user()->can('sell.create') && ! auth()->user()->can('purchase.create') && ! auth()->user()->can('purchase.update') && ! auth()->user()->can('superadmin')) {
            abort(403, 'Unauthorized action.');
        }

        $business_id = request()->session()->get('user.business_id');
        if (empty($business_id)) {
            abort(403, 'Unauthorized action.');
        }

        try {
            DB::beginTransaction();

            $settlement = FreeGoodsSettlement::where('business_id', $business_id)->lockForUpdate()->findOrFail($id);

            if (! empty($settlement->stock_transaction_id)) {
                $pl = PurchaseLine::where('transaction_id', $settlement->stock_transaction_id)->first();
                if ($pl && ((float) $pl->quantity_sold > 0 || (float) $pl->quantity_adjusted > 0 || (float) $pl->quantity_returned > 0)) {
                    DB::rollBack();
                    return response()->json([
                        'success' => false,
                        'msg' => 'Cannot delete this return because part of the restocked batch has already been sold.'
                    ], 422);
                }

                $product = Product::find($settlement->product_id);
                if ($product && $product->enable_stock == 1) {
                    $this->productUtil->decreaseProductQuantity(
                        $settlement->product_id,
                        $settlement->variation_id,
                        $settlement->location_id,
                        (float) $settlement->returned_quantity
                    );
                }

                PurchaseLine::where('transaction_id', $settlement->stock_transaction_id)->delete();
                Transaction::where('id', $settlement->stock_transaction_id)->delete();
            }

            $is_amount = ($settlement->settlement_type === 'amount');
            $settlement->delete();

            DB::commit();

            return response()->json([
                'success' => true,
                'msg' => $is_amount
                    ? 'Free goods amount entry reversed and Total Inventory Value updated.'
                    : 'Free goods return entry reversed and stock adjusted.'
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            \Log::emergency('FreeGoodsReturn Delete Error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'msg' => __('messages.something_went_wrong')
            ], 500);
        }
    }

    /**
     * SR / Market Additional Income (Over-Collection) Accounting Report
     */
    public function reportAdditionalIncome(Request $request)
    {
        if (! auth()->user()->can('sell.view') && ! auth()->user()->can('profit_loss_report.view') && ! auth()->user()->can('account.access') && ! auth()->user()->can('superadmin')) {
            abort(403, 'Unauthorized action.');
        }

        $business_id = request()->session()->get('user.business_id');
        if (empty($business_id)) {
            abort(403, 'Unauthorized action.');
        }
        $contact_id = $request->input('contact_id');
        $location_id = $request->input('location_id');
        $search = trim((string) $request->input('search', ''));
        $preset = $request->input('preset', '');

        if ($preset === 'today') {
            $start_date = date('Y-m-d');
            $end_date = date('Y-m-d');
            $date_range = $start_date . ' ~ ' . $end_date;
        } elseif ($preset === 'yesterday') {
            $start_date = date('Y-m-d', strtotime('-1 day'));
            $end_date = $start_date;
            $date_range = $start_date . ' ~ ' . $end_date;
        } elseif ($preset === 'all') {
            $start_date = '2000-01-01';
            $end_date = date('Y-m-d');
            $date_range = '';
        } else {
            $parsed = $this->parseDateRange($request, date('Y-m-01'), date('Y-m-d'));
            $start_date = $parsed['start_date'];
            $end_date = $parsed['end_date'];
            $date_range = $parsed['date_range'];
        }

        $customers = Contact::customersDropdown($business_id, false);
        $locations = BusinessLocation::forDropdown($business_id, true);

        $base_q = DB::table('transactions as t')
            ->leftJoin('contacts as c', 't.contact_id', '=', 'c.id')
            ->leftJoin('business_locations as bl', 't.location_id', '=', 'bl.id')
            ->leftJoin('users as u', 't.created_by', '=', 'u.id')
            ->where('t.business_id', $business_id)
            ->where('t.type', 'sell')
            ->where('t.status', 'final')
            ->where('t.additional_income_amount', '>', 0);

        if (! empty($contact_id)) {
            $base_q->where('t.contact_id', $contact_id);
        }
        if (! empty($location_id)) {
            $base_q->where('t.location_id', $location_id);
        }
        if ($search !== '') {
            $base_q->where(function ($q) use ($search) {
                $q->where('t.invoice_no', 'like', "%{$search}%")
                  ->orWhere('c.name', 'like', "%{$search}%")
                  ->orWhere('c.mobile', 'like', "%{$search}%")
                  ->orWhere('t.additional_income_note', 'like', "%{$search}%");
            });
        }

        // All-time & today KPIs (respecting location/contact filter)
        $all_time_total = floatval((clone $base_q)->sum('t.additional_income_amount') ?? 0);
        $today_total = floatval((clone $base_q)->whereDate('t.transaction_date', date('Y-m-d'))->sum('t.additional_income_amount') ?? 0);

        // Period filtered query
        $period_q = (clone $base_q)
            ->whereDate('t.transaction_date', '>=', $start_date)
            ->whereDate('t.transaction_date', '<=', $end_date);

        // 1. Invoice-wise chronological ledger
        $invoices = (clone $period_q)
            ->select([
                't.id',
                't.invoice_no',
                't.transaction_date',
                't.contact_id',
                'c.name as dsr_name',
                'c.mobile as dsr_mobile',
                'bl.name as location_name',
                't.final_total',
                't.additional_income_amount',
                't.additional_income_note',
                't.payment_status',
                DB::raw("TRIM(CONCAT(COALESCE(u.first_name, ''), ' ', COALESCE(u.last_name, ''))) as created_by_name"),
                DB::raw('(SELECT COALESCE(SUM(IF(tp.is_return = 1, -1 * tp.amount, tp.amount)), 0) FROM transaction_payments tp WHERE tp.transaction_id = t.id) as total_paid'),
            ])
            ->orderByDesc('t.transaction_date')
            ->orderByDesc('t.id')
            ->limit(500)
            ->get();

        // 2. SR / DSR-wise Summary
        $sr_summary = (clone $period_q)
            ->select([
                't.contact_id',
                'c.name as dsr_name',
                'c.mobile as dsr_mobile',
                DB::raw('COUNT(t.id) as invoice_count'),
                DB::raw('SUM(GREATEST(0, t.final_total - COALESCE(t.additional_income_amount, 0))) as total_base_invoice'),
                DB::raw('SUM(COALESCE(t.additional_income_amount, 0)) as total_additional_income'),
                DB::raw('SUM(t.final_total) as total_final_invoice'),
                DB::raw('MAX(t.transaction_date) as last_date'),
            ])
            ->groupBy('t.contact_id', 'c.name', 'c.mobile')
            ->orderByDesc('total_additional_income')
            ->get();

        $period_total = floatval($invoices->sum('additional_income_amount'));
        $period_count = $invoices->count();
        $top_sr = $sr_summary->first();

        $kpis = [
            'today_total' => $today_total,
            'period_total' => $period_total,
            'period_count' => $period_count,
            'all_time_total' => $all_time_total,
            'top_sr_name' => $top_sr ? ($top_sr->dsr_name ?? 'N/A') : '—',
            'top_sr_amount' => $top_sr ? floatval($top_sr->total_additional_income) : 0,
        ];

        return view('dealership.reports.additional_income', compact(
            'customers',
            'locations',
            'contact_id',
            'location_id',
            'search',
            'preset',
            'start_date',
            'end_date',
            'date_range',
            'invoices',
            'sr_summary',
            'kpis'
        ));
    }
}
