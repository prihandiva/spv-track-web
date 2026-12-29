<x-layout title="Audit Trail (Log Aktivitas)">
    <div class="space-y-5">
        <div class="bg-white rounded-2xl sm:rounded-3xl p-5 border border-gray-100 shadow-sm flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <h1 class="text-xl font-black text-gray-900 tracking-tight">Audit Trail &amp; Log Aktivitas Operasional</h1>
                <p class="text-xs text-gray-500 mt-1">Riwayat perubahan status, persetujuan BondedZone, timbang WB, tanda tangan Gate Pass, dan pengaturan sistem.</p>
            </div>
            <span class="px-3 py-1.5 rounded-xl bg-slate-100 text-slate-700 text-xs font-bold shrink-0">
                Total: {{ $logs->total() }} Aktivitas
            </span>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm p-4">
            <form method="GET" action="{{ route('audit-logs.index') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3 items-end">
                <div>
                    <label class="block text-[11px] font-bold text-slate-500 uppercase mb-1">Modul</label>
                    <select name="module" class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200 bg-slate-50">
                        <option value="">Semua Modul</option>
                        @foreach($modules as $mKey => $mLabel)
                            <option value="{{ $mKey }}" @selected($module === $mKey)>{{ $mLabel }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-[11px] font-bold text-slate-500 uppercase mb-1">Kata Kunci</label>
                    <input type="text" name="search" value="{{ $search }}" placeholder="Nama user, nopol, dokumen..."
                           class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200 bg-slate-50">
                </div>
                <div>
                    <label class="block text-[11px] font-bold text-slate-500 uppercase mb-1">Dari Tanggal</label>
                    <input type="date" name="date_from" value="{{ $dateFrom }}" class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200 bg-slate-50">
                </div>
                <div>
                    <label class="block text-[11px] font-bold text-slate-500 uppercase mb-1">Sampai Tanggal</label>
                    <input type="date" name="date_to" value="{{ $dateTo }}" class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200 bg-slate-50">
                </div>
                <div class="flex items-center gap-2">
                    <button type="submit" class="px-4 py-2 rounded-xl bg-spv-blue hover:bg-blue-800 text-white text-xs font-bold">Filter</button>
                    <a href="{{ route('audit-logs.index') }}" class="px-3.5 py-2 rounded-xl border border-slate-200 text-slate-600 text-xs font-semibold">Reset</a>
                </div>
            </form>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-xs">
                    <thead>
                        <tr class="bg-slate-50 border-b border-slate-200 text-[10px] font-bold uppercase tracking-wider text-slate-500">
                            <th class="px-4 py-3">Waktu (WIB)</th>
                            <th class="px-4 py-3">Pengguna &amp; Role</th>
                            <th class="px-4 py-3">Modul / Aksi</th>
                            <th class="px-4 py-3">Objek</th>
                            <th class="px-4 py-3">Keterangan</th>
                            <th class="px-4 py-3">IP</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($logs as $log)
                            <tr class="hover:bg-slate-50/70">
                                <td class="px-4 py-3 whitespace-nowrap font-mono text-[11px] text-slate-600">
                                    {{ $log->created_at?->timezone('Asia/Jakarta')->format('d/m/Y H:i:s') ?? '-' }}
                                </td>
                                <td class="px-4 py-3">
                                    <p class="font-bold text-slate-800">{{ $log->user_name ?: '-' }}</p>
                                    <p class="text-[10px] uppercase text-slate-500">{{ $log->user_role ?: '-' }}</p>
                                </td>
                                <td class="px-4 py-3 whitespace-nowrap">
                                    <span class="px-2 py-0.5 rounded bg-slate-100 text-slate-700 text-[10px] font-bold">{{ $modules[$log->module] ?? $log->module }}</span>
                                    <p class="font-mono text-[10px] text-slate-500 mt-0.5">{{ $log->action }}</p>
                                </td>
                                <td class="px-4 py-3 font-mono font-semibold text-spv-blue">
                                    {{ $log->subject_label ?: '-' }}
                                </td>
                                <td class="px-4 py-3 text-slate-700 max-w-md">
                                    <p>{{ $log->description }}</p>
                                    @if(!empty($log->metadata))
                                        <p class="text-[10px] font-mono text-slate-400 mt-0.5 break-all">{{ json_encode($log->metadata) }}</p>
                                    @endif
                                </td>
                                <td class="px-4 py-3 font-mono text-[11px] text-slate-400 whitespace-nowrap">
                                    {{ $log->ip_address ?: '-' }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-4 py-12 text-center text-slate-400">Belum ada aktivitas operasional tercatat.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($logs->hasPages())
                <div class="px-4 py-3 border-t border-slate-100">{{ $logs->links() }}</div>
            @endif
        </div>
    </div>
</x-layout>
