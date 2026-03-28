<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Financial Audit System</title>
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
        body { font-family: 'DM Sans', sans-serif; background: #F7F6F3; color: #0F0F0F; }
        .mono { font-family: 'IBM Plex Mono', monospace; }
    </style>
</head>
<body class="min-h-screen flex items-center justify-center">
    <div class="max-w-2xl w-full px-6">
        <div class="bg-white border border-[#D1CFC9] p-12">
            <h1 class="text-4xl font-semibold mb-2 mono">AUDIT SYSTEM</h1>
            <p class="text-lg mb-8 text-gray-600">Financial Transaction Monitoring</p>
            
            <div class="space-y-3">
                @auth
                    <a href="{{ route('dashboard') }}" class="block px-6 py-3 bg-black text-white text-center hover:opacity-80">
                        Go to Dashboard
                    </a>
                @else
                    <a href="{{ route('login') }}" class="block px-6 py-3 bg-black text-white text-center hover:opacity-80">
                        Login
                    </a>
                    <a href="{{ route('register') }}" class="block px-6 py-3 border border-[#D1CFC9] text-center hover:opacity-60">
                        Register
                    </a>
                @endauth
            </div>

            <div class="mt-12 pt-8 border-t border-[#D1CFC9]">
                <h2 class="text-xs uppercase mb-4 font-medium">System Features</h2>
                <ul class="space-y-2 text-sm text-gray-600">
                    <li>Real-time fraud detection</li>
                    <li>Comprehensive audit trails</li>
                    <li>Risk scoring and analysis</li>
                    <li>Transaction monitoring</li>
                </ul>
            </div>
        </div>
    </div>
</body>
</html>
