<div class="space-y-6">
    @php $slaHours = \App\Models\GateEntry::slaHours(); @endphp
    @if(($inboundDashboard['overdue_sla_count'] ?? 0) > 0 || ($inboundDashboard['bonded_flagged'] ?? 0) > 0)
        <div class="space-y-2">
            @if(($inboundDashboard['overdue_sla_count'] ?? 0) > 0)
                <div class="bg-rose-50 border border-rose-300 text-rose-800 px-4 py-3 rounded-2xl text-xs font-semibold flex items-center justify-between gap-3">
                    <div class="flex items-center gap-2.5">
                        <i class="ph-fill ph-warning-octagon text-lg text-rose-600 shrink-0 animate-pulse"></i>
                        <span><strong>Alert Dwelling Time Inbound (&gt; {{ $slaHours }} Jam):</strong> Terdapat <strong>{{ $inboundDashboard['overdue_sla_count'] }}</strong> truk Inbound berada di dalam SPV lebih dari {{ $slaHours }} jam.</span>
                    </div>
                    <a href="{{ route('inbound.index') }}" class="px-3 py-1.5 rounded-lg bg-rose-600 hover:bg-rose-700 text-white text-[11px] font-bold shrink-0">Lihat Inbound</a>
                </div>
            @endif
            @if(($inboundDashboard['bonded_flagged'] ?? 0) > 0)
                <div class="bg-amber-50 border border-amber-300 text-amber-900 px-4 py-3 rounded-2xl text-xs font-semibold flex items-center justify-between gap-3">
                    <div class="flex items-center gap-2.5">
                        <i class="ph-fill ph-flag-banner text-lg text-amber-600 shrink-0"></i>
                        <span><strong>Alert BondedZone:</strong> Ada <strong>{{ $inboundDashboard['bonded_flagged'] }}</strong> truk berstatus <strong>Pending (Merah)</strong> / <strong>Reject (Hitam)</strong> yang memerlukan tindak lanjut.</span>
                    </div>
                    <a href="{{ route('inbound.index', ['tab' => 'bonded']) }}" class="px-3 py-1.5 rounded-lg bg-amber-600 hover:bg-amber-700 text-white text-[11px] font-bold shrink-0">Review BondedZone</a>
                </div>
            @endif
        </div>
    @endif

    {{-- 1. KPI Cards Inbound (6 Cards seperti Outbound) --}}
    <div class="grid grid-cols-2 md:grid-cols-3 xl:grid-cols-6 gap-4">
        <div class="bg-white rounded-2xl p-4 border border-slate-200/80 shadow-sm hover:shadow-md transition-all">
            <div class="flex items-center justify-between mb-2">
                <div class="w-9 h-9 rounded-xl bg-blue-50 text-spv-blue flex items-center justify-center">
                    <i class="ph-fill ph-truck text-lg"></i>
                </div>
                <span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-blue-50 text-spv-blue">Aktif</span>
            </div>
            <p class="text-[11px] font-bold text-slate-500 uppercase tracking-wider">Inbound di Dalam SPV</p>
            <p class="text-2xl font-extrabold text-slate-800 mt-0.5">{{ $inboundDashboard['active_count'] }}</p>
            <p class="text-[10px] text-slate-400 mt-0.5">Masuk hari ini: <strong class="text-slate-600">{{ $inboundDashboard['today_count'] }}</strong></p>
        </div>

        <div class="bg-white rounded-2xl p-4 border border-slate-200/80 shadow-sm hover:shadow-md transition-all">
            <div class="flex items-center justify-between mb-2">
                <div class="w-9 h-9 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center">
                    <i class="ph-fill ph-scales text-lg"></i>
                </div>
                <span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-amber-50 text-amber-700">WB Out</span>
            </div>
            <p class="text-[11px] font-bold text-slate-500 uppercase tracking-wider">Tunggu Timbang Out</p>
            <p class="text-2xl font-extrabold text-slate-800 mt-0.5">{{ $inboundDashboard['waiting_wb_out'] }}</p>
            <p class="text-[10px] text-amber-600 mt-0.5">Di luar PULP (bebas WB)</p>
        </div>

        <div class="bg-white rounded-2xl p-4 border border-slate-200/80 shadow-sm hover:shadow-md transition-all">
            <div class="flex items-center justify-between mb-2">
                <div class="w-9 h-9 rounded-xl bg-purple-50 text-purple-600 flex items-center justify-center">
                    <i class="ph-fill ph-stamp text-lg"></i>
                </div>
                <span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-purple-50 text-purple-700">Bonded</span>
            </div>
            <p class="text-[11px] font-bold text-slate-500 uppercase tracking-wider">Antrean BondedZone</p>
            <p class="text-2xl font-extrabold text-slate-800 mt-0.5">{{ $inboundDashboard['pending_bonded'] }}</p>
            <p class="text-[10px] text-slate-400 mt-0.5">
                Hijau: <strong class="text-emerald-600">{{ $inboundDashboard['bonded_approved'] }}</strong> &bull;
                Merah/Htm: <strong class="text-red-600">{{ $inboundDashboard['bonded_flagged'] }}</strong>
            </p>
        </div>

        <div class="bg-white rounded-2xl p-4 border border-slate-200/80 shadow-sm hover:shadow-md transition-all">
            <div class="flex items-center justify-between mb-2">
                <div class="w-9 h-9 rounded-xl bg-emerald-50 text-spv-green flex items-center justify-center">
                    <i class="ph-fill ph-check-circle text-lg"></i>
                </div>
                <span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-700">{{ $inboundDashboard['bonded_approval_rate'] }}%</span>
            </div>
            <p class="text-[11px] font-bold text-slate-500 uppercase tracking-wider">Selesai Check-Out</p>
            <p class="text-2xl font-extrabold text-slate-800 mt-0.5">{{ $inboundDashboard['completed_count'] }}</p>
            <p class="text-[10px] text-slate-400 mt-0.5">dari <strong class="text-slate-600">{{ $inboundDashboard['total_count'] }}</strong> total Inbound</p>
        </div>

        <div class="bg-white rounded-2xl p-4 border border-slate-200/80 shadow-sm hover:shadow-md transition-all">
            <div class="flex items-center justify-between mb-2">
                <div class="w-9 h-9 rounded-xl bg-teal-50 text-teal-700 flex items-center justify-center">
                    <i class="ph-fill ph-timer text-lg"></i>
                </div>
                <span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-teal-50 text-teal-700">Dwell</span>
            </div>
            <p class="text-[11px] font-bold text-slate-500 uppercase tracking-wider">Rata-rata Waktu SPV</p>
            <p class="text-2xl font-extrabold text-slate-800 mt-0.5">{{ $inboundDashboard['avg_dwell_formatted'] }}</p>
            <p class="text-[10px] text-slate-400 mt-0.5">Check-In s/d Check-Out</p>
        </div>

        <div class="bg-white rounded-2xl p-4 border border-slate-200/80 shadow-sm hover:shadow-md transition-all">
            <div class="flex items-center justify-between mb-2">
                <div class="w-9 h-9 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center">
                    <i class="ph-fill ph-hourglass-medium text-lg"></i>
                </div>
                <span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-indigo-50 text-indigo-700">Timbang</span>
            </div>
            <p class="text-[11px] font-bold text-slate-500 uppercase tracking-wider">Rata-rata Durasi WB</p>
            <p class="text-2xl font-extrabold text-slate-800 mt-0.5">{{ $inboundDashboard['avg_wb_formatted'] }}</p>
            <p class="text-[10px] text-slate-400 mt-0.5">PULP bebas WB: <strong class="text-indigo-600">{{ $inboundDashboard['pulp_free_wb_count'] }}</strong></p>
        </div>
    </div>

    {{-- 2. Alur Operasional & Kamus Status Inbound --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
        <div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-sm">
            <div class="flex items-center justify-between pb-3.5 mb-3.5 border-b border-gray-100">
                <div class="flex items-center gap-2.5">
                    <div class="w-8 h-8 rounded-lg flex items-center justify-center text-white" style="background: linear-gradient(135deg, #1a3c6e, #285491);">
                        <i class="ph-bold ph-flow-arrow text-base"></i>
                    </div>
                    <div>
                        <h3 class="text-sm font-bold text-gray-800 leading-tight">Alur Operasional Inbound</h3>
                        <p class="text-[10px] text-gray-400">6 langkah penerimaan Raw Material hingga keluar SPV</p>
                    </div>
                </div>
                <span class="text-[10px] font-bold px-2.5 py-1 rounded-full bg-blue-50 text-spv-blue border border-blue-100">WB &bull; Unloading &bull; BondedZone</span>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                <div class="flex items-start gap-2.5 p-2.5 rounded-xl bg-slate-50/70 border border-slate-100">
                    <span class="w-6 h-6 rounded-lg bg-spv-blue text-white text-[11px] font-bold flex items-center justify-center shrink-0">1</span>
                    <div>
                        <p class="text-xs font-bold text-gray-800">Security Check-In</p>
                        <p class="text-[10px] text-gray-500 mt-0.5 leading-relaxed">Catat truk masuk (wajib KTP &amp; No. PO awalan <span class="font-mono">47...</span>) serta cek List Banned.</p>
                    </div>
                </div>
                <div class="flex items-start gap-2.5 p-2.5 rounded-xl bg-slate-50/70 border border-slate-100">
                    <span class="w-6 h-6 rounded-lg bg-amber-600 text-white text-[11px] font-bold flex items-center justify-center shrink-0">2</span>
                    <div>
                        <p class="text-xs font-bold text-gray-800">Timbang In (Admin WB)</p>
                        <p class="text-[10px] text-gray-500 mt-0.5 leading-relaxed">Admin WB klik Timbang In di menu Weighbridge (khusus <span class="font-semibold">PULP</span> bebas WB).</p>
                    </div>
                </div>
                <div class="flex items-start gap-2.5 p-2.5 rounded-xl bg-slate-50/70 border border-slate-100">
                    <span class="w-6 h-6 rounded-lg bg-teal-600 text-white text-[11px] font-bold flex items-center justify-center shrink-0">3</span>
                    <div>
                        <p class="text-xs font-bold text-gray-800">Unloading &amp; 3 Foto (Operator)</p>
                        <p class="text-[10px] text-gray-500 mt-0.5 leading-relaxed">Input PO, No. SJ, Quantity, serta foto segel, SJ, &amp; segel Bea Cukai.</p>
                    </div>
                </div>
                <div class="flex items-start gap-2.5 p-2.5 rounded-xl bg-slate-50/70 border border-slate-100">
                    <span class="w-6 h-6 rounded-lg bg-purple-600 text-white text-[11px] font-bold flex items-center justify-center shrink-0">4</span>
                    <div>
                        <p class="text-xs font-bold text-gray-800">Approval BondedZone</p>
                        <p class="text-[10px] text-gray-500 mt-0.5 leading-relaxed">Review foto dengan status Approve (Hijau), Pending (Merah), atau Reject (Hitam).</p>
                    </div>
                </div>
                <div class="flex items-start gap-2.5 p-2.5 rounded-xl bg-slate-50/70 border border-slate-100">
                    <span class="w-6 h-6 rounded-lg bg-emerald-600 text-white text-[11px] font-bold flex items-center justify-center shrink-0">5</span>
                    <div>
                        <p class="text-xs font-bold text-gray-800">Timbang Out (Admin WB)</p>
                        <p class="text-[10px] text-gray-500 mt-0.5 leading-relaxed">Admin WB klik Timbang Out setelah bongkar selesai agar truk siap keluar.</p>
                    </div>
                </div>
                <div class="flex items-start gap-2.5 p-2.5 rounded-xl bg-slate-50/70 border border-slate-100">
                    <span class="w-6 h-6 rounded-lg bg-slate-700 text-white text-[11px] font-bold flex items-center justify-center shrink-0">6</span>
                    <div>
                        <p class="text-xs font-bold text-gray-800">Security Check-Out</p>
                        <p class="text-[10px] text-gray-500 mt-0.5 leading-relaxed">Pos Security memverifikasi status Timbang Out WB lalu melakukan Check-Out.</p>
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
                        <h3 class="text-sm font-bold text-gray-800 leading-tight">Arti Status Inbound &amp; BondedZone</h3>
                        <p class="text-[10px] text-gray-400">Panduan status pemeriksaan segel &amp; timbangan WB</p>
                    </div>
                </div>
                <span class="text-[10px] font-bold px-2.5 py-1 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-100">Kamus Status</span>
            </div>
            <div class="space-y-2.5 text-xs">
                <div class="flex items-center gap-3 p-2 rounded-xl bg-slate-50 border border-slate-100">
                    <span class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-slate-100 text-slate-700 border border-slate-300 shrink-0 w-36 text-center">Menunggu BondedZone</span>
                    <p class="text-[11px] text-gray-600">Operator sudah input SJ, Qty, &amp; 3 foto; menunggu review petugas BondedZone.</p>
                </div>
                <div class="flex items-center gap-3 p-2 rounded-xl bg-slate-50 border border-slate-100">
                    <span class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800 border border-emerald-300 shrink-0 w-36 text-center">Approve (Hijau)</span>
                    <p class="text-[11px] text-gray-600">Dokumen &amp; segel sesuai; truk boleh lanjut Timbang Out dan Check-Out.</p>
                </div>
                <div class="flex items-center gap-3 p-2 rounded-xl bg-slate-50 border border-slate-100">
                    <span class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-red-100 text-red-800 border border-red-300 shrink-0 w-36 text-center">Pending (Merah)</span>
                    <p class="text-[11px] text-gray-600">Ditunda oleh BondedZone karena perlu klarifikasi/perbaikan (disertai alasan).</p>
                </div>
                <div class="flex items-center gap-3 p-2 rounded-xl bg-slate-50 border border-slate-100">
                    <span class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-slate-900 text-white border border-slate-900 shrink-0 w-36 text-center">Reject (Hitam)</span>
                    <p class="text-[11px] text-gray-600">Ditolak oleh BondedZone karena ketidaksesuaian segel/dokumen (disertai alasan).</p>
                </div>
                <div class="flex items-center gap-3 p-2 rounded-xl bg-slate-50 border border-slate-100">
                    <span class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-amber-50 text-amber-700 border border-amber-200 shrink-0 w-36 text-center">Tunggu WB Out</span>
                    <p class="text-[11px] text-gray-600">Tombol Check-Out terkunci otomatis sebelum Admin WB mencatat Timbang Out.</p>
                </div>
            </div>
        </div>
    </div>

    {{-- 3. HERO CHART MULTI-PERIODE INBOUND --}}
    <div class="bg-white rounded-3xl p-5 lg:p-6 border border-slate-200/80 shadow-[0_4px_20px_rgba(40,84,145,0.06)]">
        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4 pb-5 border-b border-gray-100">
            <div class="flex items-center gap-2.5">
                <div class="w-8 h-8 rounded-xl bg-blue-50 text-spv-blue flex items-center justify-center font-bold">
                    <i class="ph-fill ph-chart-bar text-lg"></i>
                </div>
                <div>
                    <h2 class="text-base font-extrabold text-gray-800">Tren Volume &amp; Penyelesaian Inbound</h2>
                    <p class="text-xs text-gray-400 mt-0.5">Perbandingan truk Inbound masuk vs selesai Check-Out per periode</p>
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
                <p class="text-[10px] font-semibold text-gray-400 uppercase tracking-wider">Total Masuk</p>
                <p class="text-sm sm:text-base font-extrabold text-gray-800 mt-0.5" x-text="currentSummary.total + ' Truk'"></p>
            </div>
            <div class="px-2 border-t pt-2.5 sm:border-t-0 sm:pt-0 sm:border-l border-gray-200/60">
                <p class="text-[10px] font-semibold text-emerald-600 uppercase tracking-wider">Selesai Check-Out</p>
                <p class="text-sm sm:text-base font-extrabold text-emerald-600 mt-0.5" x-text="currentSummary.submitted + ' Truk'"></p>
            </div>
            <div class="px-2 border-t pt-2.5 sm:border-t-0 sm:pt-0 border-l border-gray-200/60">
                <p class="text-[10px] font-semibold text-teal-700 uppercase tracking-wider">Avg Waktu di SPV</p>
                <p class="text-sm sm:text-base font-extrabold text-teal-800 mt-0.5" x-text="currentSummary.lead_time"></p>
            </div>
            <div class="px-2 border-t pt-2.5 sm:border-t-0 sm:pt-0 border-l border-gray-200/60 col-span-2 sm:col-span-1">
                <p class="text-[10px] font-semibold text-spv-blue uppercase tracking-wider">Rasio Selesai</p>
                <p class="text-sm sm:text-base font-extrabold text-spv-blue mt-0.5" x-text="currentSummary.rate + '%'"></p>
            </div>
        </div>

        <div class="relative w-full h-[300px] pt-2"><canvas id="kpiMainChart"></canvas></div>
    </div>

    {{-- 4. GRID CHART PENDUKUNG INBOUND (3+3) --}}
    @php
        $inbStatus = $inboundDashboard['status_breakdown'];
        $inbStatusLegend = [
            ['label' => 'Belum Input Unloading', 'val' => $inbStatus['waiting_unloading'], 'dot' => 'bg-slate-400'],
            ['label' => 'Menunggu Review BZ', 'val' => $inbStatus['pending_review'], 'dot' => 'bg-purple-600'],
            ['label' => 'Approve (Hijau)', 'val' => $inbStatus['bonded_approved'], 'dot' => 'bg-emerald-600'],
            ['label' => 'Pending (Merah)', 'val' => $inbStatus['bonded_pending'], 'dot' => 'bg-red-600'],
            ['label' => 'Reject (Hitam)', 'val' => $inbStatus['bonded_rejected'], 'dot' => 'bg-slate-900'],
        ];
    @endphp
    <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
        <div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-sm flex flex-col justify-between">
            <div>
                <h3 class="text-xs font-bold text-slate-800 uppercase tracking-wider">Distribusi Status BondedZone</h3>
                <p class="text-[11px] text-slate-400 mb-3">Sebaran unloading &amp; keputusan segel Bea Cukai</p>
                <div class="relative h-44 flex items-center justify-center">
                    <canvas id="inboundStatusDonutChart"></canvas>
                    <div class="absolute inset-0 flex flex-col items-center justify-center pointer-events-none">
                        <span class="text-xl font-extrabold text-slate-800">{{ $inboundDashboard['total_count'] }}</span>
                        <span class="text-[9px] font-bold text-slate-400 uppercase">Total</span>
                    </div>
                </div>
            </div>
            <div class="pt-3 mt-3 border-t border-slate-100 space-y-1 text-[11px]">
                @foreach($inbStatusLegend as $leg)
                    <div class="flex items-center justify-between">
                        <span class="flex items-center gap-1.5 text-slate-600"><span class="w-2 h-2 rounded-full {{ $leg['dot'] }}"></span>{{ $leg['label'] }}</span>
                        <strong class="text-slate-800">{{ $leg['val'] }}</strong>
                    </div>
                @endforeach
            </div>
        </div>

        <div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-sm">
            <h3 class="text-xs font-bold text-slate-800 uppercase tracking-wider">Top Jenis Barang Inbound</h3>
            <p class="text-[11px] text-slate-400 mb-3">Komposisi material yang paling sering masuk</p>
            <div class="h-56"><canvas id="inboundTopGoodsChart"></canvas></div>
        </div>

        <div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-sm">
            <h3 class="text-xs font-bold text-slate-800 uppercase tracking-wider">Top Supplier Inbound</h3>
            <p class="text-[11px] text-slate-400 mb-3">Vendor / supplier dengan frekuensi kedatangan tertinggi</p>
            <div class="h-56"><canvas id="inboundTopSuppliersChart"></canvas></div>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-4">
        <div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-sm">
            <h3 class="text-xs font-bold text-slate-800 uppercase tracking-wider">Jam Kedatangan Truk Inbound (WIB)</h3>
            <p class="text-[11px] text-slate-400 mb-3">Distribusi jumlah truk datang per jam</p>
            <div class="h-56"><canvas id="inboundHourlyChart"></canvas></div>
        </div>

        <div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-sm">
            <h3 class="text-xs font-bold text-slate-800 uppercase tracking-wider">Rata-rata Waktu di SPV (Menit)</h3>
            <p class="text-[11px] text-slate-400 mb-3">Berdasarkan jenis barang Inbound</p>
            <div class="h-56"><canvas id="inboundDwellChart"></canvas></div>
        </div>

        <div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-sm">
            <div class="flex items-center justify-between mb-3">
                <div>
                    <h3 class="text-xs font-bold text-slate-800 uppercase tracking-wider">Barang Sering Datang (Day vs Night)</h3>
                    <p class="text-[11px] text-slate-400">Day: {{ $inboundDashboard['charts']['total_day'] }} &bull; Night: {{ $inboundDashboard['charts']['total_night'] }}</p>
                </div>
            </div>
            <div class="h-56"><canvas id="inboundShiftChart"></canvas></div>
        </div>
    </div>

    {{-- Recent Inbound Trucks --}}
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between">
            <div>
                <h3 class="text-sm font-bold text-slate-800">Aktivitas Inbound Terbaru</h3>
                <p class="text-[11px] text-slate-500">Status timbang WB, unloading operator, dan keputusan BondedZone.</p>
            </div>
            <a href="{{ route('inbound.index') }}" class="px-3.5 py-2 rounded-xl bg-spv-blue hover:bg-blue-700 text-white text-xs font-semibold">
                Buka Halaman Inbound
            </a>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs">
                <thead>
                    <tr class="bg-slate-50 border-b border-slate-200 text-[10px] font-bold uppercase tracking-wider text-slate-500">
                        <th class="px-4 py-3">Nopol &amp; Driver</th>
                        <th class="px-4 py-3">Barang &amp; Supplier</th>
                        <th class="px-4 py-3">Timbang WB</th>
                        <th class="px-4 py-3">SJ &amp; Qty</th>
                        <th class="px-4 py-3">BondedZone</th>
                        <th class="px-4 py-3">Status Gate</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($inboundDashboard['recent'] as $item)
                        @php
                            $inb = $item->inboundEntry;
                            $gMeta = $item->status_meta;
                            $bMeta = $inb?->bonded_meta;
                        @endphp
                        <tr class="hover:bg-slate-50/70">
                            <td class="px-4 py-3">
                                <p class="font-mono font-bold text-slate-800">{{ $item->plate_number }}</p>
                                <p class="text-[11px] text-slate-500">{{ $item->driver_summary }}</p>
                            </td>
                            <td class="px-4 py-3">
                                <p class="font-semibold text-slate-800">{{ $item->goods_type }}</p>
                                <p class="text-[11px] text-slate-500">{{ $item->supplier_customer ?: '-' }}</p>
                            </td>
                            <td class="px-4 py-3 font-mono text-[11px]">
                                @if(! $item->requiresWeighBridgeTicket())
                                    <span class="text-emerald-700 font-semibold">Bebas WB</span>
                                @else
                                    <span>In: {{ $item->wb_in_at?->timezone('Asia/Jakarta')->format('H:i') ?? '-' }}</span>
                                    <span class="mx-1 text-slate-300">|</span>
                                    <span>Out: {{ $item->wb_out_at?->timezone('Asia/Jakarta')->format('H:i') ?? 'Belum' }}</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-[11px]">
                                @if($inb)
                                    <p class="font-mono font-semibold">{{ $inb->surat_jalan_no }}</p>
                                    <p class="text-slate-500">{{ $inb->quantity }}</p>
                                @else
                                    <span class="text-slate-400">Belum input</span>
                                @endif
                            </td>
                            <td class="px-4 py-3">
                                @if($bMeta)
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold border {{ $bMeta['badge_class'] }}">{{ $bMeta['label'] }}</span>
                                @else
                                    <span class="text-slate-400">-</span>
                                @endif
                            </td>
                            <td class="px-4 py-3">
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold border {{ $gMeta['badge_class'] }}">{{ $gMeta['label'] }}</span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-4 py-10 text-center text-slate-400">Belum ada data Inbound.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
