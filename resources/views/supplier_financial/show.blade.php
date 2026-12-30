@extends('layouts.app')
@section('title', 'Supplier Financial Detail')

@section('content')
<section class="content">
    <div class="card shadow-sm border-0">
        <div class="card-header">
            <h3 class="card-title">Transaction Details</h3>
        </div>
        <div class="card-body">
            <p><strong>Reference:</strong> {{ $transaction->reference_no ?? '-' }}</p>
            <p><strong>Supplier:</strong> {{ $transaction->supplier->name ?? '-' }}</p>
            <p><strong>Type:</strong> {{ $transaction->type }}</p>
            <p><strong>Sub Type:</strong> {{ $transaction->sub_type ?? '-' }}</p>
            <p><strong>Amount:</strong> {{ number_format((float) $transaction->amount, 2) }}</p>
            <p><strong>Balance:</strong> {{ number_format((float) $transaction->remainingAmount(), 2) }}</p>
            <p><strong>Status:</strong> {{ ucfirst($transaction->status) }}</p>
            <p><strong>Remarks:</strong> {{ $transaction->remarks ?? '-' }}</p>
        </div>
    </div>
</section>
@endsection
