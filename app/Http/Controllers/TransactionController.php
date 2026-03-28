<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreTransactionRequest;
use App\Http\Requests\UpdateTransactionRequest;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Http\Request;

class TransactionController extends Controller
{
    public function index(Request $request)
    {
        $query = Transaction::with('user', 'auditLogs');

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('user_id')) {
            $query->where('user_id', $request->user_id);
        }

        if ($request->filled('date_from')) {
            $query->whereDate('created_at', '>=', $request->date_from);
        }

        if ($request->filled('date_to')) {
            $query->whereDate('created_at', '<=', $request->date_to);
        }

        if ($request->filled('risk_level')) {
            $query->whereHas('auditLogs', function ($q) use ($request) {
                switch ($request->risk_level) {
                    case 'high':
                        $q->where('risk_score', '>=', 70);
                        break;
                    case 'medium':
                        $q->whereBetween('risk_score', [40, 69]);
                        break;
                    case 'low':
                        $q->where('risk_score', '<', 40);
                        break;
                }
            });
        }

        $transactions = $query->orderBy('created_at', 'desc')->paginate(20);
        $users = User::orderBy('name')->get();

        return view('transactions.index', compact('transactions', 'users'));
    }

    public function create()
    {
        $users = User::orderBy('name')->get();
        return view('transactions.create', compact('users'));
    }

    public function store(StoreTransactionRequest $request)
    {
        $transaction = Transaction::create([
            ...$request->validated(),
            'ip_address' => $request->ip(),
            'metadata' => [
                'user_agent' => $request->userAgent(),
                'created_via' => 'web',
            ],
        ]);

        return redirect()
            ->route('transactions.show', $transaction)
            ->with('success', 'Transaction created successfully.');
    }

    public function show(Transaction $transaction)
    {
        $transaction->load('user', 'auditLogs.performedBy');
        return view('transactions.show', compact('transaction'));
    }

    public function edit(Transaction $transaction)
    {
        return view('transactions.edit', compact('transaction'));
    }

    public function update(UpdateTransactionRequest $request, Transaction $transaction)
    {
        $transaction->update($request->validated());

        return redirect()
            ->route('transactions.show', $transaction)
            ->with('success', 'Transaction updated successfully.');
    }

    public function destroy(Transaction $transaction)
    {
        $transaction->delete();

        return redirect()
            ->route('transactions.index')
            ->with('success', 'Transaction deleted successfully.');
    }
}
