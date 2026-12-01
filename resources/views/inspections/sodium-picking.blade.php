<x-layout :title="'Sodium Picking & Loading Check List - ' . ($shipment->packing_list_no ?: $shipment->nomor_container_atau_plat)">

    <div class="bg-white rounded-2xl sm:rounded-3xl p-4 sm:p-5 lg:p-6 border border-gray-100 shadow-[0_1px_6px_rgba(40,84,145,0.05)] mb-6">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div class="flex items-center gap-3">
                <a href="{{ route($shipment->status === 'submitted' ? 'shipments.show' : 'field-app.timeline', $shipment->id) }}"
                   class="flex items-center justify-center w-10 h-10 rounded-xl bg-slate-50 hover:bg-blue-50 border border-slate-200 text-gray-600 hover:text-spv-blue transition-all shrink-0">
                    <i class="ph-bold ph-arrow-left text-lg"></i>
                </a>
                <div>
                    <div class="flex items-center gap-2 flex-wrap">
                        <h1 class="text-lg sm:text-xl font-black text-gray-800">Sodium Picking &amp; Loading Check List</h1>
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">SODIUM</span>
                    </div>
                    <p class="text-xs text-gray-500 mt-0.5">
                        Surat Jalan: <strong class="font-mono">{{ $shipment->packing_list_no ?: '-' }}</strong> &bull;
                        Pelanggan: <strong>{{ $shipment->tujuan_pengiriman ?: '-' }}</strong>
                    </p>
                </div>
            </div>
            @if($inspection->exists)
                <div class="flex items-center gap-2">
                    <a href="{{ route('shipments.sodium-picking-inspection.print', $shipment->id) }}" target="_blank"
                       class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl bg-white border border-gray-200 text-gray-700 hover:border-spv-blue text-xs font-bold">
                        <i class="ph-bold ph-printer"></i> Print
                    </a>
                    <a href="{{ route('shipments.sodium-picking-inspection.pdf', $shipment->id) }}"
                       class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl bg-red-600 hover:bg-red-700 text-white text-xs font-bold">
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

    <form action="{{ route('field-app.sodium-picking-inspection.save', $shipment->id) }}" method="POST" class="space-y-6">
        @csrf

        <!-- Header -->
        <div class="bg-white rounded-2xl p-5 sm:p-6 border border-gray-100 shadow-xs">
            <h2 class="text-sm font-extrabold text-gray-800 uppercase tracking-wider mb-4">Informasi Umum Pengiriman</h2>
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

        <!-- Diisi oleh Data Entry -->
        <div class="bg-white rounded-2xl p-5 sm:p-6 border border-gray-100 shadow-xs space-y-4">
            <h2 class="text-sm font-extrabold text-spv-blue uppercase tracking-wider">Diisi Oleh Data Entry</h2>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                <div>
                    <label class="block text-[11px] font-bold text-gray-500 uppercase mb-1">Jenis Truck <span class="text-red-500">*</span></label>
                    <select name="jenis_truck" required class="w-full px-3 py-2 bg-gray-50 border border-gray-200 rounded-xl text-xs font-bold">
                        @foreach(\App\Models\SodiumPickingInspection::JENIS_TRUCK_OPTIONS as $jt)
                            <option value="{{ $jt }}" {{ old('jenis_truck', $inspection->jenis_truck) === $jt ? 'selected' : '' }}>{{ $jt }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-[11px] font-bold text-gray-500 uppercase mb-1">Jumlah Muat (Bags) <span class="text-red-500">*</span></label>
                    <input type="number" name="jumlah_bags" value="{{ old('jumlah_bags', $inspection->jumlah_bags) }}" min="1" required placeholder="Contoh: 20" class="w-full px-3 py-2 bg-gray-50 border border-gray-200 rounded-xl text-xs font-mono font-bold">
                </div>
                <div>
                    <label class="block text-[11px] font-bold text-gray-500 uppercase mb-1">Jumlah Muat (Ton)</label>
                    <input type="number" step="0.001" name="jumlah_ton" value="{{ old('jumlah_ton', $inspection->jumlah_ton) }}" min="0" placeholder="Contoh: 20.000" class="w-full px-3 py-2 bg-gray-50 border border-gray-200 rounded-xl text-xs font-mono font-bold">
                </div>
                <div>
                    <label class="block text-[11px] font-bold text-gray-500 uppercase mb-1">Grade <span class="text-red-500">*</span></label>
                    <div class="flex gap-4 pt-1.5">
                        <label class="inline-flex items-center gap-1.5 text-xs font-bold"><input type="radio" name="grade" value="A" {{ old('grade', $inspection->grade ?? 'A') === 'A' ? 'checked' : '' }} required> A GRADE</label>
                        <label class="inline-flex items-center gap-1.5 text-xs font-bold"><input type="radio" name="grade" value="B" {{ old('grade', $inspection->grade) === 'B' ? 'checked' : '' }}> B GRADE</label>
                    </div>
                </div>
                <div>
                    <label class="block text-[11px] font-bold text-gray-500 uppercase mb-1">Packaging / Karung <span class="text-red-500">*</span></label>
                    <select name="packaging_kg" required class="w-full px-3 py-2 bg-gray-50 border border-gray-200 rounded-xl text-xs font-bold">
                        @foreach(\App\Models\SodiumPickingInspection::PACKAGING_OPTIONS as $pkg)
                            <option value="{{ $pkg }}" {{ (int) old('packaging_kg', $inspection->packaging_kg ?? 1000) === $pkg ? 'selected' : '' }}>Bag {{ $pkg }} kg</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-[11px] font-bold text-gray-500 uppercase mb-1">Tanggal Produksi</label>
                    <input type="date" name="tanggal_produksi" value="{{ old('tanggal_produksi', optional($inspection->tanggal_produksi)->format('Y-m-d')) }}" class="w-full px-3 py-2 bg-gray-50 border border-gray-200 rounded-xl text-xs font-semibold">
                </div>
            </div>
        </div>

        <!-- Diisi oleh Operator / Checker -->
        <div class="bg-white rounded-2xl p-5 sm:p-6 border border-gray-100 shadow-xs space-y-4">
            <h2 class="text-sm font-extrabold text-emerald-700 uppercase tracking-wider">Diisi Oleh Operator / Checker</h2>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                <div>
                    <label class="block text-[11px] font-bold text-gray-500 uppercase mb-1">Kondisi Truck <span class="text-red-500">*</span></label>
                    <select name="kondisi_truck" required class="w-full px-3 py-2 bg-gray-50 border border-gray-200 rounded-xl text-xs font-bold">
                        @foreach(['BAIK', 'SEDANG', 'BURUK'] as $opt)
                            <option value="{{ $opt }}" {{ old('kondisi_truck', $inspection->kondisi_truck) === $opt ? 'selected' : '' }}>{{ $opt }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-[11px] font-bold text-gray-500 uppercase mb-1">Timbang Kosong <span class="text-red-500">*</span></label>
                    <select name="timbang_kosong" required class="w-full px-3 py-2 bg-gray-50 border border-gray-200 rounded-xl text-xs font-bold">
                        @foreach(['SUDAH', 'BELUM'] as $opt)
                            <option value="{{ $opt }}" {{ old('timbang_kosong', $inspection->timbang_kosong) === $opt ? 'selected' : '' }}>{{ $opt }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-[11px] font-bold text-gray-500 uppercase mb-1">Cuaca Saat Muat <span class="text-red-500">*</span></label>
                    <select name="cuaca_saat_muat" required class="w-full px-3 py-2 bg-gray-50 border border-gray-200 rounded-xl text-xs font-bold">
                        @foreach(['KERING', 'HUJAN GERIMIS', 'HUJAN LEBAT'] as $opt)
                            <option value="{{ $opt }}" {{ old('cuaca_saat_muat', $inspection->cuaca_saat_muat) === $opt ? 'selected' : '' }}>{{ $opt }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-[11px] font-bold text-gray-500 uppercase mb-1">Kerapihan Tutup Terpal <span class="text-red-500">*</span></label>
                    <select name="kerapihan_tutup_terpal" required class="w-full px-3 py-2 bg-gray-50 border border-gray-200 rounded-xl text-xs font-bold">
                        @foreach(['BAIK', 'SEDANG', 'BURUK'] as $opt)
                            <option value="{{ $opt }}" {{ old('kerapihan_tutup_terpal', $inspection->kerapihan_tutup_terpal) === $opt ? 'selected' : '' }}>{{ $opt }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-[11px] font-bold text-gray-500 uppercase mb-1">Timbang Isi <span class="text-red-500">*</span></label>
                    <select name="timbang_isi" required class="w-full px-3 py-2 bg-gray-50 border border-gray-200 rounded-xl text-xs font-bold">
                        @foreach(['SUDAH', 'BELUM'] as $opt)
                            <option value="{{ $opt }}" {{ old('timbang_isi', $inspection->timbang_isi) === $opt ? 'selected' : '' }}>{{ $opt }}</option>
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
                <div class="sm:col-span-3">
                    <label class="block text-[11px] font-bold text-gray-500 uppercase mb-1">Lain-lain / Catatan</label>
                    <textarea name="lain_lain" rows="2" class="w-full px-3 py-2 bg-gray-50 border border-gray-200 rounded-xl text-xs">{{ old('lain_lain', $inspection->lain_lain) }}</textarea>
                </div>
            </div>
        </div>

        <!-- Pemeriksa & Loading -->
        <div class="bg-white rounded-2xl p-5 sm:p-6 border border-gray-100 shadow-xs space-y-4">
            <h2 class="text-sm font-extrabold text-gray-800 uppercase tracking-wider">Kondisi Di Atas Sudah Diperiksa Oleh</h2>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                <div>
                    <label class="block text-[11px] font-bold text-gray-500 uppercase mb-1">Sopir <span class="text-red-500">*</span></label>
                    <input type="text" name="sopir_nama" value="{{ old('sopir_nama', $inspection->sopir_nama) }}" required class="w-full px-3 py-2 bg-gray-50 border border-gray-200 rounded-xl text-xs font-bold uppercase">
                </div>
                <div>
                    <label class="block text-[11px] font-bold text-gray-500 uppercase mb-1">Operator Forklift</label>
                    <input type="text" name="operator_forklift_nama" value="{{ old('operator_forklift_nama', $inspection->operator_forklift_nama) }}" class="w-full px-3 py-2 bg-gray-50 border border-gray-200 rounded-xl text-xs uppercase">
                </div>
                <div>
                    <label class="block text-[11px] font-bold text-gray-500 uppercase mb-1">Foreman / SPV Supervisor</label>
                    <input type="text" name="foreman_nama" value="{{ old('foreman_nama', $inspection->foreman_nama) }}" class="w-full px-3 py-2 bg-gray-50 border border-gray-200 rounded-xl text-xs uppercase">
                </div>
                <div>
                    <label class="block text-[11px] font-bold text-gray-500 uppercase mb-1">Loading Checker / Name <span class="text-red-500">*</span></label>
                    <input type="text" name="loading_checker_name" value="{{ old('loading_checker_name', $inspection->loading_checker_name) }}" required class="w-full px-3 py-2 bg-gray-50 border border-gray-200 rounded-xl text-xs font-bold uppercase">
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
                    <span>Simpan Sodium Picking &amp; Loading Check List</span>
                </button>
            </div>
        </div>
    </form>

</x-layout>
