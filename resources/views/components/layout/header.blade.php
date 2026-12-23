<header class="h-[60px] sm:h-[68px] bg-white flex items-center justify-between px-2.5 sm:px-4 lg:px-7 shrink-0 gap-1.5 sm:gap-4"
        style="border-bottom: 1px solid #e8edf3; box-shadow: 0 1px 6px rgba(40,84,145,0.06);">
    <div class="flex items-center gap-1.5 sm:gap-3 min-w-0">
        <button type="button" @click="sidebarOpen = true" class="lg:hidden p-1.5 sm:p-2 rounded-xl text-gray-500 hover:text-spv-blue hover:bg-gray-100 transition-all shrink-0" aria-label="Buka Menu">
            <i class="ph-bold ph-list text-xl sm:text-2xl"></i>
        </button>
        <div class="min-w-0">
            <h1 class="text-xs sm:text-sm lg:text-base font-bold text-gray-800 leading-tight truncate">
                {{ $title ?? (trim($__env->yieldContent('title')) ? $__env->yieldContent('title') : 'Dashboard') }}
            </h1>
            <p class="text-[10px] text-gray-400 hidden lg:block truncate">{{ $companyName ?? 'PT. South Pacific Viscose' }} &mdash; Monitoring Staging</p>
        </div>
    </div>

    <!-- Server Time (WIB) -->
    <div class="flex items-center justify-center shrink-0">
        <x-server-clock />
    </div>

    <div class="flex items-center gap-2 sm:gap-3 shrink-0">
        <div class="hidden md:flex items-center gap-2 pl-3 border-l border-gray-200">
            <div class="text-right">
                <p class="text-xs font-bold text-gray-800 leading-tight">{{ auth()->user()?->name }}</p>
                <p class="text-[10px] text-gray-400 font-medium">{{ auth()->user()?->role_display_name }}</p>
            </div>
        </div>
        <form action="{{ route('logout') }}" method="POST" class="inline">
            @csrf
            <button type="submit"
                    onclick="return confirm('Apakah Anda yakin ingin logout dari sistem?')"
                    class="flex items-center gap-1.5 text-gray-600 hover:text-red-600 hover:bg-red-50 text-xs font-bold px-2.5 sm:px-3 py-1.5 sm:py-2 rounded-xl border border-gray-200 hover:border-red-200 transition-all cursor-pointer shadow-sm"
                    title="Keluar / Logout">
                <i class="ph-bold ph-sign-out text-base text-red-500"></i>
                <span class="hidden sm:inline">Keluar</span>
            </button>
        </form>
    </div>
</header>
