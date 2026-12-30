<?php

namespace App;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class DealershipClaim extends Model
{
    use SoftDeletes;

    protected $table = 'dealership_claims';

    protected $guarded = ['id'];

    public function company()
    {
        return $this->belongsTo(\App\DealershipCompany::class, 'company_id');
    }

    public function dsr()
    {
        return $this->belongsTo(\App\User::class, 'dsr_user_id');
    }

    public function contact()
    {
        return $this->belongsTo(\App\Contact::class, 'contact_id');
    }

    public function lines()
    {
        return $this->hasMany(\App\DealershipClaimLine::class, 'claim_id');
    }

    public function creator()
    {
        return $this->belongsTo(\App\User::class, 'created_by');
    }
}
