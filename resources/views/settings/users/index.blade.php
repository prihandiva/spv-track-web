<x-layout :title="'Manajemen Pengguna'">
    <x-validation-errors />

    <div x-data="{
        createModalOpen: false,
        editModalOpen: false,
        deleteModalOpen: false,
        importModalOpen: false,
        showCreatePassword: false,
        showEditPassword: false,
        createRole: 'operator',
        createScope: 'outbound',
        scopedRoles: ['operator', 'admin', 'manager'],
        editUser: { id: '', name: '', username: '', email: '', role: 'operator', logistics_scope: 'outbound', posisi: '', departemen: '', nomor_karyawan: '', updateUrl: '' },
        deleteUser: { id: '', name: '', email: '', role: '', deleteUrl: '' },
        openEdit(id, name, username, email, role, logistics_scope, posisi, departemen, nomor_karyawan, updateUrl) {
            this.showEditPassword = false;
            this.editUser = { id, name, username, email, role, logistics_scope: logistics_scope || '', posisi, departemen, nomor_karyawan, updateUrl };
            this.editModalOpen = true;
        },
        openDelete(id, name, email, role, deleteUrl) {
            this.deleteUser = { id, name, email, role, deleteUrl };
            this.deleteModalOpen = true;
        }
    }">

        <!-- Header Section Card -->
        <div class="bg-white rounded-2xl sm:rounded-3xl p-4 sm:p-5 lg:p-6 border border-gray-100 shadow-[0_1px_6px_rgba(40,84,145,0.05)] mb-6">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div>
                    <h1 class="text-xl lg:text-2xl font-black text-gray-800 tracking-tight">Manajemen Pengguna</h1>
                    <p class="text-xs text-gray-500 mt-1">Kelola data akun login warehouse, kredensial pengguna, dan penetapan role hak akses.</p>
                </div>
                <div class="flex items-center gap-2 flex-wrap w-full sm:w-auto">
                    <button type="button" @click="importModalOpen = true"
                            class="flex items-center justify-center gap-2 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold px-4 py-2.5 rounded-xl shadow-[0_4px_12px_rgba(5,158,61,0.25)] transition-all flex-1 sm:flex-none">
                        <i class="ph-bold ph-microsoft-excel-logo text-base"></i>
                        Template &amp; Import Excel
                    </button>
                    <button type="button" @click="createModalOpen = true"
                            class="flex items-center justify-center gap-2 bg-spv-blue hover:bg-blue-800 text-white text-xs font-bold px-4 py-2.5 rounded-xl shadow-[0_4px_12px_rgba(40,84,145,0.25)] hover:-translate-y-0.5 transition-all flex-1 sm:flex-none">
                        <i class="ph-bold ph-user-plus text-base"></i>
                        Tambah Pengguna
                    </button>
                </div>
            </div>
        </div>

        <!-- Navigation Tabs -->
        @include('settings.tabs', ['active' => 'users'])

        <!-- Metric Stat Cards (Clickable Filter - Total + 7 Roles) -->
        <div class="grid grid-cols-2 sm:grid-cols-4 xl:grid-cols-8 gap-3 mb-5">
            <x-stat-card
                label="Total Pengguna"
                :value="$totalUsers"
                icon="ph-fill ph-users"
                theme="slate"
                :href="route('settings.users.index', array_filter(['search' => request('search')]))"
                :active="empty($showingTrashed) && !request('role')" />

            <x-stat-card
                label="Superadmin"
                :value="$totalSuperadmin"
                icon="ph-fill ph-crown"
                theme="purple"
                :href="route('settings.users.index', array_filter(['role' => 'superadmin', 'search' => request('search')]))"
                :active="empty($showingTrashed) && request('role') === 'superadmin'" />

            <x-stat-card
                label="Admin"
                :value="$totalAdmin"
                icon="ph-fill ph-shield-check"
                theme="blue"
                :href="route('settings.users.index', array_filter(['role' => 'admin', 'search' => request('search')]))"
                :active="empty($showingTrashed) && request('role') === 'admin'" />

            <x-stat-card
                label="Supervisor"
                :value="$totalSupervisor"
                icon="ph-fill ph-user-check"
                theme="teal"
                :href="route('settings.users.index', array_filter(['role' => 'supervisor', 'search' => request('search')]))"
                :active="empty($showingTrashed) && request('role') === 'supervisor'" />

            <x-stat-card
                label="Manager"
                :value="$totalManager"
                icon="ph-fill ph-seal-check"
                theme="amber"
                :href="route('settings.users.index', array_filter(['role' => 'manager', 'search' => request('search')]))"
                :active="empty($showingTrashed) && request('role') === 'manager'" />

            <x-stat-card
                label="BondedZone"
                :value="$totalBondedZone ?? 0"
                icon="ph-fill ph-stamp"
                theme="purple"
                :href="route('settings.users.index', array_filter(['role' => 'bondedzone', 'search' => request('search')]))"
                :active="empty($showingTrashed) && request('role') === 'bondedzone'" />

            <x-stat-card
                label="Security"
                :value="$totalSecurity"
                icon="ph-fill ph-shield"
                theme="rose"
                :href="route('settings.users.index', array_filter(['role' => 'security', 'search' => request('search')]))"
                :active="empty($showingTrashed) && request('role') === 'security'" />

            <x-stat-card
                label="Operator"
                :value="$totalOperator"
                icon="ph-fill ph-hard-hat"
                theme="emerald"
                :href="route('settings.users.index', array_filter(['role' => 'operator', 'search' => request('search')]))"
                :active="empty($showingTrashed) && request('role') === 'operator'" />
        </div>

        <!-- Main User Table Card -->
        <div class="bg-white rounded-2xl shadow-[0_1px_6px_rgba(40,84,145,0.05)] border border-gray-100 overflow-hidden">

            <!-- Toolbar & Filter -->
            <form method="GET" action="{{ route('settings.users.index') }}" class="p-4 sm:p-5 flex flex-col lg:flex-row lg:items-center justify-between gap-4" style="border-bottom: 1px solid #f0f4f9;">
                <div class="relative w-full lg:w-72 shrink-0">
                    <i class="ph-bold ph-magnifying-glass absolute left-3 top-1/2 -translate-y-1/2 text-gray-400"></i>
                    <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari nama warehouse atau email..."
                           class="w-full pl-9 pr-4 py-2 bg-gray-50 border border-gray-200 rounded-xl text-xs focus:ring-2 focus:ring-spv-blue focus:border-spv-blue outline-none transition-all">
                </div>

                <div class="flex items-center gap-1.5 overflow-x-auto pb-1 lg:pb-0">
                    <a href="{{ route('settings.users.index', array_filter(['search' => request('search')])) }}"
                       class="text-[11px] font-bold px-3 py-1.5 rounded-full whitespace-nowrap {{ empty($showingTrashed) && !request('role') ? 'bg-spv-blue text-white shadow-sm' : 'text-gray-500 border border-gray-200 hover:bg-gray-50' }}">
                        Semua ({{ $totalUsers }})
                    </a>
                    <a href="{{ route('settings.users.index', array_filter(['role' => 'superadmin', 'search' => request('search')])) }}"
                       class="text-[11px] font-semibold px-3 py-1.5 rounded-full whitespace-nowrap {{ empty($showingTrashed) && request('role') === 'superadmin' ? 'bg-purple-600 text-white shadow-sm' : 'text-purple-700 border border-purple-200 hover:bg-purple-50' }}">
                        Superadmin ({{ $totalSuperadmin }})
                    </a>
                    <a href="{{ route('settings.users.index', array_filter(['role' => 'admin', 'search' => request('search')])) }}"
                       class="text-[11px] font-semibold px-3 py-1.5 rounded-full whitespace-nowrap {{ empty($showingTrashed) && request('role') === 'admin' ? 'bg-spv-blue text-white shadow-sm' : 'text-blue-700 border border-blue-200 hover:bg-blue-50' }}">
                        Admin ({{ $totalAdmin }})
                    </a>
                    <a href="{{ route('settings.users.index', array_filter(['role' => 'supervisor', 'search' => request('search')])) }}"
                       class="text-[11px] font-semibold px-3 py-1.5 rounded-full whitespace-nowrap {{ empty($showingTrashed) && request('role') === 'supervisor' ? 'bg-teal-700 text-white shadow-sm' : 'text-teal-700 border border-teal-200 hover:bg-teal-50' }}">
                        Supervisor ({{ $totalSupervisor }})
                    </a>
                    <a href="{{ route('settings.users.index', array_filter(['role' => 'manager', 'search' => request('search')])) }}"
                       class="text-[11px] font-semibold px-3 py-1.5 rounded-full whitespace-nowrap {{ empty($showingTrashed) && request('role') === 'manager' ? 'bg-amber-600 text-white shadow-sm' : 'text-amber-700 border border-amber-200 hover:bg-amber-50' }}">
                        Manager ({{ $totalManager }})
                    </a>
                    <a href="{{ route('settings.users.index', array_filter(['role' => 'bondedzone', 'search' => request('search')])) }}"
                       class="text-[11px] font-semibold px-3 py-1.5 rounded-full whitespace-nowrap {{ empty($showingTrashed) && request('role') === 'bondedzone' ? 'bg-violet-600 text-white shadow-sm' : 'text-violet-700 border border-violet-200 hover:bg-violet-50' }}">
                        BondedZone ({{ $totalBondedZone ?? 0 }})
                    </a>
                    <a href="{{ route('settings.users.index', array_filter(['role' => 'security', 'search' => request('search')])) }}"
                       class="text-[11px] font-semibold px-3 py-1.5 rounded-full whitespace-nowrap {{ empty($showingTrashed) && request('role') === 'security' ? 'bg-rose-600 text-white shadow-sm' : 'text-rose-700 border border-rose-200 hover:bg-rose-50' }}">
                        Security ({{ $totalSecurity }})
                    </a>
                    <a href="{{ route('settings.users.index', array_filter(['role' => 'operator', 'search' => request('search')])) }}"
                       class="text-[11px] font-semibold px-3 py-1.5 rounded-full whitespace-nowrap {{ empty($showingTrashed) && request('role') === 'operator' ? 'bg-emerald-600 text-white shadow-sm' : 'text-emerald-700 border border-emerald-200 hover:bg-emerald-50' }}">
                        Operator ({{ $totalOperator }})
                    </a>
                    <a href="{{ route('settings.users.index', ['trashed' => 1, 'search' => request('search')]) }}"
                       class="text-[11px] font-semibold px-3 py-1.5 rounded-full whitespace-nowrap {{ !empty($showingTrashed) ? 'bg-slate-700 text-white shadow-sm' : 'text-slate-600 border border-slate-200 hover:bg-slate-50' }}">
                        Arsip ({{ $totalTerhapus ?? 0 }})
                    </a>
                </div>
            </form>

            <!-- Desktop Table (>= md) -->
            <div class="hidden md:block overflow-x-auto">
                <table class="w-full text-left text-xs text-gray-600" style="min-width: 650px;">
                    <thead class="bg-gray-50 text-[11px] font-bold uppercase tracking-wider text-gray-400" style="border-bottom: 1px solid #f0f4f9;">
                        <tr>
                            <th scope="col" class="py-2.5 px-3.5">Pengguna & Akun</th>
                            <th scope="col" class="py-2.5 px-3">Role Akses</th>
                            <th scope="col" class="py-2.5 px-3">Area Logistik</th>
                            <th scope="col" class="py-2.5 px-2.5 text-center">Staging Terkait</th>
                            <th scope="col" class="py-2.5 px-3">Terdaftar Pada</th>
                            <th scope="col" class="py-2.5 px-3.5 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse($users as $user)
                            @php
                                $initials = strtoupper(substr(preg_replace('/[^a-zA-Z]/', '', $user->name) ?: 'US', 0, 2));
                                $roleBadgeColor = match($user->role) {
                                    'superadmin' => 'bg-purple-50 text-purple-700 border-purple-200',
                                    'admin' => 'bg-blue-50 text-spv-blue border-blue-200',
                                    'supervisor' => 'bg-teal-50 text-teal-700 border-teal-200',
                                    'manager' => 'bg-amber-50 text-amber-700 border-amber-200',
                                    'bondedzone' => 'bg-violet-50 text-violet-700 border-violet-200',
                                    'security' => 'bg-rose-50 text-rose-700 border-rose-200',
                                    'operator' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                                    default => 'bg-gray-100 text-gray-700 border-gray-200',
                                };
                            @endphp
                            <tr class="hover:bg-blue-50/30 transition-colors">
                                <!-- Pengguna & Akun -->
                                <td class="py-2.5 px-3.5">
                                    <div class="flex items-center gap-2.5">
                                        <div class="w-7 h-7 rounded-lg flex items-center justify-center font-bold text-xs shrink-0"
                                             style="background: {{ $user->role === 'superadmin' ? 'linear-gradient(135deg, #7c3aed, #a855f7)' : ($user->role === 'admin' ? 'linear-gradient(135deg, #285491, #3568b0)' : 'linear-gradient(135deg, #059e3d, #63c384)') }}; color: white;">
                                            {{ $initials }}
                                        </div>
                                        <div>
                                            <p class="font-bold text-gray-900 leading-tight">{{ $user->name }}</p>
                                            <p class="text-[10px] text-gray-500 mt-0.5 flex items-center gap-1.5 font-mono leading-tight">
                                                <span class="text-spv-blue font-semibold">&#64;{{ $user->username ?? 'user' }}</span>
                                                <span class="text-gray-300">&bull;</span>
                                                <span>{{ $user->email }}</span>
                                            </p>
                                            @if($user->posisi || $user->departemen || $user->nomor_karyawan)
                                                <p class="text-[10px] text-emerald-700 mt-0.5 font-medium leading-tight">
                                                    {{ collect([$user->posisi, $user->departemen, $user->nomor_karyawan ? 'NIK: '.$user->nomor_karyawan : null])->filter()->join(' • ') }}
                                                </p>
                                            @endif
                                        </div>
                                    </div>
                                </td>

                                <!-- Role Akses -->
                                <td class="py-2.5 px-3 whitespace-nowrap">
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold border {{ $roleBadgeColor }}">
                                        @if($user->role === 'superadmin')
                                            <i class="ph-fill ph-crown text-xs"></i>
                                        @elseif($user->role === 'admin')
                                            <i class="ph-fill ph-shield-check text-xs"></i>
                                        @elseif($user->role === 'supervisor')
                                            <i class="ph-fill ph-user-check text-xs"></i>
                                        @elseif($user->role === 'manager')
                                            <i class="ph-fill ph-seal-check text-xs"></i>
                                        @elseif($user->role === 'bondedzone')
                                            <i class="ph-fill ph-stamp text-xs"></i>
                                        @elseif($user->role === 'security')
                                            <i class="ph-fill ph-shield text-xs"></i>
                                        @else
                                            <i class="ph-fill ph-hard-hat text-xs"></i>
                                        @endif
                                        {{ $user->role_display_name }}
                                    </span>
                                </td>

                                <!-- Area Logistik (Kolom Terpisah, Teks Biasa) -->
                                <td class="py-2.5 px-3 whitespace-nowrap text-xs">
                                    @if($user->logistics_scope === 'inbound')
                                        <span class="font-medium text-gray-700">Inbound (RM)</span>
                                    @elseif($user->logistics_scope === 'outbound')
                                        <span class="font-medium text-gray-700">Outbound (FGW)</span>
                                    @else
                                        <span class="text-gray-400">Umum / Semua Area</span>
                                    @endif
                                </td>

                                <!-- Staging Terkait -->
                                <td class="py-2.5 px-2.5 text-center whitespace-nowrap">
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-md bg-gray-100 text-gray-700 text-xs font-semibold">
                                        {{ $user->shipments_count ?? 0 }} Shipment
                                    </span>
                                </td>

                                <!-- Terdaftar Pada -->
                                <td class="py-2.5 px-3 whitespace-nowrap text-gray-500 text-[11px]">
                                    {{ $user->created_at ? $user->created_at->locale('id')->isoFormat('D MMM YYYY, HH:mm') : '-' }}
                                </td>

                                <!-- Aksi -->
                                <td class="py-2.5 px-3.5 text-right whitespace-nowrap">
                                    @if(!empty($showingTrashed))
                                        <form action="{{ route('settings.users.restore', $user->id) }}" method="POST" class="inline">
                                            @csrf
                                            <button type="submit" class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-emerald-50 text-emerald-700 border border-emerald-200 hover:bg-emerald-100 text-[11px] font-bold">
                                                <i class="ph-bold ph-arrow-counter-clockwise"></i> Pulihkan
                                            </button>
                                        </form>
                                    @else
                                        <div class="flex items-center justify-end gap-1">
                                            <button type="button"
                                                    @click="openEdit('{{ $user->id }}', '{{ addslashes($user->name) }}', '{{ addslashes((string) ($user->username ?? '')) }}', '{{ addslashes($user->email) }}', '{{ $user->role }}', '{{ addslashes((string) ($user->logistics_scope ?? '')) }}', '{{ addslashes((string) ($user->posisi ?? '')) }}', '{{ addslashes((string) ($user->departemen ?? '')) }}', '{{ addslashes((string) ($user->nomor_karyawan ?? '')) }}', '{{ route('settings.users.update', $user) }}')"
                                                    class="p-1 rounded-lg text-gray-500 hover:text-spv-blue hover:bg-blue-50 transition-all"
                                                    title="Edit Pengguna">
                                                <i class="ph-bold ph-pencil-simple text-sm"></i>
                                            </button>

                                            <button type="button"
                                                    @click="openDelete('{{ $user->id }}', '{{ addslashes($user->name) }}', '{{ addslashes($user->email) }}', '{{ $user->role }}', '{{ route('settings.users.destroy', $user) }}')"
                                                    class="p-1 rounded-lg text-gray-500 hover:text-rose-600 hover:bg-rose-50 transition-all"
                                                    title="Arsipkan Pengguna (Soft Delete)">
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
                                            <i class="ph-bold ph-user-circle text-2xl"></i>
                                        </div>
                                        <p class="text-xs font-semibold text-gray-600">Tidak ada pengguna yang sesuai kriteria pencarian.</p>
                                        <p class="text-[11px] text-gray-400 mt-1">Coba ganti filter role atau kata kunci pencarian.</p>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <!-- Mobile User Cards (< md) -->
            <div class="block md:hidden divide-y divide-gray-100">
                @forelse($users as $user)
                    @php
                        $initials = strtoupper(substr(preg_replace('/[^a-zA-Z]/', '', $user->name) ?: 'US', 0, 2));
                        $roleBadgeColor = match($user->role) {
                            'superadmin' => 'bg-purple-50 text-purple-700 border-purple-200',
                            'admin' => 'bg-blue-50 text-spv-blue border-blue-200',
                            'supervisor' => 'bg-teal-50 text-teal-700 border-teal-200',
                            'manager' => 'bg-amber-50 text-amber-700 border-amber-200',
                            'bondedzone' => 'bg-violet-50 text-violet-700 border-violet-200',
                            'security' => 'bg-rose-50 text-rose-700 border-rose-200',
                            'operator' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                            default => 'bg-gray-100 text-gray-700 border-gray-200',
                        };
                    @endphp
                    <div class="p-4 hover:bg-blue-50/20 transition-colors">
                        <!-- Top Row: Avatar, User Details & Role Badge -->
                        <div class="flex items-start justify-between gap-3">
                            <div class="flex items-center gap-3 min-w-0">
                                <div class="w-10 h-10 rounded-xl flex items-center justify-center font-bold text-sm text-white shrink-0 shadow-xs"
                                     style="background: {{ $user->role === 'superadmin' ? 'linear-gradient(135deg, #7c3aed, #a855f7)' : ($user->role === 'admin' ? 'linear-gradient(135deg, #285491, #3568b0)' : 'linear-gradient(135deg, #059e3d, #63c384)') }};">
                                    {{ $initials }}
                                </div>
                                <div class="min-w-0">
                                    <p class="font-bold text-gray-900 text-sm leading-tight truncate">{{ $user->name }}</p>
                                    <p class="text-[11px] text-gray-500 font-mono mt-0.5 truncate leading-tight">{{ $user->email }}</p>
                                    @if($user->username)
                                        <p class="text-[10px] text-spv-blue font-semibold font-mono leading-tight mt-0.5">&#64;{{ $user->username }}</p>
                                    @endif
                                </div>
                            </div>

                            <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[10px] font-bold border shrink-0 {{ $roleBadgeColor }}">
                                @if($user->role === 'superadmin')
                                    <i class="ph-fill ph-crown text-xs"></i>
                                @elseif($user->role === 'admin')
                                    <i class="ph-fill ph-shield-check text-xs"></i>
                                @else
                                    <i class="ph-fill ph-hard-hat text-xs"></i>
                                @endif
                                {{ $user->role_display_name }}
                            </span>
                        </div>

                        <!-- Bottom Row: Meta & Actions -->
                        <div class="mt-3 pt-2.5 border-t border-gray-100 flex items-center justify-between gap-2">
                            <div class="flex items-center gap-2 text-[11px] text-gray-500">
                                <span class="inline-flex items-center px-2 py-0.5 rounded-md bg-gray-100 text-gray-700 text-[10px] font-semibold">
                                    {{ $user->shipments_count ?? 0 }} Shipment
                                </span>
                                <span>&bull;</span>
                                <span class="text-[10px] text-gray-400">
                                    {{ $user->created_at ? $user->created_at->format('d M Y') : '-' }}
                                </span>
                            </div>

                            <div class="flex items-center gap-1.5 shrink-0">
                                <button type="button"
                                        @click="openEdit('{{ $user->id }}', '{{ addslashes($user->name) }}', '{{ addslashes((string) ($user->username ?? '')) }}', '{{ addslashes($user->email) }}', '{{ $user->role }}', '{{ addslashes((string) ($user->logistics_scope ?? '')) }}', '{{ addslashes((string) ($user->posisi ?? '')) }}', '{{ addslashes((string) ($user->departemen ?? '')) }}', '{{ addslashes((string) ($user->nomor_karyawan ?? '')) }}', '{{ route('settings.users.update', $user) }}')"
                                        class="px-2.5 py-1.5 rounded-lg text-xs font-bold text-spv-blue bg-blue-50 hover:bg-blue-100 border border-blue-200 transition-all flex items-center gap-1">
                                    <i class="ph-bold ph-pencil-simple text-xs"></i>
                                    <span>Edit</span>
                                </button>

                                <button type="button"
                                        @click="openDelete('{{ $user->id }}', '{{ addslashes($user->name) }}', '{{ addslashes($user->email) }}', '{{ $user->role }}', '{{ route('settings.users.destroy', $user) }}')"
                                        class="px-2.5 py-1.5 rounded-lg text-xs font-bold text-rose-600 bg-rose-50 hover:bg-rose-100 border border-rose-200 transition-all flex items-center gap-1">
                                    <i class="ph-bold ph-trash text-xs"></i>
                                    <span>Hapus</span>
                                </button>
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="py-12 text-center text-gray-400">
                        <div class="w-12 h-12 rounded-2xl bg-gray-100 text-gray-400 flex items-center justify-center mx-auto mb-3">
                            <i class="ph-bold ph-user-circle text-2xl"></i>
                        </div>
                        <p class="text-xs font-semibold text-gray-600">Tidak ada pengguna yang sesuai kriteria pencarian.</p>
                        <p class="text-[11px] text-gray-400 mt-1">Coba ganti filter role atau kata kunci pencarian.</p>
                    </div>
                @endforelse
            </div>

            <!-- Pagination -->
            @if($users->hasPages())
                <div class="p-4 border-t border-gray-100">
                    {{ $users->links() }}
                </div>
            @endif
        </div>

        <!-- MODAL: Tambah Pengguna Baru -->
        <div x-cloak x-show="createModalOpen" class="fixed inset-0 z-50 overflow-y-auto" aria-labelledby="modal-title" role="dialog" aria-modal="true">
            <div class="flex items-center justify-center min-h-screen p-3 sm:p-0 text-center sm:block">
                <div x-show="createModalOpen" x-transition.opacity class="fixed inset-0 bg-black/60 backdrop-blur-sm transition-opacity" @click="createModalOpen = false"></div>
                <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>

                <div x-show="createModalOpen"
                     x-transition:enter="ease-out duration-300"
                     x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                     x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
                     x-transition:leave="ease-in duration-200"
                     x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
                     x-transition:leave-end="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                     class="inline-block bg-white rounded-3xl text-left overflow-hidden shadow-2xl transform transition-all w-full max-w-lg my-auto sm:my-8 sm:align-middle border border-gray-100">

                    <form action="{{ route('settings.users.store') }}" method="POST">
                        @csrf
                        <div class="p-6">
                            <div class="flex items-center justify-between pb-4 border-b border-gray-100">
                                <div class="flex items-center gap-3">
                                    <div class="w-10 h-10 rounded-xl bg-blue-50 text-spv-blue flex items-center justify-center font-bold">
                                        <i class="ph-bold ph-user-plus text-xl"></i>
                                    </div>
                                    <div>
                                        <h3 class="text-sm font-bold text-gray-900">Tambah Pengguna Baru</h3>
                                        <p class="text-[11px] text-gray-500">Daftarkan akun login warehouse ke sistem.</p>
                                    </div>
                                </div>
                                <button type="button" @click="createModalOpen = false" class="text-gray-400 hover:text-gray-600 p-1.5 rounded-lg transition-colors">
                                    <i class="ph-bold ph-x text-lg"></i>
                                </button>
                            </div>

                            <div class="space-y-4 mt-5">
                                <div>
                                    <label class="block text-xs font-bold text-gray-700 mb-1.5">Nama Warehouse / Nama Akun <span class="text-red-500">*</span></label>
                                    <input type="text" name="name" required placeholder="Misal: Warehouse A, Admin Staging 1"
                                           class="w-full px-3.5 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-xs focus:ring-2 focus:ring-spv-blue focus:border-spv-blue outline-none transition-all">
                                </div>

                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                    <div>
                                        <label class="block text-xs font-bold text-gray-700 mb-1.5">Username (Login) <span class="text-gray-400 font-normal">(Opsional)</span></label>
                                        <input type="text" name="username" autocomplete="off" placeholder="contoh: budi.santoso"
                                               class="w-full px-3.5 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-xs font-mono no-uppercase focus:ring-2 focus:ring-spv-blue focus:border-spv-blue outline-none transition-all">
                                    </div>
                                    <div>
                                        <label class="block text-xs font-bold text-gray-700 mb-1.5">Alamat Email <span class="text-red-500">*</span></label>
                                        <input type="email" name="email" autocomplete="off" required placeholder="contoh: user@spvtrack.com"
                                               class="w-full px-3.5 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-xs focus:ring-2 focus:ring-spv-blue focus:border-spv-blue outline-none transition-all">
                                    </div>
                                </div>

                                <div>
                                    <label class="block text-xs font-bold text-gray-700 mb-1.5">Kata Sandi (Password) <span class="text-red-500">*</span></label>
                                    <div class="relative">
                                        <input :type="showCreatePassword ? 'text' : 'password'" name="password" autocomplete="new-password" required minlength="6" placeholder="Minimal 6 karakter"
                                               class="w-full pl-3.5 pr-10 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-xs no-uppercase focus:ring-2 focus:ring-spv-blue focus:border-spv-blue outline-none transition-all">
                                        <button type="button"
                                                @click="showCreatePassword = !showCreatePassword"
                                                class="absolute inset-y-0 right-0 px-3 flex items-center text-gray-400 hover:text-spv-blue transition-colors"
                                                :title="showCreatePassword ? 'Sembunyikan password' : 'Lihat password'">
                                            <i class="ph-bold text-base" :class="showCreatePassword ? 'ph-eye-slash' : 'ph-eye'"></i>
                                        </button>
                                    </div>
                                </div>

                                <div>
                                    <label class="block text-xs font-bold text-gray-700 mb-1.5">Role & Tingkat Akses <span class="text-red-500">*</span></label>
                                    <select name="role" x-model="createRole" required
                                            class="w-full px-3.5 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-xs focus:ring-2 focus:ring-spv-blue focus:border-spv-blue outline-none transition-all">
                                        <option value="operator">Operator Lapangan (Field App Staging &amp; Upload Foto)</option>
                                        <option value="admin">Admin Warehouse (+ Buat Draft Gate Pass &amp; Laporan)</option>
                                        <option value="supervisor">Supervisor Warehouse (+ TTD Requested &amp; Issued by)</option>
                                        <option value="manager">Manager (+ TTD Authorized by)</option>
                                        <option value="bondedzone">Bonded Zone (+ Approval Inbound &amp; TTD Acknowledge by)</option>
                                        <option value="security">Security (+ TTD Security Checked by)</option>
                                        <option value="superadmin">Super Administrator (+ Kelola Akun, Master SOP &amp; Sistem)</option>
                                    </select>
                                </div>

                                <div x-show="scopedRoles.includes(createRole)" x-transition>
                                    <label class="block text-xs font-bold text-gray-700 mb-1.5">Area Logistik <span class="text-red-500">*</span></label>
                                    <select name="logistics_scope" x-model="createScope" :required="scopedRoles.includes(createRole)" :disabled="!scopedRoles.includes(createRole)"
                                            class="w-full px-3.5 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-xs font-semibold focus:ring-2 focus:ring-spv-blue focus:border-spv-blue outline-none transition-all">
                                        <option value="">-- Pilih Area Logistik --</option>
                                        <option value="outbound">OUTBOUND (Muat / Dispatch)</option>
                                        <option value="inbound">INBOUND (Bongkar / Raw Material)</option>
                                    </select>
                                    <p class="text-[10px] text-gray-500 mt-1">Wajib untuk Operator, Admin, dan Manager agar tampilan menu &amp; antrean sesuai area.</p>
                                </div>

                                <div class="pt-3 border-t border-gray-100">
                                    <p class="text-[11px] font-bold text-spv-blue uppercase tracking-wider mb-2.5">Profil TTD Gate Pass (Opsional / Wajib untuk Manager Approver)</p>
                                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                        <div>
                                            <label class="block text-xs font-bold text-gray-700 mb-1">Posisi / Jabatan</label>
                                            <input type="text" name="posisi" placeholder="Misal: Warehouse Manager"
                                                   class="w-full px-3.5 py-2 bg-gray-50 border border-gray-200 rounded-xl text-xs focus:ring-2 focus:ring-spv-blue focus:border-spv-blue outline-none transition-all">
                                        </div>
                                        <div>
                                            <label class="block text-xs font-bold text-gray-700 mb-1">Departemen</label>
                                            <input type="text" name="departemen" placeholder="Misal: Logistics & Warehouse"
                                                   class="w-full px-3.5 py-2 bg-gray-50 border border-gray-200 rounded-xl text-xs focus:ring-2 focus:ring-spv-blue focus:border-spv-blue outline-none transition-all">
                                        </div>
                                        <div class="sm:col-span-2">
                                            <label class="block text-xs font-bold text-gray-700 mb-1">Nomor Karyawan / NIK</label>
                                            <input type="text" name="nomor_karyawan" placeholder="Misal: SPV-MGR-001"
                                                   class="w-full px-3.5 py-2 bg-gray-50 border border-gray-200 rounded-xl text-xs font-mono focus:ring-2 focus:ring-spv-blue focus:border-spv-blue outline-none transition-all">
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="px-6 py-4 bg-gray-50 border-t border-gray-100 flex items-center justify-end gap-2.5">
                            <button type="button" @click="createModalOpen = false" class="px-4 py-2.5 text-xs font-bold text-gray-600 hover:text-gray-800 bg-white border border-gray-200 rounded-xl transition-all">
                                Batal
                            </button>
                            <button type="submit" class="px-5 py-2.5 text-xs font-bold text-white bg-spv-blue hover:bg-blue-800 rounded-xl shadow-sm transition-all flex items-center gap-1.5">
                                <i class="ph-bold ph-check text-sm"></i>
                                Simpan Pengguna
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- MODAL: Edit Pengguna -->
        <div x-cloak x-show="editModalOpen" class="fixed inset-0 z-50 overflow-y-auto" aria-labelledby="modal-title" role="dialog" aria-modal="true">
            <div class="flex items-center justify-center min-h-screen p-3 sm:p-0 text-center sm:block">
                <div x-show="editModalOpen" x-transition.opacity class="fixed inset-0 bg-black/60 backdrop-blur-sm transition-opacity" @click="editModalOpen = false"></div>
                <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>

                <div x-show="editModalOpen"
                     x-transition:enter="ease-out duration-300"
                     x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                     x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
                     x-transition:leave="ease-in duration-200"
                     x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
                     x-transition:leave-end="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                     class="inline-block bg-white rounded-3xl text-left overflow-hidden shadow-2xl transform transition-all w-full max-w-lg my-auto sm:my-8 sm:align-middle border border-gray-100">

                    <form :action="editUser.updateUrl" method="POST">
                        @csrf
                        @method('PUT')
                        <div class="p-6">
                            <div class="flex items-center justify-between pb-4 border-b border-gray-100">
                                <div class="flex items-center gap-3">
                                    <div class="w-10 h-10 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center font-bold">
                                        <i class="ph-bold ph-pencil-simple text-xl"></i>
                                    </div>
                                    <div>
                                        <h3 class="text-sm font-bold text-gray-900">Edit Akun Pengguna</h3>
                                        <p class="text-[11px] text-gray-500">Perbarui data login dan peran pengguna.</p>
                                    </div>
                                </div>
                                <button type="button" @click="editModalOpen = false" class="text-gray-400 hover:text-gray-600 p-1.5 rounded-lg transition-colors">
                                    <i class="ph-bold ph-x text-lg"></i>
                                </button>
                            </div>

                            <div class="space-y-4 mt-5">
                                <div>
                                    <label class="block text-xs font-bold text-gray-700 mb-1.5">Nama Warehouse / Nama Akun <span class="text-red-500">*</span></label>
                                    <input type="text" name="name" x-model="editUser.name" required
                                           class="w-full px-3.5 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-xs focus:ring-2 focus:ring-spv-blue focus:border-spv-blue outline-none transition-all">
                                </div>

                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                    <div>
                                        <label class="block text-xs font-bold text-gray-700 mb-1.5">Username (Login)</label>
                                        <input type="text" name="username" x-model="editUser.username" placeholder="contoh: budi.santoso"
                                               class="w-full px-3.5 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-xs font-mono no-uppercase focus:ring-2 focus:ring-spv-blue focus:border-spv-blue outline-none transition-all">
                                    </div>
                                    <div>
                                        <label class="block text-xs font-bold text-gray-700 mb-1.5">Alamat Email <span class="text-red-500">*</span></label>
                                        <input type="email" name="email" x-model="editUser.email" required
                                               class="w-full px-3.5 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-xs focus:ring-2 focus:ring-spv-blue focus:border-spv-blue outline-none transition-all">
                                    </div>
                                </div>

                                <div>
                                    <label class="block text-xs font-bold text-gray-700 mb-1.5">
                                        Kata Sandi Baru <span class="text-gray-400 font-normal">(Kosongkan jika tidak ingin mengubah)</span>
                                    </label>
                                    <div class="relative">
                                        <input :type="showEditPassword ? 'text' : 'password'" name="password" autocomplete="new-password" minlength="6" placeholder="Biarkan kosong jika tetap"
                                               class="w-full pl-3.5 pr-10 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-xs no-uppercase focus:ring-2 focus:ring-spv-blue focus:border-spv-blue outline-none transition-all">
                                        <button type="button"
                                                @click="showEditPassword = !showEditPassword"
                                                class="absolute inset-y-0 right-0 px-3 flex items-center text-gray-400 hover:text-spv-blue transition-colors"
                                                :title="showEditPassword ? 'Sembunyikan password' : 'Lihat password'">
                                            <i class="ph-bold text-base" :class="showEditPassword ? 'ph-eye-slash' : 'ph-eye'"></i>
                                        </button>
                                    </div>
                                </div>

                                <div>
                                    <label class="block text-xs font-bold text-gray-700 mb-1.5">Role & Tingkat Akses <span class="text-red-500">*</span></label>
                                    <select name="role" x-model="editUser.role" required
                                            class="w-full px-3.5 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-xs focus:ring-2 focus:ring-spv-blue focus:border-spv-blue outline-none transition-all">
                                        <option value="operator">Operator Lapangan (Field App Staging &amp; Upload Foto)</option>
                                        <option value="admin">Admin Warehouse (+ Buat Draft Gate Pass &amp; Laporan)</option>
                                        <option value="supervisor">Supervisor Warehouse (+ TTD Requested &amp; Issued by)</option>
                                        <option value="manager">Manager (+ TTD Authorized by)</option>
                                        <option value="bondedzone">Bonded Zone (+ Approval Inbound &amp; TTD Acknowledge by)</option>
                                        <option value="security">Security (+ TTD Security Checked by)</option>
                                        <option value="superadmin">Super Administrator (+ Kelola Akun, Master SOP &amp; Sistem)</option>
                                    </select>
                                </div>

                                <div x-show="scopedRoles.includes(editUser.role)" x-transition>
                                    <label class="block text-xs font-bold text-gray-700 mb-1.5">Area Logistik <span class="text-red-500">*</span></label>
                                    <select name="logistics_scope" x-model="editUser.logistics_scope" :required="scopedRoles.includes(editUser.role)" :disabled="!scopedRoles.includes(editUser.role)"
                                            class="w-full px-3.5 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-xs font-semibold focus:ring-2 focus:ring-spv-blue focus:border-spv-blue outline-none transition-all">
                                        <option value="">-- Pilih Area Logistik --</option>
                                        <option value="outbound">OUTBOUND (Muat / Dispatch)</option>
                                        <option value="inbound">INBOUND (Bongkar / Raw Material)</option>
                                    </select>
                                    <p class="text-[10px] text-gray-500 mt-1">Wajib untuk Operator, Admin, dan Manager.</p>
                                </div>

                                <div class="pt-3 border-t border-gray-100">
                                    <p class="text-[11px] font-bold text-spv-blue uppercase tracking-wider mb-2.5">Profil TTD Gate Pass (Wajib untuk Manager Approver)</p>
                                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                        <div>
                                            <label class="block text-xs font-bold text-gray-700 mb-1">Posisi / Jabatan</label>
                                            <input type="text" name="posisi" x-model="editUser.posisi" placeholder="Misal: Warehouse Manager"
                                                   class="w-full px-3.5 py-2 bg-gray-50 border border-gray-200 rounded-xl text-xs focus:ring-2 focus:ring-spv-blue focus:border-spv-blue outline-none transition-all">
                                        </div>
                                        <div>
                                            <label class="block text-xs font-bold text-gray-700 mb-1">Departemen</label>
                                            <input type="text" name="departemen" x-model="editUser.departemen" placeholder="Misal: Logistics & Warehouse"
                                                   class="w-full px-3.5 py-2 bg-gray-50 border border-gray-200 rounded-xl text-xs focus:ring-2 focus:ring-spv-blue focus:border-spv-blue outline-none transition-all">
                                        </div>
                                        <div class="sm:col-span-2">
                                            <label class="block text-xs font-bold text-gray-700 mb-1">Nomor Karyawan / NIK</label>
                                            <input type="text" name="nomor_karyawan" x-model="editUser.nomor_karyawan" placeholder="Misal: SPV-MGR-001"
                                                   class="w-full px-3.5 py-2 bg-gray-50 border border-gray-200 rounded-xl text-xs font-mono focus:ring-2 focus:ring-spv-blue focus:border-spv-blue outline-none transition-all">
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="px-6 py-4 bg-gray-50 border-t border-gray-100 flex items-center justify-end gap-2.5">
                            <button type="button" @click="editModalOpen = false" class="px-4 py-2.5 text-xs font-bold text-gray-600 hover:text-gray-800 bg-white border border-gray-200 rounded-xl transition-all">
                                Batal
                            </button>
                            <button type="submit" class="px-5 py-2.5 text-xs font-bold text-white bg-spv-blue hover:bg-blue-800 rounded-xl shadow-sm transition-all flex items-center gap-1.5">
                                <i class="ph-bold ph-check text-sm"></i>
                                Perbarui Akun
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- MODAL: Hapus Pengguna -->
        <div x-cloak x-show="deleteModalOpen" class="fixed inset-0 z-50 overflow-y-auto" aria-labelledby="modal-title" role="dialog" aria-modal="true">
            <div class="flex items-center justify-center min-h-screen p-3 sm:p-0 text-center sm:block">
                <div x-show="deleteModalOpen" x-transition.opacity class="fixed inset-0 bg-black/60 backdrop-blur-sm transition-opacity" @click="deleteModalOpen = false"></div>
                <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>

                <div x-show="deleteModalOpen"
                     x-transition:enter="ease-out duration-300"
                     x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                     x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
                     x-transition:leave="ease-in duration-200"
                     x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
                     x-transition:leave-end="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                     class="inline-block bg-white rounded-3xl text-left overflow-hidden shadow-2xl transform transition-all w-full max-w-md my-auto sm:my-8 sm:align-middle border border-gray-100">

                    <form :action="deleteUser.deleteUrl" method="POST">
                        @csrf
                        @method('DELETE')
                        <div class="p-6">
                            <div class="flex items-center gap-3 mb-4">
                                <div class="w-10 h-10 rounded-xl bg-rose-50 text-rose-600 flex items-center justify-center font-bold">
                                    <i class="ph-bold ph-warning text-xl"></i>
                                </div>
                                <div>
                                    <h3 class="text-sm font-bold text-gray-900">Konfirmasi Hapus Pengguna</h3>
                                    <p class="text-[11px] text-gray-500">Tindakan ini tidak dapat dibatalkan.</p>
                                </div>
                            </div>

                            <p class="text-xs text-gray-600 leading-relaxed">
                                Apakah Anda yakin ingin menghapus akun pengguna <strong class="text-gray-900" x-text="deleteUser.name"></strong> (<span x-text="deleteUser.email"></span>)?
                            </p>
                        </div>

                        <div class="px-6 py-4 bg-gray-50 border-t border-gray-100 flex items-center justify-end gap-2.5">
                            <button type="button" @click="deleteModalOpen = false" class="px-4 py-2.5 text-xs font-bold text-gray-600 hover:text-gray-800 bg-white border border-gray-200 rounded-xl transition-all">
                                Batal
                            </button>
                            <button type="submit" class="px-5 py-2.5 text-xs font-bold text-white bg-rose-600 hover:bg-rose-700 rounded-xl shadow-sm transition-all flex items-center gap-1.5">
                                <i class="ph-bold ph-trash text-sm"></i>
                                Hapus Pengguna
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <x-master-import-modal
            openVar="importModalOpen"
            title="Master Pengguna"
            :columns="\App\Http\Controllers\UserController::excelColumns()"
            :templateUrl="route('settings.users.template')"
            :exportUrl="route('settings.users.export-excel')"
            :importUrl="route('settings.users.import-excel')"
            notes="Kolom <strong>Role</strong>: <code>operator</code>, <code>admin</code>, <code>supervisor</code>, <code>manager</code>, <code>security</code>, atau <code>superadmin</code>. Untuk pengguna baru, <strong>Password</strong> minimal 6 karakter." />

    </div>

</x-layout>
