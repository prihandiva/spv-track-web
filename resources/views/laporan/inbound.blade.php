<x-layout title="Laporan Inbound & BondedZone">
    <div class="space-y-6">
        <div class="bg-white rounded-2xl sm:rounded-3xl p-5 border border-gray-100 shadow-sm flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <div class="flex items-center gap-2.5 flex-wrap">
                    <h1 class="text-xl sm:text-2xl font-black text-gray-900 tracking-tight">Laporan Inbound &amp; BondedZone</h1>
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-blue-50 text-spv-blue border border-blue-200">
                        <i class="ph-bold ph-calendar text-xs"></i>
                        <span>{{ $periodLabel }}</span>
                    </span>
                </div>
                <p class="text-xs text-gray-500 mt-1">Rekapitulasi penerimaan Raw Material, Unloading, timbang WB, serta approval segel BondedZone.</p>
            </div>
            <div class="flex items-center gap-2 shrink-0">
                <a href="{{ route('inbound.export-excel', request()->query()) }}"
                   class="inline-flex items-center gap-1.5 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold px-4 py-2.5 rounded-xl shadow-sm transition-all">
                    <i class="ph-bold ph-file-xls text-base"></i>
                    <span>Export Excel (.xlsx)</span>
                </a>
                <a href="{{ route('inbound.export-pdf', request()->query()) }}"
                   class="inline-flex items-center gap-1.5 bg-red-600 hover:bg-red-700 text-white text-xs font-bold px-4 py-2.5 rounded-xl shadow-sm transition-all">
                    <i class="ph-bold ph-file-pdf text-base"></i>
                    <span>Export PDF</span>
                </a>
            </div>
        </div>

        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="bg-white rounded-2xl p-4 border border-slate-200/80 shadow-sm">
                <p class="text-[11px] font-bold text-slate-500 uppercase">Total Data Inbound</p>
                <p class="text-2xl font-extrabold text-slate-800 mt-1">{{ $stats['total'] }}</p>
            </div>
            <div class="bg-white rounded-2xl p-4 border border-slate-200/80 shadow-sm">
                <p class="text-[11px] font-bold text-emerald-700 uppercase">Approve BondedZone</p>
                <p class="text-2xl font-extrabold text-emerald-700 mt-1">{{ $stats['approved'] }}</p>
            </div>
            <div class="bg-white rounded-2xl p-4 border border-slate-200/80 shadow-sm">
                <p class="text-[11px] font-bold text-purple-700 uppercase">Menunggu / Pending BZ</p>
                <p class="text-2xl font-extrabold text-purple-700 mt-1">{{ $stats['pending_review'] }}</p>
            </div>
            <div class="bg-white rounded-2xl p-4 border border-slate-200/80 shadow-sm">
                <p class="text-[11px] font-bold text-slate-600 uppercase">Sudah Check-Out</p>
                <p class="text-2xl font-extrabold text-slate-700 mt-1">{{ $stats['checked_out'] }}</p>
            </div>
        </div>

        @include('laporan.partials.period-filter', [
            'action' => route('laporan.inbound'),
            'resetUrl' => route('laporan.inbound'),
            'tabs' => ['all' => 'Semua', 'active' => 'Di Dalam SPV', 'bonded' => 'Sudah Unloading', 'history' => 'Riwayat Keluar'],
            'activeTab' => $tab,
            'search' => $search,
        ])

        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm p-4">

            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-xs">
                    <thead>
                        <tr class="bg-slate-50 border-b border-slate-200 text-[10px] font-bold uppercase tracking-wider text-slate-500">
                            <th class="px-3 py-3">Antri / Masuk</th>
                            <th class="px-3 py-3">Nopol &amp; Driver</th>
                            <th class="px-3 py-3">Barang &amp; Supplier</th>
                            <th class="px-3 py-3">PO / SJ / Qty</th>
                            <th class="px-3 py-3">Timbang WB</th>
                            <th class="px-3 py-3">BondedZone</th>
                            <th class="px-3 py-3">Status Gate</th>
                            <th class="px-3 py-3 text-right">Unduh</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($entries as $e)
                            @php $inb = $e->inboundEntry; @endphp
                            <tr class="hover:bg-slate-50/70">
                                <td class="px-3 py-2.5 whitespace-nowrap">
                                    <span class="font-mono font-bold">#{{ $e->no_antri_timbang ?: '-' }}</span>
                                    <p class="text-[11px] text-slate-500">{{ $e->checked_in_at?->timezone('Asia/Jakarta')->format('d/m/y H:i') ?? '-' }}</p>
                                </td>
                                <td class="px-3 py-2.5">
                                    <p class="font-mono font-bold text-slate-800">{{ $e->plate_number }}</p>
                                    @if($e->hasReplacedDriver())
                                        <p class="text-[11px] font-bold text-emerald-700">{{ $e->driver_name }} (Pengganti)</p>
                                        <p class="text-[10px] font-semibold text-rose-600">Ex-Driver (Banned): {{ $e->original_driver_name }}</p>
                                    @elseif($e->hasPendingDriverReplacement())
                                        <p class="text-[11px] font-bold text-rose-700">{{ $e->driver_name }} (BANNED)</p>
                                    @else
                                        <p class="text-[11px] text-slate-500">{{ $e->driver_name }}</p>
                                    @endif
                                </td>
                                <td class="px-3 py-2.5">
                                    <p class="font-semibold text-slate-800">{{ $e->goods_type }}</p>
                                    <p class="text-[11px] text-slate-500">{{ $e->supplier_customer ?: '-' }}</p>
                                </td>
                                <td class="px-3 py-2.5 text-[11px]">
                                    <p>PO: <span class="font-mono">{{ $inb?->po_number ?: ($e->shipment_group ?: '-') }}</span></p>
                                    <p>SJ: <span class="font-mono">{{ $inb?->surat_jalan_no ?: '-' }}</span> &bull; Qty: {{ $inb?->quantity ?: '-' }}</p>
                                </td>
                                <td class="px-3 py-2.5 font-mono text-[11px]">
                                    @if(! $e->requiresWeighBridgeTicket())
                                        <span class="text-emerald-700 font-semibold">Bebas WB</span>
                                    @else
                                        In: {{ $e->wb_in_at?->timezone('Asia/Jakarta')->format('H:i') ?? '-' }} | Out: {{ $e->wb_out_at?->timezone('Asia/Jakarta')->format('H:i') ?? 'Belum' }}
                                    @endif
                                </td>
                                <td class="px-3 py-2.5">
                                    @if($inb)
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold border {{ $inb->bonded_meta['badge_class'] }}">{{ $inb->bonded_meta['label'] }}</span>
                                    @else
                                        <span class="text-slate-400">Belum Input</span>
                                    @endif
                                </td>
                                <td class="px-3 py-2.5">
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold border {{ $e->status_meta['badge_class'] }}">{{ $e->status_meta['label'] }}</span>
                                </td>
                                <td class="px-3 py-2.5 text-right whitespace-nowrap">
                                    @if($inb)
                                        <a href="{{ route('inbound.entry-pdf', $inb) }}" class="px-2 py-1 rounded-lg bg-red-50 hover:bg-red-100 text-red-700 border border-red-200 text-[10px] font-bold">PDF</a>
                                        <a href="{{ route('inbound.entry-zip', $inb) }}" class="px-2 py-1 rounded-lg bg-amber-50 hover:bg-amber-100 text-amber-800 border border-amber-200 text-[10px] font-bold ml-1">ZIP</a>
                                    @else
                                        <span class="text-[10px] text-slate-400">-</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="8" class="px-4 py-10 text-center text-slate-400">Belum ada data Inbound.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-layout>
