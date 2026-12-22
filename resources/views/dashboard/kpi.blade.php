<x-layout title="Rincian Indikator KPI Staging">
    <div class="space-y-6">
        <!-- Header -->
        <div class="bg-white rounded-2xl p-5 sm:p-6 border border-gray-100 shadow-[0_1px_6px_rgba(40,84,145,0.05)] flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div class="flex items-center gap-3">
                <a href="{{ route('dashboard') }}"
                   class="w-10 h-10 rounded-xl bg-slate-50 hover:bg-blue-50 border border-slate-200 hover:border-spv-blue flex items-center justify-center text-gray-600 hover:text-spv-blue transition-all shrink-0">
                    <i class="ph-bold ph-arrow-left text-lg"></i>
                </a>
                <div>
                    <h1 class="text-lg sm:text-xl font-black text-gray-800">Rincian Indikator &amp; Capaian KPI</h1>
                    <p class="text-xs text-gray-500 mt-0.5">Daftar parameter KPI operasional staging, rumus perhitungan, dan rincian shipment terkait.</p>
                </div>
            </div>
            <a href="{{ route('laporan.index') }}"
               class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-spv-blue hover:bg-blue-800 text-white text-xs font-bold shadow-xs transition-all">
                <i class="ph-bold ph-file-text text-base"></i>
                <span>Buka Laporan Lengkap</span>
            </a>
        </div>

        <!-- Daftar KPI Cards -->
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            @foreach($kpiDefinitions as $kpi)
                <a href="{{ route('dashboard.kpi', ['filter' => $kpi['filter_key']]) }}"
                   class="block bg-white rounded-2xl p-5 border border-gray-100 border-l-4 {{ $kpi['accent'] }} shadow-[0_1px_6px_rgba(40,84,145,0.05)] hover:shadow-md transition-all">
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <span class="text-[10px] font-mono font-bold px-2 py-0.5 rounded bg-slate-100 text-slate-600">{{ $kpi['code'] }}</span>
                            <h2 class="text-sm font-extrabold text-gray-900 mt-2">{{ $kpi['title'] }}</h2>
                            <p class="text-[11px] text-gray-500 mt-0.5">Rumus: {{ $kpi['formula'] }}</p>
                        </div>
                        <div class="text-right shrink-0">
                            <p class="text-2xl font-black text-gray-900">{{ $kpi['value'] }}</p>
                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold mt-1 {{ $kpi['is_met'] ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-amber-50 text-amber-700 border border-amber-200' }}">
                                {{ $kpi['target'] }}
                            </span>
                        </div>
                    </div>
                    <div class="mt-3 pt-3 border-t border-gray-100 flex items-center justify-between text-xs text-gray-600">
                        <span>{{ $kpi['detail'] }}</span>
                        <span class="text-[11px] font-bold text-spv-blue">Lihat daftar &rarr;</span>
                    </div>
                </a>
            @endforeach
        </div>

        <!-- Filter Tabs & Tabel Breakdown Shipment -->
        <div class="bg-white rounded-2xl border border-gray-100 shadow-[0_1px_6px_rgba(40,84,145,0.05)] overflow-hidden">
            <div class="p-4 sm:p-5 border-b border-gray-100 flex flex-wrap items-center justify-between gap-3">
                <div class="flex flex-wrap items-center gap-1.5">
                    @php
                        $tabs = [
                            'all' => 'Semua (' . $counts['all'] . ')',
                            'submitted' => 'Submitted (' . $counts['submitted'] . ')',
                            'draft' => 'Draft / Belum Selesai (' . $counts['draft'] . ')',
                            'ready' => 'Siap Kirim (' . $counts['ready'] . ')',
                            'incomplete_sop' => 'SOP Belum Lengkap (' . $counts['incomplete_sop'] . ')',
                        ];
                    @endphp
                    @foreach($tabs as $key => $label)
                        <a href="{{ route('dashboard.kpi', ['filter' => $key]) }}"
                           class="px-3 py-1.5 rounded-xl text-xs font-bold transition-all {{ $filter === $key ? 'bg-spv-blue text-white shadow-xs' : 'bg-gray-100 text-gray-600 hover:bg-gray-200' }}">
                            {{ $label }}
                        </a>
                    @endforeach
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-gray-50 text-[10px] font-bold uppercase tracking-wider text-gray-400 border-b border-gray-100">
                        <tr>
                            <th class="py-3 px-4">Packing List / Container</th>
                            <th class="py-3 px-3">Produk &amp; Tipe</th>
                            <th class="py-3 px-3">Petugas Staging</th>
                            <th class="py-3 px-3">Kelengkapan SOP</th>
                            <th class="py-3 px-3">Lead Time</th>
                            <th class="py-3 px-3">Status Operasional</th>
                            <th class="py-3 px-4 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse($shipments as $s)
                            @php
                                $petugasNames = $s->allKaryawans()->pluck('nama')->join(', ') ?: ($s->karyawan?->nama ?? '-');
                                $op = $s->kpi_op_status;
                            @endphp
                            <tr class="hover:bg-blue-50/20 transition-colors">
                                <td class="py-3 px-4">
                                    <p class="font-mono font-bold text-gray-900">{{ $s->packing_list_no ?: ('SPV-' . $s->id) }}</p>
                                    <p class="text-[11px] font-mono text-gray-500">{{ $s->nomor_container_atau_plat ?: '-' }}</p>
                                </td>
                                <td class="py-3 px-3">
                                    <span class="font-bold uppercase text-gray-800">{{ $s->jenis_produk ?: '-' }}</span>
                                    <span class="text-[10px] text-gray-400 uppercase">&bull; {{ $s->jenis_pengiriman ?: '-' }}</span>
                                </td>
                                <td class="py-3 px-3 text-gray-700">
                                    {{ $petugasNames }}
                                </td>
                                <td class="py-3 px-3">
                                    <span class="font-bold {{ $s->kpi_is_complete_sop ? 'text-emerald-700' : 'text-amber-700' }}">
                                        {{ $s->kpi_points_count }}/{{ $s->kpi_total_points }} ({{ $s->kpi_compliance_rate }}%)
                                    </span>
                                </td>
                                <td class="py-3 px-3 font-semibold text-gray-700">
                                    {{ $s->lead_time_formatted ?: '-' }}
                                </td>
                                <td class="py-3 px-3 whitespace-nowrap">
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[10px] font-bold border {{ $op['badge_class'] }}">
                                        <span class="w-1.5 h-1.5 rounded-full {{ $op['dot_class'] }}"></span>
                                        {{ $op['label'] }}
                                    </span>
                                </td>
                                <td class="py-3 px-4 text-right">
                                    <a href="{{ route('shipments.show', $s->id) }}"
                                       class="inline-flex items-center gap-1 px-3 py-1.5 rounded-xl bg-spv-blue hover:bg-blue-800 text-white text-[11px] font-bold">
                                        <span>Detail</span>
                                        <i class="ph-bold ph-arrow-right"></i>
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="py-10 text-center text-gray-400">
                                    Tidak ada shipment pada filter KPI ini.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($shipments->hasPages())
                <div class="p-4 border-t border-gray-100">
                    {{ $shipments->links() }}
                </div>
            @endif
        </div>
    </div>
</x-layout>
