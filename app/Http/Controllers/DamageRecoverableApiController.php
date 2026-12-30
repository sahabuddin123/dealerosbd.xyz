<?php

namespace App\Http\Controllers;

use App\DamageRecoverable;
use App\DamageRecoverableAdjustment;
use Illuminate\Http\Request;

class DamageRecoverableApiController extends Controller
{
    public function dashboardStats(Request $request)
    {
        $business_id = $request->session()->get('user.business_id');
        $stats = app(\App\Http\Controllers\DamageRecoverableController::class)->apiDashboardStats($request)->getData(true);
        return response()->json($stats);
    }

    public function availableRecoverable(Request $request)
    {
        return app(\App\Http\Controllers\DamageRecoverableController::class)->apiAvailableRecoverable($request);
    }

    public function pendingRecoverables(Request $request)
    {
        return app(\App\Http\Controllers\DamageRecoverableController::class)->apiPendingRecoverables($request);
    }

    public function adjustmentHistory(Request $request)
    {
        return app(\App\Http\Controllers\DamageRecoverableController::class)->apiAdjustmentHistory($request);
    }
}
