<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class DealershipClaimLine extends Model
{
    protected $table = 'dealership_claim_lines';

    protected $guarded = ['id'];

    public function claim()
    {
        return $this->belongsTo(\App\DealershipClaim::class, 'claim_id');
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
