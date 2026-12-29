<x-layout title="Inbound (Unloading RM)">
    <link rel="stylesheet" href="{{ asset('css/sop-camera.css') }}">
    <div class="space-y-5"
         @inbound-preview-updated.window="uPreviews = { ...uPreviews, [$event.detail.slot]: $event.detail.url }"
         x-data="{
            unloadingModal: false,
            zoomUrl: '',
            unloadingUrl: '',
            uPlate: '',
            uDriver: '',
            uGoods: '',
            uPo: '',
            uSj: '',
            uQty: '',
            uNotes: '',
            uPreviews: { seal: '', surat_jalan: '', truck_body: '' },
            uExtraPoints: [],

            bondedModal: false,
            bondedUrl: '',
            bPlate: '',
            bGoods: '',
            bPo: '',
            bSj: '',
            bQty: '',
            bSealUrl: '',
            bSjUrl: '',
            bBodyUrl: '',
            bExtraPhotos: [],
            bStatus: 'approved',
            bReason: '',

            openUnloading(p) {
                this.unloadingUrl = p.url;
                this.uPlate = p.plate;
                this.uDriver = p.driver;
                this.uGoods = p.goods;
                this.uPo = p.po || '';
                this.uSj = p.sj || '';
                this.uQty = p.qty || '';
                this.uNotes = p.notes || '';
                this.uExtraPoints = p.extraPoints || [];
                const previews = {
                    seal: p.sealUrl || '',
                    surat_jalan: p.sjUrl || '',
                    truck_body: p.bodyUrl || '',
                };
                this.uExtraPoints.forEach(pt => {
                    previews['extra_' + pt.id] = pt.url || '';
                });
                this.uPreviews = previews;
                ['seal_photo', 'surat_jalan_photo', 'truck_body_photo'].forEach(id => {
                    const inp = document.getElementById('inbound-file-' + id);
                    if (inp) inp.value = '';
                });
                window.inboundCamPreviews = this.uPreviews;
                this.unloadingModal = true;
            },

            openBonded(p) {
                this.bondedUrl = p.url;
                this.bPlate = p.plate;
                this.bGoods = p.goods;
                this.bPo = p.po || '-';
                this.bSj = p.sj || '-';
                this.bQty = p.qty || '-';
                this.bSealUrl = p.sealUrl;
                this.bSjUrl = p.sjUrl;
                this.bBodyUrl = p.bodyUrl;
                this.bExtraPhotos = p.extraPhotos || [];
                this.bStatus = p.status === 'pending_review' ? 'approved' : p.status;
                this.bReason = p.reason || '';
                this.bondedModal = true;
            }
         }">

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

        @if($errors->any())
            <div class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-xl text-xs space-y-1">
                @foreach($errors->all() as $error)
                    <p>&bull; {{ $error }}</p>
                @endforeach
            </div>
        @endif

        @php $slaHours = \App\Models\GateEntry::slaHours(); @endphp
        @if(($stats['overdue_sla_count'] ?? 0) > 0 || ($stats['bonded_flagged_count'] ?? 0) > 0)
            <div class="space-y-2">
                @if(($stats['overdue_sla_count'] ?? 0) > 0)
                    <div class="bg-rose-50 border border-rose-300 text-rose-800 px-4 py-3 rounded-xl text-xs font-semibold flex items-center gap-2.5">
                        <i class="ph-fill ph-warning-octagon text-lg text-rose-600 shrink-0 animate-pulse"></i>
                        <span><strong>Peringatan SLA (&gt; {{ $slaHours }} Jam):</strong> Ada <strong>{{ $stats['overdue_sla_count'] }}</strong> truk Inbound berada di dalam SPV lebih dari {{ $slaHours }} jam.</span>
                    </div>
                @endif
                @if(($stats['bonded_flagged_count'] ?? 0) > 0)
                    <div class="bg-amber-50 border border-amber-300 text-amber-900 px-4 py-3 rounded-xl text-xs font-semibold flex items-center gap-2.5">
                        <i class="ph-fill ph-flag-banner text-lg text-amber-600 shrink-0"></i>
                        <span><strong>Perhatian BondedZone:</strong> Ada <strong>{{ $stats['bonded_flagged_count'] }}</strong> truk berstatus <strong>Pending (Merah)</strong> / <strong>Reject (Hitam)</strong> yang perlu tindak lanjut.</span>
                    </div>
                @endif
            </div>
        @endif

        {{-- KPI Cards --}}
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div class="bg-white rounded-2xl p-4 border border-slate-200/80 shadow-sm flex items-center gap-3.5">
                <div class="w-11 h-11 rounded-xl bg-blue-50 text-spv-blue flex items-center justify-center shrink-0">
                    <i class="ph-fill ph-truck text-2xl"></i>
                </div>
                <div>
                    <p class="text-[11px] font-semibold text-slate-500 uppercase tracking-wider">Truk Inbound Aktif</p>
                    <p class="text-2xl font-bold text-slate-800 mt-0.5">{{ $stats['active_count'] }}</p>
                </div>
            </div>
            <div class="bg-white rounded-2xl p-4 border border-slate-200/80 shadow-sm flex items-center gap-3.5">
                <div class="w-11 h-11 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center shrink-0">
                    <i class="ph-fill ph-scales text-2xl"></i>
                </div>
                <div>
                    <p class="text-[11px] font-semibold text-slate-500 uppercase tracking-wider">Menunggu Timbang Out</p>
                    <p class="text-2xl font-bold text-slate-800 mt-0.5">{{ $stats['waiting_wb_out'] }}</p>
                </div>
            </div>
            <div class="bg-white rounded-2xl p-4 border border-slate-200/80 shadow-sm flex items-center gap-3.5">
                <div class="w-11 h-11 rounded-xl bg-purple-50 text-purple-600 flex items-center justify-center shrink-0">
                    <i class="ph-fill ph-stamp text-2xl"></i>
                </div>
                <div>
                    <p class="text-[11px] font-semibold text-slate-500 uppercase tracking-wider">Menunggu Review BondedZone</p>
                    <p class="text-2xl font-bold text-slate-800 mt-0.5">{{ $stats['pending_bonded'] }}</p>
                </div>
            </div>
        </div>

        {{-- Tabs & Search --}}
        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm p-4 flex flex-col md:flex-row md:items-center md:justify-between gap-3">
            <div class="flex flex-wrap items-center gap-1.5 bg-slate-100 p-1 rounded-xl w-fit">
                <a href="{{ route('inbound.index', ['tab' => 'active']) }}"
                   class="px-3.5 py-1.5 rounded-lg text-xs font-semibold transition-all {{ $tab === 'active' ? 'bg-white text-spv-blue shadow-sm' : 'text-slate-600 hover:text-slate-800' }}">
                    Di Dalam SPV
                </a>
                <a href="{{ route('inbound.index', ['tab' => 'bonded']) }}"
                   class="px-3.5 py-1.5 rounded-lg text-xs font-semibold transition-all {{ $tab === 'bonded' ? 'bg-white text-purple-700 shadow-sm' : 'text-slate-600 hover:text-purple-700' }}">
                    Review BondedZone
                </a>
                <a href="{{ route('inbound.index', ['tab' => 'history']) }}"
                   class="px-3.5 py-1.5 rounded-lg text-xs font-semibold transition-all {{ $tab === 'history' ? 'bg-white text-spv-blue shadow-sm' : 'text-slate-600 hover:text-slate-800' }}">
                    Riwayat Keluar
                </a>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('inbound.export-excel', ['tab' => $tab, 'search' => $search]) }}"
                   class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl bg-emerald-50 hover:bg-emerald-100 text-emerald-700 border border-emerald-200 text-xs font-semibold transition-all">
                    <i class="ph-bold ph-file-xls text-sm"></i>
                    Excel
                </a>
                <a href="{{ route('inbound.export-pdf', ['tab' => $tab, 'search' => $search]) }}"
                   class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl bg-red-50 hover:bg-red-100 text-red-700 border border-red-200 text-xs font-semibold transition-all">
                    <i class="ph-bold ph-file-pdf text-sm"></i>
                    PDF
                </a>
                <form method="GET" action="{{ route('inbound.index') }}" class="flex items-center gap-2" onsubmit="return false;">
                <input type="hidden" name="tab" value="{{ $tab }}">
                <div class="relative">
                    <i class="ph ph-magnifying-glass absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-sm"></i>
                    <input type="text" id="inbound-search-input" name="search" value="{{ $search }}"
                           placeholder="Ketik Nopol, Driver, Barang, PO..."
                           oninput="scheduleInboundLiveSearch(this.value)"
                           class="pl-9 pr-8 py-2 text-xs rounded-xl border border-slate-200 focus:border-spv-blue focus:ring-2 focus:ring-spv-blue/20 uppercase w-64 sm:w-72">
                    <button type="button" id="inbound-search-clear" onclick="clearInboundLiveSearch()"
                            class="{{ $search !== '' ? '' : 'hidden' }} absolute right-2.5 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600" title="Bersihkan">
                        <i class="ph-bold ph-x text-xs"></i>
                    </button>
                </div>
            </form>
            </div>
        </div>

        {{-- Table --}}
        <div id="inbound-table-wrapper" class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-xs">
                    <thead>
                        <tr class="bg-slate-50 border-b border-slate-200 text-[11px] font-bold uppercase tracking-wider text-slate-500">
                            <th class="px-4 py-3">Antri / Masuk</th>
                            <th class="px-4 py-3">Kendaraan &amp; Driver</th>
                            <th class="px-4 py-3">Barang &amp; Supplier</th>
                            <th class="px-4 py-3">Weighbridge (Admin WB)</th>
                            <th class="px-4 py-3">Unloading (Operator)</th>
                            <th class="px-4 py-3">Approval BondedZone</th>
                            <th class="px-4 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($entries as $entry)
                            @php
                                $inb = $entry->inboundEntry;
                                $bMeta = $inb?->bonded_meta;
                                $requiresWb = $entry->requiresWeighBridgeTicket();
                                $isSlaOverdue = $entry->isOverdueSla($slaHours);
                            @endphp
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
                                        <p class="text-[11px] font-bold text-rose-700">{{ $entry->driver_name }}</p>
                                        <span class="inline-block px-1.5 py-0.5 rounded bg-rose-100 text-rose-800 text-[9px] font-bold">BANNED &bull; Tunggu Pengganti</span>
                                    @else
                                        <p class="text-[11px] text-slate-500">{{ $entry->driver_name }}</p>
                                    @endif
                                    @if($entry->shipment_group)
                                        <p class="text-[10px] font-mono text-emerald-700">PO/SG: {{ $entry->shipment_group }}</p>
                                    @endif
                                </td>
                                <td class="px-4 py-3">
                                    <p class="font-semibold text-slate-800">{{ $entry->goods_type }}</p>
                                    <p class="text-[11px] text-slate-500">{{ $entry->supplier_customer ?: '-' }}</p>
                                    @if(! $requiresWb)
                                        <span class="inline-block mt-1 px-1.5 py-0.5 rounded bg-emerald-50 text-emerald-700 text-[9px] font-bold">PULP (Bebas WB)</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 whitespace-nowrap">
                                    @if(! $requiresWb)
                                        <span class="text-[11px] text-slate-400">Tidak wajib WB</span>
                                    @else
                                        <p class="text-[11px]">
                                            <span class="font-semibold text-slate-600">In:</span>
                                            <span class="font-mono">{{ $entry->wb_in_at?->timezone('Asia/Jakarta')->format('H:i') ?? '-' }}</span>
                                        </p>
                                        <p class="text-[11px]">
                                            <span class="font-semibold text-slate-600">Out:</span>
                                            <span class="font-mono font-bold {{ $entry->wb_out_at ? 'text-emerald-700' : 'text-amber-600' }}">{{ $entry->wb_out_at?->timezone('Asia/Jakarta')->format('H:i') ?? 'Belum' }}</span>
                                        </p>
                                    @endif
                                </td>
                                <td class="px-4 py-3">
                                    @if($inb)
                                        <p class="font-semibold text-slate-800">SJ: <span class="font-mono">{{ $inb->surat_jalan_no }}</span></p>
                                        <p class="text-[11px] text-slate-600">Qty: <strong>{{ $inb->quantity }}</strong></p>
                                        @if($inb->po_number)
                                            <p class="text-[10px] font-mono text-slate-500">PO: {{ $inb->po_number }}</p>
                                        @endif
                                        <p class="text-[10px] text-slate-500 mt-0.5">Operator: <strong class="text-slate-700">{{ $inb->operator?->name ?? '-' }}</strong></p>
                                    @else
                                        <span class="text-[11px] text-slate-400">Belum diinput Operator</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3">
                                    @if($inb && $bMeta)
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold border {{ $bMeta['badge_class'] }}">
                                            {{ $bMeta['label'] }}
                                        </span>
                                        @if($inb->bondedUser)
                                            <p class="text-[10px] text-slate-600 mt-1">Oleh: <strong>{{ $inb->bondedUser->name }}</strong></p>
                                            <p class="text-[10px] font-mono text-slate-400">{{ $inb->bonded_at?->timezone('Asia/Jakarta')->format('d/m H:i') }}</p>
                                        @endif
                                        @if($inb->bonded_reason)
                                            <p class="text-[10px] text-red-600 font-medium mt-1 max-w-xs">{{ $inb->bonded_reason }}</p>
                                        @endif
                                    @else
                                        <span class="text-[11px] text-slate-400">-</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-right space-y-1 whitespace-nowrap">
                                    @php
                                        $upperGoods = \App\Helpers\FormatHelper::toUpper((string) $entry->goods_type);
                                        $savedExtraMap = $inb ? $inb->photos->keyBy('inbound_photo_point_id') : collect();
                                        $matchingExtraPoints = ($photoPoints ?? collect())
                                            ->filter(fn ($pt) => empty($pt->goods_type) || $pt->goods_type === $upperGoods)
                                            ->values()
                                            ->map(fn ($pt) => [
                                                'id' => $pt->id,
                                                'urutan' => $pt->urutan,
                                                'nama_titik' => $pt->nama_titik,
                                                'deskripsi' => $pt->deskripsi ?: 'Foto dokumentasi tambahan Inbound',
                                                'wajib' => (bool) $pt->wajib,
                                                'url' => $savedExtraMap->has($pt->id) ? route('inbound.extra-photo', $savedExtraMap->get($pt->id)) : '',
                                            ])->all();
                                        $bondedExtraPhotos = $inb
                                            ? $inb->photos->map(fn ($ep) => ['name' => $ep->point_name, 'url' => route('inbound.extra-photo', $ep)])->values()->all()
                                            : [];
                                    @endphp
                                    @if($canOperateInbound && $entry->status !== \App\Models\GateEntry::STATUS_CHECKED_OUT)
                                        <button type="button"
                                                @click="openUnloading({
                                                    url: {{ Js::from(route('inbound.unloading', $entry)) }},
                                                    plate: {{ Js::from($entry->plate_number) }},
                                                    driver: {{ Js::from($entry->driver_name) }},
                                                    goods: {{ Js::from($entry->goods_type) }},
                                                    po: {{ Js::from($inb?->po_number ?? $entry->shipment_group) }},
                                                    sj: {{ Js::from($inb?->surat_jalan_no ?? $entry->document_no) }},
                                                    qty: {{ Js::from($inb?->quantity) }},
                                                    notes: {{ Js::from($inb?->notes) }},
                                                    sealUrl: {{ Js::from($inb?->seal_photo_path ? route('inbound.photo', [$inb, 'seal']) : '') }},
                                                    sjUrl: {{ Js::from($inb?->surat_jalan_photo_path ? route('inbound.photo', [$inb, 'surat_jalan']) : '') }},
                                                    bodyUrl: {{ Js::from($inb?->truck_body_photo_path ? route('inbound.photo', [$inb, 'truck_body']) : '') }},
                                                    extraPoints: {{ Js::from($matchingExtraPoints) }}
                                                })"
                                                class="px-2.5 py-1 rounded-lg bg-spv-blue hover:bg-blue-700 text-white text-[11px] font-bold">
                                            {{ $inb ? 'Edit Unloading' : 'Input Unloading & Foto' }}
                                        </button>
                                    @endif

                                    @if($canBondedReview && $inb)
                                        <button type="button"
                                                @click="openBonded({
                                                    url: {{ Js::from(route('inbound.bonded-review', $inb)) }},
                                                    plate: {{ Js::from($entry->plate_number) }},
                                                    goods: {{ Js::from($entry->goods_type) }},
                                                    po: {{ Js::from($inb->po_number) }},
                                                    sj: {{ Js::from($inb->surat_jalan_no) }},
                                                    qty: {{ Js::from($inb->quantity) }},
                                                    sealUrl: {{ Js::from($inb->seal_photo_path ? route('inbound.photo', [$inb, 'seal']) : '') }},
                                                    sjUrl: {{ Js::from($inb->surat_jalan_photo_path ? route('inbound.photo', [$inb, 'surat_jalan']) : '') }},
                                                    bodyUrl: {{ Js::from($inb->truck_body_photo_path ? route('inbound.photo', [$inb, 'truck_body']) : '') }},
                                                    extraPhotos: {{ Js::from($bondedExtraPhotos) }},
                                                    status: {{ Js::from($inb->bonded_status) }},
                                                    reason: {{ Js::from($inb->bonded_reason) }}
                                                })"
                                                class="px-2.5 py-1 rounded-lg bg-purple-600 hover:bg-purple-700 text-white text-[11px] font-bold">
                                            Review BondedZone
                                        </button>
                                    @endif

                                    @if($inb)
                                        <div class="inline-flex items-center gap-1">
                                            <a href="{{ route('inbound.show', $entry) }}"
                                               class="inline-flex items-center gap-1 px-2 py-1 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 border border-slate-200 text-[11px] font-bold"
                                               title="Lihat Detail, Petugas &amp; Riwayat Perubahan">
                                                Detail
                                            </a>
                                            <a href="{{ route('inbound.entry-pdf', $inb) }}"
                                               class="inline-flex items-center gap-1 px-2 py-1 rounded-lg bg-red-50 hover:bg-red-100 text-red-700 border border-red-200 text-[11px] font-bold"
                                               title="Download PDF Unloading &amp; BondedZone">
                                                <i class="ph-bold ph-file-pdf text-xs"></i> PDF
                                            </a>
                                            <a href="{{ route('inbound.entry-zip', $inb) }}"
                                               class="inline-flex items-center gap-1 px-2 py-1 rounded-lg bg-amber-50 hover:bg-amber-100 text-amber-800 border border-amber-200 text-[11px] font-bold"
                                               title="Download ZIP 3 Foto Dokumentasi">
                                                <i class="ph-bold ph-file-zip text-xs"></i> ZIP
                                            </a>
                                        </div>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-4 py-10 text-center text-slate-400">Belum ada data kendaraan Inbound pada tab ini.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($entries->hasPages())
                <div class="px-4 py-3 border-t border-slate-100">{{ $entries->links() }}</div>
            @endif
        </div>

        {{-- Modal Input Unloading Operator --}}
        <div x-show="unloadingModal" x-cloak @click.self="unloadingModal = false" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4">
            <div class="bg-white rounded-2xl shadow-2xl w-full max-w-2xl overflow-hidden">
                <div class="px-5 py-4 bg-spv-blue text-white flex items-center justify-between">
                    <h3 class="text-sm font-bold">Input Unloading &amp; Foto Segel (Inbound)</h3>
                    <button type="button" @click="unloadingModal = false" class="text-white/80 hover:text-white"><i class="ph-bold ph-x text-lg"></i></button>
                </div>
                <form method="POST" :action="unloadingUrl" enctype="multipart/form-data" class="p-5 space-y-3 text-xs max-h-[85vh] overflow-y-auto">
                    @csrf
                    <div class="bg-slate-50 border border-slate-200 rounded-xl p-3">
                        <p class="font-mono font-bold text-slate-800" x-text="uPlate + ' — ' + uGoods"></p>
                        <p class="text-[11px] text-slate-500" x-text="'Driver: ' + uDriver"></p>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-[11px] font-semibold text-slate-600 mb-1">Nomor PO (Awalan 47...)</label>
                            <input type="text" name="po_number" x-model="uPo" placeholder="47..." class="w-full px-3 py-2 rounded-xl border border-slate-200 font-mono uppercase">
                        </div>
                        <div>
                            <label class="block text-[11px] font-semibold text-slate-600 mb-1">Nomor Surat Jalan <span class="text-red-500">*</span></label>
                            <input type="text" name="surat_jalan_no" x-model="uSj" required class="w-full px-3 py-2 rounded-xl border border-slate-200 font-mono uppercase">
                        </div>
                    </div>
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-600 mb-1">Quantity <span class="text-red-500">*</span></label>
                        <input type="text" name="quantity" x-model="uQty" required placeholder="Contoh: 20.000 KG / 40 DRUM" class="w-full px-3 py-2 rounded-xl border border-slate-200 uppercase">
                    </div>
                    <div class="space-y-2.5 pt-1">
                        <div class="flex items-center justify-between">
                            <p class="text-[11px] font-bold text-slate-700 uppercase tracking-wider">Bukti Foto Wajib (3 Titik)</p>
                            <button type="button" onclick="openInboundFullscreenCamera('seal')"
                                    class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-[11px] font-bold shadow-xs">
                                <i class="ph-bold ph-camera"></i>
                                Buka Kamera (Semua Titik)
                            </button>
                        </div>

                        <input type="file" id="inbound-file-seal_photo" name="seal_photo" accept="image/*" class="hidden" onchange="handleInboundCardFileChange('seal', this)">
                        <input type="file" id="inbound-file-surat_jalan_photo" name="surat_jalan_photo" accept="image/*" class="hidden" onchange="handleInboundCardFileChange('surat_jalan', this)">
                        <input type="file" id="inbound-file-truck_body_photo" name="truck_body_photo" accept="image/*" class="hidden" onchange="handleInboundCardFileChange('truck_body', this)">

                        @php
                            $inboundSlots = [
                                ['key' => 'seal', 'input' => 'seal_photo', 'no' => '1', 'title' => 'Foto Segel Truk', 'desc' => 'Foto jelas segel/gembok truk sebelum dibuka'],
                                ['key' => 'surat_jalan', 'input' => 'surat_jalan_photo', 'no' => '2', 'title' => 'Foto Surat Jalan', 'desc' => 'Foto lengkap dokumen surat jalan & stempel'],
                                ['key' => 'truck_body', 'input' => 'truck_body_photo', 'no' => '3', 'title' => 'Foto Body Truk (Segel Bea Cukai)', 'desc' => 'Foto body truk & segel bea cukai belum disobek'],
                            ];
                        @endphp

                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                            @foreach($inboundSlots as $slot)
                                <div class="rounded-2xl border border-slate-200 bg-slate-50/70 overflow-hidden flex flex-col">
                                    <div class="relative h-40 sm:h-44 bg-slate-200 flex items-center justify-center overflow-hidden">
                                        <template x-if="uPreviews['{{ $slot['key'] }}']">
                                            <img :src="uPreviews['{{ $slot['key'] }}']"
                                                 @click="zoomUrl = uPreviews['{{ $slot['key'] }}']"
                                                 class="w-full h-full object-cover cursor-zoom-in hover:scale-105 transition-transform"
                                                 alt="{{ $slot['title'] }}" title="Klik untuk perbesar foto">
                                        </template>
                                        <template x-if="!uPreviews['{{ $slot['key'] }}']">
                                            <div class="text-center px-3">
                                                <i class="ph-bold ph-camera text-slate-400 text-3xl"></i>
                                                <p class="text-[10px] text-slate-400 mt-1">Belum ada foto</p>
                                            </div>
                                        </template>
                                        <span class="absolute top-2 left-2 px-1.5 py-0.5 rounded bg-spv-blue text-white text-[9px] font-bold shadow-xs">TITIK {{ $slot['no'] }}</span>
                                        <span class="absolute top-2 right-2 text-[9px] font-bold px-1.5 py-0.5 rounded shadow-xs"
                                              :class="uPreviews['{{ $slot['key'] }}'] ? 'bg-emerald-600 text-white' : 'bg-amber-500 text-white'"
                                              x-text="uPreviews['{{ $slot['key'] }}'] ? 'SUDAH DIAMBIL' : 'WAJIB'"></span>
                                    </div>
                                    <div class="p-2.5 flex-1 flex flex-col justify-between gap-2">
                                        <div>
                                            <p class="font-bold text-slate-800 text-xs leading-snug">{{ $slot['title'] }}</p>
                                            <p class="text-[10px] text-slate-500 mt-0.5">{{ $slot['desc'] }}</p>
                                        </div>
                                        <div class="grid grid-cols-2 gap-1.5 pt-1">
                                            <button type="button" onclick="openInboundFullscreenCamera('{{ $slot['key'] }}')"
                                                    class="px-2 py-1.5 rounded-lg bg-spv-blue hover:bg-blue-700 text-white text-[10px] font-bold inline-flex items-center justify-center gap-1">
                                                <i class="ph-bold ph-camera"></i> Kamera
                                            </button>
                                            <label for="inbound-file-{{ $slot['input'] }}"
                                                   class="px-2 py-1.5 rounded-lg bg-white hover:bg-slate-100 text-slate-600 border border-slate-200 text-[10px] font-semibold text-center cursor-pointer">
                                                Galeri
                                            </label>
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                            <template x-for="(ep, epIdx) in uExtraPoints" :key="ep.id">
                                <div class="rounded-2xl border border-teal-200 bg-teal-50/30 overflow-hidden flex flex-col">
                                    <input type="file" :id="'inbound-extra-file-' + ep.id" :name="'extra_photos[' + ep.id + ']'" accept="image/*" class="hidden"
                                           @change="handleInboundCardFileChange('extra_' + ep.id, $event.target)">
                                    <div class="relative h-40 sm:h-44 bg-slate-200 flex items-center justify-center overflow-hidden">
                                        <template x-if="uPreviews['extra_' + ep.id]">
                                            <img :src="uPreviews['extra_' + ep.id]"
                                                 @click="zoomUrl = uPreviews['extra_' + ep.id]"
                                                 class="w-full h-full object-cover cursor-zoom-in hover:scale-105 transition-transform"
                                                 :alt="ep.nama_titik">
                                        </template>
                                        <template x-if="!uPreviews['extra_' + ep.id]">
                                            <div class="text-center px-3">
                                                <i class="ph-bold ph-camera text-slate-400 text-3xl"></i>
                                                <p class="text-[10px] text-slate-400 mt-1">Belum ada foto</p>
                                            </div>
                                        </template>
                                        <span class="absolute top-2 left-2 px-1.5 py-0.5 rounded bg-teal-600 text-white text-[9px] font-bold shadow-xs" x-text="'TITIK ' + (epIdx + 4)"></span>
                                        <span class="absolute top-2 right-2 text-[9px] font-bold px-1.5 py-0.5 rounded shadow-xs"
                                              :class="uPreviews['extra_' + ep.id] ? 'bg-emerald-600 text-white' : (ep.wajib ? 'bg-amber-500 text-white' : 'bg-slate-500 text-white')"
                                              x-text="uPreviews['extra_' + ep.id] ? 'SUDAH DIAMBIL' : (ep.wajib ? 'WAJIB' : 'OPSIONAL')"></span>
                                    </div>
                                    <div class="p-2.5 flex-1 flex flex-col justify-between gap-2">
                                        <div>
                                            <p class="font-bold text-slate-800 text-xs leading-snug" x-text="ep.nama_titik"></p>
                                            <p class="text-[10px] text-slate-500 mt-0.5" x-text="ep.deskripsi"></p>
                                        </div>
                                        <label :for="'inbound-extra-file-' + ep.id"
                                               class="w-full px-2 py-1.5 rounded-lg bg-teal-600 hover:bg-teal-700 text-white text-[10px] font-bold text-center cursor-pointer inline-flex items-center justify-center gap-1">
                                            <i class="ph-bold ph-camera"></i> Ambil / Pilih Foto
                                        </label>
                                    </div>
                                </div>
                            </template>
                        </div>
                    </div>
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-600 mb-1">Catatan</label>
                        <textarea name="notes" x-model="uNotes" rows="2" class="w-full px-3 py-2 rounded-xl border border-slate-200 uppercase"></textarea>
                    </div>
                    <div class="flex justify-end gap-2 pt-2 border-t border-slate-100">
                        <button type="button" @click="unloadingModal = false" class="px-4 py-2 rounded-xl border border-slate-200 font-semibold">Batal</button>
                        <button type="submit" class="px-4 py-2 rounded-xl bg-spv-blue hover:bg-blue-700 text-white font-bold">Simpan &amp; Kirim ke BondedZone</button>
                    </div>
                </form>
            </div>
        </div>

        {{-- Modal Review BondedZone --}}
        <div x-show="bondedModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4">
            <div @click.away="bondedModal = false" class="bg-white rounded-2xl shadow-2xl w-full max-w-2xl overflow-hidden">
                <div class="px-5 py-4 bg-purple-700 text-white flex items-center justify-between">
                    <h3 class="text-sm font-bold">Approval BondedZone (Inbound)</h3>
                    <button type="button" @click="bondedModal = false" class="text-white/80 hover:text-white"><i class="ph-bold ph-x text-lg"></i></button>
                </div>
                <form method="POST" :action="bondedUrl" class="p-5 space-y-4 text-xs max-h-[85vh] overflow-y-auto">
                    @csrf
                    <div class="bg-slate-50 border border-slate-200 rounded-xl p-3 grid grid-cols-2 sm:grid-cols-4 gap-2">
                        <div><span class="text-[10px] text-slate-400">Nopol / Barang</span><p class="font-bold text-slate-800" x-text="bPlate + ' (' + bGoods + ')'"></p></div>
                        <div><span class="text-[10px] text-slate-400">No. PO</span><p class="font-mono font-bold text-slate-800" x-text="bPo"></p></div>
                        <div><span class="text-[10px] text-slate-400">No. Surat Jalan</span><p class="font-mono font-bold text-slate-800" x-text="bSj"></p></div>
                        <div><span class="text-[10px] text-slate-400">Quantity</span><p class="font-bold text-slate-800" x-text="bQty"></p></div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        <template x-if="bSealUrl">
                            <a :href="bSealUrl" target="_blank" class="block border border-slate-200 rounded-xl overflow-hidden hover:ring-2 hover:ring-purple-400">
                                <img :src="bSealUrl" class="w-full h-32 object-cover" alt="Foto Segel">
                                <p class="px-2 py-1 text-[10px] font-bold text-center bg-slate-50">Foto Segel Truk</p>
                            </a>
                        </template>
                        <template x-if="bSjUrl">
                            <a :href="bSjUrl" target="_blank" class="block border border-slate-200 rounded-xl overflow-hidden hover:ring-2 hover:ring-purple-400">
                                <img :src="bSjUrl" class="w-full h-32 object-cover" alt="Foto Surat Jalan">
                                <p class="px-2 py-1 text-[10px] font-bold text-center bg-slate-50">Foto Surat Jalan</p>
                            </a>
                        </template>
                        <template x-if="bBodyUrl">
                            <a :href="bBodyUrl" target="_blank" class="block border border-slate-200 rounded-xl overflow-hidden hover:ring-2 hover:ring-purple-400">
                                <img :src="bBodyUrl" class="w-full h-32 object-cover" alt="Foto Body Truk">
                                <p class="px-2 py-1 text-[10px] font-bold text-center bg-slate-50">Foto Body (Segel BC)</p>
                            </a>
                        </template>
                        <template x-for="(bep, bIdx) in bExtraPhotos" :key="bIdx">
                            <a :href="bep.url" target="_blank" class="block border border-teal-200 rounded-xl overflow-hidden hover:ring-2 hover:ring-purple-400">
                                <img :src="bep.url" class="w-full h-32 object-cover" :alt="bep.name">
                                <p class="px-2 py-1 text-[10px] font-bold text-center bg-teal-50 text-teal-800" x-text="bep.name"></p>
                            </a>
                        </template>
                    </div>

                    <div>
                        <label class="block text-[11px] font-semibold text-slate-600 mb-2">Keputusan BondedZone <span class="text-red-500">*</span></label>
                        <div class="grid grid-cols-3 gap-2">
                            <label class="cursor-pointer border rounded-xl p-2.5 flex items-center gap-2 font-bold"
                                   :class="bStatus === 'approved' ? 'bg-emerald-50 border-emerald-500 text-emerald-800' : 'border-slate-200 text-slate-600'">
                                <input type="radio" name="bonded_status" value="approved" x-model="bStatus">
                                <span>Approve (Hijau)</span>
                            </label>
                            <label class="cursor-pointer border rounded-xl p-2.5 flex items-center gap-2 font-bold"
                                   :class="bStatus === 'pending' ? 'bg-red-50 border-red-500 text-red-800' : 'border-slate-200 text-slate-600'">
                                <input type="radio" name="bonded_status" value="pending" x-model="bStatus">
                                <span>Pending (Merah)</span>
                            </label>
                            <label class="cursor-pointer border rounded-xl p-2.5 flex items-center gap-2 font-bold"
                                   :class="bStatus === 'rejected' ? 'bg-slate-900 border-slate-900 text-white' : 'border-slate-200 text-slate-600'">
                                <input type="radio" name="bonded_status" value="rejected" x-model="bStatus">
                                <span>Reject (Hitam)</span>
                            </label>
                        </div>
                    </div>

                    <div x-show="bStatus === 'pending' || bStatus === 'rejected'">
                        <label class="block text-[11px] font-semibold text-slate-600 mb-1">Alasan (Wajib untuk Pending / Reject) <span class="text-red-500">*</span></label>
                        <textarea name="bonded_reason" x-model="bReason" :required="bStatus === 'pending' || bStatus === 'rejected'" rows="2"
                                  placeholder="Jelaskan alasan pending atau reject..."
                                  class="w-full px-3 py-2 rounded-xl border border-slate-200 uppercase"></textarea>
                    </div>

                    <div class="flex justify-end gap-2 pt-2 border-t border-slate-100">
                        <button type="button" @click="bondedModal = false" class="px-4 py-2 rounded-xl border border-slate-200 font-semibold">Batal</button>
                        <button type="submit" class="px-4 py-2 rounded-xl bg-purple-700 hover:bg-purple-800 text-white font-bold">Simpan Keputusan</button>
                    </div>
                </form>
            </div>
        </div>

        {{-- Lightbox Zoom Foto (Teleport ke body agar tidak terpotong sidebar) --}}
        <template x-teleport="body">
            <div x-show="zoomUrl" x-cloak @click="zoomUrl = ''" class="fixed inset-0 z-[99999] flex items-center justify-center bg-black/85 p-4 cursor-zoom-out">
                <button type="button" @click="zoomUrl = ''" class="absolute top-4 right-4 w-10 h-10 rounded-full bg-white/15 hover:bg-white/25 text-white flex items-center justify-center">
                    <i class="ph-bold ph-x text-xl"></i>
                </button>
                <img :src="zoomUrl" class="max-w-full max-h-[90vh] rounded-xl shadow-2xl object-contain" alt="Preview Besar">
            </div>
        </template>
    </div>

    {{-- MODAL KAMERA FULLSCREEN INBOUND (UI/UX IDENTIK DENGAN FOTO STAGING) --}}
    <div id="inbound-fullscreen-camera-modal" class="sop-cam-modal is-portrait" style="display: none;">
        <div class="sop-cam-container">
            <div class="sop-cam-header">
                <div class="sop-cam-header-top">
                    <div class="sop-cam-point-meta">
                        <span class="sop-cam-badge" id="inb-cam-badge">TITIK 1</span>
                        <span class="sop-cam-badge-tag">WAJIB</span>
                    </div>
                    <div class="sop-cam-top-actions">
                        <button type="button" class="sop-cam-ctrl-btn" onclick="switchInboundCameraFacing()" title="Balik Kamera Depan/Belakang">
                            <i class="ph-bold ph-camera-rotate"></i>
                        </button>
                        <button type="button" class="sop-cam-ctrl-btn" onclick="toggleInboundCameraTorch()" id="inb-cam-btn-torch" title="Lampu Kilat / Flash">
                            <i class="ph-bold ph-flashlight"></i>
                        </button>
                        <button type="button" class="sop-cam-ctrl-btn sop-cam-ctrl-close" onclick="closeInboundFullscreenCamera()" title="Tutup Kamera">
                            <i class="ph-bold ph-x"></i>
                        </button>
                    </div>
                </div>
                <div class="sop-cam-title-box">
                    <h2 class="sop-cam-title" id="inb-cam-title">1. FOTO SEGEL TRUK</h2>
                </div>
                <div class="sop-cam-divider"></div>
                <div class="sop-cam-desc-box">
                    <p class="sop-cam-desc" id="inb-cam-desc">Foto jelas segel/gembok truk sebelum dibuka</p>
                    <span class="sop-cam-status-pill" id="inb-cam-status-pill">
                        <i class="ph-bold ph-clock"></i> Belum diambil
                    </span>
                </div>
            </div>

            <div class="sop-cam-viewfinder">
                <video id="inb-cam-video" playsinline autoplay muted></video>
                <canvas id="inb-cam-canvas" style="display: none;"></canvas>
                <div id="inb-cam-flash" class="sop-cam-flash"></div>
                <div class="sop-cam-reticle">
                    <div class="reticle-corner tl"></div>
                    <div class="reticle-corner tr"></div>
                    <div class="reticle-corner bl"></div>
                    <div class="reticle-corner br"></div>
                </div>
                <div id="inb-cam-error-box" class="sop-cam-error-overlay" style="display: none;">
                    <div class="sop-cam-error-card">
                        <i class="ph-bold ph-camera-slash" style="font-size: 38px; color: #f87171;"></i>
                        <h4 style="margin: 8px 0 4px; font-size: 14px; font-weight: 800; color: white;">Tidak Dapat Membuka Kamera</h4>
                        <p id="inb-cam-error-msg" style="margin: 0 0 14px; font-size: 11px; color: #cbd5e1; line-height: 1.4;">
                            Pastikan izin kamera aktif pada browser atau pilih foto dari galeri.
                        </p>
                        <div style="display: flex; gap: 8px; justify-content: center; flex-wrap: wrap;">
                            <button type="button" onclick="startInboundCameraStream()" class="sop-cam-fallback-btn primary">
                                <i class="ph-bold ph-arrows-clockwise"></i> Coba Lagi
                            </button>
                            <label class="sop-cam-fallback-btn secondary">
                                <input type="file" style="display: none;" accept="image/*" onchange="handleInboundCamFallbackFile(this)">
                                <i class="ph-bold ph-image"></i> Ambil / Pilih File
                            </label>
                        </div>
                    </div>
                </div>
            </div>

            <div class="sop-cam-dock">
                <div class="sop-cam-reel-container">
                    <div class="sop-cam-reel-header-hint">
                        <span><i class="ph-bold ph-hand-tap"></i> Ketuk kotak titik manapun (bebas urut)</span>
                        <span id="inb-cam-counter-label" style="font-weight: 700; color: #38bdf8;">0/3 Wajib</span>
                    </div>
                    <div class="sop-cam-reel-scroll" id="inb-cam-reel"></div>
                </div>
                <div class="sop-cam-shutter-bar">
                    <label class="sop-cam-sub-action" title="Pilih File dari Galeri">
                        <input type="file" id="inb-cam-direct-file" style="display: none;" accept="image/*" onchange="handleInboundCamFallbackFile(this)">
                        <div class="sop-cam-sub-icon"><i class="ph-bold ph-image"></i></div>
                        <span class="sop-cam-sub-label">Galeri</span>
                    </label>
                    <div class="sop-cam-shutter-btn-wrap">
                        <button type="button" class="sop-cam-shutter-btn" onclick="captureInboundPhoto()" title="Ambil Foto">
                            <div class="sop-cam-shutter-inner"></div>
                        </button>
                        <span class="sop-cam-shutter-hint">Ambil Foto</span>
                    </div>
                    <button type="button" class="sop-cam-sub-action" onclick="closeInboundFullscreenCamera()" title="Selesai & Keluar">
                        <div class="sop-cam-sub-icon" style="background: rgba(255,255,255,0.15);"><i class="ph-bold ph-check"></i></div>
                        <span class="sop-cam-sub-label">Selesai</span>
                    </button>
                </div>
            </div>
        </div>
    </div>

    <script>
        const inboundSlotsMeta = [
            { key: 'seal', inputId: 'inbound-file-seal_photo', no: 1, title: '1. FOTO SEGEL TRUK', short: 'Segel Truk', desc: 'Foto jelas segel/gembok truk sebelum dibuka' },
            { key: 'surat_jalan', inputId: 'inbound-file-surat_jalan_photo', no: 2, title: '2. FOTO SURAT JALAN', short: 'Surat Jalan', desc: 'Foto lengkap dokumen surat jalan & stempel' },
            { key: 'truck_body', inputId: 'inbound-file-truck_body_photo', no: 3, title: '3. FOTO BODY TRUK (SEGEL BC)', short: 'Body / BC', desc: 'Foto body truk & segel bea cukai belum disobek' },
        ];
        window.inboundCamPreviews = { seal: '', surat_jalan: '', truck_body: '' };
        let inbCamStream = null;
        let inbCamFacing = 'environment';
        let inbTorchActive = false;
        let inbCurrentSlot = 'seal';

        function updateInboundCamOrientation() {
            const modal = document.getElementById('inbound-fullscreen-camera-modal');
            if (!modal) return;
            const isLandscape = window.innerWidth > window.innerHeight && window.innerWidth >= 560;
            modal.classList.toggle('is-landscape', isLandscape);
            modal.classList.toggle('is-portrait', !isLandscape);
        }

        function renderInboundCamHeaderAndReel() {
            const slot = inboundSlotsMeta.find(s => s.key === inbCurrentSlot) || inboundSlotsMeta[0];
            document.getElementById('inb-cam-badge').textContent = 'TITIK ' + slot.no;
            document.getElementById('inb-cam-title').textContent = slot.title;
            document.getElementById('inb-cam-desc').textContent = slot.desc;

            const hasPhoto = Boolean(window.inboundCamPreviews[slot.key]);
            const pill = document.getElementById('inb-cam-status-pill');
            pill.className = 'sop-cam-status-pill ' + (hasPhoto ? 'is-done' : '');
            pill.innerHTML = hasPhoto
                ? '<i class="ph-bold ph-check-circle"></i> Sudah diambil'
                : '<i class="ph-bold ph-clock"></i> Belum diambil';

            const doneCount = inboundSlotsMeta.filter(s => Boolean(window.inboundCamPreviews[s.key])).length;
            document.getElementById('inb-cam-counter-label').textContent = doneCount + '/3 Wajib';

            const reel = document.getElementById('inb-cam-reel');
            reel.innerHTML = inboundSlotsMeta.map(s => {
                const active = s.key === inbCurrentSlot ? 'is-active' : '';
                const done = window.inboundCamPreviews[s.key] ? 'is-done' : '';
                const thumb = window.inboundCamPreviews[s.key]
                    ? `<img src="${window.inboundCamPreviews[s.key]}" alt="${s.short}">`
                    : `<i class="ph-bold ph-camera" style="color:#94a3b8;"></i>`;
                return `
                    <button type="button" class="sop-reel-card ${active} ${done}" onclick="selectInboundCamSlot('${s.key}')">
                        <div class="sop-reel-thumb">${thumb}<span class="sop-reel-num">${s.no}</span></div>
                        <span class="sop-reel-label">${s.short}</span>
                    </button>
                `;
            }).join('');
        }

        window.selectInboundCamSlot = function(slotKey) {
            inbCurrentSlot = slotKey;
            renderInboundCamHeaderAndReel();
        };

        window.openInboundFullscreenCamera = function(slotKey = 'seal') {
            window.inboundCameraOpen = true;
            inbCurrentSlot = slotKey;
            const modal = document.getElementById('inbound-fullscreen-camera-modal');
            if (!modal) return;
            if (modal.parentElement !== document.body) document.body.appendChild(modal);
            modal.style.display = 'block';
            document.body.style.overflow = 'hidden';
            updateInboundCamOrientation();
            window.addEventListener('resize', updateInboundCamOrientation);
            renderInboundCamHeaderAndReel();
            startInboundCameraStream();
        };

        window.startInboundCameraStream = async function() {
            stopInboundCameraStream();
            const video = document.getElementById('inb-cam-video');
            const errorBox = document.getElementById('inb-cam-error-box');
            if (errorBox) errorBox.style.display = 'none';
            if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
                document.getElementById('inb-cam-error-msg').textContent = 'Browser tidak mendukung kamera langsung. Gunakan tombol Ambil / Pilih File.';
                if (errorBox) errorBox.style.display = 'flex';
                return;
            }
            try {
                inbCamStream = await navigator.mediaDevices.getUserMedia({
                    video: { facingMode: { ideal: inbCamFacing }, width: { ideal: 1920 }, height: { ideal: 1080 } },
                    audio: false
                });
                video.srcObject = inbCamStream;
                await video.play();
            } catch (e) {
                try {
                    inbCamStream = await navigator.mediaDevices.getUserMedia({ video: true, audio: false });
                    video.srcObject = inbCamStream;
                    await video.play();
                } catch (err) {
                    document.getElementById('inb-cam-error-msg').textContent = 'Kamera tidak dapat diakses (' + (err.message || 'Izin ditolak') + ').';
                    if (errorBox) errorBox.style.display = 'flex';
                }
            }
        };

        function stopInboundCameraStream() {
            if (inbCamStream) {
                inbCamStream.getTracks().forEach(t => t.stop());
                inbCamStream = null;
            }
            const video = document.getElementById('inb-cam-video');
            if (video) video.srcObject = null;
        }

        window.switchInboundCameraFacing = function() {
            inbCamFacing = (inbCamFacing === 'environment') ? 'user' : 'environment';
            startInboundCameraStream();
        };

        window.toggleInboundCameraTorch = async function() {
            if (!inbCamStream) return;
            const track = inbCamStream.getVideoTracks()[0];
            if (!track || !track.getCapabilities) return;
            const caps = track.getCapabilities();
            if (!caps.torch) return;
            inbTorchActive = !inbTorchActive;
            try {
                await track.applyConstraints({ advanced: [{ torch: inbTorchActive }] });
                document.getElementById('inb-cam-btn-torch').classList.toggle('is-active', inbTorchActive);
            } catch (e) {}
        };

        function assignFileToInboundSlot(slotKey, file) {
            const slot = inboundSlotsMeta.find(s => s.key === slotKey);
            if (!slot) return;
            const input = document.getElementById(slot.inputId);
            if (input && typeof DataTransfer !== 'undefined') {
                const dt = new DataTransfer();
                dt.items.add(file);
                input.files = dt.files;
            }
            const url = URL.createObjectURL(file);
            window.inboundCamPreviews[slotKey] = url;
            window.dispatchEvent(new CustomEvent('inbound-preview-updated', { detail: { slot: slotKey, url } }));

            // Advance automatically to next untaken slot
            const nextEmpty = inboundSlotsMeta.find(s => !window.inboundCamPreviews[s.key]);
            if (nextEmpty) {
                inbCurrentSlot = nextEmpty.key;
            }
            renderInboundCamHeaderAndReel();
        }

        window.captureInboundPhoto = function() {
            const video = document.getElementById('inb-cam-video');
            const canvas = document.getElementById('inb-cam-canvas');
            const flash = document.getElementById('inb-cam-flash');
            if (!video || !video.videoWidth) {
                alert('Kamera belum siap.');
                return;
            }
            if (flash) {
                flash.classList.add('flash-active');
                setTimeout(() => flash.classList.remove('flash-active'), 120);
            }
            canvas.width = video.videoWidth;
            canvas.height = video.videoHeight;
            canvas.getContext('2d').drawImage(video, 0, 0, canvas.width, canvas.height);
            canvas.toBlob(blob => {
                if (!blob) return;
                const file = new File([blob], `inbound_${inbCurrentSlot}_${Date.now()}.jpg`, { type: 'image/jpeg' });
                assignFileToInboundSlot(inbCurrentSlot, file);
            }, 'image/jpeg', 0.9);
        };

        window.handleInboundCamFallbackFile = function(input) {
            if (input.files && input.files[0]) {
                assignFileToInboundSlot(inbCurrentSlot, input.files[0]);
                input.value = '';
            }
        };

        window.handleInboundCardFileChange = function(slotKey, input) {
            if (input.files && input.files[0]) {
                const url = URL.createObjectURL(input.files[0]);
                window.inboundCamPreviews[slotKey] = url;
                window.dispatchEvent(new CustomEvent('inbound-preview-updated', { detail: { slot: slotKey, url } }));
            }
        };

        window.closeInboundFullscreenCamera = function() {
            window.inboundCameraOpen = false;
            stopInboundCameraStream();
            const modal = document.getElementById('inbound-fullscreen-camera-modal');
            if (modal) modal.style.display = 'none';
            document.body.style.overflow = '';
            window.removeEventListener('resize', updateInboundCamOrientation);
        };

        // Live Search as-you-type (tanpa reload halaman & kursor tetap fokus)
        let inbSearchTimer = null;
        window.scheduleInboundLiveSearch = function(val) {
            const clearBtn = document.getElementById('inbound-search-clear');
            if (clearBtn) clearBtn.classList.toggle('hidden', val.trim() === '');
            clearTimeout(inbSearchTimer);
            inbSearchTimer = setTimeout(() => runInboundLiveSearch(val), 250);
        };

        window.clearInboundLiveSearch = function() {
            const input = document.getElementById('inbound-search-input');
            if (input) {
                input.value = '';
                input.focus();
            }
            scheduleInboundLiveSearch('');
        };

        async function runInboundLiveSearch(val) {
            const url = new URL('{{ route('inbound.index') }}', window.location.origin);
            url.searchParams.set('tab', '{{ $tab }}');
            if (val.trim() !== '') {
                url.searchParams.set('search', val.trim());
            }
            try {
                const res = await fetch(url.toString(), { headers: { 'X-Requested-With': 'XMLHttpRequest' } });
                if (!res.ok) return;
                const html = await res.text();
                const doc = new DOMParser().parseFromString(html, 'text/html');
                const newWrapper = doc.getElementById('inbound-table-wrapper');
                const curWrapper = document.getElementById('inbound-table-wrapper');
                if (newWrapper && curWrapper) {
                    curWrapper.innerHTML = newWrapper.innerHTML;
                    window.history.replaceState({}, '', url.toString());
                }
            } catch (e) {}
        }
    </script>
</x-layout>
