<?php

namespace App\Events;

use App\SupplierFinancialTransaction;
use Illuminate\Queue\SerializesModels;

class SupplierFinancialTransactionUpdated
{
    use SerializesModels;

    public $supplierFinancialTransaction;
    public $payload;

    public function __construct(SupplierFinancialTransaction $supplierFinancialTransaction, array $payload = [])
    {
        $this->supplierFinancialTransaction = $supplierFinancialTransaction;
        $this->payload = $payload;
    }
}
