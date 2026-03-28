@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
<div class="mb-6">
    <h1 class="text-2xl font-semibold mb-2">Dashboard</h1>
    <p class="text-sm text-gray-600">Welcome back, {{ auth()->user()->name }}</p>
</div>

<div class="grid grid-cols-3 gap-4 mb-8">
    <div class="bg-white border border-border p-6">
        <div class="text-xs uppercase mb-2 text-gray-600">Total Transactions</div>
        <div class="text-3xl mono font-semibold">{{ number_format($stats['total_transactions']) }}</div>
        <div class="text-sm mono mt-1 text-gray-600">${{ number_format($stats['total_volume'], 2) }}</div>
    </div>

    <div class="bg-white border border-border p-6">
        <div class="text-xs uppercase mb-2 text-gray-600">Today</div>
        <div class="text-3xl mono font-semibold">{{ number_format($stats['today_transactions']) }}</div>
        <div class="text-sm mono mt-1 text-gray-600">${{ number_format($stats['today_volume'], 2) }}</div>
    </div>

    <div class="bg-white border border-border p-6">
        <div class="text-xs uppercase mb-2 text-gray-600">Pending</div>
        <div class="text-3xl mono font-semibold text-warning">{{ number_format($stats['pending_count']) }}</div>
        <div class="text-sm mt-1 text-gray-600">Awaiting review</div>
    </div>
</div>

<div class="grid grid-cols-3 gap-4 mb-8">
    <div class="bg-white border border-border p-6">
        <div class="text-xs uppercase mb-2 text-gray-600">High Risk</div>
        <div class="text-3xl mono font-semibold text-danger">{{ number_format($stats['high_risk_count']) }}</div>
        <div class="text-sm mt-1 text-gray-600">Risk score ≥ 70</div>
    </div>

    <div class="bg-white border border-border p-6">
        <div class="text-xs uppercase mb-2 text-gray-600">Completed</div>
        <div class="text-3xl mono font-semibold">{{ number_format($statusDistribution['completed'] ?? 0) }}</div>
        <div class="text-sm mt-1 text-gray-600">Successfully processed</div>
    </div>

    <div class="bg-white border border-border p-6">
        <div class="text-xs uppercase mb-2 text-gray-600">Failed</div>
        <div class="text-3xl mono font-semibold text-danger">{{ number_format($statusDistribution['failed'] ?? 0) }}</div>
        <div class="text-sm mt-1 text-gray-600">Processing errors</div>
    </div>
</div>

<div class="bg-white border border-border p-6 mb-8">
    <h2 class="text-xs uppercase mb-4 font-medium">Transaction Volume - Last 30 Days</h2>
    <div class="h-64 flex items-end gap-1">
        @php
            $maxVolume = $dailyTransactions->max('volume') ?: 1;
        @endphp
        @foreach($dailyTransactions as $day)
            <div class="flex-1 flex flex-col items-center group relative">
                <div class="w-full bg-black hover:opacity-80 transition-opacity" 
                     style="height: {{ ($day->volume / $maxVolume) * 100 }}%"
                     title="{{ $day->date }}: ${{ number_format($day->volume, 2) }}">
                </div>
                <div class="absolute -bottom-6 text-xs mono opacity-0 group-hover:opacity-100 transition-opacity whitespace-nowrap">
                    {{ \Carbon\Carbon::parse($day->date)->format('M d') }}
                </div>
                <div class="absolute -top-8 text-xs mono opacity-0 group-hover:opacity-100 transition-opacity bg-black text-white px-2 py-1">
                    ${{ number_format($day->volume, 0) }}
                </div>
            </div>
        @endforeach
    </div>
    <div class="mt-8 text-xs text-gray-600 text-center">Hover over bars to see details</div>
</div>

@if($recentHighRisk->count() > 0)
<div class="bg-white border border-border mb-8">
    <div class="px-6 py-4 border-b border-border">
        <h2 class="text-xs uppercase font-medium">Recent High-Risk Transactions</h2>
    </div>
    <table class="w-full text-sm">
        <thead>
            <tr class="border-b border-border">
                <th class="text-left px-3 py-2 font-medium uppercase text-xs">ID</th>
                <th class="text-left px-3 py-2 font-medium uppercase text-xs">User</th>
                <th class="text-right px-3 py-2 font-medium uppercase text-xs">Amount</th>
                <th class="text-right px-3 py-2 font-medium uppercase text-xs">Risk</th>
                <th class="text-left px-3 py-2 font-medium uppercase text-xs">Date</th>
                <th class="text-right px-3 py-2 font-medium uppercase text-xs">Actions</th>
            </tr>
        </thead>
        <tbody>
            @foreach($recentHighRisk as $transaction)
                <tr class="border-b border-border last:border-0">
                    <td class="px-3 py-2 mono">{{ $transaction->id }}</td>
                    <td class="px-3 py-2">{{ $transaction->user->name }}</td>
                    <td class="px-3 py-2 text-right mono">{{ number_format($transaction->amount, 2) }}</td>
                    <td class="px-3 py-2 text-right mono text-danger">{{ $transaction->latest_risk_score }}/100</td>
                    <td class="px-3 py-2 mono text-xs">{{ $transaction->created_at->format('Y-m-d H:i') }}</td>
                    <td class="px-3 py-2 text-right">
                        <a href="{{ route('transactions.show', $transaction) }}" class="text-xs hover:opacity-60">View</a>
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
@endif

<div class="grid grid-cols-2 gap-4">
    <div class="bg-white border border-border p-6">
        <h2 class="text-xs uppercase mb-4 font-medium">Quick Actions</h2>
        <div class="space-y-2">
            <a href="{{ route('transactions.create') }}" class="block px-4 py-2 border border-border text-sm hover:opacity-60">
                Create New Transaction
            </a>
            <a href="{{ route('transactions.index') }}" class="block px-4 py-2 border border-border text-sm hover:opacity-60">
                View All Transactions
            </a>
            @if(auth()->user()->is_admin)
                <a href="{{ route('audit.report') }}" class="block px-4 py-2 bg-black text-white text-sm hover:opacity-80">
                    View Audit Report
                </a>
            @endif
        </div>
    </div>

    <div class="bg-white border border-border p-6">
        <h2 class="text-xs uppercase mb-4 font-medium">Status Distribution</h2>
        <div class="space-y-3">
            @foreach($statusDistribution as $status => $count)
                @php
                    $percentage = $stats['total_transactions'] > 0 ? ($count / $stats['total_transactions']) * 100 : 0;
                @endphp
                <div>
                    <div class="flex items-center justify-between mb-1">
                        <span class="text-sm uppercase">{{ $status }}</span>
                        <span class="text-sm mono">{{ $count }} ({{ number_format($percentage, 1) }}%)</span>
                    </div>
                    <div class="h-2 bg-bg border border-border">
                        <div class="h-full 
                            {{ $status === 'completed' ? 'bg-black' : '' }}
                            {{ $status === 'pending' ? 'bg-warning' : '' }}
                            {{ $status === 'failed' || $status === 'reversed' ? 'bg-danger' : '' }}"
                            style="width: {{ $percentage }}%">
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</div>
@endsection
