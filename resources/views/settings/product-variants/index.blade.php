<x-layout :title="'Master Varian Produk'">
    <x-validation-errors />

    <div x-data="{
        createModalOpen: false,
        editModalOpen: false,
        deleteModalOpen: false,
        importModalOpen: false,
        editItem: { id: '', commodity: '{{ $commodity }}', code: '', name: '', short_spec: '', default_unit: 'Bale', sd_mat_a_grade: '', sd_mat_sl: '', sd_mat_lg: '', sort_order: 0, updateUrl: '' },
        deleteItem: { id: '', code: '', name: '', deleteUrl: '' },
        openEdit(item, updateUrl) {
            const attrs = item.attributes || {};
            this.editItem = {
                id: item.id,
                commodity: item.commodity,
                code: item.code,
                name: item.name,
                short_spec: item.short_spec || '',
                default_unit: item.default_unit || 'Bale',
                sd_mat_a_grade: attrs.sd_mat_a_grade || '',
                sd_mat_sl: attrs.sd_mat_sl || '',
                sd_mat_lg: attrs.sd_mat_lg || '',
                sort_order: item.sort_order || 0,
                updateUrl: updateUrl
            };
            this.editModalOpen = true;
        },
        openDelete(id, code, name, deleteUrl) {
            this.deleteItem = { id, code, name, deleteUrl };
            this.deleteModalOpen = true;
        }
    }">

        <!-- Header Section Card -->
        <div class="bg-white rounded-2xl sm:rounded-3xl p-4 sm:p-5 lg:p-6 border border-gray-100 shadow-[0_1px_6px_rgba(40,84,145,0.05)] mb-6">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div>
                    <h1 class="text-xl lg:text-2xl font-black text-gray-800 tracking-tight">Master Varian &amp; Spesifikasi Produk</h1>
                    <p class="text-xs text-gray-500 mt-1">Kelola daftar Production Type &amp; spesifikasi per komoditas (Fiber, Sodium, Yarn, Sliver) untuk pemilihan awal staging dan Gate Pass.</p>
                </div>
                <div class="flex items-center gap-2 flex-wrap w-full sm:w-auto">
                    <button type="button" @click="importModalOpen = true"
                            class="flex items-center justify-center gap-2 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold px-4 py-2.5 rounded-xl shadow-[0_4px_12px_rgba(5,158,61,0.25)] transition-all flex-1 sm:flex-none">
                        <i class="ph-bold ph-microsoft-excel-logo text-base"></i>
                        Template &amp; Import Excel
                    </button>
                    <button type="button" @click="createModalOpen = true"
                            class="flex items-center justify-center gap-2 bg-spv-blue hover:bg-blue-800 text-white text-xs font-bold px-4 py-2.5 rounded-xl shadow-[0_4px_12px_rgba(40,84,145,0.25)] hover:-translate-y-0.5 transition-all flex-1 sm:flex-none">
                        <i class="ph-bold ph-plus-circle text-base"></i>
                        Tambah Varian {{ strtoupper($commodity) }}
                    </button>
                </div>
            </div>
        </div>

        @include('settings.tabs', ['active' => 'product-variants'])

        <!-- Commodity Stat Cards -->
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 mb-5">
            @foreach(['fiber' => ['label' => 'Fiber', 'icon' => 'ph-fill ph-stack'], 'sodium' => ['label' => 'Sodium', 'icon' => 'ph-fill ph-flask'], 'yarn' => ['label' => 'Yarn', 'icon' => 'ph-fill ph-yarn'], 'sliver' => ['label' => 'Sliver', 'icon' => 'ph-fill ph-package']] as $cKey => $cMeta)
                @php $isActiveCommodity = $commodity === $cKey; @endphp
                <a href="{{ route('settings.product-variants.index', ['commodity' => $cKey]) }}"
                   class="group rounded-2xl border p-4 transition-all duration-200 flex items-center justify-between gap-3 {{ $isActiveCommodity ? 'border-spv-blue ring-2 ring-spv-blue/20 bg-blue-50/25 shadow-sm' : 'bg-white border-gray-100 shadow-[0_2px_10px_rgba(15,23,42,0.04)] hover:-translate-y-0.5 hover:shadow-md hover:border-blue-200' }}">
                    <div class="min-w-0">
                        <div class="flex items-center gap-1.5">
                            <p class="text-[11px] font-bold text-gray-400 uppercase tracking-wider truncate">{{ $cMeta['label'] }}</p>
                            @if($isActiveCommodity)
                                <span class="w-1.5 h-1.5 rounded-full bg-spv-blue shrink-0"></span>
                            @endif
                        </div>
                        <p class="text-2xl font-black font-mono tabular-nums leading-none mt-1 {{ $isActiveCommodity ? 'text-spv-blue' : 'text-gray-900' }}">
                            {{ $countsByCommodity[$cKey] ?? 0 }}
                        </p>
                    </div>
                    <div class="w-10 h-10 rounded-xl border flex items-center justify-center shrink-0 group-hover:scale-105 transition-transform {{ $isActiveCommodity ? 'bg-spv-blue text-white border-spv-blue' : 'bg-blue-50 text-spv-blue border-blue-100' }}">
                        <i class="{{ $cMeta['icon'] }} text-xl"></i>
                    </div>
                </a>
            @endforeach
        </div>

        <!-- Table Card -->
        <div class="bg-white rounded-2xl shadow-[0_1px_6px_rgba(40,84,145,0.05)] border border-gray-100 overflow-hidden">
            <form method="GET" action="{{ route('settings.product-variants.index') }}" class="p-4 sm:p-5 flex flex-col md:flex-row md:items-center justify-between gap-3 border-b border-gray-100">
                <input type="hidden" name="commodity" value="{{ $commodity }}">
                <div class="relative w-full md:w-80">
                    <i class="ph-bold ph-magnifying-glass absolute left-3 top-1/2 -translate-y-1/2 text-gray-400"></i>
                    <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari ProdType, deskripsi, atau spek..."
                           class="w-full pl-9 pr-4 py-2 bg-gray-50 border border-gray-200 rounded-xl text-xs focus:ring-2 focus:ring-spv-blue focus:border-spv-blue outline-none transition-all">
                </div>
                <div class="flex items-center gap-2">
                    <a href="{{ route('settings.product-variants.index', ['commodity' => $commodity, 'trashed' => empty($showingTrashed) ? 1 : 0]) }}"
                       class="px-3 py-2 rounded-xl text-xs font-bold border transition-all {{ !empty($showingTrashed) ? 'bg-slate-700 text-white border-slate-700' : 'bg-white text-slate-600 border-gray-200 hover:bg-gray-50' }}">
                        Arsip ({{ $totalTerhapus ?? 0 }})
                    </a>
                    <select name="status" onchange="this.form.submit()" class="px-3 py-2 bg-gray-50 border border-gray-200 rounded-xl text-xs font-semibold text-gray-700">
                        <option value="">Semua Status</option>
                        <option value="aktif" {{ request('status') === 'aktif' ? 'selected' : '' }}>Aktif</option>
                        <option value="nonaktif" {{ request('status') === 'nonaktif' ? 'selected' : '' }}>Nonaktif</option>
                    </select>
                    <button type="submit" class="px-3.5 py-2 rounded-xl bg-spv-blue text-white text-xs font-bold hover:bg-blue-800 transition-all">Filter</button>
                </div>
            </form>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs text-gray-600" style="min-width: 760px;">
                    <thead class="bg-gray-50 text-[11px] font-bold uppercase tracking-wider text-gray-400 border-b border-gray-100">
                        <tr>
                            <th class="py-3 px-4">ProdType / Kode</th>
                            <th class="py-3 px-3">Deskripsi Varian</th>
                            <th class="py-3 px-3">Spec Gate Pass</th>
                            <th class="py-3 px-3">Unit</th>
                            @if($commodity === 'fiber')
                                <th class="py-3 px-3">Kode SD Mat (A / SL / LG)</th>
                            @endif
                            <th class="py-3 px-3 text-center">Status</th>
                            <th class="py-3 px-4 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse($variants as $variant)
                            @php $attrs = $variant->attributes ?? []; @endphp
                            <tr class="hover:bg-blue-50/30 transition-colors">
                                <td class="py-3 px-4 font-mono font-bold text-spv-blue whitespace-nowrap">{{ $variant->code }}</td>
                                <td class="py-3 px-3 font-semibold text-gray-800">{{ $variant->name }}</td>
                                <td class="py-3 px-3 whitespace-nowrap">
                                    @if($variant->short_spec)
                                        <span class="px-2 py-0.5 rounded-md bg-slate-100 text-slate-800 font-mono font-bold text-[11px]">{{ $variant->short_spec }}</span>
                                    @else
                                        <span class="text-gray-400">—</span>
                                    @endif
                                </td>
                                <td class="py-3 px-3 whitespace-nowrap font-semibold">{{ $variant->default_unit }}</td>
                                @if($commodity === 'fiber')
                                    <td class="py-3 px-3 font-mono text-[11px] text-gray-500 whitespace-nowrap">
                                        A: {{ $attrs['sd_mat_a_grade'] ?? '-' }} &bull;
                                        SL: {{ $attrs['sd_mat_sl'] ?? '-' }} &bull;
                                        LG: {{ $attrs['sd_mat_lg'] ?? '-' }}
                                    </td>
                                @endif
                                <td class="py-3 px-3 text-center whitespace-nowrap">
                                    <form action="{{ route('settings.product-variants.toggle-status', $variant) }}" method="POST" class="inline">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit"
                                                class="px-2.5 py-0.5 rounded-full text-[10px] font-bold border transition-all {{ $variant->is_active ? 'bg-emerald-50 text-emerald-700 border-emerald-200 hover:bg-emerald-100' : 'bg-gray-100 text-gray-500 border-gray-200 hover:bg-gray-200' }}">
                                            {{ $variant->is_active ? 'Aktif' : 'Nonaktif' }}
                                        </button>
                                    </form>
                                </td>
                                <td class="py-3 px-4 text-right whitespace-nowrap">
                                    @if(!empty($showingTrashed))
                                        <form action="{{ route('settings.product-variants.restore', $variant->id) }}" method="POST" class="inline">
                                            @csrf
                                            <button type="submit" class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-emerald-50 text-emerald-700 border border-emerald-200 hover:bg-emerald-100 text-[11px] font-bold">
                                                <i class="ph-bold ph-arrow-counter-clockwise"></i> Pulihkan
                                            </button>
                                        </form>
                                    @else
                                        <div class="flex items-center justify-end gap-1">
                                            <button type="button"
                                                    @click='openEdit(@json($variant), "{{ route('settings.product-variants.update', $variant) }}")'
                                                    class="p-1.5 rounded-lg text-gray-500 hover:text-spv-blue hover:bg-blue-50 transition-all"
                                                    title="Edit Varian">
                                                <i class="ph-bold ph-pencil-simple text-sm"></i>
                                            </button>
                                            <button type="button"
                                                    @click="openDelete('{{ $variant->id }}', '{{ addslashes($variant->code) }}', '{{ addslashes($variant->name) }}', '{{ route('settings.product-variants.destroy', $variant) }}')"
                                                    class="p-1.5 rounded-lg text-gray-500 hover:text-rose-600 hover:bg-rose-50 transition-all"
                                                    title="Arsipkan Varian (Soft Delete)">
                                                <i class="ph-bold ph-trash text-sm"></i>
                                            </button>
                                        </div>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ $commodity === 'fiber' ? 7 : 6 }}" class="py-12 text-center text-gray-400">
                                    Belum ada master varian terdaftar untuk komoditas <strong class="uppercase">{{ $commodity }}</strong>.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($variants->hasPages())
                <div class="p-4 border-t border-gray-100">
                    {{ $variants->links() }}
                </div>
            @endif
        </div>

        <!-- Modal Tambah -->
        <div x-cloak x-show="createModalOpen" class="fixed inset-0 z-50 overflow-y-auto" role="dialog" aria-modal="true">
            <div class="flex items-center justify-center min-h-screen p-3 sm:p-0 text-center sm:block">
                <div x-show="createModalOpen" x-transition.opacity class="fixed inset-0 bg-black/60 backdrop-blur-sm" @click="createModalOpen = false"></div>
                <span class="hidden sm:inline-block sm:align-middle sm:h-screen">&#8203;</span>
                <div x-show="createModalOpen" class="inline-block bg-white rounded-3xl text-left overflow-hidden shadow-2xl transform transition-all w-full max-w-lg my-auto sm:my-8 sm:align-middle border border-gray-100">
                    <form action="{{ route('settings.product-variants.store') }}" method="POST">
                        @csrf
                        <input type="hidden" name="commodity" value="{{ $commodity }}">
                        <div class="p-6 space-y-4">
                            <div class="flex items-center justify-between pb-3 border-b border-gray-100">
                                <h3 class="text-sm font-bold text-gray-900">Tambah Varian ({{ strtoupper($commodity) }})</h3>
                                <button type="button" @click="createModalOpen = false" class="text-gray-400 hover:text-gray-600"><i class="ph-bold ph-x text-lg"></i></button>
                            </div>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div>
                                    <label class="block text-xs font-bold text-gray-700 mb-1">ProdType / Kode <span class="text-red-500">*</span></label>
                                    <input type="text" name="code" required placeholder="Misal: VN0170040DN" class="w-full px-3 py-2 bg-gray-50 border border-gray-200 rounded-xl text-xs font-mono uppercase">
                                </div>
                                <div>
                                    <label class="block text-xs font-bold text-gray-700 mb-1">Spec Singkat (Gate Pass)</label>
                                    <input type="text" name="short_spec" placeholder="Misal: 1.7 / 40" class="w-full px-3 py-2 bg-gray-50 border border-gray-200 rounded-xl text-xs font-mono">
                                </div>
                                <div class="sm:col-span-2">
                                    <label class="block text-xs font-bold text-gray-700 mb-1">Deskripsi Lengkap <span class="text-red-500">*</span></label>
                                    <input type="text" name="name" required placeholder="Misal: CV PUR 1.7/40 dull NW" class="w-full px-3 py-2 bg-gray-50 border border-gray-200 rounded-xl text-xs">
                                </div>
                                <div>
                                    <label class="block text-xs font-bold text-gray-700 mb-1">Unit Default <span class="text-red-500">*</span></label>
                                    <input type="text" name="default_unit" required value="{{ $commodity === 'fiber' ? 'Bale' : ($commodity === 'yarn' ? 'Karung' : 'Bags') }}" class="w-full px-3 py-2 bg-gray-50 border border-gray-200 rounded-xl text-xs">
                                </div>
                                <div>
                                    <label class="block text-xs font-bold text-gray-700 mb-1">Urutan</label>
                                    <input type="number" name="sort_order" value="0" min="0" class="w-full px-3 py-2 bg-gray-50 border border-gray-200 rounded-xl text-xs">
                                </div>
                            </div>
                            @if($commodity === 'fiber')
                                <div class="grid grid-cols-3 gap-2 pt-2 border-t border-gray-100">
                                    <div>
                                        <label class="block text-[11px] font-bold text-gray-600 mb-1">SD Mat A Grade</label>
                                        <input type="text" name="sd_mat_a_grade" placeholder="71005220" class="w-full px-2.5 py-1.5 bg-gray-50 border border-gray-200 rounded-lg text-xs font-mono">
                                    </div>
                                    <div>
                                        <label class="block text-[11px] font-bold text-gray-600 mb-1">SD Mat SL</label>
                                        <input type="text" name="sd_mat_sl" placeholder="71005245" class="w-full px-2.5 py-1.5 bg-gray-50 border border-gray-200 rounded-lg text-xs font-mono">
                                    </div>
                                    <div>
                                        <label class="block text-[11px] font-bold text-gray-600 mb-1">SD Mat Sub (LG)</label>
                                        <input type="text" name="sd_mat_lg" placeholder="71005221" class="w-full px-2.5 py-1.5 bg-gray-50 border border-gray-200 rounded-lg text-xs font-mono">
                                    </div>
                                </div>
                            @endif
                        </div>
                        <div class="px-6 py-4 bg-gray-50 border-t border-gray-100 flex justify-end gap-2">
                            <button type="button" @click="createModalOpen = false" class="px-4 py-2 text-xs font-bold text-gray-600 bg-white border border-gray-200 rounded-xl">Batal</button>
                            <button type="submit" class="px-4 py-2 text-xs font-bold text-white bg-spv-blue hover:bg-blue-800 rounded-xl">Simpan Varian</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- Modal Edit -->
        <div x-cloak x-show="editModalOpen" class="fixed inset-0 z-50 overflow-y-auto" role="dialog" aria-modal="true">
            <div class="flex items-center justify-center min-h-screen p-3 sm:p-0 text-center sm:block">
                <div x-show="editModalOpen" x-transition.opacity class="fixed inset-0 bg-black/60 backdrop-blur-sm" @click="editModalOpen = false"></div>
                <span class="hidden sm:inline-block sm:align-middle sm:h-screen">&#8203;</span>
                <div x-show="editModalOpen" class="inline-block bg-white rounded-3xl text-left overflow-hidden shadow-2xl transform transition-all w-full max-w-lg my-auto sm:my-8 sm:align-middle border border-gray-100">
                    <form :action="editItem.updateUrl" method="POST">
                        @csrf
                        @method('PUT')
                        <input type="hidden" name="commodity" :value="editItem.commodity">
                        <div class="p-6 space-y-4">
                            <div class="flex items-center justify-between pb-3 border-b border-gray-100">
                                <h3 class="text-sm font-bold text-gray-900">Edit Varian Produk</h3>
                                <button type="button" @click="editModalOpen = false" class="text-gray-400 hover:text-gray-600"><i class="ph-bold ph-x text-lg"></i></button>
                            </div>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div>
                                    <label class="block text-xs font-bold text-gray-700 mb-1">ProdType / Kode <span class="text-red-500">*</span></label>
                                    <input type="text" name="code" x-model="editItem.code" required class="w-full px-3 py-2 bg-gray-50 border border-gray-200 rounded-xl text-xs font-mono uppercase">
                                </div>
                                <div>
                                    <label class="block text-xs font-bold text-gray-700 mb-1">Spec Singkat (Gate Pass)</label>
                                    <input type="text" name="short_spec" x-model="editItem.short_spec" class="w-full px-3 py-2 bg-gray-50 border border-gray-200 rounded-xl text-xs font-mono">
                                </div>
                                <div class="sm:col-span-2">
                                    <label class="block text-xs font-bold text-gray-700 mb-1">Deskripsi Lengkap <span class="text-red-500">*</span></label>
                                    <input type="text" name="name" x-model="editItem.name" required class="w-full px-3 py-2 bg-gray-50 border border-gray-200 rounded-xl text-xs">
                                </div>
                                <div>
                                    <label class="block text-xs font-bold text-gray-700 mb-1">Unit Default <span class="text-red-500">*</span></label>
                                    <input type="text" name="default_unit" x-model="editItem.default_unit" required class="w-full px-3 py-2 bg-gray-50 border border-gray-200 rounded-xl text-xs">
                                </div>
                                <div>
                                    <label class="block text-xs font-bold text-gray-700 mb-1">Urutan</label>
                                    <input type="number" name="sort_order" x-model="editItem.sort_order" min="0" class="w-full px-3 py-2 bg-gray-50 border border-gray-200 rounded-xl text-xs">
                                </div>
                            </div>
                            <div x-show="editItem.commodity === 'fiber'" class="grid grid-cols-3 gap-2 pt-2 border-t border-gray-100">
                                <div>
                                    <label class="block text-[11px] font-bold text-gray-600 mb-1">SD Mat A Grade</label>
                                    <input type="text" name="sd_mat_a_grade" x-model="editItem.sd_mat_a_grade" class="w-full px-2.5 py-1.5 bg-gray-50 border border-gray-200 rounded-lg text-xs font-mono">
                                </div>
                                <div>
                                    <label class="block text-[11px] font-bold text-gray-600 mb-1">SD Mat SL</label>
                                    <input type="text" name="sd_mat_sl" x-model="editItem.sd_mat_sl" class="w-full px-2.5 py-1.5 bg-gray-50 border border-gray-200 rounded-lg text-xs font-mono">
                                </div>
                                <div>
                                    <label class="block text-[11px] font-bold text-gray-600 mb-1">SD Mat Sub (LG)</label>
                                    <input type="text" name="sd_mat_lg" x-model="editItem.sd_mat_lg" class="w-full px-2.5 py-1.5 bg-gray-50 border border-gray-200 rounded-lg text-xs font-mono">
                                </div>
                            </div>
                        </div>
                        <div class="px-6 py-4 bg-gray-50 border-t border-gray-100 flex justify-end gap-2">
                            <button type="button" @click="editModalOpen = false" class="px-4 py-2 text-xs font-bold text-gray-600 bg-white border border-gray-200 rounded-xl">Batal</button>
                            <button type="submit" class="px-4 py-2 text-xs font-bold text-white bg-spv-blue hover:bg-blue-800 rounded-xl">Perbarui Varian</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- Modal Hapus -->
        <div x-cloak x-show="deleteModalOpen" class="fixed inset-0 z-50 overflow-y-auto" role="dialog" aria-modal="true">
            <div class="flex items-center justify-center min-h-screen p-3 sm:p-0 text-center sm:block">
                <div x-show="deleteModalOpen" x-transition.opacity class="fixed inset-0 bg-black/60 backdrop-blur-sm" @click="deleteModalOpen = false"></div>
                <span class="hidden sm:inline-block sm:align-middle sm:h-screen">&#8203;</span>
                <div x-show="deleteModalOpen" class="inline-block bg-white rounded-3xl text-left overflow-hidden shadow-2xl transform transition-all w-full max-w-md my-auto sm:my-8 sm:align-middle border border-gray-100">
                    <form :action="deleteItem.deleteUrl" method="POST">
                        @csrf
                        @method('DELETE')
                        <div class="p-6">
                            <h3 class="text-sm font-bold text-gray-900 mb-2">Hapus Varian Produk?</h3>
                            <p class="text-xs text-gray-600">Yakin menghapus varian <strong class="font-mono" x-text="deleteItem.code"></strong> (<span x-text="deleteItem.name"></span>)? Data shipment lama tetap mempertahankan snapshot teksnya.</p>
                        </div>
                        <div class="px-6 py-4 bg-gray-50 border-t border-gray-100 flex justify-end gap-2">
                            <button type="button" @click="deleteModalOpen = false" class="px-4 py-2 text-xs font-bold text-gray-600 bg-white border border-gray-200 rounded-xl">Batal</button>
                            <button type="submit" class="px-4 py-2 text-xs font-bold text-white bg-rose-600 hover:bg-rose-700 rounded-xl">Hapus</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <x-master-import-modal
            openVar="importModalOpen"
            title="Master Varian Produk"
            :columns="\App\Http\Controllers\ProductVariantController::excelColumns()"
            :templateUrl="route('settings.product-variants.template')"
            :exportUrl="route('settings.product-variants.export-excel', ['commodity' => $commodity])"
            :importUrl="route('settings.product-variants.import-excel')"
            notes="Isi kolom <strong>Komoditas</strong> dengan: <code>fiber</code>, <code>sodium</code>, <code>yarn</code>, atau <code>sliver</code>." />

    </div>

</x-layout>
