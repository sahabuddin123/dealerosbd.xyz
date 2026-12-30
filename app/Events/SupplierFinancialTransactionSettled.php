<?php

namespace App\Events;

use App\SupplierFinancialTransaction;
use Illuminate\Queue\SerializesModels;

class SupplierFinancialTransactionSettled
{
    use SerializesModels;

    public $supplierFinancialTransaction;
    public $settlementAmount;
    public $payload;

    public function __construct(SupplierFinancialTransaction $supplierFinancialTransaction, float $settlementAmount, array $payload = [])
    {
        $this->supplierFinancialTransaction = $supplierFinancialTransaction;
        $this->settlementAmount = $settlementAmount;
        $this->payload = $payload;
    }
}
