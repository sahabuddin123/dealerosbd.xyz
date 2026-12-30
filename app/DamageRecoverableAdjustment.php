<?php


namespace App;

use Illuminate\Database\Eloquent\Model;
use App\Transaction;
use App\User;

class DamageRecoverableAdjustment extends Model
{
    protected $table = 'damage_recoverable_adjustments';

    protected $fillable = [
        'damage_recoverable_id',
        'purchase_transaction_id',
        'adjusted_amount',
        'adjustment_date',
        'created_by',
        'remarks'
    ];

    public function recoverable()
    {
        return $this->belongsTo(DamageRecoverable::class, 'damage_recoverable_id');
    }

    public function purchaseTransaction()
    {
        return $this->belongsTo(Transaction::class, 'purchase_transaction_id');
    }

    public function createdByUser()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}

