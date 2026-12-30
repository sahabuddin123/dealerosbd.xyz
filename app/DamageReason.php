<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class DamageReason extends Model
{
    /**
     * The attributes that aren't mass assignable.
     *
     * @var array
     */
    protected $guarded = ['id'];

    protected $table = 'damage_reasons';

    public function damages()
    {
        return $this->hasMany(\App\ProductDamage::class, 'reason_id');
    }
}
