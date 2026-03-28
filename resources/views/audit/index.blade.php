@extends('layouts.app')

@section('title', 'Pending Review')

@section('content')
<h1 class="text-2xl font-semibold mb-2">Pending Review</h1>
<p class="text-sm text-gray-600 mb-6">Transactions with medium/high risk that require admin approval</p>

<form method="GET" class="mb-6 p-4 bg-white border border-border">
    <div class="grid grid-cols-3 gap-4">
        <div>
            <label class="block text-xs mb-1 uppercase">Risk Level</label>
            <select name="risk_level" class="w-full px-3 py-2 border border-border text-sm">
                <option value="">All</option>
                <option value="medium" {{ request('risk_level') === 'medium' ? 'selected' : '' }}>Medium</option>
                <option value="high" {{ request('risk_level') === 'high' ? 'selected' : '' }}>High</option>
            </select>
        </div>
        <div>
            <label class="block text-xs mb-1 uppercase">Flag</label>
            <select name="flag" class="w-full px-3 py-2 border border-border text-sm">
                <option value="">All</option>
                @foreach($availableFlags as $flag)
                    <option value="{{ $flag }}" {{ request('flag') === $flag ? 'selected' : '' }}>
                        {{ str_replace('_', ' ', $flag) }}
                    </option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="block text-xs mb-1 uppercase">Date From</label>
            <input type="date" name="date_from" value="{{ request('date_from') }}" class="w-full px-3 py-2 border border-border text-sm">
        </div>
    </div>
    <div class="mt-4 flex gap-2">
        <button type="submit" class="px-4 py-2 bg-black text-white text-sm hover:opacity-80">Filter</button>
        <a href="{{ route('audit.index') }}" class="px-4 py-2 border border-border text-sm hover:opacity-60">Clear</a>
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
                <th class="text-right px-3 py-2 font-medium uppercase text-xs">Risk</th>
                <th class="text-left px-3 py-2 font-medium uppercase text-xs">Flags</th>
                <th class="text-left px-3 py-2 font-medium uppercase text-xs">Date</th>
                <th class="text-right px-3 py-2 font-medium uppercase text-xs">Actions</th>
            </tr>
        </thead>
        <tbody>
            @forelse($transactions as $transaction)
                <tr class="border-b border-border last:border-0">
                    <td class="px-3 py-2 mono">
                        <a href="{{ route('transactions.show', $transaction) }}" class="hover:opacity-60">
                            #{{ $transaction->id }}
                        </a>
                    </td>
                    <td class="px-3 py-2">{{ $transaction->user->name }}</td>
                    <td class="px-3 py-2 text-right mono">${{ number_format($transaction->amount, 2) }}</td>
                    <td class="px-3 py-2 uppercase text-xs">{{ $transaction->type }}</td>
                    <td class="px-3 py-2 text-right mono 
                        {{ $transaction->latest_risk_score >= 70 ? 'text-danger' : '' }}
                        {{ $transaction->latest_risk_score >= 40 && $transaction->latest_risk_score < 70 ? 'text-warning' : '' }}">
                        {{ $transaction->latest_risk_score }}/100
                    </td>
                    <td class="px-3 py-2 text-xs">
                        @if($transaction->latest_flags && count($transaction->latest_flags) > 0)
                            {{ implode(', ', array_map(fn($f) => str_replace('_', ' ', $f), $transaction->latest_flags)) }}
                        @else
                            —
                        @endif
                    </td>
                    <td class="px-3 py-2 mono text-xs">{{ $transaction->created_at->format('Y-m-d H:i') }}</td>
                    <td class="px-3 py-2 text-right">
                        <button onclick="openReviewModal({{ $transaction->id }})" class="px-3 py-1 bg-black text-white text-xs hover:opacity-80">
                            Review
                        </button>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="8" class="px-3 py-8 text-center text-gray-500">
                        No transactions pending review
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>

<div class="mt-6">
    {{ $transactions->links('pagination.simple') }}
</div>

<!-- Review Modal -->
<div id="reviewModal" class="hidden fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50">
    <div class="bg-white border border-border p-6 max-w-2xl w-full mx-4 max-h-[90vh] overflow-y-auto">
        <h3 class="text-lg font-semibold mb-2">Review Transaction</h3>
        <p class="text-xs text-gray-600 mb-4 pb-4 border-b border-border">
            Your decision will change the transaction status:
            <br>• APPROVED → Status becomes "completed"
            <br>• REJECTED → Status becomes "reversed"
            <br>• NEEDS INVESTIGATION → Remains "pending" for further review
        </p>
        
        <!-- Transaction Details -->
        <div class="mb-6 p-4 bg-bg border border-border">
            <h4 class="text-xs uppercase font-medium mb-3">Transaction Details</h4>
            <div id="transactionDetails" class="space-y-2 text-sm">
                <!-- Will be populated by JavaScript -->
            </div>
        </div>
        
        <form id="reviewForm" method="POST" action="">
            @csrf
            
            <div class="mb-4">
                <label class="block text-xs mb-2 uppercase font-medium">Decision</label>
                <div class="space-y-2">
                    <label class="flex items-center gap-3 p-3 border border-border hover:bg-gray-50 cursor-pointer">
                        <input type="radio" name="decision" value="approved" class="w-4 h-4" required>
                        <div>
                            <div class="font-medium text-sm">APPROVED</div>
                            <div class="text-xs text-gray-600">Mark transaction as completed</div>
                        </div>
                    </label>
                    
                    <label class="flex items-center gap-3 p-3 border border-border hover:bg-gray-50 cursor-pointer">
                        <input type="radio" name="decision" value="rejected" class="w-4 h-4" required>
                        <div>
                            <div class="font-medium text-sm">REJECTED</div>
                            <div class="text-xs text-gray-600">Reverse this transaction (fraudulent)</div>
                        </div>
                    </label>
                    
                    <label class="flex items-center gap-3 p-3 border border-border hover:bg-gray-50 cursor-pointer">
                        <input type="radio" name="decision" value="needs_investigation" class="w-4 h-4" required>
                        <div>
                            <div class="font-medium text-sm">NEEDS INVESTIGATION</div>
                            <div class="text-xs text-gray-600">Keep pending for additional verification</div>
                        </div>
                    </label>
                </div>
            </div>
            
            <div class="mb-4">
                <label class="block text-xs mb-1 uppercase">Notes (Optional)</label>
                <textarea name="notes" rows="3" class="w-full px-3 py-2 border border-border text-sm" placeholder="Add reason for your decision..."></textarea>
            </div>
            
            <div class="flex gap-2">
                <button type="submit" class="px-4 py-2 bg-black text-white text-sm hover:opacity-80">
                    Submit Decision
                </button>
                <button type="button" onclick="closeReviewModal()" class="px-4 py-2 border border-border text-sm hover:opacity-60">
                    Cancel
                </button>
            </div>
        </form>
    </div>
</div>

<script>
function openReviewModal(transactionId) {
    // Set form action
    const form = document.getElementById('reviewForm');
    form.action = `/audit/transactions/${transactionId}/review`;
    
    // Show modal
    const modal = document.getElementById('reviewModal');
    modal.classList.remove('hidden');
    
    // Fetch transaction details
    fetchTransactionDetails(transactionId);
}

function fetchTransactionDetails(transactionId) {
    const detailsContainer = document.getElementById('transactionDetails');
    detailsContainer.innerHTML = '<div class="text-xs text-gray-500">Loading...</div>';
    
    fetch(`/api/transactions/${transactionId}`)
        .then(response => response.json())
        .then(data => {
            detailsContainer.innerHTML = `
                <div class="flex justify-between py-1 border-b border-border">
                    <span class="text-gray-600">Transaction ID:</span>
                    <span class="font-mono">#${data.id}</span>
                </div>
                <div class="flex justify-between py-1 border-b border-border">
                    <span class="text-gray-600">User:</span>
                    <span>${data.user_name}</span>
                </div>
                <div class="flex justify-between py-1 border-b border-border">
                    <span class="text-gray-600">Amount:</span>
                    <span class="font-mono">$${parseFloat(data.amount).toFixed(2)}</span>
                </div>
                <div class="flex justify-between py-1 border-b border-border">
                    <span class="text-gray-600">Type:</span>
                    <span class="uppercase">${data.type}</span>
                </div>
                <div class="flex justify-between py-1 border-b border-border">
                    <span class="text-gray-600">Current Status:</span>
                    <span class="uppercase">${data.status}</span>
                </div>
                <div class="flex justify-between py-1 border-b border-border">
                    <span class="text-gray-600">Risk Score:</span>
                    <span class="font-mono ${data.risk_score >= 70 ? 'text-danger' : data.risk_score >= 40 ? 'text-warning' : ''}">${data.risk_score}/100</span>
                </div>
                <div class="flex justify-between py-1 border-b border-border">
                    <span class="text-gray-600">Risk Level:</span>
                    <span class="uppercase ${data.risk_score >= 70 ? 'text-danger' : data.risk_score >= 40 ? 'text-warning' : ''}">${data.risk_level}</span>
                </div>
                ${data.flags && data.flags.length > 0 ? `
                <div class="py-1 border-b border-border">
                    <span class="text-gray-600">Fraud Flags:</span>
                    <div class="mt-1 space-y-1">
                        ${data.flags.map(flag => `<div class="text-xs uppercase border-l-2 border-danger pl-2">${flag.replace(/_/g, ' ')}</div>`).join('')}
                    </div>
                </div>
                ` : ''}
                <div class="flex justify-between py-1">
                    <span class="text-gray-600">Date:</span>
                    <span class="font-mono text-xs">${data.created_at}</span>
                </div>
            `;
        })
        .catch(error => {
            console.error('Error fetching transaction details:', error);
            detailsContainer.innerHTML = `
                <div class="text-xs text-danger">Could not load transaction details.</div>
                <a href="/transactions/${transactionId}" target="_blank" class="text-xs text-black hover:opacity-60 mt-2 inline-block">Open in new tab →</a>
            `;
        });
}

function closeReviewModal() {
    const modal = document.getElementById('reviewModal');
    modal.classList.add('hidden');
}

// Close modal on ESC key
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        closeReviewModal();
    }
});

// Close modal on background click
document.getElementById('reviewModal')?.addEventListener('click', function(e) {
    if (e.target === this) {
        closeReviewModal();
    }
});
</script>
@endsection
