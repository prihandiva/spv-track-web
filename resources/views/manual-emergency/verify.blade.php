<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verifikasi Dokumen Manual — {{ $documentNumber }}</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-100 min-h-screen flex items-center justify-center p-4">
    <div class="w-full max-w-xl bg-white rounded-2xl shadow-lg border border-slate-200 overflow-hidden">
        <div class="bg-[#285491] text-white px-6 py-5">
            <div class="text-xs uppercase tracking-wider opacity-80">SPV-Track · Verifikasi Publik</div>
            <h1 class="text-xl font-bold mt-1">Status Dokumen Manual: {{ $documentNumber }}</h1>
        </div>
        <div class="p-6 space-y-4">
            @forelse($documents as $doc)
                <div class="rounded-xl border {{ $doc->isVoided() ? 'border-rose-200 bg-rose-50' : 'border-amber-200 bg-amber-50' }} p-4 space-y-2">
                    <div class="flex items-center justify-between gap-2">
                        <span class="px-2 py-0.5 rounded text-xs font-bold {{ $doc->isVoided() ? 'bg-rose-200 text-rose-800' : 'bg-amber-200 text-amber-900' }}">
                            {{ $doc->isVoided() ? 'MANUAL · VOID' : 'DOKUMEN MANUAL' }}
                        </span>
                        <span class="text-xs text-slate-600">{{ $doc->typeLabel() }}</span>
                    </div>
                    <p class="text-sm text-slate-800">
                        @if($doc->isVoided())
                            Dokumen manual ini telah <strong>dibatalkan (VOID)</strong> pada {{ $doc->voided_at->format('d/m/Y H:i') }} WIB.
                            Alasan: {{ $doc->void_reason }}
                        @else
                            Dokumen manual ini <strong>ditandatangani basah</strong> pada <strong>{{ $doc->occurred_at->format('d/m/Y H:i') }} WIB</strong>
                            dan dicatat ke sistem SPV-Track pada <strong>{{ $doc->recorded_at->format('d/m/Y H:i') }} WIB</strong>
                            tanpa digital stamping ulang.
                        @endif
                    </p>
                    <div class="grid grid-cols-2 gap-2 text-xs text-slate-600 pt-1 border-t border-slate-200/70">
                        <div>Container: <strong>{{ $doc->container_no ?: '-' }}</strong></div>
                        <div>Seal: <strong>{{ $doc->seal_no ?: '-' }}</strong></div>
                        <div>Plat: <strong>{{ $doc->plate_no ?: '-' }}</strong></div>
                        <div>Status Cek: <strong>{{ $doc->isAcknowledged() ? 'Sudah Diperiksa Manager' : 'Menunggu Cek' }}</strong></div>
                    </div>
                </div>
            @empty
                <div class="rounded-xl border border-slate-200 bg-slate-50 p-5 text-center text-sm text-slate-600">
                    Nomor dokumen <strong>{{ $documentNumber }}</strong> tidak ditemukan pada arsip dokumen manual SPV-Track.
                </div>
            @endforelse
        </div>
    </div>
</body>
</html>
