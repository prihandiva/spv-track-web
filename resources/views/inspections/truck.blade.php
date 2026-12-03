<x-layout :title="'Truck Check List - ' . ($shipment->packing_list_no ?: $shipment->plat_nomor)">

    <div class="bg-white rounded-2xl sm:rounded-3xl p-4 sm:p-5 lg:p-6 border border-gray-100 shadow-[0_1px_6px_rgba(40,84,145,0.05)] mb-6">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div class="flex items-center gap-3">
                <a href="{{ route($shipment->status === 'submitted' ? 'shipments.show' : 'field-app.timeline', $shipment->id) }}"
                   class="flex items-center justify-center w-10 h-10 rounded-xl bg-slate-50 hover:bg-blue-50 border border-slate-200 text-gray-600 hover:text-spv-blue transition-all shrink-0">
                    <i class="ph-bold ph-arrow-left text-lg"></i>
                </a>
                <div>
                    <div class="flex items-center gap-2 flex-wrap">
                        <h1 class="text-lg sm:text-xl font-black text-gray-800">Truck Check List (Fiber Lokal)</h1>
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-blue-50 text-spv-blue border border-blue-200">TRUCK NON-CONTAINER</span>
                    </div>
                    <p class="text-xs text-gray-500 mt-0.5">
                        Surat Jalan: <strong class="font-mono">{{ $shipment->packing_list_no ?: '-' }}</strong> &bull;
                        No. Polisi: <strong class="font-mono">{{ $shipment->plat_nomor ?: '-' }}</strong>
                    </p>
                </div>
            </div>
            @if($inspection->exists)
                <div class="flex items-center gap-2">
                    <a href="{{ route('shipments.truck-checklist.print', $shipment->id) }}" target="_blank" class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl bg-white border border-gray-200 text-gray-700 hover:border-spv-blue text-xs font-bold">
                        <i class="ph-bold ph-printer"></i> Print
                    </a>
                    <a href="{{ route('shipments.truck-checklist.pdf', $shipment->id) }}" class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl bg-red-600 hover:bg-red-700 text-white text-xs font-bold">
                        <i class="ph-bold ph-file-pdf"></i> PDF
                    </a>
                </div>
            @endif
        </div>
    </div>

    @if($errors->any())
        <div class="mb-5 p-4 rounded-2xl bg-red-50 border border-red-200 text-red-700 text-xs">
            <ul class="list-disc pl-5 space-y-0.5">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form action="{{ route('field-app.truck-checklist.save', $shipment->id) }}" method="POST" class="space-y-6">
        @csrf

        <!-- Header -->
        <div class="bg-white rounded-2xl p-5 sm:p-6 border border-gray-100 shadow-xs">
            <h2 class="text-sm font-extrabold text-gray-800 uppercase tracking-wider mb-4">Informasi Umum</h2>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                <div>
                    <label class="block text-[11px] font-bold text-gray-500 uppercase mb-1">No. Polisi <span class="text-red-500">*</span></label>
                    <input type="text" name="no_polisi" value="{{ old('no_polisi', $inspection->no_polisi) }}" required class="w-full px-3 py-2 bg-gray-50 border border-gray-200 rounded-xl text-xs font-mono font-bold uppercase">
                </div>
                <div>
                    <label class="block text-[11px] font-bold text-gray-500 uppercase mb-1">Angkutan / Transporter</label>
                    <input type="text" name="angkutan" value="{{ old('angkutan', $inspection->angkutan) }}" class="w-full px-3 py-2 bg-gray-50 border border-gray-200 rounded-xl text-xs uppercase">
                </div>
                <div>
                    <label class="block text-[11px] font-bold text-gray-500 uppercase mb-1">Pelanggan <span class="text-red-500">*</span></label>
                    <input type="text" name="pelanggan" value="{{ old('pelanggan', $inspection->pelanggan) }}" required class="w-full px-3 py-2 bg-gray-50 border border-gray-200 rounded-xl text-xs uppercase">
                </div>
                <div>
                    <label class="block text-[11px] font-bold text-gray-500 uppercase mb-1">Tanggal Muat <span class="text-red-500">*</span></label>
                    <input type="date" name="tanggal_muat" value="{{ old('tanggal_muat', optional($inspection->tanggal_muat)->format('Y-m-d')) }}" required class="w-full px-3 py-2 bg-gray-50 border border-gray-200 rounded-xl text-xs font-semibold">
                </div>
                <div>
                    <label class="block text-[11px] font-bold text-gray-500 uppercase mb-1">Surat Jalan <span class="text-red-500">*</span></label>
                    <input type="text" name="surat_jalan" value="{{ old('surat_jalan', $inspection->surat_jalan) }}" required class="w-full px-3 py-2 bg-gray-50 border border-gray-200 rounded-xl text-xs font-mono font-bold">
                </div>
            </div>
        </div>

        <!-- Kondisi Sebelum Muat -->
        <div class="bg-white rounded-2xl p-5 sm:p-6 border border-gray-100 shadow-xs space-y-4">
            <h2 class="text-sm font-extrabold text-spv-blue uppercase tracking-wider">Kondisi Sebelum Muat</h2>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                <div>
                    <label class="block text-[11px] font-bold text-gray-500 uppercase mb-1">Jenis Truck <span class="text-red-500">*</span></label>
                    <select name="jenis_truck" required class="w-full px-3 py-2 bg-gray-50 border border-gray-200 rounded-xl text-xs font-bold">
                        @foreach(\App\Models\TruckChecklist::JENIS_TRUCK_OPTIONS as $opt)
                            <option value="{{ $opt }}" {{ old('jenis_truck', $inspection->jenis_truck) === $opt ? 'selected' : '' }}>{{ $opt }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-[11px] font-bold text-gray-500 uppercase mb-1">Jenis Bak <span class="text-red-500">*</span></label>
                    <select name="jenis_bak" required class="w-full px-3 py-2 bg-gray-50 border border-gray-200 rounded-xl text-xs font-bold">
                        <option value="BESI" {{ old('jenis_bak', $inspection->jenis_bak) === 'BESI' ? 'selected' : '' }}>BESI</option>
                        <option value="KAYU" {{ old('jenis_bak', $inspection->jenis_bak) === 'KAYU' ? 'selected' : '' }}>KAYU</option>
                    </select>
                </div>
                <div>
                    <label class="block text-[11px] font-bold text-gray-500 uppercase mb-1">Alas Terpal <span class="text-red-500">*</span></label>
                    <select name="alas_terpal" required class="w-full px-3 py-2 bg-gray-50 border border-gray-200 rounded-xl text-xs font-bold">
                        <option value="PAKAI" {{ old('alas_terpal', $inspection->alas_terpal) === 'PAKAI' ? 'selected' : '' }}>PAKAI</option>
                        <option value="TIDAK" {{ old('alas_terpal', $inspection->alas_terpal) === 'TIDAK' ? 'selected' : '' }}>TIDAK</option>
                    </select>
                </div>
                <div>
                    <label class="block text-[11px] font-bold text-gray-500 uppercase mb-1">Timbang Kosong <span class="text-red-500">*</span></label>
                    <select name="timbang_kosong" required class="w-full px-3 py-2 bg-gray-50 border border-gray-200 rounded-xl text-xs font-bold">
                        <option value="SUDAH" {{ old('timbang_kosong', $inspection->timbang_kosong) === 'SUDAH' ? 'selected' : '' }}>SUDAH</option>
                        <option value="BELUM" {{ old('timbang_kosong', $inspection->timbang_kosong) === 'BELUM' ? 'selected' : '' }}>BELUM</option>
                    </select>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 pt-2">
                @foreach([
                    ['kondisi_bak', 'kondisi_bak_catatan', 'Kondisi Bak'],
                    ['kebersihan_bak', 'kebersihan_bak_catatan', 'Kebersihan Bak'],
                    ['tingkat_kekeringan_bak', 'tingkat_kekeringan_bak_catatan', 'Tingkat Kekeringan Bak'],
                    ['kondisi_terpal', 'kondisi_terpal_catatan', 'Kondisi Terpal'],
                ] as [$f, $cf, $lbl])
                    <div class="p-3 rounded-xl bg-gray-50 border border-gray-200 space-y-2">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-xs font-bold text-gray-800">{{ $lbl }}</span>
                            <select name="{{ $f }}" class="px-2.5 py-1 bg-white border border-gray-200 rounded-lg text-xs font-bold">
                                @foreach(['BAIK', 'SEDANG', 'BURUK'] as $st)
                                    <option value="{{ $st }}" {{ old($f, $inspection->$f) === $st ? 'selected' : '' }}>{{ $st }}</option>
                                @endforeach
                            </select>
                        </div>
                        <input type="text" name="{{ $cf }}" value="{{ old($cf, $inspection->$cf) }}" placeholder="Catatan (opsional)" class="w-full px-2.5 py-1.5 bg-white border border-gray-200 rounded-lg text-xs">
                    </div>
                @endforeach
            </div>

            <div>
                <label class="block text-[11px] font-bold text-gray-500 uppercase mb-1">Lain-lain (Sebelum Muat)</label>
                <input type="text" name="sebelum_muat_lain_lain" value="{{ old('sebelum_muat_lain_lain', $inspection->sebelum_muat_lain_lain) }}" class="w-full px-3 py-2 bg-gray-50 border border-gray-200 rounded-xl text-xs">
            </div>
        </div>

        <!-- Kondisi Sesudah Muat -->
        <div class="bg-white rounded-2xl p-5 sm:p-6 border border-gray-100 shadow-xs space-y-4">
            <h2 class="text-sm font-extrabold text-emerald-700 uppercase tracking-wider">Kondisi Sesudah Muat</h2>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                <div>
                    <label class="block text-[11px] font-bold text-gray-500 uppercase mb-1">Quality (Denier X MM)</label>
                    <div class="flex items-center gap-1.5">
                        <input type="text" name="quality_denier" value="{{ old('quality_denier', $inspection->quality_denier) }}" placeholder="1.7" class="w-1/2 px-2.5 py-2 bg-gray-50 border border-gray-200 rounded-xl text-xs font-mono text-center">
                        <span class="text-xs font-bold text-gray-400">X</span>
                        <input type="text" name="quality_mm" value="{{ old('quality_mm', $inspection->quality_mm) }}" placeholder="40" class="w-1/2 px-2.5 py-2 bg-gray-50 border border-gray-200 rounded-xl text-xs font-mono text-center">
                    </div>
                </div>
                <div>
                    <label class="block text-[11px] font-bold text-gray-500 uppercase mb-1">Quality Type</label>
                    <select name="quality_type" class="w-full px-3 py-2 bg-gray-50 border border-gray-200 rounded-xl text-xs font-bold">
                        @foreach(\App\Models\TruckChecklist::QUALITY_TYPES as $qt)
                            <option value="{{ $qt }}" {{ old('quality_type', $inspection->quality_type) === $qt ? 'selected' : '' }}>{{ $qt }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-[11px] font-bold text-gray-500 uppercase mb-1">Jumlah Muat (Bales)</label>
                    <input type="number" name="jumlah_bales" value="{{ old('jumlah_bales', $inspection->jumlah_bales) }}" min="1" placeholder="84" class="w-full px-3 py-2 bg-gray-50 border border-gray-200 rounded-xl text-xs font-mono font-bold">
                </div>
                <div>
                    <label class="block text-[11px] font-bold text-gray-500 uppercase mb-1">Kesobekan <span class="text-red-500">*</span></label>
                    <div class="flex gap-2">
                        <select name="kesobekan" required class="w-2/3 px-2.5 py-2 bg-gray-50 border border-gray-200 rounded-xl text-xs font-bold">
                            <option value="TIDAK ADA" {{ old('kesobekan', $inspection->kesobekan) === 'TIDAK ADA' ? 'selected' : '' }}>TIDAK ADA</option>
                            <option value="ADA" {{ old('kesobekan', $inspection->kesobekan) === 'ADA' ? 'selected' : '' }}>ADA</option>
                        </select>
                        <input type="number" name="kesobekan_jumlah_bale" value="{{ old('kesobekan_jumlah_bale', $inspection->kesobekan_jumlah_bale) }}" min="0" placeholder="Qty" class="w-1/3 px-2 py-2 bg-gray-50 border border-gray-200 rounded-xl text-xs font-mono text-center">
                    </div>
                </div>
                <div>
                    <label class="block text-[11px] font-bold text-gray-500 uppercase mb-1">Kerapihan Tutup Terpal</label>
                    <select name="kerapihan_tutup_terpal" required class="w-full px-3 py-2 bg-gray-50 border border-gray-200 rounded-xl text-xs font-bold">
                        @foreach(['BAIK', 'SEDANG', 'BURUK'] as $st)
                            <option value="{{ $st }}" {{ old('kerapihan_tutup_terpal', $inspection->kerapihan_tutup_terpal) === $st ? 'selected' : '' }}>{{ $st }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-[11px] font-bold text-gray-500 uppercase mb-1">Timbang Isi</label>
                    <select name="timbang_isi" required class="w-full px-3 py-2 bg-gray-50 border border-gray-200 rounded-xl text-xs font-bold">
                        <option value="SUDAH" {{ old('timbang_isi', $inspection->timbang_isi) === 'SUDAH' ? 'selected' : '' }}>SUDAH</option>
                        <option value="BELUM" {{ old('timbang_isi', $inspection->timbang_isi) === 'BELUM' ? 'selected' : '' }}>BELUM</option>
                    </select>
                </div>
                <div>
                    <label class="block text-[11px] font-bold text-gray-500 uppercase mb-1">Cuaca Saat Muat</label>
                    <select name="cuaca_saat_muat" required class="w-full px-3 py-2 bg-gray-50 border border-gray-200 rounded-xl text-xs font-bold">
                        @foreach(['KERING', 'HUJAN GERIMIS', 'HUJAN LEBAT'] as $c)
                            <option value="{{ $c }}" {{ old('cuaca_saat_muat', $inspection->cuaca_saat_muat) === $c ? 'selected' : '' }}>{{ $c }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-[11px] font-bold text-gray-500 uppercase mb-1">Kesimpulan <span class="text-red-500">*</span></label>
                    <select name="kesimpulan" required class="w-full px-3 py-2 bg-gray-50 border border-gray-200 rounded-xl text-xs font-bold">
                        <option value="layak" {{ old('kesimpulan', $inspection->kesimpulan) === 'layak' ? 'selected' : '' }}>Layak</option>
                        <option value="layak_dengan_catatan" {{ old('kesimpulan', $inspection->kesimpulan) === 'layak_dengan_catatan' ? 'selected' : '' }}>Layak Dengan Catatan</option>
                        <option value="tidak_layak" {{ old('kesimpulan', $inspection->kesimpulan) === 'tidak_layak' ? 'selected' : '' }}>Tidak Layak</option>
                    </select>
                </div>
            </div>

            <div>
                <label class="block text-[11px] font-bold text-gray-500 uppercase mb-1">Lain-lain (Sesudah Muat)</label>
                <input type="text" name="sesudah_muat_lain_lain" value="{{ old('sesudah_muat_lain_lain', $inspection->sesudah_muat_lain_lain) }}" class="w-full px-3 py-2 bg-gray-50 border border-gray-200 rounded-xl text-xs">
            </div>
        </div>

        <!-- Pemeriksa & Loading -->
        <div class="bg-white rounded-2xl p-5 sm:p-6 border border-gray-100 shadow-xs space-y-4">
            <h2 class="text-sm font-extrabold text-gray-800 uppercase tracking-wider">Pemeriksa &amp; Waktu Loading</h2>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                <div>
                    <label class="block text-[11px] font-bold text-gray-500 uppercase mb-1">Sopir <span class="text-red-500">*</span></label>
                    <input type="text" name="sopir_nama" value="{{ old('sopir_nama', $inspection->sopir_nama) }}" required class="w-full px-3 py-2 bg-gray-50 border border-gray-200 rounded-xl text-xs font-bold uppercase">
                </div>
                <div>
                    <label class="block text-[11px] font-bold text-gray-500 uppercase mb-1">Supervisor</label>
                    <input type="text" name="supervisor_nama" value="{{ old('supervisor_nama', $inspection->supervisor_nama) }}" class="w-full px-3 py-2 bg-gray-50 border border-gray-200 rounded-xl text-xs uppercase">
                </div>
                <div>
                    <label class="block text-[11px] font-bold text-gray-500 uppercase mb-1">Loading Checker <span class="text-red-500">*</span></label>
                    <input type="text" name="loading_checker_nama" value="{{ old('loading_checker_nama', $inspection->loading_checker_nama) }}" required class="w-full px-3 py-2 bg-gray-50 border border-gray-200 rounded-xl text-xs font-bold uppercase">
                </div>
                <div>
                    <label class="block text-[11px] font-bold text-gray-500 uppercase mb-1">Forklift Operator</label>
                    <input type="text" name="forklift_operator_nama" value="{{ old('forklift_operator_nama', $inspection->forklift_operator_nama) }}" class="w-full px-3 py-2 bg-gray-50 border border-gray-200 rounded-xl text-xs uppercase">
                </div>
                <div>
                    <label class="block text-[11px] font-bold text-gray-500 uppercase mb-1">Loading Start</label>
                    <input type="text" name="loading_start_time" value="{{ old('loading_start_time', $inspection->loading_start_time) }}" placeholder="08:00" class="w-full px-3 py-2 bg-gray-50 border border-gray-200 rounded-xl text-xs font-mono">
                </div>
                <div>
                    <label class="block text-[11px] font-bold text-gray-500 uppercase mb-1">Loading Finish</label>
                    <input type="text" name="loading_finish_time" value="{{ old('loading_finish_time', $inspection->loading_finish_time) }}" placeholder="10:30" class="w-full px-3 py-2 bg-gray-50 border border-gray-200 rounded-xl text-xs font-mono">
                </div>
            </div>

            <div class="pt-3 border-t border-gray-100 flex justify-end">
                <button type="submit" class="inline-flex items-center gap-2 px-6 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-extrabold shadow-sm">
                    <i class="ph-bold ph-floppy-disk text-base"></i>
                    <span>Simpan Truck Check List</span>
                </button>
            </div>
        </div>
    </form>

</x-layout>
