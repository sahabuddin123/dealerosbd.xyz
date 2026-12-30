<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class DealershipClaimSettlementItem extends Model
{
    protected $table = 'dealership_claim_settlement_items';

    protected $guarded = ['id'];

    public function settlement()
    {
        return $this->belongsTo(\App\DealershipClaimSettlement::class, 'settlement_id');
    }

    public function product()
    {
        return $this->belongsTo(\App\Product::class, 'product_id');
    }

    public function variation()
    {
        return $this->belongsTo(\App\Variation::class, 'variation_id');
    }
}
