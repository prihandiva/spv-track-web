<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verifikasi Gate Pass — SPV-Track</title>
    <link rel="stylesheet" href="{{ asset('vendor/fonts/fonts.css') }}">
    <script src="{{ asset('vendor/tailwind.min.js') }}"></script>
    <script>
        if (typeof tailwind === 'undefined') {
            document.write('<script src="https://cdn.tailwindcss.com"><\/script>');
        }
    </script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['"Inter Variable"', 'system-ui', '-apple-system', 'sans-serif'],
                        mono: ['"JetBrains Mono Variable"', 'ui-monospace', 'SFMono-Regular', 'Menlo', 'Monaco', 'Consolas', 'monospace'],
                    }
                }
            }
        };
    </script>
</head>
<body class="bg-slate-100 text-slate-800 antialiased min-h-screen flex items-center justify-center p-4">
    <div class="w-full max-w-xl bg-white rounded-2xl shadow-lg border border-slate-200 overflow-hidden">
        @if($isValid && $gatePass)
            @php
                $shipment = $gatePass->shipment;
                $sjNo = \App\Services\GatePassApprovalService::formatSuratJalan(
                    $shipment?->baleInspection?->nomor_surat_jalan
                        ?: ($shipment?->sodiumPickingInspection?->surat_jalan ?: $shipment?->packing_list_no)
                );
            @endphp
            <div class="bg-emerald-600 text-white px-6 py-5">
                <div class="flex items-center justify-between gap-3">
                    <div>
                        <p class="text-[11px] font-bold uppercase tracking-widest text-emerald-100">SPV-Track Digital Authorization</p>
                        <h1 class="text-xl font-black mt-0.5">DOKUMEN RESMI TERVERIFIKASI</h1>
                    </div>
                    <span class="px-3 py-1 rounded-full bg-white/20 text-white text-xs font-extrabold tracking-wider">VALID</span>
                </div>
            </div>

            <div class="p-6 space-y-5">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 p-4 rounded-xl bg-emerald-50 border border-emerald-200">
                    <div>
                        <p class="text-[11px] font-bold text-emerald-700 uppercase tracking-wider">No. Seri Gate Pass</p>
                        <p class="text-2xl font-black text-slate-900 font-mono tracking-tight">{{ $gatePass->gate_pass_no }}</p>
                    </div>
                    <div class="text-left sm:text-right">
                        <p class="text-[11px] font-bold text-slate-500 uppercase">Komoditas</p>
                        <p class="text-sm font-extrabold text-slate-800 uppercase">{{ $gatePass->commodity }}</p>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-sm">
                    <div class="p-3 rounded-xl bg-slate-50 border border-slate-200">
                        <span class="block text-[11px] text-slate-400 font-semibold">Authorized By (Signer)</span>
                        <span class="font-bold text-slate-900">{{ $gatePass->signer_name }}</span>
                        <span class="block text-xs text-slate-600">{{ $gatePass->signer_position ?: '-' }} &bull; {{ $gatePass->signer_department ?: '-' }}</span>
                        <span class="block text-[11px] text-slate-500 font-mono mt-0.5">NIP/ID: {{ $gatePass->signer_employee_no ?: '-' }}</span>
                    </div>
                    <div class="p-3 rounded-xl bg-slate-50 border border-slate-200">
                        <span class="block text-[11px] text-slate-400 font-semibold">Waktu Otorisasi</span>
                        <span class="font-bold text-slate-900">{{ $gatePass->approved_at?->timezone('Asia/Jakarta')->format('d M Y, H:i:s') }} WIB</span>
                        <span class="block text-[11px] text-slate-500 font-mono mt-1">Token: {{ $gatePass->verification_token }}</span>
                    </div>
                    <div class="p-3 rounded-xl bg-slate-50 border border-slate-200">
                        <span class="block text-[11px] text-slate-400 font-semibold">No. Surat Jalan / Kontainer</span>
                        <span class="font-bold text-slate-900 font-mono">{{ $sjNo }}</span>
                        <span class="block text-xs text-slate-600 font-mono">{{ $shipment?->nomor_container_atau_plat ?: '-' }}</span>
                    </div>
                    <div class="p-3 rounded-xl bg-slate-50 border border-slate-200">
                        <span class="block text-[11px] text-slate-400 font-semibold">To / Truck / Driver</span>
                        <span class="font-bold text-slate-900">{{ $gatePass->to_recipient }}</span>
                        <span class="block text-xs text-slate-600">{{ $gatePass->truck_no }} &bull; {{ $gatePass->driver_name }}</span>
                    </div>
                </div>

                <div class="p-3 rounded-xl bg-slate-50 border border-slate-200 text-xs">
                    <span class="block text-[11px] text-slate-400 font-semibold mb-1">Rincian Muatan ({{ $gatePass->qty ?? '-' }} {{ $gatePass->unit }})</span>
                    @foreach((array) ($gatePass->description_lines ?? []) as $line)
                        <div class="font-mono text-slate-700">{{ $line }}</div>
                    @endforeach
                </div>

                @if($stampDataUri)
                    <div class="pt-2 text-center">
                        <p class="text-[11px] font-bold text-slate-400 uppercase mb-2">Stempel Digital Terlampir</p>
                        <img src="{{ $stampDataUri }}" alt="Gate Pass QR Stamp" class="mx-auto max-w-sm w-full rounded-xl border border-slate-200">
                    </div>
                @endif

                <div class="text-[11px] text-slate-400 font-mono break-all pt-2 border-t border-slate-100">
                    SHA-256 Digest: {{ $gatePass->stamp_sha256 ?: '-' }}
                </div>
            </div>
        @else
            <div class="bg-red-600 text-white px-6 py-5">
                <p class="text-[11px] font-bold uppercase tracking-widest text-red-100">SPV-Track Digital Authorization</p>
                <h1 class="text-xl font-black mt-0.5">TOKEN VERIFIKASI TIDAK VALID</h1>
            </div>
            <div class="p-6 space-y-3 text-sm text-slate-600">
                <p>Dokumen Gate Pass dengan token <span class="font-mono font-bold text-red-600">{{ $token }}</span> tidak ditemukan atau belum mendapatkan otorisasi resmi.</p>
                <p class="text-xs text-slate-500">Hubungi Departemen Gudang / Security {{ isset($gatePass) && $gatePass ? $gatePass->branding->company_name : ($companyName ?? 'PT. South Pacific Viscose') }} apabila terdapat kendala di pos keluar.</p>
            </div>
        @endif
    </div>
</body>
</html>
