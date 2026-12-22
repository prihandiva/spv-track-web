<x-layout :title="'Dashboard'">

    <div x-data="dashboardAnalytics()" x-init="initCharts()" class="space-y-6">

        <!-- 1. BANNER UCAPAN SELAMAT DATANG (WELCOME BANNER) -->
        <div class="relative overflow-hidden rounded-3xl p-6 lg:p-8 text-white shadow-xl"
             style="background: linear-gradient(135deg, #132b4f 0%, #1a3c6e 40%, #285491 70%, #0d5950 100%);">
            
            <!-- Subtle background glowing effects & watermark -->
            <div class="absolute -right-12 -top-12 w-64 h-64 rounded-full bg-emerald-400/10 blur-3xl pointer-events-none"></div>
            <div class="absolute right-1/4 -bottom-16 w-80 h-80 rounded-full bg-blue-400/10 blur-3xl pointer-events-none"></div>
            <div class="absolute right-6 bottom-4 opacity-5 pointer-events-none hidden lg:block">
                <i class="ph-fill ph-shipping-container text-9xl"></i>
            </div>

            <div class="relative z-10 flex flex-col lg:flex-row lg:items-center justify-between gap-6">
                <!-- User Greeting & Info -->
                <div class="max-w-3xl">
                    <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full text-xs font-semibold bg-white/10 backdrop-blur-md border border-white/15 mb-3 text-emerald-300">
                        <span class="w-2 h-2 rounded-full bg-emerald-400 animate-pulse"></span>
                        <span>Sistem Monitoring Staging &bull; Live Online</span>
                    </div>

                    <h1 class="text-2xl lg:text-3xl font-extrabold tracking-tight leading-tight">
                        Selamat Datang, 
                        <span class="text-white underline decoration-emerald-400 decoration-2 underline-offset-4">
                            {{ $currentUser->name ?? 'Admin Warehouse' }}
                        </span>!
                    </h1>

                    <div class="flex flex-wrap items-center gap-2.5 mt-2">
                        <span class="inline-flex items-center gap-1.5 px-3 py-0.5 rounded-full text-xs font-bold uppercase tracking-wider bg-emerald-500/25 text-emerald-200 border border-emerald-400/30 backdrop-blur-sm">
                            <i class="ph-bold ph-shield-check text-sm"></i>
                            Role: {{ ucfirst($currentUser->role ?? 'Supervisor') }}
                        </span>
                        <span class="text-xs text-blue-100/70 hidden sm:inline">&bull;</span>
                        <span class="text-xs text-blue-100/90 font-medium flex items-center gap-1">
                            <i class="ph-fill ph-building-office text-emerald-300"></i> {{ $companyName ?? 'PT. South Pacific Viscose' }}
                        </span>
                    </div>

                    <p class="text-xs lg:text-sm mt-3 leading-relaxed text-blue-100/80 max-w-2xl">
                        Selamat datang pada sistem <strong class="text-white">{{ $appName ?? 'SPV-Track' }}</strong>. Pantau capaian KPI staging logistik, kepatuhan inspeksi &amp; dokumentasi SOP, serta proses otorisasi Gate Pass armada secara real-time.
                    </p>

                    <!-- Quick Action Buttons -->
                    <div class="flex flex-col sm:flex-row flex-wrap items-stretch sm:items-center gap-2.5 sm:gap-3 mt-5">
                        @if(auth()->user()?->canCreateShipment())
                        <a href="{{ route('field-app.create') }}" target="_blank"
                           class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl text-xs font-bold bg-emerald-500 hover:bg-emerald-600 text-white shadow-lg shadow-emerald-900/30 transition-all transform hover:-translate-y-0.5 w-full sm:w-auto">
                            <i class="ph-bold ph-plus-circle text-base"></i>
                            <span>Buat Staging Baru</span>
                            <i class="ph-bold ph-arrow-up-right text-xs opacity-75"></i>
                        </a>
                        @endif

                        @if(auth()->user()?->canAccessGatePass())
                        <a href="{{ route('gate-pass.index') }}"
                           class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl text-xs font-bold bg-white/15 hover:bg-white/25 text-white border border-white/25 backdrop-blur-sm transition-all transform hover:-translate-y-0.5 w-full sm:w-auto">
                            <i class="ph-bold ph-seal-check text-base text-emerald-300"></i>
                            <span>Gate Pass &amp; TTD</span>
                        </a>
                        @endif

                        <a href="{{ route('shipments.index') }}"
                           class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl text-xs font-semibold bg-white/10 hover:bg-white/20 text-white border border-white/20 backdrop-blur-sm transition-all transform hover:-translate-y-0.5 w-full sm:w-auto">
                            <i class="ph-bold ph-package text-base"></i>
                            <span>Kelola Semua Shipment</span>
                        </a>

                        @if(auth()->user()?->canDownloadReports())
                        <a href="{{ route('shipments.batch-zip-preview') }}"
                           class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl text-xs font-semibold bg-white/10 hover:bg-white/20 text-white border border-white/20 backdrop-blur-sm transition-all transform hover:-translate-y-0.5 w-full sm:w-auto">
                            <i class="ph-bold ph-file-zip text-base"></i>
                            <span>Unduh Batch ZIP Foto</span>
                        </a>
                        @endif
                    </div>
                </div>

                <!-- Today Summary Pill / Widget on Banner -->
                <div class="w-full lg:w-auto shrink-0 bg-white/10 backdrop-blur-md rounded-2xl p-4 lg:p-5 border border-white/15 sm:min-w-[240px] shadow-lg">
                    <p class="text-[11px] font-semibold text-emerald-200/90 uppercase tracking-wider mb-2 flex items-center justify-between">
                        <span>Aktivitas Hari Ini</span>
                        <i class="ph-fill ph-calendar-check text-emerald-300 text-sm"></i>
                    </p>
                    <div class="flex items-baseline gap-2">
                        <span class="text-3xl font-extrabold text-white">{{ $todaySubmitted }}</span>
                        <span class="text-xs text-blue-100/75 font-medium">/ {{ $todayShipments }} Selesai Valid</span>
                    </div>
                    <a href="{{ route('dashboard.kpi') }}" class="block mt-2.5 group" title="Klik untuk melihat rincian daftar KPI">
                        <div class="flex items-center justify-between text-[10px] text-blue-100/80 mb-1">
                            <span class="group-hover:text-white transition-colors">Tingkat Sukses Total</span>
                            <span class="font-bold text-emerald-300 underline decoration-emerald-300/50">{{ $successRate }}% &rarr;</span>
                        </div>
                        <div class="w-full bg-white/20 h-2 rounded-full overflow-hidden">
                            <div class="h-full bg-emerald-400 rounded-full transition-all duration-500" style="width: {{ min(100, $successRate) }}%;"></div>
                        </div>
                    </a>
                    <p class="text-[10px] text-blue-100/60 mt-2 text-right">
                        {{ \Carbon\Carbon::now('Asia/Jakarta')->translatedFormat('l, d M Y') }}
                    </p>
                </div>
            </div>
        </div>

        <!-- 2. QUICK STATS KPI CARDS -->
        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3.5 lg:gap-4">
            
            <!-- Card 1: Total Shipment -->
            <div class="bg-white rounded-2xl p-4 lg:p-5 transition-all duration-300 hover:-translate-y-0.5"
                 style="border: 1px solid #e8edf3; box-shadow: 0 2px 10px rgba(40,84,145,0.04);">
                <div class="flex items-start justify-between mb-3">
                    <div class="w-10 h-10 rounded-xl flex items-center justify-center shrink-0" style="background:#eff4fc;">
                        <i class="ph-fill ph-package text-xl" style="color:#285491;"></i>
                    </div>
                    <span class="text-[10px] font-bold px-2 py-0.5 rounded-full flex items-center gap-1" style="background:#eff4fc; color:#285491;">
                        <i class="ph-bold ph-activity text-xs"></i>Total
                    </span>
                </div>
                <p class="text-[11px] font-medium text-gray-400 mb-0.5">Total Pengiriman</p>
                <div class="flex items-baseline gap-1.5">
                    <p class="text-2xl font-extrabold text-gray-800">{{ $totalShipments }}</p>
                    <span class="text-[11px] text-gray-400">staging</span>
                </div>
            </div>

            <!-- Card 2: Berhasil (Submitted) -->
            <div class="bg-white rounded-2xl p-4 lg:p-5 transition-all duration-300 hover:-translate-y-0.5"
                 style="border: 1px solid #e8edf3; box-shadow: 0 2px 10px rgba(40,84,145,0.04);">
                <div class="flex items-start justify-between mb-3">
                    <div class="w-10 h-10 rounded-xl flex items-center justify-center shrink-0" style="background:#e1f8eb;">
                        <i class="ph-fill ph-check-circle text-xl" style="color:#059e3d;"></i>
                    </div>
                    <span class="text-[10px] font-bold px-2 py-0.5 rounded-full flex items-center gap-1" style="background:#e1f8eb; color:#059e3d;">
                        <i class="ph-bold ph-shield-check text-xs"></i>Valid
                    </span>
                </div>
                <p class="text-[11px] font-medium text-gray-400 mb-0.5">Berhasil (Submitted)</p>
                <div class="flex items-baseline gap-1.5">
                    <p class="text-2xl font-extrabold text-emerald-600">{{ $totalSubmitted }}</p>
                    <span class="text-[11px] text-emerald-600 font-semibold">100% SOP</span>
                </div>
            </div>

            <!-- Card 3: Sedang Berjalan (Draft) -->
            <div class="bg-white rounded-2xl p-4 lg:p-5 transition-all duration-300 hover:-translate-y-0.5"
                 style="border: 1px solid #e8edf3; box-shadow: 0 2px 10px rgba(40,84,145,0.04);">
                <div class="flex items-start justify-between mb-3">
                    <div class="w-10 h-10 rounded-xl flex items-center justify-center shrink-0" style="background:#fffbeb;">
                        <i class="ph-fill ph-clock-countdown text-xl" style="color:#d97706;"></i>
                    </div>
                    <span class="text-[10px] font-bold px-2 py-0.5 rounded-full" style="background:#fffbeb; color:#d97706;">
                        Draft
                    </span>
                </div>
                <p class="text-[11px] font-medium text-gray-400 mb-0.5">Sedang Berjalan</p>
                <div class="flex items-baseline gap-1.5">
                    <p class="text-2xl font-extrabold text-amber-600">{{ $totalDraft }}</p>
                    <span class="text-[11px] text-gray-400">belum submit</span>
                </div>
            </div>

            <!-- Card 4: Capaian KPI (%) -->
            <a href="{{ route('dashboard.kpi') }}"
               class="block bg-white rounded-2xl p-4 lg:p-5 transition-all duration-300 hover:-translate-y-0.5 hover:border-spv-blue/40 cursor-pointer group"
               style="border: 1px solid #e8edf3; box-shadow: 0 2px 10px rgba(40,84,145,0.04);"
               title="Klik untuk melihat daftar rincian KPI &amp; breakdown shipment">
                <div class="flex items-start justify-between mb-3">
                    <div class="w-10 h-10 rounded-xl flex items-center justify-center shrink-0" style="background:#eff4fc;">
                        <i class="ph-fill ph-chart-line-up text-xl" style="color:#285491;"></i>
                    </div>
                    <span class="text-[10px] font-bold px-2 py-0.5 rounded-full group-hover:bg-spv-blue group-hover:text-white transition-colors" style="background:#eff4fc; color:#285491;">
                        Daftar KPI &rarr;
                    </span>
                </div>
                <p class="text-[11px] font-medium text-gray-400 mb-0.5">Capaian KPI Sukses</p>
                <div class="flex items-baseline gap-1.5">
                    <p class="text-2xl font-extrabold {{ $successRate >= 80 ? 'text-emerald-600' : ($successRate >= 50 ? 'text-blue-600' : 'text-amber-600') }}">
                        {{ $successRate }}%
                    </p>
                    <span class="text-[10px] text-gray-400">rasio submitted</span>
                </div>
            </a>

            <!-- Card 5: Rata-rata Lead Time Staging -->
            <div class="bg-white rounded-2xl p-4 lg:p-5 transition-all duration-300 hover:-translate-y-0.5"
                 style="border: 1px solid #e8edf3; box-shadow: 0 2px 10px rgba(40,84,145,0.04);">
                <div class="flex items-start justify-between mb-3">
                    <div class="w-10 h-10 rounded-xl flex items-center justify-center shrink-0" style="background:#e6f4f2;">
                        <i class="ph-fill ph-timer text-xl" style="color:#0d5950;"></i>
                    </div>
                    <span class="text-[10px] font-bold px-2 py-0.5 rounded-full flex items-center gap-1" style="background:#e6f4f2; color:#0d5950;">
                        <i class="ph-bold ph-lightning text-xs"></i>Lead Time
                    </span>
                </div>
                <p class="text-[11px] font-medium text-gray-400 mb-0.5">Rata-rata Lead Time</p>
                <div class="flex items-baseline gap-1">
                    <p class="text-lg lg:text-xl font-extrabold text-teal-800 truncate" title="{{ $leadTimeStats['avg_formatted'] }}">
                        {{ $leadTimeStats['avg_formatted'] }}
                    </p>
                </div>
                <p class="text-[10px] text-gray-400 mt-1 truncate" title="Dihitung dari selisih waktu akhir - awal staging">
                    @if($leadTimeStats['fastest_formatted'] !== '—')
                        Tercepat: <strong class="text-emerald-600 font-semibold">{{ $leadTimeStats['fastest_formatted'] }}</strong>
                    @else
                        Akhir - Awal Staging
                    @endif
                </p>
            </div>

            <!-- Card 6: Petugas Aktif -->
            @if(auth()->user()?->isSuperadmin())
            <a href="{{ route('karyawan.index') }}"
               class="bg-white rounded-2xl p-4 lg:p-5 transition-all duration-300 hover:-translate-y-0.5 block group"
               style="border: 1px solid #e8edf3; box-shadow: 0 2px 10px rgba(40,84,145,0.04);"
               onmouseover="this.style.borderColor='#c5d4ea'"
               onmouseout="this.style.borderColor='#e8edf3'">
                <div class="flex items-start justify-between mb-3">
                    <div class="w-10 h-10 rounded-xl flex items-center justify-center shrink-0 transition-transform duration-300 group-hover:scale-110" style="background:#f3e8ff;">
                        <i class="ph-fill ph-users text-xl" style="color:#7e22ce;"></i>
                    </div>
                    <span class="text-[10px] font-bold px-2 py-0.5 rounded-full" style="background:#f3e8ff; color:#7e22ce;">
                        Aktif
                    </span>
                </div>
                <p class="text-[11px] font-medium text-gray-400 mb-0.5">Petugas Staging</p>
                <div class="flex items-baseline justify-between">
                    <p class="text-2xl font-extrabold text-gray-800">{{ $totalPetugas }}</p>
                    <span class="text-xs font-semibold text-spv-blue group-hover:underline flex items-center gap-0.5">
                        Kelola <i class="ph-bold ph-caret-right text-xs"></i>
                    </span>
                </div>
            </a>
            @else
            <div class="bg-white rounded-2xl p-4 lg:p-5 transition-all duration-300 hover:-translate-y-0.5"
                 style="border: 1px solid #e8edf3; box-shadow: 0 2px 10px rgba(40,84,145,0.04);">
                <div class="flex items-start justify-between mb-3">
                    <div class="w-10 h-10 rounded-xl flex items-center justify-center shrink-0" style="background:#f3e8ff;">
                        <i class="ph-fill ph-users text-xl" style="color:#7e22ce;"></i>
                    </div>
                    <span class="text-[10px] font-bold px-2 py-0.5 rounded-full" style="background:#f3e8ff; color:#7e22ce;">
                        Aktif
                    </span>
                </div>
                <p class="text-[11px] font-medium text-gray-400 mb-0.5">Petugas Staging</p>
                <div class="flex items-baseline gap-1.5">
                    <p class="text-2xl font-extrabold text-gray-800">{{ $totalPetugas }}</p>
                    <span class="text-[11px] text-gray-400">orang</span>
                </div>
            </div>
            @endif

        </div>

        <!-- 3. CARD BANTUAN PENGGUNAAN SISTEM & PENJELASAN STATUS -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-4 lg:gap-5">
            
            <!-- Card Bantuan Penggunaan Sistem -->
            <div class="bg-white rounded-2xl p-5 border border-gray-100 shadow-[0_2px_12px_rgba(40,84,145,0.04)] relative overflow-hidden">
                <div class="flex items-center justify-between pb-3.5 mb-3.5 border-b border-gray-100">
                    <div class="flex items-center gap-2.5">
                        <div class="w-8 h-8 rounded-lg flex items-center justify-center text-white" style="background: linear-gradient(135deg, #285491, #0d5950);">
                            <i class="ph-bold ph-question text-base"></i>
                        </div>
                        <div>
                            <h2 class="text-sm font-bold text-gray-800 leading-tight">Alur Operasional Terbaru</h2>
                            <p class="text-[10px] text-gray-400">6 langkah ringkas dari staging hingga Gate Pass siap keluar</p>
                        </div>
                    </div>
                    <span class="text-[10px] font-bold px-2.5 py-1 rounded-full bg-blue-50 text-spv-blue border border-blue-100">
                        SOP &amp; Gate Pass
                    </span>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                    <!-- Step 1 -->
                    <div class="flex items-start gap-2.5 p-2.5 rounded-xl bg-slate-50/70 border border-slate-100">
                        <span class="w-6 h-6 rounded-lg bg-spv-blue text-white text-[11px] font-bold flex items-center justify-center shrink-0">1</span>
                        <div>
                            <p class="text-xs font-bold text-gray-800 leading-snug">Input &amp; Auto-Save Draft</p>
                            <p class="text-[10px] text-gray-500 mt-0.5 leading-relaxed">
                                Operator mengisi form di Field App. Data langsung tersimpan otomatis sebagai Draft ke server.
                            </p>
                        </div>
                    </div>

                    <!-- Step 2 -->
                    <div class="flex items-start gap-2.5 p-2.5 rounded-xl bg-slate-50/70 border border-slate-100">
                        <span class="w-6 h-6 rounded-lg bg-emerald-600 text-white text-[11px] font-bold flex items-center justify-center shrink-0">2</span>
                        <div>
                            <p class="text-xs font-bold text-gray-800 leading-snug">Titik SOP &amp; Inspeksi</p>
                            <p class="text-[10px] text-gray-500 mt-0.5 leading-relaxed">
                                Unggah foto/video titik SOP berstempel waktu (WIB) serta lengkapi form inspeksi fisik.
                            </p>
                        </div>
                    </div>

                    <!-- Step 3 -->
                    <div class="flex items-start gap-2.5 p-2.5 rounded-xl bg-slate-50/70 border border-slate-100">
                        <span class="w-6 h-6 rounded-lg bg-teal-600 text-white text-[11px] font-bold flex items-center justify-center shrink-0">3</span>
                        <div>
                            <p class="text-xs font-bold text-gray-800 leading-snug">Submit Staging</p>
                            <p class="text-[10px] text-gray-500 mt-0.5 leading-relaxed">
                                Pastikan seluruh bukti wajib lengkap, lalu klik Submit agar data terkunci dan siap diproses Admin.
                            </p>
                        </div>
                    </div>

                    <!-- Step 4 -->
                    <div class="flex items-start gap-2.5 p-2.5 rounded-xl bg-slate-50/70 border border-slate-100">
                        <span class="w-6 h-6 rounded-lg bg-amber-600 text-white text-[11px] font-bold flex items-center justify-center shrink-0">4</span>
                        <div>
                            <p class="text-xs font-bold text-gray-800 leading-snug">Draft Gate Pass (Admin)</p>
                            <p class="text-[10px] text-gray-500 mt-0.5 leading-relaxed">
                                Admin memilih 1 atau beberapa shipment (truk &amp; sopir sama) menjadi Draft Surat Jalan / Gate Pass.
                            </p>
                        </div>
                    </div>

                    <!-- Step 5 -->
                    <div class="flex items-start gap-2.5 p-2.5 rounded-xl bg-slate-50/70 border border-slate-100">
                        <span class="w-6 h-6 rounded-lg bg-indigo-600 text-white text-[11px] font-bold flex items-center justify-center shrink-0">5</span>
                        <div>
                            <p class="text-xs font-bold text-gray-800 leading-snug">TTD QR Supervisor &amp; Manager</p>
                            <p class="text-[10px] text-gray-500 mt-0.5 leading-relaxed">
                                Supervisor TTD <em>Requested &amp; Issued</em>, dilanjut Manager TTD <em>Authorized by</em> berstempel QR verifikasi.
                            </p>
                        </div>
                    </div>

                    <!-- Step 6 -->
                    <div class="flex items-start gap-2.5 p-2.5 rounded-xl bg-slate-50/70 border border-slate-100">
                        <span class="w-6 h-6 rounded-lg bg-purple-600 text-white text-[11px] font-bold flex items-center justify-center shrink-0">6</span>
                        <div>
                            <p class="text-xs font-bold text-gray-800 leading-snug">Security &amp; Cetak PDF Resmi</p>
                            <p class="text-[10px] text-gray-500 mt-0.5 leading-relaxed">
                                Security TTD pos keluar, PDF resmi terbit untuk dicetak/unduh, dan status tampil di Papan Staging TV.
                            </p>
                        </div>
                    </div>
                </div>

                <div class="mt-3 pt-2.5 border-t border-gray-100 flex items-center justify-between">
                    <span class="text-[10px] text-gray-400">Butuh bantuan di lapangan? Hubungi PIC Supervisor Gudang</span>
                    @if(auth()->user()?->canCreateShipment())
                    <a href="{{ route('field-app.create') }}" target="_blank" class="text-xs font-bold text-spv-blue hover:text-spv-green flex items-center gap-1">
                        Buka Field App <i class="ph-bold ph-arrow-square-out text-xs"></i>
                    </a>
                    @else
                    <span class="text-xs text-gray-400 font-medium">Field App (Khusus Operator)</span>
                    @endif
                </div>
            </div>

            <!-- Card Penjelasan Status & Kategori -->
            <div class="bg-white rounded-2xl p-5 border border-gray-100 shadow-[0_2px_12px_rgba(40,84,145,0.04)] relative overflow-hidden">
                <div class="flex items-center justify-between pb-3.5 mb-3.5 border-b border-gray-100">
                    <div class="flex items-center gap-2.5">
                        <div class="w-8 h-8 rounded-lg flex items-center justify-center text-white" style="background: linear-gradient(135deg, #059e3d, #63c384);">
                            <i class="ph-bold ph-bookmarks text-base"></i>
                        </div>
                        <div>
                            <h2 class="text-sm font-bold text-gray-800 leading-tight">Arti Masing-Masing Status</h2>
                            <p class="text-[10px] text-gray-400">Panduan status Staging Shipment &amp; Gate Pass</p>
                        </div>
                    </div>
                    <span class="text-[10px] font-bold px-2.5 py-1 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-100">
                        Kamus Status
                    </span>
                </div>

                <div class="space-y-2">
                    @foreach(\App\Services\OperationalStatusService::allDefinitions() as $statusDef)
                        <div class="flex items-start gap-2.5 p-1.5 rounded-xl hover:bg-slate-50/70 transition-colors">
                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold border shrink-0 mt-0.5 w-28 justify-center {{ $statusDef['badge_class'] }}">
                                {{ $statusDef['label'] }}
                            </span>
                            <p class="text-[11px] text-gray-600 leading-relaxed">
                                <strong>{{ $statusDef['short_title'] }}:</strong> {{ $statusDef['description'] }}
                            </p>
                        </div>
                    @endforeach

                    <!-- Kategori Armada -->
                    <div class="pt-2 border-t border-gray-100 grid grid-cols-2 gap-2">
                        <div class="flex items-center gap-2 p-1.5 rounded-lg bg-gray-50/60 text-[11px]">
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-purple-50 text-purple-700">Export</span>
                            <span class="text-gray-600 text-[10px]">Kontainer laut / pelabuhan</span>
                        </div>
                        <div class="flex items-center gap-2 p-1.5 rounded-lg bg-gray-50/60 text-[11px]">
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-gray-200 text-gray-700">Lokal</span>
                            <span class="text-gray-600 text-[10px]">Armada truk distribusi darat</span>
                        </div>
                    </div>
                </div>
            </div>

        </div>

        <!-- 4. CHART KPI CAPAIAN MULTI-PERIODE (HERO KPI CHART) -->
        <div class="bg-white rounded-3xl p-5 lg:p-6 border border-gray-100 shadow-[0_4px_20px_rgba(40,84,145,0.06)]">
            
            <!-- Chart Header & Interactive Controls -->
            <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4 pb-5 border-b border-gray-100">
                <div>
                    <div class="flex items-center gap-2">
                        <div class="w-8 h-8 rounded-xl bg-blue-50 text-spv-blue flex items-center justify-center font-bold">
                            <i class="ph-fill ph-chart-bar text-lg"></i>
                        </div>
                        <div>
                            <h2 class="text-base font-extrabold text-gray-800">
                                KPI Capaian Pengiriman Berhasil
                            </h2>
                            <p class="text-xs text-gray-400 mt-0.5">
                                Pantau seberapa banyak shipment yang telah berhasil diselesaikan (<strong class="text-emerald-600">Submitted</strong>) vs total pengerjaan
                            </p>
                        </div>
                    </div>
                </div>

                <!-- Period Switcher Tabs & View Mode -->
                <div class="flex items-center justify-between sm:justify-start gap-2 w-full lg:w-auto">
                    
                    <!-- Period Tabs Buttons -->
                    <div class="flex items-center overflow-x-auto max-w-full p-1 rounded-xl bg-gray-100 text-xs font-semibold scrollbar-none shrink">
                        <button type="button"
                                @click="switchPeriod('harian')"
                                :class="activePeriod === 'harian' ? 'bg-white text-spv-blue shadow-sm' : 'text-gray-500 hover:text-gray-800'"
                                class="px-2.5 sm:px-3 py-1.5 rounded-lg transition-all flex items-center gap-1 sm:gap-1.5 font-bold shrink-0 whitespace-nowrap">
                            <i class="ph-bold ph-calendar text-xs sm:text-sm"></i>
                            <span>Harian</span>
                        </button>
                        <button type="button"
                                @click="switchPeriod('bulanan')"
                                :class="activePeriod === 'bulanan' ? 'bg-white text-spv-blue shadow-sm' : 'text-gray-500 hover:text-gray-800'"
                                class="px-2.5 sm:px-3 py-1.5 rounded-lg transition-all flex items-center gap-1 sm:gap-1.5 font-bold shrink-0 whitespace-nowrap">
                            <i class="ph-bold ph-calendar-blank text-xs sm:text-sm"></i>
                            <span>Bulanan</span>
                        </button>
                        <button type="button"
                                @click="switchPeriod('kuartalan')"
                                :class="activePeriod === 'kuartalan' ? 'bg-white text-spv-blue shadow-sm' : 'text-gray-500 hover:text-gray-800'"
                                class="px-2.5 sm:px-3 py-1.5 rounded-lg transition-all flex items-center gap-1 sm:gap-1.5 font-bold shrink-0 whitespace-nowrap">
                            <i class="ph-bold ph-chart-pie-slice text-xs sm:text-sm"></i>
                            <span>Kuartal</span>
                        </button>
                        <button type="button"
                                @click="switchPeriod('tahunan')"
                                :class="activePeriod === 'tahunan' ? 'bg-white text-spv-blue shadow-sm' : 'text-gray-500 hover:text-gray-800'"
                                class="px-2.5 sm:px-3 py-1.5 rounded-lg transition-all flex items-center gap-1 sm:gap-1.5 font-bold shrink-0 whitespace-nowrap">
                            <i class="ph-bold ph-trend-up text-xs sm:text-sm"></i>
                            <span>Tahunan</span>
                        </button>
                    </div>

                    <!-- Chart Type Switcher: Bar vs Line -->
                    <div class="inline-flex p-1 rounded-xl bg-gray-100 text-xs font-semibold shrink-0">
                        <button type="button"
                                @click="toggleChartType('bar')"
                                :class="chartType === 'bar' ? 'bg-white text-spv-blue shadow-sm' : 'text-gray-400 hover:text-gray-800'"
                                title="Tampilan Grafik Batang (Bar)"
                                class="p-1.5 rounded-lg transition-all">
                            <i class="ph-bold ph-chart-bar text-sm sm:text-base"></i>
                        </button>
                        <button type="button"
                                @click="toggleChartType('line')"
                                :class="chartType === 'line' ? 'bg-white text-spv-blue shadow-sm' : 'text-gray-400 hover:text-gray-800'"
                                title="Tampilan Grafik Garis Tren (Line)"
                                class="p-1.5 rounded-lg transition-all">
                            <i class="ph-bold ph-chart-line text-sm sm:text-base"></i>
                        </button>
                    </div>

                </div>
            </div>

            <!-- Active Period KPI Metric Ribbon (Dynamic via Alpine.js) -->
            <div class="grid grid-cols-2 sm:grid-cols-5 gap-y-3 gap-x-2 my-4 p-3.5 rounded-2xl bg-slate-50/80 border border-slate-100">
                <div class="px-2">
                    <p class="text-[10px] font-semibold text-gray-400 uppercase tracking-wider">Periode Aktif</p>
                    <p class="text-xs sm:text-sm font-bold text-gray-800 truncate mt-0.5" x-text="currentSummary.badge"></p>
                </div>
                <div class="px-2 border-l border-gray-200/60">
                    <p class="text-[10px] font-semibold text-gray-400 uppercase tracking-wider">Total Pengiriman</p>
                    <p class="text-sm sm:text-base font-extrabold text-gray-800 mt-0.5" x-text="currentSummary.total + ' Staging'"></p>
                </div>
                <div class="px-2 border-t pt-2.5 sm:border-t-0 sm:pt-0 sm:border-l border-gray-200/60">
                    <p class="text-[10px] font-semibold text-emerald-600 uppercase tracking-wider">Berhasil (Submitted)</p>
                    <p class="text-sm sm:text-base font-extrabold text-emerald-600 mt-0.5" x-text="currentSummary.submitted + ' Selesai'"></p>
                </div>
                <div class="px-2 border-t pt-2.5 sm:border-t-0 sm:pt-0 border-l border-gray-200/60">
                    <p class="text-[10px] font-semibold text-teal-700 uppercase tracking-wider flex items-center gap-1">
                        <i class="ph-bold ph-timer"></i> Avg Lead Time
                    </p>
                    <p class="text-sm sm:text-base font-extrabold text-teal-800 mt-0.5" x-text="currentSummary.lead_time"></p>
                </div>
                <a href="{{ route('dashboard.kpi') }}" class="block px-2 border-t pt-2.5 sm:border-t-0 sm:pt-0 border-l border-gray-200/60 col-span-2 sm:col-span-1 hover:bg-blue-50/50 rounded-lg transition-colors" title="Klik untuk melihat daftar rincian KPI">
                    <p class="text-[10px] font-semibold text-spv-blue uppercase tracking-wider">Capaian KPI &rarr;</p>
                    <div class="flex items-center gap-1.5 mt-0.5">
                        <span class="text-sm sm:text-base font-extrabold text-spv-blue" x-text="currentSummary.rate + '%'"></span>
                        <span class="text-[10px] px-1.5 py-0.2 rounded font-bold bg-emerald-100 text-emerald-800"
                              x-show="currentSummary.rate >= 80">Optimal</span>
                    </div>
                </a>
            </div>

            <!-- Canvas Container -->
            <div class="relative w-full h-[320px] lg:h-[360px] pt-2">
                <canvas id="kpiMainChart"></canvas>
            </div>

            <!-- Chart Footer Legend / Explanations -->
            <div class="flex flex-wrap items-center justify-between gap-3 mt-4 pt-4 border-t border-gray-100 text-xs text-gray-500">
                <div class="flex items-center gap-4">
                    <div class="flex items-center gap-1.5">
                        <span class="w-3 h-3 rounded-md bg-emerald-500 inline-block shadow-sm"></span>
                        <span class="font-medium text-gray-700">Shipment Berhasil (Submitted)</span>
                    </div>
                    <div class="flex items-center gap-1.5">
                        <span class="w-3 h-3 rounded-md bg-spv-blue inline-block shadow-sm"></span>
                        <span class="font-medium text-gray-700">Total Pengiriman</span>
                    </div>
                    <div class="flex items-center gap-1.5">
                        <span class="w-3 h-3 rounded-md bg-amber-400 inline-block shadow-sm"></span>
                        <span class="font-medium text-gray-700">Draft (Sedang Berjalan)</span>
                    </div>
                </div>
                <div class="text-[11px] text-gray-400 flex items-center gap-1">
                    <i class="ph-bold ph-info"></i>
                    <span>Klik pada tab periode untuk mengubah interval waktu analisis secara instan</span>
                </div>
            </div>

        </div>

        <!-- 5. GRID BERBAGAI CHART PENDUKUNG (2x2: STATUS, EXPORT VS LOKAL, KOMODITAS, SHIFT) -->
        <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
            
            <!-- Chart 2: Komposisi Status Operasional (Doughnut Chart - 6 Status Resmi) -->
            @php
                $opCounts = $statusDistribution['operational'] ?? [
                    'draft' => $totalDraft,
                    'submitted' => $totalSubmitted,
                    'draft_gp' => 0,
                    'supervisor' => 0,
                    'authorized' => 0,
                    'ready' => 0,
                ];
                $opStatusLegend = [
                    ['key' => 'draft', 'label' => 'Draft', 'dot' => 'bg-amber-500'],
                    ['key' => 'submitted', 'label' => 'Submitted', 'dot' => 'bg-teal-600'],
                    ['key' => 'draft_gp', 'label' => 'Draft GP', 'dot' => 'bg-slate-500'],
                    ['key' => 'supervisor', 'label' => 'TTD Supervisor', 'dot' => 'bg-blue-600'],
                    ['key' => 'authorized', 'label' => 'TTD Manager', 'dot' => 'bg-purple-600'],
                    ['key' => 'ready', 'label' => 'Siap Kirim', 'dot' => 'bg-emerald-600'],
                ];
            @endphp
            <div class="bg-white rounded-2xl p-5 border border-gray-100 shadow-[0_2px_12px_rgba(40,84,145,0.04)] flex flex-col justify-between">
                <div>
                    <div class="flex items-center justify-between mb-3">
                        <div class="flex items-center gap-2">
                            <div class="w-7 h-7 rounded-lg bg-emerald-50 text-emerald-600 flex items-center justify-center font-bold">
                                <i class="ph-fill ph-chart-pie text-base"></i>
                            </div>
                            <h3 class="text-sm font-bold text-gray-800">Distribusi Status Operasional</h3>
                        </div>
                        <a href="{{ route('dashboard.kpi') }}" class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-emerald-50 hover:bg-emerald-100 text-emerald-700 transition-colors">
                            {{ $successRate }}% Submitted &rarr;
                        </a>
                    </div>
                    <p class="text-[11px] text-gray-400 mb-4">Sebaran tahap staging hingga otorisasi Gate Pass</p>

                    <div class="relative w-full h-48 flex items-center justify-center">
                        <canvas id="statusDonutChart"></canvas>
                        <!-- Center Donut Text -->
                        <div class="absolute inset-0 flex flex-col items-center justify-center pointer-events-none">
                            <span class="text-2xl font-extrabold text-gray-800 leading-none">{{ $totalShipments }}</span>
                            <span class="text-[10px] font-medium text-gray-400 uppercase tracking-wider mt-1">Total Staging</span>
                        </div>
                    </div>
                </div>

                <div class="pt-4 border-t border-gray-100 grid grid-cols-2 gap-x-4 gap-y-1.5 text-xs">
                    @foreach($opStatusLegend as $item)
                        @php $cnt = $opCounts[$item['key']] ?? 0; @endphp
                        <div class="flex items-center justify-between">
                            <span class="flex items-center gap-1.5 text-gray-600 truncate">
                                <span class="w-2.5 h-2.5 rounded-full {{ $item['dot'] }} shrink-0"></span>
                                <span class="truncate">{{ $item['label'] }}</span>
                            </span>
                            <span class="font-bold text-gray-800 shrink-0">{{ $cnt }}</span>
                        </div>
                    @endforeach
                </div>
            </div>

            <!-- Chart 3: Pie Chart Pengiriman Export vs Lokal -->
            <div class="bg-white rounded-2xl p-5 border border-gray-100 shadow-[0_2px_12px_rgba(40,84,145,0.04)] flex flex-col justify-between">
                <div>
                    <div class="flex items-center justify-between mb-3">
                        <div class="flex items-center gap-2">
                            <div class="w-7 h-7 rounded-lg bg-blue-50 text-spv-blue flex items-center justify-center font-bold">
                                <i class="ph-fill ph-globe-hemisphere-east text-base"></i>
                            </div>
                            <h3 class="text-sm font-bold text-gray-800">Pengiriman Export vs Lokal</h3>
                        </div>
                        <span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-blue-50 text-spv-blue">
                            Jenis Pengiriman
                        </span>
                    </div>
                    <p class="text-[11px] text-gray-400 mb-4">Proporsi volume kontainer Export dan truk Lokal</p>

                    <div class="relative w-full h-48">
                        <canvas id="typeBarChart"></canvas>
                    </div>
                </div>

                <div class="pt-4 border-t border-gray-100 grid grid-cols-2 gap-2 text-xs">
                    <div class="p-2 rounded-xl bg-blue-950/5 border border-blue-200">
                        <p class="text-[10px] font-bold text-blue-900 flex items-center gap-1.5">
                            <span class="w-2 h-2 rounded-full bg-[#1e3a8a]"></span> Export Kontainer
                        </p>
                        <p class="text-base font-extrabold text-blue-950 mt-0.5">{{ $typeDistribution['export'] }}</p>
                    </div>
                    <div class="p-2 rounded-xl bg-orange-50 border border-orange-200">
                        <p class="text-[10px] font-bold text-orange-700 flex items-center gap-1.5">
                            <span class="w-2 h-2 rounded-full bg-[#f97316]"></span> Lokal Truk
                        </p>
                        <p class="text-base font-extrabold text-orange-900 mt-0.5">{{ $typeDistribution['lokal'] }}</p>
                    </div>
                </div>
            </div>

            <!-- Chart 3b: Diagram Batang Komoditas Produk (Terpisah) -->
            <div class="bg-white rounded-2xl p-5 border border-gray-100 shadow-[0_2px_12px_rgba(40,84,145,0.04)] flex flex-col justify-between">
                <div>
                    <div class="flex items-center justify-between mb-3">
                        <div class="flex items-center gap-2">
                            <div class="w-7 h-7 rounded-lg bg-emerald-50 text-emerald-700 flex items-center justify-center font-bold">
                                <i class="ph-fill ph-cube text-base"></i>
                            </div>
                            <h3 class="text-sm font-bold text-gray-800">Komposisi Komoditas Produk</h3>
                        </div>
                        <span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-700">
                            Produk
                        </span>
                    </div>
                    <p class="text-[11px] text-gray-400 mb-4">Distribusi jumlah staging per komoditas (Fiber, Sodium, Yarn, Sliver)</p>

                    <div class="relative w-full h-48">
                        <canvas id="commodityBarChart"></canvas>
                    </div>
                </div>

                <div class="pt-4 border-t border-gray-100 grid grid-cols-4 gap-1.5 text-center text-xs">
                    <div class="p-1.5 rounded-lg bg-emerald-50/70">
                        <p class="text-[10px] text-emerald-700 font-bold">Fiber</p>
                        <p class="font-extrabold text-emerald-900">{{ $typeDistribution['fiber'] ?? 0 }}</p>
                    </div>
                    <div class="p-1.5 rounded-lg bg-teal-50/70">
                        <p class="text-[10px] text-teal-700 font-bold">Sodium</p>
                        <p class="font-extrabold text-teal-900">{{ $typeDistribution['sodium'] ?? 0 }}</p>
                    </div>
                    <div class="p-1.5 rounded-lg bg-amber-50/70">
                        <p class="text-[10px] text-amber-700 font-bold">Yarn</p>
                        <p class="font-extrabold text-amber-900">{{ $typeDistribution['yarn'] ?? 0 }}</p>
                    </div>
                    <div class="p-1.5 rounded-lg bg-sky-50/70">
                        <p class="text-[10px] text-sky-700 font-bold">Sliver</p>
                        <p class="font-extrabold text-sky-900">{{ $typeDistribution['sliver'] ?? 0 }}</p>
                    </div>
                </div>
            </div>

            <!-- Chart 4: Aktivitas Shift & Lokasi Gudang -->
            <div class="bg-white rounded-2xl p-5 border border-gray-100 shadow-[0_2px_12px_rgba(40,84,145,0.04)] flex flex-col justify-between">
                <div>
                    <div class="flex items-center justify-between mb-3">
                        <div class="flex items-center gap-2">
                            <div class="w-7 h-7 rounded-lg bg-teal-50 text-spv-dark-teal flex items-center justify-center font-bold">
                                <i class="ph-fill ph-sun-horizon text-base"></i>
                            </div>
                            <h3 class="text-sm font-bold text-gray-800">Shift & Lokasi Staging</h3>
                        </div>
                        <span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-teal-50 text-teal-700">
                            Operasional
                        </span>
                    </div>
                    <p class="text-[11px] text-gray-400 mb-4">Distribusi waktu staging dan area warehouse</p>
                    
                    <div class="relative w-full h-48">
                        <canvas id="shiftBarChart"></canvas>
                    </div>
                </div>

                <div class="pt-4 border-t border-gray-100 grid grid-cols-3 gap-2 text-center text-xs">
                    <div class="p-2 rounded-xl bg-emerald-50 border border-emerald-100">
                        <p class="text-[10px] text-emerald-700 font-bold">Gudang Atas</p>
                        <p class="font-extrabold text-emerald-900">{{ $operationalDistribution['lokasi']['atas'] ?? 0 }}</p>
                    </div>
                    <div class="p-2 rounded-xl bg-sky-50 border border-sky-100">
                        <p class="text-[10px] text-sky-700 font-bold">Gudang Tengah</p>
                        <p class="font-extrabold text-sky-900">{{ $operationalDistribution['lokasi']['tengah'] ?? 0 }}</p>
                    </div>
                    <div class="p-2 rounded-xl bg-indigo-50 border border-indigo-100">
                        <p class="text-[10px] text-indigo-700 font-bold">Gudang Bawah</p>
                        <p class="font-extrabold text-indigo-900">{{ $operationalDistribution['lokasi']['bawah'] ?? 0 }}</p>
                    </div>
                </div>
            </div>

        </div>

        <!-- 5B. PERFORMA OPERATOR & AVG LEAD TIME (STYLE LAPORAN) -->
        <div class="space-y-4">
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                <div class="bg-white rounded-2xl p-4 shadow-[0_1px_6px_rgba(40,84,145,0.05)] border border-gray-100 border-l-4 border-l-amber-500">
                    <p class="text-[10px] font-bold text-gray-400 uppercase tracking-wider">Top 1 Operator Staging</p>
                    <p class="text-base font-black text-gray-900 mt-1 truncate" title="{{ $operatorDashboardSummary->top_operator?->nama ?? '-' }}">
                        {{ $operatorDashboardSummary->top_operator?->nama ?? '-' }}
                    </p>
                    <p class="text-[11px] text-gray-500 mt-0.5">
                        @if($operatorDashboardSummary->top_operator)
                            <strong>{{ $operatorDashboardSummary->top_operator->total_handled }}</strong> kontainer ({{ $operatorDashboardSummary->top_share_pct }}% dari total)
                        @else
                            Belum ada data staging
                        @endif
                    </p>
                </div>

                <div class="bg-white rounded-2xl p-4 shadow-[0_1px_6px_rgba(40,84,145,0.05)] border border-gray-100 border-l-4 border-l-spv-blue">
                    <p class="text-[10px] font-bold text-gray-400 uppercase tracking-wider">Rata-rata Lead Time</p>
                    <p class="text-2xl font-black text-spv-blue mt-1">{{ $leadTimeStats['avg_formatted'] ?? '-' }}</p>
                    <p class="text-[11px] text-gray-500 mt-0.5">
                        Tercepat: <strong>{{ $leadTimeStats['fastest_formatted'] ?? '-' }}</strong> &bull; Hari ini: <strong>{{ $leadTimeStats['today_avg_formatted'] ?? '-' }}</strong>
                    </p>
                </div>

                <div class="bg-white rounded-2xl p-4 shadow-[0_1px_6px_rgba(40,84,145,0.05)] border border-gray-100 border-l-4 border-l-emerald-500">
                    <p class="text-[10px] font-bold text-gray-400 uppercase tracking-wider">Rata-rata Staging / Operator</p>
                    <p class="text-2xl font-black text-gray-900 mt-1">{{ $operatorDashboardSummary->avg_shipments_per_operator }}</p>
                    <p class="text-[11px] text-gray-500 mt-0.5">Kontainer per operator aktif</p>
                </div>

                <div class="bg-white rounded-2xl p-4 shadow-[0_1px_6px_rgba(40,84,145,0.05)] border border-gray-100 border-l-4 border-l-indigo-500">
                    <p class="text-[10px] font-bold text-gray-400 uppercase tracking-wider">Operator Aktif</p>
                    <p class="text-2xl font-black text-gray-900 mt-1">{{ $operatorDashboardSummary->active_count }}</p>
                    <p class="text-[11px] text-gray-500 mt-0.5">dari {{ $operatorDashboardSummary->total_master_petugas }} petugas aktif di master</p>
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
                <div class="bg-white rounded-2xl shadow-[0_1px_6px_rgba(40,84,145,0.05)] border border-gray-100 p-5">
                    <div class="flex items-center justify-between mb-3">
                        <div>
                            <h3 class="text-sm font-bold text-gray-900">Top 10 Operator — Total Staging</h3>
                            <p class="text-[11px] text-gray-400">Perbandingan jumlah kontainer Export &amp; Lokal per operator</p>
                        </div>
                        <a href="{{ route('laporan.index', ['tab' => 'petugas']) }}" class="text-[11px] font-bold text-spv-blue hover:underline">
                            Detail Laporan &rarr;
                        </a>
                    </div>
                    @if(empty($operatorDashboardSummary->chart_labels))
                        <div class="h-64 flex items-center justify-center text-xs text-gray-400">
                            Belum ada data staging operator.
                        </div>
                    @else
                        <div class="h-64 relative">
                            <canvas id="dashboardOperatorTopChart"></canvas>
                        </div>
                    @endif
                </div>

                <div class="bg-white rounded-2xl shadow-[0_1px_6px_rgba(40,84,145,0.05)] border border-gray-100 p-5">
                    <div class="flex items-center justify-between mb-3">
                        <div>
                            <h3 class="text-sm font-bold text-gray-900">Rata-rata Lead Time per Operator</h3>
                            <p class="text-[11px] text-gray-400">Durasi rata-rata penyelesaian staging (menit) untuk Top 10 operator</p>
                        </div>
                    </div>
                    @if(empty($operatorDashboardSummary->chart_labels))
                        <div class="h-64 flex items-center justify-center text-xs text-gray-400">
                            Belum ada data lead time operator.
                        </div>
                    @else
                        <div class="h-64 relative">
                            <canvas id="dashboardOperatorLeadChart"></canvas>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        <!-- 6. BOTTOM ROW: PETUGAS TERBAIK (LEADERBOARD) & TABEL SHIPMENT TERBARU -->
        <div class="grid grid-cols-1 xl:grid-cols-3 gap-5">
            
            <!-- Left 2 Cols: Tabel Shipment Terbaru -->
            <div class="xl:col-span-2 bg-white rounded-2xl shadow-[0_2px_12px_rgba(40,84,145,0.04)] border border-gray-100 overflow-hidden">
                <div class="p-5 flex items-center justify-between border-b border-gray-100">
                    <div>
                        <h2 class="text-sm font-bold text-gray-800">Shipment Terbaru</h2>
                        <p class="text-xs text-gray-400 mt-0.5">Pantauan staging kontainer dan truk terkini</p>
                    </div>
                    <div class="flex items-center gap-2">
                        <a href="{{ route('shipments.index') }}"
                           class="text-xs font-semibold px-3 py-1.5 rounded-xl border border-gray-200 text-gray-600 hover:text-spv-blue hover:border-spv-blue transition-all">
                            Lihat Semua
                        </a>
                        @if(auth()->user()?->canCreateShipment())
                        <a href="{{ route('field-app.create') }}" target="_blank"
                           class="text-xs font-bold px-3.5 py-1.5 rounded-xl text-white flex items-center gap-1.5 shadow-sm transition-all"
                           style="background: linear-gradient(135deg, #285491, #0d5950);">
                            <i class="ph-bold ph-plus text-xs"></i>
                            <span>Buat Staging</span>
                        </a>
                        @else
                        <button type="button" disabled
                                class="text-xs font-bold px-3 py-1.5 rounded-xl bg-gray-100 text-gray-400 border border-gray-200 flex items-center gap-1.5 cursor-not-allowed opacity-60 select-none"
                                title="Hanya akun Operator & Superadmin yang dapat membuat shipment baru.">
                            <i class="ph-bold ph-lock-key text-xs"></i>
                            <span>Buat Staging</span>
                        </button>
                        @endif
                    </div>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left">
                        <thead style="background:#fafbfd;">
                            <tr>
                                <th class="px-3.5 py-2.5 text-[10px] font-bold text-gray-400 uppercase tracking-wider">Identitas Armada &amp; Produk</th>
                                <th class="px-3 py-2.5 text-[10px] font-bold text-gray-400 uppercase tracking-wider">Petugas &amp; Waktu</th>
                                <th class="px-3 py-2.5 text-[10px] font-bold text-gray-400 uppercase tracking-wider">Lead Time Staging</th>
                                <th class="px-3 py-2.5 text-[10px] font-bold text-gray-400 uppercase tracking-wider">Status</th>
                                <th class="px-3.5 py-2.5 text-[10px] font-bold text-gray-400 uppercase tracking-wider text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($shipments as $s)
                                @php
                                    $isMyShipment = auth()->check() && (int)$s->user_id === (int)auth()->id();
                                    $canEdit = auth()->user()?->canEditShipment($s);
                                    $cleanCont = trim((string)($s->nomor_container_atau_plat ?? ''));
                                    $hasCont = $cleanCont !== '' && $cleanCont !== '0' && strtolower($s->jenis_pengiriman) !== 'lokal';
                                    $isExport = strtolower($s->jenis_pengiriman) === 'export';
                                @endphp
                                <tr class="border-t border-gray-100 hover:bg-blue-50/20 transition-colors {{ $isMyShipment ? 'bg-blue-50/20 border-l-4 border-l-spv-blue' : '' }}">
                                    <!-- Identitas Armada & Produk -->
                                    <td class="px-3.5 py-2.5">
                                        <div class="flex items-center gap-2.5">
                                            <div class="w-7 h-7 rounded-lg flex items-center justify-center shrink-0 {{ $isMyShipment ? 'bg-blue-100 text-spv-blue ring-1 ring-blue-300' : 'bg-[#eff4fc] text-[#285491]' }}">
                                                <i class="ph-fill {{ $isExport ? 'ph-shipping-container' : 'ph-truck' }} text-sm"></i>
                                            </div>
                                            <div class="min-w-0">
                                                <div class="flex items-center gap-1.5 flex-wrap">
                                                    <a href="{{ route('shipments.show', $s->id) }}" class="text-xs font-bold text-gray-800 hover:text-spv-blue">
                                                        {{ $s->packing_list_no ?: ($s->nomor_container_atau_plat ?? 'SPV-' . $s->id) }}
                                                    </a>
                                                    <span class="inline-flex items-center px-1.5 py-0.2 rounded text-[9px] font-bold capitalize {{ $isExport ? 'bg-purple-50 text-purple-700 border border-purple-200' : 'bg-slate-100 text-slate-700 border border-slate-200' }}">
                                                        {{ $s->jenis_pengiriman }}
                                                    </span>
                                                    @if($isMyShipment)
                                                        <span class="inline-flex items-center gap-0.5 px-1.5 py-0.2 rounded text-[9px] font-extrabold bg-blue-100 text-spv-blue border border-blue-200">
                                                            <i class="ph-bold ph-user-check text-[10px]"></i> Milik Anda
                                                        </span>
                                                    @endif
                                                </div>
                                                <p class="text-[10px] text-gray-400 leading-tight mt-0.5 flex items-center gap-1 flex-wrap">
                                                    <span class="text-gray-600 font-medium capitalize">{{ $s->jenis_produk ?: 'Fiber' }}</span>
                                                    <span class="text-gray-300">&bull;</span>
                                                    @if($hasCont)
                                                        <span>Cont: <strong class="text-gray-700 font-semibold">{{ $cleanCont }}</strong></span>
                                                        <span class="text-gray-300">&bull;</span>
                                                    @elseif(!$isExport)
                                                        <span class="text-gray-500 font-medium">Truk Lokal</span>
                                                        <span class="text-gray-300">&bull;</span>
                                                    @endif
                                                    <span>Plat: <strong class="text-gray-700 font-semibold">{{ $s->plat_nomor ?? '—' }}</strong></span>
                                                </p>
                                            </div>
                                        </div>
                                    </td>

                                    <!-- Petugas & Waktu -->
                                    <td class="px-3 py-2.5">
                                        <p class="text-xs font-semibold text-gray-700 leading-tight truncate max-w-[150px]" title="{{ $s->karyawan?->nama ?? '-' }}">
                                            {{ $s->karyawan?->nama ?? '-' }}
                                        </p>
                                        <p class="text-[10px] text-gray-400 leading-tight mt-0.5 flex items-center gap-1 flex-wrap">
                                            <span>{{ $s->created_at->format('d M, H:i') }} WIB</span>
                                            <span>&bull;</span>
                                            <span class="truncate max-w-[120px] {{ $isMyShipment ? 'text-spv-blue font-bold' : 'text-gray-500' }}" title="Akun: {{ $s->user?->name ?? '-' }}">
                                                Akun: {{ $s->user?->name ?? '-' }}
                                            </span>
                                        </p>
                                    </td>

                                    <!-- Lead Time Staging -->
                                    <td class="px-3 py-2.5">
                                        @if($s->lead_time_minutes !== null)
                                            <div class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-emerald-50 text-emerald-800 border border-emerald-200 shadow-sm"
                                                 title="Waktu Mulai: {{ $s->waktu_awal_staging?->format('d/m/Y H:i') }} WIB &#10;Waktu Selesai: {{ $s->waktu_akhir_staging?->format('d/m/Y H:i') }} WIB &#10;Total Durasi Staging: {{ $s->lead_time_formatted }}">
                                                <i class="ph-bold ph-timer text-emerald-600 text-xs"></i>
                                                <span class="text-xs font-bold text-emerald-800">{{ $s->lead_time_formatted }}</span>
                                            </div>
                                            @php
                                                $start = $s->waktu_awal_staging;
                                                $end = $s->waktu_akhir_staging;
                                                $isDiffDay = $start && $end && $start->format('Y-m-d') !== $end->format('Y-m-d');
                                            @endphp
                                            <p class="text-[10px] text-gray-400 mt-0.5 leading-tight flex items-center gap-1">
                                                @if($isDiffDay)
                                                    <span>{{ $start?->format('d/m H:i') }}</span>
                                                    <i class="ph-bold ph-arrow-right text-[9px] text-gray-300"></i>
                                                    <span>{{ $end?->format('d/m H:i') }} WIB</span>
                                                @else
                                                    <span>{{ $start?->format('H:i') }}</span>
                                                    <i class="ph-bold ph-arrow-right text-[9px] text-gray-300"></i>
                                                    <span>{{ $end?->format('H:i') }} WIB</span>
                                                @endif
                                            </p>
                                        @elseif($s->status === 'draft')
                                            <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-md text-[10px] font-semibold bg-amber-50 text-amber-700 border border-amber-200">
                                                <i class="ph-bold ph-hourglass-simple text-xs"></i> Sedang Berjalan
                                            </span>
                                            @if($s->waktu_awal_staging)
                                                <p class="text-[10px] text-gray-400 mt-0.5 leading-tight">
                                                    Mulai: {{ $s->waktu_awal_staging->format('H:i') }} WIB
                                                </p>
                                            @endif
                                        @else
                                            <span class="text-xs text-gray-400">—</span>
                                        @endif
                                    </td>

                                    <!-- Status -->
                                    @php $opStatus = $s->operationalStatusInfo(); @endphp
                                    <td class="px-3 py-2.5 whitespace-nowrap">
                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[10px] font-bold border {{ $opStatus['badge_class'] }}">
                                            <span class="w-1.5 h-1.5 rounded-full {{ $opStatus['dot_class'] }}"></span>
                                            {{ $opStatus['label'] }}
                                        </span>
                                        @if(!empty($opStatus['sublabel']))
                                            <p class="text-[10px] text-gray-400 mt-0.5 leading-tight">{{ $opStatus['sublabel'] }}</p>
                                        @endif
                                    </td>

                                    <!-- Aksi -->
                                    <td class="px-3.5 py-2.5 text-right">
                                        <div class="flex items-center justify-end gap-1">
                                            @if(auth()->user()?->isSecurity())
                                                <button type="button" disabled
                                                    title="Tidak mendapat akses (khusus departemen Warehouse)"
                                                    class="p-1.5 rounded-lg text-gray-300 cursor-not-allowed opacity-50">
                                                    <i class="ph-bold ph-eye text-base"></i>
                                                </button>
                                                <button type="button" disabled
                                                    title="Tidak mendapat akses (khusus departemen Warehouse)"
                                                    class="p-1.5 rounded-lg text-gray-300 cursor-not-allowed opacity-50">
                                                    <i class="ph-bold ph-file-pdf text-base"></i>
                                                </button>
                                            @else
                                                <a href="{{ route('shipments.show', $s->id) }}"
                                                    title="Lihat Detail Shipment"
                                                    class="p-1.5 rounded-lg text-gray-400 hover:text-spv-blue hover:bg-blue-50 transition-colors">
                                                    <i class="ph-bold ph-eye text-base"></i>
                                                </a>

                                                @if($s->status === 'draft')
                                                    @if($canEdit)
                                                        <a href="{{ route('field-app.edit', $s->id) }}"
                                                           title="Lanjutkan Pengisian Draft Staging (Sebelum Ambil Foto)"
                                                           class="p-1.5 rounded-lg text-amber-500 hover:text-amber-600 hover:bg-amber-50 transition-colors">
                                                            <i class="ph-bold ph-pencil-simple-line text-base"></i>
                                                        </a>
                                                    @endif
                                                @else
                                                    @if($canEdit)
                                                        <a href="{{ route('field-app.edit', $s->id) }}"
                                                           title="Edit Dokumen Shipment"
                                                           class="p-1.5 rounded-lg text-gray-400 hover:text-spv-blue hover:bg-blue-50 transition-colors">
                                                            <i class="ph-bold ph-pencil-simple text-base"></i>
                                                        </a>
                                                    @endif
                                                @endif

                                                <a href="{{ route('shipments.download-pdf', $s->id) }}"
                                                    title="Download PDF Laporan"
                                                    class="p-1.5 rounded-lg text-red-600 hover:text-red-700 hover:bg-red-50 transition-colors">
                                                    <i class="ph-bold ph-file-pdf text-base"></i>
                                                </a>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="text-center py-8 text-xs text-gray-400">Belum ada data shipment</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Right Col: Top Petugas Staging Leaderboard -->
            <div class="bg-white rounded-2xl p-5 border border-gray-100 shadow-[0_2px_12px_rgba(40,84,145,0.04)] flex flex-col justify-between">
                <div>
                    <div class="flex items-center justify-between pb-3.5 border-b border-gray-100 mb-4">
                        <div class="flex items-center gap-2.5">
                            <div class="w-8 h-8 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center font-bold">
                                <i class="ph-fill ph-trophy text-lg"></i>
                            </div>
                            <div>
                                <h3 class="text-sm font-bold text-gray-800">Petugas Staging Teraktif</h3>
                                <p class="text-[10px] text-gray-400">Kontribusi penyelesaian shipment SOP</p>
                            </div>
                        </div>
                        @if(auth()->user()?->isSuperadmin())
                        <a href="{{ route('karyawan.index') }}" class="text-[11px] font-bold text-spv-blue hover:underline">
                            Semua
                        </a>
                        @endif
                    </div>

                    <div class="space-y-3">
                        @forelse($topPetugas as $index => $petugas)
                            @php
                                $rate = $petugas->total_shipments > 0 ? round(($petugas->submitted_shipments / $petugas->total_shipments) * 100) : 0;
                                $initials = strtoupper(substr(preg_replace('/[^a-zA-Z]/', '', $petugas->nama) ?: 'PT', 0, 2));
                            @endphp
                            <div class="flex items-center justify-between p-2.5 rounded-xl hover:bg-slate-50 transition-colors">
                                <div class="flex items-center gap-3">
                                    <div class="relative">
                                        <div class="w-9 h-9 rounded-xl flex items-center justify-center text-xs font-bold text-white shrink-0 shadow-sm"
                                             style="background: {{ $index === 0 ? 'linear-gradient(135deg, #f59e0b, #d97706)' : ($index === 1 ? 'linear-gradient(135deg, #94a3b8, #64748b)' : 'linear-gradient(135deg, #285491, #0d5950)') }};">
                                            {{ $initials }}
                                        </div>
                                        @if($index === 0)
                                            <span class="absolute -top-1 -right-1 w-4 h-4 bg-amber-400 text-white rounded-full flex items-center justify-center text-[9px] font-bold shadow">★</span>
                                        @endif
                                    </div>
                                    <div>
                                        <p class="text-xs font-bold text-gray-800 leading-snug">{{ $petugas->nama }}</p>
                                        <p class="text-[10px] text-gray-400">NIK: {{ $petugas->nomor_induk ?? '-' }}</p>
                                    </div>
                                </div>
                                <div class="text-right">
                                    <p class="text-xs font-extrabold text-emerald-600">{{ $petugas->submitted_shipments }} <span class="text-[10px] font-normal text-gray-400">selesai</span></p>
                                    <p class="text-[10px] text-gray-400">{{ $petugas->total_shipments }} total</p>
                                    <div class="mt-1 flex items-center justify-end gap-1 text-[10px] font-bold text-teal-700 bg-teal-50 px-2 py-0.5 rounded-md border border-teal-100"
                                         title="Rata-rata kecepatan operator dalam menyelesaikan 1 kali staging">
                                        <i class="ph-bold ph-timer text-xs text-teal-600"></i>
                                        <span>Avg: {{ $petugas->avg_lead_time_formatted ?? '—' }}</span>
                                    </div>
                                </div>
                            </div>
                        @empty
                            <div class="text-center py-6 text-xs text-gray-400">
                                Belum ada data petugas aktif
                            </div>
                        @endforelse
                    </div>
                </div>

                <div class="mt-4 pt-3 border-t border-gray-100 flex items-center justify-between">
                    <span class="text-[11px] text-gray-500">Total Petugas Siap: <strong>{{ $totalPetugas }} orang</strong></span>
                    @if(auth()->user()?->isSuperadmin())
                    <a href="{{ route('karyawan.create') }}" class="text-xs font-bold text-spv-blue hover:underline">
                        + Tambah Petugas
                    </a>
                    @endif
                </div>
            </div>

        </div>

    </div>

    <!-- SCRIPT CHART.JS & ALPINE LOGIC -->
    <script>
        function dashboardAnalytics() {
            return {
                activePeriod: 'bulanan',
                chartType: 'line',
                kpiData: @json($kpiData),
                statusDistribution: @json($statusDistribution),
                typeDistribution: @json($typeDistribution),
                operationalDistribution: @json($operationalDistribution),
                
                // Charts instances
                mainKpiChart: null,
                donutChart: null,
                typeChart: null,
                commodityChart: null,
                shiftChart: null,

                get currentSummary() {
                    if (!this.kpiData || !this.kpiData[this.activePeriod]) {
                        return { title: '', badge: '', total: 0, submitted: 0, draft: 0, rate: 0, lead_time: '—' };
                    }
                    const data = this.kpiData[this.activePeriod];
                    return {
                        title: data.title,
                        badge: data.badge,
                        total: data.summary.total,
                        submitted: data.summary.submitted,
                        draft: data.summary.draft,
                        rate: data.summary.rate,
                        lead_time: data.summary.lead_time || '—'
                    };
                },

                switchPeriod(periodKey) {
                    if (this.activePeriod === periodKey) return;
                    this.activePeriod = periodKey;
                    this.updateMainChart();
                },

                toggleChartType(type) {
                    if (this.chartType === type) return;
                    this.chartType = type;
                    this.renderMainChart();
                },

                initCharts() {
                    this.$nextTick(() => {
                        this.renderMainChart();
                        this.renderDonutChart();
                        this.renderTypeChart();
                        this.renderCommodityChart();
                        this.renderShiftChart();
                        this.renderOperatorCharts();
                    });
                },

                renderOperatorCharts() {
                    if (typeof Chart === 'undefined') return;
                    const labels = @json($operatorDashboardSummary->chart_labels);
                    if (!labels || labels.length === 0) return;

                    const exportData = @json($operatorDashboardSummary->chart_export);
                    const lokalData = @json($operatorDashboardSummary->chart_lokal);
                    const leadMinutes = @json($operatorDashboardSummary->chart_leading_minutes);
                    const leadLabels = @json($operatorDashboardSummary->chart_leading_labels);

                    const topCanvas = document.getElementById('dashboardOperatorTopChart');
                    if (topCanvas) {
                        new Chart(topCanvas.getContext('2d'), {
                            type: 'bar',
                            data: {
                                labels: labels,
                                datasets: [
                                    { label: 'Export', data: exportData, backgroundColor: '#1e3a8a', borderRadius: 4 },
                                    { label: 'Lokal', data: lokalData, backgroundColor: '#f97316', borderRadius: 4 }
                                ]
                            },
                            options: {
                                indexAxis: 'y',
                                responsive: true,
                                maintainAspectRatio: false,
                                scales: {
                                    x: { stacked: true, beginAtZero: true, ticks: { precision: 0, font: { size: 10 } } },
                                    y: { stacked: true, ticks: { font: { size: 10, weight: 'bold' } } }
                                },
                                plugins: {
                                    legend: { position: 'bottom', labels: { boxWidth: 12, font: { size: 11 } } }
                                }
                            }
                        });
                    }

                    const leadCanvas = document.getElementById('dashboardOperatorLeadChart');
                    if (leadCanvas) {
                        new Chart(leadCanvas.getContext('2d'), {
                            type: 'bar',
                            data: {
                                labels: labels,
                                datasets: [
                                    { label: 'Avg Lead Time (Menit)', data: leadMinutes, backgroundColor: '#059e3d', borderRadius: 4 }
                                ]
                            },
                            options: {
                                indexAxis: 'y',
                                responsive: true,
                                maintainAspectRatio: false,
                                scales: {
                                    x: { beginAtZero: true, ticks: { font: { size: 10 } } },
                                    y: { ticks: { font: { size: 10, weight: 'bold' } } }
                                },
                                plugins: {
                                    legend: { position: 'bottom', labels: { boxWidth: 12, font: { size: 11 } } },
                                    tooltip: {
                                        callbacks: {
                                            label: function (ctx) {
                                                const fmt = leadLabels[ctx.dataIndex] || (ctx.raw + ' mnt');
                                                return 'Avg Lead Time: ' + fmt + ' (' + ctx.raw + ' mnt)';
                                            }
                                        }
                                    }
                                }
                            }
                        });
                    }
                },

                renderMainChart() {
                    const canvas = document.getElementById('kpiMainChart');
                    if (!canvas || typeof Chart === 'undefined') return;

                    if (this.mainKpiChart) {
                        this.mainKpiChart.destroy();
                    }

                    const periodObj = this.kpiData[this.activePeriod] || { labels: [], submitted: [], totals: [], drafts: [] };
                    const ctx = canvas.getContext('2d');

                    // Gradient for Submitted Bar
                    const greenGradient = ctx.createLinearGradient(0, 0, 0, 300);
                    greenGradient.addColorStop(0, '#059e3d');
                    greenGradient.addColorStop(1, '#63c384');

                    // Gradient for Total Line/Bar
                    const blueGradient = ctx.createLinearGradient(0, 0, 0, 300);
                    blueGradient.addColorStop(0, '#285491');
                    blueGradient.addColorStop(1, '#eff4fc');

                    const datasets = [
                        {
                            label: 'Shipment Berhasil (Submitted)',
                            data: periodObj.submitted,
                            backgroundColor: this.chartType === 'bar' ? greenGradient : 'rgba(5, 158, 61, 0.15)',
                            borderColor: '#059e3d',
                            borderWidth: 2,
                            borderRadius: this.chartType === 'bar' ? 6 : 0,
                            fill: this.chartType === 'line',
                            tension: 0.35,
                            pointBackgroundColor: '#059e3d',
                            pointRadius: 4,
                            order: 1
                        },
                        {
                            label: 'Total Pengiriman',
                            data: periodObj.totals,
                            backgroundColor: this.chartType === 'bar' ? 'rgba(40, 84, 145, 0.2)' : 'rgba(40, 84, 145, 0.08)',
                            borderColor: '#285491',
                            borderWidth: 2,
                            borderRadius: this.chartType === 'bar' ? 6 : 0,
                            borderDash: this.chartType === 'line' ? [5, 5] : [],
                            fill: false,
                            tension: 0.35,
                            pointBackgroundColor: '#285491',
                            pointRadius: 4,
                            order: 2
                        }
                    ];

                    this.mainKpiChart = new Chart(ctx, {
                        type: this.chartType,
                        data: {
                            labels: periodObj.labels,
                            datasets: datasets
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            animation: {
                                duration: 600,
                                easing: 'easeOutQuart'
                            },
                            interaction: {
                                mode: 'index',
                                intersect: false
                            },
                            plugins: {
                                legend: {
                                    display: false
                                },
                                tooltip: {
                                    backgroundColor: '#1a3c6e',
                                    titleColor: '#ffffff',
                                    bodyColor: '#e1f8eb',
                                    padding: 12,
                                    cornerRadius: 10,
                                    callbacks: {
                                        afterBody: function(context) {
                                            const sub = context[0]?.raw || 0;
                                            const tot = context[1]?.raw || 0;
                                            const pct = tot > 0 ? Math.round((sub / tot) * 100) : 0;
                                            return `Capaian KPI: ${pct}%`;
                                        }
                                    }
                                }
                            },
                            scales: {
                                x: {
                                    grid: { display: false },
                                    ticks: {
                                        color: '#64748b',
                                        font: { size: 11, family: 'inherit', weight: '500' }
                                    }
                                },
                                y: {
                                    beginAtZero: true,
                                    grid: { color: '#f1f5f9' },
                                    ticks: {
                                        precision: 0,
                                        color: '#94a3b8',
                                        font: { size: 11, family: 'inherit' }
                                    }
                                }
                            }
                        }
                    });
                },

                updateMainChart() {
                    if (!this.mainKpiChart) {
                        this.renderMainChart();
                        return;
                    }

                    const periodObj = this.kpiData[this.activePeriod];
                    if (!periodObj) return;

                    this.mainKpiChart.data.labels = periodObj.labels;
                    this.mainKpiChart.data.datasets[0].data = periodObj.submitted;
                    this.mainKpiChart.data.datasets[1].data = periodObj.totals;
                    this.mainKpiChart.update();
                },

                renderDonutChart() {
                    const canvas = document.getElementById('statusDonutChart');
                    if (!canvas || typeof Chart === 'undefined') return;

                    const op = this.statusDistribution.operational || {
                        draft: this.statusDistribution.draft || 0,
                        submitted: this.statusDistribution.submitted || 0,
                        draft_gp: 0,
                        supervisor: 0,
                        authorized: 0,
                        ready: 0
                    };

                    const ctx = canvas.getContext('2d');
                    this.donutChart = new Chart(ctx, {
                        type: 'doughnut',
                        data: {
                            labels: ['Draft', 'Submitted', 'Draft GP', 'TTD Supervisor', 'TTD Manager', 'Siap Kirim'],
                            datasets: [{
                                data: [op.draft, op.submitted, op.draft_gp, op.supervisor, op.authorized, op.ready],
                                backgroundColor: ['#f59e0b', '#0d9488', '#64748b', '#2563eb', '#7c3aed', '#059e3d'],
                                borderWidth: 2,
                                borderColor: '#ffffff',
                                hoverOffset: 6
                            }]
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            cutout: '72%',
                            plugins: {
                                legend: { display: false },
                                tooltip: {
                                    backgroundColor: '#1a3c6e',
                                    padding: 10,
                                    cornerRadius: 8
                                }
                            }
                        }
                    });
                },

                renderTypeChart() {
                    const canvas = document.getElementById('typeBarChart');
                    if (!canvas || typeof Chart === 'undefined') return;

                    const ctx = canvas.getContext('2d');
                    this.typeChart = new Chart(ctx, {
                        type: 'pie',
                        data: {
                            labels: ['Export Kontainer', 'Lokal Truk'],
                            datasets: [{
                                label: 'Jumlah Pengiriman',
                                data: [
                                    this.typeDistribution.export,
                                    this.typeDistribution.lokal
                                ],
                                backgroundColor: ['#1e3a8a', '#f97316'],
                                borderWidth: 2,
                                borderColor: '#ffffff',
                                hoverOffset: 6
                            }]
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            plugins: {
                                legend: { position: 'bottom', labels: { boxWidth: 12, font: { size: 11, weight: 'bold' } } },
                                tooltip: {
                                    backgroundColor: '#1a3c6e',
                                    padding: 10,
                                    cornerRadius: 8
                                }
                            }
                        }
                    });
                },

                renderCommodityChart() {
                    const canvas = document.getElementById('commodityBarChart');
                    if (!canvas || typeof Chart === 'undefined') return;

                    const ctx = canvas.getContext('2d');
                    this.commodityChart = new Chart(ctx, {
                        type: 'bar',
                        data: {
                            labels: ['Fiber', 'Sodium', 'Yarn', 'Sliver'],
                            datasets: [{
                                label: 'Jumlah Staging',
                                data: [
                                    this.typeDistribution.fiber || 0,
                                    this.typeDistribution.sodium || 0,
                                    this.typeDistribution.yarn || 0,
                                    this.typeDistribution.sliver || 0
                                ],
                                backgroundColor: ['#059e3d', '#0284c7', '#d97706', '#7c3aed'],
                                borderRadius: 6,
                                barThickness: 22
                            }]
                        },
                        options: {
                            indexAxis: 'y',
                            responsive: true,
                            maintainAspectRatio: false,
                            plugins: {
                                legend: { display: false }
                            },
                            scales: {
                                x: {
                                    beginAtZero: true,
                                    grid: { color: '#f1f5f9' },
                                    ticks: { precision: 0, font: { size: 10 } }
                                },
                                y: {
                                    grid: { display: false },
                                    ticks: { font: { size: 11, weight: 'bold' } }
                                }
                            }
                        }
                    });
                },

                renderShiftChart() {
                    const canvas = document.getElementById('shiftBarChart');
                    if (!canvas || typeof Chart === 'undefined') return;

                    const ctx = canvas.getContext('2d');
                    const waktu = this.operationalDistribution.waktu;

                    this.shiftChart = new Chart(ctx, {
                        type: 'polarArea',
                        data: {
                            labels: ['Pagi', 'Siang', 'Sore', 'Malam'],
                            datasets: [{
                                label: 'Aktivitas Shift',
                                data: [
                                    waktu.pagi || 0,
                                    waktu.siang || 0,
                                    waktu.sore || 0,
                                    waktu.malam || 0
                                ],
                                backgroundColor: [
                                    'rgba(245, 158, 11, 0.85)',
                                    'rgba(2, 132, 199, 0.85)',
                                    'rgba(249, 115, 22, 0.85)',
                                    'rgba(79, 70, 229, 0.85)'
                                ],
                                borderColor: '#ffffff',
                                borderWidth: 2
                            }]
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            scales: {
                                r: {
                                    beginAtZero: true,
                                    ticks: { precision: 0, backdropColor: 'transparent', font: { size: 9 } },
                                    grid: { color: '#e2e8f0' }
                                }
                            },
                            plugins: {
                                legend: { position: 'right', labels: { boxWidth: 10, font: { size: 10, weight: 'bold' } } }
                            }
                        }
                    });
                }
            };
        }
    </script>

</x-layout>
