@if($type === 'categories')
    <div>
        <label class="block text-[11px] font-semibold text-slate-600 mb-1">Nama Kategori *</label>
        <input type="text" name="name" x-model="formName" required class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200 uppercase">
    </div>
    <div class="grid grid-cols-2 gap-3">
        <div>
            <label class="block text-[11px] font-semibold text-slate-600 mb-1">Arah Alur *</label>
            <select name="flow_direction" x-model="formFlowDirection" class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200 bg-white">
                <option value="outbound">Outbound</option>
                <option value="inbound">Inbound</option>
                <option value="other">Lainnya / Umum</option>
            </select>
        </div>
        <div>
            <label class="block text-[11px] font-semibold text-slate-600 mb-1">Urutan</label>
            <input type="number" name="sort_order" x-model="formSortOrder" min="0" class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200">
        </div>
    </div>
    <label class="inline-flex items-center gap-2 text-xs text-slate-700">
        <input type="checkbox" name="is_active" value="1" x-model="formIsActive" class="rounded border-slate-300 text-spv-blue">
        <span>Aktif</span>
    </label>
@elseif($type === 'drivers')
    <div>
        <label class="block text-[11px] font-semibold text-slate-600 mb-1">Nama Driver *</label>
        <input type="text" name="driver_name" x-model="formDriverName" required class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200 uppercase">
    </div>
    <div class="grid grid-cols-2 gap-3">
        <div>
            <label class="block text-[11px] font-semibold text-slate-600 mb-1">No. KTP</label>
            <input type="text" name="driver_ktp" x-model="formDriverKtp" class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200 uppercase">
        </div>
        <div>
            <label class="block text-[11px] font-semibold text-slate-600 mb-1">No. ID</label>
            <input type="text" name="driver_id_card" x-model="formDriverIdCard" class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200 uppercase">
        </div>
    </div>
    <div>
        <label class="block text-[11px] font-semibold text-slate-600 mb-1">No. Telepon</label>
        <input type="text" name="phone" x-model="formPhone" class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200">
    </div>
@elseif($type === 'vehicles')
    <div>
        <label class="block text-[11px] font-semibold text-slate-600 mb-1">No. Polisi *</label>
        <input type="text" name="plate_number" x-model="formPlateNumber" required class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200 uppercase font-mono">
    </div>
    <div>
        <label class="block text-[11px] font-semibold text-slate-600 mb-1">Default Transporter</label>
        <input type="text" name="default_transporter" x-model="formDefaultTransporter" class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200 uppercase">
    </div>
    <div>
        <label class="block text-[11px] font-semibold text-slate-600 mb-1">Default Jenis Barang</label>
        <input type="text" name="default_goods_type" x-model="formDefaultGoodsType" class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200 uppercase">
    </div>
@elseif($type === 'goods')
    <div>
        <label class="block text-[11px] font-semibold text-slate-600 mb-1">Jenis Barang *</label>
        <input type="text" name="name" x-model="formName" required class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200 uppercase">
    </div>
    <div>
        <label class="block text-[11px] font-semibold text-slate-600 mb-1">Default Kategori User</label>
        <select name="default_user_category" x-model="formDefaultUserCategory" class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200 bg-white">
            <option value="">-- Opsional --</option>
            @foreach($categories as $cat)
                <option value="{{ $cat->name }}">{{ $cat->name }}</option>
            @endforeach
        </select>
    </div>
    <div class="space-y-2 pt-1">
        <label class="flex items-center gap-2 text-xs text-slate-700">
            <input type="checkbox" name="requires_bonded_approval" value="1" x-model="formRequiresBondedApproval" class="rounded border-slate-300 text-spv-blue">
            <span>Wajib Approval BondedZone (Inbound Gudang Chemical / Packaging)</span>
        </label>
        <label class="flex items-center gap-2 text-xs text-slate-700">
            <input type="checkbox" name="requires_wb_weighing" value="1" x-model="formRequiresWbWeighing" class="rounded border-slate-300 text-spv-blue">
            <span>Wajib Timbang In / Out di Weighbridge (hilangkan centang untuk PULP)</span>
        </label>
    </div>
@else
    <div>
        <label class="block text-[11px] font-semibold text-slate-600 mb-1">Nama *</label>
        <input type="text" name="name" x-model="formName" required class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200 uppercase">
    </div>
@endif
