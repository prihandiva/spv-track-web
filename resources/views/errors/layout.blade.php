<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('code') — @yield('title') | SPV-Track</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <link rel="stylesheet" href="{{ asset('vendor/fonts/fonts.css') }}">
    <script src="{{ asset('vendor/tailwind.min.js') }}"></script>
    <script>
        if (typeof tailwind === 'undefined') {
            document.write('<script src="https://cdn.tailwindcss.com"><\/script>');
        }
    </script>
</head>
<body class="min-h-screen bg-slate-100 text-slate-800 flex items-center justify-center p-4 font-sans antialiased">
    <div class="w-full max-w-lg bg-white rounded-2xl shadow-xl border border-slate-200 overflow-hidden">
        <div class="px-6 py-5 bg-gradient-to-r from-[#1a3c6e] to-[#285491] text-white flex items-center justify-between">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-white/15 flex items-center justify-center font-mono font-bold text-sm">
                    @yield('code')
                </div>
                <div>
                    <p class="text-[11px] uppercase tracking-wider text-blue-100 font-semibold">PT. South Pacific Viscose — SPV-Track</p>
                    <h1 class="text-base font-bold">@yield('title')</h1>
                </div>
            </div>
        </div>

        <div class="p-6 space-y-4">
            <p class="text-sm text-slate-600 leading-relaxed">
                @yield('message')
            </p>

            @hasSection('hint')
                <div class="px-3.5 py-2.5 rounded-xl bg-slate-50 border border-slate-200 text-xs text-slate-600">
                    @yield('hint')
                </div>
            @endif

            <div class="flex flex-wrap items-center gap-2.5 pt-2">
                @yield('actions')
                <a href="{{ url('/') }}"
                   class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-[#285491] hover:bg-[#1a3c6e] text-white text-xs font-bold shadow-sm transition-colors">
                    Kembali ke Beranda
                </a>
                <button type="button" onclick="history.back()"
                        class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl border border-slate-200 hover:bg-slate-50 text-slate-700 text-xs font-semibold transition-colors">
                    Halaman Sebelumnya
                </button>
            </div>
        </div>
    </div>
</body>
</html>
