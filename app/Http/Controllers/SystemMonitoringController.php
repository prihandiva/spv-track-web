<?php

namespace App\Http\Controllers;

use App\Models\AuthActivityLog;
use App\Models\Role;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class SystemMonitoringController extends Controller
{
    public function index(Request $request): View
    {
        $days = (int) $request->input('days', 14);
        if (! in_array($days, [7, 14, 30], true)) {
            $days = 14;
        }

        $eventFilter = $request->input('event', 'all');
        $roleFilter = $request->input('role', 'all');
        $deviceFilter = $request->input('device_type', 'all');
        $search = trim((string) $request->input('search', ''));
        $dateFrom = $request->input('date_from');
        $dateTo = $request->input('date_to');

        $tz = 'Asia/Jakarta';
        $todayStart = now($tz)->startOfDay();
        $todayEnd = now($tz)->endOfDay();

        // KPI Summary for Today (WIB)
        $todayCounts = AuthActivityLog::query()
            ->whereBetween('occurred_at', [$todayStart, $todayEnd])
            ->selectRaw("
                SUM(CASE WHEN event = 'login' THEN 1 ELSE 0 END) as login_count,
                SUM(CASE WHEN event = 'logout' THEN 1 ELSE 0 END) as logout_count,
                SUM(CASE WHEN event = 'login_failed' THEN 1 ELSE 0 END) as failed_count,
                COUNT(DISTINCT CASE WHEN event = 'login' THEN user_id END) as unique_users
            ")
            ->first();

        $kpi = [
            'login_today' => (int) ($todayCounts->login_count ?? 0),
            'logout_today' => (int) ($todayCounts->logout_count ?? 0),
            'failed_today' => (int) ($todayCounts->failed_count ?? 0),
            'unique_users_today' => (int) ($todayCounts->unique_users ?? 0),
        ];

        // Daily Chart Series (last N days)
        $chartStart = now($tz)->subDays($days - 1)->startOfDay();
        $chartEnd = now($tz)->endOfDay();

        $dailyRows = AuthActivityLog::query()
            ->whereBetween('occurred_at', [$chartStart, $chartEnd])
            ->select([
                DB::raw("DATE(occurred_at) as log_date"),
                DB::raw("SUM(CASE WHEN event = 'login' THEN 1 ELSE 0 END) as login_total"),
                DB::raw("SUM(CASE WHEN event = 'logout' THEN 1 ELSE 0 END) as logout_total"),
                DB::raw("SUM(CASE WHEN event = 'login_failed' THEN 1 ELSE 0 END) as failed_total"),
            ])
            ->groupBy('log_date')
            ->orderBy('log_date')
            ->get()
            ->keyBy('log_date');

        $chartLabels = [];
        $chartLogins = [];
        $chartLogouts = [];
        $chartFailed = [];

        for ($i = $days - 1; $i >= 0; $i--) {
            $d = now($tz)->subDays($i);
            $key = $d->format('Y-m-d');
            $row = $dailyRows->get($key);

            $chartLabels[] = $d->translatedFormat('d M');
            $chartLogins[] = (int) ($row->login_total ?? 0);
            $chartLogouts[] = (int) ($row->logout_total ?? 0);
            $chartFailed[] = (int) ($row->failed_total ?? 0);
        }

        // Device Breakdown (in selected chart period)
        $deviceBreakdown = AuthActivityLog::query()
            ->where('event', AuthActivityLog::EVENT_LOGIN)
            ->whereBetween('occurred_at', [$chartStart, $chartEnd])
            ->select('device_type', DB::raw('COUNT(*) as total'))
            ->groupBy('device_type')
            ->orderByDesc('total')
            ->get();

        // Filtered Table Query
        $query = AuthActivityLog::query()
            ->with('user:id,name,username,role')
            ->orderByDesc('occurred_at')
            ->orderByDesc('id');

        if ($eventFilter !== 'all' && in_array($eventFilter, ['login', 'logout', 'login_failed'], true)) {
            $query->where('event', $eventFilter);
        }

        if ($roleFilter !== 'all' && $roleFilter !== '') {
            $query->where('user_role', $roleFilter);
        }

        if ($deviceFilter !== 'all' && $deviceFilter !== '') {
            $query->where('device_type', $deviceFilter);
        }

        if ($dateFrom) {
            $query->where('occurred_at', '>=', Carbon::parse($dateFrom, $tz)->startOfDay());
        }
        if ($dateTo) {
            $query->where('occurred_at', '<=', Carbon::parse($dateTo, $tz)->endOfDay());
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('user_name', 'like', "%{$search}%")
                    ->orWhere('username', 'like', "%{$search}%")
                    ->orWhere('ip_address', 'like', "%{$search}%")
                    ->orWhere('device_label', 'like', "%{$search}%");
            });
        }

        $logs = $query->paginate(25)->withQueryString();
        $roles = Role::query()->orderBy('name')->pluck('display_name', 'name');

        return view('settings.monitoring.index', compact(
            'kpi',
            'days',
            'chartLabels',
            'chartLogins',
            'chartLogouts',
            'chartFailed',
            'deviceBreakdown',
            'logs',
            'roles',
            'eventFilter',
            'roleFilter',
            'deviceFilter',
            'search',
            'dateFrom',
            'dateTo'
        ));
    }
}
