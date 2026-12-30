<?php

namespace App\Services;

use App\Events\SupplierFinancialTransactionCreated;
use App\Events\SupplierFinancialTransactionDeleted;
use App\Events\SupplierFinancialTransactionReversed;
use App\Events\SupplierFinancialTransactionSettled;
use App\Events\SupplierFinancialTransactionUpdated;
use App\SupplierFinancialAdjustment;
use App\SupplierFinancialTransaction;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Validation\ValidationException;

class SupplierFinancialService
{
    public function createTransaction(array $data)
    {
        return DB::transaction(function () use ($data) {
            $this->preventDuplicateTransaction($data);
            $this->validateTransactionPayload($data, true);

            $transaction = SupplierFinancialTransaction::create([
                'business_id' => $data['business_id'],
                'supplier_id' => $data['supplier_id'],
                'related_transaction_id' => $data['related_transaction_id'] ?? null,
                'type' => $data['type'],
                'sub_type' => $data['sub_type'] ?? null,
                'amount' => (float) $data['amount'],
                'operation_date' => $data['operation_date'] ?? now(),
                'reference_no' => $data['reference_no'] ?? null,
                'remarks' => $data['remarks'] ?? null,
                'created_by' => $data['created_by'] ?? null,
            ]);

            DB::afterCommit(function () use ($transaction) {
                Event::dispatch(new SupplierFinancialTransactionCreated($transaction));
            });

            return $transaction;
        });
    }

    public function updateTransaction(int $transaction_id, array $data)
    {
        return DB::transaction(function () use ($transaction_id, $data) {
            $transaction = SupplierFinancialTransaction::lockForUpdate()->findOrFail($transaction_id);

            if ($transaction->trashed()) {
                throw ValidationException::withMessages(['transaction' => __('validation.exists', ['attribute' => 'transaction'])]);
            }

            $original_attributes = $transaction->getOriginal();

            if (isset($data['reference_no']) && $data['reference_no'] !== $transaction->reference_no) {
                $this->preventDuplicateTransaction(array_merge($data, [
                    'business_id' => $transaction->business_id,
                    'supplier_id' => $transaction->supplier_id,
                    'id' => $transaction->id,
                ]));
            }

            $this->validateTransactionPayload(array_merge($transaction->toArray(), $data), false, $transaction);

            $transaction->fill([
                'related_transaction_id' => $data['related_transaction_id'] ?? $transaction->related_transaction_id,
                'type' => $data['type'] ?? $transaction->type,
                'sub_type' => array_key_exists('sub_type', $data) ? $data['sub_type'] : $transaction->sub_type,
                'amount' => array_key_exists('amount', $data) ? (float) $data['amount'] : $transaction->amount,
                'operation_date' => $data['operation_date'] ?? $transaction->operation_date,
                'reference_no' => array_key_exists('reference_no', $data) ? $data['reference_no'] : $transaction->reference_no,
                'remarks' => array_key_exists('remarks', $data) ? $data['remarks'] : $transaction->remarks,
                'created_by' => array_key_exists('created_by', $data) ? $data['created_by'] : $transaction->created_by,
            ]);

            $transaction->save();

            DB::afterCommit(function () use ($transaction, $original_attributes) {
                Event::dispatch(new SupplierFinancialTransactionUpdated($transaction->fresh(), [
                    'old' => $original_attributes,
                    'new' => $transaction->getAttributes(),
                ]));
            });

            return $transaction->fresh();
        });
    }

    public function deleteTransaction(int $transaction_id, array $payload = [])
    {
        return DB::transaction(function () use ($transaction_id, $payload) {
            $transaction = SupplierFinancialTransaction::lockForUpdate()->findOrFail($transaction_id);

            if ($transaction->trashed()) {
                throw ValidationException::withMessages(['transaction' => __('validation.exists', ['attribute' => 'transaction'])]);
            }

            $this->reverseAdjustmentsByTransaction($transaction->id);

            $transaction->delete();

            DB::afterCommit(function () use ($transaction, $payload) {
                Event::dispatch(new SupplierFinancialTransactionDeleted($transaction, $payload));
            });

            return $transaction;
        });
    }

    public function getSupplierBalance(int $business_id, int $supplier_id)
    {
        return (float) SupplierFinancialTransaction::forBusiness($business_id)
            ->forSupplier($supplier_id)
            ->notCancelled()
            ->sum(DB::raw("CASE WHEN type = 'debit' THEN amount ELSE -amount END"));
    }

    public function settleTransaction(int $source_transaction_id, float $amount, array $payload = [])
    {
        return DB::transaction(function () use ($source_transaction_id, $amount, $payload) {
            $source = SupplierFinancialTransaction::lockForUpdate()->findOrFail($source_transaction_id);
            $target_transaction_id = $payload['target_financial_transaction_id'] ?? null;

            if ($source->trashed()) {
                throw ValidationException::withMessages(['transaction' => __('validation.exists', ['attribute' => 'transaction'])]);
            }

            if (empty($target_transaction_id)) {
                throw ValidationException::withMessages(['target_financial_transaction_id' => __('validation.required', ['attribute' => 'target_financial_transaction_id'])]);
            }

            $target = SupplierFinancialTransaction::lockForUpdate()->findOrFail($target_transaction_id);

            if ($target->trashed()) {
                throw ValidationException::withMessages(['target_financial_transaction_id' => __('validation.exists', ['attribute' => 'target_financial_transaction_id'])]);
            }

            if ($amount <= 0) {
                throw ValidationException::withMessages(['amount' => __('validation.min.numeric', ['attribute' => 'amount', 'min' => 0.0001])]);
            }

            if ($source->business_id !== $target->business_id || $source->supplier_id !== $target->supplier_id) {
                throw ValidationException::withMessages(['amount' => __('validation.same', ['attribute' => 'settlement transactions'])]);
            }

            if ($source->type === $target->type) {
                throw ValidationException::withMessages(['amount' => __('validation.in', ['attribute' => 'amount'])]);
            }

            if ($source->isCancelled() || $target->isCancelled()) {
                throw ValidationException::withMessages(['amount' => __('supplier_financial.transaction_cancelled')]);
            }

            $source_remaining = $source->remainingAmount();
            $target_remaining = $target->remainingAmount();

            if ($source_remaining <= 0 || $source->isSettled() || $target->isSettled()) {
                throw ValidationException::withMessages(['amount' => __('supplier_financial.transaction_already_settled')]);
            }

            if ($amount > $source_remaining || $amount > $target_remaining) {
                throw ValidationException::withMessages(['amount' => __('validation.max.numeric', ['attribute' => 'amount', 'max' => min($source_remaining, $target_remaining)])]);
            }

            $adjustment = SupplierFinancialAdjustment::create([
                'business_id' => $source->business_id,
                'supplier_id' => $source->supplier_id,
                'source_financial_transaction_id' => $source->id,
                'target_financial_transaction_id' => $target->id,
                'adjusted_amount' => (float) $amount,
                'adjustment_date' => $payload['settlement_date'] ?? now(),
                'created_by' => $payload['created_by'] ?? null,
                'remarks' => $payload['remarks'] ?? null,
            ]);

            DB::afterCommit(function () use ($source, $amount, $payload) {
                Event::dispatch(new SupplierFinancialTransactionSettled($source->fresh(), (float) $amount, $payload));
            });

            return $adjustment;
        });
    }

    public function createAdjustment(array $data)
    {
        if (empty($data['business_id']) || empty($data['supplier_id'])) {
            throw ValidationException::withMessages(['adjustment' => __('validation.required', ['attribute' => 'adjustment'])]);
        }

        $payload = [
            'target_financial_transaction_id' => $data['target_financial_transaction_id'] ?? null,
            'settlement_date' => $data['adjustment_date'] ?? now(),
            'created_by' => $data['created_by'] ?? null,
            'remarks' => $data['remarks'] ?? null,
        ];

        return $this->settleTransaction((int) $data['source_financial_transaction_id'], (float) $data['adjusted_amount'], $payload);
    }

    public function reverseAdjustmentsByTransaction(int $transaction_id)
    {
        SupplierFinancialAdjustment::where('source_financial_transaction_id', $transaction_id)
            ->orWhere('target_financial_transaction_id', $transaction_id)
            ->delete();

        return true;
    }

    public function reverseSettlement(int $adjustment_id, array $payload = [])
    {
        return DB::transaction(function () use ($adjustment_id, $payload) {
            $adjustment = SupplierFinancialAdjustment::findOrFail($adjustment_id);
            $source = $adjustment->sourceTransaction;

            if (empty($source)) {
                throw ValidationException::withMessages(['adjustment_id' => __('validation.exists', ['attribute' => 'adjustment_id'])]);
            }

            $amount = (float) $adjustment->adjusted_amount;
            $adjustment->delete();

            DB::afterCommit(function () use ($source, $amount, $payload) {
                Event::dispatch(new SupplierFinancialTransactionReversed($source->fresh(), $amount, $payload));
            });

            return $adjustment;
        });
    }

    public function getOutstanding(int $business_id, int $supplier_id)
    {
        return SupplierFinancialTransaction::forBusiness($business_id)
            ->forSupplier($supplier_id)
            ->where('type', 'debit')
            ->notCancelled()
            ->get()
            ->sum(function (SupplierFinancialTransaction $transaction) {
                return $transaction->remainingAmount();
            });
    }

    public function getSupplierSummary(int $business_id, int $supplier_id)
    {
        $transactions = SupplierFinancialTransaction::forBusiness($business_id)
            ->forSupplier($supplier_id)
            ->notCancelled()
            ->get();

        $total_debit = $transactions->where('type', 'debit')->sum('amount');
        $total_credit = $transactions->where('type', 'credit')->sum('amount');
        $outstanding = $transactions->where('type', 'debit')->sum(function (SupplierFinancialTransaction $transaction) {
            return $transaction->remainingAmount();
        });

        return [
            'business_id' => $business_id,
            'supplier_id' => $supplier_id,
            'total_debit' => (float) $total_debit,
            'total_credit' => (float) $total_credit,
            'outstanding' => (float) $outstanding,
            'net_balance' => $this->getSupplierBalance($business_id, $supplier_id),
            'transaction_count' => $transactions->count(),
        ];
    }

    public function getSupplierTransactions(int $business_id, int $supplier_id, array $filters = [])
    {
        $query = SupplierFinancialTransaction::forBusiness($business_id)
            ->forSupplier($supplier_id)
            ->notCancelled()
            ->with(['sourceAdjustments', 'targetAdjustments']);

        if (!empty($filters['type'])) {
            $query->where('type', $filters['type']);
        }

        if (!empty($filters['sub_type'])) {
            $query->where('sub_type', $filters['sub_type']);
        }

        if (!empty($filters['from_date'])) {
            $query->whereDate('operation_date', '>=', $filters['from_date']);
        }

        if (!empty($filters['to_date'])) {
            $query->whereDate('operation_date', '<=', $filters['to_date']);
        }

        $transactions = $query->get();

        if (!empty($filters['status'])) {
            $transactions = $transactions->filter(function (SupplierFinancialTransaction $transaction) use ($filters) {
                return $transaction->status === $filters['status'];
            })->values();
        }

        return $transactions;
    }

    public function recalculateRemaining(int $transaction_id)
    {
        $transaction = SupplierFinancialTransaction::findOrFail($transaction_id);

        return $transaction->remainingAmount();
    }

    public function findExistingTransaction(array $criteria)
    {
        $query = SupplierFinancialTransaction::query();

        if (isset($criteria['business_id'])) {
            $query->where('business_id', $criteria['business_id']);
        }

        if (isset($criteria['supplier_id'])) {
            $query->where('supplier_id', $criteria['supplier_id']);
        }

        if (isset($criteria['reference_no'])) {
            $query->where('reference_no', $criteria['reference_no']);
        }

        if (isset($criteria['related_transaction_id'])) {
            $query->where('related_transaction_id', $criteria['related_transaction_id']);
        }

        if (isset($criteria['type'])) {
            $query->where('type', $criteria['type']);
        }

        if (isset($criteria['sub_type'])) {
            $query->where('sub_type', $criteria['sub_type']);
        }

        if (!empty($criteria['exclude_deleted'])) {
            $query->whereNull('deleted_at');
        }

        if (isset($criteria['exclude_id'])) {
            $query->where('id', '<>', $criteria['exclude_id']);
        }

        return $query->first();
    }

    public function preventDuplicateTransaction(array $data)
    {
        if (empty($data['reference_no'])) {
            return true;
        }

        $criteria = [
            'business_id' => $data['business_id'],
            'supplier_id' => $data['supplier_id'],
            'reference_no' => $data['reference_no'],
            'exclude_deleted' => true,
        ];

        if (isset($data['id'])) {
            $criteria['exclude_id'] = $data['id'];
        }

        $existing = $this->findExistingTransaction($criteria);

        if ($existing) {
            throw ValidationException::withMessages(['reference_no' => __('validation.unique', ['attribute' => 'reference_no'])]);
        }

        return true;
    }

    protected function validateTransactionPayload(array $data, bool $isCreate = true, ?SupplierFinancialTransaction $transaction = null)
    {
        $amount = isset($data['amount']) ? (float) $data['amount'] : null;

        if (empty($data['business_id']) || empty($data['supplier_id']) || empty($data['type']) || $amount === null) {
            throw ValidationException::withMessages(['transaction' => __('validation.required', ['attribute' => 'transaction'])]);
        }

        if (! in_array($data['type'], ['debit', 'credit'], true)) {
            throw ValidationException::withMessages(['type' => __('validation.in', ['attribute' => 'type'])]);
        }

        if ($amount <= 0) {
            throw ValidationException::withMessages(['amount' => __('validation.min.numeric', ['attribute' => 'amount', 'min' => 0.0001])]);
        }

        if (! $isCreate && $transaction instanceof SupplierFinancialTransaction) {
            if (isset($data['amount'])) {
                $new_amount = (float) $data['amount'];
                if ($new_amount < $transaction->totalAdjusted()) {
                    throw ValidationException::withMessages(['amount' => __('supplier_financial.update_amount_too_small')]);
                }
            }

            if (isset($data['type']) && $data['type'] !== $transaction->type && $transaction->totalAdjusted() > 0) {
                throw ValidationException::withMessages(['type' => __('supplier_financial.change_type_not_allowed_after_settlement')]);
            }
        }

        return true;
    }
}
