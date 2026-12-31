<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class FreeGoodsSettlement extends Model
{
    protected $table = 'free_goods_settlements';

    protected $guarded = ['id'];

    protected $casts = [
        'returned_quantity' => 'float',
        'unit_dp' => 'float',
        'total_value' => 'float',
        'settlement_amount' => 'float',
    ];

    public function company()
    {
        return $this->belongsTo(\App\DealershipCompany::class, 'company_id');
    }

    public function product()
    {
        return $this->belongsTo(\App\Product::class, 'product_id');
    }

    public function variation()
    {
        return $this->belongsTo(\App\Variation::class, 'variation_id');
    }

    public function location()
    {
        return $this->belongsTo(\App\BusinessLocation::class, 'location_id');
    }

    public function createdByUser()
    {
        return $this->belongsTo(\App\User::class, 'created_by');
    }
}
