@extends('layouts.app')

@section('title', 'Transaction Details')

@section('content')
<div class="flex items-center justify-between mb-6">
    <h1 class="text-2xl font-semibold">Transaction #{{ $transaction->id }}</h1>
    <div class="flex gap-2">
        <a href="{{ route('transactions.edit', $transaction) }}" class="px-4 py-2 border border-border text-sm hover:opacity-60">
            Edit
        </a>
        @if(auth()->user()->is_admin)
            <button onclick="document.getElementById('flagModal').classList.remove('hidden')" 
                class="px-4 py-2 border border-border text-sm hover:opacity-60 flex items-center gap-2">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 21v-4m0 0V5a2 2 0 012-2h6.5l1 1H21l-3 6 3 6h-8.5l-1-1H5a2 2 0 00-2 2zm9-13.5V9"/>
                </svg>
            </button>
        @endif
        <form method="POST" action="{{ route('transactions.destroy', $transaction) }}" onsubmit="return confirm('Delete this transaction?')">
            @csrf
            @method('DELETE')
            <button type="submit" class="px-4 py-2 border border-danger text-danger text-sm hover:opacity-60">
                Delete
            </button>
        </form>
    </div>
</div>

<div class="grid grid-cols-2 gap-6 mb-8">
    <div class="bg-white border border-border p-6">
        <h2 class="text-xs uppercase mb-4 font-medium">Transaction Details</h2>
        <dl class="space-y-3">
            <div class="flex justify-between">
                <dt class="text-sm text-gray-600">User</dt>
                <dd class="text-sm">{{ $transaction->user->name }}</dd>
            </div>
            <div class="flex justify-between">
                <dt class="text-sm text-gray-600">Amount</dt>
                <dd class="text-sm mono">{{ number_format($transaction->amount, 2) }}</dd>
            </div>
            <div class="flex justify-between">
                <dt class="text-sm text-gray-600">Type</dt>
                <dd class="text-sm uppercase">{{ $transaction->type }}</dd>
            </div>
            <div class="flex justify-between">
                <dt class="text-sm text-gray-600">Status</dt>
                <dd>
                    <span class="uppercase text-xs border-l-2 pl-2 
                        {{ $transaction->status === 'completed' ? 'border-black' : '' }}
                        {{ $transaction->status === 'pending' ? 'border-warning' : '' }}
                        {{ $transaction->status === 'failed' || $transaction->status === 'reversed' ? 'border-danger' : '' }}">
                        {{ $transaction->status }}
                    </span>
                </dd>
            </div>
            <div class="flex justify-between">
                <dt class="text-sm text-gray-600">Description</dt>
                <dd class="text-sm">{{ $transaction->description ?? '—' }}</dd>
            </div>
            <div class="flex justify-between">
                <dt class="text-sm text-gray-600">IP Address</dt>
                <dd class="text-sm mono">{{ $transaction->ip_address ?? '—' }}</dd>
            </div>
            <div class="flex justify-between">
                <dt class="text-sm text-gray-600">Created</dt>
                <dd class="text-sm mono">{{ $transaction->created_at->format('Y-m-d H:i:s') }}</dd>
            </div>
        </dl>
    </div>

    <div class="bg-white border border-border p-6">
        <h2 class="text-xs uppercase mb-4 font-medium">Risk Assessment</h2>
        <dl class="space-y-3">
            <div class="flex justify-between">
                <dt class="text-sm text-gray-600">Risk Score</dt>
                <dd class="text-sm mono 
                    {{ $transaction->risk_level === 'high' ? 'text-danger' : '' }}
                    {{ $transaction->risk_level === 'medium' ? 'text-warning' : '' }}">
                    {{ $transaction->latest_risk_score }}/100
                </dd>
            </div>
            <div class="flex justify-between">
                <dt class="text-sm text-gray-600">Risk Level</dt>
                <dd class="text-sm uppercase">{{ $transaction->risk_level }}</dd>
            </div>
            <div>
                <dt class="text-sm text-gray-600 mb-2">Flags</dt>
                <dd>
                    @if(count($transaction->latest_flags) > 0)
                        <div class="space-y-1">
                            @foreach($transaction->latest_flags as $flag)
                                <div class="text-xs uppercase border-l-2 border-danger pl-2">{{ str_replace('_', ' ', $flag) }}</div>
                            @endforeach
                        </div>
                    @else
                        <span class="text-sm">None</span>
                    @endif
                </dd>
            </div>
        </dl>
    </div>
</div>

<div class="bg-white border border-border">
    <div class="px-6 py-4 border-b border-border">
        <h2 class="text-xs uppercase font-medium">Audit Trail</h2>
    </div>
    <table class="w-full text-sm">
        <thead>
            <tr class="border-b border-border">
                <th class="text-left px-3 py-2 font-medium uppercase text-xs">Action</th>
                <th class="text-left px-3 py-2 font-medium uppercase text-xs">Risk Score</th>
                <th class="text-left px-3 py-2 font-medium uppercase text-xs">Flags</th>
                <th class="text-left px-3 py-2 font-medium uppercase text-xs">Performed By</th>
                <th class="text-left px-3 py-2 font-medium uppercase text-xs">Notes</th>
                <th class="text-left px-3 py-2 font-medium uppercase text-xs">Date</th>
            </tr>
        </thead>
        <tbody>
            @forelse($transaction->auditLogs as $log)
                <tr class="border-b border-border last:border-0 {{ $log->action === 'reviewed' ? 'bg-green-50' : '' }}">
                    <td class="px-3 py-2 uppercase">
                        {{ $log->action }}
                        @if($log->action === 'reviewed')
                            <span class="text-xs text-green-600 ml-2">✓</span>
                        @endif
                    </td>
                    <td class="px-3 py-2 mono">{{ $log->risk_score }}/100</td>
                    <td class="px-3 py-2 text-xs">
                        @if($log->flags && count($log->flags) > 0)
                            {{ implode(', ', array_map(fn($f) => str_replace('_', ' ', $f), $log->flags)) }}
                        @else
                            —
                        @endif
                    </td>
                    <td class="px-3 py-2">{{ $log->performedBy?->name ?? '—' }}</td>
                    <td class="px-3 py-2 text-xs">{{ $log->notes ?? '—' }}</td>
                    <td class="px-3 py-2 mono text-xs">{{ $log->created_at->format('Y-m-d H:i:s') }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" class="px-3 py-8 text-center text-gray-500">No audit logs</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>

@if(auth()->user()->is_admin)
<div id="flagModal" class="hidden fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center">
    <div class="bg-white border border-border p-6 max-w-md w-full">
        <h3 class="text-lg font-semibold mb-4">Flag Transaction</h3>
        <form method="POST" action="{{ route('audit.flag', $transaction) }}">
            @csrf
            <div class="mb-4">
                <label class="block text-xs mb-1 uppercase">Notes</label>
                <textarea name="notes" rows="4" required class="w-full px-3 py-2 border border-border text-sm"></textarea>
            </div>
            <div class="flex gap-2">
                <button type="submit" class="px-4 py-2 bg-black text-white text-sm hover:opacity-80">
                    Flag Transaction
                </button>
                <button type="button" onclick="document.getElementById('flagModal').classList.add('hidden')" 
                    class="px-4 py-2 border border-border text-sm hover:opacity-60">
                    Cancel
                </button>
            </div>
        </form>
    </div>
</div>
@endif
@endsection
