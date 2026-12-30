<?php

namespace App\Services;

use App\DamageRecoverable;
use App\DamageRecoverableAdjustment;
use App\Transaction;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class DamageRecoverableService
{
    public function getAvailableRecoverableAmount($business_id, $customer_id)
    {
        if (empty($customer_id)) {
            return 0.0;
        }

        $available = DB::table('damage_recoverables as dr')
            ->leftJoin('damage_recoverable_adjustments as dra', 'dra.damage_recoverable_id', '=', 'dr.id')
            ->where('dr.business_id', $business_id)
            ->where('dr.customer_id', $customer_id)
            ->select(DB::raw('COALESCE(SUM(dr.damage_amount), 0) - COALESCE(SUM(dra.adjusted_amount), 0) as available_recoverable'))
            ->value('available_recoverable');

        return (float) $available;
    }

    public function validateAdjustmentAmount($business_id, $customer_id, $adjustment_amount)
    {
        $adjustment_amount = (float) $adjustment_amount;

        if ($adjustment_amount < 0) {
            throw ValidationException::withMessages([
                'adjustment_amount' => __('purchase.invalid_adjustment_amount'),
            ]);
        }

        if ($adjustment_amount == 0) {
            return true;
        }

        $available = $this->getAvailableRecoverableAmount($business_id, $customer_id);

        if ($adjustment_amount > $available) {
            throw ValidationException::withMessages([
                'adjustment_amount' => __('purchase.invalid_adjustment_amount'),
            ]);
        }

        return true;
    }

    public function allocateFIFO($business_id, $customer_id, $amount)
    {
        $amount = (float) $amount;
        if ($amount <= 0 || empty($customer_id)) {
            return [];
        }

        $recoverables = DB::table('damage_recoverables as dr')
            ->leftJoin('damage_recoverable_adjustments as dra', 'dra.damage_recoverable_id', '=', 'dr.id')
            ->where('dr.business_id', $business_id)
            ->where('dr.customer_id', $customer_id)
            ->groupBy('dr.id', 'dr.damage_amount', 'dr.created_at')
            ->havingRaw('dr.damage_amount > COALESCE(SUM(dra.adjusted_amount), 0)')
            ->orderBy('dr.created_at', 'asc')
            ->orderBy('dr.id', 'asc')
            ->select(
                'dr.id as damage_recoverable_id',
                'dr.damage_amount',
                DB::raw('COALESCE(SUM(dra.adjusted_amount), 0) as total_adjusted')
            )
            ->lockForUpdate()
            ->get();

        $remaining = $amount;
        $allocations = [];

        foreach ($recoverables as $recoverable) {
            if ($remaining <= 0) {
                break;
            }

            $available_amount = max(0, (float) $recoverable->damage_amount - (float) $recoverable->total_adjusted);
            if ($available_amount <= 0) {
                continue;
            }

            $allocate = min($available_amount, $remaining);
            $allocations[] = [
                'damage_recoverable_id' => $recoverable->damage_recoverable_id,
                'adjusted_amount' => $allocate,
            ];
            $remaining -= $allocate;
        }

        return $allocations;
    }

    public function createAdjustment($purchase_transaction_id, array $allocations, $user_id, $remarks = null)
    {
        if (empty($allocations)) {
            return [];
        }

        $now = Carbon::now();
        $rows = [];

        foreach ($allocations as $allocation) {
            $rows[] = [
                'damage_recoverable_id' => $allocation['damage_recoverable_id'],
                'purchase_transaction_id' => $purchase_transaction_id,
                'adjusted_amount' => $allocation['adjusted_amount'],
                'adjustment_date' => $now,
                'created_by' => $user_id,
                'remarks' => $remarks,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        DamageRecoverableAdjustment::insert($rows);

        return $rows;
    }

    public function allocateReverseFIFO($purchase_transaction_id, $amount)
    {
        $amount = (float) $amount;
        if ($amount <= 0) {
            return [];
        }

        $recoverables = DB::table('damage_recoverable_adjustments as dra')
            ->join('damage_recoverables as dr', 'dr.id', '=', 'dra.damage_recoverable_id')
            ->where('dra.purchase_transaction_id', $purchase_transaction_id)
            ->groupBy('dr.id', 'dr.created_at')
            ->havingRaw('SUM(dra.adjusted_amount) > 0')
            ->orderBy('dr.created_at', 'desc')
            ->orderBy('dr.id', 'desc')
            ->select(
                'dr.id as damage_recoverable_id',
                DB::raw('SUM(dra.adjusted_amount) as total_adjusted')
            )
            ->get();

        $remaining = $amount;
        $allocations = [];

        foreach ($recoverables as $recoverable) {
            if ($remaining <= 0) {
                break;
            }

            $allocated_amount = max(0, (float) $recoverable->total_adjusted);
            if ($allocated_amount <= 0) {
                continue;
            }

            $allocate = min($allocated_amount, $remaining);
            $allocations[] = [
                'damage_recoverable_id' => $recoverable->damage_recoverable_id,
                'adjusted_amount' => -1 * $allocate,
            ];
            $remaining -= $allocate;
        }

        return $allocations;
    }

    public function deletePurchaseAdjustments($purchase_transaction_id)
    {
        return DamageRecoverableAdjustment::where('purchase_transaction_id', $purchase_transaction_id)->delete();
    }

    public function getPurchaseAdjustmentTotal($purchase_transaction_id)
    {
        return (float) DB::table('damage_recoverable_adjustments')
            ->where('purchase_transaction_id', $purchase_transaction_id)
            ->sum('adjusted_amount');
    }

    public function applyPurchaseAdjustment(Transaction $purchase, $adjustment_amount, $user_id, $remarks = null)
    {
        // If adjustment amount is null or zero (including "0" string), do nothing.
        // This prevents unnecessary validation, allocation and exceptions when no adjustment is intended.
        if (is_null($adjustment_amount) || (float) $adjustment_amount === 0.0) {
            return [];
        }

        Log::info('APPLY PURCHASE ADJUSTMENT', [
            'transaction_id' => $purchase->id,
            'transaction_type' => $purchase->type,
            'adjustment_amount' => $adjustment_amount,
            'debug_backtrace' => collect(debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS, 10))
                ->pluck('function')
                ->toArray(),
        ]);

        return DB::transaction(function () use ($purchase, $adjustment_amount, $user_id, $remarks) {
            $adjustment_amount = (float) $adjustment_amount;
            $business_id = $purchase->business_id;
            $customer_id = $purchase->contact_id;

            $existing_adjusted = $this->getPurchaseAdjustmentTotal($purchase->id);
            $delta = $adjustment_amount - $existing_adjusted;

            if ($delta === 0) {
                return [];
            }

            if ($delta > 0) {
                $this->validateAdjustmentAmount($business_id, $customer_id, $delta);
                $allocations = $this->allocateFIFO($business_id, $customer_id, $delta);
                $remarks = $remarks ?? __('purchase.damage_recoverable_adjustment_recorded');
            } else {
                $reverse_amount = abs($delta);
                $allocations = $this->allocateReverseFIFO($purchase->id, $reverse_amount);
                $remarks = $remarks ?? __('purchase.damage_recoverable_adjustment_reversed');
            }

            if (empty($allocations)) {
                throw ValidationException::withMessages([
                    'adjustment_amount' => __('purchase.invalid_adjustment_amount'),
                ]);
            }

            return $this->createAdjustment($purchase->id, $allocations, $user_id, $remarks);
        });
    }
}
