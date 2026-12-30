<?php

namespace App\Events;

use App\SupplierFinancialTransaction;
use Illuminate\Queue\SerializesModels;

class SupplierFinancialTransactionReversed
{
    use SerializesModels;

    public $supplierFinancialTransaction;
    public $reversedAmount;
    public $payload;

    public function __construct(SupplierFinancialTransaction $supplierFinancialTransaction, float $reversedAmount, array $payload = [])
    {
        $this->supplierFinancialTransaction = $supplierFinancialTransaction;
        $this->reversedAmount = $reversedAmount;
        $this->payload = $payload;
    }
}
