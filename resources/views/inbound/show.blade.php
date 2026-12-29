<x-layout title="Detail Inbound — {{ $entry->plate_number }}">
    <div class="space-y-5" x-data="{ zoomUrl: '' }">
        {{-- Header --}}
        <div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-sm flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <div class="flex items-center gap-2.5 flex-wrap">
                    <a href="{{ route('inbound.index') }}" class="inline-flex items-center gap-1 text-xs font-semibold text-slate-500 hover:text-spv-blue">
                        <i class="ph-bold ph-arrow-left"></i> Kembali ke Inbound
                    </a>
                    <span class="text-slate-300">/</span>
                    <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold border {{ $entry->status_meta['badge_class'] }}">{{ $entry->status_meta['label'] }}</span>
                    @if($inbound)
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold border {{ $inbound->bonded_meta['badge_class'] }}">{{ $inbound->bonded_meta['label'] }}</span>
                    @endif
                </div>
                <h1 class="text-xl font-black text-slate-900 mt-1.5 font-mono">{{ $entry->plate_number }} &mdash; {{ $entry->goods_type }}</h1>
                <p class="text-xs text-slate-500 mt-0.5">
                    Driver:
                    @if($entry->hasReplacedDriver())
                        <strong class="text-emerald-700">{{ $entry->driver_name }} (Pengganti)</strong>
                        <span class="text-rose-600 font-semibold ml-1">[Ex-Driver Banned: {{ $entry->original_driver_name }}]</span>
                    @elseif($entry->hasPendingDriverReplacement())
                        <strong class="text-rose-700">{{ $entry->driver_name }} (BANNED &bull; Tunggu Pengganti)</strong>
                    @else
                        <strong>{{ $entry->driver_name }}</strong>
                    @endif
                    &bull; Supplier: <strong>{{ $entry->supplier_customer ?: '-' }}</strong> &bull; Durasi SPV: <strong class="font-mono">{{ $entry->dwelling_formatted }}</strong>
                </p>
            </div>
            @if($inbound)
                <div class="flex items-center gap-2 shrink-0">
                    <a href="{{ route('inbound.entry-pdf', $inbound) }}" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-red-600 hover:bg-red-700 text-white text-xs font-bold">
                        <i class="ph-bold ph-file-pdf text-sm"></i> Download PDF
                    </a>
                    <a href="{{ route('inbound.entry-zip', $inbound) }}" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-amber-500 hover:bg-amber-600 text-white text-xs font-bold">
                        <i class="ph-bold ph-file-zip text-sm"></i> Download ZIP Foto
                    </a>
                </div>
            @endif
        </div>

        {{-- Petugas yang Bertugas --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="bg-white rounded-2xl p-4 border border-slate-200/80 shadow-sm">
                <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">1. Pos Security (Check-In)</p>
                <p class="text-sm font-bold text-slate-800 mt-1">{{ $entry->checked_in_security_name ?: '-' }}</p>
                <p class="text-[11px] font-mono text-slate-500 mt-0.5">{{ $entry->checked_in_at?->timezone('Asia/Jakarta')->format('d/m/Y H:i') ?? '-' }} WIB</p>
            </div>
            <div class="bg-white rounded-2xl p-4 border border-slate-200/80 shadow-sm">
                <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">2. Admin Weighbridge (WB)</p>
                @if(! $entry->requiresWeighBridgeTicket())
                    <p class="text-sm font-bold text-emerald-700 mt-1">Bebas Timbang WB</p>
                    <p class="text-[11px] text-slate-500 mt-0.5">Khusus {{ $entry->goods_type }}</p>
                @else
                    <p class="text-xs text-slate-700 mt-1">In: <strong class="font-mono">{{ $entry->wb_in_at?->timezone('Asia/Jakarta')->format('H:i') ?? 'Belum' }}</strong> ({{ $entry->wbInUser?->name ?? '-' }})</p>
                    <p class="text-xs text-slate-700 mt-0.5">Out: <strong class="font-mono">{{ $entry->wb_out_at?->timezone('Asia/Jakarta')->format('H:i') ?? 'Belum' }}</strong> ({{ $entry->wbOutUser?->name ?? '-' }})</p>
                @endif
            </div>
            <div class="bg-white rounded-2xl p-4 border border-slate-200/80 shadow-sm">
                <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">3. Operator Unloading</p>
                <p class="text-sm font-bold text-slate-800 mt-1">{{ $inbound?->operator?->name ?? 'Belum diinput' }}</p>
                <p class="text-[11px] font-mono text-slate-500 mt-0.5">{{ $inbound?->updated_at?->timezone('Asia/Jakarta')->format('d/m/Y H:i') ?? '-' }}</p>
            </div>
            <div class="bg-white rounded-2xl p-4 border border-slate-200/80 shadow-sm">
                <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">4. Approval BondedZone</p>
                <p class="text-sm font-bold text-slate-800 mt-1">{{ $inbound?->bondedUser?->name ?? 'Menunggu Review' }}</p>
                <p class="text-[11px] font-mono text-slate-500 mt-0.5">{{ $inbound?->bonded_at?->timezone('Asia/Jakarta')->format('d/m/Y H:i') ?? '-' }}</p>
                @if($inbound?->bonded_reason)
                    <p class="text-[11px] text-red-600 font-semibold mt-1">Alasan: {{ $inbound->bonded_reason }}</p>
                @endif
            </div>
        </div>

        {{-- Data Unloading & Foto --}}
        @if($inbound)
            <div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-sm space-y-4">
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 bg-slate-50 p-3.5 rounded-xl border border-slate-100 text-xs">
                    <div><span class="text-[10px] text-slate-400 uppercase font-bold">No. PO</span><p class="font-mono font-bold text-slate-800">{{ $inbound->po_number ?: '-' }}</p></div>
                    <div><span class="text-[10px] text-slate-400 uppercase font-bold">No. Surat Jalan</span><p class="font-mono font-bold text-slate-800">{{ $inbound->surat_jalan_no }}</p></div>
                    <div><span class="text-[10px] text-slate-400 uppercase font-bold">Quantity</span><p class="font-bold text-slate-800">{{ $inbound->quantity }}</p></div>
                    <div><span class="text-[10px] text-slate-400 uppercase font-bold">Catatan Operator</span><p class="text-slate-700">{{ $inbound->notes ?: '-' }}</p></div>
                </div>

                @php
                    $gallery = [
                        ['label' => '1. Foto Segel Truk', 'url' => $inbound->seal_photo_path ? route('inbound.photo', [$inbound, 'seal']) : null],
                        ['label' => '2. Foto Surat Jalan', 'url' => $inbound->surat_jalan_photo_path ? route('inbound.photo', [$inbound, 'surat_jalan']) : null],
                        ['label' => '3. Foto Body / Segel Bea Cukai', 'url' => $inbound->truck_body_photo_path ? route('inbound.photo', [$inbound, 'truck_body']) : null],
                    ];
                    foreach ($inbound->photos as $idx => $ep) {
                        $gallery[] = ['label' => ($idx + 4).'. '.$ep->point_name, 'url' => route('inbound.extra-photo', $ep)];
                    }
                @endphp
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    @foreach($gallery as $g)
                        <div class="rounded-xl border border-slate-200 overflow-hidden bg-slate-50">
                            @if($g['url'])
                                <img src="{{ $g['url'] }}" @click="zoomUrl = '{{ $g['url'] }}'" class="w-full h-48 object-cover cursor-zoom-in" alt="{{ $g['label'] }}">
                            @else
                                <div class="h-48 flex items-center justify-center text-slate-400 text-xs">Tidak ada foto</div>
                            @endif
                            <p class="px-3 py-2 text-xs font-bold text-slate-700 border-t border-slate-200 bg-white">{{ $g['label'] }}</p>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        {{-- Riwayat Perubahan & Aktivitas (Timeline) --}}
        <div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-sm">
            <div class="flex items-center justify-between pb-3 mb-4 border-b border-slate-100">
                <div>
                    <h2 class="text-sm font-extrabold text-slate-800">Riwayat Perubahan &amp; Aktivitas Inbound</h2>
                    <p class="text-[11px] text-slate-500">Menampilkan seluruh perubahan status, petugas yang bertugas, serta detail aksi terbaru di atas.</p>
                </div>
                <span class="px-2.5 py-1 rounded-full bg-slate-100 text-slate-700 text-[10px] font-bold">{{ $auditLogs->count() }} Aktivitas</span>
            </div>

            <div class="space-y-3">
                @forelse($auditLogs as $log)
                    <div class="flex items-start gap-3 p-3 rounded-xl bg-slate-50/70 border border-slate-100 text-xs">
                        <span class="w-2.5 h-2.5 rounded-full bg-spv-blue mt-1.5 shrink-0"></span>
                        <div class="flex-1 min-w-0">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <p class="font-bold text-slate-800">{{ $log->description }}</p>
                                <span class="font-mono text-[11px] text-slate-500">{{ $log->created_at?->timezone('Asia/Jakarta')->format('d/m/Y H:i:s') }} WIB</span>
                            </div>
                            <p class="text-[11px] text-slate-500 mt-0.5">
                                Petugas: <strong class="text-slate-700">{{ $log->user_name }}</strong> ({{ strtoupper((string) $log->user_role) }}) &bull; Aksi: <span class="font-mono">{{ $log->action }}</span>
                            </p>
                        </div>
                    </div>
                @empty
                    <p class="text-xs text-slate-400 text-center py-6">Belum ada riwayat perubahan tercatat untuk armada ini.</p>
                @endforelse
            </div>
        </div>

        <template x-teleport="body">
            <div x-show="zoomUrl" x-cloak @click="zoomUrl = ''" class="fixed inset-0 z-[99999] flex items-center justify-center bg-black/85 p-4 cursor-zoom-out">
                <img :src="zoomUrl" class="max-w-full max-h-[90vh] rounded-xl shadow-2xl object-contain" alt="Preview">
            </div>
        </template>
    </div>
</x-layout>
