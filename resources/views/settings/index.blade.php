<x-layout :title="'Pusat Pengaturan & Master Data'">

    <!-- Header Section Card -->
    <div class="bg-white rounded-2xl sm:rounded-3xl p-4 sm:p-5 lg:p-6 border border-gray-100 shadow-[0_1px_6px_rgba(40,84,145,0.05)] mb-6">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <div class="flex items-center gap-2">
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-blue-100 text-spv-blue">
                        Sistem Konfigurasi
                    </span>
                    <span class="text-xs text-gray-400">&bull;</span>
                    <span class="text-xs text-emerald-600 font-semibold flex items-center gap-1">
                        <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
                        Database PostgreSQL Aktif
                    </span>
                </div>
                <h1 class="text-xl lg:text-2xl font-black text-gray-800 mt-1.5 tracking-tight">Pusat Pengaturan & Master Data</h1>
                <p class="text-xs text-gray-500 mt-1">Konfigurasi hak akses pengguna, tata kelola {{ $totalSop }} titik SOP evidence, dan parameter operasional warehouse.</p>
            </div>

            <div class="flex items-center gap-2.5 flex-wrap w-full sm:w-auto">
                <a href="{{ route('settings.sop.index') }}"
                   class="flex items-center justify-center gap-2 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold px-3.5 py-2.5 rounded-xl shadow-[0_4px_12px_rgba(5,158,61,0.25)] transition-all flex-1 sm:flex-none">
                    <i class="ph-bold ph-list-checks text-base"></i>
                    Kelola Titik SOP
                </a>
                <a href="{{ route('settings.users.index') }}"
                   class="flex items-center justify-center gap-2 bg-spv-blue hover:bg-blue-800 text-white text-xs font-bold px-3.5 py-2.5 rounded-xl shadow-[0_4px_12px_rgba(40,84,145,0.25)] transition-all flex-1 sm:flex-none">
                    <i class="ph-bold ph-user-plus text-base"></i>
                    Kelola Pengguna
                </a>
            </div>
        </div>
    </div>

    <!-- Navigation Tabs -->
    @include('settings.tabs', ['active' => 'index'])

    <!-- Sub-Menu Navigation & Overview Cards -->
    <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-5 mb-8">

        <!-- Card 1: Pengguna -->
        <div class="bg-white rounded-2xl p-5 border border-gray-100 shadow-[0_2px_10px_rgba(15,23,42,0.04)] hover:border-blue-200 hover:shadow-md transition-all flex flex-col justify-between group">
            <div>
                <div class="flex items-center justify-between mb-4">
                    <div class="w-11 h-11 rounded-xl bg-blue-50 text-spv-blue border border-blue-100 flex items-center justify-center">
                        <i class="ph-fill ph-users text-2xl group-hover:scale-105 transition-transform"></i>
                    </div>
                    <span class="text-xs font-mono font-bold px-2.5 py-1 rounded-full bg-blue-50 text-spv-blue border border-blue-100">
                        {{ $totalUsers }} Akun
                    </span>
                </div>
                <h3 class="text-base font-bold text-gray-800">Manajemen Pengguna</h3>
                <p class="text-xs text-gray-500 mt-1.5 leading-relaxed">Kelola akun warehouse login, reset password, dan penugasan role hak akses pengguna.</p>

                <div class="mt-4 pt-3 border-t border-gray-100 grid grid-cols-2 gap-x-4 gap-y-1.5 text-xs">
                    <div class="flex items-center justify-between text-gray-600">
                        <span>Superadmin:</span>
                        <span class="font-bold font-mono text-purple-600">{{ $totalSuperadmin }}</span>
                    </div>
                    <div class="flex items-center justify-between text-gray-600">
                        <span>Admin:</span>
                        <span class="font-bold font-mono text-spv-blue">{{ $totalAdmin }}</span>
                    </div>
                    <div class="flex items-center justify-between text-gray-600">
                        <span>Supervisor:</span>
                        <span class="font-bold font-mono text-teal-700">{{ $totalSupervisor ?? 0 }}</span>
                    </div>
                    <div class="flex items-center justify-between text-gray-600">
                        <span>Manager:</span>
                        <span class="font-bold font-mono text-amber-600">{{ $totalManager ?? 0 }}</span>
                    </div>
                    <div class="flex items-center justify-between text-gray-600">
                        <span>BondedZone:</span>
                        <span class="font-bold font-mono text-violet-600">{{ $totalBondedZone ?? 0 }}</span>
                    </div>
                    <div class="flex items-center justify-between text-gray-600">
                        <span>Security:</span>
                        <span class="font-bold font-mono text-rose-600">{{ $totalSecurity ?? 0 }}</span>
                    </div>
                    <div class="flex items-center justify-between text-gray-600">
                        <span>Operator:</span>
                        <span class="font-bold font-mono text-emerald-600">{{ $totalOperator }}</span>
                    </div>
                </div>
            </div>

            <a href="{{ route('settings.users.index') }}"
               class="mt-5 w-full flex items-center justify-center gap-2 py-2.5 px-3 rounded-xl bg-gray-50 hover:bg-spv-blue hover:text-white text-gray-700 text-xs font-bold transition-all border border-gray-200 hover:border-spv-blue">
                <span>Buka Pengguna</span>
                <i class="ph-bold ph-arrow-right text-xs"></i>
            </a>
        </div>

        <!-- Card 2: Master Umum (Gate) -->
        <div class="bg-white rounded-2xl p-5 border border-gray-100 shadow-[0_2px_10px_rgba(15,23,42,0.04)] hover:border-indigo-200 hover:shadow-md transition-all flex flex-col justify-between group">
            <div>
                <div class="flex items-center justify-between mb-4">
                    <div class="w-11 h-11 rounded-xl bg-indigo-50 text-indigo-600 border border-indigo-100 flex items-center justify-center">
                        <i class="ph-fill ph-shield-check text-2xl group-hover:scale-105 transition-transform"></i>
                    </div>
                    <span class="text-xs font-mono font-bold px-2.5 py-1 rounded-full bg-indigo-50 text-indigo-700 border border-indigo-100">
                        {{ $gateMastersStats['goods'] ?? 0 }} Barang
                    </span>
                </div>
                <h3 class="text-base font-bold text-gray-800">Master Umum (Gate)</h3>
                <p class="text-xs text-gray-500 mt-1.5 leading-relaxed">Master dropdown Pos Security: Kategori User, Jenis Barang, Transporter, Supplier/Customer, dan Tujuan.</p>

                <div class="mt-4 pt-3 border-t border-gray-100 grid grid-cols-2 gap-x-4 gap-y-1.5 text-xs">
                    <div class="flex items-center justify-between text-gray-600">
                        <span>Kategori:</span>
                        <span class="font-bold font-mono text-indigo-700">{{ $gateMastersStats['categories'] ?? 0 }}</span>
                    </div>
                    <div class="flex items-center justify-between text-gray-600">
                        <span>Transporter:</span>
                        <span class="font-bold font-mono text-indigo-700">{{ $gateMastersStats['transporters'] ?? 0 }}</span>
                    </div>
                    <div class="flex items-center justify-between text-gray-600">
                        <span>Supp/Cust:</span>
                        <span class="font-bold font-mono text-indigo-700">{{ $gateMastersStats['suppliers'] ?? 0 }}</span>
                    </div>
                    <div class="flex items-center justify-between text-gray-600">
                        <span>Driver:</span>
                        <span class="font-bold font-mono text-indigo-700">{{ $gateMastersStats['drivers'] ?? 0 }}</span>
                    </div>
                </div>
            </div>

            <a href="{{ route('settings.gate-masters.index') }}"
               class="mt-5 w-full flex items-center justify-center gap-2 py-2.5 px-3 rounded-xl bg-gray-50 hover:bg-indigo-600 hover:text-white text-gray-700 text-xs font-bold transition-all border border-gray-200 hover:border-indigo-600">
                <span>Kelola Master Gate</span>
                <i class="ph-bold ph-arrow-right text-xs"></i>
            </a>
        </div>

        <!-- Card 3: Master Inbound -->
        <div class="bg-white rounded-2xl p-5 border border-gray-100 shadow-[0_2px_10px_rgba(15,23,42,0.04)] hover:border-cyan-200 hover:shadow-md transition-all flex flex-col justify-between group">
            <div>
                <div class="flex items-center justify-between mb-4">
                    <div class="w-11 h-11 rounded-xl bg-cyan-50 text-cyan-700 border border-cyan-100 flex items-center justify-center">
                        <i class="ph-fill ph-arrow-square-in text-2xl group-hover:scale-105 transition-transform"></i>
                    </div>
                    <span class="text-xs font-mono font-bold px-2.5 py-1 rounded-full bg-cyan-50 text-cyan-800 border border-cyan-100">
                        Alur RM &amp; WB
                    </span>
                </div>
                <h3 class="text-base font-bold text-gray-800">Master Inbound</h3>
                <p class="text-xs text-gray-500 mt-1.5 leading-relaxed">Atur barang mana yang wajib approval BondedZone vs langsung bongkar area produksi, serta bebas timbang WB.</p>

                <div class="mt-4 pt-3 border-t border-gray-100 space-y-1.5 text-xs">
                    <div class="flex items-center justify-between text-gray-600">
                        <span>Wajib BondedZone:</span>
                        <span class="font-bold text-purple-700">{{ $gateMastersStats['bonded_goods'] ?? 0 }} Jenis</span>
                    </div>
                    <div class="flex items-center justify-between text-gray-600">
                        <span>Bebas Timbang WB:</span>
                        <span class="font-bold text-emerald-700">{{ $gateMastersStats['wb_exempt_goods'] ?? 0 }} Jenis</span>
                    </div>
                </div>
            </div>

            <a href="{{ route('settings.inbound-masters.index') }}"
               class="mt-5 w-full flex items-center justify-center gap-2 py-2.5 px-3 rounded-xl bg-gray-50 hover:bg-cyan-700 hover:text-white text-gray-700 text-xs font-bold transition-all border border-gray-200 hover:border-cyan-700">
                <span>Kelola Master Inbound</span>
                <i class="ph-bold ph-arrow-right text-xs"></i>
            </a>
        </div>

        <!-- Card 2: Master SOP -->
        <div class="bg-white rounded-2xl p-5 border border-gray-100 shadow-[0_2px_10px_rgba(15,23,42,0.04)] hover:border-emerald-200 hover:shadow-md transition-all flex flex-col justify-between group">
            <div>
                <div class="flex items-center justify-between mb-4">
                    <div class="w-11 h-11 rounded-xl bg-emerald-50 text-emerald-600 border border-emerald-100 flex items-center justify-center">
                        <i class="ph-fill ph-list-checks text-2xl group-hover:scale-105 transition-transform"></i>
                    </div>
                    <span class="text-xs font-mono font-bold px-2.5 py-1 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-100">
                        {{ $totalSop }} Titik SOP
                    </span>
                </div>
                <h3 class="text-base font-bold text-gray-800">Master Titik SOP</h3>
                <p class="text-xs text-gray-500 mt-1.5 leading-relaxed">Standar baku titik foto/dokumen/video staging di database dan urutan kartu.</p>

                <div class="mt-4 pt-3 border-t border-gray-100 space-y-1.5 text-xs">
                    <div class="flex items-center justify-between text-gray-600">
                        <span>Wajib Diisi:</span>
                        <span class="font-bold text-emerald-700">{{ $totalSopWajib }} Titik</span>
                    </div>
                    <div class="flex items-center justify-between text-gray-600">
                        <span>Format Foto Evidence:</span>
                        <span class="font-bold text-blue-600">{{ $totalSopFoto }} Titik</span>
                    </div>
                    <div class="flex items-center justify-between text-gray-600">
                        <span>Format Video Bukti:</span>
                        <span class="font-bold text-rose-600">{{ $totalSopVideo }} Titik</span>
                    </div>
                </div>
            </div>

            <a href="{{ route('settings.sop.index') }}"
               class="mt-5 w-full flex items-center justify-center gap-2 py-2.5 px-3 rounded-xl bg-gray-50 hover:bg-emerald-600 hover:text-white text-gray-700 text-xs font-bold transition-all border border-gray-200 hover:border-emerald-600">
                <span>Kelola Master SOP</span>
                <i class="ph-bold ph-arrow-right text-xs"></i>
            </a>
        </div>

        <!-- Card 4: Parameter Sistem -->
        <div class="bg-white rounded-2xl p-5 border border-gray-100 shadow-[0_2px_10px_rgba(15,23,42,0.04)] hover:border-teal-200 hover:shadow-md transition-all flex flex-col justify-between group">
            <div>
                <div class="flex items-center justify-between mb-4">
                    <div class="w-11 h-11 rounded-xl bg-teal-50 text-teal-700 border border-teal-100 flex items-center justify-center">
                        <i class="ph-fill ph-sliders text-2xl group-hover:scale-105 transition-transform"></i>
                    </div>
                    <span class="text-xs font-mono font-bold px-2.5 py-1 rounded-full bg-teal-50 text-teal-800 border border-teal-100">
                        {{ $settings->count() }} Parameter
                    </span>
                </div>
                <h3 class="text-base font-bold text-gray-800">Parameter Sistem</h3>
                <p class="text-xs text-gray-500 mt-1.5 leading-relaxed">Nama perusahaan, warehouse aktif, staging area, watermark dokumen, dan format unduhan.</p>

                <div class="mt-4 pt-3 border-t border-gray-100 space-y-1.5 text-xs">
                    <div class="flex items-center justify-between text-gray-600">
                        <span>SoftDeletes &amp; Arsip:</span>
                        <span class="font-bold text-emerald-600">Aktif</span>
                    </div>
                    <div class="flex items-center justify-between text-gray-600">
                        <span>Watermark PDF WIB:</span>
                        <span class="font-bold text-emerald-600">Aktif</span>
                    </div>
                    <div class="flex items-center justify-between text-gray-600">
                        <span>Format File Batch:</span>
                        <span class="font-bold text-gray-800 truncate pl-2">ZIP Evidence</span>
                    </div>
                </div>
            </div>

            <a href="{{ route('settings.system.index') }}"
               class="mt-5 w-full flex items-center justify-center gap-2 py-2.5 px-3 rounded-xl bg-gray-50 hover:bg-teal-700 hover:text-white text-gray-700 text-xs font-bold transition-all border border-gray-200 hover:border-teal-700">
                <span>Buka Parameter</span>
                <i class="ph-bold ph-arrow-right text-xs"></i>
            </a>
        </div>

        <!-- Card: Monitoring Sistem -->
        <div class="bg-white rounded-2xl p-5 border border-gray-100 shadow-[0_2px_10px_rgba(15,23,42,0.04)] hover:border-indigo-200 hover:shadow-md transition-all flex flex-col justify-between group">
            <div>
                <div class="flex items-center justify-between mb-4">
                    <div class="w-11 h-11 rounded-xl bg-indigo-50 text-indigo-600 border border-indigo-100 flex items-center justify-center">
                        <i class="ph-fill ph-pulse text-2xl group-hover:scale-105 transition-transform"></i>
                    </div>
                    <span class="text-xs font-mono font-bold px-2.5 py-1 rounded-full bg-indigo-50 text-indigo-700 border border-indigo-100">
                        Superadmin
                    </span>
                </div>
                <h3 class="text-base font-bold text-gray-800">Monitoring Sistem</h3>
                <p class="text-xs text-gray-500 mt-1.5 leading-relaxed">
                    Pantau grafik harian aktivitas login &amp; logout pengguna, jenis perangkat (device/browser), jam akses, dan percobaan login gagal.
                </p>
            </div>
            <a href="{{ route('settings.monitoring.index') }}"
               class="mt-5 w-full flex items-center justify-center gap-2 py-2.5 px-3 rounded-xl bg-gray-50 hover:bg-indigo-600 hover:text-white text-gray-700 text-xs font-bold transition-all border border-gray-200 hover:border-indigo-600">
                <span>Buka Monitoring</span>
                <i class="ph-bold ph-arrow-right text-xs"></i>
            </a>
        </div>

        <!-- Card 5: Master Warehouse Eksternal -->
        <div class="bg-white rounded-2xl p-5 border border-gray-100 shadow-[0_2px_10px_rgba(15,23,42,0.04)] hover:border-blue-200 hover:shadow-md transition-all flex flex-col justify-between group">
            <div>
                <div class="flex items-center justify-between mb-4">
                    <div class="w-11 h-11 rounded-xl bg-blue-50 text-blue-600 border border-blue-100 flex items-center justify-center">
                        <i class="ph-fill ph-warehouse text-2xl group-hover:scale-105 transition-transform"></i>
                    </div>
                    <span class="text-xs font-mono font-bold px-2.5 py-1 rounded-full bg-blue-50 text-spv-blue border border-blue-100">
                        {{ $totalExternalWarehouses }} PT Rekanan
                    </span>
                </div>
                <h3 class="text-base font-bold text-gray-800">Warehouse Eksternal</h3>
                <p class="text-xs text-gray-500 mt-1.5 leading-relaxed">Kelola master data rekanan logistik luar, kontak PIC, dan opsi pilihan dropdown Field App.</p>

                <div class="mt-4 pt-3 border-t border-gray-100 space-y-1.5 text-xs">
                    <div class="flex items-center justify-between text-gray-600">
                        <span>Status Aktif:</span>
                        <span class="font-bold text-emerald-600">{{ $totalExternalWarehousesActive }} Gudang</span>
                    </div>
                    <div class="flex items-center justify-between text-gray-600">
                        <span>Status Nonaktif:</span>
                        <span class="font-bold text-red-500">{{ $totalExternalWarehouses - $totalExternalWarehousesActive }} Gudang</span>
                    </div>
                    <div class="flex items-center justify-between text-gray-600">
                        <span>Penyimpanan:</span>
                        <span class="font-bold text-gray-800">Tabel Database</span>
                    </div>
                </div>
            </div>

            <a href="{{ route('settings.external-warehouses.index') }}"
               class="mt-5 w-full flex items-center justify-center gap-2 py-2.5 px-3 rounded-xl bg-gray-50 hover:bg-blue-600 hover:text-white text-gray-700 text-xs font-bold transition-all border border-gray-200 hover:border-blue-600">
                <span>Kelola Warehouse</span>
                <i class="ph-bold ph-arrow-right text-xs"></i>
            </a>
        </div>

        <!-- Card 6: Master Customer -->
        <div class="bg-white rounded-2xl p-5 border border-gray-100 shadow-[0_2px_10px_rgba(15,23,42,0.04)] hover:border-sky-200 hover:shadow-md transition-all flex flex-col justify-between group">
            <div>
                <div class="flex items-center justify-between mb-4">
                    <div class="w-11 h-11 rounded-xl bg-sky-50 text-sky-600 border border-sky-100 flex items-center justify-center">
                        <i class="ph-fill ph-users-three text-2xl group-hover:scale-105 transition-transform"></i>
                    </div>
                    <span class="text-xs font-mono font-bold px-2.5 py-1 rounded-full bg-sky-50 text-sky-700 border border-sky-100">
                        {{ $totalCustomers ?? 0 }} Customer
                    </span>
                </div>
                <h3 class="text-base font-bold text-gray-800">Master Customer</h3>
                <p class="text-xs text-gray-500 mt-1.5 leading-relaxed">Daftar Customer SAP (12 kolom) untuk dropdown tujuan pengiriman &amp; import/export Excel.</p>
                <div class="mt-4 pt-3 border-t border-gray-100 space-y-1.5 text-xs">
                    <div class="flex items-center justify-between text-gray-600">
                        <span>Status Aktif:</span>
                        <span class="font-bold text-emerald-600">{{ $totalCustomersActive ?? 0 }} Baris</span>
                    </div>
                </div>
            </div>
            <a href="{{ route('settings.customers.index') }}"
               class="mt-5 w-full flex items-center justify-center gap-2 py-2.5 px-3 rounded-xl bg-gray-50 hover:bg-sky-600 hover:text-white text-gray-700 text-xs font-bold transition-all border border-gray-200 hover:border-sky-600">
                <span>Kelola Customer</span>
                <i class="ph-bold ph-arrow-right text-xs"></i>
            </a>
        </div>

        <!-- Card 7: Master EMKL -->
        <div class="bg-white rounded-2xl p-5 border border-gray-100 shadow-[0_2px_10px_rgba(15,23,42,0.04)] hover:border-indigo-200 hover:shadow-md transition-all flex flex-col justify-between group">
            <div>
                <div class="flex items-center justify-between mb-4">
                    <div class="w-11 h-11 rounded-xl bg-indigo-50 text-indigo-600 border border-indigo-100 flex items-center justify-center">
                        <i class="ph-fill ph-buildings text-2xl group-hover:scale-105 transition-transform"></i>
                    </div>
                    <span class="text-xs font-mono font-bold px-2.5 py-1 rounded-full bg-indigo-50 text-indigo-700 border border-indigo-100">
                        {{ $totalEmkls ?? 0 }} EMKL
                    </span>
                </div>
                <h3 class="text-base font-bold text-gray-800">Master EMKL</h3>
                <p class="text-xs text-gray-500 mt-1.5 leading-relaxed">Daftar Agen Forwarding &amp; EMKL untuk dropdown Field App dan kolom Carrier Gate Pass.</p>
                <div class="mt-4 pt-3 border-t border-gray-100 space-y-1.5 text-xs">
                    <div class="flex items-center justify-between text-gray-600">
                        <span>Status Aktif:</span>
                        <span class="font-bold text-emerald-600">{{ $totalEmklsActive ?? 0 }} EMKL</span>
                    </div>
                </div>
            </div>
            <a href="{{ route('settings.emkl.index') }}"
               class="mt-5 w-full flex items-center justify-center gap-2 py-2.5 px-3 rounded-xl bg-gray-50 hover:bg-indigo-600 hover:text-white text-gray-700 text-xs font-bold transition-all border border-gray-200 hover:border-indigo-600">
                <span>Kelola EMKL</span>
                <i class="ph-bold ph-arrow-right text-xs"></i>
            </a>
        </div>

    </div>

    <!-- Additional Info Section: Architecture & Storage Policy -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

        <!-- Architecture Card -->
        <div class="lg:col-span-2 bg-white rounded-2xl p-6 border border-gray-100 shadow-[0_1px_6px_rgba(40,84,145,0.04)]">
            <div class="flex items-center gap-3 mb-4">
                <div class="w-9 h-9 rounded-xl bg-blue-50 text-spv-blue flex items-center justify-center">
                    <i class="ph-fill ph-database text-xl"></i>
                </div>
                <div>
                    <h3 class="text-sm font-bold text-gray-800">Prinsip Master Data Tersimpan di Database</h3>
                    <p class="text-xs text-gray-500">Master SOP & Parameter tidak di-hardcode di kode program.</p>
                </div>
            </div>

            <div class="space-y-3 text-xs text-gray-600 leading-relaxed">
                <p>
                    Semua titik inspeksi ({{ $totalSop }} titik) disimpan secara dinamis pada tabel database <code class="px-1.5 py-0.5 rounded bg-gray-100 text-spv-blue font-mono font-bold">sop_photo_points</code>. Jika ada perubahan SOP operasional warehouse di masa depan, Administrator cukup memperbarui data dari menu ini tanpa memerlukan deploy ulang aplikasi.
                </p>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-2">
                    <div class="p-3.5 rounded-xl bg-gray-50 border border-gray-100">
                        <div class="flex items-center gap-2 font-bold text-gray-800 mb-1">
                            <i class="ph-bold ph-shield-check text-emerald-600"></i>
                            Evidence Append-Only
                        </div>
                        <p class="text-[11px] text-gray-500">Foto bukti staging tidak dapat dihapus sembarangan untuk menjamin integritas audit dan kepatuhan pengiriman.</p>
                    </div>

                    <div class="p-3.5 rounded-xl bg-gray-50 border border-gray-100">
                        <div class="flex items-center gap-2 font-bold text-gray-800 mb-1">
                            <i class="ph-bold ph-archive text-blue-600"></i>
                            SoftDeletes &amp; Arsip Master
                        </div>
                        <p class="text-[11px] text-gray-500">Seluruh data master dan shipment menggunakan soft delete tanpa force delete untuk menjaga riwayat audit tetap utuh.</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Quick Summary Box -->
        <div class="bg-gradient-to-br from-[#1a3c6e] via-[#285491] to-[#0d5950] rounded-2xl p-6 text-white shadow-lg flex flex-col justify-between">
            <div>
                <div class="flex items-center justify-between mb-4">
                    <span class="text-[11px] font-bold uppercase tracking-wider text-white/70">Status Database</span>
                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-500/30 text-emerald-200 border border-emerald-400/30">Sinkron</span>
                </div>
                <h3 class="text-lg font-extrabold text-white leading-tight">SPV-Track Master Control</h3>
                <p class="text-xs text-white/70 mt-2 leading-relaxed">
                    Sistem terhubung langsung ke database PostgreSQL lokal dengan <strong>{{ $totalSop }}</strong> master titik SOP terkonfigurasi untuk <strong>{{ $productTypesLabel }}</strong>.
                </p>

                <div class="mt-5 space-y-2 text-xs">
                    <div class="flex items-center justify-between py-1 border-b border-white/10 text-white/80">
                        <span>Total Akun Pengguna</span>
                        <span class="font-bold text-white">{{ $totalUsers }}</span>
                    </div>
                    <div class="flex items-center justify-between py-1 border-b border-white/10 text-white/80">
                        <span>Tingkat Peran Pengguna</span>
                        <span class="font-bold text-white text-right">{{ $totalRoles }} Role ({{ $rolesLabel }})</span>
                    </div>
                    <div class="flex items-center justify-between py-1 text-white/80">
                        <span>Titik Master SOP</span>
                        <span class="font-bold text-white">{{ $totalSop }} Titik</span>
                    </div>
                </div>
            </div>

            <div class="mt-6 pt-4 border-t border-white/10 flex items-center justify-between text-xs text-white/60">
                <span>Versi Schema: 2.1</span>
                <span>Waktu Server: WIB</span>
            </div>
        </div>

    </div>

</x-layout>
