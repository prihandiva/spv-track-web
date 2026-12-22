<?php

namespace App\Http\Controllers;

use App\Models\Karyawan;
use App\Models\Shipment;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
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

        return view('dashboard', [
            'currentUser' => $currentUser,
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
}
