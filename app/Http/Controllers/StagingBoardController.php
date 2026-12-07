<?php

namespace App\Http\Controllers;

use App\Models\GatePass;
use App\Models\Shipment;
use App\Models\SopPhotoPoint;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StagingBoardController extends Controller
{
    public function index(Request $request): View
    {
        $scope = $request->input('scope', 'today');
        $rows = $this->buildBoardRows($scope);
        $summary = $this->buildSummary($rows);

        return view('staging-board.index', compact('rows', 'summary', 'scope'));
    }

    public function data(Request $request): JsonResponse
    {
        $scope = $request->input('scope', 'today');
        $rows = $this->buildBoardRows($scope);
        $summary = $this->buildSummary($rows);

        return response()->json([
            'rows' => $rows,
            'summary' => $summary,
            'server_time_wib' => now('Asia/Jakarta')->format('d M Y, H:i:s').' WIB',
        ]);
    }

    protected function buildBoardRows(string $scope): array
    {
        $totalSopPoints = max(1, SopPhotoPoint::count());

        $query = Shipment::query()
            ->with(['evidenceItems', 'gatePass', 'gatePasses'])
            ->where(function ($q) use ($scope) {
                if ($scope === 'today') {
                    $q->whereDate('tanggal_staging', now('Asia/Jakarta')->toDateString())
                        ->orWhere('status', 'draft');
                }
            })
            ->orderByRaw("CASE WHEN status = 'draft' THEN 0 ELSE 1 END ASC")
            ->latest('updated_at')
            ->limit(60);

        return $query->get()->map(function (Shipment $s) use ($totalSopPoints) {
            $gp = $s->resolvedGatePass();
            $uploadedCount = $s->evidenceItems->whereNotNull('sop_photo_point_id')->pluck('sop_photo_point_id')->unique()->count();
            $progressPct = min(100, (int) round(($uploadedCount / $totalSopPoints) * 100));

            [$statusLabel, $statusKey] = $this->resolveBoardStatus($s, $gp, $uploadedCount);

            $startTime = $s->waktu_kedatangan_container?->copy()->timezone('Asia/Jakarta')->format('H:i')
                ?? $s->created_at?->copy()->timezone('Asia/Jakarta')->format('H:i')
                ?? '-';

            $endTime = $s->waktu_selesai_staging?->copy()->timezone('Asia/Jakarta')->format('H:i')
                ?? $s->submitted_at?->copy()->timezone('Asia/Jakarta')->format('H:i')
                ?? '-';

            $lokasi = $s->warehouse_type === 'external'
                ? ($s->warehouse_lokasi ?: 'Gudang Eksternal')
                : ('Gudang '.ucfirst((string) ($s->warehouse_lokasi ?: '-')));

            return [
                'id' => $s->id,
                'shipment_no' => $s->packing_list_no ?: ($s->shipment_no ?: ('#'.$s->id)),
                'container_no' => ($s->nomor_container_atau_plat && $s->nomor_container_atau_plat !== '0') ? $s->nomor_container_atau_plat : '-',
                'plate_no' => $s->plat_nomor ?: '-',
                'driver_name' => $s->nama_sopir ?: '-',
                'commodity' => strtoupper((string) ($s->jenis_produk ?: 'FIBER')),
                'delivery_type' => strtoupper((string) ($s->jenis_pengiriman ?: 'EXPORT')),
                'location' => $lokasi,
                'start_time' => $startTime,
                'end_time' => $endTime,
                'progress_text' => "{$uploadedCount}/{$totalSopPoints}",
                'progress_pct' => $progressPct,
                'gate_pass_no' => $gp?->gate_pass_no ?: '-',
                'status_label' => $statusLabel,
                'status_key' => $statusKey,
            ];
        })->values()->all();
    }

    protected function resolveBoardStatus(Shipment $s, ?GatePass $gp, int $uploadedCount): array
    {
        if ($gp) {
            if ($gp->isSecurityChecked()) {
                return ['SIAP KELUAR', 'ready'];
            }
            if ($gp->isApproved()) {
                return ['MENUNGGU SECURITY', 'security'];
            }
            if ($gp->isSupervisorSigned()) {
                return ['TTD MANAGER', 'manager'];
            }

            return ['TTD SUPERVISOR', 'supervisor'];
        }

        if ($s->status === 'submitted') {
            return ['STAGING SELESAI', 'submitted'];
        }

        if ($uploadedCount > 0) {
            return ['PROSES STAGING', 'loading'];
        }

        return ['ANTRIAN / DRAFT', 'waiting'];
    }

    protected function buildSummary(array $rows): array
    {
        $col = collect($rows);

        return [
            'total' => $col->count(),
            'loading' => $col->whereIn('status_key', ['waiting', 'loading'])->count(),
            'submitted' => $col->whereIn('status_key', ['submitted', 'supervisor', 'manager', 'security'])->count(),
            'ready' => $col->where('status_key', 'ready')->count(),
        ];
    }
}
