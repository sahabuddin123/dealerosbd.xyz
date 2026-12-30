<?php

namespace App;

use App\Business;
use App\Contact;
use App\SupplierFinancialAdjustment;
use App\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class SupplierFinancialTransaction extends Model
{
    use SoftDeletes;

    protected $table = 'supplier_financial_transactions';

    protected $fillable = [
        'business_id',
        'supplier_id',
        'related_transaction_id',
        'type',
        'sub_type',
        'amount',
        'operation_date',
        'reference_no',
        'remarks',
        'created_by',
    ];

    protected $casts = [
        'operation_date' => 'datetime',
    ];

    public function supplier()
    {
        return $this->belongsTo(Contact::class, 'supplier_id');
    }

    public function business()
    {
        return $this->belongsTo(Business::class, 'business_id');
    }

    public function sourceAdjustments()
    {
        return $this->hasMany(SupplierFinancialAdjustment::class, 'source_financial_transaction_id');
    }

    public function targetAdjustments()
    {
        return $this->hasMany(SupplierFinancialAdjustment::class, 'target_financial_transaction_id');
    }

    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function totalAdjusted()
    {
        return (float) $this->sourceAdjustments()->sum('adjusted_amount') + (float) $this->targetAdjustments()->sum('adjusted_amount');
    }

    public function remainingAmount()
    {
        return max(0, (float) $this->amount - $this->totalAdjusted());
    }

    public function scopeForBusiness($query, int $business_id)
    {
        return $query->where('business_id', $business_id);
    }

    public function scopeForSupplier($query, int $supplier_id)
    {
        return $query->where('supplier_id', $supplier_id);
    }

    public function scopeNotCancelled($query)
    {
        return $query->where('sub_type', '<>', 'cancelled');
    }

    public function isCancelled()
    {
        return $this->sub_type === 'cancelled';
    }

    public function isSettled()
    {
        return $this->remainingAmount() <= 0 && $this->totalAdjusted() > 0;
    }

    public function getStatusAttribute($value)
    {
        $adjusted = $this->totalAdjusted();

        if ($adjusted <= 0) {
            return 'pending';
        }

        if ($adjusted >= $this->amount) {
            return 'adjusted';
        }

        return 'partial';
    }
}
