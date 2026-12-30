<?php

namespace App\Http\Controllers;

use App\BusinessLocation;
use App\DamageReason;
use App\Product;
use App\ProductDamage;
use App\Services\ProductDamageService;
use App\Transaction;
use App\TransactionSellLine;
use App\Utils\ModuleUtil;
use App\Utils\ProductUtil;
use App\Utils\TransactionUtil;
use App\Http\Requests\StoreProductDamageRequest;
use App\Http\Requests\UpdateProductDamageRequest;
use App\Http\Requests\ApproveDamageRequest;
use Illuminate\Http\Request;
use Yajra\DataTables\Facades\DataTables;

class ProductDamageController extends Controller
{
    protected $productDamageService;
    protected $productUtil;
    protected $transactionUtil;
    protected $moduleUtil;

    public function __construct(
        ProductDamageService $productDamageService,
        ProductUtil $productUtil,
        TransactionUtil $transactionUtil,
        ModuleUtil $moduleUtil
    ) {
        $this->productDamageService = $productDamageService;
        $this->productUtil = $productUtil;
        $this->transactionUtil = $transactionUtil;
        $this->moduleUtil = $moduleUtil;
    }

    /**
     * Display a listing of product damages
     */
    public function index()
    {
        $user = auth()->user();
        if (!$user instanceof \App\User || !$user->can('product_damage.view')) {
            abort(403, 'Unauthorized action.');
        }

        $business_id = request()->session()->get('user.business_id');

        if (request()->ajax()) {
            $damages = ProductDamage::with(['product', 'variation', 'location', 'reason', 'created_by_user', 'approved_by_user'])
                ->where('business_id', $business_id)
                ->select([
                    'product_damages.id',
                    'product_damages.damage_no',
                    'product_damages.created_at',
                    'product_damages.product_id',
                    'product_damages.variation_id',
                    'product_damages.location_id',
                    'product_damages.quantity',
                    'product_damages.total_cost',
                    'product_damages.reason_id',
                    'product_damages.status',
                    'product_damages.source_type',
                    'product_damages.created_by',
                    'product_damages.approved_by',
                ]);

            $permitted_locations = $user->permitted_locations();
            if ($permitted_locations != 'all') {
                $damages->whereIn('product_damages.location_id', $permitted_locations);
            }

            // Filter by status if provided
            if (request()->has('status') && !empty(request()->get('status'))) {
                $damages->where('product_damages.status', request()->get('status'));
            }

            return DataTables::of($damages)
                ->addColumn('product_name', function ($row) {
                    return $row->product->name ?? '-';
                })
                ->addColumn('variation_name', function ($row) {
                    return $row->variation->name ?? '-';
                })
                ->addColumn('location_name', function ($row) {
                    return $row->location->name ?? '-';
                })
                ->addColumn('reason_name', function ($row) {
                    return $row->reason->name ?? ($row->custom_reason ?? '-');
                })
                ->addColumn('status_badge', function ($row) {
                    $colors = [
                        'pending' => 'warning',
                        'approved' => 'success',
                        'rejected' => 'danger',
                    ];
                    $color = $colors[$row->status] ?? 'secondary';
                    return '<span class="label label-' . $color . '">' . ucfirst($row->status) . '</span>';
                })
                ->addColumn('created_by_user_name', function ($row) {
                    return $row->created_by_user->full_name ?? '-';
                })
                ->addColumn('action', function ($row) {
                    return view('product_damage.partials.actions', ['damage' => $row]);
                })
                ->rawColumns(['status_badge', 'action'])
                ->make(true);
        }

        return view('product_damage.index');
    }

    /**
     * Show create damage form
     */
    public function create()
    {
        $user = auth()->user();
        if (!$user instanceof \App\User || !$user->can('product_damage.create')) {
            abort(403, 'Unauthorized action.');
        }

        $business_id = request()->session()->get('user.business_id');
        $locations = BusinessLocation::where('business_id', $business_id)->get();
        $reasons = DamageReason::where('status', 'active')->get();

        return view('product_damage.create', compact('locations', 'reasons'));
    }

    /**
     * Store a new product damage
     */
    public function store(StoreProductDamageRequest $request)
    {
        try {
            $business_id = $request->session()->get('user.business_id');

            $damage = $this->productDamageService->createDamage([
                'business_id' => $business_id,
                'location_id' => $request->location_id,
                'invoice_id' => $request->invoice_id,
                'sell_line_id' => $request->sell_line_id,
                'product_id' => $request->product_id,
                'variation_id' => $request->variation_id,
                'quantity' => $request->quantity,
                'reason_id' => $request->reason_id,
                'custom_reason' => $request->custom_reason,
                'remarks' => $request->remarks,
                'source_type' => $request->source_type,
                'created_by' => auth()->id(),
            ]);

            return redirect()
                ->route('product-damage.show', $damage->id)
                ->with('success', 'Product damage recorded successfully!');
        } catch (\Exception $e) {
            return redirect()
                ->back()
                ->withInput()
                ->with('error', $e->getMessage());
        }
    }

    /**
     * Show product damage details
     */
    public function show(ProductDamage $damage)
    {
        $user = auth()->user();
        if (!$user instanceof \App\User || !$user->can('product_damage.view')) {
            abort(403, 'Unauthorized action.');
        }

        $this->authorize('view', $damage);

        return view('product_damage.show', compact('damage'));
    }

    /**
     * Show edit form
     */
    public function edit(ProductDamage $damage)
    {
        $user = auth()->user();
        if (!$user instanceof \App\User || !$user->can('product_damage.edit')) {
            abort(403, 'Unauthorized action.');
        }

        $this->authorize('update', $damage);

        $locations = BusinessLocation::where('business_id', $damage->business_id)->get();
        $reasons = DamageReason::where('status', 'active')->get();

        return view('product_damage.edit', compact('damage', 'locations', 'reasons'));
    }

    /**
     * Update product damage
     */
    public function update(UpdateProductDamageRequest $request, ProductDamage $damage)
    {
        try {
            $this->authorize('update', $damage);

            $updated_damage = $this->productDamageService->updateDamage($damage, [
                'quantity' => $request->quantity,
                'reason_id' => $request->reason_id,
                'custom_reason' => $request->custom_reason,
                'remarks' => $request->remarks,
                'status' => $request->status ?? $damage->status,
            ]);

            return redirect()
                ->route('product-damage.show', $updated_damage->id)
                ->with('success', 'Product damage updated successfully!');
        } catch (\Exception $e) {
            return redirect()
                ->back()
                ->withInput()
                ->with('error', $e->getMessage());
        }
    }

    /**
     * Approve damage
     */
    public function approve(ApproveDamageRequest $request, ProductDamage $damage)
    {
        try {
            $user = auth()->user();
            if (!$user instanceof \App\User || !$user->can('product_damage.approve')) {
                abort(403, 'Unauthorized action.');
            }

            $this->productDamageService->approveDamage($damage);

            return redirect()
                ->back()
                ->with('success', 'Product damage approved successfully!');
        } catch (\Exception $e) {
            return redirect()
                ->back()
                ->with('error', $e->getMessage());
        }
    }

    /**
     * Reject damage
     */
    public function reject(Request $request, ProductDamage $damage)
    {
        try {
            $user = auth()->user();
            if (!$user instanceof \App\User || !$user->can('product_damage.approve')) {
                abort(403, 'Unauthorized action.');
            }

            $this->productDamageService->rejectDamage($damage);

            return redirect()
                ->back()
                ->with('success', 'Product damage rejected successfully!');
        } catch (\Exception $e) {
            return redirect()
                ->back()
                ->with('error', $e->getMessage());
        }
    }

    /**
     * Delete product damage
     */
    public function destroy(ProductDamage $damage)
    {
        $user = auth()->user();
        if (!$user instanceof \App\User || !$user->can('product_damage.delete')) {
            abort(403, 'Unauthorized action.');
        }

        try {
            $this->authorize('delete', $damage);

            $this->productDamageService->deleteDamage($damage);

            return redirect()
                ->route('product-damage.index')
                ->with('success', 'Product damage deleted successfully!');
        } catch (\Exception $e) {
            return redirect()
                ->back()
                ->with('error', $e->getMessage());
        }
    }

    /**
     * Get products for autocomplete
     */
    public function getProducts(Request $request)
    {
        $search = $request->get('search');
        $business_id = $request->session()->get('user.business_id');

        $products = Product::where('business_id', $business_id)
            ->where(function ($query) use ($search) {
                $query->where('name', 'like', '%' . $search . '%')
                    ->orWhere('sku', 'like', '%' . $search . '%');
            })
            ->select(['id', 'name', 'sku'])
            ->limit(10)
            ->get();

        return response()->json($products->map(function ($product) {
            return [
                'id' => $product->id,
                'text' => $product->name . ' (' . $product->sku . ')',
            ];
        }));
    }

    /**
     * Get invoices for a product
     */
    public function getInvoicesForProduct(Request $request)
    {
        $product_id = $request->get('product_id');
        $business_id = $request->session()->get('user.business_id');

        $invoices = Transaction::with('sell_lines', 'contact')
            ->where('business_id', $business_id)
            ->where('type', 'sell')
            ->where('status', 'final')
            ->whereHas('sell_lines', function ($query) use ($product_id) {
                $query->where('product_id', $product_id);
            })
            ->select(['id', 'invoice_no', 'contact_id'])
            ->limit(10)
            ->get();

        return response()->json($invoices->map(function ($invoice) {
            return [
                'id' => $invoice->id,
                'text' => $invoice->invoice_no . ' - ' . ($invoice->contact->name ?? 'N/A'),
            ];
        }));
    }

    /**
     * Get sell lines for a product in an invoice
     */
    public function getSellLines(Request $request)
    {
        $invoice_id = $request->get('invoice_id');
        $product_id = $request->get('product_id');

        $sell_lines = TransactionSellLine::where('transaction_id', $invoice_id)
            ->where('product_id', $product_id)
            ->select([
                'id',
                'product_id',
                'variation_id',
                'quantity',
                'quantity_returned',
                'quantity_damaged',
                'unit_price',
            ])
            ->with('product', 'variations')
            ->get();

        return response()->json([
            'success' => true,
            'data' => $sell_lines,
        ]);
    }
}
