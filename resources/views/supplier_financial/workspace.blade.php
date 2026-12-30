@extends('layouts.app')
@section('title', 'Supplier Financial Workspace')

@section('content')
<section class="content-header no-print">
    <div class="row mb-3 align-items-center">
        <div class="col-md-8">
            <h1 class="tw-text-2xl tw-font-bold">Supplier Financial Workspace</h1>
            <p class="tw-text-sm tw-text-gray-600">Manage the financial position, timeline, recoverables, discounts and documents for one supplier.</p>
        </div>
        <div class="col-md-4 text-end">
            <a href="{{ route('supplier-financial.index') }}" class="btn btn-outline-secondary me-2">Back to Center</a>
            <a href="{{ route('supplier-financial.list-page') }}" class="btn btn-primary">Open Ledger</a>
        </div>
    </div>
</section>

<section class="content">
    <div class="row gx-3 gy-3">
        <div class="col-lg-4">
            <div class="card shadow-sm border-0 sticky-top" style="top: 1rem; z-index: 1;">
                <div class="card-body">
                    <div class="mb-4 text-center">
                        <div class="avatar avatar-xxl rounded-circle bg-secondary text-white d-inline-flex align-items-center justify-content-center mb-3" style="width: 96px; height: 96px; font-size: 2rem;">
                            {{ strtoupper(substr($supplier->name, 0, 1)) }}
                        </div>
                        <h4 class="mb-1">{{ $supplier->name }}</h4>
                        <p class="text-muted mb-0">Supplier</p>
                    </div>

                    <div class="mb-4">
                        <h6 class="text-uppercase text-muted small mb-3">Financial Summary</h6>
                        <div class="d-flex justify-content-between mb-2">
                            <span>Total Debit</span>
                            <strong>{{ number_format($summary['total_debit'], 2) }}</strong>
                        </div>
                        <div class="d-flex justify-content-between mb-2">
                            <span>Total Credit</span>
                            <strong>{{ number_format($summary['total_credit'], 2) }}</strong>
                        </div>
                        <div class="d-flex justify-content-between mb-2">
                            <span>Outstanding</span>
                            <strong>{{ number_format($summary['outstanding'], 2) }}</strong>
                        </div>
                        <div class="d-flex justify-content-between mb-2">
                            <span>Net Balance</span>
                            <strong>{{ number_format($summary['net_balance'], 2) }}</strong>
                        </div>
                        <div class="d-flex justify-content-between">
                            <span>Transactions</span>
                            <strong>{{ $summary['transaction_count'] }}</strong>
                        </div>
                    </div>

                    <div class="mb-4">
                        <h6 class="text-uppercase text-muted small mb-3">Quick Actions</h6>
                        <a href="{{ route('supplier-financial.workspace', $supplier->id) }}" class="btn btn-primary w-100 mb-2">Refresh Workspace</a>
                        <a href="{{ route('supplier-financial.statement', $supplier->id) }}" class="btn btn-success w-100 mb-2">View Statement</a>
                        <a href="{{ route('supplier-financial.list-page') }}?supplier_id={{ $supplier->id }}" class="btn btn-outline-secondary w-100 mb-2">Open Supplier Ledger</a>
                        <a href="{{ route('supplier-financial.reports') }}" class="btn btn-outline-secondary w-100">View Reports</a>
                    </div>

                    <div>
                        <h6 class="text-uppercase text-muted small mb-3">Documents & Notes</h6>
                        <div class="list-group">
                            @forelse($supplier->documentsAndnote as $document)
                                <div class="list-group-item py-3">
                                    <div class="d-flex justify-content-between align-items-start">
                                        <div>
                                            <strong>{{ $document->heading ?? 'Document/Note' }}</strong>
                                            <p class="mb-1 text-muted small">{{ Str::limit($document->description, 80) }}</p>
                                        </div>
                                        <span class="badge bg-secondary">{{ $document->created_at ? $document->created_at->format('Y-m-d') : '-' }}</span>
                                    </div>
                                </div>
                            @empty
                                <div class="list-group-item text-center text-muted">No linked documents found.</div>
                            @endforelse
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-8">
            <div class="card shadow-sm border-0 mb-4">
                <div class="card-body">
                    <ul class="nav nav-tabs nav-justified mb-3" role="tablist">
                        <li class="nav-item" role="presentation">
                            <button class="nav-link active" id="overview-tab" data-bs-toggle="tab" data-bs-target="#overview" type="button" role="tab" aria-controls="overview" aria-selected="true">Overview</button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link" id="timeline-tab" data-bs-toggle="tab" data-bs-target="#timeline" type="button" role="tab" aria-controls="timeline" aria-selected="false">Timeline</button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link" id="transactions-tab" data-bs-toggle="tab" data-bs-target="#transactions" type="button" role="tab" aria-controls="transactions" aria-selected="false">Transactions</button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link" id="documents-tab" data-bs-toggle="tab" data-bs-target="#documents" type="button" role="tab" aria-controls="documents" aria-selected="false">Documents</button>
                        </li>
                    </ul>

                    <div class="tab-content">
                        <div class="tab-pane fade show active" id="overview" role="tabpanel" aria-labelledby="overview-tab">
                            <div class="row gx-3 gy-3 mb-4">
                                <div class="col-md-4">
                                    <div class="card border-0 shadow-sm h-100">
                                        <div class="card-body">
                                            <h6 class="text-uppercase text-muted small">Outstanding</h6>
                                            <h3 class="mb-0 text-danger">{{ number_format($summary['outstanding'], 2) }}</h3>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="card border-0 shadow-sm h-100">
                                        <div class="card-body">
                                            <h6 class="text-uppercase text-muted small">Last Activity</h6>
                                            <p class="mb-0">{{ optional($transactions->first())->operation_date?->format('Y-m-d') ?? 'No activity' }}</p>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="card border-0 shadow-sm h-100">
                                        <div class="card-body">
                                            <h6 class="text-uppercase text-muted small">Recoverables</h6>
                                            <p class="mb-0">{{ $recoverables->count() }} record(s)</p>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="row gx-3 gy-3">
                                <div class="col-md-6">
                                    <div class="card border-0 shadow-sm h-100">
                                        <div class="card-body">
                                            <h6 class="mb-3">Recoverables</h6>
                                            @if($recoverables->isEmpty())
                                                <p class="text-muted">No recoverable transactions found.</p>
                                            @else
                                                <div class="table-responsive">
                                                    <table class="table table-sm mb-0">
                                                        <thead>
                                                            <tr>
                                                                <th>Date</th>
                                                                <th>Amount</th>
                                                                <th>Status</th>
                                                            </tr>
                                                        </thead>
                                                        <tbody>
                                                            @foreach($recoverables as $item)
                                                                <tr>
                                                                    <td>{{ $item->operation_date?->format('Y-m-d') ?? '-' }}</td>
                                                                    <td>{{ number_format((float) $item->amount, 2) }}</td>
                                                                    <td>{{ ucfirst($item->status) }}</td>
                                                                </tr>
                                                            @endforeach
                                                        </tbody>
                                                    </table>
                                                </div>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="card border-0 shadow-sm h-100">
                                        <div class="card-body">
                                            <h6 class="mb-3">Discounts</h6>
                                            @if($discounts->isEmpty())
                                                <p class="text-muted">No company discount transactions found.</p>
                                            @else
                                                <div class="table-responsive">
                                                    <table class="table table-sm mb-0">
                                                        <thead>
                                                            <tr>
                                                                <th>Date</th>
                                                                <th>Amount</th>
                                                                <th>Status</th>
                                                            </tr>
                                                        </thead>
                                                        <tbody>
                                                            @foreach($discounts as $item)
                                                                <tr>
                                                                    <td>{{ $item->operation_date?->format('Y-m-d') ?? '-' }}</td>
                                                                    <td>{{ number_format((float) $item->amount, 2) }}</td>
                                                                    <td>{{ ucfirst($item->status) }}</td>
                                                                </tr>
                                                            @endforeach
                                                        </tbody>
                                                    </table>
                                                </div>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="tab-pane fade" id="timeline" role="tabpanel" aria-labelledby="timeline-tab">
                            <div class="timeline p-3">
                                @forelse($timeline as $event)
                                    <div class="timeline-item mb-4">
                                        <div class="d-flex justify-content-between align-items-start mb-2">
                                            <div>
                                                <h6 class="mb-1">{{ $event['title'] }}</h6>
                                                <small class="text-muted">{{ $event['date'] ?? '-' }}</small>
                                            </div>
                                            <span class="badge bg-secondary">{{ $event['badge'] }}</span>
                                        </div>
                                        <p class="mb-1">{{ $event['description'] }}</p>
                                        <div class="small text-muted">Amount: {{ $event['amount'] }} @if($event['by']) · by {{ $event['by'] }} @endif</div>
                                    </div>
                                @empty
                                    <div class="text-center text-muted py-5">No timeline events available.</div>
                                @endforelse
                            </div>
                        </div>

                        <div class="tab-pane fade" id="transactions" role="tabpanel" aria-labelledby="transactions-tab">
                            <form method="GET" class="row gx-3 gy-3 mb-4">
                                <div class="col-md-4">
                                    <label class="form-label">Type</label>
                                    <select name="type" class="form-control">
                                        <option value="">All</option>
                                        <option value="debit" {{ $filters['type'] === 'debit' ? 'selected' : '' }}>Debit</option>
                                        <option value="credit" {{ $filters['type'] === 'credit' ? 'selected' : '' }}>Credit</option>
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label">Subtype</label>
                                    <select name="sub_type" class="form-control">
                                        <option value="">All</option>
                                        <option value="company_discount" {{ $filters['sub_type'] === 'company_discount' ? 'selected' : '' }}>Company Discount</option>
                                        <option value="damage_recoverable" {{ $filters['sub_type'] === 'damage_recoverable' ? 'selected' : '' }}>Damage Recoverable</option>
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label">Status</label>
                                    <select name="status" class="form-control">
                                        <option value="">All</option>
                                        <option value="pending" {{ $filters['status'] === 'pending' ? 'selected' : '' }}>Pending</option>
                                        <option value="partial" {{ $filters['status'] === 'partial' ? 'selected' : '' }}>Partial</option>
                                        <option value="adjusted" {{ $filters['status'] === 'adjusted' ? 'selected' : '' }}>Adjusted</option>
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label">From</label>
                                    <input type="date" name="from_date" value="{{ $filters['from_date'] }}" class="form-control" />
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label">To</label>
                                    <input type="date" name="to_date" value="{{ $filters['to_date'] }}" class="form-control" />
                                </div>
                                <div class="col-md-4 d-flex align-items-end">
                                    <button type="submit" class="btn btn-primary w-100">Filter</button>
                                </div>
                            </form>

                            <div class="table-responsive">
                                <table class="table table-hover table-striped">
                                    <thead>
                                        <tr>
                                            <th>Date</th>
                                            <th>Reference</th>
                                            <th>Type</th>
                                            <th>Subtype</th>
                                            <th>Amount</th>
                                            <th>Balance</th>
                                            <th>Status</th>
                                            <th>Created By</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse($transactions as $transaction)
                                            <tr>
                                                <td>{{ $transaction->operation_date?->format('Y-m-d') ?? '-' }}</td>
                                                <td>{{ $transaction->reference_no ?? '-' }}</td>
                                                <td>{{ ucfirst($transaction->type) }}</td>
                                                <td>{{ str_replace('_', ' ', ucfirst($transaction->sub_type ?? '-')) }}</td>
                                                <td>{{ number_format((float) $transaction->amount, 2) }}</td>
                                                <td>{{ number_format((float) $transaction->remainingAmount(), 2) }}</td>
                                                <td>{{ ucfirst($transaction->status) }}</td>
                                                <td>{{ $transaction->createdBy ? trim($transaction->createdBy->first_name.' '.$transaction->createdBy->last_name) : '-' }}</td>
                                            </tr>
                                        @empty
                                            <tr>
                                                <td colspan="8" class="text-center text-muted">No transactions match the filter.</td>
                                            </tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        <div class="tab-pane fade" id="documents" role="tabpanel" aria-labelledby="documents-tab">
                            <div class="mb-4">
                                <h5>Supplier Documents & Notes</h5>
                                <p class="text-muted">Notes and attachments linked to this supplier.</p>
                            </div>
                            <div class="list-group">
                                @forelse($supplier->documentsAndnote as $document)
                                    <div class="list-group-item">
                                        <div class="d-flex justify-content-between align-items-start">
                                            <div>
                                                <h6 class="mb-1">{{ $document->heading ?? 'Untitled' }}</h6>
                                                <p class="mb-2 text-muted small">{{ Str::limit($document->description, 120) }}</p>
                                                <div class="small text-muted">Added by {{ $document->createdBy ? trim($document->createdBy->first_name.' '.$document->createdBy->last_name) : 'System' }}</div>
                                            </div>
                                            <div class="text-end">
                                                <span class="badge bg-info">{{ $document->created_at ? $document->created_at->format('Y-m-d') : '-' }}</span>
                                            </div>
                                        </div>
                                    </div>
                                @empty
                                    <div class="list-group-item text-center text-muted">No documents or notes available.</div>
                                @endforelse
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
@endsection

@section('javascript')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        var firstTabEl = document.querySelector('#overview-tab');
        if (firstTabEl) {
            var tab = new bootstrap.Tab(firstTabEl);
            tab.show();
        }
    });
</script>
@endsection
