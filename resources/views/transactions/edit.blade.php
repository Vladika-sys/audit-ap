@extends('layouts.app')

@section('title', 'Edit Transaction')

@section('content')
<div class="max-w-2xl">
    <h1 class="text-2xl font-semibold mb-6">Edit Transaction #{{ $transaction->id }}</h1>

    <form method="POST" action="{{ route('transactions.update', $transaction) }}" class="bg-white border border-border p-6">
        @csrf
        @method('PUT')

        <div class="mb-4">
            <label class="block text-xs mb-1 uppercase">Status</label>
            <select name="status" required class="w-full px-3 py-2 border border-border text-sm">
                <option value="pending" {{ $transaction->status === 'pending' ? 'selected' : '' }}>Pending</option>
                <option value="completed" {{ $transaction->status === 'completed' ? 'selected' : '' }}>Completed</option>
                <option value="failed" {{ $transaction->status === 'failed' ? 'selected' : '' }}>Failed</option>
                <option value="reversed" {{ $transaction->status === 'reversed' ? 'selected' : '' }}>Reversed</option>
            </select>
        </div>

        <div class="mb-6">
            <label class="block text-xs mb-1 uppercase">Description</label>
            <input type="text" name="description" value="{{ old('description', $transaction->description) }}" maxlength="255"
                class="w-full px-3 py-2 border border-border text-sm">
        </div>

        <div class="flex gap-2">
            <button type="submit" class="px-4 py-2 bg-black text-white text-sm hover:opacity-80">
                Update Transaction
            </button>
            <a href="{{ route('transactions.show', $transaction) }}" class="px-4 py-2 border border-border text-sm hover:opacity-60">
                Cancel
            </a>
        </div>
    </form>
</div>
@endsection
