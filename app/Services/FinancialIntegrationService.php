<?php

namespace App\Services;

use App\Contact;
use App\Services\SupplierFinancialService;
use App\Transaction;
use Illuminate\Validation\ValidationException;

class FinancialIntegrationService
{
    public const SUB_TYPE_COMPANY_DISCOUNT = 'company_discount';
    public const SUB_TYPE_DAMAGE_RECOVERABLE = 'damage_recoverable';

    protected SupplierFinancialService $supplierFinancialService;

    public function __construct(SupplierFinancialService $supplierFinancialService)
    {
        $this->supplierFinancialService = $supplierFinancialService;
    }

    public function syncCompanyDiscount(Transaction $transaction, array $payload = [])
    {
        $companyDiscountAmount = (float) ($transaction->company_discount_amount ?? 0);
        if ($companyDiscountAmount <= 0) {
            return $this->reverseCompanyDiscount($transaction, $payload);
        }

        $supplierId = $this->resolveSupplierId($transaction);
        if (empty($supplierId)) {
            return null;
        }

        return $this->createOrUpdateIntegrationTransaction(
            $transaction,
            self::SUB_TYPE_COMPANY_DISCOUNT,
            $supplierId,
            $companyDiscountAmount,
            $payload
        );
    }

    public function updateCompanyDiscount(Transaction $transaction, array $payload = [])
    {
        return $this->syncCompanyDiscount($transaction, $payload);
    }

    public function reverseCompanyDiscount(Transaction $transaction, array $payload = [])
    {
        return $this->reverseIntegrationTransaction($transaction, self::SUB_TYPE_COMPANY_DISCOUNT, $payload);
    }

    public function restoreCompanyDiscount(Transaction $transaction, array $payload = [])
    {
        return $this->syncCompanyDiscount($transaction, $payload);
    }

    public function syncDamageRecoverable(Transaction $transaction, array $payload = [])
    {
        $damageAmount = (float) ($transaction->products_damage_amount ?? 0);
        if ($damageAmount <= 0) {
            return $this->reverseDamageRecoverable($transaction, $payload);
        }

        $supplierId = $this->resolveSupplierId($transaction);
        if (empty($supplierId)) {
            return null;
        }

        return $this->createOrUpdateIntegrationTransaction(
            $transaction,
            self::SUB_TYPE_DAMAGE_RECOVERABLE,
            $supplierId,
            $damageAmount,
            $payload
        );
    }

    public function updateDamageRecoverable(Transaction $transaction, array $payload = [])
    {
        return $this->syncDamageRecoverable($transaction, $payload);
    }

    public function reverseDamageRecoverable(Transaction $transaction, array $payload = [])
    {
        return $this->reverseIntegrationTransaction($transaction, self::SUB_TYPE_DAMAGE_RECOVERABLE, $payload);
    }

    public function restoreDamageRecoverable(Transaction $transaction, array $payload = [])
    {
        return $this->syncDamageRecoverable($transaction, $payload);
    }

    protected function createOrUpdateIntegrationTransaction(Transaction $transaction, string $subType, int $supplierId, float $amount, array $payload = [])
    {
        $existing = $this->findIntegrationTransaction($transaction, $subType, $supplierId);
        $data = [
            'business_id' => $transaction->business_id,
            'supplier_id' => $supplierId,
            'related_transaction_id' => $transaction->id,
            'type' => 'credit',
            'sub_type' => $subType,
            'amount' => $amount,
            'operation_date' => $transaction->transaction_date ?? now(),
            'reference_no' => $payload['reference_no'] ?? $this->buildReference($transaction, $subType),
            'remarks' => $payload['remarks'] ?? null,
            'created_by' => $payload['created_by'] ?? $transaction->created_by ?? null,
        ];

        if ($existing) {
            return $this->supplierFinancialService->updateTransaction($existing->id, $data);
        }

        return $this->supplierFinancialService->createTransaction($data);
    }

    protected function reverseIntegrationTransaction(Transaction $transaction, string $subType, array $payload = [])
    {
        $supplierId = $this->resolveSupplierId($transaction);
        if (empty($supplierId)) {
            return null;
        }

        $existing = $this->findIntegrationTransaction($transaction, $subType, $supplierId);
        if (empty($existing)) {
            return null;
        }

        return $this->supplierFinancialService->deleteTransaction($existing->id, $payload);
    }

    protected function findIntegrationTransaction(Transaction $transaction, string $subType, int $supplierId)
    {
        return $this->supplierFinancialService->findExistingTransaction([
            'business_id' => $transaction->business_id,
            'supplier_id' => $supplierId,
            'related_transaction_id' => $transaction->id,
            'sub_type' => $subType,
            'exclude_deleted' => true,
        ]);
    }

    protected function resolveSupplierId(Transaction $transaction)
    {
        if (! empty($transaction->supplier_id)) {
            return $transaction->supplier_id;
        }

        if (empty($transaction->contact_id)) {
            return null;
        }

        $contact = Contact::find($transaction->contact_id);
        if (empty($contact)) {
            return null;
        }

        if (in_array($contact->type, ['supplier', 'both'], true)) {
            return $contact->id;
        }

        return null;
    }

    protected function buildReference(Transaction $transaction, string $subType)
    {
        return sprintf('%s-%s-%s', $subType, $transaction->id, $transaction->invoice_no ?? $transaction->ref_no ?? time());
    }
}
