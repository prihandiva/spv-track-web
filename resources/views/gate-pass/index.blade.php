<x-layout :title="'Gate Pass & Otorisasi Surat Jalan'">
    <x-validation-errors />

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

    <!-- Info Alur Gate Pass & Pencabutan TTD -->
    <div class="bg-blue-50/70 border border-blue-200 rounded-2xl p-4 mb-6" x-data="{ openFlow: false }">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
            <div class="flex items-start sm:items-center gap-2.5">
                <i class="ph-fill ph-info text-spv-blue text-lg shrink-0 mt-0.5 sm:mt-0"></i>
                <p class="text-xs text-blue-950 font-semibold">
                    Panduan Alur Gate Pass &amp; Pencabutan Tanda Tangan (6 Tahap)
                </p>
            </div>
            <button type="button" @click="openFlow = !openFlow"
                    class="text-[11px] font-bold text-spv-blue hover:underline shrink-0 text-left sm:text-right cursor-pointer">
                <span x-text="openFlow ? 'Tutup Panduan' : 'Baca Panduan Lengkap'"></span>
            </button>
        </div>
        <div x-show="openFlow" x-cloak class="mt-3 pt-3 border-t border-blue-200/80 grid grid-cols-1 md:grid-cols-2 gap-4 text-xs text-blue-950">
            <div class="space-y-1.5">
                <p class="font-extrabold text-spv-blue">Urutan Proses Gate Pass:</p>
                <ol class="list-decimal pl-4 space-y-1 text-blue-900 leading-relaxed">
                    <li><strong>Operator Mengirim Data:</strong> Operator menyelesaikan pemeriksaan barang dan mengirim data pengiriman.</li>
                    <li><strong>Admin Membuat Gate Pass:</strong> Admin memilih pengiriman (bisa gabungan 1 truk) untuk dibuatkan Gate Pass beserta nomor serinya.</li>
                    <li><strong>Supervisor TTD (QR #1):</strong> Supervisor memeriksa isi Gate Pass dan menandatangani terlebih dahulu.</li>
                    <li><strong>Manager TTD (QR #2):</strong> Manager menandatangani sebagai persetujuan akhir.</li>
                    <li><strong>Security TTD (QR #3):</strong> Security memeriksa kendaraan di pos keluar lalu menandatangani sebelum dokumen PDF resmi dapat diunduh.</li>
                    <li><strong>Cabut TTD (Jika Batal/Salah):</strong> Jika terjadi kesalahan atau pembatalan, Admin dapat mencabut tanda tangan dengan mengisi alasan.</li>
                </ol>
                <p class="text-[11px] font-semibold text-spv-blue pt-1">
                    Catatan: Semua tahap approval (Supervisor, Manager, dan Security) menggunakan TTD digital dan masing-masing memiliki QR Code verifikasi sendiri, bukan hanya Manager.
                </p>
            </div>
            <div class="space-y-1.5">
                <p class="font-extrabold text-red-700">Apa Maksudnya "Cabut Tanda Tangan"?</p>
                <div class="p-3 rounded-xl bg-white/80 border border-blue-200/70 space-y-1.5 text-blue-900 leading-relaxed">
                    <p><strong>Barcode / Stamp tidak hilang:</strong> Pencabutan TTD <strong>tidak menghapus</strong> gambar stempel tanda tangan atau QR Code-nya. Keduanya tetap terlihat sebagai arsip agar dokumen cetak yang sudah beredar tetap bisa dilacak.</p>
                    <p><strong>Cara kerja proses cabut:</strong></p>
                    <ol class="list-decimal pl-4 space-y-1">
                        <li>Admin mengisi alasan pencabutan dan menekan <strong>Cabut Stamp Verifikasi</strong>.</li>
                        <li>Data &amp; gambar stamp sebelumnya tetap tersimpan (tidak hilang).</li>
                        <li>Saat QR Code pada dokumen di-scan, statusnya otomatis berubah menjadi <strong>DICABUT (Tidak Berlaku)</strong> beserta alasan dan waktunya, serta tercatat di <strong>Timeline Proses Gate Pass</strong>.</li>
                    </ol>
                </div>
            </div>
        </div>
    </div>

    @if(!empty($queueMode))
        @php
            $queueTheme = match ($queueMode) {
                'supervisor' => [
                    'box' => 'bg-blue-50 border-blue-200 text-blue-900',
                    'icon' => 'bg-blue-600',
                    'title' => 'Antrian Tanda Tangan Supervisor',
                    'desc' => 'Hanya menampilkan Gate Pass yang sudah dibuat Draft oleh Admin dan siap ditandatangani Supervisor.',
                ],
                'manager' => [
                    'box' => 'bg-purple-50 border-purple-200 text-purple-900',
                    'icon' => 'bg-purple-600',
                    'title' => 'Antrian Tanda Tangan Manager',
                    'desc' => 'Hanya menampilkan Gate Pass yang sudah ditandatangani Supervisor dan siap ditandatangani Manager.',
                ],
                default => [
                    'box' => 'bg-emerald-50 border-emerald-200 text-emerald-900',
                    'icon' => 'bg-emerald-600',
                    'title' => 'Antrian Tanda Tangan Security',
                    'desc' => 'Hanya menampilkan Gate Pass yang sudah ditandatangani Supervisor & Manager dan siap diperiksa Security.',
                ],
            };
        @endphp
        <div class="mb-6 p-4 rounded-2xl border {{ $queueTheme['box'] }} flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl flex items-center justify-center shrink-0 text-white {{ $queueTheme['icon'] }}">
                    <i class="ph-fill ph-signature text-xl"></i>
                </div>
                <div>
                    <p class="text-xs font-extrabold uppercase tracking-wider">{{ $queueTheme['title'] }}</p>
                    <p class="text-xs mt-0.5">{{ $queueTheme['desc'] }}</p>
                </div>
            </div>
            <div class="flex items-center gap-2 shrink-0">
                <div class="px-4 py-2 rounded-xl bg-white/80 border border-white text-right">
                    <p class="text-[10px] font-bold uppercase tracking-wider opacity-70">Belum Di-TTD</p>
                    <p class="text-xl font-black font-mono">{{ $pendingCount }}</p>
                </div>
                <div class="px-4 py-2 rounded-xl bg-white/80 border border-white text-right">
                    <p class="text-[10px] font-bold uppercase tracking-wider opacity-70">Sudah Di-TTD</p>
                    <p class="text-xl font-black font-mono text-emerald-700">{{ $approvedCount }}</p>
                </div>
            </div>
        </div>
    @else
        <!-- Summary KPI Cards -->
        @php
            $approvedPct = $totalSubmitted > 0 ? round(($approvedCount / $totalSubmitted) * 100) : 0;
            $readyPct = $totalSubmitted > 0 ? round((($securityCheckedCount ?? 0) / $totalSubmitted) * 100) : 0;
            $pendingPct = $totalSubmitted > 0 ? round(($pendingCount / $totalSubmitted) * 100) : 0;
        @endphp
        <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4 mb-6">
            <!-- Total Submitted -->
            <a href="{{ route('gate-pass.index', array_filter(['commodity' => $commodityFilter !== 'all' ? $commodityFilter : null, 'date_filter' => ($dateFilter ?? 'all') !== 'all' ? $dateFilter : null, 'search' => $search ?: null])) }}"
               class="group relative overflow-hidden bg-white p-4 sm:p-5 rounded-2xl border {{ $statusFilter === 'all' ? 'border-spv-blue ring-2 ring-spv-blue/15' : 'border-gray-100 hover:border-blue-200' }} shadow-[0_2px_10px_rgba(15,23,42,0.04)] hover:shadow-md transition-all">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <p class="text-[11px] font-bold text-gray-400 uppercase tracking-wider">Total Submitted</p>
                        <p class="text-3xl font-black font-mono text-gray-900 mt-1.5 leading-none">{{ $totalSubmitted }}</p>
                    </div>
                    <div class="w-10 h-10 rounded-xl bg-blue-50 text-spv-blue border border-blue-100 flex items-center justify-center shrink-0 group-hover:scale-105 transition-transform">
                        <i class="ph-fill ph-package text-xl"></i>
                    </div>
                </div>
                <div class="mt-3 pt-2.5 border-t border-gray-100 flex items-center justify-between text-[11px]">
                    <span class="text-gray-500 font-medium">Semua shipment siap proses</span>
                    <span class="font-bold text-spv-blue">Lihat &rarr;</span>
                </div>
            </a>

            <!-- Menunggu Proses / TTD -->
            <a href="{{ route('gate-pass.index', array_filter(['status' => 'pending', 'commodity' => $commodityFilter !== 'all' ? $commodityFilter : null, 'date_filter' => ($dateFilter ?? 'all') !== 'all' ? $dateFilter : null, 'search' => $search ?: null])) }}"
               class="group relative overflow-hidden bg-white p-4 sm:p-5 rounded-2xl border {{ $statusFilter === 'pending' ? 'border-amber-500 ring-2 ring-amber-500/15' : 'border-gray-100 hover:border-amber-200' }} shadow-[0_2px_10px_rgba(15,23,42,0.04)] hover:shadow-md transition-all">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <p class="text-[11px] font-bold text-gray-400 uppercase tracking-wider">Proses &amp; Menunggu TTD</p>
                        <div class="flex items-baseline gap-2 mt-1.5">
                            <p class="text-3xl font-black font-mono text-amber-600 leading-none">{{ $pendingCount }}</p>
                            <span class="text-[11px] font-mono font-bold px-1.5 py-0.5 rounded-md bg-amber-50 text-amber-700">{{ $pendingPct }}%</span>
                        </div>
                    </div>
                    <div class="w-10 h-10 rounded-xl bg-amber-50 text-amber-600 border border-amber-100 flex items-center justify-center shrink-0 group-hover:scale-105 transition-transform">
                        <i class="ph-fill ph-clock-countdown text-xl"></i>
                    </div>
                </div>
                <div class="mt-3">
                    <div class="w-full h-1.5 bg-amber-100 rounded-full overflow-hidden">
                        <div class="h-full bg-amber-500 rounded-full" style="width: {{ $pendingPct }}%"></div>
                    </div>
                    <p class="text-[11px] text-gray-500 mt-1.5">Draft GP / TTD Supervisor / TTD Manager</p>
                </div>
            </a>

            <!-- TTD Manager -->
            <a href="{{ route('gate-pass.index', array_filter(['status' => 'approved', 'commodity' => $commodityFilter !== 'all' ? $commodityFilter : null, 'date_filter' => ($dateFilter ?? 'all') !== 'all' ? $dateFilter : null, 'search' => $search ?: null])) }}"
               class="group relative overflow-hidden bg-white p-4 sm:p-5 rounded-2xl border {{ $statusFilter === 'approved' ? 'border-purple-500 ring-2 ring-purple-500/15' : 'border-gray-100 hover:border-purple-200' }} shadow-[0_2px_10px_rgba(15,23,42,0.04)] hover:shadow-md transition-all">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <p class="text-[11px] font-bold text-gray-400 uppercase tracking-wider">TTD Manager</p>
                        <div class="flex items-baseline gap-2 mt-1.5">
                            <p class="text-3xl font-black font-mono text-purple-700 leading-none">{{ $approvedCount }}</p>
                            <span class="text-[11px] font-mono font-bold px-1.5 py-0.5 rounded-md bg-purple-50 text-purple-700">{{ $approvedPct }}%</span>
                        </div>
                    </div>
                    <div class="w-10 h-10 rounded-xl bg-purple-50 text-purple-600 border border-purple-100 flex items-center justify-center shrink-0 group-hover:scale-105 transition-transform">
                        <i class="ph-fill ph-seal-check text-xl"></i>
                    </div>
                </div>
                <div class="mt-3">
                    <div class="w-full h-1.5 bg-purple-100 rounded-full overflow-hidden">
                        <div class="h-full bg-purple-600 rounded-full" style="width: {{ $approvedPct }}%"></div>
                    </div>
                    <p class="text-[11px] text-gray-500 mt-1.5">Sudah TTD Manager (termasuk TTD Security)</p>
                </div>
            </a>

            <!-- TTD Security -->
            <div class="relative overflow-hidden bg-white p-4 sm:p-5 rounded-2xl border border-gray-100 shadow-[0_2px_10px_rgba(15,23,42,0.04)]">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <p class="text-[11px] font-bold text-gray-400 uppercase tracking-wider">TTD Security</p>
                        <div class="flex items-baseline gap-2 mt-1.5">
                            <p class="text-3xl font-black font-mono text-emerald-600 leading-none">{{ $securityCheckedCount ?? 0 }}</p>
                            <span class="text-[11px] font-mono font-bold px-1.5 py-0.5 rounded-md bg-emerald-50 text-emerald-700">{{ $readyPct }}%</span>
                        </div>
                    </div>
                    <div class="w-10 h-10 rounded-xl bg-emerald-50 text-emerald-600 border border-emerald-100 flex items-center justify-center shrink-0">
                        <i class="ph-fill ph-shield-check text-xl"></i>
                    </div>
                </div>
                <div class="mt-3">
                    <div class="w-full h-1.5 bg-emerald-100 rounded-full overflow-hidden">
                        <div class="h-full bg-emerald-600 rounded-full" style="width: {{ $readyPct }}%"></div>
                    </div>
                    <p class="text-[11px] text-gray-500 mt-1.5">Lengkap 3 TTD &amp; PDF resmi siap cetak</p>
                </div>
            </div>
        </div>
    @endif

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
            @if(empty($queueMode))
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
            @else
                <div class="flex items-center gap-2">
                    <span class="w-2.5 h-2.5 rounded-full bg-amber-500 animate-pulse"></span>
                    <span class="text-xs font-extrabold text-gray-800">
                        Belum Di-TTD / Menunggu TTD Anda ({{ $pendingCount }})
                    </span>
                </div>
            @endif

            <div class="flex flex-col sm:flex-row flex-wrap items-stretch sm:items-center gap-2">
                <select name="date_filter" onchange="this.form.submit()" class="px-3 py-2 bg-gray-50 border border-gray-200 rounded-xl text-xs font-semibold text-gray-700">
                    <option value="all" {{ ($dateFilter ?? 'all') === 'all' ? 'selected' : '' }}>Semua Tanggal</option>
                    <option value="today" {{ ($dateFilter ?? 'all') === 'today' ? 'selected' : '' }}>Hari Ini</option>
                </select>
                <select name="sort" onchange="this.form.submit()" class="px-3 py-2 bg-gray-50 border border-gray-200 rounded-xl text-xs font-semibold text-gray-700">
                    <option value="newest" {{ ($sort ?? 'newest') === 'newest' ? 'selected' : '' }}>Urut: Terbaru</option>
                    <option value="oldest" {{ ($sort ?? 'newest') === 'oldest' ? 'selected' : '' }}>Urut: Terlama</option>
                </select>
                <select name="commodity" onchange="this.form.submit()" class="px-3 py-2 bg-gray-50 border border-gray-200 rounded-xl text-xs font-semibold text-gray-700">
                    <option value="all" {{ $commodityFilter === 'all' ? 'selected' : '' }}>Semua Komoditas</option>
                    <option value="fiber" {{ $commodityFilter === 'fiber' ? 'selected' : '' }}>Fiber</option>
                    <option value="sodium" {{ $commodityFilter === 'sodium' ? 'selected' : '' }}>Sodium</option>
                    <option value="yarn" {{ $commodityFilter === 'yarn' ? 'selected' : '' }}>Yarn</option>
                    <option value="sliver" {{ $commodityFilter === 'sliver' ? 'selected' : '' }}>Sliver</option>
                </select>
                <input type="hidden" name="status" value="{{ $statusFilter }}">
                <div class="relative w-full sm:w-72" x-data="{ q: @js($search) }">
                    <i class="ph-bold ph-magnifying-glass absolute left-3 top-1/2 -translate-y-1/2 text-gray-400"></i>
                    <input type="text"
                           name="search"
                           x-model="q"
                           @input.debounce.450ms="$el.form.submit()"
                           @if(request()->has('search'))
                           x-init="$nextTick(() => { $el.focus(); const len = $el.value.length; $el.setSelectionRange(len, len); })"
                           @endif
                           placeholder="Ketik No. Plat, SJ, Container, GP..."
                           class="w-full pl-9 pr-8 py-2 bg-gray-50 border border-gray-200 rounded-xl text-xs focus:ring-2 focus:ring-spv-blue outline-none">
                    <button type="button"
                            x-show="q !== ''"
                            x-cloak
                            @click="q = ''; $nextTick(() => $el.closest('form').submit())"
                            class="absolute right-2.5 top-1/2 -translate-y-1/2 text-gray-400 hover:text-gray-600 cursor-pointer"
                            title="Bersihkan pencarian">
                        <i class="ph-bold ph-x text-xs"></i>
                    </button>
                </div>
            </div>
        </form>

        @include('gate-pass.partials.shipment-table', [
            'items' => $shipments,
            'emptyMessage' => !empty($queueMode)
                ? 'Tidak ada Gate Pass yang menunggu tanda tangan Anda saat ini.'
                : 'Tidak ada shipment berstatus Submitted yang sesuai filter saat ini.',
        ])
    </div>

    @if(!empty($queueMode) && isset($signedShipments))
        <!-- Card 2: Sudah Di-TTD (Riwayat) -->
        <div class="mt-6 bg-white rounded-2xl shadow-[0_1px_6px_rgba(40,84,145,0.05)] border border-emerald-200 overflow-hidden">
            <div class="p-4 sm:p-5 bg-emerald-50/70 border-b border-emerald-100 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                <div class="flex items-center gap-2.5">
                    <span class="w-8 h-8 rounded-xl bg-emerald-600 text-white flex items-center justify-center shrink-0">
                        <i class="ph-fill ph-check-circle text-lg"></i>
                    </span>
                    <div>
                        <h2 class="text-xs sm:text-sm font-extrabold text-emerald-950">
                            Sudah Di-TTD Oleh Anda ({{ $approvedCount }})
                        </h2>
                        <p class="text-[11px] text-emerald-800">
                            Riwayat Gate Pass yang sudah melewati tahap tanda tangan Anda (mengikuti filter &amp; pencarian di atas).
                        </p>
                    </div>
                </div>
            </div>

            @include('gate-pass.partials.shipment-table', [
                'items' => $signedShipments,
                'emptyMessage' => 'Belum ada Gate Pass yang sudah Anda tandatangani.',
            ])
        </div>
    @endif

</x-layout>
