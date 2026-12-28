<?php

namespace App\Http\Controllers;

use App\Models\GateEntry;
use App\Models\InboundEntry;
use App\Services\OperationalStatusService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class GuideController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        $gateStatuses = collect(GateEntry::STATUS_META)->map(function (array $meta, string $dbKey) {
            $desc = match ($dbKey) {
                GateEntry::STATUS_CHECKED_IN => 'Kendaraan baru Check-In di Pos Security; menunggu approval Admin Outbound atau Timbang In WB.',
                GateEntry::STATUS_APPROVED => 'Admin Outbound sudah memberi arahan lokasi staging; siap diambil Operator Outbound.',
                GateEntry::STATUS_IN_PROCESS => 'Sedang proses Staging (Outbound), Unloading (Inbound), atau Timbang WB.',
                GateEntry::STATUS_READY_OUT => 'Proses gudang, TTD Gate Pass / BondedZone & Timbang Out WB selesai; siap Check-Out Security.',
                GateEntry::STATUS_CHECKED_OUT => 'Kendaraan sudah resmi Check-Out meninggalkan area SPV.',
                GateEntry::STATUS_CANCELLED => 'Dibatalkan (Batal Muat / Batal Bongkar / Banned saat di dalam pabrik).',
                default => '-',
            };

            return [
                'db_table' => 'gate_entries',
                'db_status' => $dbKey,
                'label' => $meta['label'],
                'badge_class' => $meta['badge_class'],
                'dot_class' => $meta['dot_class'],
                'description' => $desc,
            ];
        })->values();

        $inboundStatuses = collect(InboundEntry::BONDED_META)->map(function (array $meta, string $dbKey) {
            $desc = match ($dbKey) {
                InboundEntry::BONDED_PENDING_REVIEW => 'Operator Inbound sudah input PO, No. Surat Jalan, Qty, & 3 foto; menunggu review BondedZone.',
                InboundEntry::BONDED_APPROVED => 'Segel & dokumen sesuai; armada boleh lanjut Timbang Out WB dan Check-Out.',
                InboundEntry::BONDED_PENDING => 'Ditunda BondedZone karena butuh klarifikasi/perbaikan (wajib disertai alasan).',
                InboundEntry::BONDED_REJECTED => 'Ditolak BondedZone karena ketidaksesuaian segel/dokumen (wajib disertai alasan).',
                default => '-',
            };

            return [
                'db_table' => 'inbound_entries',
                'db_status' => $dbKey,
                'label' => $meta['label'],
                'badge_class' => $meta['badge_class'],
                'description' => $desc,
            ];
        })->values();

        $outboundStatuses = OperationalStatusService::allDefinitions();

        $activeRoleKey = match (true) {
            $user?->isSecurity() => 'security',
            $user?->isBondedZone() => 'bondedzone',
            $user?->isSupervisor() => 'supervisor',
            $user?->isManager() => 'manager',
            $user?->isAdmin() && $user?->isInboundScope() => 'admin_inbound',
            $user?->isAdmin() => 'admin_outbound',
            $user?->isOperator() && $user?->isInboundScope() => 'operator_inbound',
            $user?->isOperator() => 'operator_outbound',
            default => 'superadmin',
        };

        return view('guide.index', [
            'currentUser' => $user,
            'activeRoleKey' => $activeRoleKey,
            'gateStatuses' => $gateStatuses,
            'inboundStatuses' => $inboundStatuses,
            'outboundStatuses' => $outboundStatuses,
        ]);
    }
}
