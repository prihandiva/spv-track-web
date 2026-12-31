<x-layout :title="'Master Data Customer'">
    <x-validation-errors />

    <div x-data="{
        createModalOpen: false,
        editModalOpen: false,
        deleteModalOpen: false,
        importModalOpen: false,
        editCustomer: { id: '', customer_no: '', sales_organization: '', description: '', name: '', name_2: '', street: '', street_2: '', street_3: '', street_4: '', street_5: '', incoterms_part_2: '', shipping_conditions: '', status: 'aktif', updateUrl: '' },
        deleteCustomer: { id: '', name: '', deleteUrl: '' },
        openEdit(item, updateUrl) {
            this.editCustomer = {
                id: item.id,
                customer_no: item.customer_no || '',
                sales_organization: item.sales_organization || '',
                description: item.description || '',
                name: item.name || '',
                name_2: item.name_2 || '',
                street: item.street || '',
                street_2: item.street_2 || '',
                street_3: item.street_3 || '',
                street_4: item.street_4 || '',
                street_5: item.street_5 || '',
                incoterms_part_2: item.incoterms_part_2 || '',
                shipping_conditions: item.shipping_conditions || '',
                status: item.status || 'aktif',
                updateUrl: updateUrl
            };
            this.editModalOpen = true;
        },
        openDelete(id, name, deleteUrl) {
            this.deleteCustomer = { id, name, deleteUrl };
            this.deleteModalOpen = true;
        }
    }">

        <!-- Header -->
        <div class="bg-white rounded-2xl sm:rounded-3xl p-4 sm:p-5 lg:p-6 border border-gray-100 shadow-[0_1px_6px_rgba(40,84,145,0.05)] mb-6">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div>
                    <div class="flex items-center gap-2 mb-1">
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-blue-100 text-spv-blue">
                            Master Tujuan Pengiriman
                        </span>
                        <span class="text-xs text-gray-400">&bull;</span>
                        <span class="text-xs text-emerald-600 font-semibold">{{ $uniqueNamesCount }} Name Unik di Dropdown</span>
                    </div>
                    <h1 class="text-xl lg:text-2xl font-black text-gray-800 tracking-tight">Master Data Customer</h1>
                    <p class="text-xs text-gray-500 mt-1">Kelola daftar Customer SAP untuk dropdown tujuan pengiriman Field App (disimpan sebagai teks di tabel shipment).</p>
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
                        Tambah Customer
                    </button>
                </div>
            </div>
        </div>

        @include('settings.tabs', ['active' => 'customers'])

        <!-- Stat Cards (Clickable Filter) -->
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 mb-5">
            <x-stat-card
                label="Total Baris SAP"
                :value="$totalCustomers"
                icon="ph-fill ph-users-three"
                theme="blue"
                :href="route('settings.customers.index', array_filter(['search' => request('search'), 'sales_organization' => request('sales_organization')]))"
                :active="!$showingTrashed && !request('status')" />

            <x-stat-card
                label="Customer Aktif"
                :value="$totalAktif"
                icon="ph-fill ph-check-circle"
                theme="emerald"
                :href="route('settings.customers.index', array_filter(['status' => 'aktif', 'search' => request('search'), 'sales_organization' => request('sales_organization')]))"
                :active="!$showingTrashed && request('status') === 'aktif'" />

            <x-stat-card
                label="Nonaktif"
                :value="$totalNonaktif"
                icon="ph-fill ph-prohibit"
                theme="amber"
                :href="route('settings.customers.index', array_filter(['status' => 'nonaktif', 'search' => request('search'), 'sales_organization' => request('sales_organization')]))"
                :active="!$showingTrashed && request('status') === 'nonaktif'" />

            <x-stat-card
                label="Arsip (Soft Delete)"
                :value="$totalTerhapus"
                icon="ph-fill ph-archive"
                theme="slate"
                :href="route('settings.customers.index', ['trashed' => 1, 'search' => request('search')])"
                :active="$showingTrashed" />
        </div>

        <!-- Table Card -->
        <div class="bg-white rounded-2xl shadow-[0_1px_6px_rgba(40,84,145,0.05)] border border-gray-100 overflow-hidden">
            <form method="GET" action="{{ route('settings.customers.index') }}" class="p-4 sm:p-5 flex flex-col lg:flex-row lg:items-center justify-between gap-3 border-b border-gray-100">
                <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2.5 flex-1">
                    <div class="relative w-full sm:w-80">
                        <i class="ph-bold ph-magnifying-glass absolute left-3 top-1/2 -translate-y-1/2 text-gray-400"></i>
                        <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari Name, Customer No, Street, atau Incoterms..."
                               class="w-full pl-9 pr-4 py-2 bg-gray-50 border border-gray-200 rounded-xl text-xs focus:ring-2 focus:ring-spv-blue outline-none">
                    </div>
                    @if($salesOrgs->isNotEmpty())
                        <select name="sales_organization" onchange="this.form.submit()" class="px-3 py-2 bg-gray-50 border border-gray-200 rounded-xl text-xs font-semibold text-gray-700">
                            <option value="">Semua Sales Org</option>
                            @foreach($salesOrgs as $so)
                                <option value="{{ $so }}" {{ request('sales_organization') === $so ? 'selected' : '' }}>{{ $so }}</option>
                            @endforeach
                        </select>
                    @endif
                </div>

                <div class="flex items-center gap-2 overflow-x-auto pb-1 lg:pb-0">
                    <a href="{{ route('settings.customers.index', array_filter(['search' => request('search'), 'sales_organization' => request('sales_organization')])) }}"
                       class="text-[11px] font-bold px-3.5 py-2 rounded-full whitespace-nowrap {{ !$showingTrashed && !request('status') ? 'bg-spv-blue text-white shadow-sm' : 'text-gray-500 border border-gray-200 hover:bg-gray-50' }}">
                        Semua ({{ $totalCustomers }})
                    </a>
                    <a href="{{ route('settings.customers.index', array_filter(['status' => 'aktif', 'search' => request('search'), 'sales_organization' => request('sales_organization')])) }}"
                       class="text-[11px] font-bold px-3.5 py-2 rounded-full whitespace-nowrap {{ !$showingTrashed && request('status') === 'aktif' ? 'bg-emerald-600 text-white shadow-sm' : 'text-gray-500 border border-gray-200 hover:bg-gray-50' }}">
                        Aktif ({{ $totalAktif }})
                    </a>
                    <a href="{{ route('settings.customers.index', array_filter(['status' => 'nonaktif', 'search' => request('search'), 'sales_organization' => request('sales_organization')])) }}"
                       class="text-[11px] font-bold px-3.5 py-2 rounded-full whitespace-nowrap {{ !$showingTrashed && request('status') === 'nonaktif' ? 'bg-amber-500 text-white shadow-sm' : 'text-gray-500 border border-gray-200 hover:bg-gray-50' }}">
                        Nonaktif ({{ $totalNonaktif }})
                    </a>
                    <a href="{{ route('settings.customers.index', ['trashed' => 1, 'search' => request('search')]) }}"
                       class="text-[11px] font-bold px-3.5 py-2 rounded-full whitespace-nowrap {{ $showingTrashed ? 'bg-slate-700 text-white shadow-sm' : 'text-slate-600 border border-slate-200 hover:bg-slate-50' }}">
                        Arsip ({{ $totalTerhapus }})
                    </a>
                </div>
            </form>

            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-xs" style="min-width: 980px;">
                    <thead>
                        <tr class="bg-gray-50/75 border-b border-gray-100 text-[10px] font-bold text-gray-500 uppercase tracking-wider">
                            <th class="py-3 px-4">Customer No / Sales Org</th>
                            <th class="py-3 px-3">Name &amp; Name 2</th>
                            <th class="py-3 px-3">Description</th>
                            <th class="py-3 px-3">Alamat (Street 1-5)</th>
                            <th class="py-3 px-3">Incoterms / Cond</th>
                            <th class="py-3 px-3 text-center">Status</th>
                            <th class="py-3 px-4 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse($customers as $c)
                            <tr class="hover:bg-blue-50/30 transition-colors">
                                <td class="py-3 px-4 whitespace-nowrap font-mono">
                                    <p class="font-bold text-spv-blue">{{ $c->customer_no ?: '-' }}</p>
                                    <p class="text-[10px] text-gray-400">Org: {{ $c->sales_organization ?: '-' }}</p>
                                </td>
                                <td class="py-3 px-3 max-w-xs">
                                    <p class="font-bold text-gray-900">{{ $c->name }}</p>
                                    @if($c->name_2)
                                        <p class="text-[11px] text-gray-500">{{ $c->name_2 }}</p>
                                    @endif
                                </td>
                                <td class="py-3 px-3 whitespace-nowrap">
                                    @if($c->description)
                                        <span class="px-2 py-0.5 rounded bg-slate-100 text-slate-700 font-semibold text-[11px]">{{ $c->description }}</span>
                                    @else
                                        <span class="text-gray-400">—</span>
                                    @endif
                                </td>
                                <td class="py-3 px-3 max-w-sm text-[11px] text-gray-600">
                                    {{ $c->full_address ?: '-' }}
                                </td>
                                <td class="py-3 px-3 whitespace-nowrap">
                                    <p class="font-semibold text-gray-800">{{ $c->incoterms_part_2 ?: '-' }}</p>
                                    <p class="text-[10px] text-gray-400">Cond: {{ $c->shipping_conditions ?: '-' }}</p>
                                </td>
                                <td class="py-3 px-3 text-center whitespace-nowrap">
                                    @if($showingTrashed)
                                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 text-slate-600 border border-slate-200">Diarsipkan</span>
                                    @else
                                        <form action="{{ route('settings.customers.toggle-status', $c) }}" method="POST" class="inline">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit"
                                                    class="px-2.5 py-0.5 rounded-full text-[10px] font-bold border transition-all {{ $c->status === 'aktif' ? 'bg-emerald-50 text-emerald-700 border-emerald-200 hover:bg-emerald-100' : 'bg-amber-50 text-amber-700 border-amber-200 hover:bg-amber-100' }}">
                                                {{ $c->status === 'aktif' ? 'Aktif' : 'Nonaktif' }}
                                            </button>
                                        </form>
                                    @endif
                                </td>
                                <td class="py-3 px-4 text-right whitespace-nowrap">
                                    @if($showingTrashed)
                                        <form action="{{ route('settings.customers.restore', $c->id) }}" method="POST" class="inline">
                                            @csrf
                                            <button type="submit" class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-emerald-50 text-emerald-700 border border-emerald-200 hover:bg-emerald-100 text-[11px] font-bold">
                                                <i class="ph-bold ph-arrow-counter-clockwise"></i>
                                                Pulihkan
                                            </button>
                                        </form>
                                    @else
                                        <div class="flex items-center justify-end gap-1">
                                            <button type="button"
                                                    @click='openEdit(@json($c), "{{ route('settings.customers.update', $c) }}")'
                                                    class="p-1.5 rounded-lg text-gray-500 hover:text-spv-blue hover:bg-blue-50 transition-all" title="Edit Customer">
                                                <i class="ph-bold ph-pencil-simple text-sm"></i>
                                            </button>
                                            <button type="button"
                                                    @click="openDelete('{{ $c->id }}', '{{ addslashes($c->name) }}', '{{ route('settings.customers.destroy', $c) }}')"
                                                    class="p-1.5 rounded-lg text-gray-500 hover:text-rose-600 hover:bg-rose-50 transition-all" title="Arsipkan (Soft Delete)">
                                                <i class="ph-bold ph-trash text-sm"></i>
                                            </button>
                                        </div>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="py-12 text-center text-gray-400">
                                    {{ $showingTrashed ? 'Tidak ada data Customer di arsip.' : 'Belum ada data Customer. Silakan klik "Template & Import Excel" untuk mengimpor dari SAP Excel/CSV.' }}
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($customers->hasPages())
                <div class="px-5 py-3.5 border-t border-gray-100 bg-gray-50/40">
                    {{ $customers->links() }}
                </div>
            @endif
        </div>

        <!-- Modal Import Excel -->
        <x-master-import-modal
            openVar="importModalOpen"
            title="Master Customer"
            :columns="\App\Http\Controllers\CustomerController::excelColumns()"
            :templateUrl="route('settings.customers.template')"
            :exportUrl="route('settings.customers.export-excel')"
            :importUrl="route('settings.customers.import-excel')"
            notes="Anda dapat langsung mengunggah file export CSV/XLSX dari SAP (12 kolom) maupun Template Excel (13 kolom). Dropdown operator akan menampilkan <strong>Name</strong> unik saja.">
            <label class="flex items-start gap-2 cursor-pointer select-none">
                <input type="checkbox" name="auto_deactivate_obsolete" value="1" checked class="mt-0.5 rounded border-gray-300 text-amber-600 focus:ring-amber-500">
                <span class="text-[11px] text-gray-700">
                    <strong>Nonaktifkan otomatis kode usang:</strong> Baris dengan awalan <code class="px-1 bg-gray-200 rounded">#</code> atau keterangan <code class="px-1 bg-gray-200 rounded">DO NOT USE</code> otomatis diset <em>nonaktif</em> agar tidak membingungkan operator.
                </span>
            </label>
        </x-master-import-modal>

        <!-- Modal Create -->
        <div x-cloak x-show="createModalOpen" class="fixed inset-0 z-50 overflow-y-auto" role="dialog" aria-modal="true">
            <div class="flex items-center justify-center min-h-screen p-3">
                <div class="fixed inset-0 bg-black/60 backdrop-blur-sm" @click="createModalOpen = false"></div>
                <div class="relative bg-white rounded-3xl shadow-2xl border border-gray-100 w-full max-w-2xl overflow-hidden z-10">
                    <form action="{{ route('settings.customers.store') }}" method="POST">
                        @csrf
                        <div class="px-6 py-4 bg-gray-50 border-b border-gray-100 flex items-center justify-between">
                            <h3 class="text-sm font-extrabold text-gray-800">Tambah Master Customer</h3>
                            <button type="button" @click="createModalOpen = false" class="text-gray-400 hover:text-gray-600"><i class="ph-bold ph-x text-lg"></i></button>
                        </div>
                        <div class="p-6 grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs max-h-[70vh] overflow-y-auto">
                            <div><label class="font-bold text-gray-700">Customer No</label><input type="text" name="customer_no" class="mt-1 w-full px-3 py-2 bg-gray-50 border border-gray-200 rounded-xl no-uppercase"></div>
                            <div><label class="font-bold text-gray-700">Sales Organization</label><input type="text" name="sales_organization" placeholder="0810 / 0815 / 0820" class="mt-1 w-full px-3 py-2 bg-gray-50 border border-gray-200 rounded-xl no-uppercase"></div>
                            <div><label class="font-bold text-gray-700">Description</label><input type="text" name="description" placeholder="TX / NW / By Products" class="mt-1 w-full px-3 py-2 bg-gray-50 border border-gray-200 rounded-xl no-uppercase"></div>
                            <div><label class="font-bold text-gray-700">Status</label><select name="status" class="mt-1 w-full px-3 py-2 bg-gray-50 border border-gray-200 rounded-xl"><option value="aktif">Aktif</option><option value="nonaktif">Nonaktif</option></select></div>
                            <div class="sm:col-span-2"><label class="font-bold text-gray-700">Name <span class="text-red-500">*</span></label><input type="text" name="name" required class="mt-1 w-full px-3 py-2 bg-gray-50 border border-gray-200 rounded-xl no-uppercase"></div>
                            <div class="sm:col-span-2"><label class="font-bold text-gray-700">Name 2</label><input type="text" name="name_2" class="mt-1 w-full px-3 py-2 bg-gray-50 border border-gray-200 rounded-xl no-uppercase"></div>
                            <div><label class="font-bold text-gray-700">Street</label><input type="text" name="street" class="mt-1 w-full px-3 py-2 bg-gray-50 border border-gray-200 rounded-xl no-uppercase"></div>
                            <div><label class="font-bold text-gray-700">Street 2</label><input type="text" name="street_2" class="mt-1 w-full px-3 py-2 bg-gray-50 border border-gray-200 rounded-xl no-uppercase"></div>
                            <div><label class="font-bold text-gray-700">Street 3</label><input type="text" name="street_3" class="mt-1 w-full px-3 py-2 bg-gray-50 border border-gray-200 rounded-xl no-uppercase"></div>
                            <div><label class="font-bold text-gray-700">Street 4</label><input type="text" name="street_4" class="mt-1 w-full px-3 py-2 bg-gray-50 border border-gray-200 rounded-xl no-uppercase"></div>
                            <div><label class="font-bold text-gray-700">Street 5</label><input type="text" name="street_5" class="mt-1 w-full px-3 py-2 bg-gray-50 border border-gray-200 rounded-xl no-uppercase"></div>
                            <div><label class="font-bold text-gray-700">Incoterms (Part 2)</label><input type="text" name="incoterms_part_2" class="mt-1 w-full px-3 py-2 bg-gray-50 border border-gray-200 rounded-xl no-uppercase"></div>
                            <div><label class="font-bold text-gray-700">Shipping Conditions</label><input type="text" name="shipping_conditions" class="mt-1 w-full px-3 py-2 bg-gray-50 border border-gray-200 rounded-xl no-uppercase"></div>
                        </div>
                        <div class="px-6 py-4 bg-gray-50 border-t border-gray-100 flex justify-end gap-2">
                            <button type="button" @click="createModalOpen = false" class="px-4 py-2 text-xs font-bold text-gray-600 bg-white border border-gray-200 rounded-xl">Batal</button>
                            <button type="submit" class="px-5 py-2 text-xs font-bold text-white bg-spv-blue hover:bg-blue-800 rounded-xl">Simpan Customer</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- Modal Edit -->
        <div x-cloak x-show="editModalOpen" class="fixed inset-0 z-50 overflow-y-auto" role="dialog" aria-modal="true">
            <div class="flex items-center justify-center min-h-screen p-3">
                <div class="fixed inset-0 bg-black/60 backdrop-blur-sm" @click="editModalOpen = false"></div>
                <div class="relative bg-white rounded-3xl shadow-2xl border border-gray-100 w-full max-w-2xl overflow-hidden z-10">
                    <form :action="editCustomer.updateUrl" method="POST">
                        @csrf
                        @method('PUT')
                        <div class="px-6 py-4 bg-gray-50 border-b border-gray-100 flex items-center justify-between">
                            <h3 class="text-sm font-extrabold text-gray-800">Edit Master Customer</h3>
                            <button type="button" @click="editModalOpen = false" class="text-gray-400 hover:text-gray-600"><i class="ph-bold ph-x text-lg"></i></button>
                        </div>
                        <div class="p-6 grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs max-h-[70vh] overflow-y-auto">
                            <div><label class="font-bold text-gray-700">Customer No</label><input type="text" name="customer_no" x-model="editCustomer.customer_no" class="mt-1 w-full px-3 py-2 bg-gray-50 border border-gray-200 rounded-xl no-uppercase"></div>
                            <div><label class="font-bold text-gray-700">Sales Organization</label><input type="text" name="sales_organization" x-model="editCustomer.sales_organization" class="mt-1 w-full px-3 py-2 bg-gray-50 border border-gray-200 rounded-xl no-uppercase"></div>
                            <div><label class="font-bold text-gray-700">Description</label><input type="text" name="description" x-model="editCustomer.description" class="mt-1 w-full px-3 py-2 bg-gray-50 border border-gray-200 rounded-xl no-uppercase"></div>
                            <div><label class="font-bold text-gray-700">Status</label><select name="status" x-model="editCustomer.status" class="mt-1 w-full px-3 py-2 bg-gray-50 border border-gray-200 rounded-xl"><option value="aktif">Aktif</option><option value="nonaktif">Nonaktif</option></select></div>
                            <div class="sm:col-span-2"><label class="font-bold text-gray-700">Name <span class="text-red-500">*</span></label><input type="text" name="name" x-model="editCustomer.name" required class="mt-1 w-full px-3 py-2 bg-gray-50 border border-gray-200 rounded-xl no-uppercase"></div>
                            <div class="sm:col-span-2"><label class="font-bold text-gray-700">Name 2</label><input type="text" name="name_2" x-model="editCustomer.name_2" class="mt-1 w-full px-3 py-2 bg-gray-50 border border-gray-200 rounded-xl no-uppercase"></div>
                            <div><label class="font-bold text-gray-700">Street</label><input type="text" name="street" x-model="editCustomer.street" class="mt-1 w-full px-3 py-2 bg-gray-50 border border-gray-200 rounded-xl no-uppercase"></div>
                            <div><label class="font-bold text-gray-700">Street 2</label><input type="text" name="street_2" x-model="editCustomer.street_2" class="mt-1 w-full px-3 py-2 bg-gray-50 border border-gray-200 rounded-xl no-uppercase"></div>
                            <div><label class="font-bold text-gray-700">Street 3</label><input type="text" name="street_3" x-model="editCustomer.street_3" class="mt-1 w-full px-3 py-2 bg-gray-50 border border-gray-200 rounded-xl no-uppercase"></div>
                            <div><label class="font-bold text-gray-700">Street 4</label><input type="text" name="street_4" x-model="editCustomer.street_4" class="mt-1 w-full px-3 py-2 bg-gray-50 border border-gray-200 rounded-xl no-uppercase"></div>
                            <div><label class="font-bold text-gray-700">Street 5</label><input type="text" name="street_5" x-model="editCustomer.street_5" class="mt-1 w-full px-3 py-2 bg-gray-50 border border-gray-200 rounded-xl no-uppercase"></div>
                            <div><label class="font-bold text-gray-700">Incoterms (Part 2)</label><input type="text" name="incoterms_part_2" x-model="editCustomer.incoterms_part_2" class="mt-1 w-full px-3 py-2 bg-gray-50 border border-gray-200 rounded-xl no-uppercase"></div>
                            <div><label class="font-bold text-gray-700">Shipping Conditions</label><input type="text" name="shipping_conditions" x-model="editCustomer.shipping_conditions" class="mt-1 w-full px-3 py-2 bg-gray-50 border border-gray-200 rounded-xl no-uppercase"></div>
                        </div>
                        <div class="px-6 py-4 bg-gray-50 border-t border-gray-100 flex justify-end gap-2">
                            <button type="button" @click="editModalOpen = false" class="px-4 py-2 text-xs font-bold text-gray-600 bg-white border border-gray-200 rounded-xl">Batal</button>
                            <button type="submit" class="px-5 py-2 text-xs font-bold text-white bg-spv-blue hover:bg-blue-800 rounded-xl">Perbarui Customer</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- Modal Soft Delete -->
        <div x-cloak x-show="deleteModalOpen" class="fixed inset-0 z-50 overflow-y-auto" role="dialog" aria-modal="true">
            <div class="flex items-center justify-center min-h-screen p-3">
                <div class="fixed inset-0 bg-black/60 backdrop-blur-sm" @click="deleteModalOpen = false"></div>
                <div class="relative bg-white rounded-3xl shadow-2xl border border-gray-100 w-full max-w-md overflow-hidden z-10">
                    <form :action="deleteCustomer.deleteUrl" method="POST">
                        @csrf
                        @method('DELETE')
                        <div class="p-6">
                            <h3 class="text-sm font-bold text-gray-900 mb-2">Arsipkan Customer (Soft Delete)?</h3>
                            <p class="text-xs text-gray-600 leading-relaxed">
                                Yakin mengarsipkan <strong x-text="deleteCustomer.name"></strong>? Data shipment lama tetap mempertahankan teks tujuan pengiriman dan dapat dipulihkan dari tab Arsip.
                            </p>
                        </div>
                        <div class="px-6 py-4 bg-gray-50 border-t border-gray-100 flex justify-end gap-2">
                            <button type="button" @click="deleteModalOpen = false" class="px-4 py-2 text-xs font-bold text-gray-600 bg-white border border-gray-200 rounded-xl">Batal</button>
                            <button type="submit" class="px-4 py-2 text-xs font-bold text-white bg-rose-600 hover:bg-rose-700 rounded-xl">Arsipkan</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

    </div>

</x-layout>
