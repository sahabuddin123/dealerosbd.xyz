<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class ProductDamage extends Model
{
    /**
     * The attributes that aren't mass assignable.
     *
     * @var array
     */
    protected $guarded = ['id'];

    /**
     * The attributes that should be cast to native types.
     *
     * @var array
     */
    protected $casts = [];

    public function business()
    {
        return $this->belongsTo(\App\Business::class);
    }

    public function location()
    {
        return $this->belongsTo(\App\BusinessLocation::class, 'location_id');
    }

    public function invoice()
    {
        return $this->belongsTo(\App\Transaction::class, 'invoice_id');
    }

    public function sell_line()
    {
        return $this->belongsTo(\App\TransactionSellLine::class, 'sell_line_id');
    }

    public function product()
    {
        return $this->belongsTo(\App\Product::class);
    }

    public function variation()
    {
        return $this->belongsTo(\App\Variation::class);
    }

    public function reason()
    {
        return $this->belongsTo(\App\DamageReason::class, 'reason_id');
    }

    public function created_by_user()
    {
        return $this->belongsTo(\App\User::class, 'created_by');
    }

    public function approved_by_user()
    {
        return $this->belongsTo(\App\User::class, 'approved_by');
    }
}
