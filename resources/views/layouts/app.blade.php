<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Financial Audit System')</title>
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
                    },
                    colors: {
                        bg: '#F7F6F3',
                        border: '#D1CFC9',
                        danger: '#D94F3D',
                        warning: '#C98A00',
                    }
                }
            }
        }
    </script>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'DM Sans', sans-serif; background: #F7F6F3; color: #0F0F0F; }
        .mono { font-family: 'IBM Plex Mono', monospace; }
    </style>
</head>
<body>
    <nav class="bg-white border-b border-border">
        <div class="max-w-[1600px] mx-auto px-6 py-4 flex items-center justify-between">
            <a href="{{ route('dashboard') }}" class="text-lg font-semibold">AUDIT SYSTEM</a>
            <div class="flex items-center gap-8">
                <a href="{{ route('transactions.index') }}" class="text-sm hover:opacity-60">Transactions</a>
                @if(auth()->user()->is_admin)
                    <a href="{{ route('audit.index') }}" class="text-sm hover:opacity-60">Audit Logs</a>
                    <a href="{{ route('audit.report') }}" class="text-sm hover:opacity-60">Report</a>
                @endif
                <form method="POST" action="{{ route('logout') }}" class="inline">
                    @csrf
                    <button type="submit" class="text-sm hover:opacity-60">Logout</button>
                </form>
            </div>
        </div>
    </nav>

    <main class="max-w-[1600px] mx-auto px-6 py-8">
        @if(session('success'))
            <div class="mb-6 px-4 py-3 bg-white border border-border text-sm">
                {{ session('success') }}
            </div>
        @endif

        @if($errors->any())
            <div class="mb-6 px-4 py-3 bg-white border border-danger text-sm text-danger">
                <ul class="list-disc list-inside">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @yield('content')
    </main>
</body>
</html>
