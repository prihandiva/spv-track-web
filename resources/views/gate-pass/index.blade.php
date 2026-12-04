<x-layout :title="'Gate Pass & Otorisasi Surat Jalan'">

    <!-- Header Card -->
    <div class="bg-white rounded-2xl sm:rounded-3xl p-4 sm:p-5 lg:p-6 border border-gray-100 shadow-[0_1px_6px_rgba(40,84,145,0.05)] mb-6">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <div class="flex items-center gap-2">
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                        Surat Jalan / Gate Pass
                    </span>
                    <span class="text-xs text-gray-400">&bull;</span>
                    <span class="text-xs text-gray-500 font-medium">SPV-QMS-MA-01-F3-10 Rev (C)</span>
                </div>
                <h1 class="text-xl lg:text-2xl font-black text-gray-800 mt-1.5 tracking-tight">Gate Pass &amp; Digital Approval</h1>
                <p class="text-xs text-gray-500 mt-1">Otorisasi Gate Pass untuk shipment yang sudah selesai staging (Submitted), lengkap dengan stempel QR Approval Manager.</p>
            </div>
            @if(auth()->user()?->isSuperadmin())
                <a href="{{ route('settings.system.index') }}"
                   class="inline-flex items-center justify-center gap-2 px-3.5 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-gray-700 text-xs font-bold transition-all shrink-0">
                    <i class="ph-bold ph-hash text-base"></i>
                    <span>Atur Nomor Seri</span>
                </a>
            @endif
        </div>
    </div>

    <!-- Summary Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-6">
        <div class="bg-white p-4 rounded-2xl border border-gray-100 shadow-[0_1px_6px_rgba(40,84,145,0.04)] flex items-center gap-3.5">
            <div class="w-11 h-11 rounded-xl flex items-center justify-center shrink-0 text-white" style="background: linear-gradient(135deg, #285491, #3568b0);">
                <i class="ph-fill ph-package text-xl"></i>
            </div>
            <div>
                <p class="text-[11px] font-semibold text-gray-400 uppercase tracking-wider">Total Submitted</p>
                <p class="text-xl font-extrabold text-gray-800 mt-0.5">{{ $totalSubmitted }}</p>
            </div>
        </div>
        <div class="bg-white p-4 rounded-2xl border border-gray-100 shadow-[0_1px_6px_rgba(40,84,145,0.04)] flex items-center gap-3.5">
            <div class="w-11 h-11 rounded-xl flex items-center justify-center shrink-0 text-white" style="background: linear-gradient(135deg, #d97706, #f59e0b);">
                <i class="ph-fill ph-clock-countdown text-xl"></i>
            </div>
            <div>
                <p class="text-[11px] font-semibold text-gray-400 uppercase tracking-wider">Menunggu TTD Manager</p>
                <p class="text-xl font-extrabold text-amber-600 mt-0.5">{{ $pendingCount }}</p>
            </div>
        </div>
        <div class="bg-white p-4 rounded-2xl border border-gray-100 shadow-[0_1px_6px_rgba(40,84,145,0.04)] flex items-center gap-3.5">
            <div class="w-11 h-11 rounded-xl flex items-center justify-center shrink-0 text-white" style="background: linear-gradient(135deg, #059e3d, #63c384);">
                <i class="ph-fill ph-seal-check text-xl"></i>
            </div>
            <div>
                <p class="text-[11px] font-semibold text-gray-400 uppercase tracking-wider">Sudah Approved</p>
                <p class="text-xl font-extrabold text-emerald-600 mt-0.5">{{ $approvedCount }}</p>
            </div>
        </div>
    </div>

    <!-- Checklist Admin: Kelompokkan Shipment (1 Truk) menjadi Draft Gate Pass -->
    @if(auth()->user()?->canCreateGatePassDraft() && isset($unassignedShipments) && $unassignedShipments->isNotEmpty())
        <div class="bg-white rounded-2xl shadow-[0_1px_6px_rgba(40,84,145,0.05)] border border-emerald-200 overflow-hidden mb-6"
             x-data="{ draftSearch: '' }">
            <form action="{{ route('gate-pass.create-draft') }}" method="POST">
                @csrf
                <div class="p-4 sm:p-5 bg-emerald-50/70 border-b border-emerald-100 flex flex-col lg:flex-row lg:items-center justify-between gap-3">
                    <div>
                        <h2 class="text-sm font-extrabold text-emerald-900">Buat Draft Gate Pass (Kelompokkan Shipment dalam 1 Truk)</h2>
                        <p class="text-xs text-emerald-700 mt-0.5">Centang 1 atau lebih shipment berstatus Submitted dengan <strong>Plat Nomor &amp; Sopir yang sama</strong>, lalu klik Generate Draft.</p>
                    </div>
                    <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2 shrink-0">
                        <div class="relative">
                            <i class="ph-bold ph-magnifying-glass absolute left-3 top-1/2 -translate-y-1/2 text-emerald-700/60 text-sm"></i>
                            <input type="text"
                                   x-model.trim="draftSearch"
                                   placeholder="Cari SJ, plat, sopir, kontainer..."
                                   class="w-full sm:w-64 pl-9 pr-8 py-2 rounded-xl bg-white border border-emerald-200 text-xs text-gray-800 placeholder:text-gray-400 focus:outline-none focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20">
                            <button type="button"
                                    x-show="draftSearch !== ''"
                                    x-cloak
                                    @click="draftSearch = ''"
                                    class="absolute right-2.5 top-1/2 -translate-y-1/2 text-gray-400 hover:text-gray-600 cursor-pointer"
                                    title="Bersihkan pencarian">
                                <i class="ph-bold ph-x text-xs"></i>
                            </button>
                        </div>
                        <button type="submit"
                                class="inline-flex items-center justify-center gap-1.5 px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow-xs cursor-pointer shrink-0">
                            <i class="ph-bold ph-plus-circle text-base"></i>
                            <span>Generate Draft Gate Pass</span>
                        </button>
                    </div>
                </div>
                <div class="overflow-x-auto max-h-64">
                    <table class="w-full text-xs text-left">
                        <thead class="bg-slate-50 border-b border-gray-100 text-gray-500 sticky top-0">
                            <tr>
                                <th class="py-2.5 px-4 w-10">Pilih</th>
                                <th class="py-2.5 px-3">Packing List / SJ</th>
                                <th class="py-2.5 px-3">Produk</th>
                                <th class="py-2.5 px-3">Plat Nomor</th>
                                <th class="py-2.5 px-3">Sopir</th>
                                <th class="py-2.5 px-3">Kontainer</th>
                                <th class="py-2.5 px-3">EMKL / Tujuan</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @foreach($unassignedShipments as $us)
                                @php
                                    $rowSearch = strtolower(implode(' ', [
                                        $us->packing_list_no ?: ('#'.$us->id),
                                        $us->jenis_produk,
                                        $us->plat_nomor,
                                        $us->nama_sopir,
                                        $us->nomor_container_atau_plat,
                                        $us->agen_forwarding,
                                        $us->tujuan_pengiriman,
                                    ]));
                                @endphp
                                <tr class="hover:bg-slate-50"
                                    data-search="{{ $rowSearch }}"
                                    x-show="draftSearch === '' || $el.dataset.search.includes(draftSearch.toLowerCase())">
                                    <td class="py-2.5 px-4">
                                        <input type="checkbox" name="shipment_ids[]" value="{{ $us->id }}"
                                               class="rounded border-gray-300 text-emerald-600 focus:ring-emerald-500">
                                    </td>
                                    <td class="py-2.5 px-3 font-mono font-bold text-gray-800">{{ $us->packing_list_no ?: ('#'.$us->id) }}</td>
                                    <td class="py-2.5 px-3 uppercase font-semibold">{{ $us->jenis_produk }}</td>
                                    <td class="py-2.5 px-3 font-mono font-semibold text-gray-800">{{ $us->plat_nomor ?: '-' }}</td>
                                    <td class="py-2.5 px-3">{{ $us->nama_sopir ?: '-' }}</td>
                                    <td class="py-2.5 px-3 font-mono">{{ $us->nomor_container_atau_plat ?: '-' }}</td>
                                    <td class="py-2.5 px-3 text-gray-600">{{ $us->agen_forwarding ?: ($us->tujuan_pengiriman ?: '-') }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </form>
        </div>
    @endif

    <!-- Filter & Table Card -->
    <div class="bg-white rounded-2xl shadow-[0_1px_6px_rgba(40,84,145,0.05)] border border-gray-100 overflow-hidden">
        <form method="GET" action="{{ route('gate-pass.index') }}" class="p-4 sm:p-5 flex flex-col lg:flex-row lg:items-center justify-between gap-3 border-b border-gray-100">
            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('gate-pass.index', array_filter(['commodity' => $commodityFilter !== 'all' ? $commodityFilter : null, 'search' => $search ?: null])) }}"
                   class="text-[11px] font-bold px-3.5 py-2 rounded-full {{ $statusFilter === 'all' ? 'bg-spv-blue text-white' : 'text-gray-600 border border-gray-200 hover:bg-gray-50' }}">
                    Semua ({{ $totalSubmitted }})
                </a>
                <a href="{{ route('gate-pass.index', array_filter(['status' => 'pending', 'commodity' => $commodityFilter !== 'all' ? $commodityFilter : null, 'search' => $search ?: null])) }}"
                   class="text-[11px] font-bold px-3.5 py-2 rounded-full {{ $statusFilter === 'pending' ? 'bg-amber-500 text-white' : 'text-amber-700 border border-amber-200 hover:bg-amber-50' }}">
                    Menunggu Approval ({{ $pendingCount }})
                </a>
                <a href="{{ route('gate-pass.index', array_filter(['status' => 'approved', 'commodity' => $commodityFilter !== 'all' ? $commodityFilter : null, 'search' => $search ?: null])) }}"
                   class="text-[11px] font-bold px-3.5 py-2 rounded-full {{ $statusFilter === 'approved' ? 'bg-emerald-600 text-white' : 'text-emerald-700 border border-emerald-200 hover:bg-emerald-50' }}">
                    Approved ({{ $approvedCount }})
                </a>
            </div>

            <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2">
                <select name="commodity" onchange="this.form.submit()" class="px-3 py-2 bg-gray-50 border border-gray-200 rounded-xl text-xs font-semibold text-gray-700">
                    <option value="all" {{ $commodityFilter === 'all' ? 'selected' : '' }}>Semua Komoditas</option>
                    <option value="fiber" {{ $commodityFilter === 'fiber' ? 'selected' : '' }}>Fiber</option>
                    <option value="sodium" {{ $commodityFilter === 'sodium' ? 'selected' : '' }}>Sodium</option>
                    <option value="yarn" {{ $commodityFilter === 'yarn' ? 'selected' : '' }}>Yarn</option>
                    <option value="sliver" {{ $commodityFilter === 'sliver' ? 'selected' : '' }}>Sliver</option>
                </select>
                <input type="hidden" name="status" value="{{ $statusFilter }}">
                <div class="relative w-full sm:w-64">
                    <i class="ph-bold ph-magnifying-glass absolute left-3 top-1/2 -translate-y-1/2 text-gray-400"></i>
                    <input type="text" name="search" value="{{ $search }}" placeholder="Cari No. SJ, Container, Gate Pass..."
                           class="w-full pl-9 pr-4 py-2 bg-gray-50 border border-gray-200 rounded-xl text-xs focus:ring-2 focus:ring-spv-blue outline-none">
                </div>
                <button type="submit" class="px-3.5 py-2 rounded-xl bg-spv-blue text-white text-xs font-bold hover:bg-blue-800 transition-all">Cari</button>
            </div>
        </form>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs text-gray-600" style="min-width: 820px;">
                <thead class="bg-gray-50 text-[11px] font-bold uppercase tracking-wider text-gray-400 border-b border-gray-100">
                    <tr>
                        <th class="py-3 px-4">No. Gate Pass</th>
                        <th class="py-3 px-3">Shipment &amp; Surat Jalan</th>
                        <th class="py-3 px-3">Komoditas &amp; Varian</th>
                        <th class="py-3 px-3">Tujuan &amp; Armada</th>
                        <th class="py-3 px-3">Status Otorisasi</th>
                        <th class="py-3 px-4 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse($shipments as $shipment)
                        @php
                            $gp = $shipment->gatePass;
                            $isApproved = $gp && $gp->isApproved();
                            $sjRaw = $shipment->baleInspection?->nomor_surat_jalan
                                ?: ($shipment->sodiumPickingInspection?->surat_jalan ?: $shipment->packing_list_no);
                            $sjLabel = \App\Services\GatePassApprovalService::formatSuratJalan($sjRaw);
                        @endphp
                        <tr class="hover:bg-blue-50/20 transition-colors">
                            <td class="py-3 px-4 whitespace-nowrap">
                                @if($gp?->gate_pass_no)
                                    <span class="font-mono font-extrabold text-sm text-emerald-700 bg-emerald-50 border border-emerald-200 px-2.5 py-1 rounded-lg">
                                        {{ $gp->gate_pass_no }}
                                    </span>
                                @else
                                    <span class="text-[11px] font-semibold text-gray-400 italic">Auto saat approve</span>
                                @endif
                            </td>
                            <td class="py-3 px-3">
                                <p class="font-bold text-gray-900 font-mono">{{ $sjLabel }}</p>
                                <p class="text-[11px] text-gray-500 mt-0.5">
                                    Container: <strong class="text-gray-700 font-mono">{{ $shipment->nomor_container_atau_plat ?: '-' }}</strong>
                                </p>
                                <p class="text-[10px] text-gray-400">
                                    Submitted: {{ $shipment->submitted_at ? $shipment->submitted_at->format('d M Y H:i') : '-' }}
                                </p>
                            </td>
                            <td class="py-3 px-3">
                                <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold uppercase bg-blue-50 text-spv-blue border border-blue-200">
                                    {{ strtoupper((string) $shipment->jenis_produk) }}
                                </span>
                                @if($shipment->product_variant_code || $shipment->product_variant_spec)
                                    <p class="text-[11px] font-mono font-bold text-gray-700 mt-1">
                                        {{ $shipment->product_variant_code ?: '' }} {{ $shipment->product_variant_spec ? '('.$shipment->product_variant_spec.')' : '' }}
                                    </p>
                                @endif
                            </td>
                            <td class="py-3 px-3">
                                <p class="font-semibold text-gray-800">{{ $shipment->tujuan_pengiriman ?: ($shipment->baleInspection?->nama_pelanggan ?: '-') }}</p>
                                <p class="text-[11px] text-gray-500 mt-0.5 font-mono">
                                    {{ $shipment->plat_nomor ?: '-' }} &bull; {{ $shipment->nama_sopir ?: '-' }}
                                </p>
                            </td>
                            <td class="py-3 px-3 whitespace-nowrap">
                                @if($isApproved)
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                        <i class="ph-fill ph-check-circle text-xs"></i>
                                        Approved
                                    </span>
                                    <p class="text-[10px] text-gray-500 mt-1">{{ $gp->signer_name }}</p>
                                @else
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[10px] font-bold bg-amber-50 text-amber-700 border border-amber-200">
                                        <i class="ph-fill ph-clock text-xs"></i>
                                        Menunggu Approval
                                    </span>
                                @endif
                            </td>
                            <td class="py-3 px-4 text-right whitespace-nowrap">
                                <div class="flex items-center justify-end gap-1.5">
                                    <a href="{{ route('gate-pass.show', $shipment->id) }}"
                                       class="inline-flex items-center gap-1 px-3 py-1.5 rounded-xl text-xs font-bold {{ $isApproved ? 'bg-slate-100 text-gray-700 hover:bg-slate-200' : 'bg-spv-blue text-white hover:bg-blue-800 shadow-xs' }} transition-all">
                                        <i class="ph-bold {{ $isApproved ? 'ph-eye' : 'ph-signature' }}"></i>
                                        <span>{{ $isApproved ? 'Detail' : 'Proses & TTD' }}</span>
                                    </a>
                                    @if($isApproved)
                                        <a href="{{ route('gate-pass.preview', $shipment->id) }}" target="_blank"
                                           class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-xl text-xs font-bold bg-white border border-gray-200 text-gray-700 hover:border-spv-blue hover:text-spv-blue transition-all"
                                           title="Preview & Cetak">
                                            <i class="ph-bold ph-printer"></i>
                                        </a>
                                        <a href="{{ route('gate-pass.pdf', $shipment->id) }}"
                                           class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-xl text-xs font-bold bg-red-600 hover:bg-red-700 text-white transition-all"
                                           title="Download PDF Gate Pass">
                                            <i class="ph-bold ph-file-pdf"></i>
                                        </a>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-12 text-center text-gray-400">
                                Tidak ada shipment berstatus <strong>Submitted</strong> yang sesuai filter saat ini.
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

</x-layout>
