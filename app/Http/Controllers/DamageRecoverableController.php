<?php

namespace App\Http\Controllers;

use App\DamageRecoverable;
use App\DamageRecoverableAdjustment;
use App\Business;
use App\BusinessLocation;
use App\Contact;
use App\Transaction;
use App\User;
use App\Services\DamageRecoverableService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Yajra\DataTables\Facades\DataTables;

class DamageRecoverableController extends Controller
{
    protected $damageRecoverableService;

    public function __construct(DamageRecoverableService $damageRecoverableService)
    {
        $this->damageRecoverableService = $damageRecoverableService;
    }

    public function index()
    {
        if (! auth()->user()->can('damage_recoverable.view')) {
            abort(403, 'Unauthorized action.');
        }

        $business_id = request()->session()->get('user.business_id');
        $stats = $this->dashboardStats($business_id);

        return view('damage_recoverables.index', compact('stats'));
    }

    public function listPage()
    {
        if (! auth()->user()->can('damage_recoverable.view')) {
            abort(403, 'Unauthorized action.');
        }

        $business_id = request()->session()->get('user.business_id');
        $customer_ids = DamageRecoverable::where('business_id', $business_id)->pluck('customer_id')->unique()->filter()->all();
        $customers = Contact::whereIn('id', $customer_ids)->select('id', 'name')->orderBy('name')->get();

        $created_by_ids = DamageRecoverable::where('business_id', $business_id)->pluck('created_by')->unique()->filter()->all();
        $users = User::whereIn('id', $created_by_ids)->select('id', 'first_name', 'last_name')->orderBy('first_name')->get();

        $statuses = [
            DamageRecoverable::STATUS_PENDING => 'Pending',
            DamageRecoverable::STATUS_PARTIALLY => 'Partially Adjusted',
            DamageRecoverable::STATUS_ADJUSTED => 'Adjusted',
        ];

        $stats = $this->dashboardStats($business_id);

        return view('damage_recoverables.list', compact('customers', 'users', 'statuses', 'stats'));
    }

    public function list(Request $request)
    {
        if (! auth()->user()->can('damage_recoverable.view')) {
            abort(403, 'Unauthorized action.');
        }

        $business_id = $request->session()->get('user.business_id');
        $query = DamageRecoverable::query()
            ->with(['adjustments' => function ($q) {
                $q->select('id', 'damage_recoverable_id', 'adjusted_amount', 'adjustment_date', 'created_by');
            }, 'customer', 'transaction', 'createdByUser'])
            ->where('business_id', $business_id)
            ->select('damage_recoverables.*');

        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where(function ($q) use ($search) {
                $q->where('invoice_no', 'like', "%{$search}%")
                    ->orWhereHas('customer', function ($c) use ($search) {
                        $c->where('name', 'like', "%{$search}%");
                    })
                    ->orWhereHas('createdByUser', function ($u) use ($search) {
                        $u->where('username', 'like', "%{$search}%")
                            ->orWhere('first_name', 'like', "%{$search}%")
                            ->orWhere('last_name', 'like', "%{$search}%");
                    });
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        if ($request->filled('customer_id')) {
            $query->where('customer_id', $request->input('customer_id'));
        }

        if ($request->filled('created_by')) {
            $query->where('created_by', $request->input('created_by'));
        }

        if ($request->filled('date_from')) {
            $query->whereDate('created_at', '>=', $request->input('date_from'));
        }

        if ($request->filled('date_to')) {
            $query->whereDate('created_at', '<=', $request->input('date_to'));
        }

        return DataTables::of($query)
            ->addColumn('invoice_no', function ($row) {
                return $row->invoice_no ?? '-';
            })
            ->addColumn('date', function ($row) {
                return $row->created_at ? $row->created_at->format('Y-m-d') : '-';
            })
            ->addColumn('customer', function ($row) {
                return $row->customer->name ?? '-';
            })
            ->addColumn('damage_amount', function ($row) {
                return number_format((float) $row->damage_amount, 2);
            })
            ->addColumn('adjusted_amount', function ($row) {
                return number_format((float) $row->totalAdjusted(), 2);
            })
            ->addColumn('remaining_amount', function ($row) {
                return number_format((float) $row->remainingAmount(), 2);
            })
            ->addColumn('status', function ($row) {
                if ($row->status === DamageRecoverable::STATUS_PENDING) {
                    return '<span class="badge bg-warning">'.$row->status.'</span>';
                }
                if ($row->status === DamageRecoverable::STATUS_PARTIALLY) {
                    return '<span class="badge bg-info">'.$row->status.'</span>';
                }
                return '<span class="badge bg-success">'.$row->status.'</span>';
            })
            ->addColumn('days_pending', function ($row) {
                return $row->created_at ? now()->diffInDays($row->created_at) : 0;
            })
            ->addColumn('created_by', function ($row) {
                return $row->createdByUser ? trim($row->createdByUser->first_name.' '.$row->createdByUser->last_name) : '-';
            })
            ->addColumn('actions', function ($row) {
                return '<a href="'.route('damage-recoverables.show', $row->id).'" class="btn btn-xs btn-primary">'.__('messages.view').'</a>';
            })
            ->rawColumns(['actions', 'status'])
            ->make(true);
    }

    public function show($id)
    {
        if (! auth()->user()->can('damage_recoverable.view')) {
            abort(403, 'Unauthorized action.');
        }

        $business_id = request()->session()->get('user.business_id');
        $recoverable = DamageRecoverable::with([
                'adjustments.purchaseTransaction:id,ref_no,transaction_date',
                'customer:id,name',
                'createdByUser:id,first_name,last_name',
                'transaction:id,ref_no,transaction_date'
            ])
            ->where('business_id', $business_id)
            ->findOrFail($id);

        $auditHistory = DB::table('damage_recoverable_histories as h')
            ->leftJoin('users as u', 'u.id', '=', 'h.changed_by')
            ->where('h.damage_recoverable_id', $id)
            ->orderByDesc('h.created_at')
            ->get([
                'h.previous_damage_amount',
                'h.new_damage_amount',
                'h.remarks',
                'h.created_at',
                'u.first_name',
                'u.last_name'
            ]);

        $timeline = [];
        $timeline[] = [
            'title' => 'Invoice Created',
            'date' => $recoverable->created_at ? $recoverable->created_at->format('Y-m-d') : null,
            'description' => 'Damage recoverable record created.',
            'type' => 'created',
        ];

        foreach ($recoverable->adjustments->sortBy('adjustment_date') as $adjustment) {
            $timeline[] = [
                'title' => 'Purchase Adjustment',
                'date' => $adjustment->adjustment_date ? $adjustment->adjustment_date->format('Y-m-d') : null,
                'description' => number_format((float) $adjustment->adjusted_amount, 2) . ' adjusted against purchase ' . ($adjustment->purchaseTransaction->ref_no ?? '-'),
                'type' => 'adjusted',
            ];
        }

        if ($recoverable->remainingAmount() <= 0) {
            $timeline[] = [
                'title' => 'Fully Adjusted',
                'date' => $recoverable->adjustments->max('adjustment_date') ? $recoverable->adjustments->max('adjustment_date')->format('Y-m-d') : null,
                'description' => 'Recoverable amount fully offset by purchase adjustments.',
                'type' => 'completed',
            ];
        }

        return view('damage_recoverables.show', compact('recoverable', 'timeline', 'auditHistory'));
    }

    public function adjustmentsHistory(Request $request)
    {
        if (! auth()->user()->can('damage_recoverable.view')) {
            abort(403, 'Unauthorized action.');
        }

        $business_id = $request->session()->get('user.business_id');
        $query = DamageRecoverableAdjustment::query()
            ->with(['recoverable.customer', 'purchaseTransaction', 'createdByUser'])
            ->whereHas('recoverable', function ($q) use ($business_id) {
                $q->where('business_id', $business_id);
            })
            ->select('damage_recoverable_adjustments.*');

        return DataTables::of($query)
            ->addColumn('purchase_invoice', function ($row) {
                return $row->purchaseTransaction->ref_no ?? '-';
            })
            ->addColumn('purchase_date', function ($row) {
                return $row->purchaseTransaction->transaction_date ? $row->purchaseTransaction->transaction_date->format('Y-m-d') : '-';
            })
            ->addColumn('adjustment_amount', function ($row) {
                return number_format((float) $row->adjusted_amount, 2);
            })
            ->addColumn('adjusted_recoverables', function ($row) {
                return $row->recoverable->invoice_no ?? '-';
            })
            ->addColumn('created_by', function ($row) {
                return $row->createdByUser ? trim($row->createdByUser->first_name.' '.$row->createdByUser->last_name) : '-';
            })
            ->addColumn('notes', function ($row) {
                return $row->remarks ?? '-';
            })
            ->make(true);
    }

    public function reports()
    {
        if (! auth()->user()->can('damage_recoverable.view_reports')) {
            abort(403, 'Unauthorized action.');
        }

        $business_id = request()->session()->get('user.business_id');
        $stats = $this->dashboardStats($business_id);
        $chartData = $this->getReportsChartData($business_id);

        return view('damage_recoverables.reports', compact('stats', 'chartData'));
    }

    protected function getReportsChartData($business_id)
    {
        $months = collect();
        for ($i = 5; $i >= 0; $i--) {
            $months->push(now()->subMonths($i)->format('Y-m'));
        }
        $startDate = now()->subMonths(5)->startOfMonth();
        $endDate = now()->endOfMonth();

        $monthlyDamage = DamageRecoverable::selectRaw("DATE_FORMAT(created_at, '%Y-%m') as month, SUM(damage_amount) as total")
            ->where('business_id', $business_id)
            ->whereBetween('created_at', [$startDate, $endDate])
            ->groupBy('month')
            ->pluck('total', 'month');

        $monthlyRecovery = DamageRecoverableAdjustment::selectRaw("DATE_FORMAT(adjustment_date, '%Y-%m') as month, SUM(adjusted_amount) as total")
            ->whereHas('recoverable', function ($q) use ($business_id) {
                $q->where('business_id', $business_id);
            })
            ->whereBetween('adjustment_date', [$startDate, $endDate])
            ->groupBy('month')
            ->pluck('total', 'month');

        $pendingTrend = DamageRecoverable::selectRaw("DATE_FORMAT(created_at, '%Y-%m') as month, COUNT(*) as count")
            ->where('business_id', $business_id)
            ->where('status', DamageRecoverable::STATUS_PENDING)
            ->whereBetween('created_at', [$startDate, $endDate])
            ->groupBy('month')
            ->pluck('count', 'month');

        $adjustmentTrend = DamageRecoverableAdjustment::selectRaw("DATE_FORMAT(adjustment_date, '%Y-%m') as month, COUNT(*) as count")
            ->whereHas('recoverable', function ($q) use ($business_id) {
                $q->where('business_id', $business_id);
            })
            ->whereBetween('adjustment_date', [$startDate, $endDate])
            ->groupBy('month')
            ->pluck('count', 'month');

        $supplierRecovery = DamageRecoverableAdjustment::join('damage_recoverables as dr', 'dr.id', '=', 'damage_recoverable_adjustments.damage_recoverable_id')
            ->join('contacts as c', 'c.id', '=', 'dr.customer_id')
            ->where('dr.business_id', $business_id)
            ->selectRaw('c.name as customer, SUM(damage_recoverable_adjustments.adjusted_amount) as recovered')
            ->groupBy('c.name')
            ->orderByDesc('recovered')
            ->limit(5)
            ->pluck('recovered', 'customer');

        return [
            'labels' => $months->all(),
            'monthly_damage' => $months->map(fn($month) => round($monthlyDamage->get($month, 0), 2))->all(),
            'monthly_recovery' => $months->map(fn($month) => round($monthlyRecovery->get($month, 0), 2))->all(),
            'pending_trend' => $months->map(fn($month) => (int) $pendingTrend->get($month, 0))->all(),
            'adjustment_trend' => $months->map(fn($month) => (int) $adjustmentTrend->get($month, 0))->all(),
            'supplier_recovery_labels' => $supplierRecovery->keys()->all(),
            'supplier_recovery_data' => $supplierRecovery->values()->map(fn($value) => round($value, 2))->all(),
        ];
    }

    public function exportExcel()
    {
        if (! auth()->user()->can('damage_recoverable.export_reports')) {
            abort(403, 'Unauthorized action.');
        }

        $business_id = request()->session()->get('user.business_id');
        $recoverables = DamageRecoverable::with(['customer', 'createdByUser'])->where('business_id', $business_id)->get();

        $headers = ['Invoice No', 'Date', 'Customer', 'Damage Amount', 'Adjusted Amount', 'Remaining Amount', 'Status', 'Days Pending', 'Created By'];
        $rows = [];
        foreach ($recoverables as $recoverable) {
            $rows[] = [
                $recoverable->invoice_no ?? '-',
                $recoverable->created_at ? $recoverable->created_at->format('Y-m-d') : '-',
                $recoverable->customer->name ?? '-',
                number_format((float) $recoverable->damage_amount, 2),
                number_format((float) $recoverable->totalAdjusted(), 2),
                number_format((float) $recoverable->remainingAmount(), 2),
                $recoverable->status,
                $recoverable->created_at ? now()->diffInDays($recoverable->created_at) : 0,
                $recoverable->createdByUser ? trim($recoverable->createdByUser->first_name.' '.$recoverable->createdByUser->last_name) : '-',
            ];
        }

        return response()->streamDownload(function () use ($headers, $rows) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, $headers);
            foreach ($rows as $row) {
                fputcsv($handle, $row);
            }
            fclose($handle);
        }, 'damage-recoverables.csv');
    }

    public function apiDashboardStats(Request $request)
    {
        $business_id = $request->session()->get('user.business_id');
        return response()->json($this->dashboardStats($business_id));
    }

    public function apiAvailableRecoverable(Request $request)
    {
        $business_id = $request->session()->get('user.business_id');
        $customer_id = $request->input('customer_id');
        return response()->json([
            'available_recoverable' => (float) $this->damageRecoverableService->getAvailableRecoverableAmount($business_id, $customer_id),
        ]);
    }

    public function apiPendingRecoverables(Request $request)
    {
        $business_id = $request->session()->get('user.business_id');
        $items = DamageRecoverable::with(['customer:id,name'])
            ->where('business_id', $business_id)
            ->where('status', DamageRecoverable::STATUS_PENDING)
            ->limit(50)
            ->get(['id', 'invoice_no', 'customer_id', 'damage_amount', 'created_at']);

        return response()->json($items->map(function ($item) {
            return [
                'id' => $item->id,
                'invoice_no' => $item->invoice_no,
                'customer' => $item->customer->name ?? '-',
                'damage_amount' => (float) $item->damage_amount,
                'remaining_amount' => (float) $item->remainingAmount(),
            ];
        }));
    }

    public function apiAdjustmentHistory(Request $request)
    {
        $business_id = $request->session()->get('user.business_id');
        $items = DamageRecoverableAdjustment::with([
                'recoverable:id,invoice_no',
                'purchaseTransaction:id,ref_no',
            ])
            ->whereHas('recoverable', function ($q) use ($business_id) {
                $q->where('business_id', $business_id);
            })
            ->orderByDesc('created_at')
            ->limit(50)
            ->get(['id', 'purchase_transaction_id', 'damage_recoverable_id', 'adjusted_amount', 'adjustment_date', 'created_at']);

        return response()->json($items->map(function ($item) {
            return [
                'id' => $item->id,
                'purchase_invoice' => $item->purchaseTransaction->ref_no ?? '-',
                'adjustment_amount' => (float) $item->adjusted_amount,
                'adjustment_date' => $item->adjustment_date ? $item->adjustment_date->toDateString() : null,
                'created_at' => $item->created_at ? $item->created_at->toDateTimeString() : null,
            ];
        }));
    }

    protected function dashboardStats($business_id)
    {
        $recoverables = DamageRecoverable::where('business_id', $business_id)
            ->select('id', 'damage_amount', 'created_at', 'status')
            ->get();

        $totalDamage = (float) $recoverables->sum('damage_amount');
        $totalAdjusted = (float) $recoverables->sum(function ($item) {
            return (float) $item->totalAdjusted();
        });
        $remainingRecoverable = max(0, $totalDamage - $totalAdjusted);

        $pending = $recoverables->where('status', DamageRecoverable::STATUS_PENDING)->count();
        $partially = $recoverables->where('status', DamageRecoverable::STATUS_PARTIALLY)->count();
        $adjusted = $recoverables->where('status', DamageRecoverable::STATUS_ADJUSTED)->count();

        $todayDamage = (float) DamageRecoverable::where('business_id', $business_id)->whereDate('created_at', today())->sum('damage_amount');
        $monthDamage = (float) DamageRecoverable::where('business_id', $business_id)->whereMonth('created_at', now()->month)->whereYear('created_at', now()->year)->sum('damage_amount');

        $oldestPending = DamageRecoverable::where('business_id', $business_id)->where('status', DamageRecoverable::STATUS_PENDING)->orderBy('created_at', 'asc')->first();
        $newestRecoverable = DamageRecoverable::where('business_id', $business_id)->orderBy('created_at', 'desc')->first();

        return [
            'total_recoverable_amount' => round($totalDamage, 2),
            'pending_recoverable' => $pending,
            'partially_adjusted' => $partially,
            'fully_adjusted' => $adjusted,
            'today_damage' => round($todayDamage, 2),
            'this_month_damage' => round($monthDamage, 2),
            'total_adjusted' => round($totalAdjusted, 2),
            'remaining_recoverable' => round($remainingRecoverable, 2),
            'average_recovery_time' => $recoverables->count() ? round($recoverables->avg(function ($item) {
                return $item->created_at ? now()->diffInDays($item->created_at) : 0;
            }), 1) : 0,
            'oldest_pending_recoverable' => $oldestPending ? $oldestPending->invoice_no : null,
            'newest_recoverable' => $newestRecoverable ? $newestRecoverable->invoice_no : null,
        ];
    }
}
