<?php

namespace App;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class DealershipClaimSettlement extends Model
{
    use SoftDeletes;

    protected $table = 'dealership_claim_settlements';

    protected $guarded = ['id'];

    protected $casts = [
        'replacement_items' => 'array',
        'items_detail' => 'array',
        'settlement_date' => 'date',
        'credit_note_date' => 'date',
        'credit_note_expiry_date' => 'date',
        'expiry_date' => 'date',
        'applied_at' => 'datetime',
        'confirmed_at' => 'datetime',
        'reversed_at' => 'datetime',
    ];

    public function getProviderAttribute()
    {
        return $this->attributes['mobile_banking_provider'] ?? ($this->attributes['provider'] ?? null);
    }

    public function setProviderAttribute($value)
    {
        $this->attributes['mobile_banking_provider'] = $value;
        $this->attributes['provider'] = $value;
    }

    public function getExpiryDateAttribute()
    {
        return $this->attributes['credit_note_expiry_date'] ?? ($this->attributes['expiry_date'] ?? null);
    }

    public function setExpiryDateAttribute($value)
    {
        $this->attributes['credit_note_expiry_date'] = $value;
        $this->attributes['expiry_date'] = $value;
    }

    public function company()
    {
        return $this->belongsTo(\App\DealershipCompany::class, 'company_id');
    }

    public function claim()
    {
        return $this->belongsTo(\App\DealershipClaim::class, 'claim_id');
    }

    public function account()
    {
        return $this->belongsTo(\App\Account::class, 'payment_account_id');
    }

    public function creator()
    {
        return $this->belongsTo(\App\User::class, 'created_by');
    }

    public function reverser()
    {
        return $this->belongsTo(\App\User::class, 'reversed_by');
    }

    public function appliedBy()
    {
        return $this->belongsTo(\App\User::class, 'applied_by');
    }

    public function confirmedBy()
    {
        return $this->belongsTo(\App\User::class, 'confirmed_by');
    }

    public function purchase()
    {
        return $this->belongsTo(\App\Transaction::class, 'purchase_id');
    }

    public function items()
    {
        return $this->hasMany(\App\DealershipClaimSettlementItem::class, 'settlement_id');
    }

    public function scopeActive($query)
    {
        return $query->where('status', '!=', 'reversed');
    }

    public function scopeConfirmedActive($query)
    {
        return $query->whereIn('status', ['received', 'applied']);
    }

    public function scopePending($query)
    {
        return $query->where('status', 'pending_inventory_confirmation');
    }

    public function scopeReversed($query)
    {
        return $query->where('status', 'reversed');
    }
}
