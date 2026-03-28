<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Transaction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AuditController extends Controller
{
    public function index(Request $request)
    {
        // Show only transactions that need review:
        // - status = pending
        // - AND (LATEST risk_score >= 40 OR has flags)
        // - AND not already reviewed (no 'reviewed' action in audit logs)
        
        $query = Transaction::with(['user', 'auditLogs' => function($q) {
            $q->orderBy('created_at', 'desc');
        }])
        ->where('status', 'pending')
        // Exclude transactions that have been reviewed
        ->whereDoesntHave('auditLogs', function($q) {
            $q->where('action', 'reviewed');
        });

        // Get all transactions and filter by latest risk score
        $transactions = $query->get()->filter(function($transaction) {
            $latestAudit = $transaction->auditLogs->first();
            if (!$latestAudit) {
                return false;
            }
            
            // Check if latest risk score >= 40 OR has flags
            $hasHighRisk = $latestAudit->risk_score >= 40;
            $hasFlags = $latestAudit->flags && 
                       is_array($latestAudit->flags) && 
                       count($latestAudit->flags) > 0;
            
            return $hasHighRisk || $hasFlags;
        });

        // Apply filters
        if ($request->filled('risk_level')) {
            $transactions = $transactions->filter(function($transaction) use ($request) {
                $latestRisk = $transaction->auditLogs->first()?->risk_score ?? 0;
                
                return match($request->risk_level) {
                    'high' => $latestRisk >= 70,
                    'medium' => $latestRisk >= 40 && $latestRisk < 70,
                    default => true,
                };
            });
        }

        if ($request->filled('flag')) {
            $transactions = $transactions->filter(function($transaction) use ($request) {
                $latestFlags = $transaction->auditLogs->first()?->flags ?? [];
                return in_array($request->flag, $latestFlags);
            });
        }

        if ($request->filled('date_from')) {
            $dateFrom = \Carbon\Carbon::parse($request->date_from);
            $transactions = $transactions->filter(function($transaction) use ($dateFrom) {
                return $transaction->created_at->gte($dateFrom);
            });
        }

        if ($request->filled('date_to')) {
            $dateTo = \Carbon\Carbon::parse($request->date_to)->endOfDay();
            $transactions = $transactions->filter(function($transaction) use ($dateTo) {
                return $transaction->created_at->lte($dateTo);
            });
        }

        // Sort by created_at desc
        $transactions = $transactions->sortByDesc('created_at');

        // Manual pagination
        $perPage = 20;
        $currentPage = $request->get('page', 1);
        $total = $transactions->count();
        $transactions = $transactions->slice(($currentPage - 1) * $perPage, $perPage)->values();

        $paginatedTransactions = new \Illuminate\Pagination\LengthAwarePaginator(
            $transactions,
            $total,
            $perPage,
            $currentPage,
            ['path' => $request->url(), 'query' => $request->query()]
        );

        $availableFlags = AuditLog::whereNotNull('flags')
            ->get()
            ->pluck('flags')
            ->flatten()
            ->unique()
            ->sort()
            ->values();

        return view('audit.index', [
            'transactions' => $paginatedTransactions,
            'availableFlags' => $availableFlags
        ]);
    }

    public function report()
    {
        $totalTransactions = Transaction::count();
        $totalVolume = Transaction::sum('amount');

        // SQLite compatible: check if flags is not null and not empty array
        $flaggedTransactions = Transaction::whereHas('auditLogs', function ($q) {
            $q->whereNotNull('flags')
              ->where('flags', '!=', '[]')
              ->where('flags', '!=', 'null');
        })->count();

        $highRiskTransactions = Transaction::whereHas('auditLogs', function ($q) {
            $q->where('risk_score', '>=', 70);
        })->count();

        $avgRiskScore = AuditLog::avg('risk_score') ?? 0;

        $riskDistribution = [
            'low' => Transaction::whereHas('auditLogs', function ($q) {
                $q->where('risk_score', '<', 40);
            })->count(),
            'medium' => Transaction::whereHas('auditLogs', function ($q) {
                $q->whereBetween('risk_score', [40, 69]);
            })->count(),
            'high' => Transaction::whereHas('auditLogs', function ($q) {
                $q->where('risk_score', '>=', 70);
            })->count(),
        ];

        $topFlagged = Transaction::with('user', 'auditLogs')
            ->whereHas('auditLogs')
            ->get()
            ->sortByDesc(fn($t) => $t->latest_risk_score)
            ->take(10);

        $flagFrequency = AuditLog::whereNotNull('flags')
            ->get()
            ->pluck('flags')
            ->flatten()
            ->countBy()
            ->sortDesc();

        return view('audit.report', compact(
            'totalTransactions',
            'totalVolume',
            'flaggedTransactions',
            'highRiskTransactions',
            'avgRiskScore',
            'riskDistribution',
            'topFlagged',
            'flagFrequency'
        ));
    }

    public function flag(Request $request, Transaction $transaction)
    {
        $request->validate([
            'notes' => ['required', 'string'],
        ]);

        AuditLog::create([
            'transaction_id' => $transaction->id,
            'user_id' => $transaction->user_id,
            'action' => 'flagged',
            'risk_score' => $transaction->latest_risk_score,
            'flags' => $transaction->latest_flags,
            'performed_by' => auth()->id(),
            'notes' => $request->notes,
            'created_at' => now(), // Manual actions use current time
        ]);

        return back()->with('success', 'Transaction flagged successfully.');
    }

    public function review(Request $request, Transaction $transaction)
    {
        $request->validate([
            'decision' => ['required', 'in:approved,rejected,needs_investigation'],
            'notes' => ['nullable', 'string'],
        ]);

        // Get the latest audit log for this transaction
        $latestAudit = $transaction->auditLogs()->latest()->first();

        $decisionText = match($request->decision) {
            'approved' => 'APPROVED',
            'rejected' => 'REJECTED',
            'needs_investigation' => 'NEEDS INVESTIGATION',
        };

        $notes = $decisionText;
        if ($request->filled('notes')) {
            $notes .= ' - ' . $request->notes;
        }

        // Update transaction status based on decision
        $newStatus = match($request->decision) {
            'approved' => 'completed',
            'rejected' => 'reversed',
            'needs_investigation' => 'pending', // Keep pending but flag it
        };

        $oldStatus = $transaction->status;
        $transaction->update(['status' => $newStatus]);

        // Create audit log for the review
        AuditLog::create([
            'transaction_id' => $transaction->id,
            'user_id' => $transaction->user_id,
            'action' => 'reviewed',
            'old_values' => ['status' => $oldStatus],
            'new_values' => ['status' => $newStatus],
            'risk_score' => $latestAudit?->risk_score ?? 0,
            'flags' => $latestAudit?->flags ?? [],
            'performed_by' => auth()->id(),
            'notes' => $notes,
            'created_at' => now(),
        ]);

        $message = match($request->decision) {
            'approved' => 'Transaction approved and marked as completed.',
            'rejected' => 'Transaction rejected and reversed.',
            'needs_investigation' => 'Transaction flagged for further investigation.',
        };

        return back()->with('success', $message);
    }

    public function export()
    {
        $filename = 'audit_report_' . now()->format('Y-m-d_His') . '.csv';

        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"$filename\"",
        ];

        $callback = function () {
            $file = fopen('php://output', 'w');

            fputcsv($file, [
                'Transaction ID',
                'User',
                'Amount',
                'Type',
                'Status',
                'Risk Score',
                'Risk Level',
                'Flags',
                'Created At',
            ]);

            Transaction::with('user', 'auditLogs')
                ->orderBy('created_at', 'desc')
                ->chunk(100, function ($transactions) use ($file) {
                    foreach ($transactions as $transaction) {
                        fputcsv($file, [
                            $transaction->id,
                            $transaction->user->name,
                            $transaction->amount,
                            $transaction->type,
                            $transaction->status,
                            $transaction->latest_risk_score,
                            $transaction->risk_level,
                            implode(', ', $transaction->latest_flags),
                            $transaction->created_at->format('Y-m-d H:i:s'),
                        ]);
                    }
                });

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }
}
