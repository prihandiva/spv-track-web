<x-layout :title="'Parameter Sistem'">

    <!-- Header Section Card -->
    <div class="bg-white rounded-2xl sm:rounded-3xl p-4 sm:p-5 lg:p-6 border border-gray-100 shadow-[0_1px_6px_rgba(40,84,145,0.05)] mb-6">
        <h1 class="text-xl lg:text-2xl font-black text-gray-800 tracking-tight">Parameter Sistem & Warehouse</h1>
        <p class="text-xs text-gray-500 mt-1">Konfigurasi parameter operasional warehouse, penomoran seri Gate Pass, watermark dokumen, dan format unduhan yang disimpan di database.</p>
    </div>

    <!-- Navigation Tabs -->
    @include('settings.tabs', ['active' => 'system'])

    @php
        $appName = $settings['app_name']->value ?? 'SPV-Track Logistic Monitoring';
        $companyName = $settings['company_name']->value ?? 'PT SPV Evidence Logistics';
        $warehouseName = $settings['warehouse_default_name']->value ?? 'Warehouse A (Fiber & Sodium)';
        
        $locations = $settings['warehouse_locations']->value ?? '["Atas", "Tengah", "Bawah"]';
        if (is_string($locations) && str_starts_with($locations, '[')) {
            $locationsArr = json_decode($locations, true) ?: ['Atas', 'Tengah', 'Bawah'];
            $locationsStr = implode(', ', $locationsArr);
        } else {
            $locationsStr = (string)$locations;
        }


        $products = $settings['product_types']->value ?? '["Fiber", "Sodium", "Sliver", "Yarn"]';
        if (is_string($products) && str_starts_with($products, '[')) {
            $productsArr = json_decode($products, true) ?: ['Fiber', 'Sodium', 'Sliver', 'Yarn'];
            $productsStr = implode(', ', $productsArr);
        } else {
            $productsStr = (string)$products;
        }

        $watermark = filter_var($settings['watermark_evidence']->value ?? '1', FILTER_VALIDATE_BOOLEAN);
        $zipFormat = $settings['zip_naming_format']->value ?? '{NOMOR_CONTAINER}_EVIDENCE';

        $gpFiberPrefix = $settings['gate_pass_fiber_prefix']->value ?? 'F';
        $gpFiberNext = $settings['gate_pass_fiber_next_number']->value ?? '175452';
        $gpFiberDigits = $settings['gate_pass_fiber_digits']->value ?? '6';
        $gpSodiumPrefix = $settings['gate_pass_sodium_prefix']->value ?? 'S';
        $gpSodiumNext = $settings['gate_pass_sodium_next_number']->value ?? '94704';
        $gpSodiumDigits = $settings['gate_pass_sodium_digits']->value ?? '5';
        $gpYarnPrefix = $settings['gate_pass_yarn_prefix']->value ?? 'Y';
        $gpYarnNext = $settings['gate_pass_yarn_next_number']->value ?? '100001';
        $gpYarnDigits = $settings['gate_pass_yarn_digits']->value ?? '6';
        $gpSliverPrefix = $settings['gate_pass_sliver_prefix']->value ?? 'SL';
        $gpSliverNext = $settings['gate_pass_sliver_next_number']->value ?? '100001';
        $gpSliverDigits = $settings['gate_pass_sliver_digits']->value ?? '6';
    @endphp

    <form action="{{ route('settings.system.update') }}" method="POST">
        @csrf
        @method('PUT')

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">

            <!-- Section 1: Identitas Warehouse & Organisasi -->
            <div class="bg-white rounded-2xl p-6 border border-gray-100 shadow-[0_1px_6px_rgba(40,84,145,0.04)]">
                <div class="flex items-center gap-3 pb-4 mb-4 border-b border-gray-100">
                    <div class="w-10 h-10 rounded-xl bg-blue-50 text-spv-blue flex items-center justify-center font-bold">
                        <i class="ph-fill ph-buildings text-xl"></i>
                    </div>
                    <div>
                        <h3 class="text-sm font-bold text-gray-900">Identitas Warehouse & Perusahaan</h3>
                        <p class="text-[11px] text-gray-500">Nama identitas operasional dan kop laporan.</p>
                    </div>
                </div>

                <div class="space-y-4">
                    <div>
                        <label class="block text-xs font-bold text-gray-700 mb-1.5">Nama Aplikasi <span class="text-red-500">*</span></label>
                        <input type="text" name="app_name" value="{{ old('app_name', $appName) }}" required
                               class="w-full px-3.5 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-xs focus:ring-2 focus:ring-spv-blue focus:border-spv-blue outline-none transition-all">
                        <p class="text-[10px] text-gray-400 mt-1">Ditampilkan pada judul aplikasi dan navigasi sistem.</p>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-gray-700 mb-1.5">Nama Perusahaan / Organisasi <span class="text-red-500">*</span></label>
                        <input type="text" name="company_name" value="{{ old('company_name', $companyName) }}" required
                               class="w-full px-3.5 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-xs focus:ring-2 focus:ring-spv-blue focus:border-spv-blue outline-none transition-all">
                        <p class="text-[10px] text-gray-400 mt-1">Dicetak pada lembar Berita Acara dan laporan audit staging PDF.</p>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-gray-700 mb-1.5">Nama Warehouse Utama <span class="text-red-500">*</span></label>
                        <input type="text" name="warehouse_default_name" value="{{ old('warehouse_default_name', $warehouseName) }}" required
                               class="w-full px-3.5 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-xs focus:ring-2 focus:ring-spv-blue focus:border-spv-blue outline-none transition-all">
                    </div>
                </div>
            </div>

            <!-- Section 2: Master Opsi Operasional Lapangan -->
            <div class="bg-white rounded-2xl p-6 border border-gray-100 shadow-[0_1px_6px_rgba(40,84,145,0.04)]">
                <div class="flex items-center gap-3 pb-4 mb-4 border-b border-gray-100">
                    <div class="w-10 h-10 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center font-bold">
                        <i class="ph-fill ph-map-pin text-xl"></i>
                    </div>
                    <div>
                        <h3 class="text-sm font-bold text-gray-900">Opsi Operasional Staging</h3>
                        <p class="text-[11px] text-gray-500">Pilihan dropdown yang muncul saat operator membuat sesi baru.</p>
                    </div>
                </div>

                <div class="space-y-4">
                    <div>
                        <label class="block text-xs font-bold text-gray-700 mb-1.5">Daftar Lokasi Staging Warehouse Internal <span class="text-red-500">*</span></label>
                        <input type="text" name="warehouse_locations" value="{{ old('warehouse_locations', $locationsStr) }}" required
                               placeholder="Pisahkan dengan koma: Atas, Tengah, Bawah"
                               class="w-full px-3.5 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-xs focus:ring-2 focus:ring-spv-blue focus:border-spv-blue outline-none transition-all">
                        <p class="text-[10px] text-gray-400 mt-1">Pisahkan tiap opsi dengan tanda koma (misal: Atas, Tengah, Bawah).</p>
                    </div>

                    <!-- Master Data Warehouse Eksternal (Dedicated CRUD) -->
                    <div class="p-4 rounded-xl bg-gradient-to-r from-blue-50 to-indigo-50/60 border border-blue-200/80 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <div class="flex items-center gap-3">
                            <div class="w-10 h-10 rounded-xl bg-spv-blue text-white flex items-center justify-center font-bold shrink-0 shadow-sm">
                                <i class="ph-bold ph-warehouse text-lg"></i>
                            </div>
                            <div>
                                <h4 class="text-xs font-bold text-gray-800 flex items-center gap-2">
                                    <span>Master Data Warehouse Eksternal</span>
                                    <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-blue-100 text-spv-blue">Modul CRUD</span>
                                </h4>
                                <p class="text-[11px] text-gray-500 mt-0.5">Kelola data master rekanan PT logistik, kode, alamat depo, kontak PIC, dan status aktif secara penuh.</p>
                            </div>
                        </div>
                        <a href="{{ route('settings.external-warehouses.index') }}"
                           class="inline-flex items-center justify-center gap-1.5 px-3.5 py-2 rounded-xl bg-spv-blue hover:bg-blue-800 text-white text-xs font-bold transition-all shrink-0 shadow-sm">
                            <i class="ph-bold ph-sliders-horizontal"></i>
                            <span>Buka Kelola CRUD</span>
                            <i class="ph-bold ph-arrow-right text-xs"></i>
                        </a>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-gray-700 mb-1.5">Komoditas Produk Kargo <span class="text-red-500">*</span></label>
                        <input type="text" name="product_types" value="{{ old('product_types', $productsStr) }}" required
                               placeholder="Pisahkan dengan koma: Fiber, Sodium"
                               class="w-full px-3.5 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-xs focus:ring-2 focus:ring-spv-blue focus:border-spv-blue outline-none transition-all">
                        <p class="text-[10px] text-gray-400 mt-1">Pilihan produk kargo saat memulai checklist evidence.</p>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-gray-700 mb-1.5">Pola Format Berkas Batch ZIP <span class="text-red-500">*</span></label>
                        <input type="text" name="zip_naming_format" value="{{ old('zip_naming_format', $zipFormat) }}" required
                               class="w-full px-3.5 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-xs font-mono focus:ring-2 focus:ring-spv-blue focus:border-spv-blue outline-none transition-all">
                        <p class="text-[10px] text-gray-400 mt-1">Gunakan tag variabel seperti <code class="font-bold text-spv-blue">{NOMOR_CONTAINER}</code> atau <code class="font-bold text-spv-blue">{TIMESTAMP}</code>.</p>
                    </div>

                    <!-- Master Varian Produk Link -->
                    <div class="p-4 rounded-xl bg-gradient-to-r from-emerald-50 to-teal-50/60 border border-emerald-200/80 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <div class="flex items-center gap-3">
                            <div class="w-10 h-10 rounded-xl bg-emerald-600 text-white flex items-center justify-center font-bold shrink-0 shadow-sm">
                                <i class="ph-bold ph-tag text-lg"></i>
                            </div>
                            <div>
                                <h4 class="text-xs font-bold text-gray-800">Master Varian &amp; Spesifikasi Produk</h4>
                                <p class="text-[11px] text-gray-500 mt-0.5">Kelola daftar Production Type (Fiber 38 varian, Yarn, dll.) yang muncul di awal staging &amp; Gate Pass.</p>
                            </div>
                        </div>
                        <a href="{{ route('settings.product-variants.index') }}"
                           class="inline-flex items-center justify-center gap-1.5 px-3.5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold transition-all shrink-0 shadow-sm">
                            <i class="ph-bold ph-sliders-horizontal"></i>
                            <span>Kelola Varian</span>
                        </a>
                    </div>
                </div>
            </div>

            <!-- Section 2b: Penomoran Seri Auto-Generated Gate Pass -->
            <div class="lg:col-span-2 bg-white rounded-2xl p-6 border border-gray-100 shadow-[0_1px_6px_rgba(40,84,145,0.04)]">
                <div class="flex items-center gap-3 pb-4 mb-4 border-b border-gray-100">
                    <div class="w-10 h-10 rounded-xl bg-indigo-50 text-indigo-700 flex items-center justify-center font-bold">
                        <i class="ph-fill ph-hash text-xl"></i>
                    </div>
                    <div>
                        <h3 class="text-sm font-bold text-gray-900">Penomoran Seri Gate Pass (Auto-Generate)</h3>
                        <p class="text-[11px] text-gray-500">Atur huruf prefix dan angka urut awal/berikutnya untuk dokumen SURAT JALAN / GATE PASS per komoditas.</p>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                    <!-- Fiber Serial Config -->
                    <div class="p-4 rounded-xl bg-blue-50/40 border border-blue-100 space-y-3">
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-extrabold text-spv-blue uppercase tracking-wider">Komoditas: FIBER</span>
                            <span class="text-[11px] font-mono font-bold px-2 py-0.5 rounded bg-white border border-blue-200 text-emerald-700">
                                Preview: {{ $gpFiberPrefix }} {{ str_pad((string)$gpFiberNext, (int)$gpFiberDigits, '0', STR_PAD_LEFT) }}
                            </span>
                        </div>
                        <div class="grid grid-cols-3 gap-2.5">
                            <div>
                                <label class="block text-[11px] font-bold text-gray-700 mb-1">Prefix Huruf</label>
                                <input type="text" name="gate_pass_fiber_prefix" value="{{ old('gate_pass_fiber_prefix', $gpFiberPrefix) }}" maxlength="10"
                                       class="w-full px-3 py-2 bg-white border border-gray-200 rounded-xl text-xs font-mono font-bold uppercase">
                            </div>
                            <div>
                                <label class="block text-[11px] font-bold text-gray-700 mb-1">Angka Berikutnya</label>
                                <input type="number" name="gate_pass_fiber_next_number" value="{{ old('gate_pass_fiber_next_number', $gpFiberNext) }}" min="1"
                                       class="w-full px-3 py-2 bg-white border border-gray-200 rounded-xl text-xs font-mono font-bold">
                            </div>
                            <div>
                                <label class="block text-[11px] font-bold text-gray-700 mb-1">Digit Padding</label>
                                <input type="number" name="gate_pass_fiber_digits" value="{{ old('gate_pass_fiber_digits', $gpFiberDigits) }}" min="1" max="10"
                                       class="w-full px-3 py-2 bg-white border border-gray-200 rounded-xl text-xs font-mono">
                            </div>
                        </div>
                    </div>

                    <!-- Sodium Serial Config -->
                    <div class="p-4 rounded-xl bg-emerald-50/40 border border-emerald-100 space-y-3">
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-extrabold text-emerald-800 uppercase tracking-wider">Komoditas: SODIUM (Persiapan)</span>
                            <span class="text-[11px] font-mono font-bold px-2 py-0.5 rounded bg-white border border-emerald-200 text-emerald-700">
                                Preview: {{ $gpSodiumPrefix }} {{ str_pad((string)$gpSodiumNext, (int)$gpSodiumDigits, '0', STR_PAD_LEFT) }}
                            </span>
                        </div>
                        <div class="grid grid-cols-3 gap-2.5">
                            <div>
                                <label class="block text-[11px] font-bold text-gray-700 mb-1">Prefix Huruf</label>
                                <input type="text" name="gate_pass_sodium_prefix" value="{{ old('gate_pass_sodium_prefix', $gpSodiumPrefix) }}" maxlength="10"
                                       class="w-full px-3 py-2 bg-white border border-gray-200 rounded-xl text-xs font-mono font-bold uppercase">
                            </div>
                            <div>
                                <label class="block text-[11px] font-bold text-gray-700 mb-1">Angka Berikutnya</label>
                                <input type="number" name="gate_pass_sodium_next_number" value="{{ old('gate_pass_sodium_next_number', $gpSodiumNext) }}" min="1"
                                       class="w-full px-3 py-2 bg-white border border-gray-200 rounded-xl text-xs font-mono font-bold">
                            </div>
                            <div>
                                <label class="block text-[11px] font-bold text-gray-700 mb-1">Digit Padding</label>
                                <input type="number" name="gate_pass_sodium_digits" value="{{ old('gate_pass_sodium_digits', $gpSodiumDigits) }}" min="1" max="10"
                                       class="w-full px-3 py-2 bg-white border border-gray-200 rounded-xl text-xs font-mono">
                            </div>
                        </div>
                    </div>

                    <!-- Yarn Serial Config -->
                    <div class="p-4 rounded-xl bg-purple-50/40 border border-purple-100 space-y-3">
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-extrabold text-purple-800 uppercase tracking-wider">Komoditas: YARN</span>
                            <span class="text-[11px] font-mono font-bold px-2 py-0.5 rounded bg-white border border-purple-200 text-purple-700">
                                Preview: {{ $gpYarnPrefix }} {{ str_pad((string)$gpYarnNext, (int)$gpYarnDigits, '0', STR_PAD_LEFT) }}
                            </span>
                        </div>
                        <div class="grid grid-cols-3 gap-2.5">
                            <div>
                                <label class="block text-[11px] font-bold text-gray-700 mb-1">Prefix Huruf</label>
                                <input type="text" name="gate_pass_yarn_prefix" value="{{ old('gate_pass_yarn_prefix', $gpYarnPrefix) }}" maxlength="10"
                                       class="w-full px-3 py-2 bg-white border border-gray-200 rounded-xl text-xs font-mono font-bold uppercase">
                            </div>
                            <div>
                                <label class="block text-[11px] font-bold text-gray-700 mb-1">Angka Berikutnya</label>
                                <input type="number" name="gate_pass_yarn_next_number" value="{{ old('gate_pass_yarn_next_number', $gpYarnNext) }}" min="1"
                                       class="w-full px-3 py-2 bg-white border border-gray-200 rounded-xl text-xs font-mono font-bold">
                            </div>
                            <div>
                                <label class="block text-[11px] font-bold text-gray-700 mb-1">Digit Padding</label>
                                <input type="number" name="gate_pass_yarn_digits" value="{{ old('gate_pass_yarn_digits', $gpYarnDigits) }}" min="1" max="10"
                                       class="w-full px-3 py-2 bg-white border border-gray-200 rounded-xl text-xs font-mono">
                            </div>
                        </div>
                    </div>

                    <!-- Sliver Serial Config -->
                    <div class="p-4 rounded-xl bg-amber-50/40 border border-amber-100 space-y-3">
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-extrabold text-amber-800 uppercase tracking-wider">Komoditas: SLIVER</span>
                            <span class="text-[11px] font-mono font-bold px-2 py-0.5 rounded bg-white border border-amber-200 text-amber-700">
                                Preview: {{ $gpSliverPrefix }} {{ str_pad((string)$gpSliverNext, (int)$gpSliverDigits, '0', STR_PAD_LEFT) }}
                            </span>
                        </div>
                        <div class="grid grid-cols-3 gap-2.5">
                            <div>
                                <label class="block text-[11px] font-bold text-gray-700 mb-1">Prefix Huruf</label>
                                <input type="text" name="gate_pass_sliver_prefix" value="{{ old('gate_pass_sliver_prefix', $gpSliverPrefix) }}" maxlength="10"
                                       class="w-full px-3 py-2 bg-white border border-gray-200 rounded-xl text-xs font-mono font-bold uppercase">
                            </div>
                            <div>
                                <label class="block text-[11px] font-bold text-gray-700 mb-1">Angka Berikutnya</label>
                                <input type="number" name="gate_pass_sliver_next_number" value="{{ old('gate_pass_sliver_next_number', $gpSliverNext) }}" min="1"
                                       class="w-full px-3 py-2 bg-white border border-gray-200 rounded-xl text-xs font-mono font-bold">
                            </div>
                            <div>
                                <label class="block text-[11px] font-bold text-gray-700 mb-1">Digit Padding</label>
                                <input type="number" name="gate_pass_sliver_digits" value="{{ old('gate_pass_sliver_digits', $gpSliverDigits) }}" min="1" max="10"
                                       class="w-full px-3 py-2 bg-white border border-gray-200 rounded-xl text-xs font-mono">
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Section 3: Watermark & Evidence Integrity -->
            <div class="lg:col-span-2 bg-white rounded-2xl p-6 border border-gray-100 shadow-[0_1px_6px_rgba(40,84,145,0.04)] flex flex-col justify-between">
                <div>
                    <div class="flex items-center gap-3 pb-4 mb-4 border-b border-gray-100">
                        <div class="w-10 h-10 rounded-xl bg-teal-50 text-teal-700 flex items-center justify-center font-bold">
                            <i class="ph-fill ph-stamp text-xl"></i>
                        </div>
                        <div>
                            <h3 class="text-sm font-bold text-gray-900">Integritas Bukti & Watermark Evidence</h3>
                            <p class="text-[11px] text-gray-500">Stempel legalitas dokumen dan audit trail pengiriman.</p>
                        </div>
                    </div>

                    <div class="space-y-4">
                        <label class="flex items-start gap-3 p-3.5 rounded-xl bg-gray-50 border border-gray-200/70 cursor-pointer hover:bg-blue-50/20 transition-colors">
                            <input type="checkbox" name="watermark_evidence" value="1" {{ $watermark ? 'checked' : '' }}
                                   class="mt-1 rounded text-spv-blue focus:ring-spv-blue w-4 h-4 border-gray-300">
                            <div>
                                <p class="text-xs font-bold text-gray-800">Sertakan Watermark WIB & Metadata pada Ekspor PDF</p>
                                <p class="text-[11px] text-gray-500 mt-0.5">Secara otomatis menyematkan tanggal, waktu WIB, nomor kontainer, dan identitas petugas pada setiap berkas PDF cetak.</p>
                            </div>
                        </label>

                        <div class="p-4 rounded-xl bg-blue-50/50 border border-blue-100 text-xs text-gray-600 leading-relaxed">
                            <div class="flex items-center gap-2 font-bold text-spv-blue mb-1">
                                <i class="ph-bold ph-info text-base"></i>
                                Penyimpanan Asli Terproteksi
                            </div>
                            <p class="text-[11px] text-gray-500">
                                Berkas JPG asli dari petugas lapangan selalu tersimpan utuh tanpa modifikasi/kompresi destruktif di storage sistem untuk kebutuhan audit kepatuhan ISO & asuransi kargo.
                            </p>
                        </div>
                    </div>
                </div>

                <!-- Opsi Dinamis: Waktu / Shift & Cuaca (Single Source of Truth) -->
                <div class="mt-6 pt-5 border-t border-gray-100 space-y-4">
                    <div class="flex items-center gap-2.5">
                        <div class="w-9 h-9 rounded-xl bg-amber-50 text-amber-700 flex items-center justify-center font-bold">
                            <i class="ph-fill ph-sliders-horizontal text-lg"></i>
                        </div>
                        <div>
                            <h3 class="text-sm font-bold text-gray-900">Opsi Waktu / Shift &amp; Cuaca (Dinamis dari Database)</h3>
                            <p class="text-[11px] text-gray-500">Format 1 baris: <code class="px-1 bg-gray-100 rounded">value|label|icon</code>. Dipakai otomatis oleh form &amp; validasi backend.</p>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-bold text-gray-700 mb-1">Opsi Waktu / Shift (<code class="text-[10px]">waktu_options</code>)</label>
                            <textarea name="waktu_options_text" rows="5"
                                class="w-full rounded-xl border border-gray-300 px-3 py-2 text-xs font-mono no-uppercase focus:border-spv-blue focus:ring-spv-blue">{{ old('waktu_options_text', $waktuOptionsText ?? '') }}</textarea>
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-gray-700 mb-1">Opsi Cuaca Shipment &amp; Bale (<code class="text-[10px]">cuaca_options</code>)</label>
                            <textarea name="cuaca_options_text" rows="5"
                                class="w-full rounded-xl border border-gray-300 px-3 py-2 text-xs font-mono no-uppercase focus:border-spv-blue focus:ring-spv-blue">{{ old('cuaca_options_text', $cuacaOptionsText ?? '') }}</textarea>
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-gray-700 mb-1">Opsi Cuaca Checklist Sodium &amp; Truk (pisahkan koma)</label>
                        <input type="text" name="cuaca_checklist_options" value="{{ old('cuaca_checklist_options', $cuacaChecklistText ?? '') }}"
                            class="w-full rounded-xl border border-gray-300 px-3 py-2 text-xs focus:border-spv-blue focus:ring-spv-blue"
                            placeholder="HUJAN LEBAT, HUJAN GERIMIS, KERING">
                    </div>
                </div>

                <!-- Submit Button in Card or Bottom Bar -->
                <div class="mt-6 pt-4 border-t border-gray-100 flex items-center justify-end">
                    <button type="submit"
                            class="w-full sm:w-auto flex items-center justify-center gap-2 bg-spv-blue hover:bg-blue-800 text-white text-xs font-bold px-6 py-3 rounded-xl shadow-[0_4px_12px_rgba(40,84,145,0.25)] hover:-translate-y-0.5 transition-all">
                        <i class="ph-bold ph-floppy-disk text-base"></i>
                        Simpan Seluruh Parameter ke Database
                    </button>
                </div>
            </div>

        </div>
    </form>

</x-layout>
