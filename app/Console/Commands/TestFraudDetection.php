<?php

namespace App\Console\Commands;

use App\Models\Transaction;
use App\Services\FraudDetectionService;
use Illuminate\Console\Command;

class TestFraudDetection extends Command
{
    protected $signature = 'test:fraud';
    protected $description = 'Test fraud detection on existing transactions';

    public function handle()
    {
        $service = new FraudDetectionService();
        
        $this->info('Testing fraud detection...');
        
        // Get a high-amount transaction
        $transaction = Transaction::where('amount', '>', 10000)->first();
        
        if (!$transaction) {
            $this->error('No transactions with amount > 10000 found!');
            return;
        }
        
        $this->info("Testing transaction #{$transaction->id}");
        $this->info("Amount: \${$transaction->amount}");
        $this->info("Created at: {$transaction->created_at}");
        $this->info("Hour: {$transaction->created_at->hour}");
        
        $result = $service->analyze($transaction);
        
        $this->info("\nFraud Detection Result:");
        $this->info("Risk Score: {$result['risk_score']}");
        $this->info("Flags: " . implode(', ', $result['flags']));
        
        // Check audit logs
        $auditLog = $transaction->auditLogs()->first();
        
        if ($auditLog) {
            $this->info("\nAudit Log:");
            $this->info("Risk Score in DB: {$auditLog->risk_score}");
            $this->info("Flags in DB: " . implode(', ', $auditLog->flags ?? []));
        } else {
            $this->error("\nNo audit log found for this transaction!");
        }
        
        return 0;
    }
}
