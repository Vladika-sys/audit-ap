@extends('layouts.app')

@section('title', 'Transactions')

@section('content')
<div class="flex items-center justify-between mb-6">
    <h1 class="text-2xl font-semibold">Transactions</h1>
    <a href="{{ route('transactions.create') }}" class="px-4 py-2 bg-black text-white text-sm hover:opacity-80">
        New Transaction
    </a>
</div>

<form method="GET" class="mb-6 p-4 bg-white border border-border">
    <div class="grid grid-cols-5 gap-4">
        <div>
            <label class="block text-xs mb-1 uppercase">Status</label>
            <select name="status" class="w-full px-3 py-2 border border-border text-sm">
                <option value="">All</option>
                <option value="pending" {{ request('status') === 'pending' ? 'selected' : '' }}>Pending</option>
                <option value="completed" {{ request('status') === 'completed' ? 'selected' : '' }}>Completed</option>
                <option value="failed" {{ request('status') === 'failed' ? 'selected' : '' }}>Failed</option>
                <option value="reversed" {{ request('status') === 'reversed' ? 'selected' : '' }}>Reversed</option>
            </select>
        </div>
        <div>
            <label class="block text-xs mb-1 uppercase">User</label>
            <select name="user_id" class="w-full px-3 py-2 border border-border text-sm">
                <option value="">All</option>
                @foreach($users as $user)
                    <option value="{{ $user->id }}" {{ request('user_id') == $user->id ? 'selected' : '' }}>
                        {{ $user->name }}
                    </option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="block text-xs mb-1 uppercase">Risk Level</label>
            <select name="risk_level" class="w-full px-3 py-2 border border-border text-sm">
                <option value="">All</option>
                <option value="low" {{ request('risk_level') === 'low' ? 'selected' : '' }}>Low</option>
                <option value="medium" {{ request('risk_level') === 'medium' ? 'selected' : '' }}>Medium</option>
                <option value="high" {{ request('risk_level') === 'high' ? 'selected' : '' }}>High</option>
            </select>
        </div>
        <div>
            <label class="block text-xs mb-1 uppercase">Date From</label>
            <input type="date" name="date_from" value="{{ request('date_from') }}" class="w-full px-3 py-2 border border-border text-sm">
        </div>
        <div>
            <label class="block text-xs mb-1 uppercase">Date To</label>
            <input type="date" name="date_to" value="{{ request('date_to') }}" class="w-full px-3 py-2 border border-border text-sm">
        </div>
    </div>
    <div class="mt-4 flex gap-2">
        <button type="submit" class="px-4 py-2 bg-black text-white text-sm hover:opacity-80">Filter</button>
        <a href="{{ route('transactions.index') }}" class="px-4 py-2 border border-border text-sm hover:opacity-60">Clear</a>
    </div>
</form>

<div class="bg-white border border-border">
    <table class="w-full text-sm">
        <thead>
            <tr class="border-b border-border">
                <th class="text-left px-3 py-2 font-medium uppercase text-xs">ID</th>
                <th class="text-left px-3 py-2 font-medium uppercase text-xs">User</th>
                <th class="text-right px-3 py-2 font-medium uppercase text-xs">Amount</th>
                <th class="text-left px-3 py-2 font-medium uppercase text-xs">Type</th>
                <th class="text-left px-3 py-2 font-medium uppercase text-xs">Status</th>
                <th class="text-right px-3 py-2 font-medium uppercase text-xs">Risk</th>
                <th class="text-left px-3 py-2 font-medium uppercase text-xs">Date</th>
                <th class="text-right px-3 py-2 font-medium uppercase text-xs">Actions</th>
            </tr>
        </thead>
        <tbody>
            @forelse($transactions as $transaction)
                <tr class="border-b border-border last:border-0">
                    <td class="px-3 py-2 mono">{{ $transaction->id }}</td>
                    <td class="px-3 py-2">{{ $transaction->user->name }}</td>
                    <td class="px-3 py-2 text-right mono">{{ number_format($transaction->amount, 2) }}</td>
                    <td class="px-3 py-2 uppercase">{{ $transaction->type }}</td>
                    <td class="px-3 py-2">
                        <span class="uppercase text-xs border-l-2 pl-2 
                            {{ $transaction->status === 'completed' ? 'border-black' : '' }}
                            {{ $transaction->status === 'pending' ? 'border-warning' : '' }}
                            {{ $transaction->status === 'failed' || $transaction->status === 'reversed' ? 'border-danger' : '' }}">
                            {{ $transaction->status }}
                        </span>
                    </td>
                    <td class="px-3 py-2 text-right mono 
                        {{ $transaction->risk_level === 'high' ? 'text-danger' : '' }}
                        {{ $transaction->risk_level === 'medium' ? 'text-warning' : '' }}">
                        {{ $transaction->latest_risk_score }}/100
                    </td>
                    <td class="px-3 py-2 mono text-xs">{{ $transaction->created_at->format('Y-m-d H:i') }}</td>
                    <td class="px-3 py-2 text-right">
                        <a href="{{ route('transactions.show', $transaction) }}" class="text-xs hover:opacity-60">View</a>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="8" class="px-3 py-8 text-center text-gray-500">No transactions found</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>

<div class="mt-6">
    {{ $transactions->links('pagination.simple') }}
</div>
@endsection
