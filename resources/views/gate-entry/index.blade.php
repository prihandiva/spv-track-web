<x-layout title="Gate Entry (Pos Security)" header="Gate Entry — In / Out Kendaraan">
    <div x-data="gateEntryPage()" x-init="init()" class="space-y-5 animate-fade-in">

        {{-- Alert Flash Messages --}}
        @if(session('success'))
            <div class="flex items-center gap-3 px-4 py-3 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm shadow-sm">
                <i class="ph-fill ph-check-circle text-lg text-emerald-600 shrink-0"></i>
                <span class="font-medium">{{ session('success') }}</span>
            </div>
        @endif

        @if(session('error'))
            <div class="flex items-center gap-3 px-4 py-3 rounded-xl bg-red-50 border border-red-200 text-red-800 text-sm shadow-sm">
                <i class="ph-fill ph-warning-circle text-lg text-red-600 shrink-0"></i>
                <span class="font-medium">{{ session('error') }}</span>
            </div>
        @endif

        @if(session('banned_alert'))
            @php $b = session('banned_alert'); @endphp
            <div class="p-4 rounded-xl bg-red-600 text-white shadow-lg border border-red-700 flex items-start gap-3">
                <i class="ph-fill ph-prohibit text-2xl shrink-0 mt-0.5"></i>
                <div>
                    <p class="font-bold text-sm uppercase tracking-wide">CHECK-IN DITOLAK — TERDAFTAR DI LIST BANNED ENTRY</p>
                    <p class="text-xs text-red-100 mt-1">
                        Driver: <strong>{{ $b['driver_name'] }}</strong>
                        @if($b['driver_ktp']) | KTP: <strong>{{ $b['driver_ktp'] }}</strong> @endif
                        @if($b['plate_number']) | Nopol: <strong>{{ $b['plate_number'] }}</strong> @endif
                    </p>
                    <p class="text-xs bg-red-700/70 rounded-lg px-2.5 py-1.5 mt-2 font-medium">
                        Alasan: {{ $b['reason'] }}
                    </p>
                </div>
            </div>
        @endif

        @if($errors->any())
            <div class="p-4 rounded-xl bg-red-50 border border-red-200 text-red-800 text-xs space-y-1">
                <p class="font-bold flex items-center gap-1.5"><i class="ph-bold ph-warning"></i> Periksa kembali input Anda:</p>
                <ul class="list-disc pl-5 space-y-0.5">
                    @foreach($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @php $slaHours = \App\Models\GateEntry::slaHours(); @endphp
        @if(($stats['overdue_sla_count'] ?? 0) > 0)
            <div class="bg-rose-50 border border-rose-300 text-rose-800 px-4 py-3 rounded-xl text-xs font-semibold flex items-center gap-2.5 shadow-xs">
                <i class="ph-fill ph-warning-octagon text-lg text-rose-600 shrink-0 animate-pulse"></i>
                <span>
                    <strong>Peringatan SLA (&gt; {{ $slaHours }} Jam):</strong>
                    Ada <strong>{{ $stats['overdue_sla_count'] }}</strong> kendaraan aktif berada di dalam SPV lebih dari {{ $slaHours }} jam dan belum Check-Out.
                </span>
            </div>
        @endif

        {{-- KPI Cards --}}
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3.5">
            <div class="bg-white rounded-2xl p-4 border border-slate-200/80 shadow-sm flex items-center gap-3.5">
                <div class="w-11 h-11 rounded-xl bg-blue-50 text-spv-blue flex items-center justify-center shrink-0">
                    <i class="ph-fill ph-truck text-2xl"></i>
                </div>
                <div>
                    <p class="text-[11px] font-semibold text-slate-500 uppercase tracking-wider">Truk di Dalam SPV</p>
                    <p class="text-2xl font-bold text-slate-800 mt-0.5">{{ $stats['in_plant_total'] }}</p>
                    <p class="text-[10px] text-slate-400 mt-0.5">Sedang diproses: <strong class="text-slate-600">{{ $stats['in_process_count'] }}</strong></p>
                </div>
            </div>

            <div class="bg-white rounded-2xl p-4 border border-slate-200/80 shadow-sm flex items-center gap-3.5"
                 title="Kendaraan yang sudah Check-In di Pos Security dan belum diambil tim Gudang (atau kategori non-gudang)">
                <div class="w-11 h-11 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center shrink-0">
                    <i class="ph-fill ph-clock-countdown text-2xl"></i>
                </div>
                <div>
                    <p class="text-[11px] font-semibold text-slate-500 uppercase tracking-wider">Menunggu / Antre</p>
                    <p class="text-2xl font-bold text-slate-800 mt-0.5">{{ $stats['waiting_count'] }}</p>
                    <p class="text-[10px] text-amber-600/80 mt-0.5">Baru masuk / belum diproses</p>
                </div>
            </div>

            <div class="bg-white rounded-2xl p-4 border border-slate-200/80 shadow-sm flex items-center gap-3.5"
                 title="Outbound: Gate Pass sudah TTD Supervisor & Manager. Inbound: proses bongkar gudang selesai.">
                <div class="w-11 h-11 rounded-xl bg-emerald-50 text-spv-green flex items-center justify-center shrink-0">
                    <i class="ph-fill ph-check-square-offset text-2xl"></i>
                </div>
                <div>
                    <p class="text-[11px] font-semibold text-slate-500 uppercase tracking-wider">Siap Keluar</p>
                    <p class="text-2xl font-bold text-slate-800 mt-0.5">{{ $stats['ready_out_count'] }}</p>
                    <p class="text-[10px] text-emerald-600/80 mt-0.5">TTD Spv &amp; Mgr / Bongkar selesai</p>
                </div>
            </div>

            <div class="bg-white rounded-2xl p-4 border border-slate-200/80 shadow-sm flex items-center gap-3.5">
                <div class="w-11 h-11 rounded-xl bg-slate-100 text-slate-600 flex items-center justify-center shrink-0">
                    <i class="ph-fill ph-sign-out text-2xl"></i>
                </div>
                <div>
                    <p class="text-[11px] font-semibold text-slate-500 uppercase tracking-wider">Keluar Hari Ini</p>
                    <p class="text-2xl font-bold text-slate-800 mt-0.5">{{ $stats['checked_out_today'] }}</p>
                    <p class="text-[10px] text-slate-400 mt-0.5">Sudah Check-Out hari ini</p>
                </div>
            </div>
        </div>

        {{-- Action Bar + Tabs --}}
        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm p-4 space-y-4">
            <div class="flex flex-col xl:flex-row xl:items-center xl:justify-between gap-3">
                {{-- Tabs --}}
                <div class="flex items-center gap-1 bg-slate-100 p-1 rounded-xl w-fit max-w-full overflow-x-auto scrollbar-none">
                    <a href="{{ route('gate-entry.index', array_merge(request()->query(), ['tab' => 'active'])) }}"
                       class="px-3 py-1.5 rounded-lg text-xs font-semibold transition-all flex items-center gap-1.5 whitespace-nowrap {{ $tab === 'active' ? 'bg-white text-spv-blue shadow-sm' : 'text-slate-600 hover:text-slate-800' }}">
                        <i class="ph-bold ph-garage"></i>
                        Di Dalam SPV
                        <span class="px-1.5 py-0.5 rounded-full text-[10px] {{ $tab === 'active' ? 'bg-blue-50 text-spv-blue' : 'bg-slate-200 text-slate-600' }}">{{ $stats['in_plant_total'] }}</span>
                    </a>
                    <a href="{{ route('gate-entry.index', array_merge(request()->query(), ['tab' => 'history'])) }}"
                       class="px-3 py-1.5 rounded-lg text-xs font-semibold transition-all flex items-center gap-1.5 whitespace-nowrap {{ $tab === 'history' ? 'bg-white text-spv-blue shadow-sm' : 'text-slate-600 hover:text-slate-800' }}">
                        <i class="ph-bold ph-clock-counter-clockwise"></i>
                        Riwayat Keluar
                    </a>
                    <a href="{{ route('gate-entry.index', array_merge(request()->query(), ['tab' => 'all'])) }}"
                       class="px-3 py-1.5 rounded-lg text-xs font-semibold transition-all flex items-center gap-1.5 whitespace-nowrap {{ $tab === 'all' ? 'bg-white text-spv-blue shadow-sm' : 'text-slate-600 hover:text-slate-800' }}">
                        <i class="ph-bold ph-table"></i>
                        Semua Data
                    </a>
                    <a href="{{ route('gate-entry.index', ['tab' => 'banned']) }}"
                       class="px-3 py-1.5 rounded-lg text-xs font-semibold transition-all flex items-center gap-1.5 whitespace-nowrap {{ $tab === 'banned' ? 'bg-white text-red-600 shadow-sm' : 'text-slate-600 hover:text-red-600' }}">
                        <i class="ph-bold ph-prohibit"></i>
                        List Banned
                        @if($stats['banned_active_count'] > 0)
                            <span class="px-1.5 py-0.5 rounded-full text-[10px] bg-red-100 text-red-700">{{ $stats['banned_active_count'] }}</span>
                        @endif
                    </a>
                </div>

                {{-- Primary CTA --}}
                <div class="flex flex-wrap xl:flex-nowrap items-center gap-2 shrink-0">
                    @if(auth()->user()?->canManageGateEntry())
                        <button type="button" @click="openImportModal = true"
                                class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl bg-blue-50 hover:bg-blue-100 text-spv-blue border border-blue-200 text-xs font-semibold whitespace-nowrap transition-all">
                            <i class="ph-bold ph-upload-simple text-sm"></i>
                            Import
                        </button>
                    @endif
                    <a href="{{ route('gate-entry.export', array_merge($filters, ['year' => $selectedYear, 'month' => $tab === 'all' ? $selectedMonth : 'all'])) }}"
                       class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl bg-emerald-50 hover:bg-emerald-100 text-emerald-700 border border-emerald-200 text-xs font-semibold whitespace-nowrap transition-all">
                        <i class="ph-bold ph-microsoft-excel-logo text-sm"></i>
                        Excel
                    </a>
                    <a href="{{ route('gate-entry.export-pdf', array_merge($filters, ['year' => $selectedYear, 'month' => $tab === 'all' ? $selectedMonth : 'all'])) }}"
                       class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl bg-red-50 hover:bg-red-100 text-red-700 border border-red-200 text-xs font-semibold whitespace-nowrap transition-all">
                        <i class="ph-bold ph-file-pdf text-sm"></i>
                        PDF
                    </a>
                    @if(auth()->user()?->canManageGateEntry())
                        @if($tab === 'banned')
                            <button type="button" @click="openBannedModal = true"
                                    class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-red-600 hover:bg-red-700 text-white text-xs font-semibold shadow-sm whitespace-nowrap transition-all">
                                <i class="ph-bold ph-plus-circle text-sm"></i>
                                Tambah Banned
                            </button>
                        @else
                            <button type="button" @click="openCheckIn()"
                                    class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-spv-green hover:bg-emerald-700 text-white text-xs font-semibold shadow-sm whitespace-nowrap transition-all">
                                <i class="ph-bold ph-sign-in text-sm"></i>
                                Check-In Kendaraan
                            </button>
                        @endif
                    @endif
                </div>
            </div>

            {{-- Filter Bar (for active, history & all tabs) --}}
            @if($tab !== 'banned')
                <form method="GET" action="{{ route('gate-entry.index') }}" class="grid grid-cols-1 sm:grid-cols-2 {{ $tab === 'all' ? 'lg:grid-cols-7' : 'lg:grid-cols-5' }} gap-2.5 pt-2 border-t border-slate-100">
                    <input type="hidden" name="tab" value="{{ $tab }}">
                    <div class="lg:col-span-2 relative">
                        <i class="ph ph-magnifying-glass absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-sm"></i>
                        <input type="text" name="search" value="{{ $filters['search'] }}"
                               placeholder="Cari Nopol, Driver, KTP, Dokumen, Shipment Group..."
                               class="w-full pl-9 pr-3 py-2 text-xs rounded-xl border border-slate-200 focus:border-spv-blue focus:ring-2 focus:ring-spv-blue/20 uppercase">
                    </div>
                    @if($tab === 'all')
                        <select name="month" onchange="this.form.submit()"
                                class="px-3 py-2 text-xs rounded-xl border border-slate-200 focus:border-spv-blue focus:ring-2 focus:ring-spv-blue/20 bg-white font-semibold">
                            <option value="all" @selected($selectedMonth === 'all')>Semua Bulan (1 Tahun)</option>
                            @foreach(['1'=>'Januari','2'=>'Februari','3'=>'Maret','4'=>'April','5'=>'Mei','6'=>'Juni','7'=>'Juli','8'=>'Agustus','9'=>'September','10'=>'Oktober','11'=>'November','12'=>'Desember'] as $mNum => $mName)
                                <option value="{{ $mNum }}" @selected((string)$selectedMonth === (string)$mNum)>{{ $mName }}</option>
                            @endforeach
                        </select>
                        <select name="year" onchange="this.form.submit()"
                                class="px-3 py-2 text-xs rounded-xl border border-slate-200 focus:border-spv-blue focus:ring-2 focus:ring-spv-blue/20 bg-white font-semibold">
                            @foreach($availableYears as $yr)
                                <option value="{{ $yr }}" @selected((int)$selectedYear === (int)$yr)>Tahun {{ $yr }}</option>
                            @endforeach
                        </select>
                    @endif
                    <select name="user_category" onchange="this.form.submit()"
                            class="px-3 py-2 text-xs rounded-xl border border-slate-200 focus:border-spv-blue focus:ring-2 focus:ring-spv-blue/20 bg-white">
                        <option value="">Semua Kategori User</option>
                        @foreach($dropdowns['userCategories'] as $cat)
                            <option value="{{ $cat->name }}" @selected($filters['user_category'] === $cat->name)>{{ $cat->name }}</option>
                        @endforeach
                    </select>
                    <select name="purpose" onchange="this.form.submit()"
                            class="px-3 py-2 text-xs rounded-xl border border-slate-200 focus:border-spv-blue focus:ring-2 focus:ring-spv-blue/20 bg-white">
                        <option value="">Semua Tujuan</option>
                        <option value="MUAT" @selected($filters['purpose'] === 'MUAT')>MUAT (Outbound)</option>
                        <option value="BONGKAR" @selected($filters['purpose'] === 'BONGKAR')>BONGKAR (Inbound)</option>
                    </select>
                    <div class="flex items-center gap-2">
                        <select name="shift" onchange="this.form.submit()"
                                class="flex-1 px-3 py-2 text-xs rounded-xl border border-slate-200 focus:border-spv-blue focus:ring-2 focus:ring-spv-blue/20 bg-white">
                            <option value="">Semua Shift</option>
                            <option value="DAY" @selected($filters['shift'] === 'DAY')>DAY</option>
                            <option value="NIGHT" @selected($filters['shift'] === 'NIGHT')>NIGHT</option>
                        </select>
                        @if(array_filter($filters))
                            <a href="{{ route('gate-entry.index', ['tab' => $tab]) }}"
                               class="px-3 py-2 text-xs rounded-xl border border-slate-200 text-slate-600 hover:bg-slate-50" title="Reset Filter">
                                <i class="ph-bold ph-arrow-counter-clockwise"></i>
                            </a>
                        @endif
                    </div>
                </form>
            @endif
        </div>

        {{-- Main Table Content --}}
        @if($tab === 'banned')
            <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="bg-slate-50 border-b border-slate-200 text-[11px] font-bold uppercase tracking-wider text-slate-500">
                                <th class="px-4 py-3">Driver</th>
                                <th class="px-4 py-3">No. KTP</th>
                                <th class="px-4 py-3">No. Polisi</th>
                                <th class="px-4 py-3">Transporter</th>
                                <th class="px-4 py-3">Status Banned / Alasan</th>
                                <th class="px-4 py-3">Status</th>
                                @if(auth()->user()?->canManageGateEntry())
                                    <th class="px-4 py-3 text-right">Aksi</th>
                                @endif
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 text-xs">
                            @forelse($bannedEntries as $banned)
                                <tr class="hover:bg-slate-50/70">
                                    <td class="px-4 py-3 font-semibold text-slate-800">{{ $banned->driver_name }}</td>
                                    <td class="px-4 py-3 font-mono text-slate-600">{{ $banned->driver_ktp ?: '-' }}</td>
                                    <td class="px-4 py-3 font-mono font-semibold text-slate-700">{{ $banned->plate_number ?: '-' }}</td>
                                    <td class="px-4 py-3 text-slate-600">{{ $banned->transporter_name ?: '-' }}</td>
                                    <td class="px-4 py-3 text-red-700 font-medium max-w-xs">{{ $banned->reason }}</td>
                                    <td class="px-4 py-3">
                                        @if($banned->is_active)
                                            <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-semibold bg-red-50 text-red-700 border border-red-200">Aktif Diblokir</span>
                                        @else
                                            <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-semibold bg-slate-100 text-slate-600 border border-slate-200">Nonaktif</span>
                                        @endif
                                    </td>
                                    @if(auth()->user()?->canManageGateEntry())
                                        <td class="px-4 py-3 text-right">
                                            <form method="POST" action="{{ route('gate-entry.banned.toggle', $banned) }}" class="inline">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" class="px-2.5 py-1 rounded-lg text-[11px] font-semibold border border-slate-200 hover:bg-slate-100 text-slate-700">
                                                    {{ $banned->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                                </button>
                                            </form>
                                        </td>
                                    @endif
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="px-4 py-10 text-center text-slate-400">Belum ada data di List Banned Entry.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        @elseif($tab === 'all')
            <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
                <div class="px-4 py-2.5 bg-slate-50 border-b border-slate-200 flex items-center justify-between text-xs text-slate-600">
                    <div class="flex items-center gap-2">
                        <i class="ph-bold ph-table text-spv-blue"></i>
                        <span>Preview Data Lengkap (Urut No. Antri / Waktu Masuk) — Total: <strong class="text-slate-800">{{ $entries->total() }}</strong> baris</span>
                    </div>
                    <span class="text-[11px] text-slate-400">Geser ke kanan untuk melihat seluruh 24 kolom Excel</span>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-center border-collapse text-[11px] whitespace-nowrap">
                        <thead>
                            <tr class="font-bold text-slate-900 border-b border-slate-300">
                                <th rowspan="2" class="px-2.5 py-2 border-r border-slate-300" style="background:#F8CBAD;">No. Antri<br>Timbang</th>
                                <th colspan="3" class="px-2.5 py-1.5 border-r border-slate-300" style="background:#D9E1F2;">MASUK</th>
                                <th colspan="3" class="px-2.5 py-1.5 border-r border-slate-300" style="background:#C6E0B4;">KELUAR</th>
                                <th colspan="7" class="px-2.5 py-1.5 border-r border-slate-300" style="background:#FFE699;">DATA DRIVER</th>
                                <th colspan="9" class="px-2.5 py-1.5 border-r border-slate-300" style="background:#FFFF00;">DATA KENDARAAN</th>
                                <th rowspan="2" class="px-3 py-2 border-r border-slate-300" style="background:#FF0000;">Keterangan</th>
                                <th rowspan="2" class="px-3 py-2 bg-slate-100 text-slate-700">Status</th>
                            </tr>
                            <tr class="font-bold text-slate-900 border-b border-slate-300">
                                <th class="px-2.5 py-1.5 border-r border-slate-300" style="background:#D9E1F2;">Tanggal</th>
                                <th class="px-2 py-1.5 border-r border-slate-300" style="background:#D9E1F2;">Jam</th>
                                <th class="px-2.5 py-1.5 border-r border-slate-300" style="background:#D9E1F2;">Security</th>
                                <th class="px-2.5 py-1.5 border-r border-slate-300" style="background:#C6E0B4;">Tanggal</th>
                                <th class="px-2 py-1.5 border-r border-slate-300" style="background:#C6E0B4;">Jam</th>
                                <th class="px-2.5 py-1.5 border-r border-slate-300" style="background:#C6E0B4;">Security</th>
                                <th class="px-3 py-1.5 border-r border-slate-300" style="background:#FFE699;">Nama Driver</th>
                                <th class="px-3 py-1.5 border-r border-slate-300" style="background:#FFE699;">No. KTP Driver</th>
                                <th class="px-2 py-1.5 border-r border-slate-300" style="background:#FFE699;">No. ID</th>
                                <th class="px-3 py-1.5 border-r border-slate-300" style="background:#FFE699;">Nama Co Driver</th>
                                <th class="px-3 py-1.5 border-r border-slate-300" style="background:#FFE699;">No. KTP Co Driver</th>
                                <th class="px-2 py-1.5 border-r border-slate-300" style="background:#FFE699;">No. ID</th>
                                <th class="px-3 py-1.5 border-r border-slate-300" style="background:#FFE699;">No. Telepon</th>
                                <th class="px-3 py-1.5 border-r border-slate-300" style="background:#FFFF00;">No. Dokumen</th>
                                <th class="px-3 py-1.5 border-r border-slate-300" style="background:#FFFF00;">No. Shipment Group</th>
                                <th class="px-3 py-1.5 border-r border-slate-300" style="background:#FFFF00;">No Polisi</th>
                                <th class="px-3 py-1.5 border-r border-slate-300" style="background:#FFFF00;">User</th>
                                <th class="px-3 py-1.5 border-r border-slate-300" style="background:#FFFF00;">Jenis Barang</th>
                                <th class="px-3 py-1.5 border-r border-slate-300" style="background:#FFFF00;">Transporter</th>
                                <th class="px-3 py-1.5 border-r border-slate-300" style="background:#FFFF00;">Supplier/Customer</th>
                                <th class="px-2.5 py-1.5 border-r border-slate-300" style="background:#FFFF00;">Tujuan</th>
                                <th class="px-2 py-1.5 border-r border-slate-300" style="background:#FFFF00;">Shift</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200">
                            @forelse($entries as $entry)
                                @php $meta = $entry->status_meta; @endphp
                                <tr class="hover:bg-blue-50/40 transition-colors {{ $entry->status === \App\Models\GateEntry::STATUS_CANCELLED ? 'bg-red-50/30' : '' }}">
                                    <td class="px-2.5 py-2 border-r border-slate-200 font-mono font-bold text-slate-800">{{ $entry->no_antri_timbang ?: '-' }}</td>
                                    <td class="px-2.5 py-2 border-r border-slate-200">{{ $entry->checked_in_at?->timezone('Asia/Jakarta')->format('d-M-y') ?? '-' }}</td>
                                    <td class="px-2 py-2 border-r border-slate-200 font-mono">{{ $entry->checked_in_at?->timezone('Asia/Jakarta')->format('H:i') ?? '-' }}</td>
                                    <td class="px-2.5 py-2 border-r border-slate-200">{{ $entry->checked_in_security_name ?: '-' }}</td>
                                    <td class="px-2.5 py-2 border-r border-slate-200">{{ $entry->checked_out_at?->timezone('Asia/Jakarta')->format('d-M-y') ?? '-' }}</td>
                                    <td class="px-2 py-2 border-r border-slate-200 font-mono">{{ $entry->checked_out_at?->timezone('Asia/Jakarta')->format('H:i') ?? '-' }}</td>
                                    <td class="px-2.5 py-2 border-r border-slate-200">{{ $entry->checked_out_security_name ?: '-' }}</td>
                                    <td class="px-3 py-2 border-r border-slate-200 font-semibold text-slate-800">{{ $entry->driver_name }}</td>
                                    <td class="px-3 py-2 border-r border-slate-200 font-mono">{{ $entry->driver_ktp ?: '-' }}</td>
                                    <td class="px-2 py-2 border-r border-slate-200 font-mono">{{ $entry->driver_id_card ?: '-' }}</td>
                                    <td class="px-3 py-2 border-r border-slate-200">{{ $entry->co_driver_name ?: '-' }}</td>
                                    <td class="px-3 py-2 border-r border-slate-200 font-mono">{{ $entry->co_driver_ktp ?: '-' }}</td>
                                    <td class="px-2 py-2 border-r border-slate-200 font-mono">{{ $entry->co_driver_id_card ?: '-' }}</td>
                                    <td class="px-3 py-2 border-r border-slate-200 font-mono">{{ $entry->phone ?: '-' }}</td>
                                    <td class="px-3 py-2 border-r border-slate-200 font-mono">{{ $entry->document_no ?: '-' }}</td>
                                    <td class="px-3 py-2 border-r border-slate-200 font-mono">{{ $entry->shipment_group ?: '-' }}</td>
                                    <td class="px-3 py-2 border-r border-slate-200 font-mono font-bold text-slate-800">{{ $entry->plate_number }}</td>
                                    <td class="px-3 py-2 border-r border-slate-200">{{ $entry->user_category }}</td>
                                    <td class="px-3 py-2 border-r border-slate-200">{{ $entry->goods_type }}</td>
                                    <td class="px-3 py-2 border-r border-slate-200">{{ $entry->transporter_name ?: '-' }}</td>
                                    <td class="px-3 py-2 border-r border-slate-200">{{ $entry->supplier_customer ?: '-' }}</td>
                                    <td class="px-2.5 py-2 border-r border-slate-200 font-semibold">{{ $entry->purpose }}</td>
                                    <td class="px-2 py-2 border-r border-slate-200">{{ $entry->shift }}</td>
                                    <td class="px-3 py-2 border-r border-slate-200 font-semibold text-left max-w-xs truncate" title="{{ $entry->notes }}">{{ $entry->notes ?: '-' }}</td>
                                    <td class="px-3 py-2">
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-semibold border {{ $meta['badge_class'] }}">
                                            {{ $meta['label'] }}
                                        </span>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="25" class="px-4 py-12 text-center text-slate-400">Tidak ada data pada periode ini.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @if($entries->hasPages())
                    <div class="px-4 py-3 border-t border-slate-100">
                        {{ $entries->links() }}
                    </div>
                @endif
            </div>
        @else
            <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="bg-slate-50 border-b border-slate-200 text-[11px] font-bold uppercase tracking-wider text-slate-500">
                                <th class="px-4 py-3">Antri</th>
                                <th class="px-4 py-3">Masuk / Shift</th>
                                <th class="px-4 py-3">Kendaraan & Dokumen</th>
                                <th class="px-4 py-3">Driver</th>
                                <th class="px-4 py-3">User / Tujuan / Barang</th>
                                <th class="px-4 py-3">Transporter / Supplier-Cust</th>
                                <th class="px-4 py-3">Status & Durasi</th>
                                @if($tab === 'history')
                                    <th class="px-4 py-3">Keluar</th>
                                @endif
                                @if(auth()->user()?->canManageGateEntry() && $tab === 'active')
                                    <th class="px-4 py-3 text-right">Aksi</th>
                                @endif
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 text-xs">
                            @forelse($entries as $entry)
                                @php
                                    $meta = $entry->status_meta;
                                    $isSlaOverdue = $entry->isOverdueSla($slaHours);
                                @endphp
                                <tr class="{{ $isSlaOverdue ? 'bg-rose-50/70 hover:bg-rose-100/60' : 'hover:bg-slate-50/80' }} transition-colors">
                                    <td class="px-4 py-3 font-mono font-bold text-slate-700">
                                        {{ $entry->no_antri_timbang ?: '-' }}
                                    </td>
                                    <td class="px-4 py-3 whitespace-nowrap">
                                        <p class="font-semibold text-slate-800">{{ $entry->checked_in_at?->format('d/m/Y H:i') ?? '-' }}</p>
                                        <p class="text-[11px] text-slate-500 mt-0.5">
                                            <span class="font-semibold">{{ $entry->shift }}</span> • {{ $entry->checked_in_security_name ?: '-' }}
                                        </p>
                                    </td>
                                    <td class="px-4 py-3">
                                        <p class="font-mono font-bold text-spv-blue text-sm">{{ $entry->plate_number }}</p>
                                        <div class="text-[11px] text-slate-500 mt-0.5 space-y-0.5">
                                            @if($entry->document_no)
                                                <p>Dok: <span class="font-mono font-semibold text-slate-700">{{ $entry->document_no }}</span></p>
                                            @endif
                                            @if($entry->shipment_group)
                                                <p>SG: <span class="font-mono font-semibold text-slate-700">{{ $entry->shipment_group }}</span></p>
                                            @endif
                                        </div>
                                    </td>
                                    <td class="px-4 py-3">
                                        @if($entry->hasReplacedDriver())
                                            <p class="font-bold text-emerald-700">{{ $entry->driver_name }} <span class="text-[9px] px-1.5 py-0.5 rounded bg-emerald-100 text-emerald-800 ml-1">Pengganti</span></p>
                                            <p class="text-[10px] font-semibold text-rose-600 mt-0.5">Ex-Driver (Banned): {{ $entry->original_driver_name }}</p>
                                        @elseif($entry->hasPendingDriverReplacement())
                                            <p class="font-bold text-rose-700">{{ $entry->driver_name }}</p>
                                            <span class="inline-block mt-0.5 px-1.5 py-0.5 rounded bg-rose-100 text-rose-800 border border-rose-200 text-[9px] font-bold">BANNED &bull; Tunggu Pengganti</span>
                                        @else
                                            <p class="font-semibold text-slate-800">{{ $entry->driver_name }}</p>
                                        @endif
                                        <p class="text-[11px] text-slate-500 font-mono mt-0.5">
                                            {{ $entry->driver_ktp ?: '-' }}
                                            @if($entry->driver_id_card) • ID: {{ $entry->driver_id_card }} @endif
                                        </p>
                                        @if($entry->phone)
                                            <p class="text-[11px] text-slate-400">{{ $entry->phone }}</p>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3">
                                        <div class="flex flex-wrap items-center gap-1">
                                            <span class="px-2 py-0.5 rounded-md text-[10px] font-bold {{ $entry->user_category === 'DISPATH' ? 'bg-indigo-50 text-indigo-700' : ($entry->user_category === 'RAW MATERIAL' ? 'bg-teal-50 text-teal-700' : 'bg-slate-100 text-slate-700') }}">
                                                {{ $entry->user_category }}
                                            </span>
                                            <span class="px-2 py-0.5 rounded-md text-[10px] font-bold {{ $entry->purpose === 'MUAT' ? 'bg-blue-50 text-blue-700' : 'bg-orange-50 text-orange-700' }}">
                                                {{ $entry->purpose }}
                                            </span>
                                        </div>
                                        <p class="font-medium text-slate-700 mt-1">{{ $entry->goods_type }}</p>
                                    </td>
                                    <td class="px-4 py-3">
                                        <p class="font-medium text-slate-700">{{ $entry->transporter_name ?: '-' }}</p>
                                        <p class="text-[11px] text-slate-500 mt-0.5">{{ $entry->supplier_customer ?: '-' }}</p>
                                    </td>
                                    <td class="px-4 py-3 whitespace-nowrap">
                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-semibold border {{ $meta['badge_class'] }}">
                                            <span class="w-1.5 h-1.5 rounded-full {{ $meta['dot_class'] }}"></span>
                                            {{ $meta['label'] }}
                                        </span>
                                        <p class="text-[11px] mt-1 font-mono flex items-center gap-1.5 {{ $isSlaOverdue ? 'text-rose-700 font-bold' : 'text-slate-500' }}">
                                            <span>Durasi: {{ $entry->dwelling_formatted }}</span>
                                            @if($isSlaOverdue)
                                                <span class="px-1.5 py-0.5 rounded bg-rose-600 text-white text-[9px] font-sans font-extrabold tracking-wide">&gt; {{ $slaHours }} JAM</span>
                                            @endif
                                        </p>
                                        @if($entry->purpose === \App\Models\GateEntry::PURPOSE_BONGKAR)
                                            @if(! $entry->requiresWeighBridgeTicket())
                                                <p class="text-[10px] font-semibold text-emerald-700 mt-0.5">PULP (Bebas WB)</p>
                                            @else
                                                <p class="text-[10px] font-mono mt-0.5">
                                                    <span class="text-slate-500">WB In:</span>
                                                    <span class="{{ $entry->wb_in_at ? 'text-slate-800 font-bold' : 'text-amber-600 font-semibold' }}">{{ $entry->wb_in_at?->timezone('Asia/Jakarta')->format('H:i') ?? 'Belum' }}</span>
                                                    <span class="text-slate-300 mx-1">&bull;</span>
                                                    <span class="text-slate-500">Out:</span>
                                                    <span class="{{ $entry->wb_out_at ? 'text-emerald-700 font-bold' : 'text-amber-600 font-bold' }}">{{ $entry->wb_out_at?->timezone('Asia/Jakarta')->format('H:i') ?? 'Belum' }}</span>
                                                </p>
                                            @endif
                                        @elseif($entry->approval_notes)
                                            <p class="text-[10px] text-indigo-700 font-semibold mt-0.5 truncate max-w-[180px]" title="{{ $entry->approval_notes }}">
                                                Arahan: {{ $entry->approval_notes }}
                                            </p>
                                        @endif
                                        @if($entry->wb_ticket_photo_path)
                                            <a href="{{ route('gate-entry.wb-photo', $entry) }}" target="_blank"
                                               class="inline-flex items-center gap-1 text-[10px] text-spv-blue hover:underline mt-0.5">
                                                <i class="ph ph-image"></i> Foto WB
                                            </a>
                                        @endif
                                    </td>
                                    @if($tab === 'history')
                                        <td class="px-4 py-3 whitespace-nowrap">
                                            <p class="font-semibold text-slate-700">{{ $entry->checked_out_at?->format('d/m/Y H:i') ?? '-' }}</p>
                                            <p class="text-[11px] text-slate-500">{{ $entry->checked_out_security_name ?: '-' }}</p>
                                        </td>
                                    @endif
                                    @if(auth()->user()?->canManageGateEntry() && $tab === 'active')
                                        <td class="px-4 py-3 text-right whitespace-nowrap">
                                            <div class="inline-flex items-center justify-end gap-1.5">
                                                <button type="button"
                                                        @click="openEdit({
                                                            actionUrl: {{ Js::from(route('gate-entry.update', $entry)) }},
                                                            banUrl: {{ Js::from(route('gate-entry.ban', $entry)) }},
                                                            noAntriTimbang: {{ Js::from($entry->no_antri_timbang) }},
                                                            checkedInAt: {{ Js::from($entry->checked_in_at?->format('Y-m-d\TH:i')) }},
                                                            checkedInBy: {{ Js::from($entry->checked_in_by) }},
                                                            driverName: {{ Js::from($entry->driver_name) }},
                                                            driverKtp: {{ Js::from($entry->driver_ktp) }},
                                                            driverIdCard: {{ Js::from($entry->driver_id_card) }},
                                                            coDriverName: {{ Js::from($entry->co_driver_name) }},
                                                            coDriverKtp: {{ Js::from($entry->co_driver_ktp) }},
                                                            coDriverIdCard: {{ Js::from($entry->co_driver_id_card) }},
                                                            phone: {{ Js::from($entry->phone) }},
                                                            documentNo: {{ Js::from($entry->document_no) }},
                                                            shipmentGroup: {{ Js::from($entry->shipment_group) }},
                                                            plateNumber: {{ Js::from($entry->plate_number) }},
                                                            userCategory: {{ Js::from($entry->user_category) }},
                                                            goodsType: {{ Js::from($entry->goods_type) }},
                                                            transporterName: {{ Js::from($entry->transporter_name) }},
                                                            supplierCustomer: {{ Js::from($entry->supplier_customer) }},
                                                            purpose: {{ Js::from($entry->purpose) }},
                                                            shift: {{ Js::from($entry->shift) }},
                                                            notes: {{ Js::from($entry->notes) }}
                                                        })"
                                                        title="Edit Data Kendaraan"
                                                        class="inline-flex items-center justify-center p-1.5 rounded-xl border border-slate-200 text-slate-600 hover:text-spv-blue hover:bg-blue-50 transition-all">
                                                    <i class="ph-bold ph-pencil-simple text-sm"></i>
                                                </button>
                                                <button type="button"
                                                        @click="openReplaceDriver({
                                                            plate: {{ Js::from($entry->plate_number) }},
                                                            oldDriver: {{ Js::from($entry->driver_name) }},
                                                            actionUrl: {{ Js::from(route('gate-entry.replace-driver', $entry)) }}
                                                        })"
                                                        title="Input Driver Pengganti"
                                                        class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-xl border text-[11px] font-semibold transition-all {{ $entry->hasPendingDriverReplacement() ? 'bg-rose-600 text-white border-rose-600 hover:bg-rose-700 animate-pulse' : 'border-slate-200 text-slate-600 hover:text-emerald-700 hover:bg-emerald-50' }}">
                                                    <i class="ph-bold ph-user-switch text-sm"></i>
                                                    @if($entry->hasPendingDriverReplacement())
                                                        <span>Ganti Driver</span>
                                                    @endif
                                                </button>
                                                <button type="button"
                                                        @click="openCancel({
                                                            plate: {{ Js::from($entry->plate_number) }},
                                                            driver: {{ Js::from($entry->driver_name) }},
                                                            purpose: {{ Js::from($entry->purpose) }},
                                                            actionUrl: {{ Js::from(route('gate-entry.cancel', $entry)) }}
                                                        })"
                                                        title="Batalkan (Batal Muat / Bongkar)"
                                                        class="inline-flex items-center justify-center p-1.5 rounded-xl border border-red-200 text-red-600 hover:bg-red-50 transition-all">
                                                    <i class="ph-bold ph-x-circle text-sm"></i>
                                                </button>
                                                @php $checkOutBlock = $entry->checkOutBlockInfo(); @endphp
                                                @if($checkOutBlock)
                                                    <button type="button" disabled
                                                            title="{{ $checkOutBlock['reason'] }}"
                                                            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-amber-50 text-amber-700 border border-amber-200 text-[11px] font-semibold cursor-not-allowed opacity-85">
                                                        <i class="ph-bold ph-lock-key"></i>
                                                        {{ $checkOutBlock['short'] }}
                                                    </button>
                                                @else
                                                    <button type="button"
                                                            @click="openCheckOut({
                                                                id: {{ $entry->id }},
                                                                plate: {{ Js::from($entry->plate_number) }},
                                                                driver: {{ Js::from($entry->driver_name) }},
                                                                checkedIn: {{ Js::from($entry->checked_in_at?->format('d/m/Y H:i')) }},
                                                                duration: {{ Js::from($entry->dwelling_formatted) }},
                                                                requiresWb: {{ Js::from($entry->requiresWeighBridgeTicket()) }},
                                                                actionUrl: {{ Js::from(route('gate-entry.check-out', $entry)) }}
                                                            })"
                                                            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-spv-blue hover:bg-spv-blue-dark text-white text-[11px] font-semibold shadow-sm transition-all">
                                                        <i class="ph-bold ph-sign-out"></i>
                                                        Check-Out
                                                    </button>
                                                @endif
                                            </div>
                                        </td>
                                    @endif
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="9" class="px-4 py-12 text-center text-slate-400">
                                        <i class="ph ph-truck text-3xl block mb-2 text-slate-300"></i>
                                        Belum ada data kendaraan {{ $tab === 'active' ? 'yang sedang berada di dalam SPV' : 'pada riwayat keluar' }}.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if($entries->hasPages())
                    <div class="px-4 py-3 border-t border-slate-100">
                        {{ $entries->links() }}
                    </div>
                @endif
            </div>
        @endif

        {{-- MODAL CHECK-IN KENDARAAN --}}
        <div x-cloak x-show="checkInModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/60 backdrop-blur-sm overflow-y-auto">
            <div @click.away="checkInModal = false" class="bg-white rounded-2xl shadow-2xl w-full max-w-4xl max-h-[92vh] flex flex-col overflow-hidden">
                <div class="px-6 py-4 bg-gradient-to-r from-spv-blue-dark to-spv-blue text-white flex items-center justify-between shrink-0">
                    <div class="flex items-center gap-3">
                        <div class="w-9 h-9 rounded-xl bg-white/15 flex items-center justify-center">
                            <i class="ph-bold ph-sign-in text-xl"></i>
                        </div>
                        <div>
                            <h3 class="font-bold text-base" x-text="isEditMode ? 'Edit Data Gate Entry' : 'Check-In Kendaraan (Gate Entry)'"></h3>
                            <p class="text-[11px] text-blue-100">Semua huruf otomatis KAPITAL • Master data tersimpan otomatis tanpa duplikat</p>
                        </div>
                    </div>
                    <button type="button" @click="checkInModal = false" class="p-1.5 rounded-lg hover:bg-white/15">
                        <i class="ph-bold ph-x text-lg"></i>
                    </button>
                </div>

                <form method="POST" :action="formActionUrl" x-ref="checkInForm" novalidate @submit="if (isSubmittingCheckIn || !validateCheckIn()) { $event.preventDefault(); return; } isSubmittingCheckIn = true;" class="flex-1 overflow-y-auto p-6 space-y-5">
                    @csrf
                    <template x-if="isEditMode">
                        <input type="hidden" name="_method" value="PUT">
                    </template>

                    {{-- Server-side Validation Errors inside Modal --}}
                    @if($errors->any())
                        <div class="p-3.5 rounded-xl bg-red-50 border border-red-300 text-red-800 text-xs space-y-1 shadow-sm">
                            <p class="font-bold flex items-center gap-1.5 text-red-700">
                                <i class="ph-fill ph-warning-circle text-base"></i> Gagal menyimpan — periksa input berikut:
                            </p>
                            <ul class="list-disc pl-5 space-y-0.5">
                                @foreach($errors->all() as $err)
                                    <li>{{ $err }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    {{-- Client-side Validation Errors inside Modal --}}
                    <div x-show="Object.keys(checkInErrors).length > 0" x-cloak x-transition
                         class="p-3.5 rounded-xl bg-red-50 border border-red-300 text-red-800 text-xs space-y-1 shadow-sm">
                        <p class="font-bold flex items-center gap-1.5 text-red-700">
                            <i class="ph-fill ph-warning-circle text-base"></i> Mohon lengkapi seluruh field wajib bertanda (*) berikut:
                        </p>
                        <ul class="list-disc pl-5 space-y-0.5">
                            <template x-for="(msg, key) in checkInErrors" :key="key">
                                <li x-text="msg"></li>
                            </template>
                        </ul>
                    </div>

                    {{-- Live Banned Warning Banner --}}
                    <div x-show="liveBanned" x-transition class="p-3.5 rounded-xl bg-red-600 text-white flex items-start gap-3 shadow-md">
                        <i class="ph-fill ph-prohibit text-xl shrink-0 mt-0.5"></i>
                        <div class="text-xs">
                            <p class="font-bold uppercase">PERINGATAN: TERDETEKSI DI LIST BANNED ENTRY!</p>
                            <p class="mt-0.5" x-text="(liveBanned?.driver_name || '') + (liveBanned?.plate_number ? ' • ' + liveBanned.plate_number : '')"></p>
                            <p class="mt-1 bg-red-700/70 px-2 py-1 rounded font-medium" x-text="'Alasan: ' + (liveBanned?.reason || '')"></p>
                        </div>
                    </div>

                    {{-- Section 1: Waktu Masuk & Petugas Security --}}
                    <div class="bg-slate-50 rounded-xl p-4 border border-slate-200/80 space-y-3">
                        <p class="text-xs font-bold uppercase tracking-wider text-spv-blue flex items-center gap-1.5">
                            <i class="ph-bold ph-clock"></i> 1. Waktu Masuk & Petugas Security
                        </p>
                        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
                            <div>
                                <label class="block text-[11px] font-semibold text-slate-600 mb-1">No. Antri Timbang</label>
                                <input type="number" name="no_antri_timbang" x-model="noAntriTimbang" placeholder="Contoh: 725"
                                       class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200 bg-white focus:border-spv-blue focus:ring-2 focus:ring-spv-blue/20">
                            </div>

                            <div class="sm:col-span-2">
                                <label class="block text-[11px] font-semibold text-slate-600 mb-1">Tanggal & Jam Masuk (WIB) <span class="text-red-500">*</span></label>
                                <div class="flex gap-2">
                                    <input type="datetime-local" name="checked_in_at" x-model="checkedInAt" @input="delete checkInErrors.checked_in_at" required
                                           :class="checkInErrors.checked_in_at ? 'border-red-500 ring-2 ring-red-200 bg-red-50/30' : 'border-slate-200 bg-white focus:border-spv-blue focus:ring-2 focus:ring-spv-blue/20'"
                                           class="flex-1 px-3 py-2 text-xs rounded-xl border no-uppercase">
                                    <button type="button" @click="setNowCheckIn()"
                                            class="px-3 py-2 rounded-xl bg-spv-blue/10 hover:bg-spv-blue/20 text-spv-blue text-[11px] font-bold whitespace-nowrap transition-colors">
                                        <i class="ph-bold ph-clock-clockwise"></i> Waktu Sekarang
                                    </button>
                                </div>
                            </div>

                            <div>
                                <label class="block text-[11px] font-semibold text-slate-600 mb-1">Security (Masuk) <span class="text-red-500">*</span></label>
                                <select name="checked_in_by" x-model="checkedInBy" @change="delete checkInErrors.checked_in_by" required
                                        :class="checkInErrors.checked_in_by ? 'border-red-500 ring-2 ring-red-200 bg-red-50/30' : 'border-slate-200 bg-white focus:border-spv-blue focus:ring-2 focus:ring-spv-blue/20'"
                                        class="w-full px-3 py-2 text-xs rounded-xl border">
                                    <option value="">-- Pilih Security --</option>
                                    @foreach($dropdowns['securityUsers'] as $sec)
                                        <option value="{{ $sec->id }}">
                                            {{ strtoupper($sec->name) }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </div>

                    {{-- Section 2: Data Driver --}}
                    <div class="bg-slate-50 rounded-xl p-4 border border-slate-200/80 space-y-3">
                        <div class="flex items-center justify-between">
                            <p class="text-xs font-bold uppercase tracking-wider text-spv-blue flex items-center gap-1.5">
                                <i class="ph-bold ph-identification-card"></i> 2. Data Driver
                            </p>
                            <button type="button" @click="showCoDriver = !showCoDriver"
                                    class="text-[11px] font-semibold text-spv-blue hover:underline flex items-center gap-1">
                                <i class="ph-bold" :class="showCoDriver ? 'ph-minus-circle' : 'ph-plus-circle'"></i>
                                <span x-text="showCoDriver ? 'Sembunyikan Co-Driver' : 'Tambah Co-Driver (Opsional)'"></span>
                            </button>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
                            <div class="sm:col-span-2">
                                <label class="block text-[11px] font-semibold text-slate-600 mb-1">Nama Driver <span class="text-red-500">*</span></label>
                                <input type="text" name="driver_name" x-model="driverName" @input="delete checkInErrors.driver_name; onDriverInput($event.target.value)"
                                       list="list-gate-drivers" required placeholder="Ketik atau pilih driver..."
                                       :class="checkInErrors.driver_name ? 'border-red-500 ring-2 ring-red-200 bg-red-50/30' : 'border-slate-200 bg-white focus:border-spv-blue focus:ring-2 focus:ring-spv-blue/20'"
                                       class="w-full px-3 py-2 text-xs rounded-xl border uppercase font-semibold">
                                <datalist id="list-gate-drivers">
                                    @foreach($dropdowns['drivers'] as $drv)
                                        <option value="{{ $drv->driver_name }}">{{ $drv->driver_ktp ? "KTP: {$drv->driver_ktp}" : '' }}</option>
                                    @endforeach
                                </datalist>
                            </div>

                            <div>
                                <label class="block text-[11px] font-semibold text-slate-600 mb-1">No. KTP Driver <span class="text-red-500">*</span></label>
                                <input type="text" name="driver_ktp" x-model="driverKtp" @input="delete checkInErrors.driver_ktp" @blur="checkBanned()" required
                                       placeholder="Contoh: K3215..."
                                       :class="checkInErrors.driver_ktp ? 'border-red-500 ring-2 ring-red-200 bg-red-50/30' : 'border-slate-200 bg-white focus:border-spv-blue focus:ring-2 focus:ring-spv-blue/20'"
                                       class="w-full px-3 py-2 text-xs rounded-xl border uppercase font-mono">
                            </div>

                            <div>
                                <label class="block text-[11px] font-semibold text-slate-600 mb-1">No. ID / No. Telepon</label>
                                <div class="grid grid-cols-2 gap-2">
                                    <input type="text" name="driver_id_card" x-model="driverIdCard" placeholder="ID: 31D"
                                           class="w-full px-2.5 py-2 text-xs rounded-xl border border-slate-200 bg-white focus:border-spv-blue uppercase">
                                    <input type="text" name="phone" x-model="phone" placeholder="0812-..."
                                           class="w-full px-2.5 py-2 text-xs rounded-xl border border-slate-200 bg-white focus:border-spv-blue uppercase">
                                </div>
                            </div>
                        </div>

                        {{-- Co-Driver Collapsible --}}
                        <div x-show="showCoDriver" x-transition class="grid grid-cols-1 sm:grid-cols-3 gap-3 pt-2 border-t border-slate-200/70">
                            <div>
                                <label class="block text-[11px] font-semibold text-slate-600 mb-1">Nama Co-Driver</label>
                                <input type="text" name="co_driver_name" x-model="coDriverName" placeholder="Nama Co-Driver"
                                       class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200 bg-white uppercase">
                            </div>
                            <div>
                                <label class="block text-[11px] font-semibold text-slate-600 mb-1">No. KTP Co-Driver</label>
                                <input type="text" name="co_driver_ktp" x-model="coDriverKtp" placeholder="No. KTP Co-Driver"
                                       class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200 bg-white uppercase font-mono">
                            </div>
                            <div>
                                <label class="block text-[11px] font-semibold text-slate-600 mb-1">No. ID Co-Driver</label>
                                <input type="text" name="co_driver_id_card" x-model="coDriverIdCard" placeholder="Contoh: 46CD"
                                       class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200 bg-white uppercase">
                            </div>
                        </div>
                    </div>

                    {{-- Section 3: Data Kendaraan & Muatan --}}
                    <div class="bg-slate-50 rounded-xl p-4 border border-slate-200/80 space-y-3">
                        <p class="text-xs font-bold uppercase tracking-wider text-spv-blue flex items-center gap-1.5">
                            <i class="ph-bold ph-truck"></i> 3. Data Kendaraan & Muatan
                        </p>

                        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
                            <div>
                                <label class="block text-[11px] font-semibold text-slate-600 mb-1">No. Polisi <span class="text-red-500">*</span></label>
                                <input type="text" name="plate_number" x-model="plateNumber"
                                       @input="delete checkInErrors.plate_number; onPlateInput($event.target.value)"
                                       @blur="plateNumber = formatPlatNomor(plateNumber); checkBanned()"
                                       list="list-gate-vehicles" required placeholder="Contoh: B 9901 KYY"
                                       :class="checkInErrors.plate_number ? 'border-red-500 ring-2 ring-red-200 bg-red-50/30' : 'border-slate-200 bg-white focus:border-spv-blue focus:ring-2 focus:ring-spv-blue/20'"
                                       class="w-full px-3 py-2 text-xs rounded-xl border uppercase font-mono font-bold">
                                <datalist id="list-gate-vehicles">
                                    @foreach($dropdowns['vehicles'] as $veh)
                                        <option value="{{ $veh->plate_number }}"></option>
                                    @endforeach
                                </datalist>
                            </div>

                            <div>
                                <label class="block text-[11px] font-semibold text-slate-600 mb-1">User (Kategori) <span class="text-red-500">*</span></label>
                                <select name="user_category" x-model="userCategory" @change="delete checkInErrors.user_category; onCategoryChange()" required
                                        :class="checkInErrors.user_category ? 'border-red-500 ring-2 ring-red-200 bg-red-50/30' : 'border-slate-200 bg-white focus:border-spv-blue focus:ring-2 focus:ring-spv-blue/20'"
                                        class="w-full px-3 py-2 text-xs rounded-xl border uppercase font-semibold">
                                    <option value="">-- Pilih User --</option>
                                    @foreach($dropdowns['userCategories'] as $cat)
                                        <option value="{{ $cat->name }}">{{ $cat->name }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div>
                                <label class="block text-[11px] font-semibold text-slate-600 mb-1">Tujuan & Shift <span class="text-red-500">*</span></label>
                                <div class="grid grid-cols-2 gap-2">
                                    <select name="purpose" x-model="purpose" @change="delete checkInErrors.purpose" required
                                            :class="checkInErrors.purpose ? 'border-red-500 ring-2 ring-red-200 bg-red-50/30' : 'border-slate-200 bg-white focus:border-spv-blue'"
                                            class="w-full px-2.5 py-2 text-xs rounded-xl border font-semibold">
                                        <option value="MUAT">MUAT</option>
                                        <option value="BONGKAR">BONGKAR</option>
                                    </select>
                                    <select name="shift" x-model="shift" @change="delete checkInErrors.shift" required
                                            :class="checkInErrors.shift ? 'border-red-500 ring-2 ring-red-200 bg-red-50/30' : 'border-slate-200 bg-white focus:border-spv-blue'"
                                            class="w-full px-2.5 py-2 text-xs rounded-xl border font-semibold">
                                        <option value="DAY">DAY</option>
                                        <option value="NIGHT">NIGHT</option>
                                    </select>
                                </div>
                            </div>

                            <div>
                                <label class="block text-[11px] font-semibold text-slate-600 mb-1">Jenis Barang <span class="text-red-500">*</span></label>
                                <input type="text" name="goods_type" x-model="goodsType" @input="delete checkInErrors.goods_type; onGoodsInput($event.target.value)"
                                       list="list-gate-goods" required placeholder="Ketik atau pilih jenis barang..."
                                       :class="checkInErrors.goods_type ? 'border-red-500 ring-2 ring-red-200 bg-red-50/30' : 'border-slate-200 bg-white focus:border-spv-blue'"
                                       class="w-full px-3 py-2 text-xs rounded-xl border uppercase">
                                <datalist id="list-gate-goods">
                                    @foreach($dropdowns['goodsTypes'] as $gt)
                                        <option value="{{ $gt->name }}"></option>
                                    @endforeach
                                </datalist>
                            </div>

                            <div>
                                <label class="block text-[11px] font-semibold text-slate-600 mb-1">Transporter <span class="text-red-500">*</span></label>
                                <input type="text" name="transporter_name" x-model="transporterName" @input="delete checkInErrors.transporter_name" required
                                       list="list-gate-transporters" placeholder="Ketik atau pilih transporter..."
                                       :class="checkInErrors.transporter_name ? 'border-red-500 ring-2 ring-red-200 bg-red-50/30' : 'border-slate-200 bg-white focus:border-spv-blue'"
                                       class="w-full px-3 py-2 text-xs rounded-xl border uppercase">
                                <datalist id="list-gate-transporters">
                                    @foreach($dropdowns['transporters'] as $tr)
                                        <option value="{{ $tr }}"></option>
                                    @endforeach
                                </datalist>
                            </div>

                            <div>
                                <label class="block text-[11px] font-semibold text-slate-600 mb-1">Supplier / Customer <span class="text-red-500">*</span></label>
                                <input type="text" name="supplier_customer" x-model="supplierCustomer" @input="delete checkInErrors.supplier_customer" required
                                       list="list-gate-parties" placeholder="Ketik atau pilih supplier/customer..."
                                       :class="checkInErrors.supplier_customer ? 'border-red-500 ring-2 ring-red-200 bg-red-50/30' : 'border-slate-200 bg-white focus:border-spv-blue'"
                                       class="w-full px-3 py-2 text-xs rounded-xl border uppercase">
                                <datalist id="list-gate-parties">
                                    @foreach($dropdowns['parties'] as $pt)
                                        <option value="{{ $pt }}"></option>
                                    @endforeach
                                </datalist>
                            </div>

                            <div>
                                <label class="block text-[11px] font-semibold text-slate-600 mb-1">No. Dokumen / Container</label>
                                <input type="text" name="document_no" x-model="documentNo" placeholder="No. SJ / Container"
                                       class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200 bg-white focus:border-spv-blue uppercase font-mono">
                            </div>

                            <div>
                                <div class="flex items-center justify-between mb-1">
                                    <label class="block text-[11px] font-semibold text-slate-600">No. Shipment Group / PO</label>
                                    <div class="flex items-center gap-1">
                                        <span x-show="shipmentGroup.startsWith('47')" x-cloak class="text-[9px] font-bold px-1.5 py-0.5 rounded bg-emerald-100 text-emerald-700">PO INBOUND</span>
                                        <span x-show="shipmentGroup.startsWith('8')" x-cloak class="text-[9px] font-bold px-1.5 py-0.5 rounded bg-blue-100 text-blue-700">OUTBOUND</span>
                                        <span class="text-[10px] font-mono font-bold px-1.5 py-0.5 rounded"
                                              :class="shipmentGroup.length > 8 ? 'bg-red-100 text-red-700' : (shipmentGroup.length === 8 ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-200 text-slate-600')">
                                            <span x-text="shipmentGroup.length"></span>/8
                                            <span x-show="shipmentGroup.length > 8"> (&gt; 8!)</span>
                                        </span>
                                    </div>
                                </div>
                                <input type="text" name="shipment_group" x-model="shipmentGroup"
                                       placeholder="47... (PO Inbound) / 8... (Outbound)"
                                       :class="shipmentGroup.length > 8 ? 'border-red-500 ring-2 ring-red-200' : 'border-slate-200 focus:border-spv-blue'"
                                       class="w-full px-3 py-2 text-xs rounded-xl border bg-white uppercase font-mono">
                                <p x-show="shipmentGroup.length > 8" class="text-[10px] text-red-600 font-semibold mt-1">
                                    Perhatian: Panjang No. Shipment Group melebihi 8 karakter.
                                </p>
                            </div>

                            <div>
                                <label class="block text-[11px] font-semibold text-slate-600 mb-1">Keterangan</label>
                                <input type="text" name="notes" x-model="notes" placeholder="Catatan tambahan (opsional)"
                                       class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200 bg-white focus:border-spv-blue uppercase">
                            </div>
                        </div>
                    </div>

                    <div class="flex items-center justify-between gap-2.5 pt-2 border-t border-slate-100">
                        <div>
                            <button type="button" x-show="isEditMode" @click="openBanFromEdit()"
                                    class="inline-flex items-center gap-1.5 px-3.5 py-2.5 rounded-xl bg-red-50 hover:bg-red-100 border border-red-200 text-red-700 text-xs font-bold transition-all">
                                <i class="ph-bold ph-prohibit text-sm"></i>
                                Banned Driver / Truk Ini
                            </button>
                        </div>
                        <div class="flex items-center gap-2.5">
                            <button type="button" @click="checkInModal = false"
                                    class="px-4 py-2.5 rounded-xl border border-slate-200 text-slate-600 hover:bg-slate-50 text-xs font-semibold">
                                Batal
                            </button>
                            <button type="submit" :disabled="isSubmittingCheckIn"
                                    :class="isSubmittingCheckIn ? 'opacity-60 cursor-not-allowed' : 'hover:bg-emerald-700'"
                                    class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-spv-green text-white text-xs font-bold shadow-sm transition-all">
                                <i class="ph-bold ph-check-circle text-base"></i>
                                <span x-text="isSubmittingCheckIn ? 'Menyimpan...' : (isEditMode ? 'Simpan Perubahan' : 'Simpan Check-In')"></span>
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        {{-- MODAL CHECK-OUT KENDARAAN --}}
        <div x-cloak x-show="checkOutModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/60 backdrop-blur-sm">
            <div @click.away="checkOutModal = false" class="bg-white rounded-2xl shadow-2xl w-full max-w-lg overflow-hidden">
                <div class="px-6 py-4 bg-gradient-to-r from-spv-blue-dark to-spv-blue text-white flex items-center justify-between">
                    <div class="flex items-center gap-2.5">
                        <i class="ph-bold ph-sign-out text-xl"></i>
                        <h3 class="font-bold text-base">Check-Out Kendaraan</h3>
                    </div>
                    <button type="button" @click="checkOutModal = false" class="p-1 rounded-lg hover:bg-white/15">
                        <i class="ph-bold ph-x"></i>
                    </button>
                </div>

                <form method="POST" :action="checkOutTarget.actionUrl" enctype="multipart/form-data" novalidate @submit="if (isSubmittingCheckOut || !validateCheckOut()) { $event.preventDefault(); return; } isSubmittingCheckOut = true;" class="p-6 space-y-4">
                    @csrf
                    <div x-show="Object.keys(checkOutErrors).length > 0" x-cloak x-transition
                         class="p-3 rounded-xl bg-red-50 border border-red-300 text-red-800 text-xs space-y-1">
                        <p class="font-bold flex items-center gap-1.5 text-red-700">
                            <i class="ph-fill ph-warning-circle text-base"></i> Lengkapi field wajib Check-Out:
                        </p>
                        <ul class="list-disc pl-5 space-y-0.5">
                            <template x-for="(msg, key) in checkOutErrors" :key="key">
                                <li x-text="msg"></li>
                            </template>
                        </ul>
                    </div>

                    <div class="bg-slate-50 rounded-xl p-3.5 border border-slate-200 text-xs space-y-1">
                        <p class="font-mono font-bold text-spv-blue text-base" x-text="checkOutTarget.plate"></p>
                        <p class="text-slate-600">Driver: <strong x-text="checkOutTarget.driver"></strong></p>
                        <p class="text-slate-500">Masuk: <span x-text="checkOutTarget.checkedIn"></span> • Durasi: <strong x-text="checkOutTarget.duration"></strong></p>
                    </div>

                    <div>
                        <label class="block text-[11px] font-semibold text-slate-600 mb-1">Tanggal & Jam Keluar (WIB) <span class="text-red-500">*</span></label>
                        <div class="flex gap-2">
                            <input type="datetime-local" name="checked_out_at" x-model="checkedOutAt" @input="delete checkOutErrors.checked_out_at" required
                                   :class="checkOutErrors.checked_out_at ? 'border-red-500 ring-2 ring-red-200 bg-red-50/30' : 'border-slate-200'"
                                   class="flex-1 px-3 py-2 text-xs rounded-xl border no-uppercase">
                            <button type="button" @click="setNowCheckOut()"
                                    class="px-3 py-2 rounded-xl bg-spv-blue/10 hover:bg-spv-blue/20 text-spv-blue text-[11px] font-bold whitespace-nowrap">
                                Waktu Sekarang
                            </button>
                        </div>
                    </div>

                    <div>
                        <label class="block text-[11px] font-semibold text-slate-600 mb-1">Security (Keluar) <span class="text-red-500">*</span></label>
                        <select name="checked_out_by" x-model="checkedOutBy" @change="delete checkOutErrors.checked_out_by" required
                                :class="checkOutErrors.checked_out_by ? 'border-red-500 ring-2 ring-red-200 bg-red-50/30' : 'border-slate-200 bg-white'"
                                class="w-full px-3 py-2 text-xs rounded-xl border">
                            <option value="">-- Pilih Security --</option>
                            @foreach($dropdowns['securityUsers'] as $sec)
                                <option value="{{ $sec->id }}">
                                    {{ strtoupper($sec->name) }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div x-show="checkOutTarget.requiresWb">
                        <label class="block text-[11px] font-semibold text-slate-600 mb-1">Foto Kertas Weigh Bridge (Timbang In & Out) — Opsional</label>
                        <input type="file" name="wb_ticket_photo" accept="image/*"
                               class="w-full text-xs text-slate-600 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-blue-50 file:text-spv-blue hover:file:bg-blue-100">
                    </div>

                    <div x-show="!checkOutTarget.requiresWb" class="px-3 py-2 rounded-xl bg-teal-50 border border-teal-200 text-teal-800 text-[11px] font-medium flex items-center gap-2">
                        <i class="ph-fill ph-info text-teal-600"></i>
                        <span>Khusus <strong>PULP</strong> tidak melakukan timbang In & Out (Weigh Bridge).</span>
                    </div>

                    <div>
                        <label class="block text-[11px] font-semibold text-slate-600 mb-1">Keterangan Keluar</label>
                        <input type="text" name="notes" placeholder="Catatan tambahan (opsional)"
                               class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200 uppercase">
                    </div>

                    <div class="flex items-center justify-end gap-2 pt-2 border-t border-slate-100">
                        <button type="button" @click="checkOutModal = false"
                                class="px-4 py-2 rounded-xl border border-slate-200 text-slate-600 text-xs font-semibold">
                            Batal
                        </button>
                        <button type="submit" :disabled="isSubmittingCheckOut"
                                :class="isSubmittingCheckOut ? 'opacity-60 cursor-not-allowed' : 'hover:bg-spv-blue-dark'"
                                class="inline-flex items-center gap-1.5 px-5 py-2 rounded-xl bg-spv-blue text-white text-xs font-bold shadow-sm">
                            <i class="ph-bold ph-check"></i>
                            <span x-text="isSubmittingCheckOut ? 'Memproses...' : 'Konfirmasi Check-Out'"></span>
                        </button>
                    </div>
                </form>
            </div>
        </div>

        {{-- MODAL BANNED LANGSUNG DARI GATE ENTRY --}}
        <div x-cloak x-show="banFromEntryModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/60 backdrop-blur-sm">
            <div @click.away="banFromEntryModal = false" class="bg-white rounded-2xl shadow-2xl w-full max-w-md overflow-hidden">
                <div class="px-6 py-4 bg-red-600 text-white flex items-center justify-between">
                    <h3 class="font-bold text-base flex items-center gap-2">
                        <i class="ph-bold ph-prohibit"></i> Banned Driver / Kendaraan
                    </h3>
                    <button type="button" @click="banFromEntryModal = false" class="p-1 rounded-lg hover:bg-white/15"><i class="ph-bold ph-x"></i></button>
                </div>
                <form method="POST" :action="banFromEntryUrl" class="p-6 space-y-4">
                    @csrf
                    <div class="bg-red-50 rounded-xl p-3.5 border border-red-200 text-xs space-y-1 text-red-900">
                        <p class="font-bold" x-text="driverName"></p>
                        <p class="font-mono text-[11px]" x-text="(driverKtp ? 'KTP: ' + driverKtp + ' • ' : '') + 'Nopol: ' + plateNumber"></p>
                    </div>

                    <div>
                        <label class="block text-[11px] font-semibold text-slate-600 mb-1">Target Banned <span class="text-red-500">*</span></label>
                        <select name="ban_scope" x-model="banScope" required class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200 bg-white font-semibold">
                            <option value="driver_only">Driver Saja (Nama &amp; KTP) — Truk masih boleh masuk dgn sopir lain</option>
                            <option value="both">Driver &amp; No. Polisi Keduanya</option>
                            <option value="plate_only">No. Polisi Kendaraan Saja</option>
                        </select>
                    </div>

                    <div>
                        <div class="flex items-center justify-between mb-1">
                            <label class="block text-[11px] font-semibold text-slate-600">Alasan Banned <span class="text-red-500">*</span></label>
                            <button type="button" @click="banReason = 'SUDAH TES URINE (HASILNYA POSITIF SABU/DRUG)'"
                                    class="text-[10px] font-bold px-2 py-0.5 rounded bg-red-100 text-red-700 hover:bg-red-200">
                                + Positif Narkoba
                            </button>
                        </div>
                        <textarea name="reason" x-model="banReason" rows="2" required placeholder="Alasan banned..."
                                  class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200 uppercase focus:border-red-500 focus:ring-2 focus:ring-red-200"></textarea>
                    </div>

                    <label class="flex items-start gap-2 text-xs text-slate-700 cursor-pointer">
                        <input type="checkbox" name="cancel_entry" value="1" class="mt-0.5 rounded border-slate-300 text-red-600 focus:ring-red-500">
                        <span>Batalkan kunjungan sekarang (kosongkan jika truk harus tetap di SPV sampai driver pengganti diinput)</span>
                    </label>

                    <div class="flex justify-end gap-2 pt-2 border-t border-slate-100">
                        <button type="button" @click="banFromEntryModal = false" class="px-4 py-2 rounded-xl border border-slate-200 text-xs font-semibold text-slate-600">Kembali</button>
                        <button type="submit" class="px-4 py-2 rounded-xl bg-red-600 hover:bg-red-700 text-white text-xs font-bold">Simpan &amp; Banned</button>
                    </div>
                </form>
            </div>
        </div>

        {{-- MODAL GANTI DRIVER PENGGANTI --}}
        <template x-teleport="body">
            <div x-cloak x-show="replaceDriverModal" @click.self="replaceDriverModal = false" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/60 backdrop-blur-sm">
                <div class="bg-white rounded-2xl shadow-2xl w-full max-w-md overflow-hidden">
                    <div class="px-6 py-4 bg-emerald-700 text-white flex items-center justify-between">
                        <h3 class="font-bold text-base flex items-center gap-2">
                            <i class="ph-bold ph-user-switch"></i>
                            Input Driver Pengganti
                        </h3>
                        <button type="button" @click="replaceDriverModal = false" class="p-1 rounded-lg hover:bg-white/15"><i class="ph-bold ph-x"></i></button>
                    </div>
                    <form method="POST" :action="replaceTarget.actionUrl" class="p-6 space-y-4">
                        @csrf
                        <div class="bg-slate-50 rounded-xl p-3.5 border border-slate-200 text-xs space-y-1">
                            <p class="font-mono font-bold text-spv-blue text-sm" x-text="replaceTarget.plate"></p>
                            <p class="text-rose-600 font-semibold">Driver Sebelumnya: <span x-text="replaceTarget.oldDriver"></span></p>
                        </div>
                        <div>
                            <label class="block text-[11px] font-semibold text-slate-600 mb-1">Nama Driver Pengganti <span class="text-red-500">*</span></label>
                            <input type="text" name="driver_name" x-model="replaceTarget.driverName" required class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200 uppercase">
                        </div>
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="block text-[11px] font-semibold text-slate-600 mb-1">No. KTP Pengganti <span class="text-red-500">*</span></label>
                                <input type="text" name="driver_ktp" x-model="replaceTarget.driverKtp" required class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200 uppercase font-mono">
                            </div>
                            <div>
                                <label class="block text-[11px] font-semibold text-slate-600 mb-1">No. ID Card</label>
                                <input type="text" name="driver_id_card" x-model="replaceTarget.driverIdCard" class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200 uppercase">
                            </div>
                        </div>
                        <div>
                            <label class="block text-[11px] font-semibold text-slate-600 mb-1">No. Telepon</label>
                            <input type="text" name="phone" x-model="replaceTarget.phone" class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200">
                        </div>
                        <div class="flex justify-end gap-2 pt-2 border-t border-slate-100">
                            <button type="button" @click="replaceDriverModal = false" class="px-4 py-2 rounded-xl border border-slate-200 text-xs font-semibold text-slate-600">Batal</button>
                            <button type="submit" class="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold">Simpan Driver Pengganti</button>
                        </div>
                    </form>
                </div>
            </div>
        </template>

        {{-- MODAL BATAL MUAT / BONGKAR --}}
        <div x-cloak x-show="cancelModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/60 backdrop-blur-sm">
            <div @click.away="cancelModal = false" class="bg-white rounded-2xl shadow-2xl w-full max-w-md overflow-hidden">
                <div class="px-6 py-4 bg-red-600 text-white flex items-center justify-between">
                    <h3 class="font-bold text-base flex items-center gap-2">
                        <i class="ph-bold ph-x-circle"></i>
                        <span x-text="cancelTarget.purpose === 'BONGKAR' ? 'Batal Bongkar' : 'Batal Muat'"></span>
                    </h3>
                    <button type="button" @click="cancelModal = false" class="p-1 rounded-lg hover:bg-white/15"><i class="ph-bold ph-x"></i></button>
                </div>
                <form method="POST" :action="cancelTarget.actionUrl" class="p-6 space-y-4">
                    @csrf
                    <div class="bg-slate-50 rounded-xl p-3.5 border border-slate-200 text-xs space-y-1">
                        <p class="font-mono font-bold text-spv-blue text-sm" x-text="cancelTarget.plate"></p>
                        <p class="text-slate-600">Driver: <strong x-text="cancelTarget.driver"></strong></p>
                    </div>
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-600 mb-1">Alasan Pembatalan <span class="text-red-500">*</span></label>
                        <textarea name="notes" rows="2" required placeholder="Misal: KENDARAAN BERMASALAH / DO DIBATALKAN"
                                  class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200 uppercase focus:border-red-500 focus:ring-2 focus:ring-red-200"></textarea>
                    </div>
                    <div class="flex justify-end gap-2 pt-2 border-t border-slate-100">
                        <button type="button" @click="cancelModal = false" class="px-4 py-2 rounded-xl border border-slate-200 text-xs font-semibold text-slate-600">Tutup</button>
                        <button type="submit" class="px-4 py-2 rounded-xl bg-red-600 hover:bg-red-700 text-white text-xs font-bold">Konfirmasi Batal</button>
                    </div>
                </form>
            </div>
        </div>

        {{-- MODAL TAMBAH BANNED ENTRY --}}
        <div x-cloak x-show="openBannedModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/60 backdrop-blur-sm">
            <div @click.away="openBannedModal = false" class="bg-white rounded-2xl shadow-2xl w-full max-w-md overflow-hidden">
                <div class="px-6 py-4 bg-red-600 text-white flex items-center justify-between">
                    <h3 class="font-bold text-base flex items-center gap-2"><i class="ph-bold ph-prohibit"></i> Tambah Banned Entry</h3>
                    <button type="button" @click="openBannedModal = false" class="p-1 rounded-lg hover:bg-white/15"><i class="ph-bold ph-x"></i></button>
                </div>
                <form method="POST" action="{{ route('gate-entry.banned.store') }}" class="p-6 space-y-3.5">
                    @csrf
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-600 mb-1">Nama Driver <span class="text-red-500">*</span></label>
                        <input type="text" name="driver_name" required class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200 uppercase">
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-[11px] font-semibold text-slate-600 mb-1">No. KTP</label>
                            <input type="text" name="driver_ktp" class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200 uppercase font-mono">
                        </div>
                        <div>
                            <label class="block text-[11px] font-semibold text-slate-600 mb-1">No. Polisi</label>
                            <input type="text" name="plate_number" @blur="$el.value = formatPlatNomor($el.value)" class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200 uppercase font-mono">
                        </div>
                    </div>
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-600 mb-1">Transporter</label>
                        <input type="text" name="transporter_name" class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200 uppercase">
                    </div>
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-600 mb-1">Alasan Banned <span class="text-red-500">*</span></label>
                        <textarea name="reason" rows="2" required class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200 uppercase"></textarea>
                    </div>
                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" @click="openBannedModal = false" class="px-4 py-2 rounded-xl border border-slate-200 text-xs font-semibold">Batal</button>
                        <button type="submit" class="px-4 py-2 rounded-xl bg-red-600 hover:bg-red-700 text-white text-xs font-bold">Simpan Banned</button>
                    </div>
                </form>
            </div>
        </div>

        {{-- Modal Import Excel --}}
        <div x-show="openImportModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 backdrop-blur-xs p-4">
            <div @click.away="openImportModal = false" class="bg-white rounded-2xl shadow-2xl w-full max-w-md overflow-hidden">
                <div class="px-6 py-4 bg-spv-blue text-white flex items-center justify-between">
                    <h3 class="text-sm font-bold flex items-center gap-2">
                        <i class="ph-bold ph-microsoft-excel-logo text-lg"></i>
                        Import Excel Gate Entry
                    </h3>
                    <button type="button" @click="openImportModal = false" class="text-white/80 hover:text-white"><i class="ph-bold ph-x text-lg"></i></button>
                </div>
                <form method="POST" action="{{ route('gate-entry.import') }}" enctype="multipart/form-data" class="p-6 space-y-4">
                    @csrf
                    <div class="bg-blue-50 border border-blue-200 rounded-xl p-3 text-[11px] text-blue-800 space-y-1">
                        <p class="font-bold">Ketentuan Format Excel:</p>
                        <p>• Mendukung format file <strong>Data_IN_&amp;_OUT_2026.xlsx</strong> (sheet <em>In Out Transporters</em> &amp; <em>List Banned Entry</em>).</p>
                        <p>• Data duplikat (Nopol + Driver + Jam Masuk sama) akan otomatis dilewati.</p>
                    </div>
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-600 mb-1">Pilih File Excel (.xlsx / .xls) <span class="text-red-500">*</span></label>
                        <input type="file" name="file" accept=".xlsx,.xls" required
                               class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200 bg-slate-50 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-spv-blue file:text-white hover:file:bg-blue-700">
                    </div>
                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" @click="openImportModal = false" class="px-4 py-2 rounded-xl border border-slate-200 text-xs font-semibold">Batal</button>
                        <button type="submit" class="px-4 py-2 rounded-xl bg-spv-blue hover:bg-blue-700 text-white text-xs font-bold">Mulai Import</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        function gateEntryPage() {
            return {
                openImportModal: false,
                checkInModal: {{ $errors->any() || session('banned_alert') ? 'true' : 'false' }},
                checkOutModal: false,
                cancelModal: false,
                banFromEntryModal: false,
                replaceDriverModal: false,
                openBannedModal: false,
                showCoDriver: false,
                isEditMode: false,
                formActionUrl: {{ Js::from(route('gate-entry.store')) }},
                banFromEntryUrl: '',
                banScope: 'driver_only',
                banReason: '',

                noAntriTimbang: {{ Js::from(old('no_antri_timbang', $nextQueueNumber)) }},
                checkedInAt: {{ Js::from(old('checked_in_at', '')) }},
                checkedInBy: {{ Js::from((string) old('checked_in_by', $defaultSecurityId ?? '')) }},
                checkedOutAt: '',
                checkedOutBy: {{ Js::from((string) ($defaultSecurityId ?? '')) }},
                checkInErrors: {},
                checkOutErrors: {},
                isSubmittingCheckIn: false,
                isSubmittingCheckOut: false,
                driverName: {{ Js::from(old('driver_name', '')) }},
                driverKtp: {{ Js::from(old('driver_ktp', '')) }},
                driverIdCard: {{ Js::from(old('driver_id_card', '')) }},
                coDriverName: {{ Js::from(old('co_driver_name', '')) }},
                coDriverKtp: {{ Js::from(old('co_driver_ktp', '')) }},
                coDriverIdCard: {{ Js::from(old('co_driver_id_card', '')) }},
                phone: {{ Js::from(old('phone', '')) }},
                plateNumber: {{ Js::from(old('plate_number', '')) }},
                userCategory: {{ Js::from(old('user_category', '')) }},
                purpose: {{ Js::from(old('purpose', 'MUAT')) }},
                shift: {{ Js::from(old('shift', $defaultShift)) }},
                goodsType: {{ Js::from(old('goods_type', '')) }},
                transporterName: {{ Js::from(old('transporter_name', '')) }},
                supplierCustomer: {{ Js::from(old('supplier_customer', '')) }},
                documentNo: {{ Js::from(old('document_no', '')) }},
                shipmentGroup: {{ Js::from(old('shipment_group', '')) }},
                notes: {{ Js::from(old('notes', '')) }},

                liveBanned: null,
                checkOutTarget: { id: null, plate: '', driver: '', checkedIn: '', duration: '', requiresWb: true, actionUrl: '' },
                cancelTarget: { plate: '', driver: '', purpose: 'MUAT', actionUrl: '' },
                replaceTarget: { plate: '', oldDriver: '', driverName: '', driverKtp: '', driverIdCard: '', phone: '', actionUrl: '' },

                driversMaster: {{ Js::from($dropdowns['drivers']) }},
                vehiclesMaster: {{ Js::from($dropdowns['vehicles']) }},
                goodsMaster: {{ Js::from($dropdowns['goodsTypes']) }},
                categoriesMaster: {{ Js::from($dropdowns['userCategories']) }},

                init() {
                    if (!this.checkedInAt) this.setNowCheckIn();
                    if (this.plateNumber) this.plateNumber = this.formatPlatNomor(this.plateNumber);
                },

                nowWibLocalString() {
                    const now = new Date();
                    const wibOffset = 7 * 60;
                    const utc = now.getTime() + (now.getTimezoneOffset() * 60000);
                    const wib = new Date(utc + (wibOffset * 60000));
                    const pad = (n) => String(n).padStart(2, '0');
                    return `${wib.getFullYear()}-${pad(wib.getMonth() + 1)}-${pad(wib.getDate())}T${pad(wib.getHours())}:${pad(wib.getMinutes())}`;
                },

                setNowCheckIn() {
                    this.checkedInAt = this.nowWibLocalString();
                    const hour = parseInt(this.checkedInAt.slice(11, 13), 10);
                    const min = parseInt(this.checkedInAt.slice(14, 16), 10);
                    const totalMin = hour * 60 + min;
                    this.shift = (totalMin >= 390 && totalMin <= 1109) ? 'DAY' : 'NIGHT';
                },

                setNowCheckOut() {
                    this.checkedOutAt = this.nowWibLocalString();
                },

                openCheckIn() {
                    this.isEditMode = false;
                    this.formActionUrl = {{ Js::from(route('gate-entry.store')) }};
                    this.noAntriTimbang = {{ Js::from($nextQueueNumber) }};
                    this.checkedInBy = {{ Js::from((string) ($defaultSecurityId ?? '')) }};
                    this.driverName = '';
                    this.driverKtp = '';
                    this.driverIdCard = '';
                    this.coDriverName = '';
                    this.coDriverKtp = '';
                    this.coDriverIdCard = '';
                    this.showCoDriver = false;
                    this.phone = '';
                    this.documentNo = '';
                    this.shipmentGroup = '';
                    this.plateNumber = '';
                    this.userCategory = '';
                    this.goodsType = '';
                    this.transporterName = '';
                    this.supplierCustomer = '';
                    this.purpose = 'MUAT';
                    this.notes = '';
                    this.setNowCheckIn();
                    this.liveBanned = null;
                    this.checkInErrors = {};
                    this.isSubmittingCheckIn = false;
                    this.checkInModal = true;
                },

                openEdit(entry) {
                    this.isEditMode = true;
                    this.formActionUrl = entry.actionUrl;
                    this.banFromEntryUrl = entry.banUrl || '';
                    this.noAntriTimbang = entry.noAntriTimbang ?? '';
                    this.checkedInAt = entry.checkedInAt || this.nowWibLocalString();
                    this.checkedInBy = entry.checkedInBy ? String(entry.checkedInBy) : '';
                    this.driverName = entry.driverName || '';
                    this.driverKtp = entry.driverKtp || '';
                    this.driverIdCard = entry.driverIdCard || '';
                    this.coDriverName = entry.coDriverName || '';
                    this.coDriverKtp = entry.coDriverKtp || '';
                    this.coDriverIdCard = entry.coDriverIdCard || '';
                    this.showCoDriver = Boolean(this.coDriverName || this.coDriverKtp || this.coDriverIdCard);
                    this.phone = entry.phone || '';
                    this.documentNo = entry.documentNo || '';
                    this.shipmentGroup = entry.shipmentGroup || '';
                    this.plateNumber = entry.plateNumber ? this.formatPlatNomor(entry.plateNumber) : '';
                    this.userCategory = entry.userCategory || '';
                    this.goodsType = entry.goodsType || '';
                    this.transporterName = entry.transporterName || '';
                    this.supplierCustomer = entry.supplierCustomer || '';
                    this.purpose = entry.purpose || 'MUAT';
                    this.shift = entry.shift || 'DAY';
                    this.notes = entry.notes || '';
                    this.liveBanned = null;
                    this.checkInErrors = {};
                    this.isSubmittingCheckIn = false;
                    this.checkInModal = true;
                },

                openCancel(target) {
                    this.cancelTarget = target;
                    this.cancelModal = true;
                },

                openReplaceDriver(target) {
                    this.replaceTarget = {
                        plate: target.plate,
                        oldDriver: target.oldDriver,
                        driverName: '',
                        driverKtp: '',
                        driverIdCard: '',
                        phone: '',
                        actionUrl: target.actionUrl,
                    };
                    this.replaceDriverModal = true;
                },

                openBanFromEdit() {
                    this.checkInModal = false;
                    this.banScope = 'driver_only';
                    this.banReason = '';
                    this.banFromEntryModal = true;
                },

                openCheckOut(target) {
                    this.checkOutTarget = target;
                    this.setNowCheckOut();
                    this.checkedOutBy = {{ Js::from((string) ($defaultSecurityId ?? '')) }};
                    this.checkOutErrors = {};
                    this.isSubmittingCheckOut = false;
                    this.checkOutModal = true;
                },

                validateCheckIn() {
                    const errors = {};
                    if (!String(this.checkedInAt || '').trim()) errors.checked_in_at = 'Tanggal & Jam Masuk (WIB) wajib diisi.';
                    if (!String(this.checkedInBy || '').trim()) errors.checked_in_by = 'Security (Masuk) wajib dipilih.';
                    if (!String(this.driverName || '').trim()) errors.driver_name = 'Nama Driver wajib diisi.';
                    if (!String(this.driverKtp || '').trim()) errors.driver_ktp = 'No. KTP Driver wajib diisi.';
                    if (!String(this.plateNumber || '').trim()) errors.plate_number = 'No. Polisi wajib diisi.';
                    if (!String(this.userCategory || '').trim()) errors.user_category = 'User (Kategori) wajib dipilih.';
                    if (!String(this.purpose || '').trim()) errors.purpose = 'Tujuan (MUAT / BONGKAR) wajib dipilih.';
                    if (!String(this.shift || '').trim()) errors.shift = 'Shift (DAY / NIGHT) wajib dipilih.';
                    if (!String(this.goodsType || '').trim()) errors.goods_type = 'Jenis Barang wajib diisi.';
                    if (!String(this.transporterName || '').trim()) errors.transporter_name = 'Transporter wajib diisi.';
                    if (!String(this.supplierCustomer || '').trim()) errors.supplier_customer = 'Supplier / Customer wajib diisi.';

                    this.checkInErrors = errors;
                    if (Object.keys(errors).length > 0) {
                        this.$nextTick(() => {
                            if (this.$refs.checkInForm) {
                                this.$refs.checkInForm.scrollTo({ top: 0, behavior: 'smooth' });
                            }
                        });
                        return false;
                    }
                    return true;
                },

                validateCheckOut() {
                    const errors = {};
                    if (!String(this.checkedOutAt || '').trim()) errors.checked_out_at = 'Tanggal & Jam Keluar (WIB) wajib diisi.';
                    if (!String(this.checkedOutBy || '').trim()) errors.checked_out_by = 'Security (Keluar) wajib dipilih.';
                    this.checkOutErrors = errors;
                    return Object.keys(errors).length === 0;
                },

                formatPlatNomor(val) {
                    if (!val) return '';
                    val = String(val).toUpperCase().trim();
                    const cleaned = val.replace(/\s+/g, '');
                    const standardMatch = cleaned.match(/^([A-Z]{1,2})([0-9]{1,4})([A-Z]{0,3})$/);
                    if (standardMatch) {
                        const parts = [standardMatch[1], standardMatch[2]];
                        if (standardMatch[3]) parts.push(standardMatch[3]);
                        return parts.join(' ');
                    }
                    const generalMatch = val.match(/^([A-Z]+)\s*([0-9]+)\s*([A-Z]*)$/);
                    if (generalMatch) {
                        const parts = [generalMatch[1], generalMatch[2]];
                        if (generalMatch[3]) parts.push(generalMatch[3]);
                        return parts.join(' ');
                    }
                    return val.replace(/([A-Z])([0-9])/g, '$1 $2')
                              .replace(/([0-9])([A-Z])/g, '$1 $2')
                              .replace(/\s+/g, ' ')
                              .trim();
                },

                onDriverInput(val) {
                    const upper = String(val).toUpperCase().trim();
                    const match = this.driversMaster.find(d => d.driver_name === upper);
                    if (match) {
                        if (match.driver_ktp) this.driverKtp = match.driver_ktp;
                        if (match.driver_id_card) this.driverIdCard = match.driver_id_card;
                        if (match.phone) this.phone = match.phone;
                        this.checkBanned();
                    }
                },

                onPlateInput(val) {
                    const formatted = this.formatPlatNomor(val);
                    const match = this.vehiclesMaster.find(v => v.plate_number === formatted);
                    if (match) {
                        if (!this.transporterName && match.default_transporter) this.transporterName = match.default_transporter;
                        if (!this.goodsType && match.default_goods_type) this.goodsType = match.default_goods_type;
                    }
                },

                onGoodsInput(val) {
                    const upper = String(val).toUpperCase().trim();
                    const match = this.goodsMaster.find(g => g.name === upper);
                    if (match && match.default_user_category && !this.userCategory) {
                        this.userCategory = match.default_user_category;
                        this.onCategoryChange();
                    }
                },

                onCategoryChange() {
                    const cat = this.categoriesMaster.find(c => c.name === this.userCategory);
                    if (cat) {
                        if (cat.flow_direction === 'outbound') this.purpose = 'MUAT';
                        else if (cat.flow_direction === 'inbound') this.purpose = 'BONGKAR';
                    }
                },

                async checkBanned() {
                    const params = new URLSearchParams({
                        driver_ktp: this.driverKtp || '',
                        plate_number: this.plateNumber || '',
                        driver_name: this.driverName || '',
                    });
                    try {
                        const res = await fetch(`{{ route('gate-entry.check-banned') }}?${params.toString()}`);
                        const json = await res.json();
                        this.liveBanned = json.banned ? json.data : null;
                    } catch (e) {
                        this.liveBanned = null;
                    }
                }
            };
        }
    </script>
</x-layout>
