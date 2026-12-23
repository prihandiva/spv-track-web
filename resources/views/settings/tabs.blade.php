@props(['active' => 'index'])

<div class="bg-white rounded-2xl p-1.5 border border-gray-100 shadow-[0_1px_6px_rgba(40,84,145,0.04)] mb-6 overflow-x-auto scrollbar-none">
    <div class="flex items-center gap-1.5 min-w-max">
        <!-- Ringkasan -->
        <a href="{{ route('settings.index') }}"
           class="flex items-center gap-2 px-3.5 py-2 rounded-xl text-xs font-semibold transition-all {{ $active === 'index' ? 'bg-spv-blue text-white shadow-sm' : 'text-gray-600 hover:text-spv-blue hover:bg-gray-50' }}">
            <i class="ph-bold ph-squares-four text-base"></i>
            <span>Ringkasan Pengaturan</span>
        </a>

        <!-- Pengguna -->
        <a href="{{ route('settings.users.index') }}"
           class="flex items-center gap-2 px-3.5 py-2 rounded-xl text-xs font-semibold transition-all {{ $active === 'users' ? 'bg-spv-blue text-white shadow-sm' : 'text-gray-600 hover:text-spv-blue hover:bg-gray-50' }}">
            <i class="ph-bold ph-users text-base"></i>
            <span>Manajemen Pengguna</span>
        </a>

        <!-- Master Umum (Gate / Security) -->
        <a href="{{ route('settings.gate-masters.index') }}"
           class="flex items-center gap-2 px-3.5 py-2 rounded-xl text-xs font-semibold transition-all {{ $active === 'gate-masters' ? 'bg-spv-blue text-white shadow-sm' : 'text-gray-600 hover:text-spv-blue hover:bg-gray-50' }}">
            <i class="ph-bold ph-shield-check text-base"></i>
            <span>Master Umum (Gate)</span>
        </a>

        <!-- Master Inbound -->
        <a href="{{ route('settings.inbound-masters.index') }}"
           class="flex items-center gap-2 px-3.5 py-2 rounded-xl text-xs font-semibold transition-all {{ $active === 'inbound-masters' ? 'bg-spv-blue text-white shadow-sm' : 'text-gray-600 hover:text-spv-blue hover:bg-gray-50' }}">
            <i class="ph-bold ph-arrow-square-in text-base"></i>
            <span>Master Inbound</span>
        </a>

        <!-- Master Titik SOP -->
        <a href="{{ route('settings.sop.index') }}"
           class="flex items-center gap-2 px-3.5 py-2 rounded-xl text-xs font-semibold transition-all {{ $active === 'sop' ? 'bg-spv-blue text-white shadow-sm' : 'text-gray-600 hover:text-spv-blue hover:bg-gray-50' }}">
            <i class="ph-bold ph-list-checks text-base"></i>
            <span>Master Titik SOP</span>
            <span class="text-[10px] font-bold px-1.5 py-0.5 rounded-full {{ $active === 'sop' ? 'bg-white/20 text-white' : 'bg-emerald-100 text-emerald-800' }}">{{ $sopPointsCount ?? 0 }}</span>
        </a>

        <!-- Master Warehouse Eksternal -->
        <a href="{{ route('settings.external-warehouses.index') }}"
           class="flex items-center gap-2 px-3.5 py-2 rounded-xl text-xs font-semibold transition-all {{ $active === 'external-warehouses' ? 'bg-spv-blue text-white shadow-sm' : 'text-gray-600 hover:text-spv-blue hover:bg-gray-50' }}">
            <i class="ph-bold ph-warehouse text-base"></i>
            <span>Warehouse Eksternal</span>
        </a>

        <!-- Master Varian Produk -->
        <a href="{{ route('settings.product-variants.index') }}"
           class="flex items-center gap-2 px-3.5 py-2 rounded-xl text-xs font-semibold transition-all {{ $active === 'product-variants' ? 'bg-spv-blue text-white shadow-sm' : 'text-gray-600 hover:text-spv-blue hover:bg-gray-50' }}">
            <i class="ph-bold ph-tag text-base"></i>
            <span>Master Varian Produk</span>
        </a>

        <!-- Master Customer -->
        <a href="{{ route('settings.customers.index') }}"
           class="flex items-center gap-2 px-3.5 py-2 rounded-xl text-xs font-semibold transition-all {{ $active === 'customers' ? 'bg-spv-blue text-white shadow-sm' : 'text-gray-600 hover:text-spv-blue hover:bg-gray-50' }}">
            <i class="ph-bold ph-users-three text-base"></i>
            <span>Master Customer</span>
        </a>

        <!-- Master EMKL -->
        <a href="{{ route('settings.emkl.index') }}"
           class="flex items-center gap-2 px-3.5 py-2 rounded-xl text-xs font-semibold transition-all {{ $active === 'emkl' ? 'bg-spv-blue text-white shadow-sm' : 'text-gray-600 hover:text-spv-blue hover:bg-gray-50' }}">
            <i class="ph-bold ph-buildings text-base"></i>
            <span>Master EMKL</span>
        </a>

        <!-- Parameter Sistem -->
        <a href="{{ route('settings.system.index') }}"
           class="flex items-center gap-2 px-3.5 py-2 rounded-xl text-xs font-semibold transition-all {{ $active === 'system' ? 'bg-spv-blue text-white shadow-sm' : 'text-gray-600 hover:text-spv-blue hover:bg-gray-50' }}">
            <i class="ph-bold ph-sliders text-base"></i>
            <span>Parameter Sistem</span>
        </a>

        <!-- Monitoring Sistem -->
        <a href="{{ route('settings.monitoring.index') }}"
           class="flex items-center gap-2 px-3.5 py-2 rounded-xl text-xs font-semibold transition-all {{ $active === 'monitoring' ? 'bg-spv-blue text-white shadow-sm' : 'text-gray-600 hover:text-spv-blue hover:bg-gray-50' }}">
            <i class="ph-bold ph-pulse text-base"></i>
            <span>Monitoring Sistem</span>
        </a>
    </div>
</div>
