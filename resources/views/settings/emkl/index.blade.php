<x-layout :title="'Master Data EMKL'">
    <x-validation-errors />

    <div x-data="{
        createModalOpen: false,
        editModalOpen: false,
        deleteModalOpen: false,
        importModalOpen: false,
        editEmkl: { id: '', nama: '', status: 'aktif', catatan: '', updateUrl: '' },
        deleteEmkl: { id: '', nama: '', deleteUrl: '' },
        openEdit(item, updateUrl) {
            this.editEmkl = { id: item.id, nama: item.nama || '', status: item.status || 'aktif', catatan: item.catatan || '', updateUrl };
            this.editModalOpen = true;
        },
        openDelete(id, nama, deleteUrl) {
            this.deleteEmkl = { id, nama, deleteUrl };
            this.deleteModalOpen = true;
        }
    }">

        <div class="bg-white rounded-2xl sm:rounded-3xl p-4 sm:p-5 lg:p-6 border border-gray-100 shadow-[0_1px_6px_rgba(40,84,145,0.05)] mb-6">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div>
                    <h1 class="text-xl lg:text-2xl font-black text-gray-800 tracking-tight">Master Data EMKL / Agen Forwarding</h1>
                    <p class="text-xs text-gray-500 mt-1">Kelola daftar EMKL yang tampil pada dropdown Field App &amp; Gate Pass Carrier.</p>
                </div>
                <div class="flex items-center gap-2 flex-wrap w-full sm:w-auto">
                    <button type="button" @click="importModalOpen = true"
                            class="flex items-center justify-center gap-2 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold px-4 py-2.5 rounded-xl shadow-[0_4px_12px_rgba(5,158,61,0.25)] transition-all flex-1 sm:flex-none">
                        <i class="ph-bold ph-microsoft-excel-logo text-base"></i>
                        Template &amp; Import Excel
                    </button>
                    <button type="button" @click="createModalOpen = true"
                            class="flex items-center justify-center gap-2 bg-spv-blue hover:bg-blue-800 text-white text-xs font-bold px-4 py-2.5 rounded-xl shadow-[0_4px_12px_rgba(40,84,145,0.25)] transition-all flex-1 sm:flex-none">
                        <i class="ph-bold ph-plus-circle text-base"></i>
                        Tambah EMKL
                    </button>
                </div>
            </div>
        </div>

        @include('settings.tabs', ['active' => 'emkl'])

        <!-- Stat Cards (Clickable Filter) -->
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 mb-5">
            <x-stat-card
                label="Total EMKL"
                :value="$totalEmkls"
                icon="ph-fill ph-buildings"
                theme="blue"
                :href="route('settings.emkl.index', array_filter(['search' => request('search')]))"
                :active="!$showingTrashed && !request('status')" />

            <x-stat-card
                label="EMKL Aktif"
                :value="$totalAktif"
                icon="ph-fill ph-check-circle"
                theme="emerald"
                :href="route('settings.emkl.index', ['status' => 'aktif', 'search' => request('search')])"
                :active="!$showingTrashed && request('status') === 'aktif'" />

            <x-stat-card
                label="Nonaktif"
                :value="$totalNonaktif"
                icon="ph-fill ph-prohibit"
                theme="amber"
                :href="route('settings.emkl.index', ['status' => 'nonaktif', 'search' => request('search')])"
                :active="!$showingTrashed && request('status') === 'nonaktif'" />

            <x-stat-card
                label="Arsip"
                :value="$totalTerhapus"
                icon="ph-fill ph-archive"
                theme="slate"
                :href="route('settings.emkl.index', ['trashed' => 1, 'search' => request('search')])"
                :active="$showingTrashed" />
        </div>

        <div class="bg-white rounded-2xl shadow-[0_1px_6px_rgba(40,84,145,0.05)] border border-gray-100 overflow-hidden">
            <form method="GET" action="{{ route('settings.emkl.index') }}" class="p-4 sm:p-5 flex flex-col md:flex-row md:items-center justify-between gap-3 border-b border-gray-100">
                <div class="relative w-full md:w-80">
                    <i class="ph-bold ph-magnifying-glass absolute left-3 top-1/2 -translate-y-1/2 text-gray-400"></i>
                    <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari nama EMKL atau catatan..."
                           class="w-full pl-9 pr-4 py-2 bg-gray-50 border border-gray-200 rounded-xl text-xs focus:ring-2 focus:ring-spv-blue outline-none">
                </div>
                <div class="flex items-center gap-2 overflow-x-auto">
                    <a href="{{ route('settings.emkl.index', array_filter(['search' => request('search')])) }}"
                       class="text-[11px] font-bold px-3.5 py-2 rounded-full whitespace-nowrap {{ !$showingTrashed && !request('status') ? 'bg-spv-blue text-white' : 'text-gray-500 border border-gray-200' }}">Semua ({{ $totalEmkls }})</a>
                    <a href="{{ route('settings.emkl.index', ['status' => 'aktif', 'search' => request('search')]) }}"
                       class="text-[11px] font-bold px-3.5 py-2 rounded-full whitespace-nowrap {{ !$showingTrashed && request('status') === 'aktif' ? 'bg-emerald-600 text-white' : 'text-gray-500 border border-gray-200' }}">Aktif ({{ $totalAktif }})</a>
                    <a href="{{ route('settings.emkl.index', ['status' => 'nonaktif', 'search' => request('search')]) }}"
                       class="text-[11px] font-bold px-3.5 py-2 rounded-full whitespace-nowrap {{ !$showingTrashed && request('status') === 'nonaktif' ? 'bg-amber-500 text-white' : 'text-gray-500 border border-gray-200' }}">Nonaktif ({{ $totalNonaktif }})</a>
                    <a href="{{ route('settings.emkl.index', ['trashed' => 1, 'search' => request('search')]) }}"
                       class="text-[11px] font-bold px-3.5 py-2 rounded-full whitespace-nowrap {{ $showingTrashed ? 'bg-slate-700 text-white' : 'text-slate-600 border border-slate-200' }}">Arsip ({{ $totalTerhapus }})</a>
                </div>
            </form>

            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-xs">
                    <thead>
                        <tr class="bg-gray-50/75 border-b border-gray-100 text-[10px] font-bold text-gray-500 uppercase tracking-wider">
                            <th class="py-3 px-4 w-12 text-center">No</th>
                            <th class="py-3 px-4">Nama EMKL / Agen Forwarding</th>
                            <th class="py-3 px-4">Catatan</th>
                            <th class="py-3 px-4 text-center">Status</th>
                            <th class="py-3 px-4 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse($emkls as $idx => $emkl)
                            <tr class="hover:bg-blue-50/30 transition-colors">
                                <td class="py-3.5 px-4 text-center text-gray-400 font-mono">{{ $emkls->firstItem() + $idx }}</td>
                                <td class="py-3.5 px-4 font-bold text-gray-900">{{ $emkl->nama }}</td>
                                <td class="py-3.5 px-4 text-gray-500">{{ $emkl->catatan ?: '-' }}</td>
                                <td class="py-3.5 px-4 text-center">
                                    @if($showingTrashed)
                                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 text-slate-600 border border-slate-200">Diarsipkan</span>
                                    @else
                                        <form action="{{ route('settings.emkl.toggle-status', $emkl) }}" method="POST" class="inline">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="px-2.5 py-0.5 rounded-full text-[10px] font-bold border {{ $emkl->status === 'aktif' ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-amber-50 text-amber-700 border-amber-200' }}">
                                                {{ $emkl->status === 'aktif' ? 'Aktif' : 'Nonaktif' }}
                                            </button>
                                        </form>
                                    @endif
                                </td>
                                <td class="py-3.5 px-4 text-right whitespace-nowrap">
                                    @if($showingTrashed)
                                        <form action="{{ route('settings.emkl.restore', $emkl->id) }}" method="POST" class="inline">
                                            @csrf
                                            <button type="submit" class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-emerald-50 text-emerald-700 border border-emerald-200 text-[11px] font-bold">
                                                <i class="ph-bold ph-arrow-counter-clockwise"></i> Pulihkan
                                            </button>
                                        </form>
                                    @else
                                        <button type="button" @click='openEdit(@json($emkl), "{{ route('settings.emkl.update', $emkl) }}")' class="p-1.5 rounded-lg text-gray-500 hover:text-spv-blue hover:bg-blue-50"><i class="ph-bold ph-pencil-simple text-sm"></i></button>
                                        <button type="button" @click="openDelete('{{ $emkl->id }}', '{{ addslashes($emkl->nama) }}', '{{ route('settings.emkl.destroy', $emkl) }}')" class="p-1.5 rounded-lg text-gray-500 hover:text-rose-600 hover:bg-rose-50"><i class="ph-bold ph-trash text-sm"></i></button>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="py-12 text-center text-gray-400">Belum ada data EMKL.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($emkls->hasPages())
                <div class="px-5 py-3.5 border-t border-gray-100">{{ $emkls->links() }}</div>
            @endif
        </div>

        <x-master-import-modal
            openVar="importModalOpen"
            title="Master EMKL"
            :columns="\App\Http\Controllers\EmklController::excelColumns()"
            :templateUrl="route('settings.emkl.template')"
            :exportUrl="route('settings.emkl.export-excel')"
            :importUrl="route('settings.emkl.import-excel')" />

        <!-- Create Modal -->
        <div x-cloak x-show="createModalOpen" class="fixed inset-0 z-50 overflow-y-auto" role="dialog" aria-modal="true">
            <div class="flex items-center justify-center min-h-screen p-3">
                <div class="fixed inset-0 bg-black/60 backdrop-blur-sm" @click="createModalOpen = false"></div>
                <div class="relative bg-white rounded-3xl shadow-2xl border border-gray-100 w-full max-w-md overflow-hidden z-10">
                    <form action="{{ route('settings.emkl.store') }}" method="POST">
                        @csrf
                        <div class="px-6 py-4 bg-gray-50 border-b border-gray-100 flex items-center justify-between">
                            <h3 class="text-sm font-extrabold text-gray-800">Tambah Master EMKL</h3>
                            <button type="button" @click="createModalOpen = false" class="text-gray-400 hover:text-gray-600"><i class="ph-bold ph-x text-lg"></i></button>
                        </div>
                        <div class="p-6 space-y-3 text-xs">
                            <div><label class="font-bold text-gray-700">Nama EMKL <span class="text-red-500">*</span></label><input type="text" name="nama" required class="mt-1 w-full px-3 py-2 bg-gray-50 border border-gray-200 rounded-xl"></div>
                            <div><label class="font-bold text-gray-700">Status</label><select name="status" class="mt-1 w-full px-3 py-2 bg-gray-50 border border-gray-200 rounded-xl"><option value="aktif">Aktif</option><option value="nonaktif">Nonaktif</option></select></div>
                            <div><label class="font-bold text-gray-700">Catatan</label><input type="text" name="catatan" class="mt-1 w-full px-3 py-2 bg-gray-50 border border-gray-200 rounded-xl no-uppercase"></div>
                        </div>
                        <div class="px-6 py-4 bg-gray-50 border-t border-gray-100 flex justify-end gap-2">
                            <button type="button" @click="createModalOpen = false" class="px-4 py-2 text-xs font-bold text-gray-600 bg-white border border-gray-200 rounded-xl">Batal</button>
                            <button type="submit" class="px-5 py-2 text-xs font-bold text-white bg-spv-blue rounded-xl">Simpan EMKL</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- Edit Modal -->
        <div x-cloak x-show="editModalOpen" class="fixed inset-0 z-50 overflow-y-auto" role="dialog" aria-modal="true">
            <div class="flex items-center justify-center min-h-screen p-3">
                <div class="fixed inset-0 bg-black/60 backdrop-blur-sm" @click="editModalOpen = false"></div>
                <div class="relative bg-white rounded-3xl shadow-2xl border border-gray-100 w-full max-w-md overflow-hidden z-10">
                    <form :action="editEmkl.updateUrl" method="POST">
                        @csrf
                        @method('PUT')
                        <div class="px-6 py-4 bg-gray-50 border-b border-gray-100 flex items-center justify-between">
                            <h3 class="text-sm font-extrabold text-gray-800">Edit Master EMKL</h3>
                            <button type="button" @click="editModalOpen = false" class="text-gray-400 hover:text-gray-600"><i class="ph-bold ph-x text-lg"></i></button>
                        </div>
                        <div class="p-6 space-y-3 text-xs">
                            <div><label class="font-bold text-gray-700">Nama EMKL <span class="text-red-500">*</span></label><input type="text" name="nama" x-model="editEmkl.nama" required class="mt-1 w-full px-3 py-2 bg-gray-50 border border-gray-200 rounded-xl"></div>
                            <div><label class="font-bold text-gray-700">Status</label><select name="status" x-model="editEmkl.status" class="mt-1 w-full px-3 py-2 bg-gray-50 border border-gray-200 rounded-xl"><option value="aktif">Aktif</option><option value="nonaktif">Nonaktif</option></select></div>
                            <div><label class="font-bold text-gray-700">Catatan</label><input type="text" name="catatan" x-model="editEmkl.catatan" class="mt-1 w-full px-3 py-2 bg-gray-50 border border-gray-200 rounded-xl no-uppercase"></div>
                        </div>
                        <div class="px-6 py-4 bg-gray-50 border-t border-gray-100 flex justify-end gap-2">
                            <button type="button" @click="editModalOpen = false" class="px-4 py-2 text-xs font-bold text-gray-600 bg-white border border-gray-200 rounded-xl">Batal</button>
                            <button type="submit" class="px-5 py-2 text-xs font-bold text-white bg-spv-blue rounded-xl">Perbarui EMKL</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- Delete Modal -->
        <div x-cloak x-show="deleteModalOpen" class="fixed inset-0 z-50 overflow-y-auto" role="dialog" aria-modal="true">
            <div class="flex items-center justify-center min-h-screen p-3">
                <div class="fixed inset-0 bg-black/60 backdrop-blur-sm" @click="deleteModalOpen = false"></div>
                <div class="relative bg-white rounded-3xl shadow-2xl border border-gray-100 w-full max-w-md overflow-hidden z-10">
                    <form :action="deleteEmkl.deleteUrl" method="POST">
                        @csrf
                        @method('DELETE')
                        <div class="p-6">
                            <h3 class="text-sm font-bold text-gray-900 mb-2">Arsipkan EMKL (Soft Delete)?</h3>
                            <p class="text-xs text-gray-600">Yakin mengarsipkan <strong x-text="deleteEmkl.nama"></strong>? Catatan pengiriman lama tetap menyimpan teks nama EMKL ini.</p>
                        </div>
                        <div class="px-6 py-4 bg-gray-50 border-t border-gray-100 flex justify-end gap-2">
                            <button type="button" @click="deleteModalOpen = false" class="px-4 py-2 text-xs font-bold text-gray-600 bg-white border border-gray-200 rounded-xl">Batal</button>
                            <button type="submit" class="px-4 py-2 text-xs font-bold text-white bg-rose-600 rounded-xl">Arsipkan</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

    </div>

</x-layout>
