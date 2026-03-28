<?php

namespace App\Observers;

use App\Models\AuditLog;
use App\Models\Transaction;
use App\Services\FraudDetectionService;

class TransactionObserver
{
    public function __construct(
        private FraudDetectionService $fraudDetectionService
    ) {}

    public function created(Transaction $transaction): void
    {
        $analysis = $this->fraudDetectionService->analyze($transaction);

        AuditLog::create([
            'transaction_id' => $transaction->id,
            'user_id' => $transaction->user_id,
            'action' => 'created',
            'new_values' => $transaction->toArray(),
            'risk_score' => $analysis['risk_score'],
            'flags' => $analysis['flags'],
            'created_at' => $transaction->created_at, // Use transaction's date
        ]);
    }

    public function updated(Transaction $transaction): void
    {
        $analysis = $this->fraudDetectionService->analyze($transaction);

        AuditLog::create([
            'transaction_id' => $transaction->id,
            'user_id' => $transaction->user_id,
            'action' => $transaction->status === 'reversed' ? 'reversed' : 'updated',
            'old_values' => $transaction->getOriginal(),
            'new_values' => $transaction->getChanges(),
            'risk_score' => $analysis['risk_score'],
            'flags' => $analysis['flags'],
            'performed_by' => auth()->id(),
            'created_at' => $transaction->updated_at, // Use transaction's updated date
        ]);
    }
}
