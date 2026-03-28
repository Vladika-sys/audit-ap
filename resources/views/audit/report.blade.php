<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Audit Report</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Mono:wght@400;500;600&family=DM+Sans:wght@400;500;600&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['DM Sans', 'sans-serif'],
                        mono: ['IBM Plex Mono', 'monospace'],
                    }
                }
            }
        }
    </script>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'DM Sans', sans-serif; background: #0F0F0F; color: #F7F6F3; }
        .mono { font-family: 'IBM Plex Mono', monospace; }
    </style>
</head>
<body>
    <nav class="bg-[#2A2A2A] border-b border-[#3A3A3A]">
        <div class="max-w-[1600px] mx-auto px-6 py-4 flex items-center justify-between">
            <a href="{{ route('dashboard') }}" class="text-lg font-semibold">AUDIT SYSTEM</a>
            <div class="flex items-center gap-8">
                <a href="{{ route('transactions.index') }}" class="text-sm hover:opacity-60">Transactions</a>
                <a href="{{ route('audit.index') }}" class="text-sm hover:opacity-60">Audit Logs</a>
                <a href="{{ route('audit.report') }}" class="text-sm opacity-100">Report</a>
                <form method="POST" action="{{ route('logout') }}" class="inline">
                    @csrf
                    <button type="submit" class="text-sm hover:opacity-60">Logout</button>
                </form>
            </div>
        </div>
    </nav>

    <main class="max-w-[1600px] mx-auto px-6 py-8">
        <div class="flex items-center justify-between mb-8">
            <h1 class="text-3xl font-semibold">Audit Report</h1>
            <a href="{{ route('audit.export') }}" class="px-4 py-2 bg-[#F7F6F3] text-[#0F0F0F] text-sm hover:opacity-80 flex items-center gap-2">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/>
                </svg>
                Export CSV
            </a>
        </div>

        <div class="grid grid-cols-4 gap-4 mb-8">
            <div class="bg-[#2A2A2A] border border-[#3A3A3A] p-6">
                <div class="text-xs uppercase mb-2 opacity-60">Total Transactions</div>
                <div class="text-3xl mono font-semibold">{{ number_format($totalTransactions) }}</div>
                <div class="text-sm mono mt-1">${{ number_format($totalVolume, 2) }}</div>
            </div>

            <div class="bg-[#2A2A2A] border border-[#3A3A3A] p-6">
                <div class="text-xs uppercase mb-2 opacity-60">Flagged Transactions</div>
                <div class="text-3xl mono font-semibold text-[#D94F3D]">{{ number_format($flaggedTransactions) }}</div>
                <div class="text-sm mono mt-1">{{ $totalTransactions > 0 ? number_format(($flaggedTransactions / $totalTransactions) * 100, 1) : 0 }}% of total</div>
            </div>

            <div class="bg-[#2A2A2A] border border-[#3A3A3A] p-6">
                <div class="text-xs uppercase mb-2 opacity-60">High Risk Transactions</div>
                <div class="text-3xl mono font-semibold text-[#D94F3D]">{{ number_format($highRiskTransactions) }}</div>
                <div class="text-sm mono mt-1">Risk ≥ 70</div>
            </div>

            <div class="bg-[#2A2A2A] border border-[#3A3A3A] p-6">
                <div class="text-xs uppercase mb-2 opacity-60">Avg Risk Score</div>
                <div class="text-3xl mono font-semibold 
                    {{ $avgRiskScore >= 70 ? 'text-[#D94F3D]' : '' }}
                    {{ $avgRiskScore >= 40 && $avgRiskScore < 70 ? 'text-[#C98A00]' : '' }}">
                    {{ number_format($avgRiskScore, 1) }}
                </div>
                <div class="text-sm mono mt-1">out of 100</div>
            </div>
        </div>

        <div class="bg-[#2A2A2A] border border-[#3A3A3A] p-6 mb-8">
            <h2 class="text-xs uppercase mb-4 font-medium">Risk Distribution</h2>
            <div class="space-y-4">
                @php
                    $maxCount = max($riskDistribution['low'], $riskDistribution['medium'], $riskDistribution['high']);
                @endphp
                <div>
                    <div class="flex items-center justify-between mb-1">
                        <span class="text-sm uppercase">Low</span>
                        <span class="text-sm mono">{{ $riskDistribution['low'] }}</span>
                    </div>
                    <div class="h-6 bg-[#1A1A1A] border border-[#3A3A3A]">
                        <div class="h-full bg-[#F7F6F3]" style="width: {{ $maxCount > 0 ? ($riskDistribution['low'] / $maxCount) * 100 : 0 }}%"></div>
                    </div>
                </div>
                <div>
                    <div class="flex items-center justify-between mb-1">
                        <span class="text-sm uppercase">Medium</span>
                        <span class="text-sm mono">{{ $riskDistribution['medium'] }}</span>
                    </div>
                    <div class="h-6 bg-[#1A1A1A] border border-[#3A3A3A]">
                        <div class="h-full bg-[#C98A00]" style="width: {{ $maxCount > 0 ? ($riskDistribution['medium'] / $maxCount) * 100 : 0 }}%"></div>
                    </div>
                </div>
                <div>
                    <div class="flex items-center justify-between mb-1">
                        <span class="text-sm uppercase">High</span>
                        <span class="text-sm mono">{{ $riskDistribution['high'] }}</span>
                    </div>
                    <div class="h-6 bg-[#1A1A1A] border border-[#3A3A3A]">
                        <div class="h-full bg-[#D94F3D]" style="width: {{ $maxCount > 0 ? ($riskDistribution['high'] / $maxCount) * 100 : 0 }}%"></div>
                    </div>
                </div>
            </div>
        </div>

        <div class="bg-[#2A2A2A] border border-[#3A3A3A] mb-8">
            <div class="px-6 py-4 border-b border-[#3A3A3A]">
                <h2 class="text-xs uppercase font-medium">Top Flagged Transactions</h2>
            </div>
            <table class="w-full text-sm">
                <thead>
                    <tr class="border-b border-[#3A3A3A]">
                        <th class="text-left px-3 py-2 font-medium uppercase text-xs">ID</th>
                        <th class="text-left px-3 py-2 font-medium uppercase text-xs">User</th>
                        <th class="text-right px-3 py-2 font-medium uppercase text-xs">Amount</th>
                        <th class="text-left px-3 py-2 font-medium uppercase text-xs">Flags</th>
                        <th class="text-right px-3 py-2 font-medium uppercase text-xs">Risk</th>
                        <th class="text-left px-3 py-2 font-medium uppercase text-xs">Date</th>
                        <th class="text-right px-3 py-2 font-medium uppercase text-xs">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($topFlagged as $transaction)
                        <tr class="border-b border-[#3A3A3A] last:border-0">
                            <td class="px-3 py-2 mono">{{ $transaction->id }}</td>
                            <td class="px-3 py-2">{{ $transaction->user->name }}</td>
                            <td class="px-3 py-2 text-right mono">{{ number_format($transaction->amount, 2) }}</td>
                            <td class="px-3 py-2 text-xs">
                                @if(count($transaction->latest_flags) > 0)
                                    {{ implode(', ', array_map(fn($f) => str_replace('_', ' ', $f), $transaction->latest_flags)) }}
                                @else
                                    —
                                @endif
                            </td>
                            <td class="px-3 py-2 text-right mono text-[#D94F3D]">{{ $transaction->latest_risk_score }}/100</td>
                            <td class="px-3 py-2 mono text-xs">{{ $transaction->created_at->format('Y-m-d H:i') }}</td>
                            <td class="px-3 py-2 text-right">
                                <a href="{{ route('transactions.show', $transaction) }}" class="text-xs hover:opacity-60">View</a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-3 py-8 text-center opacity-60">No flagged transactions</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="bg-[#2A2A2A] border border-[#3A3A3A] p-6">
            <h2 class="text-xs uppercase mb-4 font-medium">Fraud Flag Frequency</h2>
            <table class="w-full text-sm">
                <thead>
                    <tr class="border-b border-[#3A3A3A]">
                        <th class="text-left px-3 py-2 font-medium uppercase text-xs">Flag</th>
                        <th class="text-right px-3 py-2 font-medium uppercase text-xs">Count</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($flagFrequency as $flag => $count)
                        <tr class="border-b border-[#3A3A3A] last:border-0">
                            <td class="px-3 py-2 uppercase">{{ str_replace('_', ' ', $flag) }}</td>
                            <td class="px-3 py-2 text-right mono">{{ $count }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="2" class="px-3 py-8 text-center opacity-60">No flags recorded</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </main>
</body>
</html>
