<x-layout title="Master Umum (Gate / Security)">
    <div class="p-4 sm:p-6 max-w-7xl mx-auto space-y-5"
         x-data="{
            createModal: false,
            editModal: false,
            detailModal: false,
            detailTitle: '',
            detailRows: [],
            editAction: '',
            formName: '',
            formFlowDirection: 'other',
            formSortOrder: 0,
            formIsActive: true,
            formDriverName: '',
            formDriverKtp: '',
            formDriverIdCard: '',
            formPhone: '',
            formPlateNumber: '',
            formDefaultTransporter: '',
            formDefaultGoodsType: '',
            formDefaultUserCategory: '',
            formRequiresBondedApproval: false,
            formRequiresWbWeighing: true,

            openCreate() {
                this.formName = '';
                this.formFlowDirection = 'other';
                this.formSortOrder = 0;
                this.formIsActive = true;
                this.formDriverName = '';
                this.formDriverKtp = '';
                this.formDriverIdCard = '';
                this.formPhone = '';
                this.formPlateNumber = '';
                this.formDefaultTransporter = '';
                this.formDefaultGoodsType = '';
                this.formDefaultUserCategory = '';
                this.formRequiresBondedApproval = false;
                this.formRequiresWbWeighing = true;
                this.createModal = true;
            },

            openEdit(payload) {
                this.editAction = payload.action;
                this.formName = payload.name ?? '';
                this.formFlowDirection = payload.flow_direction ?? 'other';
                this.formSortOrder = payload.sort_order ?? 0;
                this.formIsActive = Boolean(payload.is_active ?? true);
                this.formDriverName = payload.driver_name ?? '';
                this.formDriverKtp = payload.driver_ktp ?? '';
                this.formDriverIdCard = payload.driver_id_card ?? '';
                this.formPhone = payload.phone ?? '';
                this.formPlateNumber = payload.plate_number ?? '';
                this.formDefaultTransporter = payload.default_transporter ?? '';
                this.formDefaultGoodsType = payload.default_goods_type ?? '';
                this.formDefaultUserCategory = payload.default_user_category ?? '';
                this.formRequiresBondedApproval = Boolean(payload.requires_bonded_approval ?? false);
                this.formRequiresWbWeighing = Boolean(payload.requires_wb_weighing ?? true);
                this.editModal = true;
            },

            openDetail(title, rows) {
                this.detailTitle = title;
                this.detailRows = rows;
                this.detailModal = true;
            }
         }">

        {{-- Header --}}
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <h1 class="text-xl font-bold text-slate-800 flex items-center gap-2">
                    <i class="ph-fill ph-shield-check text-spv-blue text-2xl"></i>
                    Master Umum (Gate / Pos Security)
                </h1>
                <p class="text-xs text-slate-500 mt-0.5">
                    Kelola master data auto-learn Pos Security (Kategori User, Driver, Kendaraan, Transporter, Supplier/Customer, dan Jenis Barang).
                </p>
            </div>
            <button type="button" @click="openCreate()"
                    class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-spv-blue hover:bg-blue-700 text-white text-xs font-semibold shadow-sm transition-all">
                <i class="ph-bold ph-plus-circle text-base"></i>
                Tambah Data
            </button>
        </div>

        @include('settings.tabs', ['active' => 'gate-masters'])

        @if(session('success'))
            <div class="bg-emerald-50 border border-emerald-200 text-emerald-800 px-4 py-3 rounded-xl text-xs font-medium flex items-center gap-2">
                <i class="ph-fill ph-check-circle text-lg text-emerald-600"></i>
                <span>{{ session('success') }}</span>
            </div>
        @endif

        @if($errors->any())
            <div class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-xl text-xs space-y-1">
                @foreach($errors->all() as $error)
                    <p>• {{ $error }}</p>
                @endforeach
            </div>
        @endif

        {{-- Sub-Tabs for 6 Gate Master Tables --}}
        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm p-4 space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div class="flex flex-wrap items-center gap-1.5 bg-slate-100 p-1 rounded-xl">
                    @php
                        $subTabs = [
                            'categories' => ['label' => 'Kategori User', 'icon' => 'ph-users-three'],
                            'drivers' => ['label' => 'Driver', 'icon' => 'ph-identification-card'],
                            'vehicles' => ['label' => 'Kendaraan (Nopol)', 'icon' => 'ph-truck'],
                            'transporters' => ['label' => 'Transporter', 'icon' => 'ph-buildings'],
                            'parties' => ['label' => 'Supplier / Customer', 'icon' => 'ph-handshake'],
                            'goods' => ['label' => 'Jenis Barang', 'icon' => 'ph-package'],
                        ];
                    @endphp
                    @foreach($subTabs as $key => $meta)
                        <a href="{{ route('settings.gate-masters.index', ['type' => $key]) }}"
                           class="px-3 py-1.5 rounded-lg text-xs font-semibold transition-all flex items-center gap-1.5 {{ $type === $key ? 'bg-white text-spv-blue shadow-sm' : 'text-slate-600 hover:text-slate-800' }}">
                            <i class="ph-bold {{ $meta['icon'] }}"></i>
                            <span>{{ $meta['label'] }}</span>
                            <span class="px-1.5 py-0.5 rounded-full text-[10px] {{ $type === $key ? 'bg-blue-50 text-spv-blue' : 'bg-slate-200 text-slate-600' }}">{{ $counts[$key] }}</span>
                        </a>
                    @endforeach
                </div>

                <form method="GET" action="{{ route('settings.gate-masters.index') }}" class="flex flex-wrap items-center gap-2">
                    <input type="hidden" name="type" value="{{ $type }}">
                    @if($type === 'goods')
                        <select name="category" onchange="this.form.submit()"
                                class="px-3 py-2 text-xs rounded-xl border border-slate-200 bg-white focus:border-spv-blue">
                            <option value="">Semua Dept / Kategori</option>
                            @foreach($categories as $cat)
                                <option value="{{ $cat->name }}" @selected(($categoryFilter ?? '') === $cat->name)>{{ $cat->name }}</option>
                            @endforeach
                        </select>
                    @endif
                    <div class="relative">
                        <i class="ph ph-magnifying-glass absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-sm"></i>
                        <input type="text" name="search" value="{{ $search }}" placeholder="Cari data..."
                               class="pl-9 pr-3 py-2 text-xs rounded-xl border border-slate-200 focus:border-spv-blue focus:ring-2 focus:ring-spv-blue/20 uppercase">
                    </div>
                    @if($search !== '' || ($categoryFilter ?? '') !== '')
                        <a href="{{ route('settings.gate-masters.index', ['type' => $type]) }}"
                           class="px-3 py-2 text-xs rounded-xl border border-slate-200 text-slate-600 hover:bg-slate-50">Reset</a>
                    @endif
                </form>
            </div>

            {{-- Table --}}
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-xs">
                    <thead>
                        <tr class="bg-slate-50 border-b border-slate-200 text-[11px] font-bold uppercase tracking-wider text-slate-500">
                            @if($type === 'categories')
                                <th class="px-4 py-3">Nama Kategori</th>
                                <th class="px-4 py-3">Arah Alur</th>
                                <th class="px-4 py-3">Urutan</th>
                                <th class="px-4 py-3">Status</th>
                            @elseif($type === 'drivers')
                                <th class="px-4 py-3">Nama Driver</th>
                                <th class="px-4 py-3">No. KTP</th>
                                <th class="px-4 py-3">No. ID</th>
                                <th class="px-4 py-3">No. Telepon</th>
                            @elseif($type === 'vehicles')
                                <th class="px-4 py-3">No. Polisi</th>
                                <th class="px-4 py-3">Default Transporter</th>
                                <th class="px-4 py-3">Default Jenis Barang</th>
                            @elseif($type === 'goods')
                                <th class="px-4 py-3">Jenis Barang</th>
                                <th class="px-4 py-3">Default Kategori User</th>
                                <th class="px-4 py-3">Approval BondedZone</th>
                                <th class="px-4 py-3">Timbang WB</th>
                            @else
                                <th class="px-4 py-3">Nama</th>
                            @endif
                            <th class="px-4 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($items as $item)
                            <tr class="hover:bg-slate-50/70">
                                @if($type === 'categories')
                                    <td class="px-4 py-3 font-semibold text-slate-800">{{ $item->name }}</td>
                                    <td class="px-4 py-3">
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold uppercase
                                            {{ $item->flow_direction === 'outbound' ? 'bg-blue-50 text-blue-700' : ($item->flow_direction === 'inbound' ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-600') }}">
                                            {{ $item->flow_direction }}
                                        </span>
                                    </td>
                                    <td class="px-4 py-3 font-mono">{{ $item->sort_order }}</td>
                                    <td class="px-4 py-3">
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold {{ $item->is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-500' }}">
                                            {{ $item->is_active ? 'Aktif' : 'Nonaktif' }}
                                        </span>
                                    </td>
                                @elseif($type === 'drivers')
                                    <td class="px-4 py-3 font-semibold text-slate-800">{{ $item->driver_name }}</td>
                                    <td class="px-4 py-3 font-mono text-slate-600">{{ $item->driver_ktp ?: '-' }}</td>
                                    <td class="px-4 py-3 font-mono text-slate-600">{{ $item->driver_id_card ?: '-' }}</td>
                                    <td class="px-4 py-3 font-mono text-slate-600">{{ $item->phone ?: '-' }}</td>
                                @elseif($type === 'vehicles')
                                    <td class="px-4 py-3 font-mono font-bold text-slate-800">{{ $item->plate_number }}</td>
                                    <td class="px-4 py-3 text-slate-600">{{ $item->default_transporter ?: '-' }}</td>
                                    <td class="px-4 py-3 text-slate-600">{{ $item->default_goods_type ?: '-' }}</td>
                                @elseif($type === 'goods')
                                    <td class="px-4 py-3 font-semibold text-slate-800">{{ $item->name }}</td>
                                    <td class="px-4 py-3 text-slate-600">{{ $item->default_user_category ?: '-' }}</td>
                                    <td class="px-4 py-3">
                                        <form method="POST" action="{{ route('settings.gate-masters.goods.toggle-flag', $item) }}" class="inline">
                                            @csrf
                                            @method('PATCH')
                                            <input type="hidden" name="field" value="requires_bonded_approval">
                                            <button type="submit" title="Klik untuk mengganti alur BondedZone vs Langsung Bongkar"
                                                    class="px-2.5 py-1 rounded-full text-[10px] font-semibold transition-all cursor-pointer {{ $item->requires_bonded_approval ? 'bg-amber-50 text-amber-800 border border-amber-300 hover:bg-amber-100' : 'bg-slate-100 text-slate-600 border border-slate-200 hover:bg-slate-200' }}">
                                                {{ $item->requires_bonded_approval ? 'Wajib BondedZone (Gudang)' : 'Langsung Bongkar (Non-Bonded)' }}
                                            </button>
                                        </form>
                                    </td>
                                    <td class="px-4 py-3">
                                        <form method="POST" action="{{ route('settings.gate-masters.goods.toggle-flag', $item) }}" class="inline">
                                            @csrf
                                            @method('PATCH')
                                            <input type="hidden" name="field" value="requires_wb_weighing">
                                            <button type="submit" title="Klik untuk mengganti aturan Timbang WB"
                                                    class="px-2.5 py-1 rounded-full text-[10px] font-semibold transition-all cursor-pointer {{ $item->requires_wb_weighing ? 'bg-blue-50 text-blue-700 border border-blue-200 hover:bg-blue-100' : 'bg-emerald-50 text-emerald-700 border border-emerald-200 hover:bg-emerald-100' }}">
                                                {{ $item->requires_wb_weighing ? 'Wajib Timbang WB' : 'Bebas Timbang' }}
                                            </button>
                                        </form>
                                    </td>
                                @else
                                    <td class="px-4 py-3 font-semibold text-slate-800">{{ $item->name }}</td>
                                @endif
                                <td class="px-4 py-3 text-right space-x-1 whitespace-nowrap">
                                    <button type="button"
                                            @click="openDetail(
                                                {{ Js::from($item->name ?? $item->driver_name ?? $item->plate_number ?? 'Detail Data') }},
                                                [
                                                    { label: 'ID Record', value: '#' + {{ Js::from($item->id) }} },
                                                    @if($type === 'categories')
                                                        { label: 'Kategori', value: {{ Js::from($item->name) }} },
                                                        { label: 'Arah Alur', value: {{ Js::from(strtoupper($item->flow_direction)) }} },
                                                        { label: 'Urutan', value: {{ Js::from((string) $item->sort_order) }} },
                                                        { label: 'Status', value: {{ Js::from($item->is_active ? 'Aktif' : 'Nonaktif') }} },
                                                    @elseif($type === 'drivers')
                                                        { label: 'Nama Driver', value: {{ Js::from($item->driver_name) }} },
                                                        { label: 'No. KTP', value: {{ Js::from($item->driver_ktp ?: '-') }} },
                                                        { label: 'No. ID', value: {{ Js::from($item->driver_id_card ?: '-') }} },
                                                        { label: 'No. Telepon', value: {{ Js::from($item->phone ?: '-') }} },
                                                    @elseif($type === 'vehicles')
                                                        { label: 'No. Polisi', value: {{ Js::from($item->plate_number) }} },
                                                        { label: 'Default Transporter', value: {{ Js::from($item->default_transporter ?: '-') }} },
                                                        { label: 'Default Barang', value: {{ Js::from($item->default_goods_type ?: '-') }} },
                                                    @elseif($type === 'goods')
                                                        { label: 'Jenis Barang', value: {{ Js::from($item->name) }} },
                                                        { label: 'Default Kategori', value: {{ Js::from($item->default_user_category ?: '-') }} },
                                                        { label: 'Approval BondedZone', value: {{ Js::from($item->requires_bonded_approval ? 'Wajib BondedZone (Gudang)' : 'Langsung Bongkar (Non-Bonded)') }} },
                                                        { label: 'Timbang WB', value: {{ Js::from($item->requires_wb_weighing ? 'Wajib Timbang WB' : 'Bebas Timbang') }} },
                                                    @else
                                                        { label: 'Nama', value: {{ Js::from($item->name) }} },
                                                    @endif
                                                    { label: 'Diperbarui', value: {{ Js::from($item->updated_at?->timezone('Asia/Jakarta')->format('d/m/Y H:i') ?? '-') }} }
                                                ]
                                            )"
                                            class="px-2.5 py-1 rounded-lg border border-blue-200 bg-blue-50/50 hover:bg-blue-100 text-spv-blue font-semibold">
                                        Detail
                                    </button>
                                    <button type="button"
                                            @click="openEdit({
                                                action: {{ Js::from(route('settings.gate-masters.update', ['type' => $type, 'id' => $item->id])) }},
                                                name: {{ Js::from($item->name ?? null) }},
                                                flow_direction: {{ Js::from($item->flow_direction ?? 'other') }},
                                                sort_order: {{ Js::from($item->sort_order ?? 0) }},
                                                is_active: {{ Js::from($item->is_active ?? true) }},
                                                driver_name: {{ Js::from($item->driver_name ?? null) }},
                                                driver_ktp: {{ Js::from($item->driver_ktp ?? null) }},
                                                driver_id_card: {{ Js::from($item->driver_id_card ?? null) }},
                                                phone: {{ Js::from($item->phone ?? null) }},
                                                plate_number: {{ Js::from($item->plate_number ?? null) }},
                                                default_transporter: {{ Js::from($item->default_transporter ?? null) }},
                                                default_goods_type: {{ Js::from($item->default_goods_type ?? null) }},
                                                default_user_category: {{ Js::from($item->default_user_category ?? null) }},
                                                requires_bonded_approval: {{ Js::from($item->requires_bonded_approval ?? false) }},
                                                requires_wb_weighing: {{ Js::from($item->requires_wb_weighing ?? true) }}
                                            })"
                                            class="px-2.5 py-1 rounded-lg border border-slate-200 hover:bg-slate-100 text-slate-700 font-semibold">
                                        Edit
                                    </button>
                                    <form method="POST" action="{{ route('settings.gate-masters.destroy', ['type' => $type, 'id' => $item->id]) }}"
                                          class="inline" onsubmit="return confirm('Hapus data master ini?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="px-2.5 py-1 rounded-lg border border-red-200 hover:bg-red-50 text-red-600 font-semibold">
                                            Hapus
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-4 py-10 text-center text-slate-400">Belum ada data pada master ini.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($items->hasPages())
                <div class="pt-3 border-t border-slate-100">
                    {{ $items->links() }}
                </div>
            @endif
        </div>

        {{-- Create Modal --}}
        <div x-show="createModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4">
            <div @click.away="createModal = false" class="bg-white rounded-2xl shadow-xl max-w-md w-full p-5 space-y-4">
                <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                    <h3 class="text-sm font-bold text-slate-800">Tambah Data Master</h3>
                    <button type="button" @click="createModal = false" class="text-slate-400 hover:text-slate-600">
                        <i class="ph-bold ph-x text-lg"></i>
                    </button>
                </div>
                <form method="POST" action="{{ route('settings.gate-masters.store', ['type' => $type]) }}" class="space-y-3">
                    @csrf
                    @include('settings.gate-masters._form')
                    <div class="flex justify-end gap-2 pt-3 border-t border-slate-100">
                        <button type="button" @click="createModal = false" class="px-4 py-2 rounded-xl border border-slate-200 text-xs font-semibold text-slate-600">Batal</button>
                        <button type="submit" class="px-4 py-2 rounded-xl bg-spv-blue hover:bg-blue-700 text-white text-xs font-semibold">Simpan</button>
                    </div>
                </form>
            </div>
        </div>

        {{-- Edit Modal --}}
        <div x-show="editModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4">
            <div @click.away="editModal = false" class="bg-white rounded-2xl shadow-xl max-w-md w-full p-5 space-y-4">
                <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                    <h3 class="text-sm font-bold text-slate-800">Edit Data Master</h3>
                    <button type="button" @click="editModal = false" class="text-slate-400 hover:text-slate-600">
                        <i class="ph-bold ph-x text-lg"></i>
                    </button>
                </div>
                <form method="POST" :action="editAction" class="space-y-3">
                    @csrf
                    @method('PUT')
                    @include('settings.gate-masters._form')
                    <div class="flex justify-end gap-2 pt-3 border-t border-slate-100">
                        <button type="button" @click="editModal = false" class="px-4 py-2 rounded-xl border border-slate-200 text-xs font-semibold text-slate-600">Batal</button>
                        <button type="submit" class="px-4 py-2 rounded-xl bg-spv-blue hover:bg-blue-700 text-white text-xs font-semibold">Simpan Perubahan</button>
                    </div>
                </form>
            </div>
        </div>
        {{-- Detail Modal --}}
        <template x-teleport="body">
            <div x-show="detailModal" x-cloak @click.self="detailModal = false" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4">
                <div class="bg-white rounded-2xl shadow-xl max-w-md w-full p-5 space-y-4">
                    <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                        <h3 class="text-sm font-bold text-slate-800" x-text="'Detail: ' + detailTitle"></h3>
                        <button type="button" @click="detailModal = false" class="text-slate-400 hover:text-slate-600"><i class="ph-bold ph-x text-lg"></i></button>
                    </div>
                    <div class="space-y-2 text-xs">
                        <template x-for="(row, idx) in detailRows" :key="idx">
                            <div class="flex items-center justify-between p-2.5 rounded-xl bg-slate-50 border border-slate-100">
                                <span class="text-slate-500 font-medium" x-text="row.label"></span>
                                <span class="font-bold text-slate-800 text-right" x-text="row.value"></span>
                            </div>
                        </template>
                    </div>
                    <div class="flex justify-end pt-2">
                        <button type="button" @click="detailModal = false" class="px-4 py-2 rounded-xl bg-slate-800 text-white text-xs font-semibold">Tutup</button>
                    </div>
                </div>
            </div>
        </template>
    </div>
</x-layout>
