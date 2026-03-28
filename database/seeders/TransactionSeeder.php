<?php

namespace Database\Seeders;

use App\Models\Transaction;
use App\Models\User;
use App\Services\FraudDetectionService;
use Illuminate\Database\Seeder;

class TransactionSeeder extends Seeder
{
    public function run(): void
    {
        $users = User::all();

        $statuses = ['pending', 'completed', 'failed', 'reversed'];
        $types = ['credit', 'debit'];
        $descriptions = [
            'Payment received',
            'Withdrawal',
            'Transfer to account',
            'Refund processed',
            'Purchase transaction',
            'Subscription payment',
            'Wire transfer',
            'Online payment',
            'ATM withdrawal',
            'Direct deposit',
            null,
        ];

        $ips = [
            '192.168.1.1',
            '10.0.0.1',
            '172.16.0.1',
            '203.0.113.1',
            '198.51.100.1',
            '45.76.123.45',
            '88.99.100.101',
        ];

        // STEP 1: Create 30 HIGH-RISK transactions (multiple flags)
        $this->command->info('Creating HIGH-RISK transactions...');
        
        // Date range: 1 Jan 2026 - 27 Mar 2026 (86 days)
        $startDate = \Carbon\Carbon::create(2026, 1, 1, 0, 0, 0);
        $endDate = \Carbon\Carbon::create(2026, 3, 27, 23, 59, 59);
        
        // Disable observer temporarily
        \App\Models\Transaction::unsetEventDispatcher();
        
        for ($i = 0; $i < 40; $i++) {
            $user = $users->random();
            $daysFromStart = rand(0, 86);
            
            // Create at odd hours (00:00-05:00) for +15 points
            $createdAt = $startDate->copy()
                ->addDays($daysFromStart)
                ->setHour(rand(0, 4))
                ->setMinute(rand(0, 59));

            // Large amount for +30 points
            $amount = rand(12000, 50000);

            // First, create 4 velocity transactions BEFORE the main one
            for ($j = 0; $j < 4; $j++) {
                Transaction::create([
                    'user_id' => $user->id,
                    'amount' => rand(1000, 5000),
                    'type' => $types[array_rand($types)],
                    'status' => 'completed',
                    'description' => 'Rapid transaction',
                    'ip_address' => $ips[array_rand($ips)],
                    'metadata' => ['velocity_test' => true],
                    'created_at' => $createdAt->copy()->subMinutes(9 - ($j * 2)),
                    'updated_at' => $createdAt->copy()->subMinutes(9 - ($j * 2)),
                ]);
            }

            // Now create the main HIGH-RISK transaction
            $transaction = Transaction::create([
                'user_id' => $user->id,
                'amount' => $amount,
                'type' => $types[array_rand($types)],
                'status' => 'completed',
                'description' => $descriptions[array_rand($descriptions)],
                'ip_address' => $ips[array_rand($ips)],
                'metadata' => [
                    'device' => 'Web',
                    'location' => 'Unknown',
                    'suspicious' => true,
                ],
                'created_at' => $createdAt,
                'updated_at' => $createdAt,
            ]);
        }
        
        // Re-enable observer and manually create audit logs
        \App\Models\Transaction::setEventDispatcher(new \Illuminate\Events\Dispatcher());
        
        $this->command->info('Creating audit logs for HIGH-RISK transactions...');
        $fraudService = new \App\Services\FraudDetectionService();
        
        Transaction::whereIn('id', Transaction::orderBy('id')->limit(200)->pluck('id'))
            ->each(function($transaction) use ($fraudService) {
                $analysis = $fraudService->analyze($transaction);
                \App\Models\AuditLog::create([
                    'transaction_id' => $transaction->id,
                    'user_id' => $transaction->user_id,
                    'action' => 'created',
                    'new_values' => $transaction->toArray(),
                    'risk_score' => $analysis['risk_score'],
                    'flags' => $analysis['flags'],
                    'created_at' => $transaction->created_at,
                ]);
                
                // If risk >= 40, set status to pending (needs review)
                if ($analysis['risk_score'] >= 40 && $transaction->status === 'completed') {
                    $transaction->update(['status' => 'pending']);
                }
            });

        // STEP 2: Create 20 transactions with RAPID REVERSAL (+35 points)
        $this->command->info('Creating RAPID REVERSAL transactions...');
        for ($i = 0; $i < 20; $i++) {
            $user = $users->random();
            $daysFromStart = rand(1, 86);
            $createdAt = $startDate->copy()->addDays($daysFromStart)->addHours(rand(6, 23));

            $transaction = Transaction::create([
                'user_id' => $user->id,
                'amount' => rand(5000, 15000),
                'type' => $types[array_rand($types)],
                'status' => 'reversed',
                'description' => 'Reversed transaction',
                'ip_address' => $ips[array_rand($ips)],
                'metadata' => ['reversed_quickly' => true],
                'created_at' => $createdAt,
                'updated_at' => $createdAt->copy()->addMinutes(30), // Reversed within 1 hour
            ]);
        }

        // STEP 3: Create 25 transactions with DUPLICATE PATTERN (+20 points)
        $this->command->info('Creating DUPLICATE PATTERN transactions...');
        for ($i = 0; $i < 5; $i++) {
            $user = $users->random();
            $amount = rand(500, 3000);
            $daysFromStart = rand(1, 80);
            $baseDate = $startDate->copy()->addDays($daysFromStart);

            // Create 5 transactions with same amount in 24h
            for ($j = 0; $j < 5; $j++) {
                Transaction::create([
                    'user_id' => $user->id,
                    'amount' => $amount,
                    'type' => 'debit',
                    'status' => 'completed',
                    'description' => 'Duplicate amount',
                    'ip_address' => $ips[array_rand($ips)],
                    'metadata' => ['duplicate_pattern' => true],
                    'created_at' => $baseDate->copy()->addHours($j * 4),
                    'updated_at' => $baseDate->copy()->addHours($j * 4),
                ]);
            }
        }

        // STEP 4: Create 30 transactions with IP MISMATCH (+20 points)
        $this->command->info('Creating IP MISMATCH transactions...');
        for ($i = 0; $i < 6; $i++) {
            $user = $users->random();
            $daysFromStart = rand(1, 80);
            $baseDate = $startDate->copy()->addDays($daysFromStart);

            // Create 6 transactions from same user with different IPs
            foreach ($ips as $index => $ip) {
                Transaction::create([
                    'user_id' => $user->id,
                    'amount' => rand(100, 2000),
                    'type' => $types[array_rand($types)],
                    'status' => 'completed',
                    'description' => 'Different IP',
                    'ip_address' => $ip,
                    'metadata' => ['ip_test' => true],
                    'created_at' => $baseDate->copy()->addHours($index * 2),
                    'updated_at' => $baseDate->copy()->addHours($index * 2),
                ]);
            }
        }

        // STEP 5: Create 200 NORMAL transactions (low risk)
        $this->command->info('Creating NORMAL transactions...');
        for ($i = 0; $i < 200; $i++) {
            $user = $users->random();
            
            // Distribute across 86 days (1 Jan - 27 Mar 2026)
            $daysFromStart = match (rand(1, 100)) {
                1, 2, 3, 4, 5 => rand(79, 86),        // Last week (20-27 Mar)
                6, 7, 8, 9, 10, 11, 12, 13, 14, 15 => rand(56, 78),  // Last month (Feb-Mar)
                default => rand(0, 55),                // Jan-Feb
            };
            
            $createdAt = $startDate->copy()
                ->addDays($daysFromStart)
                ->addHours(rand(6, 23)) // Normal hours (not 00:00-05:00)
                ->addMinutes(rand(0, 59));

            // Normal amounts (not triggering large_amount)
            $amount = rand(10, 9999);

            $status = match (rand(1, 100)) {
                1, 2 => 'reversed',
                3, 4, 5 => 'failed',
                6, 7, 8, 9, 10 => 'pending',
                default => 'completed',
            };

            Transaction::create([
                'user_id' => $user->id,
                'amount' => $amount,
                'type' => $types[array_rand($types)],
                'status' => $status,
                'description' => $descriptions[array_rand($descriptions)],
                'ip_address' => $ips[array_rand($ips)],
                'metadata' => [
                    'device' => ['Android', 'iOS', 'Web', 'Desktop'][rand(0, 3)],
                    'location' => ['US', 'UK', 'CA', 'AU', 'DE', 'FR'][rand(0, 5)],
                    'browser' => ['Chrome', 'Firefox', 'Safari', 'Edge'][rand(0, 3)],
                ],
                'created_at' => $createdAt,
                'updated_at' => $createdAt,
            ]);
        }

        $this->command->info('✅ Created 400+ transactions with varied risk levels!');
        $this->command->info('   - Date range: 1 Jan 2026 - 27 Mar 2026 (86 days)');
        
        // Create audit logs for remaining transactions
        $this->command->info('Creating audit logs for remaining transactions...');
        $fraudService = new \App\Services\FraudDetectionService();
        
        Transaction::whereDoesntHave('auditLogs')
            ->each(function($transaction) use ($fraudService) {
                $analysis = $fraudService->analyze($transaction);
                \App\Models\AuditLog::create([
                    'transaction_id' => $transaction->id,
                    'user_id' => $transaction->user_id,
                    'action' => 'created',
                    'new_values' => $transaction->toArray(),
                    'risk_score' => $analysis['risk_score'],
                    'flags' => $analysis['flags'],
                    'created_at' => $transaction->created_at,
                ]);
                
                // If risk >= 40, set status to pending (needs review)
                if ($analysis['risk_score'] >= 40 && $transaction->status === 'completed') {
                    $transaction->update(['status' => 'pending']);
                }
            });
        
        $highRisk = \App\Models\AuditLog::where('risk_score', '>=', 70)->count();
        $mediumRisk = \App\Models\AuditLog::whereBetween('risk_score', [40, 69])->count();
        $lowRisk = \App\Models\AuditLog::where('risk_score', '<', 40)->count();
        
        $pendingReview = Transaction::where('status', 'pending')->count();
        $completed = Transaction::where('status', 'completed')->count();
        
        $this->command->info("   - {$highRisk} HIGH-RISK (70-100 points)");
        $this->command->info("   - {$mediumRisk} MEDIUM-RISK (40-69 points)");
        $this->command->info("   - {$lowRisk} LOW-RISK (0-39 points)");
        $this->command->info("   - {$pendingReview} PENDING REVIEW (risk >= 40)");
        $this->command->info("   - {$completed} COMPLETED (risk < 40 or already reviewed)");
    }
}
