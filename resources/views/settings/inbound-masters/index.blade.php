<x-layout title="Master Inbound (Aturan RM & BondedZone)">
    <div class="p-4 sm:p-6 max-w-7xl mx-auto space-y-5"
         x-data="{
            createModal: false,
            editModal: false,
            detailModal: false,
            editAction: '',
            formName: '',
            formDefaultUserCategory: 'RAW MATERIAL',
            formRequiresBondedApproval: true,
            formRequiresWbWeighing: true,
            detailItem: {},

            ppCreateModal: false,
            ppEditModal: false,
            ppEditAction: '',
            ppUrutan: 1,
            ppNama: '',
            ppDeskripsi: '',
            ppGoodsType: '',
            ppWajib: true,
            ppIsActive: true,

            openPpEdit(p) {
                this.ppEditAction = p.action;
                this.ppUrutan = p.urutan ?? 1;
                this.ppNama = p.nama_titik ?? '';
                this.ppDeskripsi = p.deskripsi ?? '';
                this.ppGoodsType = p.goods_type ?? '';
                this.ppWajib = Boolean(p.wajib ?? true);
                this.ppIsActive = Boolean(p.is_active ?? true);
                this.ppEditModal = true;
            },

            openCreate() {
                this.formName = '';
                this.formDefaultUserCategory = 'RAW MATERIAL';
                this.formRequiresBondedApproval = true;
                this.formRequiresWbWeighing = true;
                this.createModal = true;
            },

            openEdit(p) {
                this.editAction = p.action;
                this.formName = p.name ?? '';
                this.formDefaultUserCategory = p.default_user_category ?? '';
                this.formRequiresBondedApproval = Boolean(p.requires_bonded_approval ?? false);
                this.formRequiresWbWeighing = Boolean(p.requires_wb_weighing ?? true);
                this.editModal = true;
            },

            openDetail(p) {
                this.detailItem = p;
                this.detailModal = true;
            }
         }">

        {{-- Header --}}
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <h1 class="text-xl font-bold text-slate-800 flex items-center gap-2">
                    <i class="ph-fill ph-arrow-square-in text-spv-green text-2xl"></i>
                    Master Inbound (Aturan Raw Material, BondedZone &amp; WB)
                </h1>
                <p class="text-xs text-slate-500 mt-0.5">
                    Kelola jenis barang dan aturan alur Inbound: wajib approval BondedZone (Gudang) vs langsung bongkar area produksi, serta bebas timbang Weighbridge (seperti PULP).
                </p>
            </div>
            <button type="button" @click="openCreate()"
                    class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-spv-blue hover:bg-blue-700 text-white text-xs font-semibold shadow-sm transition-all">
                <i class="ph-bold ph-plus-circle text-base"></i>
                Tambah Jenis Barang
            </button>
        </div>

        @include('settings.tabs', ['active' => 'inbound-masters'])

        @if(session('success'))
            <div class="bg-emerald-50 border border-emerald-200 text-emerald-800 px-4 py-3 rounded-xl text-xs font-medium flex items-center gap-2">
                <i class="ph-fill ph-check-circle text-lg text-emerald-600"></i>
                <span>{{ session('success') }}</span>
            </div>
        @endif

        @if($errors->any())
            <div class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-xl text-xs space-y-1">
                @foreach($errors->all() as $error)
                    <p>&bull; {{ $error }}</p>
                @endforeach
            </div>
        @endif

        {{-- KPI Cards --}}
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
            <a href="{{ route('settings.inbound-masters.index', ['filter' => 'all']) }}"
               class="bg-white rounded-2xl p-4 border {{ $filter === 'all' ? 'border-spv-blue ring-2 ring-spv-blue/15' : 'border-slate-200/80' }} shadow-sm hover:shadow-md transition-all">
                <p class="text-[11px] font-bold text-slate-500 uppercase tracking-wider">Total Jenis Barang</p>
                <p class="text-2xl font-extrabold text-slate-800 mt-1">{{ $stats['total'] }}</p>
            </a>
            <a href="{{ route('settings.inbound-masters.index', ['filter' => 'bonded']) }}"
               class="bg-white rounded-2xl p-4 border {{ $filter === 'bonded' ? 'border-amber-500 ring-2 ring-amber-500/15' : 'border-slate-200/80' }} shadow-sm hover:shadow-md transition-all">
                <p class="text-[11px] font-bold text-amber-700 uppercase tracking-wider">Wajib BondedZone</p>
                <p class="text-2xl font-extrabold text-amber-700 mt-1">{{ $stats['bonded'] }}</p>
            </a>
            <a href="{{ route('settings.inbound-masters.index', ['filter' => 'direct']) }}"
               class="bg-white rounded-2xl p-4 border {{ $filter === 'direct' ? 'border-slate-600 ring-2 ring-slate-600/15' : 'border-slate-200/80' }} shadow-sm hover:shadow-md transition-all">
                <p class="text-[11px] font-bold text-slate-600 uppercase tracking-wider">Langsung Bongkar (Produksi)</p>
                <p class="text-2xl font-extrabold text-slate-700 mt-1">{{ $stats['direct'] }}</p>
            </a>
            <a href="{{ route('settings.inbound-masters.index', ['filter' => 'wb_exempt']) }}"
               class="bg-white rounded-2xl p-4 border {{ $filter === 'wb_exempt' ? 'border-emerald-500 ring-2 ring-emerald-500/15' : 'border-slate-200/80' }} shadow-sm hover:shadow-md transition-all">
                <p class="text-[11px] font-bold text-emerald-700 uppercase tracking-wider">Bebas Timbang WB</p>
                <p class="text-2xl font-extrabold text-emerald-700 mt-1">{{ $stats['wb_exempt'] }}</p>
            </a>
        </div>

        {{-- Table & Filter --}}
        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm p-4 space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div class="flex flex-wrap gap-1.5 bg-slate-100 p-1 rounded-xl text-xs font-semibold">
                    <a href="{{ route('settings.inbound-masters.index', ['filter' => 'all', 'search' => $search]) }}"
                       class="px-3 py-1.5 rounded-lg {{ $filter === 'all' ? 'bg-white text-spv-blue shadow-sm' : 'text-slate-600' }}">Semua</a>
                    <a href="{{ route('settings.inbound-masters.index', ['filter' => 'bonded', 'search' => $search]) }}"
                       class="px-3 py-1.5 rounded-lg {{ $filter === 'bonded' ? 'bg-white text-amber-700 shadow-sm' : 'text-slate-600' }}">Wajib BondedZone</a>
                    <a href="{{ route('settings.inbound-masters.index', ['filter' => 'direct', 'search' => $search]) }}"
                       class="px-3 py-1.5 rounded-lg {{ $filter === 'direct' ? 'bg-white text-slate-800 shadow-sm' : 'text-slate-600' }}">Langsung Bongkar</a>
                    <a href="{{ route('settings.inbound-masters.index', ['filter' => 'wb_exempt', 'search' => $search]) }}"
                       class="px-3 py-1.5 rounded-lg {{ $filter === 'wb_exempt' ? 'bg-white text-emerald-700 shadow-sm' : 'text-slate-600' }}">Bebas WB</a>
                </div>

                <form method="GET" action="{{ route('settings.inbound-masters.index') }}" class="flex items-center gap-2">
                    <input type="hidden" name="filter" value="{{ $filter }}">
                    <div class="relative">
                        <i class="ph ph-magnifying-glass absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-sm"></i>
                        <input type="text" name="search" value="{{ $search }}" placeholder="Cari jenis barang..."
                               class="pl-9 pr-3 py-2 text-xs rounded-xl border border-slate-200 focus:border-spv-blue uppercase">
                    </div>
                    @if($search !== '')
                        <a href="{{ route('settings.inbound-masters.index', ['filter' => $filter]) }}"
                           class="px-3 py-2 text-xs rounded-xl border border-slate-200 text-slate-600 hover:bg-slate-50">Reset</a>
                    @endif
                </form>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-xs">
                    <thead>
                        <tr class="bg-slate-50 border-b border-slate-200 text-[11px] font-bold uppercase tracking-wider text-slate-500">
                            <th class="px-4 py-3">Jenis Barang</th>
                            <th class="px-4 py-3">Default Kategori</th>
                            <th class="px-4 py-3">Alur BondedZone</th>
                            <th class="px-4 py-3">Aturan Weighbridge (WB)</th>
                            <th class="px-4 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($items as $item)
                            <tr class="hover:bg-slate-50/70">
                                <td class="px-4 py-3 font-semibold text-slate-800">{{ $item->name }}</td>
                                <td class="px-4 py-3 text-slate-600">{{ $item->default_user_category ?: '-' }}</td>
                                <td class="px-4 py-3">
                                    <form method="POST" action="{{ route('settings.gate-masters.goods.toggle-flag', $item) }}" class="inline">
                                        @csrf
                                        @method('PATCH')
                                        <input type="hidden" name="field" value="requires_bonded_approval">
                                        <button type="submit"
                                                class="px-2.5 py-1 rounded-full text-[10px] font-semibold transition-all cursor-pointer {{ $item->requires_bonded_approval ? 'bg-amber-50 text-amber-800 border border-amber-300 hover:bg-amber-100' : 'bg-slate-100 text-slate-600 border border-slate-200 hover:bg-slate-200' }}">
                                            {{ $item->requires_bonded_approval ? 'Wajib BondedZone (Gudang)' : 'Langsung Bongkar (Produksi)' }}
                                        </button>
                                    </form>
                                </td>
                                <td class="px-4 py-3">
                                    <form method="POST" action="{{ route('settings.gate-masters.goods.toggle-flag', $item) }}" class="inline">
                                        @csrf
                                        @method('PATCH')
                                        <input type="hidden" name="field" value="requires_wb_weighing">
                                        <button type="submit"
                                                class="px-2.5 py-1 rounded-full text-[10px] font-semibold transition-all cursor-pointer {{ $item->requires_wb_weighing ? 'bg-blue-50 text-blue-700 border border-blue-200 hover:bg-blue-100' : 'bg-emerald-50 text-emerald-700 border border-emerald-200 hover:bg-emerald-100' }}">
                                            {{ $item->requires_wb_weighing ? 'Wajib Timbang WB' : 'Bebas Timbang' }}
                                        </button>
                                    </form>
                                </td>
                                <td class="px-4 py-3 text-right space-x-1 whitespace-nowrap">
                                    <button type="button"
                                            @click="openDetail({
                                                name: {{ Js::from($item->name) }},
                                                category: {{ Js::from($item->default_user_category ?: '-') }},
                                                bonded: {{ Js::from($item->requires_bonded_approval ? 'Wajib Approval BondedZone (Gudang)' : 'Langsung Bongkar (Area Produksi)') }},
                                                wb: {{ Js::from($item->requires_wb_weighing ? 'Wajib Timbang In & Out WB' : 'Bebas Timbang WB') }},
                                                updated: {{ Js::from($item->updated_at?->timezone('Asia/Jakarta')->format('d/m/Y H:i') ?? '-') }}
                                            })"
                                            class="px-2.5 py-1 rounded-lg border border-blue-200 bg-blue-50/50 hover:bg-blue-100 text-spv-blue font-semibold">
                                        Detail
                                    </button>
                                    <button type="button"
                                            @click="openEdit({
                                                action: {{ Js::from(route('settings.gate-masters.update', ['type' => 'goods', 'id' => $item->id])) }},
                                                name: {{ Js::from($item->name) }},
                                                default_user_category: {{ Js::from($item->default_user_category) }},
                                                requires_bonded_approval: {{ Js::from($item->requires_bonded_approval) }},
                                                requires_wb_weighing: {{ Js::from($item->requires_wb_weighing) }}
                                            })"
                                            class="px-2.5 py-1 rounded-lg border border-slate-200 hover:bg-slate-100 text-slate-700 font-semibold">
                                        Edit
                                    </button>
                                    <form method="POST" action="{{ route('settings.gate-masters.destroy', ['type' => 'goods', 'id' => $item->id]) }}"
                                          class="inline" onsubmit="return confirm('Hapus jenis barang ini?');">
                                        @csrf
                                        @method('DELETE')
                                        <input type="hidden" name="redirect_back" value="1">
                                        <button type="submit" class="px-2.5 py-1 rounded-lg border border-red-200 hover:bg-red-50 text-red-600 font-semibold">
                                            Hapus
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-4 py-10 text-center text-slate-400">Belum ada data jenis barang.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($items->hasPages())
                <div class="pt-3 border-t border-slate-100">{{ $items->links() }}</div>
            @endif
        </div>

        {{-- Master Titik Foto Dinamis Inbound --}}
        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm p-5 space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div>
                    <h2 class="text-base font-bold text-slate-800 flex items-center gap-2">
                        <i class="ph-fill ph-camera text-spv-blue text-xl"></i>
                        Titik Foto Dinamis Inbound (Tambahan di Luar 3 Foto Wajib)
                    </h2>
                    <p class="text-xs text-slate-500 mt-0.5">Tambahkan titik foto dokumentasi tambahan untuk seluruh barang Inbound atau khusus jenis barang tertentu.</p>
                </div>
                <button type="button" @click="ppUrutan = {{ ($photoPoints->max('urutan') ?? 0) + 1 }}; ppNama = ''; ppDeskripsi = ''; ppGoodsType = ''; ppWajib = true; ppIsActive = true; ppCreateModal = true"
                        class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-teal-600 hover:bg-teal-700 text-white text-xs font-semibold shrink-0">
                    <i class="ph-bold ph-plus-circle text-sm"></i>
                    Tambah Titik Foto
                </button>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-xs">
                    <thead>
                        <tr class="bg-slate-50 border-b border-slate-200 text-[10px] font-bold uppercase tracking-wider text-slate-500">
                            <th class="px-4 py-2.5">Urutan</th>
                            <th class="px-4 py-2.5">Nama Titik Foto</th>
                            <th class="px-4 py-2.5">Berlaku Untuk Barang</th>
                            <th class="px-4 py-2.5">Sifat</th>
                            <th class="px-4 py-2.5">Status</th>
                            <th class="px-4 py-2.5 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($photoPoints as $pp)
                            <tr class="hover:bg-slate-50/70">
                                <td class="px-4 py-2.5 font-mono font-bold">#{{ $pp->urutan }}</td>
                                <td class="px-4 py-2.5">
                                    <p class="font-semibold text-slate-800">{{ $pp->nama_titik }}</p>
                                    @if($pp->deskripsi)
                                        <p class="text-[11px] text-slate-500">{{ $pp->deskripsi }}</p>
                                    @endif
                                </td>
                                <td class="px-4 py-2.5 font-semibold text-slate-700">{{ $pp->goods_type ?: 'Semua Barang Inbound' }}</td>
                                <td class="px-4 py-2.5">{{ $pp->wajib ? 'Wajib' : 'Opsional' }}</td>
                                <td class="px-4 py-2.5">
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold {{ $pp->is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-500' }}">
                                        {{ $pp->is_active ? 'Aktif' : 'Nonaktif' }}
                                    </span>
                                </td>
                                <td class="px-4 py-2.5 text-right space-x-1 whitespace-nowrap">
                                    <button type="button"
                                            @click="openPpEdit({
                                                action: {{ Js::from(route('settings.inbound-masters.photo-points.update', $pp)) }},
                                                urutan: {{ $pp->urutan }},
                                                nama_titik: {{ Js::from($pp->nama_titik) }},
                                                deskripsi: {{ Js::from($pp->deskripsi) }},
                                                goods_type: {{ Js::from($pp->goods_type) }},
                                                wajib: {{ Js::from($pp->wajib) }},
                                                is_active: {{ Js::from($pp->is_active) }}
                                            })"
                                            class="px-2.5 py-1 rounded-lg border border-slate-200 hover:bg-slate-100 text-slate-700 font-semibold">Edit</button>
                                    <form method="POST" action="{{ route('settings.inbound-masters.photo-points.destroy', $pp) }}" class="inline" onsubmit="return confirm('Hapus titik foto ini?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="px-2.5 py-1 rounded-lg border border-red-200 hover:bg-red-50 text-red-600 font-semibold">Hapus</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-4 py-8 text-center text-slate-400">Belum ada titik foto dinamis tambahan. Saat ini menggunakan 3 foto standar (Segel Truk, Surat Jalan, Body/Segel Bea Cukai).</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Modals: Titik Foto Dinamis --}}
        <template x-teleport="body">
            <div x-show="ppCreateModal" x-cloak @click.self="ppCreateModal = false" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4">
                <div class="bg-white rounded-2xl shadow-xl max-w-md w-full p-5 space-y-4">
                    <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                        <h3 class="text-sm font-bold text-slate-800">Tambah Titik Foto Dinamis Inbound</h3>
                        <button type="button" @click="ppCreateModal = false" class="text-slate-400 hover:text-slate-600"><i class="ph-bold ph-x text-lg"></i></button>
                    </div>
                    <form method="POST" action="{{ route('settings.inbound-masters.photo-points.store') }}" class="space-y-3">
                        @csrf
                        <div class="grid grid-cols-3 gap-3">
                            <div>
                                <label class="block text-[11px] font-semibold text-slate-600 mb-1">Urutan</label>
                                <input type="number" name="urutan" x-model="ppUrutan" min="1" class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200">
                            </div>
                            <div class="col-span-2">
                                <label class="block text-[11px] font-semibold text-slate-600 mb-1">Nama Titik Foto <span class="text-red-500">*</span></label>
                                <input type="text" name="nama_titik" x-model="ppNama" required placeholder="Misal: Foto Kondisi Kemasan" class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200">
                            </div>
                        </div>
                        <div>
                            <label class="block text-[11px] font-semibold text-slate-600 mb-1">Deskripsi (Opsional)</label>
                            <input type="text" name="deskripsi" x-model="ppDeskripsi" class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200">
                        </div>
                        <div>
                            <label class="block text-[11px] font-semibold text-slate-600 mb-1">Khusus Jenis Barang (Kosongkan = Semua Barang Inbound)</label>
                            <input type="text" name="goods_type" x-model="ppGoodsType" placeholder="Misal: CAUSTIC" class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200 uppercase">
                        </div>
                        <div class="flex items-center gap-5 pt-1 text-xs">
                            <label class="inline-flex items-center gap-2"><input type="checkbox" name="wajib" value="1" x-model="ppWajib" class="rounded border-slate-300 text-spv-blue"> <span>Wajib Diisi</span></label>
                            <label class="inline-flex items-center gap-2"><input type="checkbox" name="is_active" value="1" x-model="ppIsActive" class="rounded border-slate-300 text-spv-blue"> <span>Aktif</span></label>
                        </div>
                        <div class="flex justify-end gap-2 pt-3 border-t border-slate-100">
                            <button type="button" @click="ppCreateModal = false" class="px-4 py-2 rounded-xl border border-slate-200 text-xs font-semibold text-slate-600">Batal</button>
                            <button type="submit" class="px-4 py-2 rounded-xl bg-teal-600 hover:bg-teal-700 text-white text-xs font-semibold">Simpan</button>
                        </div>
                    </form>
                </div>
            </div>
        </template>

        <template x-teleport="body">
            <div x-show="ppEditModal" x-cloak @click.self="ppEditModal = false" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4">
                <div class="bg-white rounded-2xl shadow-xl max-w-md w-full p-5 space-y-4">
                    <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                        <h3 class="text-sm font-bold text-slate-800">Edit Titik Foto Dinamis Inbound</h3>
                        <button type="button" @click="ppEditModal = false" class="text-slate-400 hover:text-slate-600"><i class="ph-bold ph-x text-lg"></i></button>
                    </div>
                    <form method="POST" :action="ppEditAction" class="space-y-3">
                        @csrf
                        @method('PUT')
                        <div class="grid grid-cols-3 gap-3">
                            <div>
                                <label class="block text-[11px] font-semibold text-slate-600 mb-1">Urutan</label>
                                <input type="number" name="urutan" x-model="ppUrutan" min="1" class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200">
                            </div>
                            <div class="col-span-2">
                                <label class="block text-[11px] font-semibold text-slate-600 mb-1">Nama Titik Foto <span class="text-red-500">*</span></label>
                                <input type="text" name="nama_titik" x-model="ppNama" required class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200">
                            </div>
                        </div>
                        <div>
                            <label class="block text-[11px] font-semibold text-slate-600 mb-1">Deskripsi (Opsional)</label>
                            <input type="text" name="deskripsi" x-model="ppDeskripsi" class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200">
                        </div>
                        <div>
                            <label class="block text-[11px] font-semibold text-slate-600 mb-1">Khusus Jenis Barang (Kosongkan = Semua Barang Inbound)</label>
                            <input type="text" name="goods_type" x-model="ppGoodsType" class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200 uppercase">
                        </div>
                        <div class="flex items-center gap-5 pt-1 text-xs">
                            <label class="inline-flex items-center gap-2"><input type="checkbox" name="wajib" value="1" x-model="ppWajib" class="rounded border-slate-300 text-spv-blue"> <span>Wajib Diisi</span></label>
                            <label class="inline-flex items-center gap-2"><input type="checkbox" name="is_active" value="1" x-model="ppIsActive" class="rounded border-slate-300 text-spv-blue"> <span>Aktif</span></label>
                        </div>
                        <div class="flex justify-end gap-2 pt-3 border-t border-slate-100">
                            <button type="button" @click="ppEditModal = false" class="px-4 py-2 rounded-xl border border-slate-200 text-xs font-semibold text-slate-600">Batal</button>
                            <button type="submit" class="px-4 py-2 rounded-xl bg-teal-600 hover:bg-teal-700 text-white text-xs font-semibold">Simpan Perubahan</button>
                        </div>
                    </form>
                </div>
            </div>
        </template>

        {{-- Create Modal --}}
        <template x-teleport="body">
            <div x-show="createModal" x-cloak @click.self="createModal = false" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4">
                <div class="bg-white rounded-2xl shadow-xl max-w-md w-full p-5 space-y-4">
                    <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                        <h3 class="text-sm font-bold text-slate-800">Tambah Jenis Barang Inbound</h3>
                        <button type="button" @click="createModal = false" class="text-slate-400 hover:text-slate-600"><i class="ph-bold ph-x text-lg"></i></button>
                    </div>
                    <form method="POST" action="{{ route('settings.gate-masters.store', ['type' => 'goods']) }}" class="space-y-3">
                        @csrf
                        <input type="hidden" name="redirect_back" value="1">
                        @include('settings.gate-masters._form', ['type' => 'goods'])
                        <div class="flex justify-end gap-2 pt-3 border-t border-slate-100">
                            <button type="button" @click="createModal = false" class="px-4 py-2 rounded-xl border border-slate-200 text-xs font-semibold text-slate-600">Batal</button>
                            <button type="submit" class="px-4 py-2 rounded-xl bg-spv-blue hover:bg-blue-700 text-white text-xs font-semibold">Simpan</button>
                        </div>
                    </form>
                </div>
            </div>
        </template>

        {{-- Edit Modal --}}
        <template x-teleport="body">
            <div x-show="editModal" x-cloak @click.self="editModal = false" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4">
                <div class="bg-white rounded-2xl shadow-xl max-w-md w-full p-5 space-y-4">
                    <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                        <h3 class="text-sm font-bold text-slate-800">Edit Jenis Barang Inbound</h3>
                        <button type="button" @click="editModal = false" class="text-slate-400 hover:text-slate-600"><i class="ph-bold ph-x text-lg"></i></button>
                    </div>
                    <form method="POST" :action="editAction" class="space-y-3">
                        @csrf
                        @method('PUT')
                        <input type="hidden" name="redirect_back" value="1">
                        @include('settings.gate-masters._form', ['type' => 'goods'])
                        <div class="flex justify-end gap-2 pt-3 border-t border-slate-100">
                            <button type="button" @click="editModal = false" class="px-4 py-2 rounded-xl border border-slate-200 text-xs font-semibold text-slate-600">Batal</button>
                            <button type="submit" class="px-4 py-2 rounded-xl bg-spv-blue hover:bg-blue-700 text-white text-xs font-semibold">Simpan Perubahan</button>
                        </div>
                    </form>
                </div>
            </div>
        </template>

        {{-- Detail Modal --}}
        <template x-teleport="body">
            <div x-show="detailModal" x-cloak @click.self="detailModal = false" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4">
                <div class="bg-white rounded-2xl shadow-xl max-w-md w-full p-5 space-y-4">
                    <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                        <h3 class="text-sm font-bold text-slate-800">Detail Aturan Barang Inbound</h3>
                        <button type="button" @click="detailModal = false" class="text-slate-400 hover:text-slate-600"><i class="ph-bold ph-x text-lg"></i></button>
                    </div>
                    <div class="space-y-2.5 text-xs">
                        <div class="p-3 rounded-xl bg-slate-50 border border-slate-100">
                            <p class="text-[10px] font-bold uppercase text-slate-400">Nama Jenis Barang</p>
                            <p class="font-bold text-slate-800 mt-0.5" x-text="detailItem.name"></p>
                        </div>
                        <div class="p-3 rounded-xl bg-slate-50 border border-slate-100">
                            <p class="text-[10px] font-bold uppercase text-slate-400">Default Kategori User</p>
                            <p class="font-semibold text-slate-700 mt-0.5" x-text="detailItem.category"></p>
                        </div>
                        <div class="p-3 rounded-xl bg-slate-50 border border-slate-100">
                            <p class="text-[10px] font-bold uppercase text-slate-400">Alur BondedZone</p>
                            <p class="font-semibold text-slate-700 mt-0.5" x-text="detailItem.bonded"></p>
                        </div>
                        <div class="p-3 rounded-xl bg-slate-50 border border-slate-100">
                            <p class="text-[10px] font-bold uppercase text-slate-400">Aturan Weighbridge (WB)</p>
                            <p class="font-semibold text-slate-700 mt-0.5" x-text="detailItem.wb"></p>
                        </div>
                        <div class="p-3 rounded-xl bg-slate-50 border border-slate-100">
                            <p class="text-[10px] font-bold uppercase text-slate-400">Terakhir Diperbarui</p>
                            <p class="font-mono text-slate-600 mt-0.5" x-text="detailItem.updated"></p>
                        </div>
                    </div>
                    <div class="flex justify-end pt-2">
                        <button type="button" @click="detailModal = false" class="px-4 py-2 rounded-xl bg-slate-800 text-white text-xs font-semibold">Tutup</button>
                    </div>
                </div>
            </div>
        </template>
    </div>
</x-layout>
