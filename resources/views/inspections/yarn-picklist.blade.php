<x-layout :title="'Picklist Yarn Allocation - ' . ($shipment->packing_list_no ?: $shipment->nomor_container_atau_plat)">

    <div class="bg-white rounded-2xl sm:rounded-3xl p-4 sm:p-5 lg:p-6 border border-gray-100 shadow-[0_1px_6px_rgba(40,84,145,0.05)] mb-6">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div class="flex items-center gap-3">
                <a href="{{ route($shipment->status === 'submitted' ? 'shipments.show' : 'field-app.timeline', $shipment->id) }}"
                   class="flex items-center justify-center w-10 h-10 rounded-xl bg-slate-50 hover:bg-blue-50 border border-slate-200 text-gray-600 hover:text-spv-blue transition-all shrink-0">
                    <i class="ph-bold ph-arrow-left text-lg"></i>
                </a>
                <div>
                    <div class="flex items-center gap-2 flex-wrap">
                        <h1 class="text-lg sm:text-xl font-black text-gray-800">Picklist - Yarn Allocation</h1>
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-purple-50 text-purple-700 border border-purple-200">YARN</span>
                    </div>
                    <p class="text-xs text-gray-500 mt-0.5">
                        Surat Jalan: <strong class="font-mono">{{ $shipment->packing_list_no ?: '-' }}</strong> &bull;
                        Customer: <strong>{{ $shipment->tujuan_pengiriman ?: '-' }}</strong>
                    </p>
                </div>
            </div>
            @if($picklist->exists)
                <div class="flex items-center gap-2">
                    <a href="{{ route('shipments.yarn-picklist.print', $shipment->id) }}" target="_blank"
                       class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl bg-white border border-gray-200 text-gray-700 hover:border-spv-blue text-xs font-bold">
                        <i class="ph-bold ph-printer"></i> Print
                    </a>
                    <a href="{{ route('shipments.yarn-picklist.pdf', $shipment->id) }}"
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

    <form action="{{ route('field-app.yarn-picklist.save', $shipment->id) }}" method="POST"
          x-data="{
              rows: {{ Js::from($items) }},
              addRow() {
                  this.rows.push({ yarn_type: '', pallet: 0, karung: 0, cones: 0, gross: '', tare: '', nett: '', ket: '' });
              },
              removeRow(idx) {
                  if (this.rows.length > 1) this.rows.splice(idx, 1);
              },
              get sumPallet() { return this.rows.reduce((s, r) => s + (parseInt(r.pallet) || 0), 0); },
              get sumKarung() { return this.rows.reduce((s, r) => s + (parseInt(r.karung) || 0), 0); },
              get sumCones() { return this.rows.reduce((s, r) => s + (parseInt(r.cones) || 0), 0); },
              get sumNett() { return this.rows.reduce((s, r) => s + (parseFloat(r.nett) || 0), 0).toFixed(3); }
          }"
          class="space-y-6">
        @csrf

        <!-- Header -->
        <div class="bg-white rounded-2xl p-5 sm:p-6 border border-gray-100 shadow-xs">
            <h2 class="text-sm font-extrabold text-gray-800 uppercase tracking-wider mb-4">Informasi Allocation</h2>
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
                    <label class="block text-[11px] font-bold text-gray-500 uppercase mb-1">Plat Nomor / Sopir</label>
                    <input type="text" name="plat_nomor" value="{{ old('plat_nomor', $picklist->plat_nomor) }}" class="w-full px-3 py-2 bg-gray-50 border border-gray-200 rounded-xl text-xs font-mono font-bold uppercase">
                    <input type="hidden" name="driver_name" value="{{ old('driver_name', $picklist->driver_name) }}">
                </div>
            </div>
        </div>

        <!-- Dispatch Table -->
        <div class="bg-white rounded-2xl p-5 sm:p-6 border border-gray-100 shadow-xs">
            <div class="flex items-center justify-between mb-4">
                <div>
                    <h2 class="text-sm font-extrabold text-gray-800 uppercase tracking-wider">Dispatch Yarn Allocation</h2>
                    <p class="text-[11px] text-gray-500 mt-0.5">Isi qty Pallet, Karung, Cones, Gross, Tare, dan Nett per tipe benang.</p>
                </div>
                <button type="button" @click="addRow()" class="px-3 py-1.5 rounded-xl bg-spv-blue hover:bg-blue-800 text-white text-xs font-bold inline-flex items-center gap-1">
                    <i class="ph-bold ph-plus"></i> Tambah Baris
                </button>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs" style="min-width: 780px;">
                    <thead class="bg-gray-50 text-[11px] font-bold uppercase text-gray-500 border-b border-gray-200">
                        <tr>
                            <th class="py-2.5 px-2">Yarn Type</th>
                            <th class="py-2.5 px-2 w-20">Pallet</th>
                            <th class="py-2.5 px-2 w-24">Karung</th>
                            <th class="py-2.5 px-2 w-24">Cones</th>
                            <th class="py-2.5 px-2 w-24">Gross</th>
                            <th class="py-2.5 px-2 w-24">Tare</th>
                            <th class="py-2.5 px-2 w-28">Nett (Kg)</th>
                            <th class="py-2.5 px-2">Ket</th>
                            <th class="py-2.5 px-2 w-10"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        <template x-for="(row, idx) in rows" :key="idx">
                            <tr>
                                <td class="py-2 px-2">
                                    <input type="text" :name="`items[${idx}][yarn_type]`" x-model="row.yarn_type" required class="w-full px-2.5 py-1.5 bg-gray-50 border border-gray-200 rounded-lg text-xs font-bold">
                                </td>
                                <td class="py-2 px-2">
                                    <input type="number" min="0" :name="`items[${idx}][pallet]`" x-model="row.pallet" class="w-full px-2 py-1.5 bg-gray-50 border border-gray-200 rounded-lg text-xs font-mono text-center">
                                </td>
                                <td class="py-2 px-2">
                                    <input type="number" min="0" :name="`items[${idx}][karung]`" x-model="row.karung" class="w-full px-2 py-1.5 bg-gray-50 border border-gray-200 rounded-lg text-xs font-mono text-center">
                                </td>
                                <td class="py-2 px-2">
                                    <input type="number" min="0" :name="`items[${idx}][cones]`" x-model="row.cones" class="w-full px-2 py-1.5 bg-gray-50 border border-gray-200 rounded-lg text-xs font-mono text-center">
                                </td>
                                <td class="py-2 px-2">
                                    <input type="number" step="0.001" min="0" :name="`items[${idx}][gross]`" x-model="row.gross" class="w-full px-2 py-1.5 bg-gray-50 border border-gray-200 rounded-lg text-xs font-mono text-right">
                                </td>
                                <td class="py-2 px-2">
                                    <input type="number" step="0.001" min="0" :name="`items[${idx}][tare]`" x-model="row.tare" class="w-full px-2 py-1.5 bg-gray-50 border border-gray-200 rounded-lg text-xs font-mono text-right">
                                </td>
                                <td class="py-2 px-2">
                                    <input type="number" step="0.001" min="0" :name="`items[${idx}][nett]`" x-model="row.nett" class="w-full px-2 py-1.5 bg-gray-50 border border-gray-200 rounded-lg text-xs font-mono font-bold text-right">
                                </td>
                                <td class="py-2 px-2">
                                    <input type="text" :name="`items[${idx}][ket]`" x-model="row.ket" class="w-full px-2 py-1.5 bg-gray-50 border border-gray-200 rounded-lg text-xs">
                                </td>
                                <td class="py-2 px-2 text-center">
                                    <button type="button" @click="removeRow(idx)" x-show="rows.length > 1" class="text-rose-500 hover:text-rose-700 p-1">
                                        <i class="ph-bold ph-trash"></i>
                                    </button>
                                </td>
                            </tr>
                        </template>
                    </tbody>
                    <tfoot class="bg-slate-50 font-extrabold text-gray-800 border-t-2 border-gray-200">
                        <tr>
                            <td class="py-2.5 px-2">TOTAL</td>
                            <td class="py-2.5 px-2 text-center font-mono" x-text="sumPallet"></td>
                            <td class="py-2.5 px-2 text-center font-mono" x-text="sumKarung"></td>
                            <td class="py-2.5 px-2 text-center font-mono" x-text="sumCones"></td>
                            <td colspan="2"></td>
                            <td class="py-2.5 px-2 text-right font-mono text-spv-blue" x-text="sumNett"></td>
                            <td colspan="2"></td>
                        </tr>
                    </tfoot>
                </table>
            </div>

            <!-- Standard Remark Reference -->
            <div class="mt-4 p-3.5 rounded-xl bg-slate-50 border border-slate-200 text-xs text-gray-600 grid grid-cols-2 sm:grid-cols-4 gap-2">
                <div><strong>Ring:</strong> 1 Pallet 10 &bull; Karung Putih</div>
                <div><strong>OE:</strong> 1 Pallet 5 &bull; Karung Kuning</div>
                <div><strong>MVS:</strong> 1 Pallet 5 &bull; Karung Biru</div>
                <div><strong>Off Grade:</strong> 1 Pallet 10 &bull; Karung Hitam</div>
            </div>
        </div>

        <!-- Signatures & Conclusion -->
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
                    <span>Simpan Picklist Yarn Allocation</span>
                </button>
            </div>
        </div>
    </form>

</x-layout>
