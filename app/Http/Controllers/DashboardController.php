<?php

namespace App\Http\Controllers;

use App\Models\BannedEntry;
use App\Models\GateEntry;
use App\Models\InboundEntry;
use App\Models\Karyawan;
use App\Models\Shipment;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    // =========================================================================
    // NAMA FUNCTION : index
    // FUNGSI        : Menampilkan dashboard utama SPV-Track dengan metrik KPI dan analitik multi-periode
    // =========================================================================
    public function index(Request $request): View
    {
        $currentUser = auth()->user();
        if (! $currentUser) {
            abort(401, 'Silakan login terlebih dahulu untuk mengakses dashboard.');
        }

        $allowedTabs = $this->resolveAllowedTabs($currentUser);
        $requestedTab = (string) $request->query('tab', $allowedTabs[0]);
        $activeTab = in_array($requestedTab, $allowedTabs, true) ? $requestedTab : $allowedTabs[0];

        // Overall stats
        $totalShipments = Shipment::count();
        $totalSubmitted = Shipment::where('status', 'submitted')->count();
        $totalDraft = Shipment::where('status', 'draft')->count();
        $totalPetugas = Karyawan::where('status', 'aktif')->count();
        $successRate = $totalShipments > 0 ? round(($totalSubmitted / $totalShipments) * 100, 1) : 0;

        // Today stats
        $todayDate = Carbon::today('Asia/Jakarta');
        $todayShipments = Shipment::whereDate('tanggal_staging', $todayDate)
            ->orWhere(function ($q) use ($todayDate) {
                $q->whereNull('tanggal_staging')->whereDate('created_at', $todayDate);
            })->count();

        $todaySubmitted = Shipment::where('status', 'submitted')
            ->where(function ($q) use ($todayDate) {
                $q->whereDate('tanggal_staging', $todayDate)
                    ->orWhere(function ($sq) use ($todayDate) {
                        $sq->whereNull('tanggal_staging')->whereDate('created_at', $todayDate);
                    });
            })->count();

        // Load all shipment records with attributes for memory-efficient date, category, and lead time processing
        $allShipments = Shipment::with([
            'gatePass:id,shipment_id,status',
            'gatePasses:id,status',
        ])->select([
            'id', 'status', 'jenis_produk', 'jenis_pengiriman',
            'waktu', 'cuaca', 'warehouse_lokasi', 'tanggal_staging',
            'created_at', 'submitted_at', 'karyawan_id',
            'waktu_kedatangan_container', 'waktu_keberangkatan_container',
        ])->get();

        // Lead Time calculation (waktu akhir staging - waktu awal staging dalam jam dan menit)
        $completedWithLeadTime = $allShipments->filter(fn ($s) => $s->status === 'submitted' && ! is_null($s->lead_time_minutes));
        $leadTimes = $completedWithLeadTime->pluck('lead_time_minutes');

        $avgLeadTimeMinutes = $leadTimes->isNotEmpty() ? (int) round($leadTimes->avg()) : null;
        $fastestLeadTimeMinutes = $leadTimes->isNotEmpty() ? $leadTimes->min() : null;
        $slowestLeadTimeMinutes = $leadTimes->isNotEmpty() ? $leadTimes->max() : null;

        // Lead Time Hari Ini
        $todayCompletedWithLeadTime = $completedWithLeadTime->filter(function ($s) use ($todayDate) {
            return ($s->tanggal_staging && $s->tanggal_staging->isSameDay($todayDate))
                || ($s->created_at && $s->created_at->isSameDay($todayDate));
        });
        $todayLeadTimes = $todayCompletedWithLeadTime->pluck('lead_time_minutes');
        $todayAvgLeadTimeMinutes = $todayLeadTimes->isNotEmpty() ? (int) round($todayLeadTimes->avg()) : null;

        $leadTimeStats = [
            'avg_minutes' => $avgLeadTimeMinutes,
            'avg_formatted' => Shipment::formatDurationMinutes($avgLeadTimeMinutes),
            'fastest_minutes' => $fastestLeadTimeMinutes,
            'fastest_formatted' => Shipment::formatDurationMinutes($fastestLeadTimeMinutes),
            'slowest_minutes' => $slowestLeadTimeMinutes,
            'slowest_formatted' => Shipment::formatDurationMinutes($slowestLeadTimeMinutes),
            'today_avg_minutes' => $todayAvgLeadTimeMinutes,
            'today_avg_formatted' => Shipment::formatDurationMinutes($todayAvgLeadTimeMinutes),
            'total_measured' => $leadTimes->count(),
        ];

        // 1. Multi-Period KPI Data
        $kpiData = $this->buildMultiPeriodKpiData($allShipments, $todayDate);

        // 2. Status distribution (selaras dengan 6 status resmi OperationalStatusService)
        $opStatusCounts = [
            'draft' => 0,
            'submitted' => 0,
            'draft_gp' => 0,
            'supervisor' => 0,
            'authorized' => 0,
            'ready' => 0,
        ];
        foreach ($allShipments as $s) {
            $opKey = \App\Services\OperationalStatusService::resolveForShipment($s)['key'];
            if (array_key_exists($opKey, $opStatusCounts)) {
                $opStatusCounts[$opKey]++;
            }
        }

        $statusDistribution = [
            'submitted' => $totalSubmitted,
            'draft' => $totalDraft,
            'success_rate' => $successRate,
            'operational' => $opStatusCounts,
        ];

        // 3. Shipment Type & Product distribution
        $typeDistribution = [
            'export' => $allShipments->filter(fn ($s) => strtolower($s->jenis_pengiriman ?? '') === 'export')->count(),
            'lokal' => $allShipments->filter(fn ($s) => strtolower($s->jenis_pengiriman ?? '') === 'lokal')->count(),
            'fiber' => $allShipments->filter(fn ($s) => strtolower($s->jenis_produk ?? '') === 'fiber')->count(),
            'sodium' => $allShipments->filter(fn ($s) => strtolower($s->jenis_produk ?? '') === 'sodium')->count(),
            'yarn' => $allShipments->filter(fn ($s) => strtolower($s->jenis_produk ?? '') === 'yarn')->count(),
            'sliver' => $allShipments->filter(fn ($s) => strtolower($s->jenis_produk ?? '') === 'sliver')->count(),
        ];

        // 4. Shift & Location operational distribution
        $operationalDistribution = [
            'waktu' => [
                'pagi' => $allShipments->where('waktu', 'pagi')->count(),
                'siang' => $allShipments->where('waktu', 'siang')->count(),
                'sore' => $allShipments->where('waktu', 'sore')->count(),
                'malam' => $allShipments->where('waktu', 'malam')->count(),
            ],
            'lokasi' => [
                'atas' => $allShipments->where('warehouse_lokasi', 'atas')->count(),
                'tengah' => $allShipments->where('warehouse_lokasi', 'tengah')->count(),
                'bawah' => $allShipments->where('warehouse_lokasi', 'bawah')->count(),
            ],
            'cuaca' => [
                'kering' => $allShipments->where('cuaca', 'kering')->count(),
                'mendung' => $allShipments->where('cuaca', 'mendung')->count(),
                'hujan' => $allShipments->where('cuaca', 'hujan')->count(),
                'gerimis' => $allShipments->where('cuaca', 'gerimis')->count(),
            ],
        ];

        // 5. Top Petugas performance & individual lead time
        $topPetugas = Karyawan::where('status', 'aktif')
            ->withCount([
                'shipments as total_shipments',
                'shipments as submitted_shipments' => function ($query) {
                    $query->where('status', 'submitted');
                },
            ])
            ->orderByDesc('submitted_shipments')
            ->orderByDesc('total_shipments')
            ->take(5)
            ->get();

        $pivotMappings = DB::table('karyawan_shipment')
            ->whereIn('karyawan_id', $topPetugas->pluck('id'))
            ->get()
            ->groupBy('karyawan_id');

        foreach ($topPetugas as $p) {
            $pivotIds = $pivotMappings->get($p->id, collect())->pluck('shipment_id')->all();
            $pShipments = $allShipments->filter(function ($s) use ($p, $pivotIds) {
                return $s->karyawan_id == $p->id || in_array($s->id, $pivotIds);
            });

            $pLeadTimes = $pShipments
                ->where('status', 'submitted')
                ->map(fn ($s) => $s->lead_time_minutes)
                ->filter(fn ($v) => ! is_null($v));

            $p->avg_lead_time_minutes = $pLeadTimes->isNotEmpty() ? (int) round($pLeadTimes->avg()) : null;
            $p->avg_lead_time_formatted = Shipment::formatDurationMinutes($p->avg_lead_time_minutes);
        }

        // 5b. Operator Performance Charts & Avg Lead Time Summary (Top 10)
        $allActivePetugas = Karyawan::where('status', 'aktif')->orderBy('nama')->get();
        $allPivotMappings = DB::table('karyawan_shipment')
            ->whereIn('karyawan_id', $allActivePetugas->pluck('id'))
            ->get()
            ->groupBy('karyawan_id');

        $operatorStats = $allActivePetugas->map(function ($petugas) use ($allShipments, $allPivotMappings) {
            $pivotIds = $allPivotMappings->get($petugas->id, collect())->pluck('shipment_id')->all();
            $handled = $allShipments->filter(function ($s) use ($petugas, $pivotIds) {
                return (int) $s->karyawan_id === (int) $petugas->id || in_array($s->id, $pivotIds);
            });

            $totalHandled = $handled->count();
            $exportCount = $handled->filter(fn ($s) => strtolower((string) $s->jenis_pengiriman) === 'export')->count();
            $lokalCount = $handled->filter(fn ($s) => strtolower((string) $s->jenis_pengiriman) === 'lokal')->count();

            $leadMinutes = $handled
                ->where('status', 'submitted')
                ->map(fn ($s) => $s->lead_time_minutes)
                ->filter(fn ($v) => ! is_null($v));

            $avgLead = $leadMinutes->isNotEmpty() ? round($leadMinutes->avg(), 1) : 0.0;

            return (object) [
                'id' => $petugas->id,
                'nama' => $petugas->nama,
                'total_handled' => $totalHandled,
                'export_count' => $exportCount,
                'lokal_count' => $lokalCount,
                'avg_lead_minutes' => $avgLead,
                'avg_lead_label' => $leadMinutes->isNotEmpty() ? Shipment::formatDurationMinutes((int) round($avgLead)) : '-',
            ];
        })->filter(fn ($op) => $op->total_handled > 0)
            ->sortByDesc('total_handled')
            ->values();

        $activeOpCount = $operatorStats->count();
        $totalHandledByOps = (int) $operatorStats->sum('total_handled');
        $topOperator = $operatorStats->first();
        $top10Ops = $operatorStats->take(10);

        $operatorDashboardSummary = (object) [
            'top_operator' => $topOperator,
            'top_share_pct' => ($topOperator && $totalHandledByOps > 0) ? round(($topOperator->total_handled / $totalHandledByOps) * 100, 1) : 0.0,
            'active_count' => $activeOpCount,
            'total_master_petugas' => $allActivePetugas->count(),
            'avg_shipments_per_operator' => $activeOpCount > 0 ? round($totalHandledByOps / $activeOpCount, 1) : 0.0,
            'chart_labels' => $top10Ops->pluck('nama')->values()->all(),
            'chart_export' => $top10Ops->pluck('export_count')->values()->all(),
            'chart_lokal' => $top10Ops->pluck('lokal_count')->values()->all(),
            'chart_leading_minutes' => $top10Ops->pluck('avg_lead_minutes')->values()->all(),
            'chart_leading_labels' => $top10Ops->pluck('avg_lead_label')->values()->all(),
        ];

        // 6. Recent Shipments for table
        $recentShipments = Shipment::with(['karyawan', 'karyawans', 'user', 'gatePass', 'gatePasses'])
            ->latest()
            ->take(6)
            ->get();

        $inboundDashboard = $this->buildInboundDashboardData($todayDate);
        $gateDashboard = $this->buildGateDashboardData($todayDate);

        return view('dashboard', [
            'currentUser' => $currentUser,
            'allowedTabs' => $allowedTabs,
            'activeTab' => $activeTab,
            'inboundDashboard' => $inboundDashboard,
            'gateDashboard' => $gateDashboard,
            'totalShipments' => $totalShipments,
            'totalSubmitted' => $totalSubmitted,
            'totalDraft' => $totalDraft,
            'totalPetugas' => $totalPetugas,
            'successRate' => $successRate,
            'todayShipments' => $todayShipments,
            'todaySubmitted' => $todaySubmitted,
            'leadTimeStats' => $leadTimeStats,
            'kpiData' => $kpiData,
            'statusDistribution' => $statusDistribution,
            'typeDistribution' => $typeDistribution,
            'operationalDistribution' => $operationalDistribution,
            'topPetugas' => $topPetugas,
            'operatorDashboardSummary' => $operatorDashboardSummary,
            'shipments' => $recentShipments,
        ]);
    }

    // =========================================================================
    // NAMA FUNCTION : buildMultiPeriodKpiData
    // FUNGSI        : Membangun dataset metrik KPI multi-periode (Harian, Bulanan, Kuartalan, Tahunan)
    // =========================================================================
    protected function buildMultiPeriodKpiData($shipments, Carbon $now): array
    {
        $currentYear = $now->year;

        // Map shipments with Carbon date and lead time for quick access
        $datedShipments = $shipments->map(function ($s) {
            $date = $s->tanggal_staging
                ? Carbon::parse($s->tanggal_staging)
                : ($s->created_at ? Carbon::parse($s->created_at) : null);

            return [
                'id' => $s->id,
                'status' => $s->status,
                'date' => $date,
                'year' => $date?->year,
                'month' => $date?->month,
                'date_str' => $date?->format('Y-m-d'),
                'lead_time_minutes' => $s->lead_time_minutes,
            ];
        })->filter(fn ($item) => ! is_null($item['date']));

        // --- 1. HARIAN (Daily - 14 Days) ---
        $dailyLabels = [];
        $dailyTotals = [];
        $dailySubmitted = [];
        $dailyDrafts = [];
        $dailyRates = [];

        for ($i = 13; $i >= 0; $i--) {
            $day = $now->copy()->subDays($i);
            $dayStr = $day->format('Y-m-d');
            $dailyLabels[] = $day->translatedFormat('d M');

            $matched = $datedShipments->where('date_str', $dayStr);
            $tot = $matched->count();
            $sub = $matched->where('status', 'submitted')->count();
            $drf = $tot - $sub;
            $rate = $tot > 0 ? round(($sub / $tot) * 100, 1) : 0;

            $dailyTotals[] = $tot;
            $dailySubmitted[] = $sub;
            $dailyDrafts[] = $drf;
            $dailyRates[] = $rate;
        }

        $dailySumTotal = array_sum($dailyTotals);
        $dailySumSubmitted = array_sum($dailySubmitted);
        $dailySumDraft = array_sum($dailyDrafts);
        $dailyAvgRate = $dailySumTotal > 0 ? round(($dailySumSubmitted / $dailySumTotal) * 100, 1) : 0;
        $dailySumLeadTimes = $datedShipments->filter(fn ($item) => $item['date_str'] >= $now->copy()->subDays(13)->format('Y-m-d') && $item['status'] === 'submitted' && ! is_null($item['lead_time_minutes']))->pluck('lead_time_minutes');
        $dailyAvgLeadTime = $dailySumLeadTimes->isNotEmpty() ? (int) round($dailySumLeadTimes->avg()) : null;

        // --- 2. BULANAN (Monthly - 12 Months of Current Year) ---
        $monthNames = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
        $monthlyTotals = [];
        $monthlySubmitted = [];
        $monthlyDrafts = [];
        $monthlyRates = [];

        for ($m = 1; $m <= 12; $m++) {
            $matched = $datedShipments->where('year', $currentYear)->where('month', $m);
            $tot = $matched->count();
            $sub = $matched->where('status', 'submitted')->count();
            $drf = $tot - $sub;
            $rate = $tot > 0 ? round(($sub / $tot) * 100, 1) : 0;

            $monthlyTotals[] = $tot;
            $monthlySubmitted[] = $sub;
            $monthlyDrafts[] = $drf;
            $monthlyRates[] = $rate;
        }

        $monthlySumTotal = array_sum($monthlyTotals);
        $monthlySumSubmitted = array_sum($monthlySubmitted);
        $monthlySumDraft = array_sum($monthlyDrafts);
        $monthlyAvgRate = $monthlySumTotal > 0 ? round(($monthlySumSubmitted / $monthlySumTotal) * 100, 1) : 0;
        $monthlySumLeadTimes = $datedShipments->filter(fn ($item) => $item['year'] == $currentYear && $item['status'] === 'submitted' && ! is_null($item['lead_time_minutes']))->pluck('lead_time_minutes');
        $monthlyAvgLeadTime = $monthlySumLeadTimes->isNotEmpty() ? (int) round($monthlySumLeadTimes->avg()) : null;

        // --- 3. KUARTALAN (Quarterly - Q1..Q4 of Current Year) ---
        $quarterLabels = ['Q1 (Jan - Mar)', 'Q2 (Apr - Jun)', 'Q3 (Jul - Sep)', 'Q4 (Okt - Des)'];
        $quarterlyTotals = [];
        $quarterlySubmitted = [];
        $quarterlyDrafts = [];
        $quarterlyRates = [];

        for ($q = 1; $q <= 4; $q++) {
            $startM = ($q - 1) * 3 + 1;
            $endM = $q * 3;

            $matched = $datedShipments->where('year', $currentYear)
                ->filter(fn ($item) => $item['month'] >= $startM && $item['month'] <= $endM);

            $tot = $matched->count();
            $sub = $matched->where('status', 'submitted')->count();
            $drf = $tot - $sub;
            $rate = $tot > 0 ? round(($sub / $tot) * 100, 1) : 0;

            $quarterlyTotals[] = $tot;
            $quarterlySubmitted[] = $sub;
            $quarterlyDrafts[] = $drf;
            $quarterlyRates[] = $rate;
        }

        $quarterlySumTotal = array_sum($quarterlyTotals);
        $quarterlySumSubmitted = array_sum($quarterlySubmitted);
        $quarterlySumDraft = array_sum($quarterlyDrafts);
        $quarterlyAvgRate = $quarterlySumTotal > 0 ? round(($quarterlySumSubmitted / $quarterlySumTotal) * 100, 1) : 0;
        $quarterlySumLeadTimes = $datedShipments->filter(fn ($item) => $item['year'] == $currentYear && $item['status'] === 'submitted' && ! is_null($item['lead_time_minutes']))->pluck('lead_time_minutes');
        $quarterlyAvgLeadTime = $quarterlySumLeadTimes->isNotEmpty() ? (int) round($quarterlySumLeadTimes->avg()) : null;

        // --- 4. TAHUNAN (Yearly - 5 Years) ---
        $yearLabels = [];
        $yearlyTotals = [];
        $yearlySubmitted = [];
        $yearlyDrafts = [];
        $yearlyRates = [];

        $startYear = $currentYear - 4;
        for ($y = $startYear; $y <= $currentYear; $y++) {
            $yearLabels[] = (string) $y;
            $matched = $datedShipments->where('year', $y);
            $tot = $matched->count();
            $sub = $matched->where('status', 'submitted')->count();
            $drf = $tot - $sub;
            $rate = $tot > 0 ? round(($sub / $tot) * 100, 1) : 0;

            $yearlyTotals[] = $tot;
            $yearlySubmitted[] = $sub;
            $yearlyDrafts[] = $drf;
            $yearlyRates[] = $rate;
        }

        $yearlySumTotal = array_sum($yearlyTotals);
        $yearlySumSubmitted = array_sum($yearlySubmitted);
        $yearlySumDraft = array_sum($yearlyDrafts);
        $yearlyAvgRate = $yearlySumTotal > 0 ? round(($yearlySumSubmitted / $yearlySumTotal) * 100, 1) : 0;
        $yearlySumLeadTimes = $datedShipments->filter(fn ($item) => $item['year'] >= $startYear && $item['year'] <= $currentYear && $item['status'] === 'submitted' && ! is_null($item['lead_time_minutes']))->pluck('lead_time_minutes');
        $yearlyAvgLeadTime = $yearlySumLeadTimes->isNotEmpty() ? (int) round($yearlySumLeadTimes->avg()) : null;

        return [
            'harian' => [
                'title' => 'KPI Harian (14 Hari Terakhir)',
                'badge' => '14 Hari Terakhir',
                'labels' => $dailyLabels,
                'totals' => $dailyTotals,
                'submitted' => $dailySubmitted,
                'drafts' => $dailyDrafts,
                'rates' => $dailyRates,
                'summary' => [
                    'total' => $dailySumTotal,
                    'submitted' => $dailySumSubmitted,
                    'draft' => $dailySumDraft,
                    'rate' => $dailyAvgRate,
                    'lead_time' => Shipment::formatDurationMinutes($dailyAvgLeadTime),
                ],
            ],
            'bulanan' => [
                'title' => 'KPI Bulanan (Tahun '.$currentYear.')',
                'badge' => '12 Bulan Tahun '.$currentYear,
                'labels' => $monthNames,
                'totals' => $monthlyTotals,
                'submitted' => $monthlySubmitted,
                'drafts' => $monthlyDrafts,
                'rates' => $monthlyRates,
                'summary' => [
                    'total' => $monthlySumTotal,
                    'submitted' => $monthlySumSubmitted,
                    'draft' => $monthlySumDraft,
                    'rate' => $monthlyAvgRate,
                    'lead_time' => Shipment::formatDurationMinutes($monthlyAvgLeadTime),
                ],
            ],
            'kuartalan' => [
                'title' => 'KPI Kuartalan (Tahun '.$currentYear.')',
                'badge' => 'Q1 - Q4 Tahun '.$currentYear,
                'labels' => $quarterLabels,
                'totals' => $quarterlyTotals,
                'submitted' => $quarterlySubmitted,
                'drafts' => $quarterlyDrafts,
                'rates' => $quarterlyRates,
                'summary' => [
                    'total' => $quarterlySumTotal,
                    'submitted' => $quarterlySumSubmitted,
                    'draft' => $quarterlySumDraft,
                    'rate' => $quarterlyAvgRate,
                    'lead_time' => Shipment::formatDurationMinutes($quarterlyAvgLeadTime),
                ],
            ],
            'tahunan' => [
                'title' => 'KPI Tahunan (5 Tahun Terakhir)',
                'badge' => $startYear.' - '.$currentYear,
                'labels' => $yearLabels,
                'totals' => $yearlyTotals,
                'submitted' => $yearlySubmitted,
                'drafts' => $yearlyDrafts,
                'rates' => $yearlyRates,
                'summary' => [
                    'total' => $yearlySumTotal,
                    'submitted' => $yearlySumSubmitted,
                    'draft' => $yearlySumDraft,
                    'rate' => $yearlyAvgRate,
                    'lead_time' => Shipment::formatDurationMinutes($yearlyAvgLeadTime),
                ],
            ],
        ];
    }

    /**
     * Halaman Rincian Daftar Indikator KPI & Breakdown Shipment.
     */
    public function kpi(Request $request): View
    {
        $sopPoints = \App\Models\SopPhotoPoint::orderBy('urutan')->get();
        $totalSopCount = $sopPoints->count();

        $allShipments = Shipment::with([
            'karyawan',
            'karyawans',
            'evidenceItems.sopPhotoPoint',
            'gatePass',
            'gatePasses',
        ])->latest()->get();

        $enriched = $allShipments->map(function (Shipment $s) use ($sopPoints, $totalSopCount) {
            $applicablePoints = $sopPoints->filter(function ($pt) use ($s) {
                $jp = $pt->jenis_pengiriman ?? 'both';

                return $jp === 'both' || $jp === $s->jenis_pengiriman;
            });
            $expectedCount = $applicablePoints->count() ?: $totalSopCount;
            $coveredCount = $s->evidenceItems
                ->pluck('sop_photo_point_id')
                ->filter()
                ->unique()
                ->count();
            $complianceRate = $expectedCount > 0 ? min(100, round(($coveredCount / $expectedCount) * 100, 1)) : 0.0;
            $opStatus = \App\Services\OperationalStatusService::resolveForShipment($s);

            $s->kpi_points_count = $coveredCount;
            $s->kpi_total_points = $expectedCount;
            $s->kpi_compliance_rate = $complianceRate;
            $s->kpi_is_complete_sop = $expectedCount > 0 && $coveredCount >= $expectedCount;
            $s->kpi_op_status = $opStatus;

            return $s;
        });

        $totalShipments = $enriched->count();
        $totalSubmitted = $enriched->where('status', 'submitted')->count();
        $totalDraft = $enriched->where('status', 'draft')->count();
        $successRate = $totalShipments > 0 ? round(($totalSubmitted / $totalShipments) * 100, 1) : 0.0;

        $avgSopCompliance = $totalShipments > 0 ? round($enriched->avg('kpi_compliance_rate'), 1) : 0.0;
        $completeSopCount = $enriched->where('kpi_is_complete_sop', true)->count();

        $readyCount = $enriched->filter(fn ($s) => ($s->kpi_op_status['key'] ?? '') === 'ready')->count();
        $gatePassReadyRate = $totalSubmitted > 0 ? round(($readyCount / $totalSubmitted) * 100, 1) : 0.0;

        $leadTimes = $enriched->where('status', 'submitted')->pluck('lead_time_minutes')->filter(fn ($v) => ! is_null($v));
        $avgLeadFormatted = Shipment::formatDurationMinutes($leadTimes->isNotEmpty() ? (int) round($leadTimes->avg()) : null);
        $fastestLeadFormatted = Shipment::formatDurationMinutes($leadTimes->isNotEmpty() ? $leadTimes->min() : null);

        $kpiDefinitions = [
            [
                'code' => 'KPI-01',
                'title' => 'Tingkat Penyelesaian Staging (Submitted Rate)',
                'formula' => 'Shipment Submitted ÷ Total Seluruh Staging × 100%',
                'value' => "{$successRate}%",
                'detail' => "{$totalSubmitted} dari {$totalShipments} shipment selesai submit",
                'target' => 'Target ≥ 80%',
                'is_met' => $successRate >= 80,
                'accent' => 'border-l-spv-blue',
                'filter_key' => 'submitted',
            ],
            [
                'code' => 'KPI-02',
                'title' => 'Kepatuhan Kelengkapan Titik SOP',
                'formula' => 'Rata-rata (Titik SOP Terpenuhi ÷ Titik SOP Wajib) × 100%',
                'value' => "{$avgSopCompliance}%",
                'detail' => "{$completeSopCount} shipment lengkap 100% titik SOP",
                'target' => 'Target ≥ 95%',
                'is_met' => $avgSopCompliance >= 95,
                'accent' => 'border-l-emerald-500',
                'filter_key' => 'incomplete_sop',
            ],
            [
                'code' => 'KPI-03',
                'title' => 'Kecepatan Rata-rata Lead Time Staging',
                'formula' => 'Rata-rata durasi (Submitted At − Created At)',
                'value' => $avgLeadFormatted ?: '-',
                'detail' => 'Tercepat: '.($fastestLeadFormatted ?: '-'),
                'target' => 'Monitoring Durasi',
                'is_met' => true,
                'accent' => 'border-l-teal-600',
                'filter_key' => 'submitted',
            ],
            [
                'code' => 'KPI-04',
                'title' => 'Penyelesaian Gate Pass (Siap Kirim)',
                'formula' => 'Gate Pass TTD Security ÷ Shipment Submitted × 100%',
                'value' => "{$gatePassReadyRate}%",
                'detail' => "{$readyCount} dari {$totalSubmitted} submitted siap kirim",
                'target' => 'Target 100%',
                'is_met' => $gatePassReadyRate >= 100,
                'accent' => 'border-l-purple-600',
                'filter_key' => 'ready',
            ],
        ];

        $filter = $request->input('filter', 'all');
        $filtered = match ($filter) {
            'submitted' => $enriched->where('status', 'submitted')->values(),
            'draft' => $enriched->where('status', 'draft')->values(),
            'ready' => $enriched->filter(fn ($s) => ($s->kpi_op_status['key'] ?? '') === 'ready')->values(),
            'incomplete_sop' => $enriched->where('kpi_is_complete_sop', false)->values(),
            default => $enriched->values(),
        };

        $perPage = 15;
        $currentPage = \Illuminate\Pagination\LengthAwarePaginator::resolveCurrentPage();
        $paginated = new \Illuminate\Pagination\LengthAwarePaginator(
            $filtered->slice(($currentPage - 1) * $perPage, $perPage)->values(),
            $filtered->count(),
            $perPage,
            $currentPage,
            ['path' => \Illuminate\Pagination\LengthAwarePaginator::resolveCurrentPath(), 'query' => $request->query()]
        );

        return view('dashboard.kpi', [
            'kpiDefinitions' => $kpiDefinitions,
            'shipments' => $paginated,
            'filter' => $filter,
            'counts' => [
                'all' => $totalShipments,
                'submitted' => $totalSubmitted,
                'draft' => $totalDraft,
                'ready' => $readyCount,
                'incomplete_sop' => $enriched->where('kpi_is_complete_sop', false)->count(),
            ],
        ]);
    }

    /**
     * Determine which Dashboard tabs are accessible for the given user.
     *
     * @return list<string>
     */
    private function resolveAllowedTabs(User $user): array
    {
        if ($user->isSuperadmin() || $user->isSupervisor()) {
            return ['outbound', 'inbound', 'gate'];
        }

        if ($user->isBondedZone()) {
            return ['outbound', 'inbound'];
        }

        if ($user->isSecurity()) {
            return ['gate'];
        }

        if ($user->isAdmin() && $user->isInboundScope()) {
            return ['inbound', 'gate'];
        }

        if ($user->isInboundScope()) {
            return ['inbound'];
        }

        return ['outbound'];
    }

    private function buildInboundDashboardData(Carbon $todayDate): array
    {
        $activeStatuses = [
            GateEntry::STATUS_CHECKED_IN,
            GateEntry::STATUS_APPROVED,
            GateEntry::STATUS_IN_PROCESS,
            GateEntry::STATUS_READY_OUT,
        ];

        $inboundBase = GateEntry::query()
            ->where(fn ($q) => $q->where('purpose', GateEntry::PURPOSE_BONGKAR)->orWhereIn('user_category', ['RAW MATERIAL', 'RM']));

        $allInboundRows = (clone $inboundBase)
            ->with(['inboundEntry'])
            ->get(['id', 'status', 'goods_type', 'supplier_customer', 'checked_in_at', 'checked_out_at', 'wb_in_at', 'wb_out_at']);

        $completedDwells = $allInboundRows
            ->where('status', GateEntry::STATUS_CHECKED_OUT)
            ->filter(fn ($e) => $e->checked_in_at && $e->checked_out_at)
            ->map(fn ($e) => $e->checked_in_at->diffInMinutes($e->checked_out_at));

        $wbDurations = $allInboundRows
            ->filter(fn ($e) => $e->wb_in_at && $e->wb_out_at)
            ->map(fn ($e) => $e->wb_in_at->diffInMinutes($e->wb_out_at));

        $avgMinutes = $completedDwells->isNotEmpty() ? (int) round($completedDwells->avg()) : null;
        $avgWbMinutes = $wbDurations->isNotEmpty() ? (int) round($wbDurations->avg()) : null;

        $bondedApproved = InboundEntry::where('bonded_status', InboundEntry::BONDED_APPROVED)->count();
        $bondedPendingMerah = InboundEntry::where('bonded_status', InboundEntry::BONDED_PENDING)->count();
        $bondedRejected = InboundEntry::where('bonded_status', InboundEntry::BONDED_REJECTED)->count();
        $bondedPendingReview = InboundEntry::where('bonded_status', InboundEntry::BONDED_PENDING_REVIEW)->count();
        $totalReviewed = $bondedApproved + $bondedPendingMerah + $bondedRejected;

        $topGoods = $allInboundRows
            ->groupBy(fn ($r) => $r->goods_type ?: 'LAINNYA')
            ->map(fn ($grp) => $grp->count())
            ->sortDesc()
            ->take(6);

        $topSuppliers = $allInboundRows
            ->filter(fn ($r) => filled($r->supplier_customer))
            ->groupBy(fn ($r) => $r->supplier_customer)
            ->map(fn ($grp) => $grp->count())
            ->sortDesc()
            ->take(6);

        $slaCutoff = now('Asia/Jakarta')->subHours(GateEntry::slaHours());

        return [
            'active_count' => $allInboundRows->whereIn('status', $activeStatuses)->count(),
            'overdue_sla_count' => $allInboundRows->whereIn('status', $activeStatuses)->filter(fn ($r) => is_null($r->checked_out_at) && $r->checked_in_at && $r->checked_in_at->lte($slaCutoff))->count(),
            'today_count' => $allInboundRows->filter(fn ($r) => $r->checked_in_at && $r->checked_in_at->isSameDay($todayDate))->count(),
            'waiting_wb_out' => $allInboundRows->whereIn('status', $activeStatuses)->filter(fn ($r) => is_null($r->wb_out_at) && strtoupper((string) $r->goods_type) !== 'PULP')->count(),
            'pending_bonded' => $bondedPendingReview + $bondedPendingMerah,
            'bonded_approved' => $bondedApproved,
            'bonded_flagged' => $bondedPendingMerah + $bondedRejected,
            'bonded_approval_rate' => $totalReviewed > 0 ? round(($bondedApproved / $totalReviewed) * 100, 1) : 0,
            'completed_count' => $allInboundRows->where('status', GateEntry::STATUS_CHECKED_OUT)->count(),
            'total_count' => $allInboundRows->count(),
            'pulp_free_wb_count' => $allInboundRows->filter(fn ($r) => strtoupper((string) $r->goods_type) === 'PULP')->count(),
            'avg_wb_formatted' => $avgWbMinutes !== null ? Shipment::formatDurationMinutes($avgWbMinutes) : '-',
            'avg_dwell_formatted' => $avgMinutes !== null ? Shipment::formatDurationMinutes($avgMinutes) : '-',
            'recent' => (clone $inboundBase)->with(['inboundEntry'])->orderByDesc('checked_in_at')->take(8)->get(),
            'kpi_periods' => $this->buildMultiPeriodGateData(clone $inboundBase, $todayDate),
            'status_breakdown' => [
                'waiting_unloading' => $allInboundRows->whereIn('status', $activeStatuses)->filter(fn ($r) => is_null($r->inboundEntry))->count(),
                'pending_review' => $bondedPendingReview,
                'bonded_approved' => $bondedApproved,
                'bonded_pending' => $bondedPendingMerah,
                'bonded_rejected' => $bondedRejected,
            ],
            'top_goods' => [
                'labels' => $topGoods->keys()->values()->all(),
                'counts' => $topGoods->values()->all(),
            ],
            'top_suppliers' => [
                'labels' => $topSuppliers->keys()->values()->all(),
                'counts' => $topSuppliers->values()->all(),
            ],
            'charts' => $this->buildGateChartsData(clone $inboundBase, 'goods_type'),
        ];
    }

    private function buildGateDashboardData(Carbon $todayDate): array
    {
        $activeStatuses = [
            GateEntry::STATUS_CHECKED_IN,
            GateEntry::STATUS_APPROVED,
            GateEntry::STATUS_IN_PROCESS,
            GateEntry::STATUS_READY_OUT,
        ];

        $allRows = GateEntry::get(['id', 'status', 'user_category', 'purpose', 'goods_type', 'transporter_name', 'checked_in_at', 'checked_out_at', 'wb_in_at', 'wb_out_at']);

        $completedDwells = $allRows
            ->where('status', GateEntry::STATUS_CHECKED_OUT)
            ->filter(fn ($e) => $e->checked_in_at && $e->checked_out_at)
            ->map(fn ($e) => $e->checked_in_at->diffInMinutes($e->checked_out_at));

        $avgMinutes = $completedDwells->isNotEmpty() ? (int) round($completedDwells->avg()) : null;

        $outboundCount = $allRows->filter(fn ($r) => $r->purpose === GateEntry::PURPOSE_MUAT || strtoupper((string) $r->user_category) === 'DISPATH')->count();
        $inboundCount = $allRows->filter(fn ($r) => $r->purpose === GateEntry::PURPOSE_BONGKAR || in_array(strtoupper((string) $r->user_category), ['RAW MATERIAL', 'RM'], true))->count();
        $otherDeptCount = max(0, $allRows->count() - $outboundCount - $inboundCount);

        $waitingWbIn = $allRows->whereIn('status', $activeStatuses)
            ->filter(fn ($r) => is_null($r->wb_in_at) && strtoupper((string) $r->goods_type) !== 'PULP' && ($r->purpose === GateEntry::PURPOSE_BONGKAR || in_array(strtoupper((string) $r->user_category), ['RAW MATERIAL', 'RM'], true)))
            ->count();
        $waitingWbOut = $allRows->whereIn('status', $activeStatuses)
            ->filter(fn ($r) => ! is_null($r->wb_in_at) && is_null($r->wb_out_at) && strtoupper((string) $r->goods_type) !== 'PULP')
            ->count();

        $statusBreakdown = [
            'checked_in' => $allRows->where('status', GateEntry::STATUS_CHECKED_IN)->count(),
            'approved' => $allRows->where('status', GateEntry::STATUS_APPROVED)->count(),
            'in_process' => $allRows->where('status', GateEntry::STATUS_IN_PROCESS)->count(),
            'ready_out' => $allRows->where('status', GateEntry::STATUS_READY_OUT)->count(),
            'checked_out' => $allRows->where('status', GateEntry::STATUS_CHECKED_OUT)->count(),
            'cancelled' => $allRows->where('status', GateEntry::STATUS_CANCELLED)->count(),
        ];

        $categoryGroups = $allRows
            ->groupBy(fn ($r) => $r->user_category ?: 'LAINNYA')
            ->map(fn ($grp) => $grp->count())
            ->sortDesc()
            ->take(6);

        $purposeGroups = $allRows
            ->groupBy(fn ($r) => $r->purpose ?: 'LAINNYA')
            ->map(fn ($grp) => $grp->count())
            ->sortDesc();

        $topTransporters = $allRows
            ->filter(fn ($r) => filled($r->transporter_name))
            ->groupBy(fn ($r) => $r->transporter_name)
            ->map(fn ($grp) => $grp->count())
            ->sortDesc()
            ->take(6);

        $slaCutoff = now('Asia/Jakarta')->subHours(GateEntry::slaHours());

        return [
            'in_plant_total' => $allRows->whereIn('status', $activeStatuses)->count(),
            'overdue_sla_count' => $allRows->whereIn('status', $activeStatuses)->filter(fn ($r) => is_null($r->checked_out_at) && $r->checked_in_at && $r->checked_in_at->lte($slaCutoff))->count(),
            'waiting_count' => $allRows->whereIn('status', [GateEntry::STATUS_CHECKED_IN, GateEntry::STATUS_APPROVED])->count(),
            'ready_out_count' => $allRows->where('status', GateEntry::STATUS_READY_OUT)->count(),
            'checked_in_today' => $allRows->filter(fn ($r) => $r->checked_in_at && $r->checked_in_at->isSameDay($todayDate))->count(),
            'checked_out_today' => $allRows->where('status', GateEntry::STATUS_CHECKED_OUT)->filter(fn ($r) => $r->checked_out_at && $r->checked_out_at->isSameDay($todayDate))->count(),
            'banned_active_count' => BannedEntry::where('is_active', true)->count(),
            'total_all' => $allRows->count(),
            'outbound_count' => $outboundCount,
            'inbound_count' => $inboundCount,
            'other_dept_count' => $otherDeptCount,
            'waiting_wb_in' => $waitingWbIn,
            'waiting_wb_out' => $waitingWbOut,
            'avg_dwell_formatted' => $avgMinutes !== null ? Shipment::formatDurationMinutes($avgMinutes) : '-',
            'recent' => GateEntry::orderByDesc('checked_in_at')->take(8)->get(),
            'kpi_periods' => $this->buildMultiPeriodGateData(GateEntry::query(), $todayDate),
            'status_breakdown' => $statusBreakdown,
            'category_breakdown' => [
                'labels' => $categoryGroups->keys()->values()->all(),
                'counts' => $categoryGroups->values()->all(),
            ],
            'purpose_breakdown' => [
                'labels' => $purposeGroups->keys()->values()->all(),
                'counts' => $purposeGroups->values()->all(),
            ],
            'top_transporters' => [
                'labels' => $topTransporters->keys()->values()->all(),
                'counts' => $topTransporters->values()->all(),
            ],
            'charts' => $this->buildGateChartsData(GateEntry::query(), 'user_category'),
        ];
    }

    private function buildMultiPeriodGateData(\Illuminate\Database\Eloquent\Builder $query, Carbon $now): array
    {
        $currentYear = $now->year;
        $rows = $query->get(['status', 'checked_in_at', 'checked_out_at'])
            ->map(function ($r) {
                $date = $r->checked_in_at ? $r->checked_in_at->copy()->timezone('Asia/Jakarta') : null;
                $dwell = ($r->status === GateEntry::STATUS_CHECKED_OUT && $r->checked_in_at && $r->checked_out_at)
                    ? $r->checked_in_at->diffInMinutes($r->checked_out_at)
                    : null;

                return [
                    'status' => $r->status,
                    'date' => $date,
                    'year' => $date?->year,
                    'month' => $date?->month,
                    'date_str' => $date?->format('Y-m-d'),
                    'dwell' => $dwell,
                ];
            })
            ->filter(fn ($item) => ! is_null($item['date']));

        $summarize = function (array $labels, array $totals, array $completed, $dwellCollection, string $title, string $badge): array {
            $sumTotal = array_sum($totals);
            $sumCompleted = array_sum($completed);
            $sumActive = max(0, $sumTotal - $sumCompleted);
            $rate = $sumTotal > 0 ? round(($sumCompleted / $sumTotal) * 100, 1) : 0;
            $avgDwell = $dwellCollection->isNotEmpty() ? (int) round($dwellCollection->avg()) : null;

            return [
                'title' => $title,
                'badge' => $badge,
                'labels' => $labels,
                'totals' => $totals,
                'submitted' => $completed,
                'drafts' => array_map(fn ($t, $c) => max(0, $t - $c), $totals, $completed),
                'summary' => [
                    'total' => $sumTotal,
                    'submitted' => $sumCompleted,
                    'draft' => $sumActive,
                    'rate' => $rate,
                    'lead_time' => $avgDwell !== null ? Shipment::formatDurationMinutes($avgDwell) : '-',
                ],
            ];
        };

        // 1. Harian (14 hari terakhir)
        $dailyLabels = $dailyTotals = $dailyCompleted = [];
        $cutoff = $now->copy()->subDays(13)->format('Y-m-d');
        for ($i = 13; $i >= 0; $i--) {
            $day = $now->copy()->subDays($i);
            $dayStr = $day->format('Y-m-d');
            $dailyLabels[] = $day->translatedFormat('d M');
            $matched = $rows->where('date_str', $dayStr);
            $dailyTotals[] = $matched->count();
            $dailyCompleted[] = $matched->where('status', GateEntry::STATUS_CHECKED_OUT)->count();
        }
        $dailyDwells = $rows->filter(fn ($r) => $r['date_str'] >= $cutoff && ! is_null($r['dwell']))->pluck('dwell');

        // 2. Bulanan (12 bulan tahun berjalan)
        $monthNames = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
        $monthlyTotals = $monthlyCompleted = [];
        for ($m = 1; $m <= 12; $m++) {
            $matched = $rows->where('year', $currentYear)->where('month', $m);
            $monthlyTotals[] = $matched->count();
            $monthlyCompleted[] = $matched->where('status', GateEntry::STATUS_CHECKED_OUT)->count();
        }
        $monthlyDwells = $rows->filter(fn ($r) => $r['year'] == $currentYear && ! is_null($r['dwell']))->pluck('dwell');

        // 3. Kuartalan (Q1 - Q4)
        $quarterLabels = ['Q1 (Jan - Mar)', 'Q2 (Apr - Jun)', 'Q3 (Jul - Sep)', 'Q4 (Okt - Des)'];
        $quarterlyTotals = $quarterlyCompleted = [];
        for ($q = 1; $q <= 4; $q++) {
            $startM = ($q - 1) * 3 + 1;
            $endM = $q * 3;
            $matched = $rows->where('year', $currentYear)->filter(fn ($r) => $r['month'] >= $startM && $r['month'] <= $endM);
            $quarterlyTotals[] = $matched->count();
            $quarterlyCompleted[] = $matched->where('status', GateEntry::STATUS_CHECKED_OUT)->count();
        }

        // 4. Tahunan (5 tahun terakhir)
        $yearLabels = $yearlyTotals = $yearlyCompleted = [];
        $startYear = $currentYear - 4;
        for ($y = $startYear; $y <= $currentYear; $y++) {
            $yearLabels[] = (string) $y;
            $matched = $rows->where('year', $y);
            $yearlyTotals[] = $matched->count();
            $yearlyCompleted[] = $matched->where('status', GateEntry::STATUS_CHECKED_OUT)->count();
        }
        $yearlyDwells = $rows->filter(fn ($r) => $r['year'] >= $startYear && $r['year'] <= $currentYear && ! is_null($r['dwell']))->pluck('dwell');

        return [
            'harian' => $summarize($dailyLabels, $dailyTotals, $dailyCompleted, $dailyDwells, 'Tren Harian (14 Hari Terakhir)', '14 Hari Terakhir'),
            'bulanan' => $summarize($monthNames, $monthlyTotals, $monthlyCompleted, $monthlyDwells, 'Tren Bulanan (Tahun '.$currentYear.')', '12 Bulan Tahun '.$currentYear),
            'kuartalan' => $summarize($quarterLabels, $quarterlyTotals, $quarterlyCompleted, $monthlyDwells, 'Tren Kuartalan (Tahun '.$currentYear.')', 'Q1 - Q4 Tahun '.$currentYear),
            'tahunan' => $summarize($yearLabels, $yearlyTotals, $yearlyCompleted, $yearlyDwells, 'Tren Tahunan (5 Tahun Terakhir)', $startYear.' - '.$currentYear),
        ];
    }

    private function buildGateChartsData(\Illuminate\Database\Eloquent\Builder $query, string $groupField): array
    {
        $rows = $query->get(['checked_in_at', 'checked_out_at', 'status', 'shift', 'user_category', 'goods_type']);

        // 1. Distribusi Jam Kedatangan (00..23 WIB)
        $hourlyCounts = array_fill(0, 24, 0);
        foreach ($rows as $r) {
            if ($r->checked_in_at) {
                $hr = (int) $r->checked_in_at->copy()->timezone('Asia/Jakarta')->format('G');
                $hourlyCounts[$hr]++;
            }
        }

        // 2. Rata-rata Waktu di Dalam SPV (menit) per Kategori / Jenis Barang
        $dwellGroups = $rows
            ->filter(fn ($r) => $r->status === GateEntry::STATUS_CHECKED_OUT && $r->checked_in_at && $r->checked_out_at)
            ->groupBy(fn ($r) => $r->{$groupField} ?: 'LAINNYA')
            ->map(fn ($grp) => (int) round($grp->avg(fn ($r) => $r->checked_in_at->diffInMinutes($r->checked_out_at))))
            ->sortDesc()
            ->take(8);

        // 3. Kedatangan per Shift (DAY vs NIGHT) per Kategori / Jenis Barang
        $shiftGroups = $rows
            ->groupBy(fn ($r) => $r->{$groupField} ?: 'LAINNYA')
            ->map(fn ($grp) => [
                'total' => $grp->count(),
                'day' => $grp->where('shift', GateEntry::SHIFT_DAY)->count(),
                'night' => $grp->where('shift', GateEntry::SHIFT_NIGHT)->count(),
            ])
            ->sortByDesc('total')
            ->take(7);

        return [
            'hourly_labels' => array_map(fn ($h) => sprintf('%02d:00', $h), range(0, 23)),
            'hourly_counts' => array_values($hourlyCounts),
            'dwell_labels' => $dwellGroups->keys()->values()->all(),
            'dwell_minutes' => $dwellGroups->values()->all(),
            'shift_labels' => $shiftGroups->keys()->values()->all(),
            'shift_day' => $shiftGroups->pluck('day')->values()->all(),
            'shift_night' => $shiftGroups->pluck('night')->values()->all(),
            'total_day' => $rows->where('shift', GateEntry::SHIFT_DAY)->count(),
            'total_night' => $rows->where('shift', GateEntry::SHIFT_NIGHT)->count(),
        ];
    }
}
