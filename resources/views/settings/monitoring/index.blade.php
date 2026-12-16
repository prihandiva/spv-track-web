<x-layout :title="'Monitoring Sistem'">

    <div class="space-y-6">

        <!-- Header Hero Card -->
        <div class="bg-white rounded-2xl sm:rounded-3xl p-5 sm:p-6 border border-gray-100 shadow-[0_2px_12px_rgba(40,84,145,0.05)]">
            <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                <div class="flex items-start gap-4">
                    <div class="w-12 h-12 rounded-2xl bg-gradient-to-br from-indigo-600 to-spv-blue text-white flex items-center justify-center shadow-md shrink-0">
                        <i class="ph-bold ph-pulse text-2xl"></i>
                    </div>
                    <div>
                        <div class="flex items-center gap-2">
                            <h1 class="text-xl lg:text-2xl font-black text-gray-900 tracking-tight">Monitoring Sistem & Aktivitas Login</h1>
                            <span class="px-2.5 py-0.5 rounded-full bg-indigo-50 text-indigo-700 border border-indigo-200 text-[10px] font-bold uppercase tracking-wider">Khusus Superadmin</span>
                        </div>
                        <p class="text-xs sm:text-sm text-gray-500 mt-1">
                            Grafik harian dan riwayat audit waktu login, logout, perangkat (device/browser), serta alamat IP pengguna.
                        </p>
                    </div>
                </div>

                <!-- Timeframe Selector -->
                <div class="flex items-center gap-1.5 bg-gray-100 p-1 rounded-xl border border-gray-200/70 self-start lg:self-auto">
                    @foreach([7 => '7 Hari', 14 => '14 Hari', 30 => '30 Hari'] as $dVal => $dLabel)
                        <a href="{{ route('settings.monitoring.index', array_merge(request()->except('page'), ['days' => $dVal])) }}"
                           class="px-3 py-1.5 rounded-lg text-xs font-bold transition-all {{ $days === $dVal ? 'bg-white text-spv-blue shadow-sm' : 'text-gray-600 hover:text-gray-900' }}">
                            {{ $dLabel }}
                        </a>
                    @endforeach
                </div>
            </div>
        </div>

        <!-- Settings Tabs -->
        @include('settings.tabs', ['active' => 'monitoring'])

        <!-- KPI Summary Cards (Today WIB) -->
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="bg-white rounded-2xl p-4 sm:p-5 border border-gray-100 shadow-[0_2px_10px_rgba(40,84,145,0.04)]">
                <div class="flex items-center justify-between">
                    <span class="text-[11px] font-bold text-gray-400 uppercase tracking-wider">Login Hari Ini</span>
                    <div class="w-9 h-9 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center">
                        <i class="ph-bold ph-sign-in text-lg"></i>
                    </div>
                </div>
                <div class="text-2xl sm:text-3xl font-black text-gray-900 mt-2">{{ number_format($kpi['login_today']) }}</div>
                <div class="text-[11px] text-gray-500 mt-0.5">Sesi masuk berhasil (WIB)</div>
            </div>

            <div class="bg-white rounded-2xl p-4 sm:p-5 border border-gray-100 shadow-[0_2px_10px_rgba(40,84,145,0.04)]">
                <div class="flex items-center justify-between">
                    <span class="text-[11px] font-bold text-gray-400 uppercase tracking-wider">Logout Hari Ini</span>
                    <div class="w-9 h-9 rounded-xl bg-blue-50 text-spv-blue flex items-center justify-center">
                        <i class="ph-bold ph-sign-out text-lg"></i>
                    </div>
                </div>
                <div class="text-2xl sm:text-3xl font-black text-gray-900 mt-2">{{ number_format($kpi['logout_today']) }}</div>
                <div class="text-[11px] text-gray-500 mt-0.5">Sesi keluar tercatat (WIB)</div>
            </div>

            <div class="bg-white rounded-2xl p-4 sm:p-5 border border-gray-100 shadow-[0_2px_10px_rgba(40,84,145,0.04)]">
                <div class="flex items-center justify-between">
                    <span class="text-[11px] font-bold text-gray-400 uppercase tracking-wider">User Unik Aktif</span>
                    <div class="w-9 h-9 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center">
                        <i class="ph-bold ph-users text-lg"></i>
                    </div>
                </div>
                <div class="text-2xl sm:text-3xl font-black text-gray-900 mt-2">{{ number_format($kpi['unique_users_today']) }}</div>
                <div class="text-[11px] text-gray-500 mt-0.5">Akun berbeda hari ini</div>
            </div>

            <div class="bg-white rounded-2xl p-4 sm:p-5 border border-gray-100 shadow-[0_2px_10px_rgba(40,84,145,0.04)]">
                <div class="flex items-center justify-between">
                    <span class="text-[11px] font-bold text-gray-400 uppercase tracking-wider">Gagal Login</span>
                    <div class="w-9 h-9 rounded-xl bg-red-50 text-red-600 flex items-center justify-center">
                        <i class="ph-bold ph-warning-circle text-lg"></i>
                    </div>
                </div>
                <div class="text-2xl sm:text-3xl font-black {{ $kpi['failed_today'] > 0 ? 'text-red-600' : 'text-gray-900' }} mt-2">{{ number_format($kpi['failed_today']) }}</div>
                <div class="text-[11px] text-gray-500 mt-0.5">Percobaan ditolak hari ini</div>
            </div>
        </div>

        <!-- Charts Row -->
        <div class="grid grid-cols-1 xl:grid-cols-12 gap-6">
            <!-- Daily Bar Chart -->
            <div class="xl:col-span-8 bg-white rounded-2xl p-6 border border-gray-100 shadow-[0_2px_10px_rgba(40,84,145,0.04)]">
                <div class="flex flex-wrap items-center justify-between gap-2 mb-4">
                    <div>
                        <h3 class="text-sm font-bold text-gray-900">Grafik Aktivitas Harian ({{ $days }} Hari Terakhir)</h3>
                        <p class="text-[11px] text-gray-500">Perbandingan jumlah Login, Logout, dan Gagal Login per hari (WIB).</p>
                    </div>
                </div>
                <div class="relative h-72">
                    <canvas id="dailyAuthChart"></canvas>
                </div>
            </div>

            <!-- Device Breakdown -->
            <div class="xl:col-span-4 bg-white rounded-2xl p-6 border border-gray-100 shadow-[0_2px_10px_rgba(40,84,145,0.04)] flex flex-col justify-between">
                <div>
                    <h3 class="text-sm font-bold text-gray-900">Perangkat Login ({{ $days }} Hari)</h3>
                    <p class="text-[11px] text-gray-500 mb-4">Distribusi tipe perangkat saat pengguna masuk.</p>
                </div>
                <div class="relative h-52 flex items-center justify-center">
                    @if($deviceBreakdown->isEmpty())
                        <div class="text-center text-xs text-gray-400">
                            <i class="ph-bold ph-devices text-3xl mb-1 block"></i>
                            Belum ada data login pada rentang ini.
                        </div>
                    @else
                        <canvas id="deviceBreakdownChart"></canvas>
                    @endif
                </div>
                <div class="mt-4 space-y-1.5">
                    @foreach($deviceBreakdown as $dev)
                        <div class="flex items-center justify-between text-xs px-3 py-1.5 rounded-lg bg-gray-50">
                            <span class="font-semibold text-gray-700">{{ $dev->device_type ?: 'Other' }}</span>
                            <span class="font-mono font-bold text-spv-blue">{{ number_format($dev->total) }}x</span>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        <!-- Filter & Table Card -->
        <div class="bg-white rounded-2xl border border-gray-100 shadow-[0_2px_10px_rgba(40,84,145,0.04)] overflow-hidden">

            <!-- Filters -->
            <form method="GET" action="{{ route('settings.monitoring.index') }}" class="p-5 border-b border-gray-100 bg-gray-50/60">
                <input type="hidden" name="days" value="{{ $days }}">
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3">
                    <div>
                        <label class="block text-[10px] font-bold text-gray-500 uppercase mb-1">Cari User / IP / Device</label>
                        <input type="text" name="search" value="{{ $search }}" placeholder="Nama, username, IP..."
                               class="w-full px-3 py-2 bg-white border border-gray-200 rounded-xl text-xs focus:ring-2 focus:ring-spv-blue focus:border-spv-blue outline-none">
                    </div>
                    <div>
                        <label class="block text-[10px] font-bold text-gray-500 uppercase mb-1">Aktivitas</label>
                        <select name="event" class="w-full px-3 py-2 bg-white border border-gray-200 rounded-xl text-xs focus:ring-2 focus:ring-spv-blue outline-none">
                            <option value="all" {{ $eventFilter === 'all' ? 'selected' : '' }}>Semua Aktivitas</option>
                            <option value="login" {{ $eventFilter === 'login' ? 'selected' : '' }}>Login</option>
                            <option value="logout" {{ $eventFilter === 'logout' ? 'selected' : '' }}>Logout</option>
                            <option value="login_failed" {{ $eventFilter === 'login_failed' ? 'selected' : '' }}>Gagal Login</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-[10px] font-bold text-gray-500 uppercase mb-1">Role</label>
                        <select name="role" class="w-full px-3 py-2 bg-white border border-gray-200 rounded-xl text-xs focus:ring-2 focus:ring-spv-blue outline-none">
                            <option value="all">Semua Role</option>
                            @foreach($roles as $rKey => $rLabel)
                                <option value="{{ $rKey }}" {{ $roleFilter === $rKey ? 'selected' : '' }}>{{ $rLabel }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-[10px] font-bold text-gray-500 uppercase mb-1">Perangkat</label>
                        <select name="device_type" class="w-full px-3 py-2 bg-white border border-gray-200 rounded-xl text-xs focus:ring-2 focus:ring-spv-blue outline-none">
                            <option value="all">Semua Perangkat</option>
                            @foreach(['Desktop', 'Mobile', 'Tablet', 'Other'] as $dt)
                                <option value="{{ $dt }}" {{ $deviceFilter === $dt ? 'selected' : '' }}>{{ $dt }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-[10px] font-bold text-gray-500 uppercase mb-1">Dari Tanggal</label>
                        <input type="date" name="date_from" value="{{ $dateFrom }}"
                               class="w-full px-3 py-2 bg-white border border-gray-200 rounded-xl text-xs focus:ring-2 focus:ring-spv-blue outline-none">
                    </div>
                    <div class="flex items-end gap-2">
                        <div class="flex-1">
                            <label class="block text-[10px] font-bold text-gray-500 uppercase mb-1">Sampai</label>
                            <input type="date" name="date_to" value="{{ $dateTo }}"
                                   class="w-full px-3 py-2 bg-white border border-gray-200 rounded-xl text-xs focus:ring-2 focus:ring-spv-blue outline-none">
                        </div>
                        <button type="submit" class="px-3.5 py-2 rounded-xl bg-spv-blue hover:bg-blue-800 text-white text-xs font-bold shrink-0">
                            Filter
                        </button>
                        <a href="{{ route('settings.monitoring.index', ['days' => $days]) }}"
                           class="px-3 py-2 rounded-xl border border-gray-200 bg-white hover:bg-gray-100 text-gray-600 text-xs font-bold shrink-0" title="Reset Filter">
                            <i class="ph-bold ph-arrow-counter-clockwise"></i>
                        </a>
                    </div>
                </div>
            </form>

            <!-- Table -->
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-gray-50/80 border-b border-gray-100 text-[10px] font-bold uppercase tracking-wider text-gray-500">
                            <th class="px-6 py-3">Waktu (WIB)</th>
                            <th class="px-4 py-3">Pengguna</th>
                            <th class="px-4 py-3">Aktivitas</th>
                            <th class="px-4 py-3">Perangkat & Browser</th>
                            <th class="px-6 py-3">IP Address</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 text-xs">
                        @forelse($logs as $log)
                            @php
                                $eventBadge = match ($log->event) {
                                    'login' => ['bg-emerald-50 text-emerald-700 border-emerald-200', 'ph-sign-in', 'Login'],
                                    'logout' => ['bg-blue-50 text-spv-blue border-blue-200', 'ph-sign-out', 'Logout'],
                                    default => ['bg-red-50 text-red-700 border-red-200', 'ph-warning-circle', 'Gagal Login'],
                                };
                                $devIcon = match ($log->device_type) {
                                    'Mobile' => 'ph-device-mobile',
                                    'Tablet' => 'ph-device-tablet',
                                    default => 'ph-desktop',
                                };
                            @endphp
                            <tr class="hover:bg-gray-50/80 transition-colors">
                                <td class="px-6 py-3.5 whitespace-nowrap">
                                    <div class="font-bold text-gray-900 font-mono">
                                        {{ $log->occurred_at?->timezone('Asia/Jakarta')->format('H:i:s') }} WIB
                                    </div>
                                    <div class="text-[11px] text-gray-500">
                                        {{ $log->occurred_at?->timezone('Asia/Jakarta')->translatedFormat('d M Y') }}
                                    </div>
                                </td>
                                <td class="px-4 py-3.5">
                                    <div class="font-bold text-gray-900">{{ $log->user_name ?: '-' }}</div>
                                    <div class="flex items-center gap-1.5 mt-0.5">
                                        <span class="text-[11px] font-mono text-gray-500">{{ $log->username ? '@' . $log->username : '-' }}</span>
                                        @if($log->user_role)
                                            <span class="px-1.5 py-0.5 rounded bg-gray-100 text-gray-600 text-[10px] font-bold uppercase">{{ $log->user_role }}</span>
                                        @endif
                                    </div>
                                </td>
                                <td class="px-4 py-3.5 whitespace-nowrap">
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full border text-[11px] font-bold {{ $eventBadge[0] }}">
                                        <i class="ph-bold {{ $eventBadge[1] }}"></i>
                                        {{ $eventBadge[2] }}
                                    </span>
                                </td>
                                <td class="px-4 py-3.5">
                                    <div class="flex items-center gap-2">
                                        <span class="w-7 h-7 rounded-lg bg-gray-100 text-gray-700 flex items-center justify-center shrink-0">
                                            <i class="ph-bold {{ $devIcon }} text-sm"></i>
                                        </span>
                                        <div class="min-w-0">
                                            <div class="font-semibold text-gray-800">{{ $log->device_label ?: 'Unknown Device' }}</div>
                                            <div class="text-[10px] text-gray-400 truncate max-w-[260px]" title="{{ $log->user_agent }}">
                                                {{ $log->device_type ?: 'Other' }} &bull; {{ $log->user_agent ?: '-' }}
                                            </div>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-6 py-3.5 whitespace-nowrap font-mono text-[11px] text-gray-600">
                                    {{ $log->ip_address ?: '-' }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-6 py-12 text-center text-gray-400 text-xs">
                                    <i class="ph-bold ph-clock-counter-clockwise text-3xl mb-2 block"></i>
                                    Belum ada catatan aktivitas login/logout yang sesuai filter.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($logs->hasPages())
                <div class="px-6 py-4 border-t border-gray-100 bg-gray-50/50">
                    {{ $logs->links() }}
                </div>
            @endif
        </div>

    </div>

    @push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            if (typeof Chart === 'undefined') return;

            const ctxDaily = document.getElementById('dailyAuthChart');
            if (ctxDaily) {
                new Chart(ctxDaily, {
                    type: 'bar',
                    data: {
                        labels: @json($chartLabels),
                        datasets: [
                            {
                                label: 'Login',
                                data: @json($chartLogins),
                                backgroundColor: 'rgba(16, 185, 129, 0.85)',
                                borderRadius: 6,
                                maxBarThickness: 22,
                            },
                            {
                                label: 'Logout',
                                data: @json($chartLogouts),
                                backgroundColor: 'rgba(40, 84, 145, 0.85)',
                                borderRadius: 6,
                                maxBarThickness: 22,
                            },
                            {
                                label: 'Gagal Login',
                                data: @json($chartFailed),
                                backgroundColor: 'rgba(239, 68, 68, 0.8)',
                                borderRadius: 6,
                                maxBarThickness: 22,
                            }
                        ]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        interaction: { mode: 'index', intersect: false },
                        plugins: {
                            legend: { position: 'top', labels: { usePointStyle: true, boxWidth: 8, font: { size: 11, weight: 'bold' } } }
                        },
                        scales: {
                            x: { grid: { display: false }, ticks: { font: { size: 10 } } },
                            y: { beginAtZero: true, ticks: { precision: 0, font: { size: 10 } }, grid: { color: '#f1f5f9' } }
                        }
                    }
                });
            }

            const ctxDevice = document.getElementById('deviceBreakdownChart');
            if (ctxDevice) {
                const devLabels = @json($deviceBreakdown->pluck('device_type')->map(fn ($v) => $v ?: 'Other')->values());
                const devData = @json($deviceBreakdown->pluck('total')->values());
                new Chart(ctxDevice, {
                    type: 'doughnut',
                    data: {
                        labels: devLabels,
                        datasets: [{
                            data: devData,
                            backgroundColor: ['#285491', '#10b981', '#f59e0b', '#64748b'],
                            borderWidth: 2,
                            borderColor: '#ffffff'
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        cutout: '64%',
                        plugins: {
                            legend: { position: 'bottom', labels: { usePointStyle: true, boxWidth: 8, font: { size: 11 } } }
                        }
                    }
                });
            }
        });
    </script>
    @endpush

</x-layout>
