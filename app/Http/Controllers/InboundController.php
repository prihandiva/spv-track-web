<?php

namespace App\Http\Controllers;

use App\Models\GateEntry;
use App\Models\InboundEntry;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class InboundController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $tab = (string) $request->query('tab', 'active');
        $search = trim((string) $request->query('search', ''));

        $query = GateEntry::query()
            ->with(['inboundEntry.operator', 'inboundEntry.bondedUser', 'wbInUser', 'wbOutUser'])
            ->where(function ($q) {
                $q->where('purpose', GateEntry::PURPOSE_BONGKAR)
                    ->orWhereIn('user_category', ['RAW MATERIAL', 'RM']);
            });

        if ($search !== '') {
            $upper = mb_strtoupper($search, 'UTF-8');
            $query->where(function ($q) use ($upper) {
                $q->where('plate_number', 'like', "%{$upper}%")
                    ->orWhere('driver_name', 'like', "%{$upper}%")
                    ->orWhere('goods_type', 'like', "%{$upper}%")
                    ->orWhere('shipment_group', 'like', "%{$upper}%")
                    ->orWhere('document_no', 'like', "%{$upper}%")
                    ->orWhere('supplier_customer', 'like', "%{$upper}%");
            });
        }

        if ($tab === 'history') {
            $entries = (clone $query)
                ->whereIn('status', [GateEntry::STATUS_CHECKED_OUT, GateEntry::STATUS_CANCELLED])
                ->orderByDesc('checked_out_at')
                ->orderByDesc('id')
                ->paginate(25)
                ->withQueryString();
        } elseif ($tab === 'bonded') {
            $entries = (clone $query)
                ->whereHas('inboundEntry')
                ->orderByDesc('checked_in_at')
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
                ->orderBy('checked_in_at')
                ->paginate(25)
                ->withQueryString();
        }

        $stats = [
            'active_count' => GateEntry::query()
                ->where(fn ($q) => $q->where('purpose', GateEntry::PURPOSE_BONGKAR)->orWhereIn('user_category', ['RAW MATERIAL', 'RM']))
                ->whereIn('status', [GateEntry::STATUS_CHECKED_IN, GateEntry::STATUS_APPROVED, GateEntry::STATUS_IN_PROCESS, GateEntry::STATUS_READY_OUT])
                ->count(),
            'waiting_wb_out' => GateEntry::query()
                ->where(fn ($q) => $q->where('purpose', GateEntry::PURPOSE_BONGKAR)->orWhereIn('user_category', ['RAW MATERIAL', 'RM']))
                ->whereIn('status', [GateEntry::STATUS_CHECKED_IN, GateEntry::STATUS_APPROVED, GateEntry::STATUS_IN_PROCESS])
                ->whereNull('wb_out_at')
                ->where('goods_type', '!=', 'PULP')
                ->count(),
            'pending_bonded' => InboundEntry::query()
                ->whereIn('bonded_status', [InboundEntry::BONDED_PENDING_REVIEW, InboundEntry::BONDED_PENDING])
                ->count(),
        ];

        return view('inbound.index', [
            'tab' => $tab,
            'search' => $search,
            'entries' => $entries,
            'stats' => $stats,
            'canWeighBridge' => $user && ($user->isSuperadmin() || ($user->isAdmin() && $user->isInboundScope())),
            'canOperateInbound' => $user && ($user->isSuperadmin() || ($user->isOperator() && $user->isInboundScope())),
            'canBondedReview' => $user && ($user->isSuperadmin() || $user->isBondedZone()),
        ]);
    }

    public function storeUnloading(Request $request, GateEntry $gateEntry): RedirectResponse
    {
        $user = $request->user();
        if (! $user || (! $user->isSuperadmin() && ! ($user->isOperator() && $user->isInboundScope()))) {
            abort(403, 'Hanya Operator Inbound atau Superadmin yang berwenang mengisi data unloading.');
        }

        $existing = $gateEntry->inboundEntry;

        $validated = $request->validate([
            'po_number' => ['nullable', 'string', 'max:100'],
            'surat_jalan_no' => ['required', 'string', 'max:100'],
            'quantity' => ['required', 'string', 'max:100'],
            'seal_photo' => [$existing?->seal_photo_path ? 'nullable' : 'required', 'image', 'max:10240'],
            'surat_jalan_photo' => [$existing?->surat_jalan_photo_path ? 'nullable' : 'required', 'image', 'max:10240'],
            'truck_body_photo' => [$existing?->truck_body_photo_path ? 'nullable' : 'required', 'image', 'max:10240'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ], [
            'surat_jalan_no.required' => 'Nomor Surat Jalan wajib diisi.',
            'quantity.required' => 'Quantity wajib diisi.',
            'seal_photo.required' => 'Foto Segel Truk wajib diupload.',
            'surat_jalan_photo.required' => 'Foto Surat Jalan wajib diupload.',
            'truck_body_photo.required' => 'Foto Body Truk (Segel Bea Cukai belum disobek) wajib diupload.',
        ]);

        $sealPath = $existing?->seal_photo_path;
        if ($request->hasFile('seal_photo')) {
            $sealPath = $request->file('seal_photo')->store("inbound-evidence/{$gateEntry->id}", 'local');
        }

        $sjPath = $existing?->surat_jalan_photo_path;
        if ($request->hasFile('surat_jalan_photo')) {
            $sjPath = $request->file('surat_jalan_photo')->store("inbound-evidence/{$gateEntry->id}", 'local');
        }

        $bodyPath = $existing?->truck_body_photo_path;
        if ($request->hasFile('truck_body_photo')) {
            $bodyPath = $request->file('truck_body_photo')->store("inbound-evidence/{$gateEntry->id}", 'local');
        }

        InboundEntry::updateOrCreate(
            ['gate_entry_id' => $gateEntry->id],
            [
                'operator_id' => $user->id,
                'po_number' => $validated['po_number'] ?: $gateEntry->shipment_group,
                'surat_jalan_no' => $validated['surat_jalan_no'],
                'quantity' => $validated['quantity'],
                'seal_photo_path' => $sealPath,
                'surat_jalan_photo_path' => $sjPath,
                'truck_body_photo_path' => $bodyPath,
                'bonded_status' => InboundEntry::BONDED_PENDING_REVIEW,
                'notes' => $validated['notes'] ?? null,
            ]
        );

        $now = now('Asia/Jakarta');
        if ($gateEntry->status === GateEntry::STATUS_CHECKED_IN) {
            $gateEntry->update([
                'status' => GateEntry::STATUS_IN_PROCESS,
                'loading_started_at' => $gateEntry->loading_started_at ?? $now,
            ]);
        }

        return back()->with('success', "Data unloading & 3 foto segel/SJ untuk {$gateEntry->plate_number} berhasil disimpan. Menunggu approval BondedZone.");
    }

    public function bondedReview(Request $request, InboundEntry $inboundEntry): RedirectResponse
    {
        $user = $request->user();
        if (! $user || (! $user->isSuperadmin() && ! $user->isBondedZone())) {
            abort(403, 'Hanya role BondedZone atau Superadmin yang berwenang melakukan approval Inbound.');
        }

        $validated = $request->validate([
            'bonded_status' => ['required', 'in:approved,pending,rejected'],
            'bonded_reason' => ['required_if:bonded_status,pending,rejected', 'nullable', 'string', 'max:1000'],
        ], [
            'bonded_reason.required_if' => 'Alasan wajib diisi untuk status Pending (Merah) atau Reject (Hitam).',
        ]);

        $now = now('Asia/Jakarta');
        $inboundEntry->update([
            'bonded_status' => $validated['bonded_status'],
            'bonded_reason' => $validated['bonded_status'] === InboundEntry::BONDED_APPROVED
                ? null
                : ($validated['bonded_reason'] ?? null),
            'bonded_by' => $user->id,
            'bonded_at' => $now,
        ]);

        $gateEntry = $inboundEntry->gateEntry;
        if ($gateEntry && $validated['bonded_status'] === InboundEntry::BONDED_APPROVED) {
            $wbReady = ! $gateEntry->requiresWeighBridgeTicket() || $gateEntry->wb_out_at !== null;
            if ($wbReady && ! in_array($gateEntry->status, [GateEntry::STATUS_CHECKED_OUT, GateEntry::STATUS_CANCELLED], true)) {
                $gateEntry->update([
                    'status' => GateEntry::STATUS_READY_OUT,
                    'process_finished_at' => $gateEntry->process_finished_at ?? $now,
                    'ready_out_at' => $gateEntry->ready_out_at ?? $now,
                ]);
            }
        }

        return back()->with('success', "Status BondedZone diperbarui menjadi {$inboundEntry->bonded_meta['label']}.");
    }

    public function servePhoto(InboundEntry $inboundEntry, string $type): BinaryFileResponse
    {
        $path = match ($type) {
            'seal' => $inboundEntry->seal_photo_path,
            'surat_jalan' => $inboundEntry->surat_jalan_photo_path,
            'truck_body' => $inboundEntry->truck_body_photo_path,
            default => null,
        };

        if (! $path || ! Storage::disk('local')->exists($path)) {
            abort(404, 'Foto tidak ditemukan.');
        }

        return response()->file(Storage::disk('local')->path($path));
    }

    public function exportExcel(Request $request, \App\Services\LogisticsReportService $reportService): \Symfony\Component\HttpFoundation\StreamedResponse
    {
        $entries = $reportService->queryInbound($request);

        return $reportService->exportInboundExcel($entries);
    }

    public function exportPdf(Request $request, \App\Services\LogisticsReportService $reportService): \Illuminate\Http\Response
    {
        $entries = $reportService->queryInbound($request);

        return $reportService->downloadPdf('reports.inbound-pdf', [
            'entries' => $entries,
        ], 'Laporan_Inbound_SPV');
    }

    public function downloadEntryPdf(InboundEntry $inboundEntry): \Illuminate\Http\Response
    {
        $inboundEntry->load(['gateEntry', 'operator', 'bondedUser']);
        $entry = $inboundEntry->gateEntry;

        $slots = [
            ['label' => '1. Foto Segel Truk', 'path' => $inboundEntry->seal_photo_path],
            ['label' => '2. Foto Surat Jalan', 'path' => $inboundEntry->surat_jalan_photo_path],
            ['label' => '3. Foto Body / Segel Bea Cukai', 'path' => $inboundEntry->truck_body_photo_path],
        ];

        $photoData = array_map(function (array $slot) {
            $dataUri = null;
            if ($slot['path'] && Storage::disk('local')->exists($slot['path'])) {
                $bytes = Storage::disk('local')->get($slot['path']);
                $ext = strtolower(pathinfo($slot['path'], PATHINFO_EXTENSION) ?: 'jpeg');
                $mime = $ext === 'png' ? 'image/png' : 'image/jpeg';
                $dataUri = 'data:'.$mime.';base64,'.base64_encode($bytes);
            }

            return ['label' => $slot['label'], 'data_uri' => $dataUri];
        }, $slots);

        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('reports.inbound-entry-pdf', [
            'inbound' => $inboundEntry,
            'entry' => $entry,
            'photoData' => $photoData,
        ])->setPaper('a4', 'portrait');

        $rawPo = trim((string) ($inboundEntry->po_number ?: $entry?->shipment_group ?: ''));
        $safePo = $rawPo !== ''
            ? preg_replace('/[^A-Za-z0-9_-]/', '_', $rawPo)
            : 'Inbound_'.$inboundEntry->id;

        return $pdf->download("{$safePo}.pdf");
    }

    public function downloadEntryZip(InboundEntry $inboundEntry): BinaryFileResponse
    {
        $inboundEntry->load('gateEntry');
        $entry = $inboundEntry->gateEntry;

        $files = [
            '01_Foto_Segel_Truk' => $inboundEntry->seal_photo_path,
            '02_Foto_Surat_Jalan' => $inboundEntry->surat_jalan_photo_path,
            '03_Foto_Body_Truk_Segel_BC' => $inboundEntry->truck_body_photo_path,
        ];

        $tempDir = storage_path('app/temp');
        if (! is_dir($tempDir)) {
            mkdir($tempDir, 0755, true);
        }

        $safePlate = preg_replace('/[^A-Za-z0-9_-]/', '_', $entry->plate_number ?? 'TRUCK');
        $safeSj = preg_replace('/[^A-Za-z0-9_-]/', '_', $inboundEntry->surat_jalan_no ?? 'SJ');
        $zipPath = $tempDir."/Foto_Inbound_{$safePlate}_{$safeSj}_".uniqid().'.zip';

        $zip = new \ZipArchive;
        if ($zip->open($zipPath, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) !== true) {
            abort(500, 'Gagal membuat arsip ZIP.');
        }

        $added = 0;
        foreach ($files as $baseName => $storagePath) {
            if ($storagePath && Storage::disk('local')->exists($storagePath)) {
                $ext = pathinfo($storagePath, PATHINFO_EXTENSION) ?: 'jpg';
                $zip->addFile(Storage::disk('local')->path($storagePath), "{$baseName}.{$ext}");
                $added++;
            }
        }

        if ($added === 0) {
            $zip->addFromString('INFO.txt', 'Tidak ada foto yang tersimpan untuk data Inbound ini.');
        }

        $zip->close();

        return response()->download($zipPath, "Foto_Inbound_{$safePlate}_{$safeSj}.zip")->deleteFileAfterSend(true);
    }
}
