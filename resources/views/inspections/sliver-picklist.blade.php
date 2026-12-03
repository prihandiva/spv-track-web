<x-layout :title="'Picklist Sliver Allocation - ' . ($shipment->packing_list_no ?: $shipment->nomor_container_atau_plat)">

    <div class="bg-white rounded-2xl sm:rounded-3xl p-4 sm:p-5 lg:p-6 border border-gray-100 shadow-[0_1px_6px_rgba(40,84,145,0.05)] mb-6">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div class="flex items-center gap-3">
                <a href="{{ route($shipment->status === 'submitted' ? 'shipments.show' : 'field-app.timeline', $shipment->id) }}"
                   class="flex items-center justify-center w-10 h-10 rounded-xl bg-slate-50 hover:bg-blue-50 border border-slate-200 text-gray-600 hover:text-spv-blue transition-all shrink-0">
                    <i class="ph-bold ph-arrow-left text-lg"></i>
                </a>
                <div>
                    <div class="flex items-center gap-2 flex-wrap">
                        <h1 class="text-lg sm:text-xl font-black text-gray-800">Picklist - Sliver Allocation</h1>
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-50 text-amber-700 border border-amber-200">SLIVER</span>
                    </div>
                    <p class="text-xs text-gray-500 mt-0.5">
                        Surat Jalan: <strong class="font-mono">{{ $shipment->packing_list_no ?: '-' }}</strong> &bull;
                        Customer: <strong>{{ $shipment->tujuan_pengiriman ?: '-' }}</strong>
                    </p>
                </div>
            </div>
            @if($picklist->exists)
                <div class="flex items-center gap-2">
                    <a href="{{ route('shipments.sliver-picklist.print', $shipment->id) }}" target="_blank"
                       class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl bg-white border border-gray-200 text-gray-700 hover:border-spv-blue text-xs font-bold">
                        <i class="ph-bold ph-printer"></i> Print
                    </a>
                    <a href="{{ route('shipments.sliver-picklist.pdf', $shipment->id) }}"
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

    <form action="{{ route('field-app.sliver-picklist.save', $shipment->id) }}" method="POST"
          x-data="{
              bags: {{ Js::from($items) }},
              addBag() {
                  this.bags.push({ bag_no: '', weight_kgs: '', production_date: '' });
              },
              removeBag(idx) {
                  this.bags.splice(idx, 1);
              }
          }"
          class="space-y-6">
        @csrf

        <!-- Header & Dispatch Summary -->
        <div class="bg-white rounded-2xl p-5 sm:p-6 border border-gray-100 shadow-xs space-y-4">
            <h2 class="text-sm font-extrabold text-gray-800 uppercase tracking-wider">Informasi Dispatch Sliver</h2>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                <div class="sm:col-span-2">
                    <label class="block text-[11px] font-bold text-gray-500 uppercase mb-1">Customer Name <span class="text-red-500">*</span></label>
                    <input type="text" name="customer_name" value="{{ old('customer_name', $picklist->customer_name) }}" required class="w-full px-3 py-2 bg-gray-50 border border-gray-200 rounded-xl text-xs font-semibold">
                </div>
                <div>
                    <label class="block text-[11px] font-bold text-gray-500 uppercase mb-1">Date Loading <span class="text-red-500">*</span></label>
                    <input type="date" name="date_loading" value="{{ old('date_loading', optional($picklist->date_loading)->format('Y-m-d')) }}" required class="w-full px-3 py-2 bg-gray-50 border border-gray-200 rounded-xl text-xs font-semibold">
                </div>
                <div>
                    <label class="block text-[11px] font-bold text-gray-500 uppercase mb-1">Plat Nomor</label>
                    <input type="text" name="plat_nomor" value="{{ old('plat_nomor', $picklist->plat_nomor) }}" class="w-full px-3 py-2 bg-gray-50 border border-gray-200 rounded-xl text-xs font-mono font-bold uppercase">
                    <input type="hidden" name="driver_name" value="{{ old('driver_name', $picklist->driver_name) }}">
                </div>
                <div class="sm:col-span-2">
                    <label class="block text-[11px] font-bold text-gray-500 uppercase mb-1">Sliver Type <span class="text-red-500">*</span></label>
                    <input type="text" name="sliver_type" value="{{ old('sliver_type', $picklist->sliver_type) }}" required class="w-full px-3 py-2 bg-gray-50 border border-gray-200 rounded-xl text-xs font-bold">
                </div>
                <div>
                    <label class="block text-[11px] font-bold text-gray-500 uppercase mb-1">Total Bags <span class="text-red-500">*</span></label>
                    <input type="number" name="total_bags" value="{{ old('total_bags', $picklist->total_bags) }}" min="1" required placeholder="Contoh: 32" class="w-full px-3 py-2 bg-gray-50 border border-gray-200 rounded-xl text-xs font-mono font-bold">
                </div>
                <div>
                    <label class="block text-[11px] font-bold text-gray-500 uppercase mb-1">Total Weight (Kgs) <span class="text-red-500">*</span></label>
                    <input type="number" step="0.001" name="total_kgs" value="{{ old('total_kgs', $picklist->total_kgs) }}" min="0.01" required placeholder="Contoh: 2612.000" class="w-full px-3 py-2 bg-gray-50 border border-gray-200 rounded-xl text-xs font-mono font-bold">
                </div>
                <div class="sm:col-span-4">
                    <label class="block text-[11px] font-bold text-gray-500 uppercase mb-1">Remark</label>
                    <input type="text" name="remark" value="{{ old('remark', $picklist->remark) }}" class="w-full px-3 py-2 bg-gray-50 border border-gray-200 rounded-xl text-xs">
                </div>
            </div>
        </div>

        <!-- Optional Bag Breakdown -->
        <div class="bg-white rounded-2xl p-5 sm:p-6 border border-gray-100 shadow-xs">
            <div class="flex items-center justify-between mb-3">
                <div>
                    <h2 class="text-sm font-extrabold text-gray-800 uppercase tracking-wider">Detail Nomor &amp; Berat Bag (Opsional)</h2>
                    <p class="text-[11px] text-gray-500">Catat Production Bags No &amp; Weight (Kgs) jika melampirkan rincian per karung.</p>
                </div>
                <button type="button" @click="addBag()" class="px-3 py-1.5 rounded-xl bg-spv-blue hover:bg-blue-800 text-white text-xs font-bold inline-flex items-center gap-1">
                    <i class="ph-bold ph-plus"></i> Tambah Bag
                </button>
            </div>

            <div x-show="bags.length > 0" class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-gray-50 text-[11px] font-bold uppercase text-gray-500 border-b border-gray-200">
                        <tr>
                            <th class="py-2 px-2 w-12">No</th>
                            <th class="py-2 px-2">Production Bags No</th>
                            <th class="py-2 px-2">Weight (Kgs)</th>
                            <th class="py-2 px-2">Production Date</th>
                            <th class="py-2 px-2 w-10"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        <template x-for="(b, idx) in bags" :key="idx">
                            <tr>
                                <td class="py-2 px-2 font-mono text-gray-500" x-text="idx + 1"></td>
                                <td class="py-2 px-2">
                                    <input type="text" :name="`items[${idx}][bag_no]`" x-model="b.bag_no" placeholder="61104324" class="w-full px-2.5 py-1.5 bg-gray-50 border border-gray-200 rounded-lg text-xs font-mono">
                                </td>
                                <td class="py-2 px-2">
                                    <input type="number" step="0.01" min="0" :name="`items[${idx}][weight_kgs]`" x-model="b.weight_kgs" placeholder="71.00" class="w-full px-2.5 py-1.5 bg-gray-50 border border-gray-200 rounded-lg text-xs font-mono">
                                </td>
                                <td class="py-2 px-2">
                                    <input type="date" :name="`items[${idx}][production_date]`" x-model="b.production_date" class="w-full px-2.5 py-1.5 bg-gray-50 border border-gray-200 rounded-lg text-xs">
                                </td>
                                <td class="py-2 px-2 text-center">
                                    <button type="button" @click="removeBag(idx)" class="text-rose-500 hover:text-rose-700 p-1"><i class="ph-bold ph-trash"></i></button>
                                </td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Signatures -->
        <div class="bg-white rounded-2xl p-5 sm:p-6 border border-gray-100 shadow-xs space-y-4">
            <h2 class="text-sm font-extrabold text-gray-800 uppercase tracking-wider">Pemeriksa &amp; Waktu</h2>
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div>
                    <label class="block text-[11px] font-bold text-gray-500 uppercase mb-1">Data Entry Check By</label>
                    <input type="text" name="data_entry_check_by" value="{{ old('data_entry_check_by', $picklist->data_entry_check_by) }}" class="w-full px-3 py-2 bg-gray-50 border border-gray-200 rounded-xl text-xs uppercase">
                </div>
                <div>
                    <label class="block text-[11px] font-bold text-gray-500 uppercase mb-1">Loading Supervisi By</label>
                    <input type="text" name="loading_supervisi_by" value="{{ old('loading_supervisi_by', $picklist->loading_supervisi_by) }}" class="w-full px-3 py-2 bg-gray-50 border border-gray-200 rounded-xl text-xs uppercase">
                </div>
                <div>
                    <label class="block text-[11px] font-bold text-gray-500 uppercase mb-1">Loading Operator By</label>
                    <input type="text" name="loading_operator_by" value="{{ old('loading_operator_by', $picklist->loading_operator_by) }}" class="w-full px-3 py-2 bg-gray-50 border border-gray-200 rounded-xl text-xs font-bold uppercase">
                </div>
                <div>
                    <label class="block text-[11px] font-bold text-gray-500 uppercase mb-1">Loading Start</label>
                    <input type="text" name="loading_start_time" value="{{ old('loading_start_time', $picklist->loading_start_time) }}" placeholder="08:00" class="w-full px-3 py-2 bg-gray-50 border border-gray-200 rounded-xl text-xs font-mono">
                </div>
                <div>
                    <label class="block text-[11px] font-bold text-gray-500 uppercase mb-1">Loading Finish</label>
                    <input type="text" name="loading_finish_time" value="{{ old('loading_finish_time', $picklist->loading_finish_time) }}" placeholder="10:30" class="w-full px-3 py-2 bg-gray-50 border border-gray-200 rounded-xl text-xs font-mono">
                </div>
                <div>
                    <label class="block text-[11px] font-bold text-gray-500 uppercase mb-1">Kesimpulan <span class="text-red-500">*</span></label>
                    <select name="kesimpulan" required class="w-full px-3 py-2 bg-gray-50 border border-gray-200 rounded-xl text-xs font-bold">
                        <option value="layak" {{ old('kesimpulan', $picklist->kesimpulan) === 'layak' ? 'selected' : '' }}>Layak</option>
                        <option value="layak_dengan_catatan" {{ old('kesimpulan', $picklist->kesimpulan) === 'layak_dengan_catatan' ? 'selected' : '' }}>Layak Dengan Catatan</option>
                        <option value="tidak_layak" {{ old('kesimpulan', $picklist->kesimpulan) === 'tidak_layak' ? 'selected' : '' }}>Tidak Layak</option>
                    </select>
                </div>
            </div>

            <div class="pt-3 border-t border-gray-100 flex justify-end">
                <button type="submit" class="inline-flex items-center gap-2 px-6 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-extrabold shadow-sm">
                    <i class="ph-bold ph-floppy-disk text-base"></i>
                    <span>Simpan Picklist Sliver Allocation</span>
                </button>
            </div>
        </div>
    </form>

</x-layout>
