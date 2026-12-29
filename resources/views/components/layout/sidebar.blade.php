<!-- Mobile Backdrop -->
<div x-cloak
     x-show="sidebarOpen"
     x-transition.opacity
     class="fixed inset-0 bg-black/60 backdrop-blur-sm z-40 lg:hidden"
     @click="sidebarOpen = false"></div>

<!-- SIDEBAR -->
<aside :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'"
       class="fixed lg:static inset-y-0 left-0 w-64 -translate-x-full lg:translate-x-0 flex flex-col shadow-2xl transition-transform duration-300 ease-out z-50 shrink-0"
       style="background: linear-gradient(165deg, #1a3c6e 0%, #285491 50%, #0d5950 100%);">

    <!-- Brand & Close Button (Floating Card with Distinct Background) -->
    @php
        $brandUser = auth()->user();
        $brandScope = $brandUser?->logistics_scope_label
            ? strtoupper($brandUser->logistics_scope_label)
            : ($brandUser?->isSecurity() ? 'POS SECURITY' : 'FGW • RM');
    @endphp
    <div class="p-3 shrink-0" style="border-bottom: 1px solid rgba(255,255,255,0.08);">
        <div class="flex items-center justify-between gap-2.5 px-3 py-2.5 rounded-2xl border shadow-lg"
             style="background: linear-gradient(135deg, rgba(11, 29, 58, 0.92) 0%, rgba(13, 89, 80, 0.82) 100%); border-color: rgba(99, 195, 132, 0.38); box-shadow: 0 6px 18px rgba(0, 0, 0, 0.22), inset 0 1px 0 rgba(255, 255, 255, 0.12);">
            <div class="flex items-center gap-3 min-w-0">
                <div class="w-9 h-9 rounded-xl flex items-center justify-center shrink-0"
                     style="background: linear-gradient(135deg, #059e3d, #63c384); box-shadow: 0 4px 12px rgba(5,158,61,0.45);">
                    <i class="ph-fill ph-shipping-container text-xl text-white"></i>
                </div>
                <div class="min-w-0">
                    <p class="text-white font-extrabold text-sm leading-tight tracking-wide truncate">{{ $appName ?? 'SPV-Track' }}</p>
                    <span class="inline-flex items-center gap-1 mt-1 px-1.5 py-0.5 rounded-md text-[9px] font-bold tracking-wider"
                          style="background: rgba(99,195,132,0.18); color: #86efac; border: 1px solid rgba(99,195,132,0.32);">
                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-400"></span>
                        {{ $brandScope }}
                    </span>
                </div>
            </div>
            <!-- Close button for mobile -->
            <button type="button" @click="sidebarOpen = false" class="lg:hidden p-1.5 rounded-xl text-white/70 hover:text-white hover:bg-white/10 transition-colors shrink-0" aria-label="Tutup Menu">
                <i class="ph-bold ph-x text-lg"></i>
            </button>
        </div>
    </div>

    <nav class="flex-1 overflow-y-auto py-4 px-3">
        <p class="px-3 pt-1 pb-2 text-[9px] font-bold uppercase tracking-[0.15em]" style="color: rgba(255,255,255,0.35);">Operasional</p>

        <a href="{{ route('dashboard') }}"
           @click="sidebarOpen = false"
           class="nav-item flex items-center gap-3 px-3 py-2.5 rounded-xl mb-0.5 {{ request()->routeIs('dashboard') ? 'active-glow' : 'inactive' }}"
           style="{{ request()->routeIs('dashboard') ? 'background: rgba(5,158,61,0.85); color: white;' : 'color: rgba(255,255,255,0.65);' }}">
            <i class="ph-fill ph-squares-four nav-icon text-xl shrink-0"></i>
            <span class="text-sm font-medium">Dashboard</span>
            @if(request()->routeIs('dashboard'))
                <div class="ml-auto w-1.5 h-1.5 rounded-full bg-white/80"></div>
            @endif
        </a>

        @if(auth()->user()?->canAccessGateEntry())
        <a href="{{ route('gate-entry.index') }}"
           @click="sidebarOpen = false"
           class="nav-item flex items-center gap-3 px-3 py-2.5 rounded-xl mb-0.5 {{ request()->routeIs('gate-entry.*') ? 'active-glow' : 'inactive' }}"
           style="{{ request()->routeIs('gate-entry.*') ? 'background: rgba(5,158,61,0.85); color: white;' : 'color: rgba(255,255,255,0.65);' }}">
            <i class="ph-fill ph-truck nav-icon text-xl shrink-0"></i>
            <span class="text-sm font-medium">Gate Entry</span>
            @if(isset($activeGateEntryCount))
                <span class="ml-auto text-[10px] font-bold px-2 py-0.5 rounded-full flex items-center gap-1.5 transition-all"
                      style="{{ request()->routeIs('gate-entry.*') ? 'background: rgba(255,255,255,0.22); color: #ffffff;' : ($activeGateEntryCount > 0 ? 'background: rgba(245,158,11,0.25); color: #fef08a; border: 1px solid rgba(245,158,11,0.35);' : 'background: rgba(255,255,255,0.12); color: rgba(255,255,255,0.6);') }}"
                      title="{{ $activeGateEntryCount }} kendaraan sedang berada di dalam SPV">
                    @if($activeGateEntryCount > 0)
                        <span class="w-1.5 h-1.5 rounded-full bg-amber-400 animate-pulse"></span>
                    @endif
                    <span>{{ $activeGateEntryCount }}</span>
                </span>
            @endif
        </a>
        @endif

        @php
            $navUser = auth()->user();
            $canSeeWbNav = $navUser && ($navUser->isSuperadmin() || ($navUser->isAdmin() && $navUser->isInboundScope()));
            $canSeeInboundNav = $navUser && ($navUser->isSuperadmin() || $navUser->isBondedZone() || (($navUser->isAdmin() || $navUser->isOperator()) && $navUser->isInboundScope()));
        @endphp
        @if($canSeeWbNav)
        <a href="{{ route('weighbridge.index') }}"
           @click="sidebarOpen = false"
           class="nav-item flex items-center gap-3 px-3 py-2.5 rounded-xl mb-0.5 {{ request()->routeIs('weighbridge.*') ? 'active-glow' : 'inactive' }}"
           style="{{ request()->routeIs('weighbridge.*') ? 'background: rgba(5,158,61,0.85); color: white;' : 'color: rgba(255,255,255,0.65);' }}">
            <i class="ph-fill ph-scales nav-icon text-xl shrink-0"></i>
            <span class="text-sm font-medium">Weighbridge (WB)</span>
            @if(isset($activeWeighbridgeCount))
                <span class="ml-auto text-[10px] font-bold px-2 py-0.5 rounded-full flex items-center gap-1.5 transition-all"
                      style="{{ request()->routeIs('weighbridge.*') ? 'background: rgba(255,255,255,0.22); color: #ffffff;' : ($activeWeighbridgeCount > 0 ? 'background: rgba(245,158,11,0.25); color: #fef08a; border: 1px solid rgba(245,158,11,0.35);' : 'background: rgba(255,255,255,0.12); color: rgba(255,255,255,0.6);') }}"
                      title="{{ $activeWeighbridgeCount }} kendaraan belum selesai Timbang Out">
                    @if($activeWeighbridgeCount > 0)
                        <span class="w-1.5 h-1.5 rounded-full bg-amber-400 animate-pulse"></span>
                    @endif
                    <span>{{ $activeWeighbridgeCount }}</span>
                </span>
            @endif
        </a>
        @endif

        @if($canSeeInboundNav)
        <a href="{{ route('inbound.index') }}"
           @click="sidebarOpen = false"
           class="nav-item flex items-center gap-3 px-3 py-2.5 rounded-xl mb-0.5 {{ request()->routeIs('inbound.*') ? 'active-glow' : 'inactive' }}"
           style="{{ request()->routeIs('inbound.*') ? 'background: rgba(5,158,61,0.85); color: white;' : 'color: rgba(255,255,255,0.65);' }}">
            <i class="ph-fill ph-arrow-square-in nav-icon text-xl shrink-0"></i>
            <span class="text-sm font-medium">Inbound (Unloading RM)</span>
            @if(isset($activeInboundCount))
                <span class="ml-auto text-[10px] font-bold px-2 py-0.5 rounded-full flex items-center gap-1.5 transition-all"
                      style="{{ request()->routeIs('inbound.*') ? 'background: rgba(255,255,255,0.22); color: #ffffff;' : ($activeInboundCount > 0 ? 'background: rgba(245,158,11,0.25); color: #fef08a; border: 1px solid rgba(245,158,11,0.35);' : 'background: rgba(255,255,255,0.12); color: rgba(255,255,255,0.6);') }}"
                      title="{{ $activeInboundCount }} kendaraan Inbound aktif di dalam SPV">
                    @if($activeInboundCount > 0)
                        <span class="w-1.5 h-1.5 rounded-full bg-amber-400 animate-pulse"></span>
                    @endif
                    <span>{{ $activeInboundCount }}</span>
                </span>
            @endif
        </a>
        @endif

        @if(auth()->user()?->canViewShipment())
        <a href="{{ route('shipments.index') }}"
           @click="sidebarOpen = false"
           class="nav-item flex items-center gap-3 px-3 py-2.5 rounded-xl mb-0.5 {{ request()->routeIs('shipments.*') ? 'active-glow' : 'inactive' }}"
           style="{{ request()->routeIs('shipments.*') ? 'background: rgba(5,158,61,0.85); color: white;' : 'color: rgba(255,255,255,0.65);' }}">
            <i class="ph-fill ph-package nav-icon text-xl shrink-0"></i>
            <span class="text-sm font-medium">Shipments</span>
            @if(isset($activeStagingCount))
                <span class="ml-auto text-[10px] font-bold px-2 py-0.5 rounded-full flex items-center gap-1.5 transition-all"
                      style="{{ request()->routeIs('shipments.*') ? 'background: rgba(255,255,255,0.22); color: #ffffff;' : ($activeStagingCount > 0 ? 'background: rgba(245,158,11,0.25); color: #fef08a; border: 1px solid rgba(245,158,11,0.35);' : 'background: rgba(255,255,255,0.12); color: rgba(255,255,255,0.6);') }}"
                      title="{{ $activeStagingCount }} shipment sedang dalam proses staging aktif">
                    @if($activeStagingCount > 0)
                        <span class="w-1.5 h-1.5 rounded-full bg-amber-400 animate-pulse"></span>
                    @endif
                    <span>{{ $activeStagingCount }}</span>
                </span>
            @endif
        </a>

        <a href="{{ route('staging-board.index') }}"
           @click="sidebarOpen = false"
           class="nav-item flex items-center gap-3 px-3 py-2.5 rounded-xl mb-0.5 {{ request()->routeIs('staging-board.*') ? 'active-glow' : 'inactive' }}"
           style="{{ request()->routeIs('staging-board.*') ? 'background: rgba(5,158,61,0.85); color: white;' : 'color: rgba(255,255,255,0.65);' }}">
            <i class="ph-fill ph-monitor-play nav-icon text-xl shrink-0"></i>
            <span class="text-sm font-medium">Papan Staging (TV)</span>
        </a>
        @endif

        @if(auth()->user()?->canAccessGatePass())
        <a href="{{ route('gate-pass.index') }}"
           @click="sidebarOpen = false"
           class="nav-item flex items-center gap-3 px-3 py-2.5 rounded-xl mb-0.5 {{ request()->routeIs('gate-pass.*') ? 'active-glow' : 'inactive' }}"
           style="{{ request()->routeIs('gate-pass.*') ? 'background: rgba(5,158,61,0.85); color: white;' : 'color: rgba(255,255,255,0.65);' }}">
            <i class="ph-fill ph-seal-check nav-icon text-xl shrink-0"></i>
            <span class="text-sm font-medium">Gate Pass</span>
            @if(isset($pendingGatePassCount) && $pendingGatePassCount > 0)
                <span class="ml-auto text-[10px] font-bold px-2 py-0.5 rounded-full flex items-center gap-1"
                      style="{{ request()->routeIs('gate-pass.*') ? 'background: rgba(255,255,255,0.22); color: #ffffff;' : 'background: rgba(16,185,129,0.25); color: #a7f3d0; border: 1px solid rgba(16,185,129,0.4);' }}"
                      title="{{ $pendingGatePassCount }} Gate Pass menunggu otorisasi Manager">
                    <span>{{ $pendingGatePassCount }}</span>
                </span>
            @endif
        </a>
        @endif

        @if(auth()->user()?->isSuperadmin() || auth()->user()?->isAdmin() || auth()->user()?->isSupervisor() || auth()->user()?->isManager())
        <div x-data="{ open: {{ request()->routeIs('laporan.*') ? 'true' : 'false' }} }" class="mb-0.5">
            <button type="button"
                    @click="open = !open"
                    class="w-full nav-item flex items-center gap-3 px-3 py-2.5 rounded-xl transition-all {{ request()->routeIs('laporan.*') ? 'active-glow' : 'inactive' }}"
                    style="{{ request()->routeIs('laporan.*') ? 'background: rgba(5,158,61,0.85); color: white;' : 'color: rgba(255,255,255,0.65);' }}">
                <i class="ph-fill ph-file-text nav-icon text-xl shrink-0"></i>
                <span class="text-sm font-medium">Laporan</span>
                <i class="ph-bold ph-caret-down ml-auto text-xs transition-transform duration-200" :class="open ? 'rotate-180' : ''"></i>
            </button>

            <div x-cloak x-show="open" x-transition class="mt-1 ml-4 pl-3 space-y-0.5" style="border-left: 1px solid rgba(255,255,255,0.16);">
                <a href="{{ route('laporan.index') }}"
                   @click="sidebarOpen = false"
                   class="flex items-center gap-2.5 px-3 py-2 rounded-lg text-xs font-medium transition-all"
                   style="{{ request()->routeIs('laporan.index') ? 'background: rgba(255,255,255,0.16); color: #ffffff; font-weight: 700;' : 'color: rgba(255,255,255,0.65);' }}">
                    <i class="ph-bold ph-export text-sm shrink-0"></i>
                    <span>Outbound (Staging)</span>
                </a>
                <a href="{{ route('laporan.inbound') }}"
                   @click="sidebarOpen = false"
                   class="flex items-center gap-2.5 px-3 py-2 rounded-lg text-xs font-medium transition-all"
                   style="{{ request()->routeIs('laporan.inbound') ? 'background: rgba(255,255,255,0.16); color: #ffffff; font-weight: 700;' : 'color: rgba(255,255,255,0.65);' }}">
                    <i class="ph-bold ph-arrow-square-in text-sm shrink-0"></i>
                    <span>Inbound &amp; BondedZone</span>
                </a>
                <a href="{{ route('laporan.weighbridge') }}"
                   @click="sidebarOpen = false"
                   class="flex items-center gap-2.5 px-3 py-2 rounded-lg text-xs font-medium transition-all"
                   style="{{ request()->routeIs('laporan.weighbridge') ? 'background: rgba(255,255,255,0.16); color: #ffffff; font-weight: 700;' : 'color: rgba(255,255,255,0.65);' }}">
                    <i class="ph-bold ph-scales text-sm shrink-0"></i>
                    <span>Weighbridge (WB)</span>
                </a>
                <a href="{{ route('laporan.gate-entry') }}"
                   @click="sidebarOpen = false"
                   class="flex items-center gap-2.5 px-3 py-2 rounded-lg text-xs font-medium transition-all"
                   style="{{ request()->routeIs('laporan.gate-entry') ? 'background: rgba(255,255,255,0.16); color: #ffffff; font-weight: 700;' : 'color: rgba(255,255,255,0.65);' }}">
                    <i class="ph-bold ph-truck text-sm shrink-0"></i>
                    <span>Gate Entry (Security)</span>
                </a>
            </div>
        </div>
        @endif

        <a href="{{ route('guide.index') }}"
           @click="sidebarOpen = false"
           class="nav-item flex items-center gap-3 px-3 py-2.5 rounded-xl mb-0.5 {{ request()->routeIs('guide.*') ? 'active-glow' : 'inactive' }}"
           style="{{ request()->routeIs('guide.*') ? 'background: rgba(5,158,61,0.85); color: white;' : 'color: rgba(255,255,255,0.65);' }}">
            <i class="ph-fill ph-book-open-text nav-icon text-xl shrink-0"></i>
            <span class="text-sm font-medium">Tata Cara Penggunaan</span>
            @if(request()->routeIs('guide.*'))
                <div class="ml-auto w-1.5 h-1.5 rounded-full bg-white/80"></div>
            @endif
        </a>

        <div class="my-3 mx-1" style="border-top: 1px solid rgba(255,255,255,0.07);"></div>
        <p class="px-3 pb-2 text-[9px] font-bold uppercase tracking-[0.15em]" style="color: rgba(255,255,255,0.35);">Otorisasi &amp; Kontrol</p>

        <!-- Petugas: HANYA SUPERADMIN -->
        @if(auth()->user()?->isSuperadmin())
        <a href="{{ route('karyawan.index') }}"
           @click="sidebarOpen = false"
           class="nav-item flex items-center gap-3 px-3 py-2.5 rounded-xl mb-0.5 {{ request()->routeIs('karyawan.*') ? 'active-glow' : 'inactive' }}"
           style="{{ request()->routeIs('karyawan.*') ? 'background: rgba(5,158,61,0.85); color: white;' : 'color: rgba(255,255,255,0.65);' }}">
            <i class="ph-fill ph-users nav-icon text-xl shrink-0"></i>
            <span class="text-sm font-medium">Petugas</span>
        </a>
        @endif

        @if(auth()->user()?->isSuperadmin() || auth()->user()?->isSupervisor() || auth()->user()?->isManager())
        <a href="{{ route('audit-logs.index') }}"
           @click="sidebarOpen = false"
           class="nav-item flex items-center gap-3 px-3 py-2.5 rounded-xl mb-0.5 {{ request()->routeIs('audit-logs.*') ? 'active-glow' : 'inactive' }}"
           style="{{ request()->routeIs('audit-logs.*') ? 'background: rgba(5,158,61,0.85); color: white;' : 'color: rgba(255,255,255,0.65);' }}">
            <i class="ph-fill ph-clock-clockwise nav-icon text-xl shrink-0"></i>
            <span class="text-sm font-medium">Audit Trail</span>
            @if(request()->routeIs('audit-logs.*'))
                <div class="ml-auto w-1.5 h-1.5 rounded-full bg-white/80"></div>
            @endif
        </a>
        @endif

        @if(auth()->user()?->isSuperadmin() || auth()->user()?->isAdmin() || auth()->user()?->isSupervisor() || auth()->user()?->isManager())
        <a href="{{ route('manual-emergency.index') }}"
           @click="sidebarOpen = false"
           class="nav-item flex items-center gap-3 px-3 py-2.5 rounded-xl mb-0.5 {{ request()->routeIs('manual-emergency.*') ? 'active-glow' : 'inactive' }}"
           style="{{ request()->routeIs('manual-emergency.*') ? 'background: rgba(217,119,6,0.9); color: white;' : 'color: rgba(255,255,255,0.65);' }}">
            <div class="nav-icon w-7 h-7 rounded-lg flex items-center justify-center shrink-0"
                 style="{{ request()->routeIs('manual-emergency.*') ? 'background: rgba(255,255,255,0.2);' : 'background: rgba(255,255,255,0.06);' }}">
                <i class="ph-bold ph-warning-circle text-sm"></i>
            </div>
            <span class="text-sm font-medium">Mode Darurat</span>
        </a>
        @endif

        @if(auth()->user()?->isSuperadmin())
        <a href="{{ route('settings.signatures.index') }}"
           @click="sidebarOpen = false"
           class="nav-item flex items-center gap-3 px-3 py-2.5 rounded-xl mb-0.5 {{ request()->routeIs('settings.signatures.*') ? 'active-glow' : 'inactive' }}"
           style="{{ request()->routeIs('settings.signatures.*') ? 'background: rgba(5,158,61,0.85); color: white;' : 'color: rgba(255,255,255,0.65);' }}">
            <i class="ph-fill ph-check-square nav-icon text-xl shrink-0"></i>
            <span class="text-sm font-medium">Persetujuan TTD User</span>
        </a>
        @else
        <a href="{{ route('signatures.index') }}"
           @click="sidebarOpen = false"
           class="nav-item flex items-center gap-3 px-3 py-2.5 rounded-xl mb-0.5 {{ request()->routeIs('signatures.*') ? 'active-glow' : 'inactive' }}"
           style="{{ request()->routeIs('signatures.*') ? 'background: rgba(5,158,61,0.85); color: white;' : 'color: rgba(255,255,255,0.65);' }}">
            <i class="ph-fill ph-pen-nib nav-icon text-xl shrink-0"></i>
            <span class="text-sm font-medium">Tanda Tangan Saya</span>
        </a>
        @endif

        @include('components.layout.sidebar-master')

        @if(auth()->user()?->canCreateShipment() || !auth()->user()?->isSecurity())
        <div class="pt-4 px-1">
            @if(auth()->user()?->canCreateShipment())
            <a href="{{ route('field-app.create') }}" target="_blank"
               class="nav-item flex items-center gap-2.5 px-3 py-3 rounded-xl border transition-all duration-300"
               style="border-color: rgba(99,195,132,0.3); background: rgba(13,89,80,0.4); color: #63c384;"
               onmouseover="this.style.background='rgba(13,89,80,0.7)'; this.style.borderColor='rgba(99,195,132,0.6)'"
               onmouseout="this.style.background='rgba(13,89,80,0.4)'; this.style.borderColor='rgba(99,195,132,0.3)'">
                <i class="ph-bold ph-device-mobile-camera text-lg nav-icon shrink-0"></i>
                <div>
                    <p class="text-xs font-bold leading-none">Field App</p>
                    <p class="text-[9px] mt-0.5" style="color: rgba(99,195,132,0.6);">Input Pengiriman</p>
                </div>
                <i class="ph-bold ph-arrow-square-out text-sm ml-auto opacity-60"></i>
            </a>
            @else
            <div class="flex items-center gap-2.5 px-3 py-2.5 rounded-xl border opacity-50 cursor-not-allowed select-none"
                 style="border-color: rgba(255,255,255,0.1); background: rgba(255,255,255,0.04); color: rgba(255,255,255,0.4);"
                 title="Hanya akun Operator & Superadmin yang dapat membuat shipment">
                <i class="ph-bold ph-device-mobile-camera text-lg shrink-0"></i>
                <div>
                    <p class="text-xs font-bold leading-none">Field App</p>
                    <p class="text-[9px] mt-0.5 text-amber-300/70">Khusus Operator</p>
                </div>
                <i class="ph-bold ph-lock-key text-xs ml-auto text-amber-300/70"></i>
            </div>
            @endif
        </div>
        @endif
    </nav>

    @include('components.layout.sidebar-user')
</aside>
