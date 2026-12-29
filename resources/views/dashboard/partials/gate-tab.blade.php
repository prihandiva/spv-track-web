<div class="space-y-6">
    @php $slaHours = \App\Models\GateEntry::slaHours(); @endphp
    @if(($gateDashboard['overdue_sla_count'] ?? 0) > 0)
        <div class="bg-rose-50 border border-rose-300 text-rose-800 px-4 py-3 rounded-2xl text-xs font-semibold flex items-center justify-between gap-3">
            <div class="flex items-center gap-2.5">
                <i class="ph-fill ph-warning-octagon text-lg text-rose-600 shrink-0 animate-pulse"></i>
                <span><strong>Alert Dwelling Time (&gt; {{ $slaHours }} Jam):</strong> Terdapat <strong>{{ $gateDashboard['overdue_sla_count'] }}</strong> kendaraan aktif berada di dalam SPV lebih dari {{ $slaHours }} jam.</span>
            </div>
            @if(auth()->user()?->canAccessGateEntry())
                <a href="{{ route('gate-entry.index') }}" class="px-3 py-1.5 rounded-lg bg-rose-600 hover:bg-rose-700 text-white text-[11px] font-bold shrink-0">Periksa Gate</a>
            @endif
        </div>
    @endif

    {{-- 1. KPI Cards Gate & WB (6 Cards seperti Outbound) --}}
    <div class="grid grid-cols-2 md:grid-cols-3 xl:grid-cols-6 gap-4">
        <div class="bg-white rounded-2xl p-4 border border-slate-200/80 shadow-sm hover:shadow-md transition-all">
            <div class="flex items-center justify-between mb-2">
                <div class="w-9 h-9 rounded-xl bg-blue-50 text-spv-blue flex items-center justify-center">
                    <i class="ph-fill ph-garage text-lg"></i>
                </div>
                <span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-blue-50 text-spv-blue">Aktif</span>
            </div>
            <p class="text-[11px] font-bold text-slate-500 uppercase tracking-wider">Truk di Dalam SPV</p>
            <p class="text-2xl font-extrabold text-slate-800 mt-0.5">{{ $gateDashboard['in_plant_total'] }}</p>
            <p class="text-[10px] text-slate-400 mt-0.5">
                Antre: <strong>{{ $gateDashboard['waiting_count'] }}</strong> &bull; Siap Keluar: <strong class="text-emerald-600">{{ $gateDashboard['ready_out_count'] }}</strong>
            </p>
        </div>

        <div class="bg-white rounded-2xl p-4 border border-slate-200/80 shadow-sm hover:shadow-md transition-all">
            <div class="flex items-center justify-between mb-2">
                <div class="w-9 h-9 rounded-xl bg-emerald-50 text-spv-green flex items-center justify-center">
                    <i class="ph-fill ph-sign-out text-lg"></i>
                </div>
                <span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-700">Hari Ini</span>
            </div>
            <p class="text-[11px] font-bold text-slate-500 uppercase tracking-wider">Keluar Hari Ini</p>
            <p class="text-2xl font-extrabold text-slate-800 mt-0.5">{{ $gateDashboard['checked_out_today'] }}</p>
            <p class="text-[10px] text-slate-400 mt-0.5">Masuk hari ini: <strong class="text-slate-600">{{ $gateDashboard['checked_in_today'] }}</strong></p>
        </div>

        <div class="bg-white rounded-2xl p-4 border border-slate-200/80 shadow-sm hover:shadow-md transition-all">
            <div class="flex items-center justify-between mb-2">
                <div class="w-9 h-9 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center">
                    <i class="ph-fill ph-arrows-left-right text-lg"></i>
                </div>
                <span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-indigo-50 text-indigo-700">Total</span>
            </div>
            <p class="text-[11px] font-bold text-slate-500 uppercase tracking-wider">Total Lalu Lintas</p>
            <p class="text-2xl font-extrabold text-slate-800 mt-0.5">{{ $gateDashboard['total_all'] }}</p>
            <p class="text-[10px] text-slate-400 mt-0.5">Out: <strong>{{ $gateDashboard['outbound_count'] }}</strong> &bull; In: <strong>{{ $gateDashboard['inbound_count'] }}</strong></p>
        </div>

        <div class="bg-white rounded-2xl p-4 border border-slate-200/80 shadow-sm hover:shadow-md transition-all">
            <div class="flex items-center justify-between mb-2">
                <div class="w-9 h-9 rounded-xl bg-purple-50 text-purple-600 flex items-center justify-center">
                    <i class="ph-fill ph-scales text-lg"></i>
                </div>
                <span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-purple-50 text-purple-700">WB</span>
            </div>
            <p class="text-[11px] font-bold text-slate-500 uppercase tracking-wider">Antrean Timbang WB</p>
            <p class="text-2xl font-extrabold text-slate-800 mt-0.5">{{ $gateDashboard['waiting_wb_in'] + $gateDashboard['waiting_wb_out'] }}</p>
            <p class="text-[10px] text-slate-400 mt-0.5">In: <strong>{{ $gateDashboard['waiting_wb_in'] }}</strong> &bull; Out: <strong>{{ $gateDashboard['waiting_wb_out'] }}</strong></p>
        </div>

        <div class="bg-white rounded-2xl p-4 border border-slate-200/80 shadow-sm hover:shadow-md transition-all">
            <div class="flex items-center justify-between mb-2">
                <div class="w-9 h-9 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center">
                    <i class="ph-fill ph-clock-countdown text-lg"></i>
                </div>
                <span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-amber-50 text-amber-700">Dwell</span>
            </div>
            <p class="text-[11px] font-bold text-slate-500 uppercase tracking-wider">Rata-rata Dwelling</p>
            <p class="text-2xl font-extrabold text-slate-800 mt-0.5">{{ $gateDashboard['avg_dwell_formatted'] }}</p>
            <p class="text-[10px] text-slate-400 mt-0.5">Masuk s/d Keluar SPV</p>
        </div>

        <div class="bg-white rounded-2xl p-4 border border-slate-200/80 shadow-sm hover:shadow-md transition-all">
            <div class="flex items-center justify-between mb-2">
                <div class="w-9 h-9 rounded-xl bg-red-50 text-red-600 flex items-center justify-center">
                    <i class="ph-fill ph-prohibit text-lg"></i>
                </div>
                <span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-red-50 text-red-600">Blokir</span>
            </div>
            <p class="text-[11px] font-bold text-slate-500 uppercase tracking-wider">List Banned Aktif</p>
            <p class="text-2xl font-extrabold text-slate-800 mt-0.5">{{ $gateDashboard['banned_active_count'] }}</p>
            <p class="text-[10px] text-red-500 mt-0.5">Otomatis dicegah Check-In</p>
        </div>
    </div>

    {{-- 2. Alur Operasional & Kamus Status Gate Entry --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
        <div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-sm">
            <div class="flex items-center justify-between pb-3.5 mb-3.5 border-b border-gray-100">
                <div class="flex items-center gap-2.5">
                    <div class="w-8 h-8 rounded-lg flex items-center justify-center text-white" style="background: linear-gradient(135deg, #1a3c6e, #285491);">
                        <i class="ph-bold ph-shield-check text-base"></i>
                    </div>
                    <div>
                        <h3 class="text-sm font-bold text-gray-800 leading-tight">Alur Pos Security &amp; Weighbridge</h3>
                        <p class="text-[10px] text-gray-400">6 langkah kontrol keluar-masuk seluruh kendaraan di SPV</p>
                    </div>
                </div>
                <span class="text-[10px] font-bold px-2.5 py-1 rounded-full bg-blue-50 text-spv-blue border border-blue-100">Gate &bull; Banned &bull; WB</span>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                <div class="flex items-start gap-2.5 p-2.5 rounded-xl bg-slate-50/70 border border-slate-100">
                    <span class="w-6 h-6 rounded-lg bg-red-600 text-white text-[11px] font-bold flex items-center justify-center shrink-0">1</span>
                    <div>
                        <p class="text-xs font-bold text-gray-800">Cek List Banned Driver</p>
                        <p class="text-[10px] text-gray-500 mt-0.5 leading-relaxed">Sistem memblokir otomatis jika KTP, Nopol, atau Nama terdaftar di List Banned.</p>
                    </div>
                </div>
                <div class="flex items-start gap-2.5 p-2.5 rounded-xl bg-slate-50/70 border border-slate-100">
                    <span class="w-6 h-6 rounded-lg bg-spv-blue text-white text-[11px] font-bold flex items-center justify-center shrink-0">2</span>
                    <div>
                        <p class="text-xs font-bold text-gray-800">Check-In &amp; No. Antri</p>
                        <p class="text-[10px] text-gray-500 mt-0.5 leading-relaxed">Nomor antre terisi otomatis per tahun (reset 1 tiap tahun) + master auto-learn.</p>
                    </div>
                </div>
                <div class="flex items-start gap-2.5 p-2.5 rounded-xl bg-slate-50/70 border border-slate-100">
                    <span class="w-6 h-6 rounded-lg bg-teal-600 text-white text-[11px] font-bold flex items-center justify-center shrink-0">3</span>
                    <div>
                        <p class="text-xs font-bold text-gray-800">Penanda Alur Departemen</p>
                        <p class="text-[10px] text-gray-500 mt-0.5 leading-relaxed"><span class="font-semibold">DISPATH</span> (<span class="font-mono">8...</span>) ke Outbound, <span class="font-semibold">RAW MATERIAL</span> (<span class="font-mono">47...</span>) ke Inbound/WB.</p>
                    </div>
                </div>
                <div class="flex items-start gap-2.5 p-2.5 rounded-xl bg-slate-50/70 border border-slate-100">
                    <span class="w-6 h-6 rounded-lg bg-amber-600 text-white text-[11px] font-bold flex items-center justify-center shrink-0">4</span>
                    <div>
                        <p class="text-xs font-bold text-gray-800">Monitoring WB In / Out</p>
                        <p class="text-[10px] text-gray-500 mt-0.5 leading-relaxed">Admin WB mencatat Timbang In &amp; Out; jam timbang tampil langsung di tabel Gate Entry.</p>
                    </div>
                </div>
                <div class="flex items-start gap-2.5 p-2.5 rounded-xl bg-slate-50/70 border border-slate-100">
                    <span class="w-6 h-6 rounded-lg bg-indigo-600 text-white text-[11px] font-bold flex items-center justify-center shrink-0">5</span>
                    <div>
                        <p class="text-xs font-bold text-gray-800">Pre-Check Sebelum Check-Out</p>
                        <p class="text-[10px] text-gray-500 mt-0.5 leading-relaxed">Tombol Check-Out terkunci jika belum WB Out (Inbound) atau Gate Pass belum lengkap (Outbound).</p>
                    </div>
                </div>
                <div class="flex items-start gap-2.5 p-2.5 rounded-xl bg-slate-50/70 border border-slate-100">
                    <span class="w-6 h-6 rounded-lg bg-emerald-600 text-white text-[11px] font-bold flex items-center justify-center shrink-0">6</span>
                    <div>
                        <p class="text-xs font-bold text-gray-800">Check-Out &amp; Export Excel</p>
                        <p class="text-[10px] text-gray-500 mt-0.5 leading-relaxed">Catat jam keluar, foto tiket WB, serta Preview 24 kolom &amp; Export/Import Excel.</p>
                    </div>
                </div>
            </div>
        </div>

        <div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-sm">
            <div class="flex items-center justify-between pb-3.5 mb-3.5 border-b border-gray-100">
                <div class="flex items-center gap-2.5">
                    <div class="w-8 h-8 rounded-lg flex items-center justify-center text-white" style="background: linear-gradient(135deg, #059e3d, #63c384);">
                        <i class="ph-bold ph-bookmarks text-base"></i>
                    </div>
                    <div>
                        <h3 class="text-sm font-bold text-gray-800 leading-tight">Arti Masing-Masing Status Gate</h3>
                        <p class="text-[10px] text-gray-400">Panduan status kendaraan di Pos Security</p>
                    </div>
                </div>
                <span class="text-[10px] font-bold px-2.5 py-1 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-100">Kamus Status</span>
            </div>
            <div class="space-y-2 text-xs">
                @foreach(\App\Models\GateEntry::STATUS_META as $sKey => $sMeta)
                    @php
                        $sDesc = match ($sKey) {
                            \App\Models\GateEntry::STATUS_CHECKED_IN => 'Kendaraan baru Check-In di Pos Security; menunggu approval Admin / diproses.',
                            \App\Models\GateEntry::STATUS_APPROVED => 'Admin Outbound sudah memberi arahan lokasi staging; menunggu Operator mulai.',
                            \App\Models\GateEntry::STATUS_IN_PROCESS => 'Sedang dalam proses Staging (Outbound), Unloading (Inbound), atau Timbang WB.',
                            \App\Models\GateEntry::STATUS_READY_OUT => 'Proses gudang & otorisasi selesai (Gate Pass / BondedZone & WB Out); siap Check-Out.',
                            \App\Models\GateEntry::STATUS_CHECKED_OUT => 'Kendaraan sudah resmi Check-Out meninggalkan area SPV.',
                            \App\Models\GateEntry::STATUS_CANCELLED => 'Dibatalkan (Batal Muat / Batal Bongkar / Banned saat di dalam pabrik).',
                            default => '-',
                        };
                    @endphp
                    <div class="flex items-center gap-3 p-2 rounded-xl bg-slate-50 border border-slate-100">
                        <span class="inline-flex items-center justify-center gap-1.5 px-2.5 py-1 rounded-full text-[10px] font-semibold border {{ $sMeta['badge_class'] }} shrink-0 w-40">
                            <span class="w-1.5 h-1.5 rounded-full {{ $sMeta['dot_class'] }}"></span>
                            {{ $sMeta['label'] }}
                        </span>
                        <p class="text-[11px] text-gray-600">{{ $sDesc }}</p>
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    {{-- 3. HERO CHART MULTI-PERIODE GATE & WB --}}
    <div class="bg-white rounded-3xl p-5 lg:p-6 border border-slate-200/80 shadow-[0_4px_20px_rgba(40,84,145,0.06)]">
        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4 pb-5 border-b border-gray-100">
            <div class="flex items-center gap-2.5">
                <div class="w-8 h-8 rounded-xl bg-blue-50 text-spv-blue flex items-center justify-center font-bold">
                    <i class="ph-fill ph-chart-bar text-lg"></i>
                </div>
                <div>
                    <h2 class="text-base font-extrabold text-gray-800">Tren Arus Kendaraan Pos Security</h2>
                    <p class="text-xs text-gray-400 mt-0.5">Perbandingan kendaraan Check-In vs selesai Check-Out per periode</p>
                </div>
            </div>

            <div class="flex items-center justify-between sm:justify-start gap-2 w-full lg:w-auto">
                <div class="flex items-center overflow-x-auto max-w-full p-1 rounded-xl bg-gray-100 text-xs font-semibold shrink">
                    <button type="button" @click="switchPeriod('harian')" :class="activePeriod === 'harian' ? 'bg-white text-spv-blue shadow-sm' : 'text-gray-500 hover:text-gray-800'" class="px-2.5 sm:px-3 py-1.5 rounded-lg transition-all flex items-center gap-1 font-bold shrink-0 whitespace-nowrap">
                        <i class="ph-bold ph-calendar text-xs"></i><span>Harian</span>
                    </button>
                    <button type="button" @click="switchPeriod('bulanan')" :class="activePeriod === 'bulanan' ? 'bg-white text-spv-blue shadow-sm' : 'text-gray-500 hover:text-gray-800'" class="px-2.5 sm:px-3 py-1.5 rounded-lg transition-all flex items-center gap-1 font-bold shrink-0 whitespace-nowrap">
                        <i class="ph-bold ph-calendar-blank text-xs"></i><span>Bulanan</span>
                    </button>
                    <button type="button" @click="switchPeriod('kuartalan')" :class="activePeriod === 'kuartalan' ? 'bg-white text-spv-blue shadow-sm' : 'text-gray-500 hover:text-gray-800'" class="px-2.5 sm:px-3 py-1.5 rounded-lg transition-all flex items-center gap-1 font-bold shrink-0 whitespace-nowrap">
                        <i class="ph-bold ph-chart-pie-slice text-xs"></i><span>Kuartal</span>
                    </button>
                    <button type="button" @click="switchPeriod('tahunan')" :class="activePeriod === 'tahunan' ? 'bg-white text-spv-blue shadow-sm' : 'text-gray-500 hover:text-gray-800'" class="px-2.5 sm:px-3 py-1.5 rounded-lg transition-all flex items-center gap-1 font-bold shrink-0 whitespace-nowrap">
                        <i class="ph-bold ph-trend-up text-xs"></i><span>Tahunan</span>
                    </button>
                </div>

                <div class="inline-flex p-1 rounded-xl bg-gray-100 text-xs font-semibold shrink-0">
                    <button type="button" @click="toggleChartType('bar')" :class="chartType === 'bar' ? 'bg-white text-spv-blue shadow-sm' : 'text-gray-400 hover:text-gray-800'" class="p-1.5 rounded-lg transition-all" title="Grafik Batang"><i class="ph-bold ph-chart-bar text-sm"></i></button>
                    <button type="button" @click="toggleChartType('line')" :class="chartType === 'line' ? 'bg-white text-spv-blue shadow-sm' : 'text-gray-400 hover:text-gray-800'" class="p-1.5 rounded-lg transition-all" title="Grafik Garis"><i class="ph-bold ph-chart-line text-sm"></i></button>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-2 sm:grid-cols-5 gap-y-3 gap-x-2 my-4 p-3.5 rounded-2xl bg-slate-50/80 border border-slate-100">
            <div class="px-2">
                <p class="text-[10px] font-semibold text-gray-400 uppercase tracking-wider">Periode Aktif</p>
                <p class="text-xs sm:text-sm font-bold text-gray-800 truncate mt-0.5" x-text="currentSummary.badge"></p>
            </div>
            <div class="px-2 border-l border-gray-200/60">
                <p class="text-[10px] font-semibold text-gray-400 uppercase tracking-wider">Total Check-In</p>
                <p class="text-sm sm:text-base font-extrabold text-gray-800 mt-0.5" x-text="currentSummary.total + ' Truk'"></p>
            </div>
            <div class="px-2 border-t pt-2.5 sm:border-t-0 sm:pt-0 sm:border-l border-gray-200/60">
                <p class="text-[10px] font-semibold text-emerald-600 uppercase tracking-wider">Selesai Check-Out</p>
                <p class="text-sm sm:text-base font-extrabold text-emerald-600 mt-0.5" x-text="currentSummary.submitted + ' Truk'"></p>
            </div>
            <div class="px-2 border-t pt-2.5 sm:border-t-0 sm:pt-0 border-l border-gray-200/60">
                <p class="text-[10px] font-semibold text-teal-700 uppercase tracking-wider">Avg Dwelling</p>
                <p class="text-sm sm:text-base font-extrabold text-teal-800 mt-0.5" x-text="currentSummary.lead_time"></p>
            </div>
            <div class="px-2 border-t pt-2.5 sm:border-t-0 sm:pt-0 border-l border-gray-200/60 col-span-2 sm:col-span-1">
                <p class="text-[10px] font-semibold text-spv-blue uppercase tracking-wider">Rasio Keluar</p>
                <p class="text-sm sm:text-base font-extrabold text-spv-blue mt-0.5" x-text="currentSummary.rate + '%'"></p>
            </div>
        </div>

        <div class="relative w-full h-[300px] pt-2"><canvas id="kpiMainChart"></canvas></div>
    </div>

    {{-- 4. GRID CHART PENDUKUNG GATE (4 CHARTS 2x2) --}}
    @php
        $gStatus = $gateDashboard['status_breakdown'];
        $gStatusLegend = [
            ['label' => 'Checked-In', 'val' => $gStatus['checked_in'], 'dot' => 'bg-blue-500'],
            ['label' => 'Disetujui Admin', 'val' => $gStatus['approved'], 'dot' => 'bg-indigo-500'],
            ['label' => 'Sedang Diproses', 'val' => $gStatus['in_process'], 'dot' => 'bg-amber-500'],
            ['label' => 'Siap Keluar', 'val' => $gStatus['ready_out'], 'dot' => 'bg-emerald-500'],
            ['label' => 'Sudah Check-Out', 'val' => $gStatus['checked_out'], 'dot' => 'bg-slate-600'],
            ['label' => 'Dibatalkan', 'val' => $gStatus['cancelled'], 'dot' => 'bg-red-500'],
        ];
    @endphp
    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
        <div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-sm flex flex-col justify-between">
            <div>
                <h3 class="text-xs font-bold text-slate-800 uppercase tracking-wider">Distribusi Status Kendaraan Gate</h3>
                <p class="text-[11px] text-slate-400 mb-3">Sebaran posisi status seluruh armada yang tercatat di Pos Security</p>
                <div class="relative h-48 flex items-center justify-center">
                    <canvas id="gateStatusDonutChart"></canvas>
                    <div class="absolute inset-0 flex flex-col items-center justify-center pointer-events-none">
                        <span class="text-2xl font-extrabold text-slate-800">{{ $gateDashboard['total_all'] }}</span>
                        <span class="text-[10px] font-bold text-slate-400 uppercase">Total Gate</span>
                    </div>
                </div>
            </div>
            <div class="pt-3 mt-3 border-t border-slate-100 grid grid-cols-2 gap-x-4 gap-y-1 text-[11px]">
                @foreach($gStatusLegend as $leg)
                    <div class="flex items-center justify-between">
                        <span class="flex items-center gap-1.5 text-slate-600"><span class="w-2 h-2 rounded-full {{ $leg['dot'] }}"></span>{{ $leg['label'] }}</span>
                        <strong class="text-slate-800">{{ $leg['val'] }}</strong>
                    </div>
                @endforeach
            </div>
        </div>

        <div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-sm">
            <h3 class="text-xs font-bold text-slate-800 uppercase tracking-wider">Komposisi Kategori / Departemen</h3>
            <p class="text-[11px] text-slate-400 mb-3">Perbandingan arus kendaraan DISPATH, RAW MATERIAL, B3, STORE, dll.</p>
            <div class="h-60"><canvas id="gateCategoryChart"></canvas></div>
        </div>

        <div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-sm">
            <h3 class="text-xs font-bold text-slate-800 uppercase tracking-wider">Top Transporter / Ekspedisi</h3>
            <p class="text-[11px] text-slate-400 mb-3">Perusahaan angkutan yang paling sering masuk ke SPV</p>
            <div class="h-56"><canvas id="gateTopTransportersChart"></canvas></div>
        </div>

        <div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-sm">
            <h3 class="text-xs font-bold text-slate-800 uppercase tracking-wider">Tujuan Kunjungan (Muat vs Bongkar)</h3>
            <p class="text-[11px] text-slate-400 mb-3">Proporsi aktivitas muat barang, bongkar, maupun keperluan lain</p>
            <div class="h-56"><canvas id="gatePurposeChart"></canvas></div>
        </div>
    </div>

    {{-- 5. CHARTS JAM, DWELLING & SHIFT --}}
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-4">
        <div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-sm">
            <h3 class="text-xs font-bold text-slate-800 uppercase tracking-wider">Jam Kedatangan Truk (WIB)</h3>
            <p class="text-[11px] text-slate-400 mb-3">Distribusi jumlah truk masuk per jam (00:00 - 23:00)</p>
            <div class="h-56"><canvas id="gateHourlyChart"></canvas></div>
        </div>

        <div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-sm">
            <h3 class="text-xs font-bold text-slate-800 uppercase tracking-wider">Rata-rata Waktu di SPV (Menit)</h3>
            <p class="text-[11px] text-slate-400 mb-3">Per kategori / departemen</p>
            <div class="h-56"><canvas id="gateDwellChart"></canvas></div>
        </div>

        <div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-sm">
            <div class="flex items-center justify-between mb-3">
                <div>
                    <h3 class="text-xs font-bold text-slate-800 uppercase tracking-wider">Kedatangan Day vs Night</h3>
                    <p class="text-[11px] text-slate-400">Day: {{ $gateDashboard['charts']['total_day'] }} &bull; Night: {{ $gateDashboard['charts']['total_night'] }}</p>
                </div>
            </div>
            <div class="h-56"><canvas id="gateShiftChart"></canvas></div>
        </div>
    </div>

    {{-- Recent Gate Entries --}}
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between">
            <div>
                <h3 class="text-sm font-bold text-slate-800">Lalu Lintas Pos Security Terbaru</h3>
                <p class="text-[11px] text-slate-500">Ringkasan kendaraan masuk dan keluar di seluruh area SPV.</p>
            </div>
            @if(auth()->user()?->canAccessGateEntry())
                <a href="{{ route('gate-entry.index') }}" class="px-3.5 py-2 rounded-xl bg-spv-blue hover:bg-blue-700 text-white text-xs font-semibold">
                    Buka Gate Entry
                </a>
            @endif
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs">
                <thead>
                    <tr class="bg-slate-50 border-b border-slate-200 text-[10px] font-bold uppercase tracking-wider text-slate-500">
                        <th class="px-4 py-3">Antri / Masuk</th>
                        <th class="px-4 py-3">Nopol &amp; Driver</th>
                        <th class="px-4 py-3">Kategori / Barang</th>
                        <th class="px-4 py-3">Tujuan</th>
                        <th class="px-4 py-3">Status &amp; Durasi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($gateDashboard['recent'] as $item)
                        @php $gMeta = $item->status_meta; @endphp
                        <tr class="hover:bg-slate-50/70">
                            <td class="px-4 py-3 whitespace-nowrap">
                                <p class="font-mono font-bold text-slate-800">#{{ $item->no_antri_timbang ?: '-' }}</p>
                                <p class="text-[11px] text-slate-500">{{ $item->checked_in_at?->timezone('Asia/Jakarta')->format('d/m H:i') ?? '-' }}</p>
                            </td>
                            <td class="px-4 py-3">
                                <p class="font-mono font-bold text-slate-800">{{ $item->plate_number }}</p>
                                <p class="text-[11px] text-slate-500">{{ $item->driver_summary }}</p>
                            </td>
                            <td class="px-4 py-3">
                                <span class="px-1.5 py-0.5 rounded bg-slate-100 text-slate-700 text-[10px] font-bold">{{ $item->user_category }}</span>
                                <p class="font-semibold text-slate-700 mt-0.5">{{ $item->goods_type }}</p>
                            </td>
                            <td class="px-4 py-3 font-semibold text-slate-700">{{ $item->purpose }}</td>
                            <td class="px-4 py-3 whitespace-nowrap">
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold border {{ $gMeta['badge_class'] }}">{{ $gMeta['label'] }}</span>
                                <p class="text-[10px] text-slate-400 font-mono mt-0.5">{{ $item->dwelling_formatted }}</p>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-4 py-10 text-center text-slate-400">Belum ada data Gate Entry.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
