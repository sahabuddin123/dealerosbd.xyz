@extends('layouts.app')
@section('title', 'Supplier Financial Reports')

@section('content')
<section class="content-header no-print">
    <div class="row mb-3 align-items-center">
        <div class="col-md-8">
            <h1 class="tw-text-2xl tw-font-bold">Supplier Financial Reports</h1>
            <p class="tw-text-sm tw-text-gray-600">Visualize recent supplier financial activity trends.</p>
        </div>
        <div class="col-md-4 text-end">
            <a href="{{ route('supplier-financial.list-page') }}" class="btn btn-outline-secondary me-2">Back to Ledger</a>
            <a href="{{ route('supplier-financial.export-excel') }}" class="btn btn-success">Export CSV</a>
        </div>
    </div>
</section>

<section class="content">
    <div class="row gx-3 gy-3">
        <div class="col-md-6">
            <div class="card shadow-sm border-0 h-100">
                <div class="card-header">Debit vs Credit Trend</div>
                <div class="card-body">
                    <canvas id="financialTrendChart" height="220"></canvas>
                </div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="card shadow-sm border-0 h-100">
                <div class="card-header">Summary</div>
                <div class="card-body">
                    <p><strong>Total Debit:</strong> {{ number_format($stats['total_debit'], 2) }}</p>
                    <p><strong>Total Credit:</strong> {{ number_format($stats['total_credit'], 2) }}</p>
                    <p><strong>Outstanding Balance:</strong> {{ number_format($stats['outstanding_balance'], 2) }}</p>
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
        var ctx = document.getElementById('financialTrendChart');
        if (ctx) {
            new Chart(ctx, {
                type: 'line',
                data: {
                    labels: @json($chartData['labels']),
                    datasets: [
                        { label: 'Debit', data: @json($chartData['debit_data']), borderColor: '#0d6efd', fill: false },
                        { label: 'Credit', data: @json($chartData['credit_data']), borderColor: '#198754', fill: false }
                    ]
                },
                options: { responsive: true, maintainAspectRatio: false }
            });
        }
    }
});
</script>
@endsection
