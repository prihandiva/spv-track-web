<x-layout title="Weighbridge (Pos Timbang WB)">
    <div class="space-y-5">
        @if(session('success'))
            <div class="bg-emerald-50 border border-emerald-200 text-emerald-800 px-4 py-3 rounded-xl text-xs font-medium flex items-center gap-2">
                <i class="ph-fill ph-check-circle text-lg text-emerald-600"></i>
                <span>{{ session('success') }}</span>
            </div>
        @endif

        @if(session('error'))
            <div class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-xl text-xs font-medium flex items-center gap-2">
                <i class="ph-fill ph-warning-circle text-lg text-red-600"></i>
                <span>{{ session('error') }}</span>
            </div>
        @endif

        @php $slaHours = \App\Models\GateEntry::slaHours(); @endphp
        @if(($stats['overdue_sla_count'] ?? 0) > 0)
            <div class="bg-rose-50 border border-rose-300 text-rose-800 px-4 py-3 rounded-xl text-xs font-semibold flex items-center gap-2.5">
                <i class="ph-fill ph-warning-octagon text-lg text-rose-600 shrink-0 animate-pulse"></i>
                <span><strong>Peringatan SLA (&gt; {{ $slaHours }} Jam):</strong> Ada <strong>{{ $stats['overdue_sla_count'] }}</strong> kendaraan aktif di SPV lebih dari {{ $slaHours }} jam.</span>
            </div>
        @endif

        {{-- KPI Cards --}}
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div class="bg-white rounded-2xl p-4 border border-slate-200/80 shadow-sm flex items-center gap-3.5">
                <div class="w-11 h-11 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center shrink-0">
                    <i class="ph-fill ph-hourglass-medium text-2xl"></i>
                </div>
                <div>
                    <p class="text-[11px] font-semibold text-slate-500 uppercase tracking-wider">Menunggu Timbang In</p>
                    <p class="text-2xl font-bold text-slate-800 mt-0.5">{{ $stats['waiting_in'] }}</p>
                </div>
            </div>
            <div class="bg-white rounded-2xl p-4 border border-slate-200/80 shadow-sm flex items-center gap-3.5">
                <div class="w-11 h-11 rounded-xl bg-blue-50 text-spv-blue flex items-center justify-center shrink-0">
                    <i class="ph-fill ph-scales text-2xl"></i>
                </div>
                <div>
                    <p class="text-[11px] font-semibold text-slate-500 uppercase tracking-wider">Menunggu Timbang Out</p>
                    <p class="text-2xl font-bold text-slate-800 mt-0.5">{{ $stats['waiting_out'] }}</p>
                </div>
            </div>
            <div class="bg-white rounded-2xl p-4 border border-slate-200/80 shadow-sm flex items-center gap-3.5">
                <div class="w-11 h-11 rounded-xl bg-emerald-50 text-spv-green flex items-center justify-center shrink-0">
                    <i class="ph-fill ph-check-circle text-2xl"></i>
                </div>
                <div>
                    <p class="text-[11px] font-semibold text-slate-500 uppercase tracking-wider">Selesai Timbang Out (Aktif)</p>
                    <p class="text-2xl font-bold text-slate-800 mt-0.5">{{ $stats['done_active'] }}</p>
                </div>
            </div>
        </div>

        {{-- Tabs & Live Search --}}
        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm p-4 flex flex-col md:flex-row md:items-center md:justify-between gap-3">
            <div class="flex flex-wrap items-center gap-1.5 bg-slate-100 p-1 rounded-xl w-fit">
                <a href="{{ route('weighbridge.index', ['tab' => 'pending']) }}"
                   class="px-3.5 py-1.5 rounded-lg text-xs font-semibold transition-all {{ $tab === 'pending' ? 'bg-white text-spv-blue shadow-sm' : 'text-slate-600 hover:text-slate-800' }}">
                    Belum Selesai WB
                </a>
                <a href="{{ route('weighbridge.index', ['tab' => 'done']) }}"
                   class="px-3.5 py-1.5 rounded-lg text-xs font-semibold transition-all {{ $tab === 'done' ? 'bg-white text-emerald-700 shadow-sm' : 'text-slate-600 hover:text-emerald-700' }}">
                    Sudah Timbang Out
                </a>
                <a href="{{ route('weighbridge.index', ['tab' => 'history']) }}"
                   class="px-3.5 py-1.5 rounded-lg text-xs font-semibold transition-all {{ $tab === 'history' ? 'bg-white text-spv-blue shadow-sm' : 'text-slate-600 hover:text-slate-800' }}">
                    Riwayat Keluar
                </a>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('weighbridge.export-excel', ['tab' => $tab, 'search' => $search]) }}"
                   class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl bg-emerald-50 hover:bg-emerald-100 text-emerald-700 border border-emerald-200 text-xs font-semibold transition-all">
                    <i class="ph-bold ph-file-xls text-sm"></i>
                    Excel
                </a>
                <a href="{{ route('weighbridge.export-pdf', ['tab' => $tab, 'search' => $search]) }}"
                   class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl bg-red-50 hover:bg-red-100 text-red-700 border border-red-200 text-xs font-semibold transition-all">
                    <i class="ph-bold ph-file-pdf text-sm"></i>
                    PDF
                </a>
                <form method="GET" action="{{ route('weighbridge.index') }}" class="flex items-center gap-2" onsubmit="return false;">
                <div class="relative">
                    <i class="ph ph-magnifying-glass absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-sm"></i>
                    <input type="text" id="wb-search-input" name="search" value="{{ $search }}"
                           placeholder="Ketik Nopol, Driver, Barang, Dept..."
                           oninput="scheduleWbLiveSearch(this.value)"
                           class="pl-9 pr-8 py-2 text-xs rounded-xl border border-slate-200 focus:border-spv-blue focus:ring-2 focus:ring-spv-blue/20 uppercase w-64 sm:w-72">
                    <button type="button" id="wb-search-clear" onclick="clearWbLiveSearch()"
                            class="{{ $search !== '' ? '' : 'hidden' }} absolute right-2.5 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600" title="Bersihkan">
                        <i class="ph-bold ph-x text-xs"></i>
                    </button>
                </div>
            </form>
            </div>
        </div>

        {{-- Table --}}
        <div id="wb-table-wrapper" class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-xs">
                    <thead>
                        <tr class="bg-slate-50 border-b border-slate-200 text-[11px] font-bold uppercase tracking-wider text-slate-500">
                            <th class="px-4 py-3">Antri / Masuk</th>
                            <th class="px-4 py-3">No. Polisi &amp; Driver</th>
                            <th class="px-4 py-3">Dept / Tujuan / Barang</th>
                            <th class="px-4 py-3">Supplier / Customer</th>
                            <th class="px-4 py-3">Timbang In</th>
                            <th class="px-4 py-3">Timbang Out</th>
                            @if($canWeighBridge)
                                <th class="px-4 py-3 text-right">Aksi WB</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($entries as $entry)
                            @php $isSlaOverdue = $entry->isOverdueSla($slaHours); @endphp
                            <tr class="{{ $isSlaOverdue ? 'bg-rose-50/70 hover:bg-rose-100/60' : 'hover:bg-slate-50/70' }}">
                                <td class="px-4 py-3 whitespace-nowrap">
                                    <p class="font-mono font-bold text-slate-800">#{{ $entry->no_antri_timbang ?: '-' }}</p>
                                    <p class="text-[11px] text-slate-500">{{ $entry->checked_in_at?->timezone('Asia/Jakarta')->format('d/m H:i') ?? '-' }}</p>
                                    @if($isSlaOverdue)
                                        <span class="inline-block mt-1 px-1.5 py-0.5 rounded bg-rose-600 text-white text-[9px] font-bold">&gt; {{ $slaHours }} JAM ({{ $entry->dwelling_formatted }})</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3">
                                    <p class="font-mono font-bold text-slate-800">{{ $entry->plate_number }}</p>
                                    @if($entry->hasReplacedDriver())
                                        <p class="text-[11px] font-bold text-emerald-700">{{ $entry->driver_name }} <span class="text-[9px] px-1 rounded bg-emerald-100 text-emerald-800">Pengganti</span></p>
                                        <p class="text-[10px] font-semibold text-rose-600">Ex-Driver (Banned): {{ $entry->original_driver_name }}</p>
                                    @elseif($entry->hasPendingDriverReplacement())
                                        <p class="text-[11px] font-bold text-rose-700">{{ $entry->driver_name }} (BANNED)</p>
                                    @else
                                        <p class="text-[11px] text-slate-500">{{ $entry->driver_name }}</p>
                                    @endif
                                </td>
                                <td class="px-4 py-3">
                                    <div class="flex items-center gap-1">
                                        <span class="px-1.5 py-0.5 rounded bg-slate-100 text-slate-700 text-[10px] font-bold">{{ $entry->user_category }}</span>
                                        <span class="px-1.5 py-0.5 rounded bg-blue-50 text-spv-blue text-[10px] font-bold">{{ $entry->purpose }}</span>
                                    </div>
                                    <p class="font-semibold text-slate-800 mt-1">{{ $entry->goods_type }}</p>
                                </td>
                                <td class="px-4 py-3 text-slate-600">
                                    {{ $entry->supplier_customer ?: ($entry->transporter_name ?: '-') }}
                                </td>
                                <td class="px-4 py-3 whitespace-nowrap">
                                    @if($entry->wb_in_at)
                                        <p class="font-mono font-bold text-slate-800">{{ $entry->wb_in_at->timezone('Asia/Jakarta')->format('H:i') }} WIB</p>
                                        <p class="text-[10px] text-slate-400">{{ $entry->wbInUser?->name ?? '-' }}</p>
                                    @else
                                        <span class="text-[11px] font-semibold text-amber-600">Belum</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 whitespace-nowrap">
                                    @if($entry->wb_out_at)
                                        <p class="font-mono font-bold text-emerald-700">{{ $entry->wb_out_at->timezone('Asia/Jakarta')->format('H:i') }} WIB</p>
                                        <p class="text-[10px] text-slate-400">{{ $entry->wbOutUser?->name ?? '-' }}</p>
                                    @else
                                        <span class="text-[11px] font-semibold text-amber-600">Belum</span>
                                    @endif
                                </td>
                                @if($canWeighBridge)
                                    <td class="px-4 py-3 text-right whitespace-nowrap space-x-1">
                                        @if(! in_array($entry->status, [\App\Models\GateEntry::STATUS_CHECKED_OUT, \App\Models\GateEntry::STATUS_CANCELLED], true))
                                            @if(! $entry->wb_in_at)
                                                <form method="POST" action="{{ route('weighbridge.weigh-in', $entry) }}" class="inline">
                                                    @csrf
                                                    <button type="submit" class="px-3 py-1.5 rounded-xl bg-amber-500 hover:bg-amber-600 text-white text-[11px] font-bold shadow-xs">
                                                        Timbang In
                                                    </button>
                                                </form>
                                            @endif
                                            @if(! $entry->wb_out_at)
                                                <form method="POST" action="{{ route('weighbridge.weigh-out', $entry) }}" class="inline">
                                                    @csrf
                                                    <button type="submit" class="px-3 py-1.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-[11px] font-bold shadow-xs">
                                                        Timbang Out
                                                    </button>
                                                </form>
                                            @else
                                                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-emerald-50 text-emerald-700 text-[10px] font-bold">
                                                    <i class="ph-bold ph-check"></i> Selesai WB
                                                </span>
                                            @endif
                                        @endif
                                    </td>
                                @endif
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-4 py-10 text-center text-slate-400">Tidak ada kendaraan yang menunggu timbang pada tab ini.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($entries->hasPages())
                <div class="px-4 py-3 border-t border-slate-100">{{ $entries->links() }}</div>
            @endif
        </div>
    </div>

    <script>
        let wbSearchTimer = null;
        window.scheduleWbLiveSearch = function(val) {
            const clearBtn = document.getElementById('wb-search-clear');
            if (clearBtn) clearBtn.classList.toggle('hidden', val.trim() === '');
            clearTimeout(wbSearchTimer);
            wbSearchTimer = setTimeout(() => runWbLiveSearch(val), 250);
        };

        window.clearWbLiveSearch = function() {
            const input = document.getElementById('wb-search-input');
            if (input) {
                input.value = '';
                input.focus();
            }
            scheduleWbLiveSearch('');
        };

        async function runWbLiveSearch(val) {
            const url = new URL('{{ route('weighbridge.index') }}', window.location.origin);
            url.searchParams.set('tab', '{{ $tab }}');
            if (val.trim() !== '') {
                url.searchParams.set('search', val.trim());
            }
            try {
                const res = await fetch(url.toString(), { headers: { 'X-Requested-With': 'XMLHttpRequest' } });
                if (!res.ok) return;
                const html = await res.text();
                const doc = new DOMParser().parseFromString(html, 'text/html');
                const newWrapper = doc.getElementById('wb-table-wrapper');
                const curWrapper = document.getElementById('wb-table-wrapper');
                if (newWrapper && curWrapper) {
                    curWrapper.innerHTML = newWrapper.innerHTML;
                    window.history.replaceState({}, '', url.toString());
                }
            } catch (e) {}
        }
    </script>
</x-layout>
