<?php

namespace App\Http\Controllers;

use App\Models\GateEntry;
use App\Models\GateGoodsType;
use App\Models\InboundEntry;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class WeighbridgeController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $tab = (string) $request->query('tab', 'pending');
        $search = trim((string) $request->query('search', ''));

        $exemptGoods = GateGoodsType::query()
            ->where('requires_wb_weighing', false)
            ->pluck('name')
            ->push('PULP')
            ->unique()
            ->values()
            ->all();

        $query = GateEntry::query()
            ->with(['wbInUser', 'wbOutUser'])
            ->whereNotIn('goods_type', $exemptGoods);

        if ($search !== '') {
            $upper = mb_strtoupper($search, 'UTF-8');
            $query->where(function ($q) use ($upper) {
                $q->where('plate_number', 'like', "%{$upper}%")
                    ->orWhere('driver_name', 'like', "%{$upper}%")
                    ->orWhere('goods_type', 'like', "%{$upper}%")
                    ->orWhere('user_category', 'like', "%{$upper}%")
                    ->orWhere('shipment_group', 'like', "%{$upper}%")
                    ->orWhere('document_no', 'like', "%{$upper}%")
                    ->orWhere('supplier_customer', 'like', "%{$upper}%");
            });
        }

        if ($tab === 'done') {
            $entries = (clone $query)
                ->whereIn('status', [
                    GateEntry::STATUS_CHECKED_IN,
                    GateEntry::STATUS_APPROVED,
                    GateEntry::STATUS_IN_PROCESS,
                    GateEntry::STATUS_READY_OUT,
                ])
                ->whereNotNull('wb_out_at')
                ->orderByDesc('wb_out_at')
                ->paginate(25)
                ->withQueryString();
        } elseif ($tab === 'history') {
            $entries = (clone $query)
                ->whereIn('status', [GateEntry::STATUS_CHECKED_OUT, GateEntry::STATUS_CANCELLED])
                ->orderByDesc('checked_out_at')
                ->orderByDesc('id')
                ->paginate(25)
                ->withQueryString();
        } else {
            $entries = (clone $query)
                ->whereIn('status', [
                    GateEntry::STATUS_CHECKED_IN,
                    GateEntry::STATUS_APPROVED,
                    GateEntry::STATUS_IN_PROCESS,
                    GateEntry::STATUS_READY_OUT,
                ])
                ->whereNull('wb_out_at')
                ->orderBy('checked_in_at')
                ->paginate(25)
                ->withQueryString();
        }

        $activeBase = GateEntry::query()
            ->whereNotIn('goods_type', $exemptGoods)
            ->whereIn('status', [
                GateEntry::STATUS_CHECKED_IN,
                GateEntry::STATUS_APPROVED,
                GateEntry::STATUS_IN_PROCESS,
                GateEntry::STATUS_READY_OUT,
            ]);

        $stats = [
            'waiting_in' => (clone $activeBase)->whereNull('wb_in_at')->count(),
            'waiting_out' => (clone $activeBase)->whereNotNull('wb_in_at')->whereNull('wb_out_at')->count(),
            'done_active' => (clone $activeBase)->whereNotNull('wb_out_at')->count(),
            'overdue_sla_count' => (clone $activeBase)
                ->whereNull('checked_out_at')
                ->where('checked_in_at', '<=', now('Asia/Jakarta')->subHours(GateEntry::slaHours()))
                ->count(),
        ];

        return view('weighbridge.index', [
            'tab' => $tab,
            'search' => $search,
            'entries' => $entries,
            'stats' => $stats,
            'canWeighBridge' => $user && ($user->isSuperadmin() || ($user->isAdmin() && $user->isInboundScope())),
        ]);
    }

    public function weighIn(Request $request, GateEntry $gateEntry): RedirectResponse
    {
        $user = $request->user();
        if (! $user || (! $user->isSuperadmin() && ! ($user->isAdmin() && $user->isInboundScope()))) {
            abort(403, 'Hanya Admin Weighbridge atau Superadmin yang berwenang mencatat Timbang In.');
        }

        if ($gateEntry->wb_in_at) {
            return back()->with('error', 'Timbang In sudah tercatat sebelumnya.');
        }

        $now = now('Asia/Jakarta');
        $gateEntry->update([
            'wb_in_at' => $now,
            'wb_in_by' => $user->id,
            'status' => $gateEntry->status === GateEntry::STATUS_CHECKED_IN ? GateEntry::STATUS_IN_PROCESS : $gateEntry->status,
            'loading_started_at' => $gateEntry->loading_started_at ?? $now,
        ]);

        \App\Models\OperationalAuditLog::record(
            'weighbridge',
            'weigh_in',
            $gateEntry,
            "Timbang In WB untuk {$gateEntry->plate_number} ({$gateEntry->goods_type})",
            [],
            $gateEntry->plate_number
        );

        return back()->with('success', "Timbang In tercatat untuk {$gateEntry->plate_number} pukul {$now->format('H:i')} WIB.");
    }

    public function weighOut(Request $request, GateEntry $gateEntry): RedirectResponse
    {
        $user = $request->user();
        if (! $user || (! $user->isSuperadmin() && ! ($user->isAdmin() && $user->isInboundScope()))) {
            abort(403, 'Hanya Admin Weighbridge atau Superadmin yang berwenang mencatat Timbang Out.');
        }

        if ($gateEntry->wb_out_at) {
            return back()->with('error', 'Timbang Out sudah tercatat sebelumnya.');
        }

        $now = now('Asia/Jakarta');
        $updates = [
            'wb_in_at' => $gateEntry->wb_in_at ?? $now,
            'wb_in_by' => $gateEntry->wb_in_by ?? $user->id,
            'wb_out_at' => $now,
            'wb_out_by' => $user->id,
            'process_finished_at' => $gateEntry->process_finished_at ?? $now,
        ];

        $bondedApproved = $gateEntry->inboundEntry?->bonded_status === InboundEntry::BONDED_APPROVED;
        if (! $gateEntry->requiresBondedApproval() || $bondedApproved) {
            $updates['status'] = GateEntry::STATUS_READY_OUT;
            $updates['ready_out_at'] = $gateEntry->ready_out_at ?? $now;
        }

        $gateEntry->update($updates);

        \App\Models\OperationalAuditLog::record(
            'weighbridge',
            'weigh_out',
            $gateEntry,
            "Timbang Out WB untuk {$gateEntry->plate_number} ({$gateEntry->goods_type})",
            [],
            $gateEntry->plate_number
        );

        return back()->with('success', "Timbang Out tercatat untuk {$gateEntry->plate_number} pukul {$now->format('H:i')} WIB.");
    }

    public function exportExcel(Request $request, \App\Services\LogisticsReportService $reportService): \Symfony\Component\HttpFoundation\StreamedResponse
    {
        $entries = $reportService->queryWeighbridge($request);

        return $reportService->exportWeighbridgeExcel($entries);
    }

    public function exportPdf(Request $request, \App\Services\LogisticsReportService $reportService): \Illuminate\Http\Response
    {
        $entries = $reportService->queryWeighbridge($request);

        return $reportService->downloadPdf('reports.weighbridge-pdf', [
            'entries' => $entries,
        ], 'Laporan_Weighbridge_SPV');
    }
}
