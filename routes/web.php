<?php

use App\Http\Controllers\AuditController;
use App\Http\Controllers\TransactionController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
})->name('home');

Route::middleware(['auth'])->group(function () {
    Route::get('/dashboard', function () {
        $stats = [
            'total_transactions' => \App\Models\Transaction::count(),
            'total_volume' => \App\Models\Transaction::sum('amount'),
            'today_transactions' => \App\Models\Transaction::whereDate('created_at', today())->count(),
            'today_volume' => \App\Models\Transaction::whereDate('created_at', today())->sum('amount'),
            'pending_count' => \App\Models\Transaction::where('status', 'pending')->count(),
            'high_risk_count' => \App\Models\Transaction::whereHas('auditLogs', function($q) {
                $q->where('risk_score', '>=', 70);
            })->count(),
        ];

        // Last 30 days transactions grouped by day
        $dailyTransactions = \App\Models\Transaction::selectRaw('DATE(created_at) as date, COUNT(*) as count, SUM(amount) as volume')
            ->where('created_at', '>=', now()->subDays(30))
            ->groupBy('date')
            ->orderBy('date')
            ->get();

        // Status distribution
        $statusDistribution = \App\Models\Transaction::selectRaw('status, COUNT(*) as count')
            ->groupBy('status')
            ->get()
            ->pluck('count', 'status');

        // Recent high-risk transactions
        $recentHighRisk = \App\Models\Transaction::with('user', 'auditLogs')
            ->whereHas('auditLogs', function($q) {
                $q->where('risk_score', '>=', 70);
            })
            ->orderBy('created_at', 'desc')
            ->limit(5)
            ->get();

        return view('dashboard', compact('stats', 'dailyTransactions', 'statusDistribution', 'recentHighRisk'));
    })->name('dashboard');

    Route::resource('transactions', TransactionController::class);
    
    // API endpoint for transaction details
    Route::get('/api/transactions/{transaction}', function(\App\Models\Transaction $transaction) {
        $transaction->load('user', 'auditLogs');
        return response()->json([
            'id' => $transaction->id,
            'user_name' => $transaction->user->name,
            'amount' => $transaction->amount,
            'type' => $transaction->type,
            'status' => $transaction->status,
            'description' => $transaction->description,
            'risk_score' => $transaction->latest_risk_score,
            'risk_level' => $transaction->risk_level,
            'flags' => $transaction->latest_flags,
            'created_at' => $transaction->created_at->format('Y-m-d H:i:s'),
        ]);
    });

    Route::middleware(['admin'])->prefix('audit')->name('audit.')->group(function () {
        Route::get('/', [AuditController::class, 'index'])->name('index');
        Route::get('/report', [AuditController::class, 'report'])->name('report');
        Route::get('/export', [AuditController::class, 'export'])->name('export');
        Route::post('/transactions/{transaction}/flag', [AuditController::class, 'flag'])->name('flag');
        Route::post('/transactions/{transaction}/review', [AuditController::class, 'review'])->name('review');
    });
});

require __DIR__.'/auth.php';
