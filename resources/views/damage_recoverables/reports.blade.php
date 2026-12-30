@extends('layouts.app')
@section('title', 'Recoverable Reports')

@section('content')
<section class="content-header no-print">
    <div class="row mb-3 align-items-center">
        <div class="col-md-8">
            <h1 class="tw-text-2xl tw-font-bold">Recoverable Reports</h1>
            <p class="tw-text-sm tw-text-gray-600">Track recoverable performance across time and top customers.</p>
        </div>
        <div class="col-md-4 text-end">
            <a href="{{ route('damage-recoverables.list-page') }}" class="btn btn-outline-secondary me-2">Back to List</a>
            <a href="{{ route('damage-recoverables.export-excel') }}" class="btn btn-success">Export CSV</a>
        </div>
    </div>
</section>

<section class="content">
    <div class="row gx-3 gy-3 mb-4">
        <div class="col-md-4">
            <div class="card shadow-sm border-0 h-100">
                <div class="card-body">
                    <small class="text-muted">Total Recoverable</small>
                    <h3 class="mt-2">{{ number_format($stats['total_recoverable_amount'], 2) }}</h3>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card shadow-sm border-0 h-100">
                <div class="card-body">
                    <small class="text-muted">Pending Recoverable</small>
                    <h3 class="mt-2">{{ $stats['pending_recoverable'] }}</h3>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card shadow-sm border-0 h-100">
                <div class="card-body">
                    <small class="text-muted">Total Adjusted</small>
                    <h3 class="mt-2">{{ number_format($stats['total_adjusted'], 2) }}</h3>
                </div>
            </div>
        </div>
    </div>

    <div class="row gx-3 gy-3 mb-4">
        <div class="col-lg-8">
            <div class="card shadow-sm border-0 h-100">
                <div class="card-header">
                    <h5 class="card-title mb-0">Damage vs Recovery Trend</h5>
                </div>
                <div class="card-body p-3">
                    <canvas id="recoverableTrendChart" height="240"></canvas>
                </div>
            </div>
        </div>
        <div class="col-lg-4">
            <div class="card shadow-sm border-0 h-100">
                <div class="card-header">
                    <h5 class="card-title mb-0">Top Recoveries by Customer</h5>
                </div>
                <div class="card-body p-3">
                    <canvas id="topCustomersChart" height="240"></canvas>
                </div>
            </div>
        </div>
    </div>

    <div class="row gx-3 gy-3">
        <div class="col-md-12">
            <div class="card shadow-sm border-0 h-100">
                <div class="card-header">
                    <h5 class="card-title mb-0">Monthly Pending vs Adjustments</h5>
                </div>
                <div class="card-body p-3">
                    <canvas id="pendingAdjustmentChart" height="160"></canvas>
                </div>
            </div>
        </div>
    </div>
</section>
@endsection

@section('javascript')
<script>
$(function () {
    var trendCtx = document.getElementById('recoverableTrendChart');
    if (trendCtx && window.Chart) {
        new Chart(trendCtx, {
            type: 'line',
            data: {
                labels: @json($chartData['labels']),
                datasets: [
                    {
                        label: 'Damage Amount',
                        data: @json($chartData['monthly_damage']),
                        borderColor: '#0d6efd',
                        backgroundColor: 'rgba(13, 110, 253, 0.15)',
                        fill: true,
                        tension: 0.3
                    },
                    {
                        label: 'Recovery Amount',
                        data: @json($chartData['monthly_recovery']),
                        borderColor: '#198754',
                        backgroundColor: 'rgba(25, 135, 84, 0.15)',
                        fill: true,
                        tension: 0.3
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    y: { beginAtZero: true }
                }
            }
        });
    }

    var pendingCtx = document.getElementById('pendingAdjustmentChart');
    if (pendingCtx && window.Chart) {
        new Chart(pendingCtx, {
            type: 'bar',
            data: {
                labels: @json($chartData['labels']),
                datasets: [
                    {
                        label: 'Pending Recoverables',
                        data: @json($chartData['pending_trend']),
                        backgroundColor: '#ffc107'
                    },
                    {
                        label: 'Adjustments Made',
                        data: @json($chartData['adjustment_trend']),
                        backgroundColor: '#0dcaf0'
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    y: { beginAtZero: true }
                }
            }
        });
    }

    var customersCtx = document.getElementById('topCustomersChart');
    if (customersCtx && window.Chart) {
        new Chart(customersCtx, {
            type: 'doughnut',
            data: {
                labels: @json($chartData['supplier_recovery_labels']),
                datasets: [{
                    data: @json($chartData['supplier_recovery_data']),
                    backgroundColor: ['#0d6efd', '#198754', '#dc3545', '#ffc107', '#6f42c1']
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { position: 'bottom' }
                }
            }
        });
    }
});
</script>
@endsection
