<?php

namespace App;

use App\Contact;
use App\SupplierFinancialTransaction;
use Illuminate\Database\Eloquent\Model;

class SupplierFinancialAdjustment extends Model
{
    protected $table = 'supplier_financial_adjustments';

    protected $guarded = ['id'];

    protected $casts = [
        'adjustment_date' => 'datetime',
    ];

    public function sourceTransaction()
    {
        return $this->belongsTo(SupplierFinancialTransaction::class, 'source_financial_transaction_id');
    }

    public function targetTransaction()
    {
        return $this->belongsTo(SupplierFinancialTransaction::class, 'target_financial_transaction_id');
    }

    public function supplier()
    {
        return $this->belongsTo(Contact::class, 'supplier_id');
    }

    public function createdBy()
    {
        return $this->belongsTo(\App\User::class, 'created_by');
    }
}
