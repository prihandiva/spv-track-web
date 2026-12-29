<x-layout title="Laporan Gate Entry (Pos Security)">
    <div class="space-y-6">
        <div class="bg-white rounded-2xl sm:rounded-3xl p-5 border border-gray-100 shadow-sm flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <div class="flex items-center gap-2.5 flex-wrap">
                    <h1 class="text-xl sm:text-2xl font-black text-gray-900 tracking-tight">Laporan Gate Entry (Pos Security)</h1>
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-blue-50 text-spv-blue border border-blue-200">
                        <i class="ph-bold ph-calendar text-xs"></i>
                        <span>{{ $periodLabel }}</span>
                    </span>
                </div>
                <p class="text-xs text-gray-500 mt-1">Rekapitulasi kendaraan masuk/keluar Pos Security di seluruh area SPV dalam format Excel &amp; PDF.</p>
            </div>
            <div class="flex items-center gap-2 shrink-0">
                <a href="{{ route('gate-entry.export', request()->query()) }}"
                   class="inline-flex items-center gap-1.5 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold px-4 py-2.5 rounded-xl shadow-sm transition-all">
                    <i class="ph-bold ph-file-xls text-base"></i>
                    <span>Export Excel (.xlsx)</span>
                </a>
                <a href="{{ route('gate-entry.export-pdf', request()->query()) }}"
                   class="inline-flex items-center gap-1.5 bg-red-600 hover:bg-red-700 text-white text-xs font-bold px-4 py-2.5 rounded-xl shadow-sm transition-all">
                    <i class="ph-bold ph-file-pdf text-base"></i>
                    <span>Export PDF</span>
                </a>
            </div>
        </div>

        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="bg-white rounded-2xl p-4 border border-slate-200/80 shadow-sm">
                <p class="text-[11px] font-bold text-slate-500 uppercase">Total Gate Entry</p>
                <p class="text-2xl font-extrabold text-slate-800 mt-1">{{ $stats['total'] }}</p>
            </div>
            <div class="bg-white rounded-2xl p-4 border border-slate-200/80 shadow-sm">
                <p class="text-[11px] font-bold text-spv-blue uppercase">Masih di Dalam SPV</p>
                <p class="text-2xl font-extrabold text-spv-blue mt-1">{{ $stats['in_plant'] }}</p>
            </div>
            <div class="bg-white rounded-2xl p-4 border border-slate-200/80 shadow-sm">
                <p class="text-[11px] font-bold text-emerald-700 uppercase">Sudah Check-Out</p>
                <p class="text-2xl font-extrabold text-emerald-700 mt-1">{{ $stats['checked_out'] }}</p>
            </div>
            <div class="bg-white rounded-2xl p-4 border border-slate-200/80 shadow-sm">
                <p class="text-[11px] font-bold text-red-600 uppercase">Dibatalkan / Banned</p>
                <p class="text-2xl font-extrabold text-red-600 mt-1">{{ $stats['cancelled'] }}</p>
            </div>
        </div>

        @include('laporan.partials.period-filter', [
            'action' => route('laporan.gate-entry'),
            'resetUrl' => route('laporan.gate-entry'),
            'search' => $search,
        ])

        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm p-4">

            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-xs">
                    <thead>
                        <tr class="bg-slate-50 border-b border-slate-200 text-[10px] font-bold uppercase tracking-wider text-slate-500">
                            <th class="px-3 py-3">Antri / Masuk</th>
                            <th class="px-3 py-3">Keluar</th>
                            <th class="px-3 py-3">Nopol &amp; Dokumen</th>
                            <th class="px-3 py-3">Driver &amp; KTP</th>
                            <th class="px-3 py-3">Dept / Tujuan / Barang</th>
                            <th class="px-3 py-3">Transporter / Supp-Cust</th>
                            <th class="px-3 py-3">Status &amp; Durasi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($entries as $e)
                            <tr class="hover:bg-slate-50/70">
                                <td class="px-3 py-2.5 whitespace-nowrap">
                                    <span class="font-mono font-bold">#{{ $e->no_antri_timbang ?: '-' }}</span>
                                    <p class="text-[11px] text-slate-500">{{ $e->checked_in_at?->timezone('Asia/Jakarta')->format('d/m/y H:i') ?? '-' }}</p>
                                </td>
                                <td class="px-3 py-2.5 whitespace-nowrap text-[11px] text-slate-600">
                                    {{ $e->checked_out_at?->timezone('Asia/Jakarta')->format('d/m/y H:i') ?? '-' }}
                                </td>
                                <td class="px-3 py-2.5 font-mono">
                                    <p class="font-bold text-slate-800">{{ $e->plate_number }}</p>
                                    <p class="text-[11px] text-slate-500">{{ $e->shipment_group ?: ($e->document_no ?: '-') }}</p>
                                </td>
                                <td class="px-3 py-2.5">
                                    @if($e->hasReplacedDriver())
                                        <p class="font-bold text-emerald-700">{{ $e->driver_name }} <span class="text-[9px] px-1 rounded bg-emerald-100 text-emerald-800">Pengganti</span></p>
                                        <p class="text-[10px] font-semibold text-rose-600">Ex-Driver (Banned): {{ $e->original_driver_name }}</p>
                                    @elseif($e->hasPendingDriverReplacement())
                                        <p class="font-bold text-rose-700">{{ $e->driver_name }} (BANNED)</p>
                                    @else
                                        <p class="font-semibold text-slate-800">{{ $e->driver_name }}</p>
                                    @endif
                                    <p class="text-[11px] font-mono text-slate-500">{{ $e->driver_ktp ?: '-' }}</p>
                                </td>
                                <td class="px-3 py-2.5">
                                    <p class="font-semibold text-slate-800">{{ $e->user_category }} ({{ $e->purpose }})</p>
                                    <p class="text-[11px] text-slate-500">{{ $e->goods_type }}</p>
                                </td>
                                <td class="px-3 py-2.5">
                                    <p class="text-slate-700">{{ $e->transporter_name ?: '-' }}</p>
                                    <p class="text-[11px] text-slate-500">{{ $e->supplier_customer ?: '-' }}</p>
                                </td>
                                <td class="px-3 py-2.5 whitespace-nowrap">
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold border {{ $e->status_meta['badge_class'] }}">{{ $e->status_meta['label'] }}</span>
                                    <p class="text-[10px] font-mono text-slate-400 mt-0.5">{{ $e->dwelling_formatted }}</p>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="px-4 py-10 text-center text-slate-400">Belum ada data Gate Entry.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-layout>
