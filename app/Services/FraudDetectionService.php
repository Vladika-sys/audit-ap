<?php

namespace App\Services;

use App\Models\Transaction;
use Illuminate\Support\Facades\DB;

class FraudDetectionService
{
    public function analyze(Transaction $transaction): array
    {
        $riskScore = 0;
        $flags = [];

        if ($transaction->amount > 10000) {
            $riskScore += 30;
            $flags[] = 'large_amount';
        }

        // Rule 2: Velocity Spike - check relative to transaction date
        $recentTransactions = Transaction::where('user_id', $transaction->user_id)
            ->where('id', '!=', $transaction->id)
            ->where('created_at', '>=', $transaction->created_at->copy()->subMinutes(10))
            ->where('created_at', '<=', $transaction->created_at)
            ->count();

        if ($recentTransactions >= 3) {
            $riskScore += 25;
            $flags[] = 'velocity_spike';
        }

        $hour = $transaction->created_at->hour;
        if ($hour >= 0 && $hour < 5) {
            $riskScore += 15;
            $flags[] = 'odd_hours';
        }

        // Rule 4: Rapid Reversal - check relative to transaction date
        if ($transaction->status === 'reversed') {
            $minutesSinceCreation = $transaction->created_at->diffInMinutes($transaction->updated_at);
            if ($minutesSinceCreation <= 60) {
                $riskScore += 35;
                $flags[] = 'rapid_reversal';
            }
        }

        // Rule 5: Duplicate Pattern - check relative to transaction date
        $duplicateCount = Transaction::where('user_id', $transaction->user_id)
            ->where('id', '!=', $transaction->id)
            ->where('amount', $transaction->amount)
            ->where('created_at', '>=', $transaction->created_at->copy()->subHours(24))
            ->where('created_at', '<=', $transaction->created_at)
            ->count();

        if ($duplicateCount >= 3) {
            $riskScore += 20;
            $flags[] = 'duplicate_pattern';
        }

        if ($transaction->ip_address) {
            $recentIps = Transaction::where('user_id', $transaction->user_id)
                ->where('id', '!=', $transaction->id)
                ->whereNotNull('ip_address')
                ->orderBy('created_at', 'desc')
                ->limit(5)
                ->pluck('ip_address')
                ->unique();

            if ($recentIps->isNotEmpty() && !$recentIps->contains($transaction->ip_address)) {
                $riskScore += 20;
                $flags[] = 'ip_mismatch';
            }
        }

        return [
            'risk_score' => min($riskScore, 100),
            'flags' => $flags,
        ];
    }
}
