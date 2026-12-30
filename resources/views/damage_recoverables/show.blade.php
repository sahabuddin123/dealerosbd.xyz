@extends('layouts.app')
@section('title', 'Recoverable Details')

@section('content')
<section class="content-header no-print">
    <div class="row mb-3 align-items-center">
        <div class="col-md-8">
            <h1 class="tw-text-2xl tw-font-bold">Recoverable Details</h1>
            <p class="tw-text-sm tw-text-gray-600">Review the recoverable record, adjustment history, and audit trail.</p>
        </div>
        <div class="col-md-4 text-end">
            <a href="{{ route('damage-recoverables.list-page') }}" class="btn btn-secondary me-2">Back to List</a>
            <a href="{{ route('damage-recoverables.reports') }}" class="btn btn-primary">View Reports</a>
        </div>
    </div>
</section>

<section class="content">
    <div class="card shadow-sm rounded-3 border-0">
        <div class="card-body">
            <div class="row gx-4 gy-4 mb-4">
                <div class="col-lg-4 col-md-6">
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-body">
                            <h5 class="card-title">Invoice</h5>
                            <p class="mb-1"><strong>Number:</strong> {{ $recoverable->invoice_no ?? '-' }}</p>
                            <p class="mb-1"><strong>Date:</strong> {{ $recoverable->created_at ? $recoverable->created_at->format('Y-m-d') : '-' }}</p>
                            <p class="mb-0"><strong>Customer:</strong> {{ $recoverable->customer->name ?? '-' }}</p>
                        </div>
                    </div>
                </div>
                <div class="col-lg-4 col-md-6">
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-body">
                            <h5 class="card-title">Recoverable Summary</h5>
                            <p class="mb-1"><strong>Original Damage:</strong> {{ number_format((float) $recoverable->damage_amount, 2) }}</p>
                            <p class="mb-1"><strong>Adjusted:</strong> {{ number_format((float) $recoverable->totalAdjusted(), 2) }}</p>
                            <p class="mb-0"><strong>Remaining:</strong> {{ number_format((float) $recoverable->remainingAmount(), 2) }}</p>
                        </div>
                    </div>
                </div>
                <div class="col-lg-4 col-md-12">
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-body">
                            <h5 class="card-title">Status</h5>
                            <p class="mb-2">
                                @if($recoverable->status === App\DamageRecoverable::STATUS_PENDING)
                                    <span class="badge bg-warning">{{ $recoverable->status }}</span>
                                @elseif($recoverable->status === App\DamageRecoverable::STATUS_PARTIALLY)
                                    <span class="badge bg-info">{{ $recoverable->status }}</span>
                                @else
                                    <span class="badge bg-success">{{ $recoverable->status }}</span>
                                @endif
                            </p>
                            <p class="mb-1"><strong>Created By:</strong> {{ $recoverable->createdByUser ? trim($recoverable->createdByUser->first_name.' '.$recoverable->createdByUser->last_name) : '-' }}</p>
                            <p class="mb-0"><strong>Linked Invoice:</strong> {{ $recoverable->transaction->ref_no ?? '-' }}</p>
                        </div>
                    </div>
                </div>
            </div>

            <div class="row gx-4 gy-4">
                <div class="col-lg-7">
                    <div class="card border-0 shadow-sm mb-4">
                        <div class="card-header">
                            <h5 class="card-title mb-0">Adjustment Timeline</h5>
                        </div>
                        <div class="card-body p-0">
                            <div class="timeline p-3">
                                @foreach($timeline as $event)
                                    <div class="timeline-item mb-4">
                                        <div class="d-flex justify-content-between align-items-start mb-2">
                                            <div>
                                                <h6 class="mb-1">{{ $event['title'] }}</h6>
                                                <small class="text-muted">{{ $event['date'] ?? '-' }}</small>
                                            </div>
                                            <span class="badge bg-secondary text-uppercase">{{ $event['type'] }}</span>
                                        </div>
                                        <p class="mb-0">{{ $event['description'] }}</p>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-lg-5">
                    <div class="card border-0 shadow-sm mb-4">
                        <div class="card-header">
                            <h5 class="card-title mb-0">Purchase Adjustments</h5>
                        </div>
                        <div class="card-body table-responsive p-0">
                            <table class="table table-sm table-striped mb-0">
                                <thead>
                                    <tr>
                                        <th>Date</th>
                                        <th>Purchase Invoice</th>
                                        <th class="text-end">Amount</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($recoverable->adjustments as $adjustment)
                                        <tr>
                                            <td>{{ $adjustment->adjustment_date ? $adjustment->adjustment_date->format('Y-m-d') : '-' }}</td>
                                            <td>{{ $adjustment->purchaseTransaction->ref_no ?? '-' }}</td>
                                            <td class="text-end">{{ number_format((float) $adjustment->adjusted_amount, 2) }}</td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="3" class="text-center">No adjustments recorded.</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <div class="card border-0 shadow-sm">
                        <div class="card-header">
                            <h5 class="card-title mb-0">Audit History</h5>
                        </div>
                        <div class="card-body table-responsive p-0">
                            <table class="table table-sm table-hover mb-0">
                                <thead>
                                    <tr>
                                        <th>Date</th>
                                        <th>User</th>
                                        <th>Change</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($auditHistory as $audit)
                                        <tr>
                                            <td>{{ $audit->created_at ? \Carbon\Carbon::parse($audit->created_at)->format('Y-m-d H:i') : '-' }}</td>
                                            <td>{{ trim(($audit->first_name ?? '') . ' ' . ($audit->last_name ?? '')) ?: 'System' }}</td>
                                            <td>{{ $audit->previous_damage_amount }} → {{ $audit->new_damage_amount }} <span class="d-block text-muted">{{ $audit->remarks ?? '-' }}</span></td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="3" class="text-center">No audit history available.</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
@endsection
