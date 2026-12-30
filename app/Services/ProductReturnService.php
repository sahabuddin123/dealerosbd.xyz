<?php

namespace App\Services;

use App\ProductReturn;
use App\Transaction;
use App\TransactionSellLine;
use Illuminate\Support\Facades\DB;

class ProductReturnService
{
    protected $stockMovementService;

    public function __construct(StockMovementService $stockMovementService)
    {
        $this->stockMovementService = $stockMovementService;
    }

    /**
     * Create a product return
     *
     * @param array $data
     * @return ProductReturn
     * @throws \Exception
     */
    public function createReturn($data)
    {
        return DB::transaction(function () use ($data) {
            // Validate return quantity doesn't exceed sold quantity
            $sell_line = TransactionSellLine::findOrFail($data['sell_line_id']);
            $invoice = Transaction::findOrFail($data['invoice_id']);

            $sold_qty = $sell_line->quantity;
            $already_returned = $sell_line->quantity_returned ?? 0;
            $already_damaged = $sell_line->quantity_damaged ?? 0;
            $return_qty = $data['quantity'];

            // Validation
            if ($return_qty > ($sold_qty - $already_returned - $already_damaged)) {
                throw new \Exception('Return quantity cannot exceed available quantity.');
            }

            // Generate return number
            $return_no = $this->generateReturnNumber($data['business_id']);

            // Calculate cost
            $unit_cost = $sell_line->unit_price ?? 0;
            $total_cost = $return_qty * $unit_cost;

            // Create return record
            $return = ProductReturn::create([
                'return_no' => $return_no,
                'business_id' => $data['business_id'],
                'location_id' => $data['location_id'],
                'invoice_id' => $data['invoice_id'],
                'sell_line_id' => $data['sell_line_id'],
                'product_id' => $sell_line->product_id,
                'variation_id' => $sell_line->variation_id,
                'quantity' => $return_qty,
                'unit_cost' => $unit_cost,
                'total_cost' => $total_cost,
                'remarks' => $data['remarks'] ?? null,
                'created_by' => $data['created_by'],
            ]);

            // Update sell line return quantity
            $sell_line->increment('quantity_returned', $return_qty);

            // Update stock (increase)
            $this->stockMovementService->updateStock(
                $sell_line->product_id,
                $sell_line->variation_id,
                $data['location_id'],
                $return_qty
            );

            // Record stock movement
            $this->stockMovementService->recordMovement([
                'business_id' => $data['business_id'],
                'location_id' => $data['location_id'],
                'product_id' => $sell_line->product_id,
                'variation_id' => $sell_line->variation_id,
                'movement_type' => 'return',
                'reference_type' => 'product_return',
                'reference_id' => $return->id,
                'quantity' => $return_qty,
                'notes' => 'Return from invoice ' . $invoice->invoice_no,
                'created_by' => $data['created_by'],
            ]);

            // Log activity
            activity()
                ->causedBy(auth()->user())
                ->performedOn($return)
                ->event('created')
                ->log('Product return created with ID: ' . $return->id);

            return $return;
        });
    }

    /**
     * Update a product return
     *
     * @param ProductReturn $return
     * @param array $data
     * @return ProductReturn
     * @throws \Exception
     */
    public function updateReturn(ProductReturn $return, $data)
    {
        return DB::transaction(function () use ($return, $data) {
            $sell_line = $return->sell_line;
            $old_qty = $return->quantity;
            $new_qty = $data['quantity'];
            $qty_difference = $new_qty - $old_qty;

            $sold_qty = $sell_line->quantity;
            $already_damaged = $sell_line->quantity_damaged ?? 0;
            $other_returns = ProductReturn::where('sell_line_id', $sell_line->id)
                ->where('id', '!=', $return->id)
                ->sum('quantity');

            // Validation
            $available_qty = $sold_qty - $already_damaged - $other_returns;
            if ($new_qty > $available_qty) {
                throw new \Exception('Return quantity cannot exceed available quantity.');
            }

            // Update return record
            $unit_cost = $sell_line->unit_price ?? 0;
            $return->update([
                'quantity' => $new_qty,
                'total_cost' => $new_qty * $unit_cost,
                'remarks' => $data['remarks'] ?? $return->remarks,
            ]);

            // Update sell line return quantity
            if ($qty_difference != 0) {
                $sell_line->increment('quantity_returned', $qty_difference);
            }

            // Update stock based on difference
            if ($qty_difference > 0) {
                // Increase stock
                $this->stockMovementService->updateStock(
                    $sell_line->product_id,
                    $sell_line->variation_id,
                    $return->location_id,
                    (float) $qty_difference
                );
            } elseif ($qty_difference < 0) {
                // Decrease stock
                $this->stockMovementService->updateStock(
                    $sell_line->product_id,
                    $sell_line->variation_id,
                    $return->location_id,
                    (float) $qty_difference
                );
            }

            // Record stock movement for the difference only
            if ($qty_difference != 0) {
                $this->stockMovementService->recordMovement([
                    'business_id' => $return->business_id,
                    'location_id' => $return->location_id,
                    'product_id' => $sell_line->product_id,
                    'variation_id' => $sell_line->variation_id,
                    'movement_type' => 'return',
                    'reference_type' => 'product_return',
                    'reference_id' => $return->id,
                    'quantity' => abs($qty_difference),
                    'notes' => 'Return quantity adjusted: ' . $old_qty . ' -> ' . $new_qty,
                    'created_by' => auth()->id(),
                ]);
            }

            // Log activity
            activity()
                ->causedBy(auth()->user())
                ->performedOn($return)
                ->event('updated')
                ->log('Product return updated. Quantity: ' . $old_qty . ' -> ' . $new_qty);

            return $return;
        });
    }

    /**
     * Delete a product return
     *
     * @param ProductReturn $return
     * @return bool
     * @throws \Exception
     */
    public function deleteReturn(ProductReturn $return)
    {
        return DB::transaction(function () use ($return) {
            $sell_line = $return->sell_line;
            $return_qty = $return->quantity;

            // Decrease stock (reverse the return)
            $this->stockMovementService->updateStock(
                $sell_line->product_id,
                $sell_line->variation_id,
                $return->location_id,
                (float) -$return_qty
            );

            // Update sell line return quantity
            $sell_line->decrement('quantity_returned', $return_qty);

            // Record stock movement
            $this->stockMovementService->recordMovement([
                'business_id' => $return->business_id,
                'location_id' => $return->location_id,
                'product_id' => $sell_line->product_id,
                'variation_id' => $sell_line->variation_id,
                'movement_type' => 'adjustment',
                'reference_type' => 'product_return_deletion',
                'reference_id' => $return->id,
                'quantity' => $return_qty,
                'notes' => 'Product return deleted (return reversed)',
                'created_by' => auth()->id(),
            ]);

            // Log activity
            activity()
                ->causedBy(auth()->user())
                ->performedOn($return)
                ->event('deleted')
                ->log('Product return deleted. Returned quantity reversed: ' . $return_qty);

            return $return->delete();
        });
    }

    /**
     * Generate unique return number
     *
     * @param int $business_id
     * @return string
     */
    protected function generateReturnNumber($business_id)
    {
        $prefix = 'RET-';
        $date = date('Ymd');
        $count = ProductReturn::where('business_id', $business_id)
            ->whereDate('created_at', today())
            ->count() + 1;

        return $prefix . $date . '-' . str_pad($count, 4, '0', STR_PAD_LEFT);
    }
}
