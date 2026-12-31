<x-layout :title="'Master Titik SOP'">
    <x-validation-errors />

    <div x-data="{
        createModalOpen: false,
        editModalOpen: false,
        deleteModalOpen: false,
        resetModalOpen: false,
        importModalOpen: false,
        editPoint: {
            id: '',
            urutan: 1,
            nama_titik: '',
            deskripsi: '',
            jenis_pengiriman: 'both',
            tipe_item: 'foto',
            wajib: true,
            updateUrl: ''
        },
        deletePoint: { id: '', urutan: 1, nama_titik: '', evidence_count: 0, deleteUrl: '' },
        openEdit(point, updateUrl) {
            this.editPoint = {
                id: point.id,
                urutan: point.urutan,
                nama_titik: point.nama_titik,
                deskripsi: point.deskripsi || '',
                jenis_pengiriman: point.jenis_pengiriman,
                tipe_item: (point.tipe_item === 'video') ? 'video' : 'foto',
                wajib: Boolean(point.wajib),
                updateUrl: updateUrl
            };
            this.editModalOpen = true;
        },
        openDelete(id, urutan, nama_titik, evidence_count, deleteUrl) {
            this.deletePoint = { id, urutan, nama_titik, evidence_count, deleteUrl };
            this.deleteModalOpen = true;
        }
    }">

        <!-- Header Section Card -->
        <div class="bg-white rounded-2xl sm:rounded-3xl p-4 sm:p-5 lg:p-6 border border-gray-100 shadow-[0_1px_6px_rgba(40,84,145,0.05)] mb-6">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div>
                    <h1 class="text-xl lg:text-2xl font-black text-gray-800 tracking-tight">Master Data Titik SOP Evidence</h1>
                    <p class="text-xs text-gray-500 mt-1">Konfigurasi baku titik foto (JPG) dan video (MP4) unggah evidence staging serta aturan wajib/opsional.</p>
                </div>
                <div class="flex items-center gap-2.5 flex-wrap w-full sm:w-auto">
                    <button type="button" @click="importModalOpen = true"
                            class="flex items-center justify-center gap-2 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold px-3.5 py-2.5 rounded-xl shadow-[0_4px_12px_rgba(5,158,61,0.25)] transition-all flex-1 sm:flex-none">
                        <i class="ph-bold ph-microsoft-excel-logo text-base"></i>
                        Template &amp; Import Excel
                    </button>
                    <button type="button" @click="resetModalOpen = true"
                            class="flex items-center justify-center gap-2 bg-gray-100 hover:bg-gray-200 text-gray-700 text-xs font-bold px-3.5 py-2.5 rounded-xl border border-gray-200 transition-all flex-1 sm:flex-none">
                        <i class="ph-bold ph-arrow-counter-clockwise text-base text-gray-500"></i>
                        Reset Standar Default
                    </button>
                    <button type="button" @click="createModalOpen = true"
                            class="flex items-center justify-center gap-2 bg-spv-blue hover:bg-blue-800 text-white text-xs font-bold px-4 py-2.5 rounded-xl shadow-[0_4px_12px_rgba(40,84,145,0.25)] hover:-translate-y-0.5 transition-all flex-1 sm:flex-none">
                        <i class="ph-bold ph-plus-circle text-base"></i>
                        Tambah Titik SOP
                    </button>
                </div>
            </div>
        </div>

        <!-- Navigation Tabs -->
        @include('settings.tabs', ['active' => 'sop'])

        <!-- Metric Stat Cards (Clickable Filter) -->
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 mb-5">
            <x-stat-card
                label="Total Titik SOP"
                :value="$totalPoints"
                suffix="Titik"
                icon="ph-fill ph-list-numbers"
                theme="emerald"
                :href="route('settings.sop.index', array_filter(['search' => request('search')], fn ($v) => $v !== null && $v !== ''))"
                :active="empty($showingTrashed) && !request()->filled('wajib') && !request()->filled('tipe_item')" />

            <x-stat-card
                label="Titik Wajib"
                :value="$totalWajib"
                suffix="Titik"
                icon="ph-fill ph-check-circle"
                theme="blue"
                :href="route('settings.sop.index', array_filter(['wajib' => '1', 'search' => request('search')], fn ($v) => $v !== null && $v !== ''))"
                :active="empty($showingTrashed) && request('wajib') === '1'" />

            <x-stat-card
                label="Titik Opsional"
                :value="$totalOpsional"
                suffix="Titik"
                icon="ph-fill ph-minus-circle"
                theme="amber"
                :href="route('settings.sop.index', array_filter(['wajib' => '0', 'search' => request('search')], fn ($v) => $v !== null && $v !== ''))"
                :active="empty($showingTrashed) && request('wajib') === '0'" />

            <x-stat-card
                label="Format Media"
                :value="$totalFoto . ' JPG / ' . $totalVideo . ' MP4'"
                icon="ph-fill ph-file-video"
                theme="purple"
                :href="route('settings.sop.index', array_filter(['tipe_item' => 'video', 'search' => request('search')], fn ($v) => $v !== null && $v !== ''))"
                :active="empty($showingTrashed) && request('tipe_item') === 'video'" />
        </div>

        <!-- Main SOP Table Card -->
        <div class="bg-white rounded-2xl shadow-[0_1px_6px_rgba(40,84,145,0.05)] border border-gray-100 overflow-hidden">

            <!-- Toolbar & Filter -->
            <form method="GET" action="{{ route('settings.sop.index') }}" class="p-4 sm:p-5 flex flex-col md:flex-row md:items-center justify-between gap-4" style="border-bottom: 1px solid #f0f4f9;">
                <div class="relative w-full md:w-80">
                    <i class="ph-bold ph-magnifying-glass absolute left-3 top-1/2 -translate-y-1/2 text-gray-400"></i>
                    <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari nama titik atau instruksi deskripsi..."
                           class="w-full pl-9 pr-4 py-2 bg-gray-50 border border-gray-200 rounded-xl text-xs focus:ring-2 focus:ring-spv-blue focus:border-spv-blue outline-none transition-all">
                </div>

                <div class="flex items-center gap-2 overflow-x-auto pb-1 md:pb-0">
                    <!-- Jenis Pengiriman Filter -->
                    <select name="jenis_pengiriman" onchange="this.form.submit()"
                            class="px-3 py-1.5 bg-gray-50 border border-gray-200 rounded-xl text-xs font-semibold text-gray-700 outline-none">
                        <option value="">Semua Target (Export/Lokal)</option>
                        <option value="both" {{ request('jenis_pengiriman') === 'both' ? 'selected' : '' }}>Export & Lokal</option>
                        <option value="export" {{ request('jenis_pengiriman') === 'export' ? 'selected' : '' }}>Khusus Export</option>
                        <option value="lokal" {{ request('jenis_pengiriman') === 'lokal' ? 'selected' : '' }}>Khusus Lokal</option>
                    </select>

                    <!-- Tipe Item Filter -->
                    <select name="tipe_item" onchange="this.form.submit()"
                            class="px-3 py-1.5 bg-gray-50 border border-gray-200 rounded-xl text-xs font-semibold text-gray-700 outline-none">
                        <option value="">Semua Tipe Media</option>
                        <option value="foto" {{ request('tipe_item') === 'foto' ? 'selected' : '' }}>Foto (JPG)</option>
                        <option value="video" {{ request('tipe_item') === 'video' ? 'selected' : '' }}>Video (MP4)</option>
                    </select>

                    <!-- Wajib Filter -->
                    <select name="wajib" onchange="this.form.submit()"
                            class="px-3 py-1.5 bg-gray-50 border border-gray-200 rounded-xl text-xs font-semibold text-gray-700 outline-none">
                        <option value="">Semua Status Wajib</option>
                        <option value="1" {{ request('wajib') === '1' ? 'selected' : '' }}>Wajib Saja</option>
                        <option value="0" {{ request('wajib') === '0' ? 'selected' : '' }}>Opsional Saja</option>
                    </select>

                    <a href="{{ route('settings.sop.index', ['trashed' => empty($showingTrashed) ? 1 : 0]) }}"
                       class="px-3 py-1.5 rounded-xl text-xs font-bold border transition-all whitespace-nowrap {{ !empty($showingTrashed) ? 'bg-slate-700 text-white border-slate-700' : 'bg-white text-slate-600 border-gray-200 hover:bg-gray-50' }}">
                        Arsip ({{ $totalTerhapus ?? 0 }})
                    </a>

                    @if(request()->anyFilled(['search', 'jenis_pengiriman', 'tipe_item', 'wajib', 'trashed']))
                        <a href="{{ route('settings.sop.index') }}" class="p-2 text-rose-500 hover:text-rose-700 text-xs font-bold" title="Reset Filter">
                            <i class="ph-bold ph-x-circle text-lg"></i>
                        </a>
                    @endif
                </div>
            </form>

            <!-- Table of SOP Points -->
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs text-gray-600">
                    <thead class="bg-gray-50 text-[11px] font-bold uppercase tracking-wider text-gray-400" style="border-bottom: 1px solid #f0f4f9;">
                        <tr>
                            <th scope="col" class="py-2.5 px-3 text-center w-16">Urutan</th>
                            <th scope="col" class="py-2.5 px-3.5">Nama Titik & Petunjuk Petugas</th>
                            <th scope="col" class="py-2.5 px-3">Tipe Media</th>
                            <th scope="col" class="py-2.5 px-3">Target Kargo</th>
                            <th scope="col" class="py-2.5 px-2.5 text-center">Status Kewajiban</th>
                            <th scope="col" class="py-2.5 px-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse($points as $point)
                            <tr class="hover:bg-blue-50/20 transition-colors">
                                <!-- Urutan with Reorder Buttons -->
                                <td class="py-2.5 px-3 text-center whitespace-nowrap">
                                    <div class="flex items-center justify-center gap-1">
                                        <div class="flex flex-col gap-0.5">
                                            <form action="{{ route('settings.sop.move', $point) }}" method="POST">
                                                @csrf
                                                @method('PATCH')
                                                <input type="hidden" name="direction" value="up">
                                                <button type="submit" class="text-gray-300 hover:text-spv-blue p-0.5 transition-colors" title="Naikkan Urutan">
                                                    <i class="ph-bold ph-caret-up text-xs"></i>
                                                </button>
                                            </form>
                                            <form action="{{ route('settings.sop.move', $point) }}" method="POST">
                                                @csrf
                                                @method('PATCH')
                                                <input type="hidden" name="direction" value="down">
                                                <button type="submit" class="text-gray-300 hover:text-spv-blue p-0.5 transition-colors" title="Turunkan Urutan">
                                                    <i class="ph-bold ph-caret-down text-xs"></i>
                                                </button>
                                            </form>
                                        </div>
                                        <span class="w-6 h-6 rounded-md bg-gray-100 text-gray-800 font-extrabold text-[11px] flex items-center justify-center shadow-xs">
                                            #{{ $point->urutan }}
                                        </span>
                                    </div>
                                </td>

                                <!-- Nama Titik & Deskripsi -->
                                <td class="py-2.5 px-3.5">
                                    <p class="font-bold text-gray-900 leading-snug">{{ $point->nama_titik }}</p>
                                    @if($point->deskripsi)
                                        <p class="text-[10px] text-gray-500 mt-0.5 line-clamp-2 leading-tight">{{ $point->deskripsi }}</p>
                                    @else
                                        <p class="text-[10px] text-gray-400 italic mt-0.5 leading-tight">Tidak ada deskripsi tambahan</p>
                                    @endif
                                </td>

                                <!-- Tipe Media -->
                                <td class="py-2.5 px-3 whitespace-nowrap">
                                    @if($point->tipe_item === 'foto')
                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-blue-50 text-spv-blue border border-blue-200">
                                            <i class="ph-bold ph-image text-xs"></i>
                                            Foto (JPG)
                                        </span>
                                    @elseif($point->tipe_item === 'video')
                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-purple-50 text-purple-700 border border-purple-200">
                                            <i class="ph-bold ph-video-camera text-xs"></i>
                                            Video (MP4)
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-gray-100 text-gray-700 border border-gray-200">
                                            <i class="ph-bold ph-file-text text-xs"></i>
                                            Foto (JPG)
                                        </span>
                                    @endif
                                </td>

                                <!-- Target Kargo -->
                                <td class="py-2.5 px-3 whitespace-nowrap">
                                    <span class="text-[10px] font-semibold text-gray-600 uppercase">
                                        {{ $point->jenis_pengiriman === 'both' ? 'Export & Lokal' : ucfirst($point->jenis_pengiriman) }}
                                    </span>
                                </td>

                                <!-- Status Wajib (Quick Toggle) -->
                                <td class="py-2.5 px-2.5 text-center whitespace-nowrap">
                                    <form action="{{ route('settings.sop.toggle', $point) }}" method="POST" class="inline-block">
                                        @csrf
                                        @method('PATCH')
                                        <input type="hidden" name="field" value="wajib">
                                        <button type="submit"
                                                class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[10px] font-bold border transition-all {{ $point->wajib ? 'bg-emerald-50 text-emerald-700 border-emerald-200 hover:bg-emerald-100' : 'bg-gray-100 text-gray-500 border-gray-200 hover:bg-gray-200' }}"
                                                title="Klik untuk ubah status wajib/opsional">
                                            <i class="ph-bold {{ $point->wajib ? 'ph-check' : 'ph-minus' }} text-xs"></i>
                                            {{ $point->wajib ? 'Wajib' : 'Opsional' }}
                                        </button>
                                    </form>
                                </td>

                                <!-- Aksi -->
                                <td class="py-2.5 px-3 text-right whitespace-nowrap">
                                    @if(!empty($showingTrashed))
                                        <form action="{{ route('settings.sop.restore', $point->id) }}" method="POST" class="inline">
                                            @csrf
                                            <button type="submit" class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-emerald-50 text-emerald-700 border border-emerald-200 hover:bg-emerald-100 text-[11px] font-bold">
                                                <i class="ph-bold ph-arrow-counter-clockwise"></i> Pulihkan
                                            </button>
                                        </form>
                                    @else
                                        <div class="flex items-center justify-end gap-1">
                                            <button type="button"
                                                    @click="openEdit({{ json_encode($point) }}, '{{ route('settings.sop.update', $point) }}')"
                                                    class="p-1.5 rounded-lg text-gray-500 hover:text-spv-blue hover:bg-blue-50 transition-all"
                                                    title="Edit Titik SOP">
                                                <i class="ph-bold ph-pencil-simple text-sm"></i>
                                            </button>

                                            <button type="button"
                                                    @click="openDelete('{{ $point->id }}', '{{ $point->urutan }}', '{{ addslashes($point->nama_titik) }}', {{ $point->evidence_items_count ?? 0 }}, '{{ route('settings.sop.destroy', $point) }}')"
                                                    class="p-1.5 rounded-lg text-gray-500 hover:text-rose-600 hover:bg-rose-50 transition-all"
                                                    title="Arsipkan Titik SOP (Soft Delete)">
                                                <i class="ph-bold ph-trash text-sm"></i>
                                            </button>
                                        </div>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="py-12 text-center text-gray-400">
                                    <div class="flex flex-col items-center justify-center">
                                        <div class="w-12 h-12 rounded-2xl bg-gray-100 text-gray-400 flex items-center justify-center mb-3">
                                            <i class="ph-bold ph-list-dashes text-2xl"></i>
                                        </div>
                                        <p class="text-xs font-semibold text-gray-600">Tidak ada titik SOP yang sesuai kriteria.</p>
                                        <p class="text-[11px] text-gray-400 mt-1">Coba sesuaikan filter atau tambahkan titik SOP baru.</p>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- MODAL: Tambah Titik SOP Baru -->
        <template x-teleport="body">
            <div x-cloak x-show="createModalOpen"
                 x-transition:enter="ease-out duration-200"
                 x-transition:enter-start="opacity-0"
                 x-transition:enter-end="opacity-100"
                 x-transition:leave="ease-in duration-150"
                 x-transition:leave-start="opacity-100"
                 x-transition:leave-end="opacity-0"
                 class="fixed inset-0 z-[9999] bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-3 sm:p-4 md:p-6"
                 @click="createModalOpen = false"
                 role="dialog" aria-modal="true">

                <!-- Modal Card -->
                <div x-show="createModalOpen"
                     x-transition:enter="ease-out duration-200"
                     x-transition:enter-start="opacity-0 scale-95"
                     x-transition:enter-end="opacity-100 scale-100"
                     x-transition:leave="ease-in duration-150"
                     x-transition:leave-start="opacity-100 scale-100"
                     x-transition:leave-end="opacity-0 scale-95"
                     class="relative bg-white rounded-2xl sm:rounded-3xl shadow-2xl border border-gray-100 w-full max-w-xl max-h-[85vh] flex flex-col overflow-hidden"
                     @click.stop>

                    <form action="{{ route('settings.sop.store') }}" method="POST" class="flex flex-col flex-1 overflow-hidden">
                        @csrf
                        <!-- Fixed Header -->
                        <div class="px-6 py-4 border-b border-gray-100 flex items-center justify-between shrink-0 bg-white">
                            <div class="flex items-center gap-3">
                                <div class="w-10 h-10 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center font-bold shrink-0">
                                    <i class="ph-bold ph-plus-circle text-xl"></i>
                                </div>
                                <div>
                                    <h3 class="text-sm font-bold text-gray-900">Tambah Titik SOP Baru</h3>
                                    <p class="text-[11px] text-gray-500">Definisikan titik pemeriksaan baru ke database.</p>
                                </div>
                            </div>
                            <button type="button" @click="createModalOpen = false" class="text-gray-400 hover:text-gray-600 p-1.5 rounded-lg hover:bg-gray-100 transition-colors">
                                <i class="ph-bold ph-x text-lg"></i>
                            </button>
                        </div>

                        <!-- Scrollable Body -->
                        <div class="p-6 space-y-4 overflow-y-auto flex-1 overscroll-contain">
                            <div class="grid grid-cols-1 sm:grid-cols-4 gap-4">
                                <div class="sm:col-span-1">
                                    <label class="block text-xs font-bold text-gray-700 mb-1.5">Urutan <span class="text-red-500">*</span></label>
                                    <input type="number" name="urutan" value="{{ $maxUrutan + 1 }}" min="1" required
                                           class="w-full px-3.5 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-xs focus:ring-2 focus:ring-spv-blue focus:border-spv-blue outline-none transition-all">
                                </div>

                                <div class="sm:col-span-3">
                                    <label class="block text-xs font-bold text-gray-700 mb-1.5">Nama Titik SOP <span class="text-red-500">*</span></label>
                                    <input type="text" name="nama_titik" required placeholder="Misal: Foto Segel Pelayaran"
                                           class="w-full px-3.5 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-xs focus:ring-2 focus:ring-spv-blue focus:border-spv-blue outline-none transition-all">
                                </div>
                            </div>

                            <div>
                                <label class="block text-xs font-bold text-gray-700 mb-1.5">Deskripsi / Panduan Petugas</label>
                                <textarea name="deskripsi" rows="2" placeholder="Petunjuk posisi sudut foto atau ketentuan khusus bagi operator lapangan..."
                                          class="w-full px-3.5 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-xs focus:ring-2 focus:ring-spv-blue focus:border-spv-blue outline-none transition-all"></textarea>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-xs font-bold text-gray-700 mb-1.5">Tipe Media <span class="text-red-500">*</span></label>
                                    <select name="tipe_item" required
                                            class="w-full px-3.5 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-xs focus:ring-2 focus:ring-spv-blue focus:border-spv-blue outline-none transition-all">
                                        <option value="foto">Foto (JPG)</option>
                                        <option value="video">Video (MP4)</option>
                                    </select>
                                </div>

                                <div>
                                    <label class="block text-xs font-bold text-gray-700 mb-1.5">Target Kargo <span class="text-red-500">*</span></label>
                                    <select name="jenis_pengiriman" required
                                            class="w-full px-3.5 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-xs focus:ring-2 focus:ring-spv-blue focus:border-spv-blue outline-none transition-all">
                                        <option value="both">Export & Lokal (Keduanya)</option>
                                        <option value="export">Khusus Export Saja</option>
                                        <option value="lokal">Khusus Lokal Saja</option>
                                    </select>
                                </div>
                            </div>

                            <!-- Status Kewajiban Checklist -->
                            <div class="p-4 rounded-2xl bg-gray-50 border border-gray-100">
                                <p class="text-[11px] font-extrabold text-gray-600 uppercase tracking-wider mb-2">Aturan Titik SOP</p>
                                <label class="flex items-start gap-3 cursor-pointer select-none">
                                    <input type="checkbox" name="wajib" value="1" checked
                                           class="rounded text-spv-blue focus:ring-spv-blue w-4 h-4 mt-0.5 border-gray-300">
                                    <div>
                                        <span class="text-xs font-bold text-gray-800">Wajib Diisi oleh Petugas Lapangan</span>
                                        <p class="text-[11px] text-gray-500 mt-0.5">Bila dicentang, titik ini berstatus <strong class="text-emerald-600 font-semibold">Wajib</strong> diunggah sebelum pengiriman diselesaikan. Bila tidak dicentang, berstatus <strong class="text-gray-500 font-semibold">Opsional</strong>.</p>
                                    </div>
                                </label>
                            </div>
                        </div>

                        <!-- Fixed Footer -->
                        <div class="px-6 py-3.5 bg-gray-50 border-t border-gray-100 flex items-center justify-end gap-2.5 shrink-0">
                            <button type="button" @click="createModalOpen = false" class="px-4 py-2 text-xs font-bold text-gray-600 hover:text-gray-800 bg-white border border-gray-200 rounded-xl transition-all">
                                Batal
                            </button>
                            <button type="submit" class="px-5 py-2 text-xs font-bold text-white bg-spv-blue hover:bg-blue-800 rounded-xl shadow-sm transition-all flex items-center gap-1.5">
                                <i class="ph-bold ph-check text-sm"></i>
                                Simpan Titik SOP
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </template>

        <!-- MODAL: Edit Titik SOP -->
        <template x-teleport="body">
            <div x-cloak x-show="editModalOpen"
                 x-transition:enter="ease-out duration-200"
                 x-transition:enter-start="opacity-0"
                 x-transition:enter-end="opacity-100"
                 x-transition:leave="ease-in duration-150"
                 x-transition:leave-start="opacity-100"
                 x-transition:leave-end="opacity-0"
                 class="fixed inset-0 z-[9999] bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-3 sm:p-4 md:p-6"
                 @click="editModalOpen = false"
                 role="dialog" aria-modal="true">

                <!-- Modal Card -->
                <div x-show="editModalOpen"
                     x-transition:enter="ease-out duration-200"
                     x-transition:enter-start="opacity-0 scale-95"
                     x-transition:enter-end="opacity-100 scale-100"
                     x-transition:leave="ease-in duration-150"
                     x-transition:leave-start="opacity-100 scale-100"
                     x-transition:leave-end="opacity-0 scale-95"
                     class="relative bg-white rounded-2xl sm:rounded-3xl shadow-2xl border border-gray-100 w-full max-w-xl max-h-[85vh] flex flex-col overflow-hidden"
                     @click.stop>

                    <form :action="editPoint.updateUrl" method="POST" class="flex flex-col flex-1 overflow-hidden">
                        @csrf
                        @method('PUT')

                        <!-- Fixed Header -->
                        <div class="px-6 py-4 border-b border-gray-100 flex items-center justify-between shrink-0 bg-white">
                            <div class="flex items-center gap-3">
                                <div class="w-10 h-10 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center font-bold shrink-0">
                                    <i class="ph-bold ph-pencil-simple text-xl"></i>
                                </div>
                                <div>
                                    <h3 class="text-sm font-bold text-gray-900">Edit Titik SOP #<span x-text="editPoint.urutan"></span></h3>
                                    <p class="text-[11px] text-gray-500">Perbarui panduan, target kargo, atau status wajib/opsional.</p>
                                </div>
                            </div>
                            <button type="button" @click="editModalOpen = false" class="text-gray-400 hover:text-gray-600 p-1.5 rounded-lg hover:bg-gray-100 transition-colors">
                                <i class="ph-bold ph-x text-lg"></i>
                            </button>
                        </div>

                        <!-- Scrollable Body -->
                        <div class="p-6 space-y-4 overflow-y-auto flex-1 overscroll-contain">
                            <div class="grid grid-cols-1 sm:grid-cols-4 gap-4">
                                <div class="sm:col-span-1">
                                    <label class="block text-xs font-bold text-gray-700 mb-1.5">Urutan <span class="text-red-500">*</span></label>
                                    <input type="number" name="urutan" x-model="editPoint.urutan" min="1" required
                                           class="w-full px-3.5 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-xs focus:ring-2 focus:ring-spv-blue focus:border-spv-blue outline-none transition-all">
                                </div>

                                <div class="sm:col-span-3">
                                    <label class="block text-xs font-bold text-gray-700 mb-1.5">Nama Titik SOP <span class="text-red-500">*</span></label>
                                    <input type="text" name="nama_titik" x-model="editPoint.nama_titik" required
                                           class="w-full px-3.5 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-xs focus:ring-2 focus:ring-spv-blue focus:border-spv-blue outline-none transition-all">
                                </div>
                            </div>

                            <div>
                                <label class="block text-xs font-bold text-gray-700 mb-1.5">Deskripsi / Panduan Petugas</label>
                                <textarea name="deskripsi" x-model="editPoint.deskripsi" rows="2"
                                          class="w-full px-3.5 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-xs focus:ring-2 focus:ring-spv-blue focus:border-spv-blue outline-none transition-all"></textarea>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-xs font-bold text-gray-700 mb-1.5">Tipe Media <span class="text-red-500">*</span></label>
                                    <select name="tipe_item" x-model="editPoint.tipe_item" required
                                            class="w-full px-3.5 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-xs focus:ring-2 focus:ring-spv-blue focus:border-spv-blue outline-none transition-all">
                                        <option value="foto">Foto (JPG)</option>
                                        <option value="video">Video (MP4)</option>
                                    </select>
                                </div>

                                <div>
                                    <label class="block text-xs font-bold text-gray-700 mb-1.5">Target Kargo <span class="text-red-500">*</span></label>
                                    <select name="jenis_pengiriman" x-model="editPoint.jenis_pengiriman" required
                                            class="w-full px-3.5 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-xs focus:ring-2 focus:ring-spv-blue focus:border-spv-blue outline-none transition-all">
                                        <option value="both">Export & Lokal (Keduanya)</option>
                                        <option value="export">Khusus Export Saja</option>
                                        <option value="lokal">Khusus Lokal Saja</option>
                                    </select>
                                </div>
                            </div>

                            <!-- Status Kewajiban Checklist -->
                            <div class="p-4 rounded-2xl bg-gray-50 border border-gray-100">
                                <p class="text-[11px] font-extrabold text-gray-600 uppercase tracking-wider mb-2">Aturan Titik SOP</p>
                                <label class="flex items-start gap-3 cursor-pointer select-none">
                                    <input type="checkbox" name="wajib" value="1" x-model="editPoint.wajib"
                                           class="rounded text-spv-blue focus:ring-spv-blue w-4 h-4 mt-0.5 border-gray-300">
                                    <div>
                                        <span class="text-xs font-bold text-gray-800">Wajib Diisi oleh Petugas Lapangan</span>
                                        <p class="text-[11px] text-gray-500 mt-0.5">Bila dicentang, titik ini berstatus <strong class="text-emerald-600 font-semibold">Wajib</strong> diunggah sebelum pengiriman diselesaikan. Bila tidak dicentang, berstatus <strong class="text-gray-500 font-semibold">Opsional</strong>.</p>
                                    </div>
                                </label>
                            </div>
                        </div>

                        <!-- Fixed Footer -->
                        <div class="px-6 py-3.5 bg-gray-50 border-t border-gray-100 flex items-center justify-end gap-2.5 shrink-0">
                            <button type="button" @click="editModalOpen = false" class="px-4 py-2 text-xs font-bold text-gray-600 hover:text-gray-800 bg-white border border-gray-200 rounded-xl transition-all">
                                Batal
                            </button>
                            <button type="submit" class="px-5 py-2 text-xs font-bold text-white bg-spv-blue hover:bg-blue-800 rounded-xl shadow-sm transition-all flex items-center gap-1.5">
                                <i class="ph-bold ph-check text-sm"></i>
                                Perbarui Titik SOP
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </template>

        <!-- MODAL: Hapus Titik SOP -->
        <template x-teleport="body">
            <div x-cloak x-show="deleteModalOpen"
                 x-transition:enter="ease-out duration-200"
                 x-transition:enter-start="opacity-0"
                 x-transition:enter-end="opacity-100"
                 x-transition:leave="ease-in duration-150"
                 x-transition:leave-start="opacity-100"
                 x-transition:leave-end="opacity-0"
                 class="fixed inset-0 z-[9999] bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-3 sm:p-4 md:p-6"
                 @click="deleteModalOpen = false"
                 role="dialog" aria-modal="true">

                <!-- Modal Card -->
                <div x-show="deleteModalOpen"
                     x-transition:enter="ease-out duration-200"
                     x-transition:enter-start="opacity-0 scale-95"
                     x-transition:enter-end="opacity-100 scale-100"
                     x-transition:leave="ease-in duration-150"
                     x-transition:leave-start="opacity-100 scale-100"
                     x-transition:leave-end="opacity-0 scale-95"
                     class="relative bg-white rounded-2xl sm:rounded-3xl shadow-2xl border border-gray-100 w-full max-w-md max-h-[85vh] flex flex-col overflow-hidden"
                     @click.stop>
                    <form :action="deletePoint.deleteUrl" method="POST">
                        @csrf
                        @method('DELETE')
                        <div class="p-6">
                            <div class="flex items-center gap-3 mb-4">
                                <div class="w-10 h-10 rounded-xl bg-rose-50 text-rose-600 flex items-center justify-center font-bold shrink-0">
                                    <i class="ph-bold ph-warning text-xl"></i>
                                </div>
                                <div>
                                    <h3 class="text-sm font-bold text-gray-900">Konfirmasi Hapus Titik SOP</h3>
                                    <p class="text-[11px] text-gray-500">Tindakan ini permanen.</p>
                                </div>
                            </div>

                            <p class="text-xs text-gray-600 leading-relaxed">
                                Apakah Anda yakin ingin menghapus Titik SOP #<strong class="text-gray-900" x-text="deletePoint.urutan"></strong>: <span class="font-bold text-gray-900" x-text="deletePoint.nama_titik"></span> dari database?
                            </p>

                            <template x-if="deletePoint.evidence_count > 0">
                                <div class="mt-3 p-3 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 text-xs flex items-center gap-2">
                                    <i class="ph-bold ph-warning-circle text-base shrink-0"></i>
                                    <span>Peringatan: Terdapat <strong x-text="deletePoint.evidence_count"></strong> bukti foto staging yang merujuk ke titik ini. Sistem akan mencegah penghapusan jika ada relasi aktif.</span>
                                </div>
                            </template>
                        </div>

                        <div class="px-6 py-3.5 bg-gray-50 border-t border-gray-100 flex items-center justify-end gap-2.5">
                            <button type="button" @click="deleteModalOpen = false" class="px-4 py-2 text-xs font-bold text-gray-600 hover:text-gray-800 bg-white border border-gray-200 rounded-xl transition-all">
                                Batal
                            </button>
                            <button type="submit" class="px-5 py-2 text-xs font-bold text-white bg-rose-600 hover:bg-rose-700 rounded-xl shadow-sm transition-all flex items-center gap-1.5">
                                <i class="ph-bold ph-trash text-sm"></i>
                                Hapus Titik SOP
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </template>

        <!-- MODAL: Reset ke Standar 27 Titik -->
        <template x-teleport="body">
            <div x-cloak x-show="resetModalOpen"
                 x-transition:enter="ease-out duration-200"
                 x-transition:enter-start="opacity-0"
                 x-transition:enter-end="opacity-100"
                 x-transition:leave="ease-in duration-150"
                 x-transition:leave-start="opacity-100"
                 x-transition:leave-end="opacity-0"
                 class="fixed inset-0 z-[9999] bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-3 sm:p-4 md:p-6"
                 @click="resetModalOpen = false"
                 role="dialog" aria-modal="true">

                <!-- Modal Card -->
                <div x-show="resetModalOpen"
                     x-transition:enter="ease-out duration-200"
                     x-transition:enter-start="opacity-0 scale-95"
                     x-transition:enter-end="opacity-100 scale-100"
                     x-transition:leave="ease-in duration-150"
                     x-transition:leave-start="opacity-100 scale-100"
                     x-transition:leave-end="opacity-0 scale-95"
                     class="relative bg-white rounded-2xl sm:rounded-3xl shadow-2xl border border-gray-100 w-full max-w-md max-h-[85vh] flex flex-col overflow-hidden"
                     @click.stop>
                    <form action="{{ route('settings.sop.reset-defaults') }}" method="POST">
                        @csrf
                        <div class="p-6">
                            <div class="flex items-center gap-3 mb-4">
                                <div class="w-10 h-10 rounded-xl bg-blue-50 text-spv-blue flex items-center justify-center font-bold shrink-0">
                                    <i class="ph-bold ph-arrow-counter-clockwise text-xl"></i>
                                </div>
                                <div>
                                    <h3 class="text-sm font-bold text-gray-900">Reset ke 27 Titik SOP Standar</h3>
                                    <p class="text-[11px] text-gray-500">Sinkronkan ulang titik inspeksi baku sistem.</p>
                                </div>
                            </div>

                            <p class="text-xs text-gray-600 leading-relaxed">
                                Tindakan ini akan menyelaraskan urutan 1 s/d 27 titik SOP sesuai master blueprint sistem SPV-Track dengan format media Foto (JPG) dan Video Singkat (MP4).
                            </p>
                        </div>

                        <div class="px-6 py-3.5 bg-gray-50 border-t border-gray-100 flex items-center justify-end gap-2.5">
                            <button type="button" @click="resetModalOpen = false" class="px-4 py-2 text-xs font-bold text-gray-600 hover:text-gray-800 bg-white border border-gray-200 rounded-xl transition-all">
                                Batal
                            </button>
                            <button type="submit" class="px-5 py-2 text-xs font-bold text-white bg-spv-blue hover:bg-blue-800 rounded-xl shadow-sm transition-all flex items-center gap-1.5">
                                <i class="ph-bold ph-check text-sm"></i>
                                Ya, Sinkronkan Standar
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </template>

        <x-master-import-modal
            openVar="importModalOpen"
            title="Master 27 Titik SOP"
            :columns="\App\Http\Controllers\SopSettingController::excelColumns()"
            :templateUrl="route('settings.sop.template')"
            :exportUrl="route('settings.sop.export-excel')"
            :importUrl="route('settings.sop.import-excel')" />

    </div>

</x-layout>
