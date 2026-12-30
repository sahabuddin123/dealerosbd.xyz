<?php

namespace App\Http\Controllers;

use App\Contact;
use App\Mail\SupplierStatementEmail;
use App\Services\SupplierFinancialService;
use App\SupplierFinancialTransaction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Yajra\DataTables\Facades\DataTables;

class SupplierFinancialController extends Controller
{
    protected $supplierFinancialService;

    public function __construct(SupplierFinancialService $supplierFinancialService)
    {
        $this->supplierFinancialService = $supplierFinancialService;
    }

    public function index(Request $request)
    {
        if (! auth()->user()->can('supplier_financial.view')) {
            abort(403, 'Unauthorized action.');
        }

        $business_id = $this->getBusinessId($request);
        $suppliers = Contact::where('business_id', $business_id)
            ->where('type', 'supplier')
            ->select('id', 'name')
            ->orderBy('name')
            ->get();

        $selectedSupplierId = $request->get('supplier_id');
        $summary = null;
        if (! empty($selectedSupplierId)) {
            $summary = $this->supplierFinancialService->getSupplierSummary($business_id, (int) $selectedSupplierId);
        }

        $stats = $this->dashboardStats($business_id);
        $trendData = $this->getReportsChartData($business_id);
        $topSuppliers = $this->getTopSuppliers($business_id);
        $recentActivities = $this->getRecentActivity($business_id);

        return view('supplier_financial.index', compact(
            'suppliers',
            'summary',
            'stats',
            'trendData',
            'topSuppliers',
            'recentActivities'
        ));
    }

    public function listPage(Request $request)
    {
        if (! auth()->user()->can('supplier_financial.view')) {
            abort(403, 'Unauthorized action.');
        }

        $business_id = $this->getBusinessId($request);
        $suppliers = Contact::where('business_id', $business_id)
            ->where('type', 'supplier')
            ->select('id', 'name')
            ->orderBy('name')
            ->get();
        $stats = $this->dashboardStats($business_id);

        return view('supplier_financial.list', compact('suppliers', 'stats'));
    }

    public function list(Request $request)
    {
        if (! auth()->user()->can('supplier_financial.view')) {
            abort(403, 'Unauthorized action.');
        }

        $business_id = $this->getBusinessId($request);
        $query = SupplierFinancialTransaction::query()
            ->with(['supplier:id,name'])
            ->where('business_id', $business_id)
            ->select('supplier_financial_transactions.*');

        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where(function ($q) use ($search) {
                $q->where('reference_no', 'like', "%{$search}%")
                    ->orWhere('remarks', 'like', "%{$search}%")
                    ->orWhereHas('supplier', function ($supplierQuery) use ($search) {
                        $supplierQuery->where('name', 'like', "%{$search}%");
                    });
            });
        }

        if ($request->filled('supplier_id')) {
            $query->where('supplier_id', $request->input('supplier_id'));
        }

        if ($request->filled('type')) {
            $query->where('type', $request->input('type'));
        }

        if ($request->filled('sub_type')) {
            $query->where('sub_type', $request->input('sub_type'));
        }

        if ($request->filled('status')) {
            $query->where('sub_type', '<>', 'cancelled');
        }

        if ($request->filled('from_date')) {
            $query->whereDate('operation_date', '>=', $request->input('from_date'));
        }

        if ($request->filled('to_date')) {
            $query->whereDate('operation_date', '<=', $request->input('to_date'));
        }

        $transactions = $query->orderByDesc('operation_date')->get();

        if ($request->filled('status')) {
            $transactions = $transactions->filter(function (SupplierFinancialTransaction $transaction) use ($request) {
                return $transaction->status === $request->input('status');
            })->values();
        }

        return DataTables::of($transactions)
            ->addColumn('supplier', function ($row) {
                return $row->supplier->name ?? '-';
            })
            ->addColumn('operation_date', function ($row) {
                return $row->operation_date ? $row->operation_date->format('Y-m-d') : '-';
            })
            ->addColumn('amount', function ($row) {
                return number_format((float) $row->amount, 2);
            })
            ->addColumn('balance', function ($row) {
                return number_format((float) $row->remainingAmount(), 2);
            })
            ->addColumn('status', function ($row) {
                return '<span class="label label-'.($row->status === 'adjusted' ? 'success' : ($row->status === 'partial' ? 'warning' : 'default')).'">'.ucfirst($row->status).'</span>';
            })
            ->addColumn('actions', function ($row) {
                return '<a href="'.route('supplier-financial.show', $row->id).'" class="btn btn-xs btn-primary">'.__('messages.view').'</a>';
            })
            ->rawColumns(['status', 'actions'])
            ->make(true);
    }

    public function show($id, Request $request)
    {
        if (! auth()->user()->can('supplier_financial.view')) {
            abort(403, 'Unauthorized action.');
        }

        $business_id = $this->getBusinessId($request);
        $transaction = SupplierFinancialTransaction::with(['supplier:id,name', 'sourceAdjustments.targetTransaction', 'targetAdjustments.sourceTransaction'])
            ->where('business_id', $business_id)
            ->findOrFail($id);

        return view('supplier_financial.show', compact('transaction'));
    }

    public function statement($id, Request $request)
    {
        if (! auth()->user()->can('supplier_financial.view')) {
            abort(403, 'Unauthorized action.');
        }

        $business_id = $this->getBusinessId($request);
        $supplier = Contact::with(['documentsAndnote.createdBy'])
            ->where('business_id', $business_id)
            ->where('id', $id)
            ->where('type', 'supplier')
            ->firstOrFail();

        $filters = [
            'type' => $request->input('type'),
            'sub_type' => $request->input('sub_type'),
            'status' => $request->input('status'),
            'from_date' => $request->input('from_date'),
            'to_date' => $request->input('to_date'),
        ];

        $summary = $this->supplierFinancialService->getSupplierSummary($business_id, $supplier->id);
        $transactions = $this->supplierFinancialService->getSupplierTransactions($business_id, $supplier->id, $filters);
        $transactions->load('createdBy');

        $statementEntries = collect();
        $runningBalance = 0;
        foreach ($transactions->sortBy('operation_date')->values() as $transaction) {
            $amount = (float) $transaction->amount;
            $signedAmount = $transaction->type === 'debit' ? $amount : -$amount;
            $runningBalance += $signedAmount;

            $statementEntries->push([
                'date' => $transaction->operation_date ? $transaction->operation_date->format('Y-m-d') : null,
                'reference_no' => $transaction->reference_no ?? '-',
                'type' => ucfirst($transaction->type),
                'sub_type' => str_replace('_', ' ', ucfirst($transaction->sub_type ?? '-')),
                'amount' => number_format($amount, 2),
                'remaining' => number_format($transaction->remainingAmount(), 2),
                'status' => ucfirst($transaction->status),
                'running_balance' => number_format($runningBalance, 2),
                'notes' => $transaction->remarks ?? '-',
            ]);
        }

        $adjustments = collect();
        foreach ($transactions as $transaction) {
            $adjustments = $adjustments->concat($transaction->sourceAdjustments);
            $adjustments = $adjustments->concat($transaction->targetAdjustments);
        }
        $adjustments = $adjustments->unique('id')->values();

        $exceptions = $transactions->filter(function ($transaction) {
            return $transaction->status !== 'adjusted';
        })->values();

        return view('supplier_financial.statement', compact(
            'supplier',
            'summary',
            'filters',
            'statementEntries',
            'adjustments',
            'exceptions'
        ));
    }

    public function statementPdf($id, Request $request)
    {
        if (! auth()->user()->can('supplier_financial.export')) {
            abort(403, 'Unauthorized action.');
        }

        $business_id = $this->getBusinessId($request);
        $supplier = Contact::where('business_id', $business_id)
            ->where('id', $id)
            ->where('type', 'supplier')
            ->firstOrFail();

        $filters = [
            'type' => $request->input('type'),
            'sub_type' => $request->input('sub_type'),
            'status' => $request->input('status'),
            'from_date' => $request->input('from_date'),
            'to_date' => $request->input('to_date'),
        ];

        $summary = $this->supplierFinancialService->getSupplierSummary($business_id, $supplier->id);
        $transactions = $this->supplierFinancialService->getSupplierTransactions($business_id, $supplier->id, $filters);
        $transactions->load('createdBy');

        $statementEntries = collect();
        $runningBalance = 0;
        foreach ($transactions->sortBy('operation_date')->values() as $transaction) {
            $amount = (float) $transaction->amount;
            $signedAmount = $transaction->type === 'debit' ? $amount : -$amount;
            $runningBalance += $signedAmount;

            $statementEntries->push([
                'date' => $transaction->operation_date ? $transaction->operation_date->format('Y-m-d') : null,
                'reference_no' => $transaction->reference_no ?? '-',
                'type' => ucfirst($transaction->type),
                'sub_type' => str_replace('_', ' ', ucfirst($transaction->sub_type ?? '-')),
                'amount' => number_format($amount, 2),
                'remaining' => number_format($transaction->remainingAmount(), 2),
                'status' => ucfirst($transaction->status),
                'running_balance' => number_format($runningBalance, 2),
                'notes' => $transaction->remarks ?? '-',
            ]);
        }

        $adjustments = collect();
        foreach ($transactions as $transaction) {
            $adjustments = $adjustments->concat($transaction->sourceAdjustments);
            $adjustments = $adjustments->concat($transaction->targetAdjustments);
        }
        $adjustments = $adjustments->unique('id')->values();

        $exceptions = $transactions->filter(function ($transaction) {
            return $transaction->status !== 'adjusted';
        })->values();

        $html = view('supplier_financial.statement_pdf', compact(
            'supplier',
            'summary',
            'filters',
            'statementEntries',
            'adjustments',
            'exceptions'
        ))->render();

        $filename = 'Supplier-Statement-'.$supplier->id.'-'.now()->format('Ymd').'.pdf';
        $mpdf = $this->getMpdf('P');
        $mpdf->WriteHTML($html);
        $mpdf->Output($filename, 'I');
    }

    public function exportStatementCsv($id, Request $request)
    {
        if (! auth()->user()->can('supplier_financial.export')) {
            abort(403, 'Unauthorized action.');
        }

        $business_id = $this->getBusinessId($request);
        $supplier = Contact::where('business_id', $business_id)
            ->where('id', $id)
            ->where('type', 'supplier')
            ->firstOrFail();

        $filters = [
            'type' => $request->input('type'),
            'sub_type' => $request->input('sub_type'),
            'status' => $request->input('status'),
            'from_date' => $request->input('from_date'),
            'to_date' => $request->input('to_date'),
        ];

        $transactions = $this->supplierFinancialService->getSupplierTransactions($business_id, $supplier->id, $filters);
        $transactions = $transactions->sortBy('operation_date')->values();

        $headers = ['Date', 'Reference No', 'Type', 'Sub Type', 'Amount', 'Remaining', 'Status', 'Running Balance', 'Notes'];
        $rows = [];
        $runningBalance = 0;
        foreach ($transactions as $transaction) {
            $amount = (float) $transaction->amount;
            $signedAmount = $transaction->type === 'debit' ? $amount : -$amount;
            $runningBalance += $signedAmount;

            $rows[] = [
                $transaction->operation_date ? $transaction->operation_date->format('Y-m-d') : '-',
                $transaction->reference_no ?? '-',
                ucfirst($transaction->type),
                $transaction->sub_type ? str_replace('_', ' ', ucfirst($transaction->sub_type)) : '-',
                number_format($amount, 2),
                number_format($transaction->remainingAmount(), 2),
                ucfirst($transaction->status),
                number_format($runningBalance, 2),
                $transaction->remarks ?? '-',
            ];
        }

        $response = response()->streamDownload(function () use ($headers, $rows) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, $headers);
            foreach ($rows as $row) {
                fputcsv($handle, $row);
            }
            fclose($handle);
        }, 'supplier-statement-'.$supplier->id.'.csv');

        $response->headers->set('Content-Disposition', 'attachment; filename="supplier-statement-'.$supplier->id.'.csv"');

        return $response;
    }

    public function emailStatement($id, Request $request)
    {
        if (! auth()->user()->can('supplier_financial.export')) {
            abort(403, 'Unauthorized action.');
        }

        $request->validate([
            'to_email' => 'required|email',
            'subject' => 'required|string|max:255',
            'email_body' => 'required|string',
        ]);

        $business_id = $this->getBusinessId($request);
        $supplier = Contact::where('business_id', $business_id)
            ->where('id', $id)
            ->where('type', 'supplier')
            ->firstOrFail();

        $filters = [
            'type' => $request->input('type'),
            'sub_type' => $request->input('sub_type'),
            'status' => $request->input('status'),
            'from_date' => $request->input('from_date'),
            'to_date' => $request->input('to_date'),
        ];

        $summary = $this->supplierFinancialService->getSupplierSummary($business_id, $supplier->id);
        $transactions = $this->supplierFinancialService->getSupplierTransactions($business_id, $supplier->id, $filters);
        $transactions->load('createdBy');

        $statementEntries = collect();
        $runningBalance = 0;
        foreach ($transactions->sortBy('operation_date')->values() as $transaction) {
            $amount = (float) $transaction->amount;
            $signedAmount = $transaction->type === 'debit' ? $amount : -$amount;
            $runningBalance += $signedAmount;

            $statementEntries->push([
                'date' => $transaction->operation_date ? $transaction->operation_date->format('Y-m-d') : null,
                'reference_no' => $transaction->reference_no ?? '-',
                'type' => ucfirst($transaction->type),
                'sub_type' => str_replace('_', ' ', ucfirst($transaction->sub_type ?? '-')),
                'amount' => number_format($amount, 2),
                'remaining' => number_format($transaction->remainingAmount(), 2),
                'status' => ucfirst($transaction->status),
                'running_balance' => number_format($runningBalance, 2),
                'notes' => $transaction->remarks ?? '-',
            ]);
        }

        $adjustments = collect();
        foreach ($transactions as $transaction) {
            $adjustments = $adjustments->concat($transaction->sourceAdjustments);
            $adjustments = $adjustments->concat($transaction->targetAdjustments);
        }
        $adjustments = $adjustments->unique('id')->values();
        $exceptions = $transactions->filter(function ($transaction) {
            return $transaction->status !== 'adjusted';
        })->values();

        $html = view('supplier_financial.statement_pdf', compact(
            'supplier',
            'summary',
            'filters',
            'statementEntries',
            'adjustments',
            'exceptions'
        ))->render();

        $filename = 'Supplier-Statement-'.$supplier->id.'-'.now()->format('Ymd').'.pdf';
        $mpdf = $this->getMpdf('P');
        $mpdf->WriteHTML($html);
        $pdfData = $mpdf->Output($filename, 'S');

        $data = [
            'subject' => $request->input('subject'),
            'email_body' => $request->input('email_body'),
            'pdf_data' => $pdfData,
            'pdf_name' => $filename,
        ];

        Mail::to($request->input('to_email'))->send(new SupplierStatementEmail($data));

        return redirect()->back()->with('success', 'Statement emailed successfully.');
    }

    public function workspace($id, Request $request)
    {
        if (! auth()->user()->can('supplier_financial.view')) {
            abort(403, 'Unauthorized action.');
        }

        $business_id = $this->getBusinessId($request);
        $supplier = Contact::with(['documentsAndnote.createdBy'])
            ->where('business_id', $business_id)
            ->where('id', $id)
            ->where('type', 'supplier')
            ->firstOrFail();

        $filters = [
            'type' => $request->input('type'),
            'sub_type' => $request->input('sub_type'),
            'status' => $request->input('status'),
            'from_date' => $request->input('from_date'),
            'to_date' => $request->input('to_date'),
        ];

        $summary = $this->supplierFinancialService->getSupplierSummary($business_id, $supplier->id);
        $transactions = $this->supplierFinancialService->getSupplierTransactions($business_id, $supplier->id, $filters);
        $transactions->load('createdBy');

        $recoverables = $transactions->where('sub_type', 'damage_recoverable')->values();
        $discounts = $transactions->where('sub_type', 'company_discount')->values();

        $timeline = collect();
        foreach ($transactions as $transaction) {
            $timeline->push([
                'date' => $transaction->operation_date ? $transaction->operation_date->format('Y-m-d') : null,
                'title' => ucfirst($transaction->type).' '.ucwords(str_replace('_', ' ', $transaction->sub_type ?? $transaction->type)),
                'badge' => ucfirst($transaction->status),
                'description' => $transaction->reference_no ? 'Reference: '.$transaction->reference_no : 'Transaction recorded',
                'amount' => number_format((float) $transaction->amount, 2),
                'by' => $transaction->createdBy ? trim($transaction->createdBy->first_name.' '.$transaction->createdBy->last_name) : null,
            ]);

            foreach ($transaction->sourceAdjustments as $adjustment) {
                $timeline->push([
                    'date' => $adjustment->adjustment_date ? $adjustment->adjustment_date->format('Y-m-d') : null,
                    'title' => 'Adjustment Applied',
                    'badge' => 'Adjustment',
                    'description' => 'Adjusted to '.($adjustment->targetTransaction->reference_no ?? 'related transaction').' ('.number_format((float) $adjustment->adjusted_amount, 2).')',
                    'amount' => number_format((float) $adjustment->adjusted_amount, 2),
                    'by' => $adjustment->createdBy ? trim($adjustment->createdBy->first_name.' '.$adjustment->createdBy->last_name) : null,
                ]);
            }

            foreach ($transaction->targetAdjustments as $adjustment) {
                $timeline->push([
                    'date' => $adjustment->adjustment_date ? $adjustment->adjustment_date->format('Y-m-d') : null,
                    'title' => 'Adjustment Received',
                    'badge' => 'Adjustment',
                    'description' => 'Adjusted from '.($adjustment->sourceTransaction->reference_no ?? 'related transaction').' ('.number_format((float) $adjustment->adjusted_amount, 2).')',
                    'amount' => number_format((float) $adjustment->adjusted_amount, 2),
                    'by' => $adjustment->createdBy ? trim($adjustment->createdBy->first_name.' '.$adjustment->createdBy->last_name) : null,
                ]);
            }
        }

        $timeline = $timeline->sortByDesc('date')->values()->all();

        return view('supplier_financial.workspace', compact(
            'supplier',
            'summary',
            'transactions',
            'recoverables',
            'discounts',
            'timeline',
            'filters'
        ));
    }

    public function reports(Request $request)
    {
        if (! auth()->user()->can('supplier_financial.view_reports')) {
            abort(403, 'Unauthorized action.');
        }

        $business_id = $this->getBusinessId($request);
        $stats = $this->dashboardStats($business_id);
        $chartData = $this->getReportsChartData($business_id);

        return view('supplier_financial.reports', compact('stats', 'chartData'));
    }

    public function exportExcel(Request $request)
    {
        if (! auth()->user()->can('supplier_financial.export')) {
            abort(403, 'Unauthorized action.');
        }

        $business_id = $this->getBusinessId($request);
        $transactions = SupplierFinancialTransaction::with(['supplier:id,name'])
            ->where('business_id', $business_id)
            ->orderByDesc('operation_date')
            ->get();

        $headers = ['Reference No', 'Supplier', 'Type', 'Sub Type', 'Amount', 'Balance', 'Status', 'Operation Date', 'Remarks'];
        $rows = [];
        foreach ($transactions as $transaction) {
            $rows[] = [
                $transaction->reference_no ?? '-',
                $transaction->supplier->name ?? '-',
                $transaction->type,
                $transaction->sub_type ?? '-',
                number_format((float) $transaction->amount, 2),
                number_format((float) $transaction->remainingAmount(), 2),
                $transaction->status,
                $transaction->operation_date ? $transaction->operation_date->format('Y-m-d') : '-',
                $transaction->remarks ?? '-',
            ];
        }

        $response = response()->streamDownload(function () use ($headers, $rows) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, $headers);
            foreach ($rows as $row) {
                fputcsv($handle, $row);
            }
            fclose($handle);
        }, 'supplier-financial.csv');

        $response->headers->set('Content-Disposition', 'attachment; filename="supplier-financial.csv"');

        return $response;
    }

    protected function getBusinessId(Request $request)
    {
        if ($request->hasSession() && $request->session()->has('user.business_id')) {
            return $request->session()->get('user.business_id');
        }

        if (auth()->check()) {
            return auth()->user()->business_id;
        }

        return null;
    }

    protected function dashboardStats($business_id)
    {
        $transactions = SupplierFinancialTransaction::where('business_id', $business_id)
            ->notCancelled()
            ->get();

        $debitTotal = (float) $transactions->where('type', 'debit')->sum('amount');
        $creditTotal = (float) $transactions->where('type', 'credit')->sum('amount');
        $outstanding = (float) $transactions->where('type', 'debit')->sum(function ($transaction) {
            return $transaction->remainingAmount();
        });
        $pendingCount = $transactions->where('status', 'pending')->count();
        $partialCount = $transactions->where('status', 'partial')->count();
        $adjustedCount = $transactions->where('status', 'adjusted')->count();
        $thisMonth = (float) $transactions->whereBetween('operation_date', [now()->startOfMonth(), now()->endOfMonth()])->sum('amount');

        return [
            'total_debit' => round($debitTotal, 2),
            'total_credit' => round($creditTotal, 2),
            'outstanding_balance' => round($outstanding, 2),
            'pending_transactions' => $pendingCount,
            'partial_transactions' => $partialCount,
            'adjusted_transactions' => $adjustedCount,
            'this_month_total' => round($thisMonth, 2),
        ];
    }

    protected function getTopSuppliers($business_id, $limit = 5)
    {
        $transactions = SupplierFinancialTransaction::with('supplier:id,name')
            ->where('business_id', $business_id)
            ->notCancelled()
            ->get();

        return $transactions->filter(fn ($transaction) => $transaction->supplier)
            ->groupBy('supplier_id')
            ->map(function ($group) {
                return [
                    'supplier_name' => $group->first()->supplier->name,
                    'outstanding_balance' => $group->where('type', 'debit')->sum(function ($transaction) {
                        return $transaction->remainingAmount();
                    }),
                    'transaction_count' => $group->count(),
                ];
            })
            ->sortByDesc('outstanding_balance')
            ->take($limit)
            ->values()
            ->all();
    }

    protected function getRecentActivity($business_id, $limit = 8)
    {
        return SupplierFinancialTransaction::with('supplier:id,name')
            ->where('business_id', $business_id)
            ->notCancelled()
            ->orderByDesc('operation_date')
            ->limit($limit)
            ->get();
    }

    protected function getReportsChartData($business_id)
    {
        $months = collect();
        for ($i = 5; $i >= 0; $i--) {
            $months->push(now()->subMonths($i)->format('Y-m'));
        }

        $startDate = now()->subMonths(5)->startOfMonth();
        $endDate = now()->endOfMonth();

        $monthlyDebit = SupplierFinancialTransaction::selectRaw("DATE_FORMAT(operation_date, '%Y-%m') as month, SUM(amount) as total")
            ->where('business_id', $business_id)
            ->where('type', 'debit')
            ->whereBetween('operation_date', [$startDate, $endDate])
            ->groupBy('month')
            ->pluck('total', 'month');

        $monthlyCredit = SupplierFinancialTransaction::selectRaw("DATE_FORMAT(operation_date, '%Y-%m') as month, SUM(amount) as total")
            ->where('business_id', $business_id)
            ->where('type', 'credit')
            ->whereBetween('operation_date', [$startDate, $endDate])
            ->groupBy('month')
            ->pluck('total', 'month');

        return [
            'labels' => $months->all(),
            'debit_data' => $months->map(fn ($month) => round((float) $monthlyDebit->get($month, 0), 2))->all(),
            'credit_data' => $months->map(fn ($month) => round((float) $monthlyCredit->get($month, 0), 2))->all(),
        ];
    }
}
