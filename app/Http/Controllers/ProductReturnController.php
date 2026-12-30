<?php

namespace App\Http\Controllers;

use App\BusinessLocation;
use App\ProductReturn;
use App\Services\ProductReturnService;
use App\Transaction;
use App\Utils\ModuleUtil;
use App\Utils\ProductUtil;
use App\Utils\TransactionUtil;
use App\Http\Requests\StoreProductReturnRequest;
use App\Http\Requests\UpdateProductReturnRequest;
use Illuminate\Http\Request;
use Yajra\DataTables\Facades\DataTables;

class ProductReturnController extends Controller
{
    protected $productReturnService;
    protected $productUtil;
    protected $transactionUtil;
    protected $moduleUtil;

    public function __construct(
        ProductReturnService $productReturnService,
        ProductUtil $productUtil,
        TransactionUtil $transactionUtil,
        ModuleUtil $moduleUtil
    ) {
        $this->productReturnService = $productReturnService;
        $this->productUtil = $productUtil;
        $this->transactionUtil = $transactionUtil;
        $this->moduleUtil = $moduleUtil;
    }

    /**
     * Display a listing of product returns
     */
    public function index()
    {
        $user = auth()->user();
        if (!$user instanceof \App\User || !$user->can('product_return.view')) {
            abort(403, 'Unauthorized action.');
        }

        $business_id = request()->session()->get('user.business_id');

        if (request()->ajax()) {
            $returns = ProductReturn::with(['product', 'variation', 'location', 'invoice', 'created_by_user'])
                ->where('business_id', $business_id)
                ->select([
                    'product_returns.id',
                    'product_returns.return_no',
                    'product_returns.created_at',
                    'product_returns.product_id',
                    'product_returns.variation_id',
                    'product_returns.location_id',
                    'product_returns.invoice_id',
                    'product_returns.quantity',
                    'product_returns.total_cost',
                    'product_returns.created_by',
                ]);

            $permitted_locations = $user->permitted_locations();
            if ($permitted_locations != 'all') {
                $returns->whereIn('product_returns.location_id', $permitted_locations);
            }

            return DataTables::of($returns)
                ->addColumn('product_name', function ($row) {
                    return $row->product->name ?? '-';
                })
                ->addColumn('variation_name', function ($row) {
                    return $row->variation->name ?? '-';
                })
                ->addColumn('location_name', function ($row) {
                    return $row->location->name ?? '-';
                })
                ->addColumn('invoice_no', function ($row) {
                    return $row->invoice->invoice_no ?? '-';
                })
                ->addColumn('created_by_user_name', function ($row) {
                    return $row->created_by_user->full_name ?? '-';
                })
                ->addColumn('action', function ($row) {
                    return view('product_return.partials.actions', ['return' => $row]);
                })
                ->rawColumns(['action'])
                ->make(true);
        }

        return view('product_return.index');
    }

    /**
     * Show create return form
     */
    public function create()
    {
        $user = auth()->user();
        if (!$user instanceof \App\User || !$user->can('product_return.create')) {
            abort(403, 'Unauthorized action.');
        }

        $business_id = request()->session()->get('user.business_id');
        $locations = BusinessLocation::where('business_id', $business_id)->get();

        return view('product_return.create', compact('locations'));
    }

    /**
     * Store a new product return
     */
    public function store(StoreProductReturnRequest $request)
    {
        try {
            $business_id = $request->session()->get('user.business_id');
            $location_id = $request->session()->get('user.default_location');

            $return = $this->productReturnService->createReturn([
                'business_id' => $business_id,
                'location_id' => $location_id,
                'invoice_id' => $request->invoice_id,
                'sell_line_id' => $request->sell_line_id,
                'quantity' => $request->quantity,
                'remarks' => $request->remarks,
                'created_by' => auth()->id(),
            ]);

            return redirect()
                ->route('product-return.show', $return->id)
                ->with('success', 'Product return created successfully!');
        } catch (\Exception $e) {
            return redirect()
                ->back()
                ->withInput()
                ->with('error', $e->getMessage());
        }
    }

    /**
     * Show product return details
     */
    public function show(ProductReturn $return)
    {
        $user = auth()->user();
        if (!$user instanceof \App\User || !$user->can('product_return.view')) {
            abort(403, 'Unauthorized action.');
        }

        $this->authorize('view', $return);

        return view('product_return.show', compact('return'));
    }

    /**
     * Show edit form
     */
    public function edit(ProductReturn $return)
    {
        $user = auth()->user();
        if (!$user instanceof \App\User || !$user->can('product_return.edit')) {
            abort(403, 'Unauthorized action.');
        }

        $this->authorize('update', $return);

        $locations = BusinessLocation::where('business_id', $return->business_id)->get();

        return view('product_return.edit', compact('return', 'locations'));
    }

    /**
     * Update product return
     */
    public function update(UpdateProductReturnRequest $request, ProductReturn $return)
    {
        try {
            $this->authorize('update', $return);

            $updated_return = $this->productReturnService->updateReturn($return, [
                'quantity' => $request->quantity,
                'remarks' => $request->remarks,
            ]);

            return redirect()
                ->route('product-return.show', $updated_return->id)
                ->with('success', 'Product return updated successfully!');
        } catch (\Exception $e) {
            return redirect()
                ->back()
                ->withInput()
                ->with('error', $e->getMessage());
        }
    }

    /**
     * Delete product return
     */
    public function destroy(ProductReturn $return)
    {
        $user = auth()->user();
        if (!$user instanceof \App\User || !$user->can('product_return.delete')) {
            abort(403, 'Unauthorized action.');
        }

        try {
            $this->authorize('delete', $return);

            $this->productReturnService->deleteReturn($return);

            return redirect()
                ->route('product-return.index')
                ->with('success', 'Product return deleted successfully!');
        } catch (\Exception $e) {
            return redirect()
                ->back()
                ->with('error', $e->getMessage());
        }
    }

    /**
     * Get sales for autocomplete
     */
    public function getSales(Request $request)
    {
        $search = $request->get('search');
        $business_id = $request->session()->get('user.business_id');

        $sales = Transaction::where('business_id', $business_id)
            ->where('type', 'sell')
            ->where('status', 'final')
            ->where(function ($query) use ($search) {
                $query->where('invoice_no', 'like', '%' . $search . '%')
                    ->orWhereHas('contact', function ($q) use ($search) {
                        $q->where('name', 'like', '%' . $search . '%');
                    });
            })
            ->select(['id', 'invoice_no', 'contact_id'])
            ->with('contact')
            ->limit(10)
            ->get();

        return response()->json($sales->map(function ($sale) {
            return [
                'id' => $sale->id,
                'text' => $sale->invoice_no . ' - ' . ($sale->contact->name ?? 'N/A'),
            ];
        }));
    }

    /**
     * Get sell lines for a specific invoice
     */
    public function getSellLines(Request $request, $invoice_id)
    {
        $invoice = Transaction::with('sell_lines.product', 'sell_lines.variations')
            ->findOrFail($invoice_id);

        $sell_lines = $invoice->sell_lines()->select([
            'id',
            'product_id',
            'variation_id',
            'quantity',
            'quantity_returned',
            'quantity_damaged',
            'unit_price',
        ])->with('product', 'variations')->get();

        return response()->json([
            'success' => true,
            'data' => $sell_lines,
        ]);
    }
}
