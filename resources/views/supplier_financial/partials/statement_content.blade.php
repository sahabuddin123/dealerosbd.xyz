<section class="content-header no-print">
    <div class="row mb-3 align-items-center">
        <div class="col-md-8">
            <h1 class="tw-text-2xl tw-font-bold">Supplier Financial Statement</h1>
            <p class="tw-text-sm tw-text-gray-600">Generate a printable financial statement and reconciliation summary for this supplier.</p>
        </div>
        <div class="col-md-4 text-end">
            <a href="{{ route('supplier-financial.workspace', $supplier->id) }}" class="btn btn-outline-secondary me-2">Workspace</a>
            <a href="{{ route('supplier-financial.reports') }}" class="btn btn-default">Reports</a>
        </div>
    </div>
</section>

<section class="content">
    <div class="card shadow-sm border-0 mb-4">
        <div class="card-body">
            <div class="row align-items-center mb-4">
                <div class="col-md-6">
                    <h4>{{ $supplier->name }}</h4>
                    <p class="text-muted mb-1">Supplier</p>
                    <p class="mb-1">Outstanding: <strong>{{ number_format($summary['outstanding'], 2) }}</strong></p>
                    <p class="mb-1">Total Debit: <strong>{{ number_format($summary['total_debit'], 2) }}</strong></p>
                    <p class="mb-1">Total Credit: <strong>{{ number_format($summary['total_credit'], 2) }}</strong></p>
                    <p class="mb-1">Net Balance: <strong>{{ number_format($summary['net_balance'], 2) }}</strong></p>
                </div>
                <div class="col-md-6 text-md-end">
                    <a href="{{ route('supplier-financial.statement.pdf', array_merge(['id' => $supplier->id], request()->only(['type', 'sub_type', 'status', 'from_date', 'to_date']))) }}" class="btn btn-primary me-2">Download PDF</a>
                    <a href="{{ route('supplier-financial.statement.export-csv', array_merge(['id' => $supplier->id], request()->only(['type', 'sub_type', 'status', 'from_date', 'to_date']))) }}" class="btn btn-outline-secondary me-2">Export CSV</a>
                    <button class="btn btn-outline-success" data-bs-toggle="collapse" data-bs-target="#emailStatementPanel">Email Statement</button>
                </div>
            </div>

            <form method="GET" class="row gx-3 gy-3 mb-4">
                <div class="col-md-3">
                    <label class="form-label">Type</label>
                    <select name="type" class="form-control">
                        <option value="">All</option>
                        <option value="debit" {{ $filters['type'] === 'debit' ? 'selected' : '' }}>Debit</option>
                        <option value="credit" {{ $filters['type'] === 'credit' ? 'selected' : '' }}>Credit</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Subtype</label>
                    <select name="sub_type" class="form-control">
                        <option value="">All</option>
                        <option value="company_discount" {{ $filters['sub_type'] === 'company_discount' ? 'selected' : '' }}>Company Discount</option>
                        <option value="damage_recoverable" {{ $filters['sub_type'] === 'damage_recoverable' ? 'selected' : '' }}>Damage Recoverable</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Status</label>
                    <select name="status" class="form-control">
                        <option value="">All</option>
                        <option value="pending" {{ $filters['status'] === 'pending' ? 'selected' : '' }}>Pending</option>
                        <option value="partial" {{ $filters['status'] === 'partial' ? 'selected' : '' }}>Partial</option>
                        <option value="adjusted" {{ $filters['status'] === 'adjusted' ? 'selected' : '' }}>Adjusted</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label">From</label>
                    <input type="date" name="from_date" value="{{ $filters['from_date'] }}" class="form-control" />
                </div>
                <div class="col-md-3">
                    <label class="form-label">To</label>
                    <input type="date" name="to_date" value="{{ $filters['to_date'] }}" class="form-control" />
                </div>
                <div class="col-md-3 align-self-end">
                    <button type="submit" class="btn btn-primary w-100">Apply</button>
                </div>
            </form>

            <div class="collapse mb-4" id="emailStatementPanel">
                <div class="card card-body">
                    <form method="POST" action="{{ route('supplier-financial.statement.email', $supplier->id) }}">
                        @csrf
                        <input type="hidden" name="type" value="{{ $filters['type'] }}" />
                        <input type="hidden" name="sub_type" value="{{ $filters['sub_type'] }}" />
                        <input type="hidden" name="status" value="{{ $filters['status'] }}" />
                        <input type="hidden" name="from_date" value="{{ $filters['from_date'] }}" />
                        <input type="hidden" name="to_date" value="{{ $filters['to_date'] }}" />

                        <div class="row gx-3 gy-3">
                            <div class="col-md-6">
                                <label class="form-label">To Email</label>
                                <input type="email" name="to_email" class="form-control" required />
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Subject</label>
                                <input type="text" name="subject" class="form-control" value="Supplier Financial Statement" required />
                            </div>
                            <div class="col-12">
                                <label class="form-label">Message</label>
                                <textarea name="email_body" class="form-control" rows="4" required>Dear {{ $supplier->name }},

Please find attached the requested supplier financial statement for your review.

Regards,
{{ optional(auth()->user())->full_name ?? config('app.name') }}</textarea>
                            </div>
                            <div class="col-12 text-end">
                                <button type="submit" class="btn btn-success">Send Statement</button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>

            <div class="card mb-4">
                <div class="card-body">
                    <h5 class="mb-3">Statement Entries</h5>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Date</th>
                                    <th>Reference</th>
                                    <th>Type</th>
                                    <th>Subtype</th>
                                    <th>Amount</th>
                                    <th>Remaining</th>
                                    <th>Status</th>
                                    <th>Running Balance</th>
                                    <th>Notes</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($statementEntries as $entry)
                                    <tr>
                                        <td>{{ $entry['date'] ?? '-' }}</td>
                                        <td>{{ $entry['reference_no'] }}</td>
                                        <td>{{ $entry['type'] }}</td>
                                        <td>{{ $entry['sub_type'] }}</td>
                                        <td>{{ $entry['amount'] }}</td>
                                        <td>{{ $entry['remaining'] }}</td>
                                        <td>{{ $entry['status'] }}</td>
                                        <td>{{ $entry['running_balance'] }}</td>
                                        <td>{{ $entry['notes'] }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="9" class="text-center text-muted">No statement entries available.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div class="row gx-3 gy-3">
                <div class="col-lg-6">
                    <div class="card border-0 shadow-sm">
                        <div class="card-body">
                            <h5 class="mb-3">Reconciliation</h5>
                            <p class="text-muted mb-3">Settled and adjustment activity associated with this supplier.</p>
                            @if($adjustments->isEmpty())
                                <p class="text-muted">No reconciliation adjustments found.</p>
                            @else
                                <div class="table-responsive">
                                    <table class="table table-sm">
                                        <thead>
                                            <tr>
                                                <th>Date</th>
                                                <th>Source</th>
                                                <th>Target</th>
                                                <th>Amount</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach($adjustments as $adjustment)
                                                <tr>
                                                    <td>{{ $adjustment->adjustment_date ? $adjustment->adjustment_date->format('Y-m-d') : '-' }}</td>
                                                    <td>{{ $adjustment->sourceTransaction->reference_no ?? 'N/A' }}</td>
                                                    <td>{{ $adjustment->targetTransaction->reference_no ?? 'N/A' }}</td>
                                                    <td>{{ number_format((float) $adjustment->adjusted_amount, 2) }}</td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            @endif
                        </div>
                    </div>
                </div>
                <div class="col-lg-6">
                    <div class="card border-0 shadow-sm">
                        <div class="card-body">
                            <h5 class="mb-3">Exceptions</h5>
                            <p class="text-muted mb-3">Transactions requiring attention or not fully adjusted.</p>
                            @if($exceptions->isEmpty())
                                <p class="text-muted">No exceptions found.</p>
                            @else
                                <div class="table-responsive">
                                    <table class="table table-sm">
                                        <thead>
                                            <tr>
                                                <th>Date</th>
                                                <th>Reference</th>
                                                <th>Status</th>
                                                <th>Remaining</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach($exceptions as $transaction)
                                                <tr>
                                                    <td>{{ $transaction->operation_date?->format('Y-m-d') ?? '-' }}</td>
                                                    <td>{{ $transaction->reference_no ?? '-' }}</td>
                                                    <td>{{ ucfirst($transaction->status) }}</td>
                                                    <td>{{ number_format((float) $transaction->remainingAmount(), 2) }}</td>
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
    </div>
</section>
