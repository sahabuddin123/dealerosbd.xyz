<?php

namespace App;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class DealershipCompany extends Model
{
    use SoftDeletes;

    protected $table = 'dealership_companies';

    protected $guarded = ['id'];

    public function supplier()
    {
        return $this->belongsTo(\App\Contact::class, 'supplier_id');
    }

    public function brands()
    {
        return $this->hasMany(\App\Brands::class, 'company_id');
    }

    public function products()
    {
        return $this->hasMany(\App\Product::class, 'company_id');
    }

    public function transactions()
    {
        return $this->hasMany(\App\Transaction::class, 'company_id');
    }

    public function claims()
    {
        return $this->hasMany(\App\DealershipClaim::class, 'company_id');
    }

    public static function forDropdown($business_id, $show_none = false, $prepend_all = false)
    {
        $query = self::where('business_id', $business_id)->where('is_active', 1);

        $companies = $query->orderBy('name', 'asc')->pluck('name', 'id');

        if ($prepend_all) {
            $companies->prepend(__('lang_v1.all'), '');
        } elseif ($show_none) {
            $companies->prepend(__('lang_v1.none'), '');
        }

        return $companies;
    }
}
