@extends('layouts.app')

@section('title', 'Create Transaction')

@section('content')
<div class="max-w-2xl">
    <h1 class="text-2xl font-semibold mb-6">Create Transaction</h1>

    <form method="POST" action="{{ route('transactions.store') }}" class="bg-white border border-border p-6">
        @csrf

        <div class="mb-4">
            <label class="block text-xs mb-1 uppercase">User</label>
            <select name="user_id" required class="w-full px-3 py-2 border border-border text-sm">
                <option value="">Select user</option>
                @foreach($users as $user)
                    <option value="{{ $user->id }}" {{ old('user_id') == $user->id ? 'selected' : '' }}>
                        {{ $user->name }}
                    </option>
                @endforeach
            </select>
        </div>

        <div class="mb-4">
            <label class="block text-xs mb-1 uppercase">Amount</label>
            <input type="number" name="amount" step="0.01" min="0.01" max="9999999" value="{{ old('amount') }}" required 
                class="w-full px-3 py-2 border border-border text-sm mono">
        </div>

        <div class="mb-4">
            <label class="block text-xs mb-1 uppercase">Type</label>
            <select name="type" required class="w-full px-3 py-2 border border-border text-sm">
                <option value="credit" {{ old('type') === 'credit' ? 'selected' : '' }}>Credit</option>
                <option value="debit" {{ old('type') === 'debit' ? 'selected' : '' }}>Debit</option>
            </select>
        </div>

        <div class="mb-4">
            <label class="block text-xs mb-1 uppercase">Status</label>
            <select name="status" required class="w-full px-3 py-2 border border-border text-sm">
                <option value="pending" {{ old('status') === 'pending' ? 'selected' : '' }}>Pending</option>
                <option value="completed" {{ old('status') === 'completed' ? 'selected' : '' }}>Completed</option>
                <option value="failed" {{ old('status') === 'failed' ? 'selected' : '' }}>Failed</option>
                <option value="reversed" {{ old('status') === 'reversed' ? 'selected' : '' }}>Reversed</option>
            </select>
        </div>

        <div class="mb-6">
            <label class="block text-xs mb-1 uppercase">Description</label>
            <input type="text" name="description" value="{{ old('description') }}" maxlength="255"
                class="w-full px-3 py-2 border border-border text-sm">
        </div>

        <div class="flex gap-2">
            <button type="submit" class="px-4 py-2 bg-black text-white text-sm hover:opacity-80">
                Create Transaction
            </button>
            <a href="{{ route('transactions.index') }}" class="px-4 py-2 border border-border text-sm hover:opacity-60">
                Cancel
            </a>
        </div>
    </form>
</div>
@endsection
