@extends('layouts.app')
@section('title', 'Damage Recoverables')

@section('content')
<div class="box box-primary">
    <div class="box-header with-border">
        <h3 class="box-title">Damage Recoverable Dashboard</h3>
    </div>
    <div class="box-body">
        <div class="row">
            @foreach([
                ['label' => 'Total Recoverable Amount', 'value' => number_format($stats['total_recoverable_amount'], 2)],
                ['label' => 'Pending Recoverable', 'value' => $stats['pending_recoverable']],
                ['label' => 'Partially Adjusted', 'value' => $stats['partially_adjusted']],
                ['label' => 'Fully Adjusted', 'value' => $stats['fully_adjusted']],
                ['label' => 'Today\'s Damage', 'value' => number_format($stats['today_damage'], 2)],
                ['label' => 'This Month Damage', 'value' => number_format($stats['this_month_damage'], 2)],
                ['label' => 'Total Adjusted', 'value' => number_format($stats['total_adjusted'], 2)],
                ['label' => 'Remaining Recoverable', 'value' => number_format($stats['remaining_recoverable'], 2)],
                ['label' => 'Average Recovery Time', 'value' => $stats['average_recovery_time'].' days'],
                ['label' => 'Oldest Pending Recoverable', 'value' => $stats['oldest_pending_recoverable'] ?? '-'],
                ['label' => 'Newest Recoverable', 'value' => $stats['newest_recoverable'] ?? '-'],
            ] as $card)
                <div class="col-md-3" style="margin-bottom: 15px;">
                    <div class="small-box bg-aqua">
                        <div class="inner">
                            <h4>{{ $card['value'] }}</h4>
                            <p>{{ $card['label'] }}</p>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
        <div class="text-right">
            <a href="{{ route('damage-recoverables.list-page') }}" class="btn btn-primary">Manage Recoverables</a>
            <a href="{{ route('damage-recoverables.reports') }}" class="btn btn-default">Reports</a>
        </div>
    </div>
</div>
@endsection
