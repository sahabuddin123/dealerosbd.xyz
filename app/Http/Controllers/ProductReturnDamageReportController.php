<?php

namespace App\Http\Controllers;

use App\Product;
use App\ProductReturn;
use App\ProductDamage;
use App\DamageReason;
use App\BusinessLocation;
use App\Contact;
use App\Category;
use App\Brands;
use App\User;
use Illuminate\Http\Request;
use Yajra\DataTables\Facades\DataTables;

class ProductReturnDamageReportController extends Controller
{
    /**
     * Product Return Report
     */
    public function returnReport()
    {
        if (!auth()->user()->can('product_return.report')) {
            abort(403, 'Unauthorized action.');
        }

        $business_id = request()->session()->get('user.business_id');

        if (request()->ajax()) {
            $returns = ProductReturn::with(['product', 'variation', 'location', 'invoice', 'created_by_user'])
                ->where('business_id', $business_id)
                ->select([
                    'product_returns.id',
                    'product_returns.return_no',
                    'product_returns.created_at',
                    'product_returns.product_id',
                    'product_returns.variation_id',
                    'product_returns.location_id',
                    'product_returns.invoice_id',
                    'product_returns.quantity',
                    'product_returns.total_cost',
                    'product_returns.created_by',
                ]);

            $permitted_locations = auth()->user()->permitted_locations();
            if ($permitted_locations != 'all') {
                $returns->whereIn('product_returns.location_id', $permitted_locations);
            }

            // Apply filters
            if (request()->has('date_from') && !empty(request()->get('date_from'))) {
                $returns->whereDate('product_returns.created_at', '>=', request()->get('date_from'));
            }
            if (request()->has('date_to') && !empty(request()->get('date_to'))) {
                $returns->whereDate('product_returns.created_at', '<=', request()->get('date_to'));
            }
            if (request()->has('location_id') && !empty(request()->get('location_id'))) {
                $returns->where('product_returns.location_id', request()->get('location_id'));
            }
            if (request()->has('product_id') && !empty(request()->get('product_id'))) {
                $returns->where('product_returns.product_id', request()->get('product_id'));
            }
            if (request()->has('user_id') && !empty(request()->get('user_id'))) {
                $returns->where('product_returns.created_by', request()->get('user_id'));
            }

            return DataTables::of($returns)
                ->addColumn('product_name', function ($row) {
                    return $row->product->name ?? '-';
                })
                ->addColumn('invoice_no', function ($row) {
                    return $row->invoice->invoice_no ?? '-';
                })
                ->addColumn('created_by_user_name', function ($row) {
                    return $row->created_by_user->full_name ?? '-';
                })
                ->rawColumns([''])
                ->make(true);
        }

        $locations = BusinessLocation::where('business_id', $business_id)->get();
        $products = Product::where('business_id', $business_id)->get();
        $users = User::where('business_id', $business_id)->get();

        return view('product_return_damage_reports.return_report', compact('locations', 'products', 'users'));
    }

    /**
     * Product Damage Report
     */
    public function damageReport()
    {
        if (!auth()->user()->can('product_damage.report')) {
            abort(403, 'Unauthorized action.');
        }

        $business_id = request()->session()->get('user.business_id');

        if (request()->ajax()) {
            $damages = ProductDamage::with(['product', 'variation', 'location', 'reason', 'created_by_user', 'approved_by_user'])
                ->where('business_id', $business_id)
                ->select([
                    'product_damages.id',
                    'product_damages.damage_no',
                    'product_damages.created_at',
                    'product_damages.product_id',
                    'product_damages.variation_id',
                    'product_damages.location_id',
                    'product_damages.quantity',
                    'product_damages.total_cost',
                    'product_damages.reason_id',
                    'product_damages.status',
                    'product_damages.created_by',
                    'product_damages.approved_by',
                ]);

            $permitted_locations = auth()->user()->permitted_locations();
            if ($permitted_locations != 'all') {
                $damages->whereIn('product_damages.location_id', $permitted_locations);
            }

            // Apply filters
            if (request()->has('date_from') && !empty(request()->get('date_from'))) {
                $damages->whereDate('product_damages.created_at', '>=', request()->get('date_from'));
            }
            if (request()->has('date_to') && !empty(request()->get('date_to'))) {
                $damages->whereDate('product_damages.created_at', '<=', request()->get('date_to'));
            }
            if (request()->has('location_id') && !empty(request()->get('location_id'))) {
                $damages->where('product_damages.location_id', request()->get('location_id'));
            }
            if (request()->has('product_id') && !empty(request()->get('product_id'))) {
                $damages->where('product_damages.product_id', request()->get('product_id'));
            }
            if (request()->has('reason_id') && !empty(request()->get('reason_id'))) {
                $damages->where('product_damages.reason_id', request()->get('reason_id'));
            }
            if (request()->has('status') && !empty(request()->get('status'))) {
                $damages->where('product_damages.status', request()->get('status'));
            }
            if (request()->has('user_id') && !empty(request()->get('user_id'))) {
                $damages->where('product_damages.created_by', request()->get('user_id'));
            }

            return DataTables::of($damages)
                ->addColumn('product_name', function ($row) {
                    return $row->product->name ?? '-';
                })
                ->addColumn('reason_name', function ($row) {
                    return $row->reason->name ?? $row->custom_reason ?? '-';
                })
                ->addColumn('created_by_user_name', function ($row) {
                    return $row->created_by_user->full_name ?? '-';
                })
                ->addColumn('status_badge', function ($row) {
                    $colors = [
                        'pending' => 'warning',
                        'approved' => 'success',
                        'rejected' => 'danger',
                    ];
                    $color = $colors[$row->status] ?? 'secondary';
                    return '<span class="label label-' . $color . '">' . ucfirst($row->status) . '</span>';
                })
                ->rawColumns(['status_badge'])
                ->make(true);
        }

        $locations = BusinessLocation::where('business_id', $business_id)->get();
        $products = Product::where('business_id', $business_id)->get();
        $reasons = DamageReason::where('status', 'active')->get();
        $users = User::where('business_id', $business_id)->get();

        return view('product_return_damage_reports.damage_report', compact('locations', 'products', 'reasons', 'users'));
    }
}
