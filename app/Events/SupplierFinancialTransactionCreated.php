<?php

namespace App\Events;

use App\SupplierFinancialTransaction;
use Illuminate\Queue\SerializesModels;

class SupplierFinancialTransactionCreated
{
    use SerializesModels;

    public $supplierFinancialTransaction;

    public function __construct(SupplierFinancialTransaction $supplierFinancialTransaction)
    {
        $this->supplierFinancialTransaction = $supplierFinancialTransaction;
    }
}
