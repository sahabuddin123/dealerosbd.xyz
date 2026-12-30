<?php

namespace App\Services;

use App\ProductDamage;
use App\TransactionSellLine;
use App\VariationLocationDetails;
use App\Business;
use Illuminate\Support\Facades\DB;

class ProductDamageService
{
    /**
     * Create a product damage record
     *
     * @param array $data
     * @return ProductDamage
     * @throws \Exception
     */
    public function createDamage($data)
    {
        return DB::transaction(function () use ($data) {
            $business = Business::findOrFail($data['business_id']);
            $damage_qty = $data['quantity'];

            // Validate based on source type
            if ($data['source_type'] === 'invoice') {
                $this->validateInvoiceDamage($data);
            } else {
                // Inventory damage - validate current stock
                $this->validateInventoryDamage($data);
            }

            // Generate damage number
            $damage_no = $this->generateDamageNumber($data['business_id']);

            // Calculate cost
            $product = null;
            $unit_cost = 0;

            if ($data['source_type'] === 'invoice' && !empty($data['sell_line_id'])) {
                $sell_line = TransactionSellLine::find($data['sell_line_id']);
                if ($sell_line) {
                    $product = $sell_line->product;
                    $unit_cost = $sell_line->unit_price ?? 0;
                }
            } else {
                $product = \App\Product::find($data['product_id']);
                // Get variation cost
                if (!empty($data['variation_id'])) {
                    $variation = \App\Variation::find($data['variation_id']);
                    $unit_cost = $variation->default_sell_price ?? 0;
                } else {
                    $unit_cost = $product->selling_price ?? 0;
                }
            }

            $total_cost = $damage_qty * $unit_cost;

            // Determine initial status based on settings
            $status = 'pending';
            if (!$business->require_damage_approval) {
                $status = 'approved';
            }

            // Create damage record
            $damage = ProductDamage::create([
                'damage_no' => $damage_no,
                'business_id' => $data['business_id'],
                'location_id' => $data['location_id'],
                'invoice_id' => $data['invoice_id'] ?? null,
                'sell_line_id' => $data['sell_line_id'] ?? null,
                'product_id' => $data['product_id'],
                'variation_id' => $data['variation_id'] ?? null,
                'quantity' => $damage_qty,
                'unit_cost' => $unit_cost,
                'total_cost' => $total_cost,
                'reason_id' => $data['reason_id'] ?? null,
                'custom_reason' => $data['custom_reason'] ?? null,
                'remarks' => $data['remarks'] ?? null,
                'source_type' => $data['source_type'],
                'status' => $status,
                'created_by' => $data['created_by'],
                'approved_by' => $status === 'approved' ? $data['created_by'] : null,
                'approved_at' => $status === 'approved' ? now() : null,
            ]);

            // Update sell line damage quantity if from invoice
            if ($data['source_type'] === 'invoice' && !empty($data['sell_line_id'])) {
                $sell_line = TransactionSellLine::find($data['sell_line_id']);
                if ($sell_line) {
                    $sell_line->increment('quantity_damaged', $damage_qty);
                }
            }

            // Log activity
            activity()
                ->causedBy(auth()->user())
                ->performedOn($damage)
                ->event('created')
                ->log('Product damage recorded with ID: ' . $damage->id . ', Status: ' . $status);

            return $damage;
        });
    }

    /**
     * Update product damage
     *
     * @param ProductDamage $damage
     * @param array $data
     * @return ProductDamage
     * @throws \Exception
     */
    public function updateDamage(ProductDamage $damage, $data)
    {
        return DB::transaction(function () use ($damage, $data) {
            $old_qty = $damage->quantity;
            $new_qty = $data['quantity'];
            $qty_difference = $new_qty - $old_qty;
            $old_status = $damage->status;
            $new_status = $data['status'] ?? $damage->status;

            // Validate if quantity changed
            if ($qty_difference != 0) {
                if ($damage->source_type === 'invoice') {
                    $this->validateInvoiceDamage([
                        'sell_line_id' => $damage->sell_line_id,
                        'quantity' => $new_qty,
                        'damage_id' => $damage->id,
                    ]);
                } else {
                    $this->validateInventoryDamage([
                        'product_id' => $damage->product_id,
                        'variation_id' => $damage->variation_id,
                        'location_id' => $damage->location_id,
                        'quantity' => $new_qty,
                        'damage_id' => $damage->id,
                    ]);
                }
            }

            // Calculate new cost
            $unit_cost = $data['unit_cost'] ?? $damage->unit_cost;
            $total_cost = $new_qty * $unit_cost;

            // Update damage record
            $damage->update([
                'quantity' => $new_qty,
                'unit_cost' => $unit_cost,
                'total_cost' => $total_cost,
                'reason_id' => $data['reason_id'] ?? $damage->reason_id,
                'custom_reason' => $data['custom_reason'] ?? $damage->custom_reason,
                'remarks' => $data['remarks'] ?? $damage->remarks,
                'status' => $new_status,
            ]);

            // Update sell line if from invoice
            if ($damage->source_type === 'invoice' && $qty_difference != 0) {
                $sell_line = $damage->sell_line;
                if ($sell_line) {
                    $sell_line->increment('quantity_damaged', $qty_difference);
                }
            }

            // Handle status change
            if ($old_status !== $new_status) {
                $this->handleStatusChange($damage, $old_status, $new_status);
            }

            // Log activity
            activity()
                ->causedBy(auth()->user())
                ->performedOn($damage)
                ->event('updated')
                ->log('Product damage updated. Quantity: ' . $old_qty . ' -> ' . $new_qty . ', Status: ' . $old_status . ' -> ' . $new_status);

            return $damage;
        });
    }

    /**
     * Approve a damage record
     *
     * @param ProductDamage $damage
     * @return ProductDamage
     * @throws \Exception
     */
    public function approveDamage(ProductDamage $damage)
    {
        return DB::transaction(function () use ($damage) {
            if ($damage->status !== 'pending') {
                throw new \Exception('Only pending damage records can be approved.');
            }

            // Update damage status only; damage is a recoverable item and does not affect inventory.

            // Update damage record
            $damage->update([
                'status' => 'approved',
                'approved_by' => auth()->id(),
                'approved_at' => now(),
            ]);

            // Log activity
            activity()
                ->causedBy(auth()->user())
                ->performedOn($damage)
                ->event('approved')
                ->log('Product damage approved. Damage No: ' . $damage->damage_no);

            return $damage;
        });
    }

    /**
     * Reject a damage record
     *
     * @param ProductDamage $damage
     * @return ProductDamage
     * @throws \Exception
     */
    public function rejectDamage(ProductDamage $damage)
    {
        return DB::transaction(function () use ($damage) {
            if ($damage->status !== 'pending') {
                throw new \Exception('Only pending damage records can be rejected.');
            }

            // Reverse any stock updates if they were made
            // (in this case, stock was never updated for pending damages)

            // Update damage record
            $damage->update([
                'status' => 'rejected',
            ]);

            // Log activity
            activity()
                ->causedBy(auth()->user())
                ->performedOn($damage)
                ->event('rejected')
                ->log('Product damage rejected. Damage No: ' . $damage->damage_no);

            return $damage;
        });
    }

    /**
     * Delete a product damage record
     *
     * @param ProductDamage $damage
     * @return bool
     * @throws \Exception
     */
    public function deleteDamage(ProductDamage $damage)
    {
        return DB::transaction(function () use ($damage) {
            $damage_qty = $damage->quantity;

            // Reverse sell line damage quantity if from invoice
            if ($damage->source_type === 'invoice' && $damage->sell_line) {
                $damage->sell_line->decrement('quantity_damaged', $damage_qty);
            }

            // Log activity
            activity()
                ->causedBy(auth()->user())
                ->performedOn($damage)
                ->event('deleted')
                ->log('Product damage deleted. Damage No: ' . $damage->damage_no);

            return $damage->delete();
        });
    }

    /**
     * Validate damage for invoice
     *
     * @param array $data
     * @throws \Exception
     */
    protected function validateInvoiceDamage($data)
    {
        $sell_line = TransactionSellLine::findOrFail($data['sell_line_id']);

        $sold_qty = $sell_line->quantity;
        $already_returned = $sell_line->quantity_returned ?? 0;
        $already_damaged = $sell_line->quantity_damaged ?? 0;
        $damage_id = $data['damage_id'] ?? null;

        // If updating, exclude current damage qty
        if ($damage_id) {
            $current_damage = ProductDamage::find($damage_id);
            if ($current_damage) {
                $already_damaged -= $current_damage->quantity;
            }
        }

        $available_qty = $sold_qty - $already_returned - $already_damaged;

        if ($data['quantity'] > $available_qty) {
            throw new \Exception('Damage quantity cannot exceed available quantity. Available: ' . $available_qty);
        }
    }

    /**
     * Validate damage for inventory
     *
     * @param array $data
     * @throws \Exception
     */
    protected function validateInventoryDamage($data)
    {
        $query = VariationLocationDetails::where('product_id', $data['product_id']);

        if (!empty($data['variation_id'])) {
            $query->where('variation_id', $data['variation_id']);
        }

        if (!empty($data['location_id'])) {
            $query->where('location_id', $data['location_id']);
        }

        $current_stock = (float) ($query->value('qty_available') ?? 0);
        $damage_id = $data['damage_id'] ?? null;

        // If updating, consider previous damage quantity without adjusting inventory
        if ($damage_id) {
            $current_damage = ProductDamage::find($damage_id);
            if ($current_damage && $current_damage->status === 'approved') {
                $current_stock += (float) $current_damage->quantity;
            }
        }

        if ($data['quantity'] > $current_stock) {
            throw new \Exception('Damage quantity exceeds current stock. Current Stock: ' . $current_stock);
        }
    }

    /**
     * Handle status change for damage record
     *
     * @param ProductDamage $damage
     * @param string $old_status
     * @param string $new_status
     * @return void
     */
    protected function handleStatusChange($damage, $old_status, $new_status)
    {
        if ($new_status === 'approved' && $old_status === 'pending') {
            $damage->update([
                'approved_by' => auth()->id(),
                'approved_at' => now(),
            ]);
        } elseif ($new_status !== 'approved') {
            $damage->update([
                'approved_by' => null,
                'approved_at' => null,
            ]);
        }
    }

    /**
     * Generate unique damage number
     *
     * @param int $business_id
     * @return string
     */
    protected function generateDamageNumber($business_id)
    {
        $prefix = 'DMG-';
        $date = date('Ymd');
        $count = ProductDamage::where('business_id', $business_id)
            ->whereDate('created_at', today())
            ->count() + 1;

        return $prefix . $date . '-' . str_pad($count, 4, '0', STR_PAD_LEFT);
    }
}
