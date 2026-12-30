<?php

namespace App\Utils;

use App\ProductReturn;
use App\ProductDamage;
use Carbon\Carbon;

class DashboardProductReturnDamageUtil extends Util
{
    /**
     * Get today's returns summary
     */
    public function getTodaysReturns($business_id, $location_id = null)
    {
        $query = ProductReturn::where('business_id', $business_id)
            ->whereDate('created_at', Carbon::today());

        if (!is_null($location_id)) {
            $query->where('location_id', $location_id);
        }

        return [
            'count' => $query->count(),
            'total_qty' => (clone $query)->sum('quantity'),
            'total_value' => (clone $query)->sum('total_cost'),
        ];
    }

    /**
     * Get today's damages summary
     */
    public function getTodaysDamages($business_id, $location_id = null)
    {
        $query = ProductDamage::where('business_id', $business_id)
            ->where('status', 'approved')
            ->whereDate('created_at', Carbon::today());

        if (!is_null($location_id)) {
            $query->where('location_id', $location_id);
        }

        return [
            'count' => $query->count(),
            'total_qty' => (clone $query)->sum('quantity'),
            'total_cost' => (clone $query)->sum('total_cost'),
        ];
    }

    /**
     * Get monthly returns summary
     */
    public function getMonthlyReturns($business_id, $location_id = null, $month = null, $year = null)
    {
        if (is_null($month)) {
            $month = Carbon::now()->month;
        }
        if (is_null($year)) {
            $year = Carbon::now()->year;
        }

        $query = ProductReturn::where('business_id', $business_id)
            ->whereMonth('created_at', $month)
            ->whereYear('created_at', $year);

        if (!is_null($location_id)) {
            $query->where('location_id', $location_id);
        }

        return [
            'count' => $query->count(),
            'total_qty' => (clone $query)->sum('quantity'),
            'total_value' => (clone $query)->sum('total_cost'),
        ];
    }

    /**
     * Get monthly damages summary
     */
    public function getMonthlyDamages($business_id, $location_id = null, $month = null, $year = null)
    {
        if (is_null($month)) {
            $month = Carbon::now()->month;
        }
        if (is_null($year)) {
            $year = Carbon::now()->year;
        }

        $query = ProductDamage::where('business_id', $business_id)
            ->where('status', 'approved')
            ->whereMonth('created_at', $month)
            ->whereYear('created_at', $year);

        if (!is_null($location_id)) {
            $query->where('location_id', $location_id);
        }

        return [
            'count' => $query->count(),
            'total_qty' => (clone $query)->sum('quantity'),
            'total_cost' => (clone $query)->sum('total_cost'),
        ];
    }

    /**
     * Get pending damages count
     */
    public function getPendingDamagesCount($business_id, $location_id = null)
    {
        $query = ProductDamage::where('business_id', $business_id)
            ->where('status', 'pending');

        if (!is_null($location_id)) {
            $query->where('location_id', $location_id);
        }

        return $query->count();
    }

    /**
     * Get product with most returns
     */
    public function getTopReturnProducts($business_id, $location_id = null, $limit = 5)
    {
        $query = ProductReturn::where('business_id', $business_id)
            ->select('product_id', \DB::raw('SUM(quantity) as total_qty'))
            ->groupBy('product_id')
            ->orderByDesc('total_qty')
            ->limit($limit);

        if (!is_null($location_id)) {
            $query->where('location_id', $location_id);
        }

        return $query->with('product')->get();
    }

    /**
     * Get product with most damages
     */
    public function getTopDamageProducts($business_id, $location_id = null, $limit = 5)
    {
        $query = ProductDamage::where('business_id', $business_id)
            ->where('status', 'approved')
            ->select('product_id', \DB::raw('SUM(quantity) as total_qty'))
            ->groupBy('product_id')
            ->orderByDesc('total_qty')
            ->limit($limit);

        if (!is_null($location_id)) {
            $query->where('location_id', $location_id);
        }

        return $query->with('product')->get();
    }

    /**
     * Get damage reasons summary
     */
    public function getDamageReasonsSummary($business_id, $location_id = null, $limit = 5)
    {
        $query = ProductDamage::where('business_id', $business_id)
            ->where('status', 'approved')
            ->select('reason_id', \DB::raw('COUNT(*) as count'), \DB::raw('SUM(quantity) as total_qty'))
            ->groupBy('reason_id')
            ->orderByDesc('count')
            ->limit($limit);

        if (!is_null($location_id)) {
            $query->where('location_id', $location_id);
        }

        return $query->with('reason')->get();
    }
}
