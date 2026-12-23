@php
    $authUser = auth()->user();
    $sidebarName = $authUser?->name ?? 'Pengguna';
    $sidebarRole = $authUser?->role_display_name ?? 'Operator';
    $sidebarUsername = $authUser?->username ?? 'user';
    $sidebarRoleBadge = match($authUser?->role) {
        'superadmin' => 'bg-emerald-400/20 text-emerald-300 border-emerald-400/30',
        'admin' => 'bg-blue-400/20 text-blue-300 border-blue-400/30',
        default => 'bg-amber-400/20 text-amber-300 border-amber-400/30',
    };
    $sidebarInitials = strtoupper(substr(preg_replace('/[^a-zA-Z]/', '', $sidebarName) ?: 'SP', 0, 2));
@endphp
<div class="shrink-0 p-3" style="border-top: 1px solid rgba(255,255,255,0.07); background: rgba(0,0,0,0.15);">
    <div class="flex items-center justify-between gap-2 p-2 rounded-xl hover:bg-white/5 transition-all">
        <div class="flex items-center gap-2.5 min-w-0 flex-1">
            <div class="w-9 h-9 rounded-xl flex items-center justify-center text-xs font-bold shrink-0 shadow-sm"
                 style="background: linear-gradient(135deg, #e1f8eb, #63c384); color: #0d5950;">{{ $sidebarInitials }}</div>
            <div class="overflow-hidden min-w-0 flex-1">
                <p class="text-xs font-bold text-white truncate leading-tight">{{ $sidebarName }}</p>
                <div class="flex items-center gap-1.5 mt-1">
                    <span class="text-[9px] font-bold px-1.5 py-0.2 rounded border {{ $sidebarRoleBadge }}">{{ $sidebarRole }}</span>
                    <span class="text-[10px] text-white/40 truncate font-mono">{{ '@' . $sidebarUsername }}</span>
                </div>
            </div>
        </div>
        <form action="{{ route('logout') }}" method="POST" class="shrink-0">
            @csrf
            <button type="submit"
                    onclick="return confirm('Apakah Anda yakin ingin logout dari sistem?')"
                    class="w-8 h-8 rounded-lg flex items-center justify-center text-red-300 hover:text-white hover:bg-red-500/30 border border-red-500/20 transition-all cursor-pointer"
                    title="Keluar / Logout">
                <i class="ph-bold ph-sign-out text-base"></i>
            </button>
        </form>
    </div>
</div>
