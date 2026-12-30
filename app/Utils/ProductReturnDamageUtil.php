<?php

namespace App\Utils;

use App\VariationLocationDetails;
use App\ProductReturn;
use App\ProductDamage;

class ProductReturnDamageUtil extends Util
{
    /**
     * Get current stock for a product variation at a location
     */
    public function getCurrentStock($product_id, $variation_id = null, $location_id = null)
    {
        $query = VariationLocationDetails::where('product_id', $product_id);

        if (!is_null($variation_id)) {
            $query->where('variation_id', $variation_id);
        }

        if (!is_null($location_id)) {
            $query->where('location_id', $location_id);
        }

        return (float) ($query->value('qty_available') ?? 0);
    }

    /**
     * Get return and damage summary for an invoice
     */
    public function getInvoiceSummary($invoice_id)
    {
        $returns = ProductReturn::where('invoice_id', $invoice_id)->get();
        $damages = ProductDamage::where('invoice_id', $invoice_id)->where('status', 'approved')->get();

        return [
            'total_returned_qty' => $returns->sum('quantity'),
            'total_returned_amount' => $returns->sum('total_cost'),
            'total_damaged_qty' => $damages->sum('quantity'),
            'total_damaged_amount' => $damages->sum('total_cost'),
            'returns' => $returns,
            'damages' => $damages,
        ];
    }

    /**
     * Get sell line details for return/damage
     */
    public function getSellLineDetails($sell_line_id)
    {
        $sell_line = \App\TransactionSellLine::with(['product', 'variations', 'transaction'])
            ->find($sell_line_id);

        if (!$sell_line) {
            return null;
        }

        $returns = ProductReturn::where('sell_line_id', $sell_line_id)->sum('quantity');
        $damages = ProductDamage::where('sell_line_id', $sell_line_id)
            ->where('status', 'approved')
            ->sum('quantity');

        return [
            'sell_line' => $sell_line,
            'total_returned' => $returns,
            'total_damaged' => $damages,
            'available_for_return' => $sell_line->quantity - $returns - $damages,
            'available_for_damage' => $sell_line->quantity - $returns - $damages,
        ];
    }

    /**
     * Format currency value
     */
    public function formatCurrency($value)
    {
        return number_format($value, 2);
    }
}
