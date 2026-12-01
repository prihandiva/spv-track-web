<x-layout :title="'Container Check List (Sodium) - ' . ($shipment->packing_list_no ?: $shipment->nomor_container_atau_plat)">

    <div class="bg-white rounded-2xl sm:rounded-3xl p-4 sm:p-5 lg:p-6 border border-gray-100 shadow-[0_1px_6px_rgba(40,84,145,0.05)] mb-6">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div class="flex items-center gap-3">
                <a href="{{ route($shipment->status === 'submitted' ? 'shipments.show' : 'field-app.timeline', $shipment->id) }}"
                   class="flex items-center justify-center w-10 h-10 rounded-xl bg-slate-50 hover:bg-blue-50 border border-slate-200 text-gray-600 hover:text-spv-blue transition-all shrink-0">
                    <i class="ph-bold ph-arrow-left text-lg"></i>
                </a>
                <div>
                    <div class="flex items-center gap-2 flex-wrap">
                        <h1 class="text-lg sm:text-xl font-black text-gray-800">Container Check List (Sodium)</h1>
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">SODIUM</span>
                    </div>
                    <p class="text-xs text-gray-500 mt-0.5">
                        Packing List: <strong class="font-mono">{{ $shipment->packing_list_no ?: '-' }}</strong> &bull;
                        Container: <strong class="font-mono">{{ $shipment->nomor_container_atau_plat ?: '-' }}</strong>
                    </p>
                </div>
            </div>
            @if($inspection->exists)
                <div class="flex items-center gap-2">
                    <a href="{{ route('shipments.sodium-container-inspection.print', $shipment->id) }}" target="_blank"
                       class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl bg-white border border-gray-200 text-gray-700 hover:border-spv-blue text-xs font-bold">
                        <i class="ph-bold ph-printer"></i> Print
                    </a>
                    <a href="{{ route('shipments.sodium-container-inspection.pdf', $shipment->id) }}"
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

    <form action="{{ route('field-app.sodium-container-inspection.save', $shipment->id) }}" method="POST" class="space-y-6">
        @csrf

        <!-- Header Information -->
        <div class="bg-white rounded-2xl p-5 sm:p-6 border border-gray-100 shadow-xs">
            <h2 class="text-sm font-extrabold text-gray-800 uppercase tracking-wider mb-4">Informasi Kontainer &amp; Pengiriman Sodium</h2>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                <div>
                    <label class="block text-[11px] font-bold text-gray-500 uppercase mb-1">Truck ID / Plat <span class="text-red-500">*</span></label>
                    <input type="text" name="truck_id" value="{{ old('truck_id', $inspection->truck_id) }}" required class="w-full px-3 py-2 bg-gray-50 border border-gray-200 rounded-xl text-xs font-mono font-bold uppercase">
                </div>
                <div>
                    <label class="block text-[11px] font-bold text-gray-500 uppercase mb-1">Transporter / EMKL</label>
                    <input type="text" name="transporter" value="{{ old('transporter', $inspection->transporter) }}" class="w-full px-3 py-2 bg-gray-50 border border-gray-200 rounded-xl text-xs font-semibold uppercase">
                </div>
                <div>
                    <label class="block text-[11px] font-bold text-gray-500 uppercase mb-1">Customer <span class="text-red-500">*</span></label>
                    <input type="text" name="customer" value="{{ old('customer', $inspection->customer) }}" required class="w-full px-3 py-2 bg-gray-50 border border-gray-200 rounded-xl text-xs font-semibold uppercase">
                </div>
                <div>
                    <label class="block text-[11px] font-bold text-gray-500 uppercase mb-1">Container No. <span class="text-red-500">*</span></label>
                    <input type="text" name="container_no" value="{{ old('container_no', $inspection->container_no) }}" required class="w-full px-3 py-2 bg-gray-50 border border-gray-200 rounded-xl text-xs font-mono font-bold uppercase">
                </div>
                <div>
                    <label class="block text-[11px] font-bold text-gray-500 uppercase mb-1">Loading Date <span class="text-red-500">*</span></label>
                    <input type="date" name="loading_date" value="{{ old('loading_date', optional($inspection->loading_date)->format('Y-m-d')) }}" required class="w-full px-3 py-2 bg-gray-50 border border-gray-200 rounded-xl text-xs font-semibold">
                </div>
                <div>
                    <label class="block text-[11px] font-bold text-gray-500 uppercase mb-1">Packing List <span class="text-red-500">*</span></label>
                    <input type="text" name="packing_list_no" value="{{ old('packing_list_no', $inspection->packing_list_no) }}" required class="w-full px-3 py-2 bg-gray-50 border border-gray-200 rounded-xl text-xs font-mono font-bold">
                </div>
                <div>
                    <label class="block text-[11px] font-bold text-gray-500 uppercase mb-1">Production Date</label>
                    <input type="date" name="production_date" value="{{ old('production_date', optional($inspection->production_date)->format('Y-m-d')) }}" class="w-full px-3 py-2 bg-gray-50 border border-gray-200 rounded-xl text-xs font-semibold">
                </div>
                <div>
                    <label class="block text-[11px] font-bold text-gray-500 uppercase mb-1">Quantity (Bags) <span class="text-red-500">*</span></label>
                    <input type="number" name="quantity_bags" value="{{ old('quantity_bags', $inspection->quantity_bags) }}" min="1" required placeholder="Contoh: 20 atau 1000" class="w-full px-3 py-2 bg-gray-50 border border-gray-200 rounded-xl text-xs font-mono font-bold">
                </div>
            </div>
        </div>

        <!-- External & Internal Container Checklist -->
        @php
            $externalPoints = [
                'ext_clean' => ['External container including under structure should be clean', 'Bagian luar kontainer termasuk bagian bawah harus dalam keadaan bersih'],
                'ext_doors_operational' => ['Left and right side doors should be a good operational', 'Sebelah kanan dan kiri pintu kontainer harus berfungsi baik'],
                'ext_doors_accessories' => ['Left and right doors accessories should be complited and workable', 'Seluruh perlengkapan kedua belah pintu kiri dan kanan harus lengkap dan berfungsi baik'],
                'ext_ventilator' => ['Left and right ventilator should be a good and completed', 'Ventilator sebelah kiri dan kanan harus dalam keadaan baik dan lengkap'],
                'ext_no_old_label' => ['External container should be free from any old cargo label', 'Bagian luar kontainer harus terbebas dari segala cargo label'],
                'ext_no_damage_corrosion' => ['Free from handling damages and corrosions which can be endanger of the Cargo', 'Terbebas dari segala kerusakan akibat benturan maupun karat berat yang dapat membahayakan kargo'],
            ];
            $internalPoints = [
                'int_clean_no_odor' => ['Floor board and interior panels should be clean and free from odor and transferrable stained', 'Lantai dan bagian dalam kontainer harus bersih tidak bau dan terbebas dari kotor yang dapat menempel'],
                'int_no_damage_rust' => ['Floor board and interior panel should be free from any handling damages, rust which can be endanger of the cargo', 'Lantai dan bagian dalam kargo harus terbebas dari segala kerusakan akibat benturan, karat ringan dan berat yang dapat membahayakan kargo'],
            ];
        @endphp

        <div class="bg-white rounded-2xl p-5 sm:p-6 border border-gray-100 shadow-xs space-y-5">
            <div>
                <h2 class="text-sm font-extrabold text-gray-800 uppercase tracking-wider mb-3">External of the Container (Bagian Luar Kontainer)</h2>
                <div class="space-y-2.5">
                    @foreach($externalPoints as $field => [$en, $idText])
                        @php $checkedVal = (bool) old($field, $inspection->$field ?? true); @endphp
                        <div class="p-3 rounded-xl border border-gray-200 bg-gray-50/70 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                            <div>
                                <p class="text-xs font-bold text-gray-800">{{ $en }}</p>
                                <p class="text-[11px] text-gray-500 italic">{{ $idText }}</p>
                            </div>
                            <div class="flex items-center gap-3 shrink-0">
                                <label class="inline-flex items-center gap-1.5 text-xs font-bold text-emerald-700 cursor-pointer">
                                    <input type="radio" name="{{ $field }}" value="1" {{ $checkedVal ? 'checked' : '' }} class="text-emerald-600">
                                    <span>[&check;] Sesuai</span>
                                </label>
                                <label class="inline-flex items-center gap-1.5 text-xs font-bold text-rose-700 cursor-pointer">
                                    <input type="radio" name="{{ $field }}" value="0" {{ ! $checkedVal ? 'checked' : '' }} class="text-rose-600">
                                    <span>[x] Tidak</span>
                                </label>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="pt-4 border-t border-gray-100">
                <h2 class="text-sm font-extrabold text-gray-800 uppercase tracking-wider mb-3">Internal of the Container (Bagian Dalam Kontainer)</h2>
                <div class="space-y-2.5">
                    @foreach($internalPoints as $field => [$en, $idText])
                        @php $checkedVal = (bool) old($field, $inspection->$field ?? true); @endphp
                        <div class="p-3 rounded-xl border border-gray-200 bg-gray-50/70 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                            <div>
                                <p class="text-xs font-bold text-gray-800">{{ $en }}</p>
                                <p class="text-[11px] text-gray-500 italic">{{ $idText }}</p>
                            </div>
                            <div class="flex items-center gap-3 shrink-0">
                                <label class="inline-flex items-center gap-1.5 text-xs font-bold text-emerald-700 cursor-pointer">
                                    <input type="radio" name="{{ $field }}" value="1" {{ $checkedVal ? 'checked' : '' }} class="text-emerald-600">
                                    <span>[&check;] Sesuai</span>
                                </label>
                                <label class="inline-flex items-center gap-1.5 text-xs font-bold text-rose-700 cursor-pointer">
                                    <input type="radio" name="{{ $field }}" value="0" {{ ! $checkedVal ? 'checked' : '' }} class="text-rose-600">
                                    <span>[x] Tidak</span>
                                </label>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            <!-- Sodium Loading Check List -->
            <div class="pt-4 border-t border-gray-100">
                <h2 class="text-sm font-extrabold text-gray-800 uppercase tracking-wider mb-3">Sodium Loading Check List</h2>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-3 mb-4">
                    <div class="p-3 rounded-xl border border-gray-200 bg-gray-50/70 flex items-center justify-between">
                        <span class="text-xs font-bold text-gray-800">Taking some Pictures (Mengambil beberapa photo)</span>
                        <div class="flex items-center gap-3">
                            <label class="text-xs font-bold text-emerald-700"><input type="radio" name="taking_pictures" value="1" {{ old('taking_pictures', $inspection->taking_pictures ?? true) ? 'checked' : '' }}> Ya</label>
                            <label class="text-xs font-bold text-rose-700"><input type="radio" name="taking_pictures" value="0" {{ !old('taking_pictures', $inspection->taking_pictures ?? true) ? 'checked' : '' }}> Tidak</label>
                        </div>
                    </div>
                    <div class="p-3 rounded-xl border border-gray-200 bg-gray-50/70 flex items-center justify-between">
                        <span class="text-xs font-bold text-gray-800">Taking weighing the truck (empty &amp; full)</span>
                        <div class="flex items-center gap-3">
                            <label class="text-xs font-bold text-emerald-700"><input type="radio" name="weighing_truck" value="1" {{ old('weighing_truck', $inspection->weighing_truck ?? true) ? 'checked' : '' }}> Ya</label>
                            <label class="text-xs font-bold text-rose-700"><input type="radio" name="weighing_truck" value="0" {{ !old('weighing_truck', $inspection->weighing_truck ?? true) ? 'checked' : '' }}> Tidak</label>
                        </div>
                    </div>
                </div>

                <label class="block text-xs font-bold text-gray-700 mb-2">Packaging Sodium <span class="text-red-500">*</span></label>
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5">
                    @foreach([25, 50, 1000, 2000] as $pkg)
                        <label class="flex items-center gap-2 p-2.5 rounded-xl border border-gray-200 bg-gray-50 cursor-pointer hover:bg-blue-50/30">
                            <input type="radio" name="packaging_kg" value="{{ $pkg }}" {{ (int) old('packaging_kg', $inspection->packaging_kg ?? 1000) === $pkg ? 'checked' : '' }} required>
                            <span class="text-xs font-bold text-gray-800">Packaging {{ $pkg }} kgs</span>
                        </label>
                    @endforeach
                </div>
            </div>
        </div>

        <!-- Pemeriksa, Waktu & Kesimpulan -->
        <div class="bg-white rounded-2xl p-5 sm:p-6 border border-gray-100 shadow-xs space-y-4">
            <h2 class="text-sm font-extrabold text-gray-800 uppercase tracking-wider">Pemeriksa &amp; Kesimpulan</h2>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                <div>
                    <label class="block text-[11px] font-bold text-gray-500 uppercase mb-1">Transporter / Angkutan Check</label>
                    <input type="text" name="transporter_checker" value="{{ old('transporter_checker', $inspection->transporter_checker) }}" class="w-full px-3 py-2 bg-gray-50 border border-gray-200 rounded-xl text-xs uppercase">
                </div>
                <div>
                    <label class="block text-[11px] font-bold text-gray-500 uppercase mb-1">Driver / Sopir <span class="text-red-500">*</span></label>
                    <input type="text" name="driver_name" value="{{ old('driver_name', $inspection->driver_name) }}" required class="w-full px-3 py-2 bg-gray-50 border border-gray-200 rounded-xl text-xs font-bold uppercase">
                </div>
                <div>
                    <label class="block text-[11px] font-bold text-gray-500 uppercase mb-1">SPV Supervisor</label>
                    <input type="text" name="supervisor_name" value="{{ old('supervisor_name', $inspection->supervisor_name) }}" class="w-full px-3 py-2 bg-gray-50 border border-gray-200 rounded-xl text-xs uppercase">
                </div>
                <div>
                    <label class="block text-[11px] font-bold text-gray-500 uppercase mb-1">Loading Checker / Operator <span class="text-red-500">*</span></label>
                    <input type="text" name="loading_checker_name" value="{{ old('loading_checker_name', $inspection->loading_checker_name) }}" required class="w-full px-3 py-2 bg-gray-50 border border-gray-200 rounded-xl text-xs font-bold uppercase">
                </div>
                <div>
                    <label class="block text-[11px] font-bold text-gray-500 uppercase mb-1">Loading Start Time</label>
                    <input type="text" name="loading_start_time" value="{{ old('loading_start_time', $inspection->loading_start_time) }}" placeholder="08:00" class="w-full px-3 py-2 bg-gray-50 border border-gray-200 rounded-xl text-xs font-mono">
                </div>
                <div>
                    <label class="block text-[11px] font-bold text-gray-500 uppercase mb-1">Loading Finish Time</label>
                    <input type="text" name="loading_finish_time" value="{{ old('loading_finish_time', $inspection->loading_finish_time) }}" placeholder="10:30" class="w-full px-3 py-2 bg-gray-50 border border-gray-200 rounded-xl text-xs font-mono">
                </div>
                <div class="sm:col-span-2">
                    <label class="block text-[11px] font-bold text-gray-500 uppercase mb-1">Kesimpulan <span class="text-red-500">*</span></label>
                    <select name="kesimpulan" required class="w-full px-3 py-2 bg-gray-50 border border-gray-200 rounded-xl text-xs font-bold">
                        <option value="layak" {{ old('kesimpulan', $inspection->kesimpulan) === 'layak' ? 'selected' : '' }}>Layak untuk Loading</option>
                        <option value="layak_dengan_catatan" {{ old('kesimpulan', $inspection->kesimpulan) === 'layak_dengan_catatan' ? 'selected' : '' }}>Layak Dengan Catatan</option>
                        <option value="tidak_layak" {{ old('kesimpulan', $inspection->kesimpulan) === 'tidak_layak' ? 'selected' : '' }}>Tidak Layak</option>
                    </select>
                </div>
                <div class="sm:col-span-4">
                    <label class="block text-[11px] font-bold text-gray-500 uppercase mb-1">Catatan Tambahan</label>
                    <textarea name="catatan" rows="2" class="w-full px-3 py-2 bg-gray-50 border border-gray-200 rounded-xl text-xs">{{ old('catatan', $inspection->catatan) }}</textarea>
                </div>
            </div>

            <div class="pt-3 border-t border-gray-100 flex justify-end">
                <button type="submit" class="inline-flex items-center gap-2 px-6 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-extrabold shadow-sm">
                    <i class="ph-bold ph-floppy-disk text-base"></i>
                    <span>Simpan Container Check List (Sodium)</span>
                </button>
            </div>
        </div>
    </form>

</x-layout>
