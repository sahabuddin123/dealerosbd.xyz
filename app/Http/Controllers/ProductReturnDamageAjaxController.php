<?php

namespace App\Http\Controllers;

use App\Product;
use App\ProductReturn;
use App\ProductDamage;
use App\TransactionSellLine;
use App\Utils\ProductReturnDamageUtil;
use Illuminate\Http\Request;

class ProductReturnDamageAjaxController extends Controller
{
    protected $util;

    public function __construct(ProductReturnDamageUtil $util)
    {
        $this->util = $util;
    }

    /**
     * Get invoice sell line details for modal
     */
    public function getSellLineDetailsForModal(Request $request)
    {
        $sell_line_id = $request->get('sell_line_id');

        $details = $this->util->getSellLineDetails($sell_line_id);

        if (!$details) {
            return response()->json(['error' => 'Sell line not found'], 404);
        }

        return response()->json([
            'success' => true,
            'data' => [
                'product_name' => $details['sell_line']->product->name,
                'variation_name' => $details['sell_line']->variations->name ?? '-',
                'sold_qty' => $details['sell_line']->quantity,
                'already_returned' => $details['total_returned'],
                'already_damaged' => $details['total_damaged'],
                'available_qty' => $details['available_for_return'],
                'unit_price' => $details['sell_line']->unit_price,
            ]
        ]);
    }

    /**
     * Get invoice summary (totals for returns and damages)
     */
    public function getInvoiceSummary(Request $request)
    {
        $invoice_id = $request->get('invoice_id');

        $summary = $this->util->getInvoiceSummary($invoice_id);

        return response()->json([
            'success' => true,
            'data' => $summary
        ]);
    }

    /**
     * Save return from invoice modal
     */
    public function saveReturnFromModal(Request $request)
    {
        $request->validate([
            'invoice_id' => 'required|integer',
            'sell_line_id' => 'required|integer',
            'quantity' => 'required|numeric|min:0.01',
        ]);

        try {
            $business_id = $request->session()->get('user.business_id');
            $location_id = $request->session()->get('user.default_location');

            $service = app(\App\Services\ProductReturnService::class);
            
            $return = $service->createReturn([
                'business_id' => $business_id,
                'location_id' => $location_id,
                'invoice_id' => $request->invoice_id,
                'sell_line_id' => $request->sell_line_id,
                'quantity' => $request->quantity,
                'remarks' => $request->remarks ?? null,
                'created_by' => auth()->id(),
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Return created successfully',
                'return_id' => $return->id,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'error' => true,
                'message' => $e->getMessage(),
            ], 400);
        }
    }

    /**
     * Save damage from invoice modal
     */
    public function saveDamageFromModal(Request $request)
    {
        $request->validate([
            'invoice_id' => 'required|integer',
            'sell_line_id' => 'required|integer',
            'quantity' => 'required|numeric|min:0.01',
        ]);

        try {
            $business_id = $request->session()->get('user.business_id');
            $location_id = $request->session()->get('user.default_location');

            $service = app(\App\Services\ProductDamageService::class);
            
            $damage = $service->createDamage([
                'business_id' => $business_id,
                'location_id' => $location_id,
                'invoice_id' => $request->invoice_id,
                'sell_line_id' => $request->sell_line_id,
                'product_id' => $request->product_id,
                'variation_id' => $request->variation_id ?? null,
                'quantity' => $request->quantity,
                'reason_id' => $request->reason_id ?? null,
                'custom_reason' => $request->custom_reason ?? null,
                'remarks' => $request->remarks ?? null,
                'source_type' => 'invoice',
                'created_by' => auth()->id(),
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Damage recorded successfully',
                'damage_id' => $damage->id,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'error' => true,
                'message' => $e->getMessage(),
            ], 400);
        }
    }
}
