@extends('layouts.app')
@section('title', 'Supplier Financial Center')

@section('content')
<section class="content-header no-print">
    <div class="row mb-3 align-items-center">
        <div class="col-md-8">
            <h1 class="tw-text-2xl tw-font-bold">Supplier Financial Center</h1>
            <p class="tw-text-sm tw-text-gray-600">Monitor supplier-ledger activity, balances, and recovery events from one workspace.</p>
        </div>
        <div class="col-md-4 text-end">
            <a href="{{ route('supplier-financial.list-page') }}" class="btn btn-primary">Open Ledger</a>
            <a href="{{ route('supplier-financial.reports') }}" class="btn btn-default">Reports</a>
        </div>
    </div>
</section>

<section class="content">
    <div class="row gx-3 gy-3 mb-4">
        @foreach([
            ['label' => 'Total Debit', 'value' => number_format($stats['total_debit'], 2), 'icon' => 'fas fa-arrow-down text-primary'],
            ['label' => 'Total Credit', 'value' => number_format($stats['total_credit'], 2), 'icon' => 'fas fa-arrow-up text-success'],
            ['label' => 'Outstanding Balance', 'value' => number_format($stats['outstanding_balance'], 2), 'icon' => 'fas fa-wallet text-warning'],
            ['label' => 'Pending Transactions', 'value' => $stats['pending_transactions'], 'icon' => 'fas fa-clock text-info'],
        ] as $card)
            <div class="col-md-3">
                <div class="card shadow-sm border-0 h-100">
                    <div class="card-body d-flex align-items-center gap-3">
                        <div class="icon-circle bg-light p-3 rounded-circle">
                            <i class="{{ $card['icon'] }} fa-lg"></i>
                        </div>
                        <div>
                            <h4 class="mb-1">{{ $card['value'] }}</h4>
                            <p class="mb-0 text-uppercase text-muted small">{{ $card['label'] }}</p>
                        </div>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    <div class="row gx-3 gy-3 mb-4">
        <div class="col-lg-8">
            <div class="card shadow-sm border-0 h-100">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <div>
                        <h5 class="card-title mb-0">Supplier Activity Trend</h5>
                        <p class="text-muted small mb-0">Debit and credit volume over the last 6 months.</p>
                    </div>
                    <div>
                        <a href="{{ route('supplier-financial.reports') }}" class="btn btn-sm btn-outline-secondary">View Reports</a>
                    </div>
                </div>
                <div class="card-body">
                    <div class="chart-responsive" style="min-height: 320px;">
                        <canvas id="dashboardTrendChart"></canvas>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card shadow-sm border-0 h-100">
                <div class="card-header">
                    <h5 class="card-title mb-0">Top Suppliers</h5>
                </div>
                <div class="card-body">
                    <div class="list-group">
                        @forelse($topSuppliers as $supplier)
                            <div class="list-group-item py-3">
                                <div class="d-flex justify-content-between align-items-start">
                                    <div>
                                        <h6 class="mb-1">{{ $supplier['supplier_name'] }}</h6>
                                        <p class="mb-1 small text-muted">{{ $supplier['transaction_count'] }} transactions</p>
                                    </div>
                                    <div class="text-end">
                                        <div class="text-success fw-bold">{{ number_format($supplier['outstanding_balance'], 2) }}</div>
                                        <div class="small text-muted">Outstanding</div>
                                    </div>
                                </div>
                            </div>
                        @empty
                            <div class="list-group-item text-center text-muted">No supplier activity yet.</div>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="card shadow-sm border-0 mb-4">
        <div class="card-body">
            <form method="GET" class="row gx-3 gy-3 align-items-end">
                <div class="col-md-4">
                    <label class="form-label">Supplier</label>
                    <select name="supplier_id" class="form-control">
                        <option value="">All suppliers</option>
                        @foreach($suppliers as $supplier)
                            <option value="{{ $supplier->id }}" {{ request('supplier_id') == $supplier->id ? 'selected' : '' }}>{{ $supplier->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4">
                    <button type="submit" class="btn btn-primary">Apply</button>
                    <a href="{{ route('supplier-financial.index') }}" class="btn btn-default">Reset</a>
                </div>
            </form>

            @if(!empty($summary))
                <div class="alert alert-info mt-4">
                    <div class="row">
                        <div class="col-md-3">
                            <strong>Supplier</strong>
                            <p class="mb-1">{{ $suppliers->firstWhere('id', request('supplier_id'))->name ?? 'Selected' }}</p>
                        </div>
                        <div class="col-md-3">
                            <strong>Total Debit</strong>
                            <p class="mb-1">{{ number_format($summary['total_debit'], 2) }}</p>
                        </div>
                        <div class="col-md-3">
                            <strong>Total Credit</strong>
                            <p class="mb-1">{{ number_format($summary['total_credit'], 2) }}</p>
                        </div>
                        <div class="col-md-3">
                            <strong>Outstanding</strong>
                            <p class="mb-1">{{ number_format($summary['outstanding'], 2) }}</p>
                        </div>
                    </div>
                </div>
            @endif
        </div>
    </div>

    <div class="row gx-3 gy-3">
        <div class="col-lg-6">
            <div class="card shadow-sm border-0 h-100">
                <div class="card-header">
                    <h5 class="card-title mb-0">Quick Actions</h5>
                </div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-6">
                            <a href="{{ route('supplier-financial.list-page') }}" class="btn btn-outline-primary w-100">Open Ledger</a>
                        </div>
                        <div class="col-6">
                            <a href="{{ route('supplier-financial.reports') }}" class="btn btn-outline-secondary w-100">Run Reports</a>
                        </div>
                        <div class="col-6">
                            <a href="{{ route('supplier-financial.export-excel') }}" class="btn btn-outline-success w-100">Export CSV</a>
                        </div>
                        <div class="col-6">
                            <a href="{{ route('supplier-financial.index') }}" class="btn btn-outline-danger w-100">Refresh</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="card shadow-sm border-0 h-100">
                <div class="card-header">
                    <h5 class="card-title mb-0">Recent Activities</h5>
                </div>
                <div class="card-body">
                    <ul class="list-group list-group-flush">
                        @forelse($recentActivities as $transaction)
                            <li class="list-group-item d-flex justify-content-between align-items-center">
                                <div>
                                    <strong>{{ $transaction->supplier->name ?? 'Unknown Supplier' }}</strong>
                                    <div class="small text-muted">{{ ucfirst($transaction->type) }} · {{ ucfirst($transaction->status) }}</div>
                                </div>
                                <div class="text-end">
                                    <div class="fw-bold">{{ number_format($transaction->amount, 2) }}</div>
                                    <div class="small text-muted">{{ $transaction->operation_date ? $transaction->operation_date->format('Y-m-d') : 'No date' }}</div>
                                </div>
                            </li>
                        @empty
                            <li class="list-group-item text-center text-muted">No recent supplier activity.</li>
                        @endforelse
                    </ul>
                </div>
            </div>
        </div>
    </div>
</section>
@endsection

@section('javascript')
<script>
$(function () {
    if (window.Chart) {
        var ctx = document.getElementById('dashboardTrendChart');
        if (ctx) {
            new Chart(ctx, {
                type: 'line',
                data: {
                    labels: @json($trendData['labels']),
                    datasets: [
                        {
                            label: 'Debit',
                            data: @json($trendData['debit_data']),
                            borderColor: '#0d6efd',
                            backgroundColor: 'rgba(13, 110, 253, 0.08)',
                            fill: true,
                            tension: 0.3,
                        },
                        {
                            label: 'Credit',
                            data: @json($trendData['credit_data']),
                            borderColor: '#198754',
                            backgroundColor: 'rgba(25, 135, 84, 0.08)',
                            fill: true,
                            tension: 0.3,
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { position: 'top' }
                    },
                    scales: {
                        y: { beginAtZero: true, ticks: { precision: 0 } }
                    }
                }
            });
        }
    }
});
</script>
@endsection
