<?php

namespace App\Http\Controllers;

use App\Models\GateEntry;
use App\Models\GatePass;
use App\Models\InboundEntry;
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
        $area = in_array($request->input('area'), ['outbound', 'inbound', 'gate'], true)
            ? $request->input('area')
            : 'outbound';
        $rows = $this->buildBoardRows($scope, $area);
        $summary = $this->buildSummary($rows);

        return view('staging-board.index', compact('rows', 'summary', 'scope', 'area'));
    }

    public function data(Request $request): JsonResponse
    {
        $scope = $request->input('scope', 'today');
        $area = in_array($request->input('area'), ['outbound', 'inbound', 'gate'], true)
            ? $request->input('area')
            : 'outbound';
        $rows = $this->buildBoardRows($scope, $area);
        $summary = $this->buildSummary($rows);

        return response()->json([
            'area' => $area,
            'rows' => $rows,
            'summary' => $summary,
            'server_time_wib' => now('Asia/Jakarta')->format('d M Y, H:i:s').' WIB',
        ]);
    }

    protected function buildBoardRows(string $scope, string $area = 'outbound'): array
    {
        if ($area === 'inbound') {
            return $this->buildInboundRows($scope);
        }

        if ($area === 'gate') {
            return $this->buildGateRows($scope);
        }

        return $this->buildOutboundRows($scope);
    }

    protected function buildOutboundRows(string $scope): array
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
                'sla_overdue' => false,
            ];
        })->values()->all();
    }

    protected function buildInboundRows(string $scope): array
    {
        $query = GateEntry::query()
            ->with(['inboundEntry'])
            ->where(fn ($q) => $q->where('purpose', GateEntry::PURPOSE_BONGKAR)->orWhereIn('user_category', ['RAW MATERIAL', 'RM']))
            ->where(function ($q) use ($scope) {
                if ($scope === 'today') {
                    $q->whereDate('checked_in_at', now('Asia/Jakarta')->toDateString())
                        ->orWhereIn('status', [GateEntry::STATUS_CHECKED_IN, GateEntry::STATUS_APPROVED, GateEntry::STATUS_IN_PROCESS, GateEntry::STATUS_READY_OUT]);
                }
            })
            ->orderByRaw("CASE WHEN status = 'checked_out' THEN 1 ELSE 0 END ASC")
            ->latest('checked_in_at')
            ->limit(60);

        $slaHours = GateEntry::slaHours();

        return $query->get()->map(function (GateEntry $e) use ($slaHours) {
            $inb = $e->inboundEntry;
            $wbInfo = ! $e->requiresWeighBridgeTicket()
                ? 'Bebas WB'
                : ('WB: '.($e->wb_in_at?->timezone('Asia/Jakarta')->format('H:i') ?? '-').' / '.($e->wb_out_at?->timezone('Asia/Jakarta')->format('H:i') ?? '-'));

            $stepsDone = ($e->wb_in_at ? 1 : 0) + ($inb ? 1 : 0) + ($e->wb_out_at ? 1 : 0);
            $totalSteps = $e->requiresWeighBridgeTicket() ? 3 : 1;
            $progressPct = min(100, (int) round(($stepsDone / $totalSteps) * 100));

            if ($e->status === GateEntry::STATUS_CHECKED_OUT || $e->status === GateEntry::STATUS_READY_OUT) {
                $statusKey = 'ready';
            } elseif ($inb && in_array($inb->bonded_status, [InboundEntry::BONDED_PENDING, InboundEntry::BONDED_REJECTED], true)) {
                $statusKey = 'manager';
            } elseif ($inb) {
                $statusKey = 'submitted';
            } elseif ($e->wb_in_at) {
                $statusKey = 'loading';
            } else {
                $statusKey = 'waiting';
            }

            return [
                'id' => 'inb-'.$e->id,
                'shipment_no' => $inb?->po_number ?: ($e->shipment_group ?: ($e->document_no ?: '-')),
                'container_no' => $e->supplier_customer ?: '-',
                'plate_no' => $e->plate_number ?: '-',
                'driver_name' => $e->driver_name ?: '-',
                'commodity' => strtoupper((string) ($e->goods_type ?: 'RM')),
                'delivery_type' => 'INBOUND',
                'location' => $wbInfo,
                'start_time' => $e->checked_in_at?->timezone('Asia/Jakarta')->format('H:i') ?? '-',
                'end_time' => $e->checked_out_at?->timezone('Asia/Jakarta')->format('H:i') ?? ($e->wb_out_at?->timezone('Asia/Jakarta')->format('H:i') ?? '-'),
                'progress_text' => $e->dwelling_formatted,
                'progress_pct' => $progressPct,
                'gate_pass_no' => $inb?->surat_jalan_no ?: '-',
                'status_label' => $inb ? ($inb->bonded_meta['label'] ?? $e->status_meta['label']) : ($e->status_meta['label'] ?? $e->status),
                'status_key' => $statusKey,
                'sla_overdue' => $e->isOverdueSla($slaHours),
            ];
        })->values()->all();
    }

    protected function buildGateRows(string $scope): array
    {
        $query = GateEntry::query()
            ->where(function ($q) use ($scope) {
                if ($scope === 'today') {
                    $q->whereDate('checked_in_at', now('Asia/Jakarta')->toDateString())
                        ->orWhereIn('status', [GateEntry::STATUS_CHECKED_IN, GateEntry::STATUS_APPROVED, GateEntry::STATUS_IN_PROCESS, GateEntry::STATUS_READY_OUT]);
                }
            })
            ->orderByRaw("CASE WHEN status = 'checked_out' THEN 1 ELSE 0 END ASC")
            ->latest('checked_in_at')
            ->limit(60);

        $slaHours = GateEntry::slaHours();

        return $query->get()->map(function (GateEntry $e) use ($slaHours) {
            $statusKey = match ($e->status) {
                GateEntry::STATUS_READY_OUT, GateEntry::STATUS_CHECKED_OUT => 'ready',
                GateEntry::STATUS_IN_PROCESS => 'loading',
                GateEntry::STATUS_APPROVED => 'submitted',
                default => 'waiting',
            };

            $pct = match ($e->status) {
                GateEntry::STATUS_CHECKED_OUT => 100,
                GateEntry::STATUS_READY_OUT => 90,
                GateEntry::STATUS_IN_PROCESS => 60,
                GateEntry::STATUS_APPROVED => 35,
                default => 15,
            };

            return [
                'id' => 'gate-'.$e->id,
                'shipment_no' => $e->shipment_group ?: ($e->document_no ?: '#'.($e->no_antri_timbang ?: $e->id)),
                'container_no' => '#'.($e->no_antri_timbang ?: '-').' • '.$e->purpose,
                'plate_no' => $e->plate_number ?: '-',
                'driver_name' => $e->driver_name ?: '-',
                'commodity' => strtoupper((string) ($e->user_category ?: '-')),
                'delivery_type' => $e->shift,
                'location' => $e->goods_type ?: '-',
                'start_time' => $e->checked_in_at?->timezone('Asia/Jakarta')->format('H:i') ?? '-',
                'end_time' => $e->checked_out_at?->timezone('Asia/Jakarta')->format('H:i') ?? '-',
                'progress_text' => $e->dwelling_formatted,
                'progress_pct' => $pct,
                'gate_pass_no' => '-',
                'status_label' => $e->status_meta['label'] ?? $e->status,
                'status_key' => $statusKey,
                'sla_overdue' => $e->isOverdueSla($slaHours),
            ];
        })->values()->all();
    }

    protected function resolveBoardStatus(Shipment $s, ?GatePass $gp, int $uploadedCount): array
    {
        if ($gp) {
            if ($gp->isSecurityChecked()) {
                return ['TTD SECURITY', 'ready'];
            }
            if ($gp->isApproved()) {
                return ['TTD MANAGER', 'security'];
            }
            if ($gp->isSupervisorSigned()) {
                return ['TTD SUPERVISOR', 'supervisor'];
            }

            return ['DRAFT GP', 'manager'];
        }

        if ($s->status === 'submitted') {
            return ['SUBMITTED', 'submitted'];
        }

        if ($uploadedCount > 0) {
            return ['PROSES STAGING', 'loading'];
        }

        return ['DRAFT', 'waiting'];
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
