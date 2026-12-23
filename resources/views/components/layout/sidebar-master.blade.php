<!-- Master Data & Pengaturan Sistem: HANYA SUPERADMIN -->
@if(auth()->user()?->isSuperadmin())
<div class="my-3 mx-1" style="border-top: 1px solid rgba(255,255,255,0.07);"></div>
<p class="px-3 pb-2 text-[9px] font-bold uppercase tracking-[0.15em]" style="color: rgba(255,255,255,0.35);">Master &amp; Pengaturan</p>

{{-- 1. Master Umum (Gate / Security) --}}
<a href="{{ route('settings.gate-masters.index') }}"
   @click="sidebarOpen = false"
   class="nav-item flex items-center gap-3 px-3 py-2.5 rounded-xl mb-0.5 {{ request()->routeIs('settings.gate-masters.*') ? 'active-glow' : 'inactive' }}"
   style="{{ request()->routeIs('settings.gate-masters.*') ? 'background: rgba(5,158,61,0.85); color: white;' : 'color: rgba(255,255,255,0.65);' }}">
    <i class="ph-fill ph-shield-check nav-icon text-xl shrink-0"></i>
    <span class="text-sm font-medium">Master Umum (Gate)</span>
</a>

{{-- 2. Master Outbound --}}
@php
    $isOutboundMaster = request()->routeIs('settings.sop.*')
        || request()->routeIs('settings.external-warehouses.*')
        || request()->routeIs('settings.product-variants.*')
        || request()->routeIs('settings.customers.*')
        || request()->routeIs('settings.emkl.*');
@endphp
<div class="mb-0.5" x-data="{ expanded: {{ $isOutboundMaster ? 'true' : 'false' }} }">
    <button type="button"
            @click="expanded = !expanded"
            class="w-full nav-item flex items-center justify-between px-3 py-2.5 rounded-xl transition-all {{ $isOutboundMaster ? 'active-glow' : 'inactive' }}"
            style="{{ $isOutboundMaster ? 'background: rgba(5,158,61,0.85); color: white;' : 'color: rgba(255,255,255,0.65);' }}">
        <div class="flex items-center gap-3">
            <i class="ph-fill ph-arrow-square-out nav-icon text-xl shrink-0"></i>
            <span class="text-sm font-medium">Master Outbound</span>
        </div>
        <i class="ph-bold ph-caret-down text-xs transition-transform duration-200"
           :class="expanded ? 'rotate-180 text-white' : 'text-white/50'"></i>
    </button>
    <div x-show="expanded"
         x-transition:enter="transition ease-out duration-150"
         x-transition:enter-start="opacity-0 -translate-y-1"
         x-transition:enter-end="opacity-100 translate-y-0"
         class="mt-1 ml-4 pl-3.5 space-y-0.5 relative py-1"
         style="border-left: 1.5px solid rgba(255,255,255,0.18);">
        <a href="{{ route('settings.sop.index') }}"
           @click="sidebarOpen = false"
           class="flex items-center gap-2.5 px-2.5 py-1.5 rounded-lg text-xs transition-all {{ request()->routeIs('settings.sop.*') ? 'text-white font-bold bg-white/20 shadow-sm' : 'text-white/60 hover:text-white hover:bg-white/10' }}">
            <i class="ph-bold ph-list-checks text-sm shrink-0"></i>
            <span class="truncate">Master Titik SOP</span>
            <span class="ml-auto text-[9px] px-1.5 py-0.2 rounded-full font-bold bg-white/20 text-white/90">{{ $sopPointsCount ?? 0 }}</span>
        </a>
        <a href="{{ route('settings.external-warehouses.index') }}"
           @click="sidebarOpen = false"
           class="flex items-center gap-2.5 px-2.5 py-1.5 rounded-lg text-xs transition-all {{ request()->routeIs('settings.external-warehouses.*') ? 'text-white font-bold bg-white/20 shadow-sm' : 'text-white/60 hover:text-white hover:bg-white/10' }}">
            <i class="ph-bold ph-warehouse text-sm shrink-0"></i>
            <span>Warehouse Eksternal</span>
        </a>
        <a href="{{ route('settings.product-variants.index') }}"
           @click="sidebarOpen = false"
           class="flex items-center gap-2.5 px-2.5 py-1.5 rounded-lg text-xs transition-all {{ request()->routeIs('settings.product-variants.*') ? 'text-white font-bold bg-white/20 shadow-sm' : 'text-white/60 hover:text-white hover:bg-white/10' }}">
            <i class="ph-bold ph-tag text-sm shrink-0"></i>
            <span>Varian Produk</span>
        </a>
        <a href="{{ route('settings.customers.index') }}"
           @click="sidebarOpen = false"
           class="flex items-center gap-2.5 px-2.5 py-1.5 rounded-lg text-xs transition-all {{ request()->routeIs('settings.customers.*') ? 'text-white font-bold bg-white/20 shadow-sm' : 'text-white/60 hover:text-white hover:bg-white/10' }}">
            <i class="ph-bold ph-users-three text-sm shrink-0"></i>
            <span>Master Customer</span>
        </a>
        <a href="{{ route('settings.emkl.index') }}"
           @click="sidebarOpen = false"
           class="flex items-center gap-2.5 px-2.5 py-1.5 rounded-lg text-xs transition-all {{ request()->routeIs('settings.emkl.*') ? 'text-white font-bold bg-white/20 shadow-sm' : 'text-white/60 hover:text-white hover:bg-white/10' }}">
            <i class="ph-bold ph-buildings text-sm shrink-0"></i>
            <span>Master EMKL</span>
        </a>
    </div>
</div>

{{-- 3. Master Inbound --}}
<a href="{{ route('settings.inbound-masters.index') }}"
   @click="sidebarOpen = false"
   class="nav-item flex items-center gap-3 px-3 py-2.5 rounded-xl mb-0.5 {{ request()->routeIs('settings.inbound-masters.*') ? 'active-glow' : 'inactive' }}"
   style="{{ request()->routeIs('settings.inbound-masters.*') ? 'background: rgba(5,158,61,0.85); color: white;' : 'color: rgba(255,255,255,0.65);' }}">
    <i class="ph-fill ph-arrow-square-in nav-icon text-xl shrink-0"></i>
    <span class="text-sm font-medium">Master Inbound</span>
</a>

{{-- 4. Sistem (Akun User & Konfigurasi) --}}
@php
    $isSystemSettings = request()->routeIs('settings.index')
        || request()->routeIs('settings.users.*')
        || request()->routeIs('settings.system.*')
        || request()->routeIs('settings.monitoring.*');
@endphp
<div class="mb-0.5" x-data="{ expanded: {{ $isSystemSettings ? 'true' : 'false' }} }">
    <button type="button"
            @click="expanded = !expanded"
            class="w-full nav-item flex items-center justify-between px-3 py-2.5 rounded-xl transition-all {{ $isSystemSettings ? 'active-glow' : 'inactive' }}"
            style="{{ $isSystemSettings ? 'background: rgba(5,158,61,0.85); color: white;' : 'color: rgba(255,255,255,0.65);' }}">
        <div class="flex items-center gap-3">
            <i class="ph-fill ph-gear nav-icon text-xl shrink-0"></i>
            <span class="text-sm font-medium">Sistem</span>
        </div>
        <i class="ph-bold ph-caret-down text-xs transition-transform duration-200"
           :class="expanded ? 'rotate-180 text-white' : 'text-white/50'"></i>
    </button>
    <div x-show="expanded"
         x-transition:enter="transition ease-out duration-150"
         x-transition:enter-start="opacity-0 -translate-y-1"
         x-transition:enter-end="opacity-100 translate-y-0"
         class="mt-1 ml-4 pl-3.5 space-y-0.5 relative py-1"
         style="border-left: 1.5px solid rgba(255,255,255,0.18);">
        <a href="{{ route('settings.index') }}"
           @click="sidebarOpen = false"
           class="flex items-center gap-2.5 px-2.5 py-1.5 rounded-lg text-xs transition-all {{ request()->routeIs('settings.index') ? 'text-white font-bold bg-white/20 shadow-sm' : 'text-white/60 hover:text-white hover:bg-white/10' }}">
            <i class="ph-bold ph-squares-four text-sm shrink-0"></i>
            <span>Ringkasan</span>
        </a>
        <a href="{{ route('settings.users.index') }}"
           @click="sidebarOpen = false"
           class="flex items-center gap-2.5 px-2.5 py-1.5 rounded-lg text-xs transition-all {{ request()->routeIs('settings.users.*') ? 'text-white font-bold bg-white/20 shadow-sm' : 'text-white/60 hover:text-white hover:bg-white/10' }}">
            <i class="ph-bold ph-users text-sm shrink-0"></i>
            <span>Pengguna</span>
        </a>
        <a href="{{ route('settings.system.index') }}"
           @click="sidebarOpen = false"
           class="flex items-center gap-2.5 px-2.5 py-1.5 rounded-lg text-xs transition-all {{ request()->routeIs('settings.system.*') ? 'text-white font-bold bg-white/20 shadow-sm' : 'text-white/60 hover:text-white hover:bg-white/10' }}">
            <i class="ph-bold ph-sliders text-sm shrink-0"></i>
            <span>Parameter Sistem</span>
        </a>
        <a href="{{ route('settings.monitoring.index') }}"
           @click="sidebarOpen = false"
           class="flex items-center gap-2.5 px-2.5 py-1.5 rounded-lg text-xs transition-all {{ request()->routeIs('settings.monitoring.*') ? 'text-white font-bold bg-white/20 shadow-sm' : 'text-white/60 hover:text-white hover:bg-white/10' }}">
            <i class="ph-bold ph-pulse text-sm shrink-0"></i>
            <span>Monitoring Sistem</span>
        </a>
    </div>
</div>
@endif
