<?php

namespace App;

use Illuminate\Database\Eloquent\Model;
use App\DamageRecoverableHistory;
use App\Contact;
use App\Transaction;
use App\User;

class DamageRecoverable extends Model
{
    protected $table = 'damage_recoverables';

    protected $fillable = [
        'business_id',
        'transaction_id',
        'invoice_no',
        'customer_id',
        'damage_amount',
        'status',
        'created_by',
        'notes'
    ];

    const STATUS_PENDING = 'Pending';
    const STATUS_PARTIALLY = 'Partially Adjusted';
    const STATUS_ADJUSTED = 'Adjusted';

    public function adjustments()
    {
        return $this->hasMany(DamageRecoverableAdjustment::class, 'damage_recoverable_id');
    }

    public function customer()
    {
        return $this->belongsTo(Contact::class, 'customer_id');
    }

    public function transaction()
    {
        return $this->belongsTo(Transaction::class, 'transaction_id');
    }

    public function createdByUser()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function totalAdjusted()
    {
        return (float) $this->adjustments()->sum('adjusted_amount');
    }

    public function remainingAmount()
    {
        return max(0, (float) $this->damage_amount - $this->totalAdjusted());
    }

    public function getStatusAttribute($value)
    {
        $adjusted = $this->totalAdjusted();
        if ($adjusted <= 0) {
            return self::STATUS_PENDING;
        }

        if ($adjusted >= $this->damage_amount) {
            return self::STATUS_ADJUSTED;
        }

        return self::STATUS_PARTIALLY;
    }

    protected static function booted()
    {
        static::updating(function ($model) {
            if ($model->isDirty('damage_amount')) {
                try {
                    DamageRecoverableHistory::create([
                        'damage_recoverable_id' => $model->id,
                        'previous_damage_amount' => $model->getOriginal('damage_amount'),
                        'new_damage_amount' => $model->damage_amount,
                        'changed_by' => auth()->id() ?? null,
                        'remarks' => 'damage_amount updated',
                    ]);
                } catch (\Exception $e) {
                    // do not block the update on history write failure
                }
            }
        });
    }
}
