<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Preview Arsip Gate Pass v{{ $doc->version }} — {{ $gatePass?->gate_pass_no }}</title>
    <link rel="stylesheet" href="{{ asset('vendor/fonts/fonts.css') }}">
    <script src="{{ asset('vendor/tailwind.min.js') }}"></script>
    <style>
        .watermark-overlay {
            pointer-events: none;
            user-select: none;
        }
    </style>
</head>
<body class="bg-slate-900 text-slate-100 h-screen flex flex-col overflow-hidden">
    <div class="px-4 py-3 bg-slate-800 border-b border-slate-700 flex items-center justify-between gap-3 shrink-0">
        <div class="flex items-center gap-3">
            <span class="px-2.5 py-1 rounded-lg bg-amber-500/20 text-amber-300 border border-amber-400/40 font-mono text-xs font-black">
                ARSIP v{{ $doc->version }}
            </span>
            <div>
                <p class="text-xs font-bold text-white">Preview Arsip Gate Pass {{ $gatePass?->gate_pass_no }}</p>
                <p class="text-[11px] text-slate-400">Mode preview saja — dokumen terbaru dapat diunduh lewat tombol PDF utama.</p>
            </div>
        </div>
        <a href="{{ route('gate-pass.show', $shipment->id) }}"
           class="px-3 py-1.5 rounded-lg bg-slate-700 hover:bg-slate-600 text-xs font-bold text-white">
            Kembali
        </a>
    </div>

    <div class="relative flex-1 min-h-0">
        <iframe src="{{ $streamUrl }}#toolbar=0" class="w-full h-full border-0 bg-white"></iframe>
        <div class="watermark-overlay fixed inset-0 flex items-center justify-center z-10">
            <div class="-rotate-30 text-6xl sm:text-8xl font-black font-mono tracking-widest text-slate-500/20 border-4 border-slate-500/20 px-8 py-4 rounded-2xl">
                ARSIP v{{ $doc->version }}
            </div>
        </div>
    </div>
</body>
</html>
