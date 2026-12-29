<x-layout title="Papan Staging (TV Monitor)">
    <div id="fids-board"
         x-data="stagingBoardApp({{ Js::from($rows) }}, {{ Js::from($summary) }}, {{ Js::from($scope) }}, {{ Js::from($area ?? 'outbound') }})"
         x-init="init()"
         class="rounded-2xl sm:rounded-3xl overflow-hidden border border-slate-800 shadow-2xl bg-[#0b1220] text-slate-100 flex flex-col"
         :class="isFullscreen ? 'h-screen w-screen rounded-none border-none' : 'h-[82vh]'">

        <!-- Top Airport-Style Board Header -->
        <div class="px-5 py-4 bg-gradient-to-r from-[#0f172a] via-[#13223d] to-[#0f172a] border-b border-slate-700/80 flex flex-col lg:flex-row lg:items-center justify-between gap-4 shrink-0">
            <div class="flex items-center gap-3.5">
                @if(!empty($motherCompanyLogoUrl))
                    <img src="{{ $motherCompanyLogoUrl }}" alt="{{ $motherCompanyName ?? 'Logo' }}" class="max-w-[140px] w-auto object-contain rounded-xl bg-white p-1.5 shrink-0" style="max-height: {{ min(40, (int) ($logoMaxHeightWeb ?? 36)) }}px;">
                @endif
                <div>
                    <div class="flex items-center gap-2">
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[10px] font-black tracking-widest uppercase bg-emerald-500/20 text-emerald-300 border border-emerald-500/40">
                            <span class="w-2 h-2 rounded-full bg-emerald-400 animate-pulse"></span>
                            LIVE SCHEDULE
                        </span>
                        <span class="text-xs text-slate-400 font-semibold">{{ $companyName ?? 'PT. South Pacific Viscose' }}</span>
                    </div>
                    <h1 class="text-lg sm:text-2xl font-black tracking-tight text-white mt-0.5">
                        PAPAN INFORMASI STAGING &amp; LOGISTIK
                    </h1>
                </div>
            </div>

            <!-- Area Tabs + Clock + Controls -->
            <div class="flex flex-wrap items-center gap-2.5">
                <div class="inline-flex rounded-xl bg-slate-900 border border-slate-700 p-1">
                    <button type="button" @click="setArea('outbound')"
                            :class="area === 'outbound' ? 'bg-emerald-600 text-white' : 'text-slate-400 hover:text-white'"
                            class="px-3 py-1.5 rounded-lg text-xs font-bold transition-all cursor-pointer">
                        Outbound
                    </button>
                    <button type="button" @click="setArea('inbound')"
                            :class="area === 'inbound' ? 'bg-teal-600 text-white' : 'text-slate-400 hover:text-white'"
                            class="px-3 py-1.5 rounded-lg text-xs font-bold transition-all cursor-pointer">
                        Inbound (RM)
                    </button>
                    <button type="button" @click="setArea('gate')"
                            :class="area === 'gate' ? 'bg-indigo-600 text-white' : 'text-slate-400 hover:text-white'"
                            class="px-3 py-1.5 rounded-lg text-xs font-bold transition-all cursor-pointer">
                        Gate &amp; WB
                    </button>
                </div>

                <button type="button" @click="autoRotate = !autoRotate"
                        :class="autoRotate ? 'bg-purple-600/30 text-purple-200 border-purple-400/60' : 'bg-slate-800 text-slate-300 border-slate-600'"
                        class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl border text-xs font-bold transition-all cursor-pointer"
                        title="Putar area Outbound -> Inbound -> Gate otomatis tiap 20 detik">
                    <i class="ph-bold ph-arrows-clockwise"></i>
                    <span x-text="autoRotate ? 'Rotate TV: ON' : 'Rotate TV: OFF'"></span>
                </button>
                <div class="px-3.5 py-2 rounded-xl bg-slate-900/90 border border-slate-700 text-right">
                    <div class="text-[10px] uppercase tracking-wider text-slate-400 font-bold">Waktu Server</div>
                    <div class="text-sm sm:text-base font-mono font-black text-amber-300" x-text="clockText"></div>
                </div>

                <!-- Scope Toggle -->
                <div class="inline-flex rounded-xl bg-slate-900 border border-slate-700 p-1">
                    <button type="button" @click="setScope('today')"
                            :class="scope === 'today' ? 'bg-spv-blue text-white' : 'text-slate-400 hover:text-white'"
                            class="px-3 py-1.5 rounded-lg text-xs font-bold transition-all cursor-pointer">
                        Hari Ini
                    </button>
                    <button type="button" @click="setScope('all')"
                            :class="scope === 'all' ? 'bg-spv-blue text-white' : 'text-slate-400 hover:text-white'"
                            class="px-3 py-1.5 rounded-lg text-xs font-bold transition-all cursor-pointer">
                        Semua Aktif
                    </button>
                </div>

                <!-- Auto-Scroll Toggle -->
                <button type="button" @click="autoScroll = !autoScroll"
                        :class="autoScroll ? 'bg-emerald-600/25 text-emerald-300 border-emerald-500/50' : 'bg-slate-800 text-slate-300 border-slate-600'"
                        class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl border text-xs font-bold transition-all cursor-pointer">
                    <i class="ph-bold" :class="autoScroll ? 'ph-play-circle' : 'ph-pause-circle'"></i>
                    <span x-text="autoScroll ? 'Auto-Scroll: ON' : 'Auto-Scroll: OFF'"></span>
                </button>

                <!-- Fullscreen Button -->
                <button type="button" @click="toggleFullscreen()"
                        class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-amber-500 hover:bg-amber-400 text-slate-950 text-xs font-black shadow-lg transition-all cursor-pointer">
                    <i class="ph-bold text-base" :class="isFullscreen ? 'ph-arrows-in' : 'ph-arrows-out'"></i>
                    <span x-text="isFullscreen ? 'Keluar Full Screen' : 'Full Screen'"></span>
                </button>
            </div>
        </div>

        <!-- Summary KPI Cards -->
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 px-5 py-3.5 bg-[#0f172a]/95 border-b border-slate-800 shrink-0">
            <!-- Total Armada -->
            <div class="p-3.5 rounded-2xl bg-slate-900/90 border border-slate-700/80 shadow-sm">
                <div class="flex items-start justify-between gap-2">
                    <div>
                        <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Total Armada</p>
                        <p class="text-2xl sm:text-3xl font-black font-mono text-white mt-1 leading-none" x-text="summary.total"></p>
                    </div>
                    <div class="w-9 h-9 rounded-xl bg-slate-800 text-slate-200 border border-slate-700 flex items-center justify-center shrink-0">
                        <i class="ph-fill ph-truck text-lg"></i>
                    </div>
                </div>
                <p class="text-[11px] text-slate-400 mt-2.5 pt-2 border-t border-slate-800/90">
                    Semua armada aktif terjadwal
                </p>
            </div>

            <!-- Proses Staging -->
            <div class="p-3.5 rounded-2xl bg-sky-950/35 border border-sky-800/50 shadow-sm">
                <div class="flex items-start justify-between gap-2">
                    <div>
                        <p class="text-[10px] font-bold uppercase tracking-wider text-sky-300/80">Proses Staging</p>
                        <div class="flex items-baseline gap-2 mt-1">
                            <p class="text-2xl sm:text-3xl font-black font-mono text-sky-300 leading-none" x-text="summary.loading"></p>
                            <span class="text-[10px] font-mono font-bold px-1.5 py-0.5 rounded-md bg-sky-500/20 text-sky-300" x-text="pct(summary.loading) + '%'"></span>
                        </div>
                    </div>
                    <div class="w-9 h-9 rounded-xl bg-sky-500/15 text-sky-300 border border-sky-500/30 flex items-center justify-center shrink-0">
                        <i class="ph-fill ph-hourglass-medium text-lg"></i>
                    </div>
                </div>
                <div class="mt-2.5">
                    <div class="w-full h-1.5 bg-slate-800 rounded-full overflow-hidden">
                        <div class="h-full bg-sky-400 rounded-full transition-all duration-500" :style="'width: ' + pct(summary.loading) + '%'"></div>
                    </div>
                    <p class="text-[11px] text-slate-400 mt-1.5">Inspeksi &amp; foto berlangsung</p>
                </div>
            </div>

            <!-- Proses TTD / Gate Pass -->
            <div class="p-3.5 rounded-2xl bg-amber-950/30 border border-amber-800/50 shadow-sm">
                <div class="flex items-start justify-between gap-2">
                    <div>
                        <p class="text-[10px] font-bold uppercase tracking-wider text-amber-300/80">Proses TTD / Gate Pass</p>
                        <div class="flex items-baseline gap-2 mt-1">
                            <p class="text-2xl sm:text-3xl font-black font-mono text-amber-300 leading-none" x-text="summary.submitted"></p>
                            <span class="text-[10px] font-mono font-bold px-1.5 py-0.5 rounded-md bg-amber-500/20 text-amber-300" x-text="pct(summary.submitted) + '%'"></span>
                        </div>
                    </div>
                    <div class="w-9 h-9 rounded-xl bg-amber-500/15 text-amber-300 border border-amber-500/30 flex items-center justify-center shrink-0">
                        <i class="ph-fill ph-signature text-lg"></i>
                    </div>
                </div>
                <div class="mt-2.5">
                    <div class="w-full h-1.5 bg-slate-800 rounded-full overflow-hidden">
                        <div class="h-full bg-amber-400 rounded-full transition-all duration-500" :style="'width: ' + pct(summary.submitted) + '%'"></div>
                    </div>
                    <p class="text-[11px] text-slate-400 mt-1.5">Menunggu TTD SPV / Manager / Security</p>
                </div>
            </div>

            <!-- Siap Keluar -->
            <div class="p-3.5 rounded-2xl bg-emerald-950/35 border border-emerald-700/50 shadow-sm">
                <div class="flex items-start justify-between gap-2">
                    <div>
                        <p class="text-[10px] font-bold uppercase tracking-wider text-emerald-300/80">Siap Keluar</p>
                        <div class="flex items-baseline gap-2 mt-1">
                            <p class="text-2xl sm:text-3xl font-black font-mono text-emerald-400 leading-none" x-text="summary.ready"></p>
                            <span class="text-[10px] font-mono font-bold px-1.5 py-0.5 rounded-md bg-emerald-500/20 text-emerald-300" x-text="pct(summary.ready) + '%'"></span>
                        </div>
                    </div>
                    <div class="w-9 h-9 rounded-xl bg-emerald-500/15 text-emerald-400 border border-emerald-500/30 flex items-center justify-center shrink-0">
                        <i class="ph-fill ph-shield-check text-lg"></i>
                    </div>
                </div>
                <div class="mt-2.5">
                    <div class="w-full h-1.5 bg-slate-800 rounded-full overflow-hidden">
                        <div class="h-full bg-emerald-400 rounded-full transition-all duration-500" :style="'width: ' + pct(summary.ready) + '%'"></div>
                    </div>
                    <p class="text-[11px] text-slate-400 mt-1.5">Lengkap TTD &amp; siap keluar pos</p>
                </div>
            </div>
        </div>

        <!-- Fixed Table Header -->
        <div class="overflow-hidden flex-1 min-h-0 flex flex-col">
            <div class="bg-[#162033] border-b border-slate-700 px-5 shrink-0">
                <table class="w-full text-left table-fixed">
                    <thead>
                        <tr class="text-[11px] sm:text-xs font-black uppercase tracking-wider text-amber-300">
                            <th class="py-3 w-[13%]">No. Plat</th>
                            <th class="py-3 w-[14%]">Nama Driver</th>
                            <th class="py-3 w-[15%]">No. Shipment</th>
                            <th class="py-3 w-[10%]">Komoditi</th>
                            <th class="py-3 w-[12%]">Lokasi</th>
                            <th class="py-3 w-[8%] text-center">Mulai</th>
                            <th class="py-3 w-[8%] text-center">Selesai</th>
                            <th class="py-3 w-[10%] text-center">Progress</th>
                            <th class="py-3 w-[10%] text-right">Status</th>
                        </tr>
                    </thead>
                </table>
            </div>

            <!-- Auto-Scrolling Rows Container -->
            <div id="fids-scroll-container"
                 @mouseenter="hoverPaused = true"
                 @mouseleave="hoverPaused = false"
                 class="flex-1 min-h-0 overflow-y-auto px-5 divide-y divide-slate-800/80">

                <template x-if="rows.length === 0">
                    <div class="py-20 text-center text-slate-400">
                        <i class="ph-bold ph-truck text-4xl block mb-2 text-slate-600"></i>
                        <p class="text-sm font-bold">Belum ada jadwal staging aktif pada periode ini.</p>
                    </div>
                </template>

                <table class="w-full text-left table-fixed" x-show="rows.length > 0">
                    <tbody class="divide-y divide-slate-800/90">
                        <template x-for="(row, idx) in rows" :key="row.id">
                            <tr :class="row.sla_overdue ? 'bg-rose-950/50 hover:bg-rose-900/40' : (idx % 2 === 0 ? 'bg-[#0b1220]' : 'bg-[#0f172a]/70')"
                                class="hover:bg-slate-800/60 transition-colors">
                                <td class="py-3.5 pr-2 w-[13%]">
                                    <div class="inline-block px-2.5 py-1 rounded-lg bg-slate-800 border border-slate-600 font-mono font-black text-sm sm:text-base text-white tracking-wide"
                                         x-text="row.plate_no"></div>
                                    <template x-if="row.sla_overdue">
                                        <span class="block mt-1 text-[9px] font-black text-rose-400 uppercase tracking-wider">&gt; SLA BATAS JAM</span>
                                    </template>
                                </td>
                                <td class="py-3.5 pr-2 w-[14%] font-bold text-sm sm:text-base text-slate-100 truncate"
                                    x-text="row.driver_name"></td>
                                <td class="py-3.5 pr-2 w-[15%]">
                                    <div class="font-mono font-bold text-sm text-sky-300" x-text="row.shipment_no"></div>
                                    <div class="text-[11px] font-mono text-slate-400 truncate" x-text="row.container_no !== '-' ? row.container_no : ''"></div>
                                </td>
                                <td class="py-3.5 pr-2 w-[10%]">
                                    <span class="px-2 py-0.5 rounded-md text-[11px] font-extrabold bg-slate-800 text-slate-200 border border-slate-700"
                                          x-text="row.commodity"></span>
                                </td>
                                <td class="py-3.5 pr-2 w-[12%] text-xs sm:text-sm text-slate-300 truncate"
                                    x-text="row.location"></td>
                                <td class="py-3.5 w-[8%] text-center font-mono font-bold text-sm text-slate-200"
                                    x-text="row.start_time"></td>
                                <td class="py-3.5 w-[8%] text-center font-mono font-bold text-sm text-slate-200"
                                    x-text="row.end_time"></td>
                                <td class="py-3.5 px-2 w-[10%]">
                                    <div class="text-[11px] font-mono font-bold text-center text-slate-300 mb-1" x-text="row.progress_text"></div>
                                    <div class="w-full h-2 rounded-full bg-slate-800 overflow-hidden">
                                        <div class="h-full rounded-full transition-all duration-500"
                                             :class="row.progress_pct >= 100 ? 'bg-emerald-400' : 'bg-sky-400'"
                                             :style="'width: ' + row.progress_pct + '%'"></div>
                                    </div>
                                </td>
                                <td class="py-3.5 pl-2 w-[10%] text-right">
                                    <span class="inline-flex items-center justify-center px-2.5 py-1 rounded-lg text-[11px] font-black tracking-wide uppercase border"
                                          :class="statusBadgeClass(row.status_key)"
                                          x-text="row.status_label"></span>
                                </td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Footer Ticker -->
        <div class="px-5 py-2.5 bg-[#0f172a] border-t border-slate-800 flex items-center justify-between text-[11px] text-slate-400 shrink-0">
            <span>Diperbarui otomatis setiap 15 detik &bull; Arahkan kursor untuk menjeda scroll</span>
            <span class="font-mono" x-text="'Last sync: ' + lastSyncText"></span>
        </div>
    </div>

    <script>
        function stagingBoardApp(initialRows, initialSummary, initialScope, initialArea) {
            return {
                rows: initialRows || [],
                summary: initialSummary || { total: 0, loading: 0, submitted: 0, ready: 0 },
                scope: initialScope || 'today',
                area: initialArea || 'outbound',
                autoScroll: true,
                autoRotate: false,
                hoverPaused: false,
                isFullscreen: false,
                clockText: '',
                lastSyncText: new Date().toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit', second: '2-digit' }) + ' WIB',
                _scrollDirection: 1,
                _pauseUntil: 0,

                init() {
                    this.updateClock();
                    setInterval(() => this.updateClock(), 1000);
                    setInterval(() => this.fetchData(), 15000);
                    setInterval(() => {
                        if (!this.autoRotate) return;
                        const order = ['outbound', 'inbound', 'gate'];
                        const next = order[(order.indexOf(this.area) + 1) % order.length];
                        this.setArea(next);
                    }, 20000);

                    document.addEventListener('fullscreenchange', () => {
                        this.isFullscreen = Boolean(document.fullscreenElement);
                    });

                    // Smooth auto-scroll loop (~14 px/detik agar nyaman dibaca di layar TV)
                    setInterval(() => this.tickScroll(), 140);
                },

                updateClock() {
                    const now = new Date();
                    this.clockText = now.toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric' }) +
                        ' • ' + now.toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit', second: '2-digit' }) + ' WIB';
                },

                tickScroll() {
                    if (!this.autoScroll || this.hoverPaused) return;
                    if (Date.now() < this._pauseUntil) return;

                    const el = document.getElementById('fids-scroll-container');
                    if (!el) return;
                    const maxScroll = el.scrollHeight - el.clientHeight;
                    if (maxScroll <= 4) return;

                    el.scrollTop = Math.min(maxScroll, el.scrollTop + 2);
                    if (el.scrollTop >= maxScroll - 2) {
                        // Jeda 3 detik di paling bawah lalu kembali ke atas
                        this._pauseUntil = Date.now() + 3000;
                        setTimeout(() => {
                            if (el && this.autoScroll) {
                                el.scrollTo({ top: 0, behavior: 'smooth' });
                                this._pauseUntil = Date.now() + 2500;
                            }
                        }, 2800);
                    }
                },

                async setScope(newScope) {
                    this.scope = newScope;
                    await this.fetchData();
                },

                async setArea(newArea) {
                    this.area = newArea;
                    await this.fetchData();
                },

                async fetchData() {
                    try {
                        const res = await fetch('{{ route('staging-board.data', [], false) }}?scope=' + encodeURIComponent(this.scope) + '&area=' + encodeURIComponent(this.area), {
                            headers: { 'Accept': 'application/json' }
                        });
                        if (res.ok) {
                            const data = await res.json();
                            this.rows = data.rows || [];
                            this.summary = data.summary || this.summary;
                            this.lastSyncText = new Date().toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit', second: '2-digit' }) + ' WIB';
                        }
                    } catch (e) {
                        console.warn('Staging board refresh error', e);
                    }
                },

                async toggleFullscreen() {
                    const el = document.getElementById('fids-board');
                    if (!el) return;
                    try {
                        if (!document.fullscreenElement) {
                            await el.requestFullscreen();
                        } else {
                            await document.exitFullscreen();
                        }
                    } catch (e) {
                        console.warn('Fullscreen error', e);
                    }
                },

                pct(count) {
                    const total = Number(this.summary?.total || 0);
                    if (total <= 0) return 0;
                    return Math.min(100, Math.round((Number(count || 0) / total) * 100));
                },

                statusBadgeClass(key) {
                    switch (key) {
                        case 'ready':
                            return 'bg-emerald-500/20 text-emerald-300 border-emerald-400/60';
                        case 'security':
                            return 'bg-purple-500/20 text-purple-300 border-purple-400/50';
                        case 'manager':
                        case 'supervisor':
                            return 'bg-amber-500/20 text-amber-300 border-amber-400/50';
                        case 'submitted':
                            return 'bg-teal-500/20 text-teal-300 border-teal-400/50';
                        case 'loading':
                            return 'bg-sky-500/20 text-sky-300 border-sky-400/50';
                        default:
                            return 'bg-slate-700/60 text-slate-300 border-slate-600';
                    }
                }
            };
        }
    </script>
</x-layout>
