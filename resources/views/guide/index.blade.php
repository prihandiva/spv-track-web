<x-layout title="Tata Cara Penggunaan & Panduan Alur">
    @php
        $rolesGuide = [
            'security' => [
                'title' => 'Security (Pos Security)',
                'badge' => 'bg-slate-800 text-white',
                'accent' => 'border-t-4 border-t-slate-700',
                'menus' => ['Dashboard (Gate & WB)', 'Gate Entry', 'Tata Cara Penggunaan'],
                'steps' => [
                    'Buka menu Gate Entry lalu klik "Check-In Kendaraan" setiap ada truk masuk.',
                    'Isi identitas wajib: Nama Driver, No. KTP (otomatis cek List Banned), Nopol (otomatis pisah huruf-angka), Kategori/Dept, Jenis Barang, Transporter, Supplier/Customer, dan Tujuan (MUAT/BONGKAR).',
                    'Gunakan penanda No. Dokumen / Shipment Group: awalan 8... untuk Outbound (DISPATH) dan awalan 47... untuk Inbound (RAW MATERIAL).',
                    'Jika menemukan driver/truk bermasalah (misal positif sampling narkoba), gunakan tombol "Banned" di baris kendaraan atau tab List Banned.',
                    'Saat truk akan keluar, klik "Check-Out". Sistem otomatis mengunci tombol jika Gate Pass Outbound belum lengkap 3 TTD atau Inbound belum Timbang Out WB (kecuali PULP).',
                    'Gunakan tab "Semua Data (Preview)", "Import Excel", "Export Excel", dan "Export PDF" untuk pelaporan Pos Security.',
                ],
            ],
            'admin_outbound' => [
                'title' => 'Admin Outbound (FGW / Dispath)',
                'badge' => 'bg-indigo-600 text-white',
                'accent' => 'border-t-4 border-t-indigo-600',
                'menus' => ['Dashboard (Outbound)', 'Gate Entry', 'Shipments', 'Gate Pass', 'Laporan'],
                'steps' => [
                    'Pantau truk DISPATH yang baru Check-In pada halaman Gate Entry atau panel "Truk Masuk di SPV (DISPATCH)" di halaman Shipments.',
                    'Klik Approve dan tuliskan catatan arahan lokasi staging (misal: Gudang Atas Pintu 3) agar Operator mengetahui tujuan truk.',
                    'Setelah Operator menyelesaikan 29 titik foto SOP & status berubah menjadi Submitted, buka menu Gate Pass lalu gabungkan 1 atau beberapa shipment (truk yang sama) menjadi Draft GP.',
                    'Pantau proses tanda tangan berjenjang: Supervisor → Manager → BondedZone → Security Check-Out.',
                    'Unduh rekap laporan Outbound maupun Gate Entry dalam format Excel/PDF di menu Laporan.',
                ],
            ],
            'operator_outbound' => [
                'title' => 'Operator Outbound (Staging FGW)',
                'badge' => 'bg-teal-600 text-white',
                'accent' => 'border-t-4 border-t-teal-600',
                'menus' => ['Dashboard (Outbound)', 'Shipments', 'Papan Staging (TV)'],
                'steps' => [
                    'Buka menu Shipments lalu klik "+ Buat Shipment" untuk memilih truk DISPATH yang sudah Check-In & di-approve Admin (atau klik langsung kartu truk di panel Truk Masuk).',
                    'Data Nopol, Driver, dan Shipment Group (8 digit) terisi otomatis. Jika dalam 1 truk ada >1 nomor shipment, isi kolom opsional "Nomor Shipment Tambahan".',
                    'Kerjakan form inspeksi dan unggah seluruh foto titik SOP menggunakan kamera langsung (auto-save berjalan otomatis saat berpindah halaman).',
                    'Pastikan seluruh titik SOP wajib lengkap 100%, lalu klik "Submit Staging" agar Admin dapat membuatkan Draft Gate Pass.',
                ],
            ],
            'admin_inbound' => [
                'title' => 'Admin Inbound (Weighbridge / WB)',
                'badge' => 'bg-amber-600 text-white',
                'accent' => 'border-t-4 border-t-amber-600',
                'menus' => ['Dashboard (Inbound & Gate)', 'Weighbridge (WB)', 'Inbound (Unloading RM)', 'Gate Entry'],
                'steps' => [
                    'Buka menu Weighbridge (WB) untuk melihat seluruh kendaraan yang wajib timbang (selain barang bebas WB seperti PULP).',
                    'Saat truk naik timbangan pertama, klik "Timbang In" untuk mencatat jam masuk timbangan.',
                    'Setelah proses unloading dan/atau review BondedZone selesai, klik "Timbang Out" saat truk menimbang keluar.',
                    'Status Timbang Out menjadi syarat wajib agar Pos Security bisa melakukan Check-Out (tombol Check-Out terbuka otomatis).',
                    'Gunakan tombol Excel / PDF di halaman Weighbridge untuk mencetak laporan harian/bulanan timbangan.',
                ],
            ],
            'operator_inbound' => [
                'title' => 'Operator Inbound (Unloading RM)',
                'badge' => 'bg-cyan-700 text-white',
                'accent' => 'border-t-4 border-t-cyan-700',
                'menus' => ['Dashboard (Inbound)', 'Inbound (Unloading RM)'],
                'steps' => [
                    'Buka menu Inbound (Unloading RM) pada tab "Di Dalam SPV".',
                    'Klik tombol "Input Unloading & Foto" pada baris truk yang sedang bongkar.',
                    'Periksa/lengkapi No. PO (awalan 47...), No. Surat Jalan (terisi otomatis dari Check-In, tetap bisa diedit), dan Quantity barang.',
                    'Ambil 3 foto wajib menggunakan kamera fullscreen (sama seperti kamera SOP Staging): (1) Foto Segel Truk, (2) Foto Surat Jalan, (3) Foto Body Truk / Segel Bea Cukai yang belum disobek.',
                    'Pastikan preview 3 foto sudah tampil, lalu klik "Simpan & Kirim ke BondedZone".',
                ],
            ],
            'bondedzone' => [
                'title' => 'BondedZone (Bea Cukai / Segel)',
                'badge' => 'bg-purple-700 text-white',
                'accent' => 'border-t-4 border-t-purple-700',
                'menus' => ['Dashboard (Outbound & Inbound)', 'Inbound (Unloading RM)', 'Gate Pass'],
                'steps' => [
                    'Pada alur INBOUND: buka menu Inbound (Unloading RM) tab "Review BondedZone", klik "Review BondedZone", periksa foto segel & surat jalan (klik gambar untuk zoom).',
                    'Pilih keputusan status: Approve (Hijau) jika sesuai, Pending (Merah) jika perlu perbaikan, atau Reject (Hitam) jika ditolak (Pending & Reject wajib isi alasan).',
                    'Pada alur OUTBOUND: buka menu Gate Pass, periksa dokumen yang sudah ditandatangani Supervisor (Issued by) dan Manager (Authorized by).',
                    'Klik tanda tangan tahap "Acknowledge by (BondedZone)" dengan QR stamp elektronik agar Security dapat melakukan Check-Out truk.',
                ],
            ],
            'supervisor' => [
                'title' => 'Supervisor (Otorisasi Tahap 1)',
                'badge' => 'bg-blue-700 text-white',
                'accent' => 'border-t-4 border-t-blue-700',
                'menus' => ['Dashboard (Semua Tab)', 'Gate Entry', 'Shipments', 'Gate Pass', 'Laporan', 'Petugas', 'Persetujuan TTD User'],
                'steps' => [
                    'Pantau seluruh KPI Outbound, Inbound, dan Gate & WB melalui 3 tab di halaman Dashboard.',
                    'Buka menu Gate Pass untuk menandatangani Draft GP pada kolom "Issued by (Supervisor)".',
                    'Kelola persetujuan tanda tangan digital user baru di menu "Persetujuan TTD User" dan pantau Mode Darurat bila diperlukan.',
                ],
            ],
            'manager' => [
                'title' => 'Manager (Otorisasi Tahap 2)',
                'badge' => 'bg-fuchsia-700 text-white',
                'accent' => 'border-t-4 border-t-fuchsia-700',
                'menus' => ['Dashboard', 'Gate Entry', 'Shipments', 'Gate Pass', 'Laporan'],
                'steps' => [
                    'Buka menu Gate Pass lalu lakukan otorisasi tanda tangan QR pada kolom "Authorized by (Manager)" setelah Supervisor menandatangani.',
                    'Pantau capaian KPI Staging, Dwell Time, dan laporan Excel/PDF seluruh departemen di menu Laporan.',
                ],
            ],
            'superadmin' => [
                'title' => 'Superadmin (Full Access & Master Data)',
                'badge' => 'bg-emerald-700 text-white',
                'accent' => 'border-t-4 border-t-emerald-700',
                'menus' => ['Seluruh Menu Operasional, Otorisasi & Master Pengaturan'],
                'steps' => [
                    'Memiliki akses penuh ke seluruh fitur Outbound, Inbound, Weighbridge, Gate Entry, Gate Pass, dan Laporan.',
                    'Mengatur Master Umum (Gate) di sidebar Pengaturan: Kategori User, Jenis Barang (termasuk flag Wajib WB & Wajib BondedZone), Transporter, Supplier/Customer, dan Tujuan.',
                    'Mengelola akun pengguna beserta Logistics Scope (Outbound / Inbound) di menu Akun Pengguna.',
                ],
            ],
        ];
    @endphp

    <div class="space-y-6" x-data="{ activeSection: 'all', selectedRole: '{{ $activeRoleKey }}' }">
        {{-- Hero Header --}}
        <div class="rounded-3xl p-6 text-white shadow-lg relative overflow-hidden"
             style="background: linear-gradient(135deg, #0b1d3a 0%, #1a3c6e 55%, #0d5950 100%);">
            <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
                <div>
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[11px] font-bold bg-emerald-500/20 text-emerald-200 border border-emerald-400/30 mb-2">
                        <i class="ph-fill ph-book-open-text"></i>
                        Pusat Bantuan &amp; SOP Sistem SPV-Track
                    </span>
                    <h1 class="text-xl sm:text-2xl font-black tracking-tight">Tata Cara Penggunaan &amp; Kamus Status Seragam</h1>
                    <p class="text-xs text-slate-200 mt-1 max-w-2xl">
                        Panduan lengkap alur operasional Outbound, Inbound, Weighbridge, BondedZone, dan Pos Security sesuai role Anda, lengkap dengan warna kapsul status yang seragam dengan database.
                    </p>
                </div>
                <div class="flex flex-wrap items-center gap-2 bg-white/10 border border-white/15 rounded-2xl px-4 py-3 shrink-0">
                    <div class="text-right">
                        <p class="text-[10px] uppercase tracking-wider text-emerald-200 font-bold">Role Login Anda</p>
                        <p class="text-sm font-extrabold text-white">{{ strtoupper($currentUser?->role ?? '-') }}{{ $currentUser?->logistics_scope ? ' (' . strtoupper($currentUser->logistics_scope) . ')' : '' }}</p>
                    </div>
                </div>
            </div>

            {{-- Quick Navigation Pills --}}
            <div class="flex flex-wrap gap-2 mt-5 pt-4 border-t border-white/15 text-xs font-bold">
                <button type="button" @click="activeSection = 'all'"
                        :class="activeSection === 'all' ? 'bg-white text-slate-900 shadow-sm' : 'bg-white/10 text-white hover:bg-white/20'"
                        class="px-3.5 py-1.5 rounded-xl transition-all">Tampilkan Semua</button>
                <button type="button" @click="activeSection = 'flowchart'"
                        :class="activeSection === 'flowchart' ? 'bg-white text-slate-900 shadow-sm' : 'bg-white/10 text-white hover:bg-white/20'"
                        class="px-3.5 py-1.5 rounded-xl transition-all">1. Flowchart Alur Sistem</button>
                <button type="button" @click="activeSection = 'roles'"
                        :class="activeSection === 'roles' ? 'bg-white text-slate-900 shadow-sm' : 'bg-white/10 text-white hover:bg-white/20'"
                        class="px-3.5 py-1.5 rounded-xl transition-all">2. Panduan Per Role</button>
                <button type="button" @click="activeSection = 'statuses'"
                        :class="activeSection === 'statuses' ? 'bg-white text-slate-900 shadow-sm' : 'bg-white/10 text-white hover:bg-white/20'"
                        class="px-3.5 py-1.5 rounded-xl transition-all">3. Kamus Status Seragam</button>
            </div>
        </div>

        {{-- 1. FLOWCHART ALUR SISTEM --}}
        <div x-show="activeSection === 'all' || activeSection === 'flowchart'" class="space-y-5">
            {{-- Legend Warna Role --}}
            <div class="bg-white rounded-2xl p-4 border border-slate-200/80 shadow-sm flex flex-wrap items-center gap-2 text-[11px] font-bold">
                <span class="text-slate-500 uppercase tracking-wider mr-1">Kode Warna Role:</span>
                <span class="px-2.5 py-1 rounded-full bg-slate-800 text-white">Security</span>
                <span class="px-2.5 py-1 rounded-full bg-indigo-600 text-white">Admin Outbound</span>
                <span class="px-2.5 py-1 rounded-full bg-amber-600 text-white">Admin WB (Inbound)</span>
                <span class="px-2.5 py-1 rounded-full bg-teal-600 text-white">Operator</span>
                <span class="px-2.5 py-1 rounded-full bg-blue-700 text-white">Supervisor</span>
                <span class="px-2.5 py-1 rounded-full bg-fuchsia-700 text-white">Manager</span>
                <span class="px-2.5 py-1 rounded-full bg-purple-700 text-white">BondedZone</span>
            </div>

            {{-- Flowchart A: Outbound --}}
            <div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-sm">
                <div class="flex flex-wrap items-center justify-between gap-2 pb-4 mb-4 border-b border-slate-100">
                    <div class="flex items-center gap-2.5">
                        <span class="w-8 h-8 rounded-xl bg-blue-600 text-white flex items-center justify-center font-bold"><i class="ph-bold ph-export"></i></span>
                        <div>
                            <h2 class="text-sm font-extrabold text-slate-800">Flowchart Alur OUTBOUND (DISPATH — Awalan Dokumen <span class="font-mono text-blue-700">8...</span>)</h2>
                            <p class="text-[11px] text-slate-500">Dari truk masuk Pos Security, Staging 29 Titik SOP, hingga 4-TTD Gate Pass &amp; Check-Out.</p>
                        </div>
                    </div>
                    <span class="text-[10px] font-bold px-2.5 py-1 rounded-full bg-blue-50 text-blue-700 border border-blue-200">8 Langkah Berurutan</span>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
                    @php
                        $outboundSteps = [
                            ['no' => '1', 'role' => 'Security', 'bg' => 'bg-slate-800', 'card' => 'bg-slate-50 border-slate-200', 'title' => 'Check-In & Cek Banned', 'desc' => 'Input data truk + KTP. Sistem cek List Banned otomatis.', 'status' => 'Masuk / Menunggu Approval', 'badge' => 'bg-blue-50 text-blue-700 border-blue-200'],
                            ['no' => '2', 'role' => 'Admin Outbound', 'bg' => 'bg-indigo-600', 'card' => 'bg-indigo-50/50 border-indigo-200', 'title' => 'Approve & Arahan Lokasi', 'desc' => 'Klik Approve & tulis catatan lokasi staging untuk Operator.', 'status' => 'Siap Staging / Diarahkan', 'badge' => 'bg-indigo-50 text-indigo-700 border-indigo-200'],
                            ['no' => '3', 'role' => 'Operator Outbound', 'bg' => 'bg-teal-600', 'card' => 'bg-teal-50/50 border-teal-200', 'title' => 'Staging & 29 Titik SOP', 'desc' => 'Pilih truk dari Security, foto SOP + inspeksi, lalu Submit.', 'status' => 'Submitted', 'badge' => 'bg-teal-50 text-teal-700 border-teal-200'],
                            ['no' => '4', 'role' => 'Admin Outbound', 'bg' => 'bg-indigo-600', 'card' => 'bg-indigo-50/50 border-indigo-200', 'title' => 'Buat Draft Gate Pass', 'desc' => 'Kelompokkan 1/lebih shipment truk sama menjadi Draft GP.', 'status' => 'Draft GP', 'badge' => 'bg-slate-100 text-slate-700 border-slate-300'],
                            ['no' => '5', 'role' => 'Supervisor', 'bg' => 'bg-blue-700', 'card' => 'bg-blue-50/50 border-blue-200', 'title' => 'TTD Issued by', 'desc' => 'Tanda tangan QR tahap pertama pada Gate Pass.', 'status' => 'TTD Supervisor', 'badge' => 'bg-blue-50 text-blue-700 border-blue-200'],
                            ['no' => '6', 'role' => 'Manager', 'bg' => 'bg-fuchsia-700', 'card' => 'bg-fuchsia-50/50 border-fuchsia-200', 'title' => 'TTD Authorized by', 'desc' => 'Otorisasi QR tahap kedua pada Gate Pass.', 'status' => 'TTD Manager', 'badge' => 'bg-purple-50 text-purple-700 border-purple-200'],
                            ['no' => '7', 'role' => 'BondedZone', 'bg' => 'bg-purple-700', 'card' => 'bg-purple-50/50 border-purple-200', 'title' => 'TTD Acknowledge by', 'desc' => 'Persetujuan QR tahap ketiga sebelum truk diizinkan keluar.', 'status' => 'TTD BondedZone', 'badge' => 'bg-purple-100 text-purple-800 border-purple-300'],
                            ['no' => '8', 'role' => 'Security', 'bg' => 'bg-emerald-700', 'card' => 'bg-emerald-50/50 border-emerald-200', 'title' => 'Check-Out & Cetak PDF', 'desc' => 'Check-Out membuka kunci & menandatangani Security checked by.', 'status' => 'Sudah Keluar', 'badge' => 'bg-slate-100 text-slate-600 border-slate-200'],
                        ];
                    @endphp
                    @foreach($outboundSteps as $st)
                        <div class="rounded-xl p-3.5 border {{ $st['card'] }} flex flex-col justify-between">
                            <div>
                                <div class="flex items-center justify-between gap-2 mb-2">
                                    <span class="px-2 py-0.5 rounded-md text-[10px] font-bold text-white {{ $st['bg'] }}">{{ $st['no'] }}. {{ $st['role'] }}</span>
                                    <i class="ph-bold ph-arrow-right text-slate-300"></i>
                                </div>
                                <p class="text-xs font-extrabold text-slate-800">{{ $st['title'] }}</p>
                                <p class="text-[11px] text-slate-600 mt-1 leading-relaxed">{{ $st['desc'] }}</p>
                            </div>
                            <div class="mt-3 pt-2 border-t border-slate-200/70">
                                <span class="inline-block px-2 py-0.5 rounded-full text-[10px] font-bold border {{ $st['badge'] }}">{{ $st['status'] }}</span>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            {{-- Flowchart B: Inbound --}}
            <div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-sm">
                <div class="flex flex-wrap items-center justify-between gap-2 pb-4 mb-4 border-b border-slate-100">
                    <div class="flex items-center gap-2.5">
                        <span class="w-8 h-8 rounded-xl bg-teal-600 text-white flex items-center justify-center font-bold"><i class="ph-bold ph-arrow-square-in"></i></span>
                        <div>
                            <h2 class="text-sm font-extrabold text-slate-800">Flowchart Alur INBOUND (RAW MATERIAL — Awalan No. PO <span class="font-mono text-teal-700">47...</span>)</h2>
                            <p class="text-[11px] text-slate-500">Dari Security Check-In, Timbang In WB, Unloading + 3 Foto, Approval BondedZone, Timbang Out WB, hingga Check-Out.</p>
                        </div>
                    </div>
                    <span class="text-[10px] font-bold px-2.5 py-1 rounded-full bg-teal-50 text-teal-700 border border-teal-200">6 Langkah Berurutan</span>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
                    @php
                        $inboundSteps = [
                            ['no' => '1', 'role' => 'Security', 'bg' => 'bg-slate-800', 'card' => 'bg-slate-50 border-slate-200', 'title' => 'Check-In & Wajib KTP', 'desc' => 'Catat kedatangan Raw Material, No. PO (47...), & cek List Banned.', 'status' => 'Masuk / Menunggu Approval', 'badge' => 'bg-blue-50 text-blue-700 border-blue-200'],
                            ['no' => '2', 'role' => 'Admin WB', 'bg' => 'bg-amber-600', 'card' => 'bg-amber-50/50 border-amber-200', 'title' => 'Timbang In (Weighbridge)', 'desc' => 'Klik Timbang In di menu Weighbridge (khusus PULP bebas WB).', 'status' => 'Sedang Diproses', 'badge' => 'bg-amber-50 text-amber-700 border-amber-200'],
                            ['no' => '3', 'role' => 'Operator Inbound', 'bg' => 'bg-teal-600', 'card' => 'bg-teal-50/50 border-teal-200', 'title' => 'Unloading & 3 Foto', 'desc' => 'Input PO, No. SJ, Qty, serta foto segel, SJ, & segel Bea Cukai.', 'status' => 'Menunggu BondedZone', 'badge' => 'bg-slate-100 text-slate-700 border-slate-300'],
                            ['no' => '4', 'role' => 'BondedZone', 'bg' => 'bg-purple-700', 'card' => 'bg-purple-50/50 border-purple-200', 'title' => 'Approval Segel & Dokumen', 'desc' => 'Pilih Approve (Hijau), Pending (Merah), atau Reject (Hitam).', 'status' => 'Approve (Hijau)', 'badge' => 'bg-emerald-100 text-emerald-800 border-emerald-300'],
                            ['no' => '5', 'role' => 'Admin WB', 'bg' => 'bg-amber-600', 'card' => 'bg-amber-50/50 border-amber-200', 'title' => 'Timbang Out (Weighbridge)', 'desc' => 'Klik Timbang Out setelah bongkar selesai agar Check-Out terbuka.', 'status' => 'Siap Keluar', 'badge' => 'bg-emerald-50 text-emerald-700 border-emerald-200'],
                            ['no' => '6', 'role' => 'Security', 'bg' => 'bg-emerald-700', 'card' => 'bg-emerald-50/50 border-emerald-200', 'title' => 'Verifikasi & Check-Out', 'desc' => 'Upload foto tiket WB (jika perlu) lalu klik Check-Out.', 'status' => 'Sudah Keluar', 'badge' => 'bg-slate-100 text-slate-600 border-slate-200'],
                        ];
                    @endphp
                    @foreach($inboundSteps as $st)
                        <div class="rounded-xl p-3.5 border {{ $st['card'] }} flex flex-col justify-between">
                            <div>
                                <div class="flex items-center justify-between gap-2 mb-2">
                                    <span class="px-2 py-0.5 rounded-md text-[10px] font-bold text-white {{ $st['bg'] }}">{{ $st['no'] }}. {{ $st['role'] }}</span>
                                    <i class="ph-bold ph-arrow-right text-slate-300"></i>
                                </div>
                                <p class="text-xs font-extrabold text-slate-800">{{ $st['title'] }}</p>
                                <p class="text-[11px] text-slate-600 mt-1 leading-relaxed">{{ $st['desc'] }}</p>
                            </div>
                            <div class="mt-3 pt-2 border-t border-slate-200/70">
                                <span class="inline-block px-2 py-0.5 rounded-full text-[10px] font-bold border {{ $st['badge'] }}">{{ $st['status'] }}</span>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        {{-- 2. TATA CARA PENGGUNAAN SESUAI ROLE --}}
        <div x-show="activeSection === 'all' || activeSection === 'roles'" class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-sm">
            <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-3 pb-4 mb-4 border-b border-slate-100">
                <div>
                    <h2 class="text-base font-extrabold text-slate-800">Panduan Penggunaan Sesuai Role</h2>
                    <p class="text-xs text-slate-500">Pilih role untuk melihat langkah operasional dan menu yang digunakan.</p>
                </div>
                <div class="flex flex-wrap gap-1.5">
                    @foreach($rolesGuide as $rKey => $rInfo)
                        <button type="button" @click="selectedRole = '{{ $rKey }}'"
                                :class="selectedRole === '{{ $rKey }}' ? '{{ $rInfo['badge'] }} shadow-sm' : 'bg-slate-100 text-slate-600 hover:bg-slate-200'"
                                class="px-2.5 py-1.5 rounded-lg text-[11px] font-bold transition-all">
                            {{ $rInfo['title'] }}
                            @if($rKey === $activeRoleKey)
                                <span class="ml-1 text-[9px] underline">(Anda)</span>
                            @endif
                        </button>
                    @endforeach
                </div>
            </div>

            @foreach($rolesGuide as $rKey => $rInfo)
                <div x-show="selectedRole === '{{ $rKey }}'" class="rounded-2xl border border-slate-200 bg-slate-50/50 p-5 {{ $rInfo['accent'] }}">
                    <div class="flex flex-wrap items-center justify-between gap-2 mb-4">
                        <div class="flex items-center gap-2.5">
                            <span class="px-3 py-1 rounded-lg text-xs font-extrabold {{ $rInfo['badge'] }}">{{ $rInfo['title'] }}</span>
                            @if($rKey === $activeRoleKey)
                                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800 border border-emerald-200">Role Anda Saat Ini</span>
                            @endif
                        </div>
                        <div class="flex flex-wrap items-center gap-1.5 text-[11px]">
                            <span class="text-slate-400 font-semibold">Menu Akses:</span>
                            @foreach($rInfo['menus'] as $menuName)
                                <span class="px-2 py-0.5 rounded-md bg-white border border-slate-200 font-semibold text-slate-700">{{ $menuName }}</span>
                            @endforeach
                        </div>
                    </div>

                    <ol class="space-y-2.5">
                        @foreach($rInfo['steps'] as $idx => $stepText)
                            <li class="flex items-start gap-3 bg-white p-3 rounded-xl border border-slate-200/80 text-xs text-slate-700">
                                <span class="w-6 h-6 rounded-full {{ $rInfo['badge'] }} text-[11px] font-bold flex items-center justify-center shrink-0">{{ $idx + 1 }}</span>
                                <span class="leading-relaxed pt-0.5">{{ $stepText }}</span>
                            </li>
                        @endforeach
                    </ol>
                </div>
            @endforeach
        </div>

        {{-- 3. KAMUS STATUS SERAGAM (UI <-> DATABASE) --}}
        <div x-show="activeSection === 'all' || activeSection === 'statuses'" class="space-y-5">
            <div class="bg-blue-50 border border-blue-200 rounded-2xl p-4 text-xs text-blue-900 flex items-start gap-2.5">
                <i class="ph-fill ph-info text-lg text-blue-600 shrink-0 mt-0.5"></i>
                <div>
                    <p class="font-bold">Standar Penamaan &amp; Warna Kapsul Status (Single Source of Truth)</p>
                    <p class="mt-0.5 text-blue-800">Seluruh kapsul warna dan teks di bawah ini diambil langsung dari definisi model &amp; service sistem (<span class="font-mono">OperationalStatusService</span>, <span class="font-mono">GateEntry::STATUS_META</span>, dan <span class="font-mono">InboundEntry::BONDED_META</span>) sehingga 100% seragam antara tampilan layar, laporan PDF/Excel, dan nilai di database.</p>
                </div>
            </div>

            {{-- Table A: Gate Entry --}}
            <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
                <div class="px-5 py-3.5 border-b border-slate-100 bg-slate-50/70">
                    <h3 class="text-sm font-extrabold text-slate-800">A. Status Pos Security / Gate Entry (<span class="font-mono text-xs text-slate-500">gate_entries.status</span>)</h3>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse text-xs">
                        <thead>
                            <tr class="bg-slate-50 border-b border-slate-200 text-[10px] font-bold uppercase tracking-wider text-slate-500">
                                <th class="px-4 py-2.5 w-52">Kapsul Tampilan UI</th>
                                <th class="px-4 py-2.5 w-44">Nilai Database</th>
                                <th class="px-4 py-2.5">Arti &amp; Kapan Status Terjadi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach($gateStatuses as $st)
                                <tr>
                                    <td class="px-4 py-3">
                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-semibold border {{ $st['badge_class'] }}">
                                            <span class="w-1.5 h-1.5 rounded-full {{ $st['dot_class'] }}"></span>
                                            {{ $st['label'] }}
                                        </span>
                                    </td>
                                    <td class="px-4 py-3 font-mono text-[11px] text-slate-700">{{ $st['db_status'] }}</td>
                                    <td class="px-4 py-3 text-slate-600">{{ $st['description'] }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- Table B: Outbound Staging & Gate Pass --}}
            <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
                <div class="px-5 py-3.5 border-b border-slate-100 bg-slate-50/70">
                    <h3 class="text-sm font-extrabold text-slate-800">B. Status Outbound Staging &amp; Gate Pass (<span class="font-mono text-xs text-slate-500">shipments.status</span> &amp; <span class="font-mono text-xs text-slate-500">gate_passes.status</span>)</h3>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse text-xs">
                        <thead>
                            <tr class="bg-slate-50 border-b border-slate-200 text-[10px] font-bold uppercase tracking-wider text-slate-500">
                                <th class="px-4 py-2.5 w-52">Kapsul Tampilan UI</th>
                                <th class="px-4 py-2.5 w-48">Tabel &amp; Nilai Database</th>
                                <th class="px-4 py-2.5">Arti &amp; Kapan Status Terjadi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach($outboundStatuses as $st)
                                <tr>
                                    <td class="px-4 py-3">
                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-bold border {{ $st['badge_class'] }}">
                                            <span class="w-1.5 h-1.5 rounded-full {{ $st['dot_class'] }}"></span>
                                            {{ $st['label'] }}
                                        </span>
                                    </td>
                                    <td class="px-4 py-3 font-mono text-[11px] text-slate-700">{{ $st['db_table'] }}.{{ $st['db_status'] }}</td>
                                    <td class="px-4 py-3 text-slate-600"><strong>{{ $st['short_title'] }}:</strong> {{ $st['description'] }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- Table C: Inbound & BondedZone --}}
            <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
                <div class="px-5 py-3.5 border-b border-slate-100 bg-slate-50/70">
                    <h3 class="text-sm font-extrabold text-slate-800">C. Status Inbound &amp; Approval BondedZone (<span class="font-mono text-xs text-slate-500">inbound_entries.bonded_status</span>)</h3>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse text-xs">
                        <thead>
                            <tr class="bg-slate-50 border-b border-slate-200 text-[10px] font-bold uppercase tracking-wider text-slate-500">
                                <th class="px-4 py-2.5 w-52">Kapsul Tampilan UI</th>
                                <th class="px-4 py-2.5 w-44">Nilai Database</th>
                                <th class="px-4 py-2.5">Arti &amp; Kapan Status Terjadi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach($inboundStatuses as $st)
                                <tr>
                                    <td class="px-4 py-3">
                                        <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[11px] font-bold border {{ $st['badge_class'] }}">
                                            {{ $st['label'] }}
                                        </span>
                                    </td>
                                    <td class="px-4 py-3 font-mono text-[11px] text-slate-700">{{ $st['db_status'] }}</td>
                                    <td class="px-4 py-3 text-slate-600">{{ $st['description'] }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</x-layout>
