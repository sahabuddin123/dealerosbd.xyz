<?php

namespace App\Services;

use App\StockMovementLedger;
use App\VariationLocationDetails;
class StockMovementService
{
    /**
     * Record a stock movement in the ledger
     *
     * @param array $data
     * @return StockMovementLedger
     */
    public function recordMovement($data)
    {
        $variation_id = $data['variation_id'] ?? null;
        $location_id = $data['location_id'];
        $product_id = $data['product_id'];
        $quantity = (float) ($data['quantity'] ?? 0);

        // Get current stock from the same inventory table the app uses.
        $stock_before = (float) $this->getCurrentStock($product_id, $variation_id, $location_id);

        // Calculate stock after.
        if (in_array($data['movement_type'], ['sale', 'damage', 'adjustment_decrease', 'transfer_out'])) {
            $stock_after = $stock_before - $quantity;
        } else {
            $stock_after = $stock_before + $quantity;
        }

        // Record the movement.
        $movement = StockMovementLedger::create([
            'business_id' => $data['business_id'],
            'location_id' => $location_id,
            'product_id' => $product_id,
            'variation_id' => $variation_id,
            'movement_type' => $data['movement_type'],
            'reference_type' => $data['reference_type'] ?? null,
            'reference_id' => $data['reference_id'] ?? null,
            'quantity' => $quantity,
            'stock_before' => $stock_before,
            'stock_after' => $stock_after,
            'notes' => $data['notes'] ?? null,
            'created_by' => $data['created_by'],
        ]);

        return $movement;
    }

    /**
     * Get current stock for a product variation at a location
     *
     * @param int $product_id
     * @param int $variation_id
     * @param int $location_id
     * @return float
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

        $stock = $query->value('qty_available');

        return (float) ($stock ?? 0);
    }

    /**
     * Update product stock
     *
     * @param int $product_id
     * @param int $variation_id
     * @param int $location_id
     * @param int|float|string $quantity_change (positive or negative)
     * @return void
     */
    public function updateStock($product_id, $variation_id, $location_id, $quantity_change)
    {
        $variation_location = VariationLocationDetails::where('product_id', $product_id)
            ->where('variation_id', $variation_id)
            ->where('location_id', $location_id)
            ->first();

        if ($variation_location) {
            $variation_location->qty_available = (float) $variation_location->qty_available + (float) $quantity_change;
            $variation_location->save();
        } else {
            // Create new record if it doesn't exist.
            $variation_location = VariationLocationDetails::create([
                'product_id' => $product_id,
                'variation_id' => $variation_id,
                'location_id' => $location_id,
                'qty_available' => 0,
            ]);

            $variation_location->qty_available = (float) $variation_location->qty_available + (float) $quantity_change;
            $variation_location->save();
        }
    }
}
