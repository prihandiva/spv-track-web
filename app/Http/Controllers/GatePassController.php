<?php

namespace App\Http\Controllers;

use App\Models\GatePass;
use App\Models\Shipment;
use App\Services\GatePassApprovalService;
use App\Services\StampPdfService;
use Barryvdh\DomPDF\Facade\Pdf;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Throwable;

class GatePassController extends Controller
{
    /**
     * Daftar antrian & arsip Gate Pass + checklist shipment untuk dibuat Draft Gate Pass oleh Admin.
     */
    public function index(Request $request): View
    {
        $statusFilter = (string) $request->input('status', 'all');
        $commodityFilter = strtolower((string) $request->input('commodity', 'all'));
        $search = trim((string) $request->input('search', ''));

        $baseQuery = Shipment::query()
            ->where('status', 'submitted')
            ->with(['user', 'baleInspection', 'sodiumContainerInspection', 'sodiumPickingInspection', 'yarnPicklist', 'sliverPicklist', 'productVariant', 'gatePass.approver', 'gatePasses']);

        if ($commodityFilter !== 'all' && $commodityFilter !== '') {
            $baseQuery->whereRaw('LOWER(jenis_produk) = ?', [$commodityFilter]);
        }

        if ($search !== '') {
            $baseQuery->where(function ($q) use ($search) {
                $q->where('packing_list_no', 'like', "%{$search}%")
                    ->orWhere('nomor_container_atau_plat', 'like', "%{$search}%")
                    ->orWhere('plat_nomor', 'like', "%{$search}%")
                    ->orWhere('tujuan_pengiriman', 'like', "%{$search}%")
                    ->orWhereHas('gatePass', fn ($gq) => $gq->where('gate_pass_no', 'like', "%{$search}%"))
                    ->orWhereHas('gatePasses', fn ($gq) => $gq->where('gate_pass_no', 'like', "%{$search}%"));
            });
        }

        if ($statusFilter === 'pending') {
            $baseQuery->where(function ($q) {
                $q->where(function ($sub) {
                    $sub->whereDoesntHave('gatePass')->whereDoesntHave('gatePasses');
                })->orWhereHas('gatePass', fn ($gq) => $gq->whereNotIn('status', [GatePass::STATUS_SECURITY_CHECKED, 'approved']))
                    ->orWhereHas('gatePasses', fn ($gq) => $gq->whereNotIn('status', [GatePass::STATUS_SECURITY_CHECKED, 'approved']));
            });
        } elseif ($statusFilter === 'approved') {
            $baseQuery->where(function ($q) {
                $q->whereHas('gatePass', fn ($gq) => $gq->whereIn('status', [GatePass::STATUS_AUTHORIZED, GatePass::STATUS_SECURITY_CHECKED, 'approved']))
                    ->orWhereHas('gatePasses', fn ($gq) => $gq->whereIn('status', [GatePass::STATUS_AUTHORIZED, GatePass::STATUS_SECURITY_CHECKED, 'approved']));
            });
        }

        $shipments = $baseQuery->latest('submitted_at')->paginate(15)->withQueryString();

        // Daftar shipment submitted yang belum tergabung di Gate Pass mana pun (untuk checklist Admin)
        $unassignedShipments = Shipment::query()
            ->where('status', 'submitted')
            ->whereDoesntHave('gatePasses')
            ->whereDoesntHave('gatePass')
            ->latest('submitted_at')
            ->limit(50)
            ->get();

        // Daftar Gate Pass aktif (multi-shipment)
        $gatePasses = GatePass::with(['shipments', 'approver', 'supervisorSigner', 'securitySigner'])
            ->latest('id')
            ->paginate(10, ['*'], 'gp_page')
            ->withQueryString();

        $totalSubmitted = Shipment::where('status', 'submitted')->count();
        $approvedCount = Shipment::where('status', 'submitted')
            ->where(function ($q) {
                $q->whereHas('gatePass', fn ($gq) => $gq->whereIn('status', [GatePass::STATUS_AUTHORIZED, GatePass::STATUS_SECURITY_CHECKED, 'approved']))
                    ->orWhereHas('gatePasses', fn ($gq) => $gq->whereIn('status', [GatePass::STATUS_AUTHORIZED, GatePass::STATUS_SECURITY_CHECKED, 'approved']));
            })
            ->count();
        $pendingCount = max(0, $totalSubmitted - $approvedCount);

        return view('gate-pass.index', compact(
            'shipments',
            'unassignedShipments',
            'gatePasses',
            'statusFilter',
            'commodityFilter',
            'search',
            'totalSubmitted',
            'approvedCount',
            'pendingCount'
        ));
    }

    /**
     * Admin mengelompokkan 1 atau beberapa shipment (truk & driver yang sama) menjadi Draft Gate Pass.
     */
    public function createDraft(Request $request, GatePassApprovalService $service): RedirectResponse
    {
        $validated = $request->validate([
            'shipment_ids' => ['required', 'array', 'min:1'],
            'shipment_ids.*' => ['integer', 'exists:shipments,id'],
        ], [
            'shipment_ids.required' => 'Pilih minimal 1 shipment untuk dibuatkan Draft Gate Pass.',
        ]);

        try {
            $gatePass = $service->createDraftFromShipments($validated['shipment_ids'], auth()->user());
            $firstShipmentId = $gatePass->shipments->first()?->id ?? $gatePass->shipment_id;

            return redirect()->route('gate-pass.show', $firstShipmentId)
                ->with('success', "Draft Gate Pass {$gatePass->gate_pass_no} berhasil dibuat ({$gatePass->shipments->count()} shipment). Menunggu tanda tangan Supervisor.");
        } catch (DomainException $e) {
            return redirect()->route('gate-pass.index')->with('error', $e->getMessage());
        }
    }

    /**
     * Workbench review & tanda tangan digital Gate Pass untuk sebuah shipment.
     */
    public function show(Shipment $shipment, GatePassApprovalService $service, StampPdfService $pdfService): View|RedirectResponse
    {
        if ($shipment->status !== 'submitted') {
            return redirect()->route('shipments.show', $shipment->id)
                ->with('error', 'Gate Pass hanya dapat diproses setelah staging shipment selesai dengan status Submitted.');
        }

        $shipment->load(['user', 'baleInspection', 'sodiumContainerInspection', 'sodiumPickingInspection', 'yarnPicklist.items', 'sliverPicklist', 'productVariant', 'gatePass.approver', 'gatePasses']);
        $gatePass = $shipment->resolvedGatePass();
        $gatePassShipments = $gatePass ? $gatePass->allShipments() : collect([$shipment]);
        $defaults = $service->buildDefaultDataForShipments($gatePassShipments);

        $stampDataUri = $service->resolveStampDataUri($gatePass);
        $signatureStamp = $gatePass?->signatureStamp();
        $allStamps = $pdfService->buildAllStampsForGatePass($gatePass);
        $latestStampDoc = $signatureStamp?->latestDocument;

        return view('gate-pass.show', compact(
            'shipment',
            'gatePass',
            'gatePassShipments',
            'defaults',
            'stampDataUri',
            'signatureStamp',
            'allStamps',
            'latestStampDoc'
        ));
    }

    /**
     * Tanda tangan berjenjang Gate Pass (Supervisor -> Manager -> Security).
     */
    public function signStage(Request $request, GatePass $gatePass, string $roleSlot, GatePassApprovalService $service): RedirectResponse
    {
        $user = auth()->user();
        $firstShipmentId = $gatePass->allShipments()->first()?->id ?? $gatePass->shipment_id;

        $validated = [];
        if (in_array($roleSlot, [\App\Models\SignatureStamp::ROLE_REQUESTED_ISSUED, \App\Models\SignatureStamp::ROLE_AUTHORIZED_BY], true)
            && $request->has('to_recipient')) {
            $validated = $request->validate([
                'checklist_items' => ['required', 'array', 'min:1'],
                'checklist_items.*' => ['in:'.implode(',', array_keys(GatePass::CHECKLIST_OPTIONS))],
                'to_recipient' => ['required', 'string', 'max:500'],
                'truck_no' => ['required', 'string', 'max:100'],
                'driver_name' => ['required', 'string', 'max:150'],
                'qty' => ['nullable', 'integer', 'min:0'],
                'unit' => ['required', 'string', 'max:50'],
                'description_text' => ['required', 'string', 'max:2000'],
                'purpose' => ['nullable', 'string', 'max:100'],
                'remarks' => ['nullable', 'string', 'max:1000'],
            ]);
        }

        try {
            $result = $service->signStage($gatePass, $user, $roleSlot, $validated, (string) $request->ip());
        } catch (DomainException $e) {
            return redirect()->route('gate-pass.show', $firstShipmentId)
                ->withInput()
                ->with('error', $e->getMessage());
        }

        $gp = $result['gate_pass'];
        $stamp = $result['stamp'];

        if ($roleSlot === \App\Models\SignatureStamp::ROLE_SECURITY_CHECKED && ! $result['pdf_published']) {
            return redirect()->route('gate-pass.show', $firstShipmentId)
                ->with('warning', "Security telah menandatangani Gate Pass {$gp->gate_pass_no}, namun PDF resmi belum terbit. Silakan klik Terbitkan Ulang PDF.");
        }

        return redirect()->route('gate-pass.show', $firstShipmentId)
            ->with('success', "Gate Pass {$gp->gate_pass_no} berhasil ditandatangani pada tahap {$stamp->roleLabel()}.");
    }

    /**
     * Proses Approval & Stamping QR Code oleh Superadmin (Manager) pada kotak Authorized by.
     * Alur: view -> controller -> service -> controller -> view
     */
    public function approve(Request $request, Shipment $shipment, GatePassApprovalService $service): RedirectResponse
    {
        $user = auth()->user();
        if (! $user || ! $user->canSignGatePass()) {
            return redirect()->route('gate-pass.show', $shipment->id)
                ->with('error', 'Akses ditolak: Hanya Superadmin (Manager) yang berwenang menandatangani Gate Pass.');
        }

        if ($shipment->status !== 'submitted') {
            return redirect()->route('shipments.show', $shipment->id)
                ->with('error', 'Gate Pass hanya dapat ditandatangani setelah staging selesai (status Submitted).');
        }

        if (! $user->hasCompleteSignerProfile()) {
            return redirect()->route('gate-pass.show', $shipment->id)
                ->with('error', 'Profil penandatangan Anda (Posisi, Departemen, Nomor Karyawan) belum lengkap. Silakan lengkapi di menu Pengaturan > Manajemen Pengguna terlebih dahulu.');
        }

        $shipment->load(['baleInspection', 'sodiumContainerInspection', 'sodiumPickingInspection', 'yarnPicklist.items', 'sliverPicklist', 'productVariant', 'gatePass']);

        $validated = $request->validate([
            'checklist_items' => ['required', 'array', 'min:1'],
            'checklist_items.*' => ['in:'.implode(',', array_keys(GatePass::CHECKLIST_OPTIONS))],
            'to_recipient' => ['required', 'string', 'max:500'],
            'truck_no' => ['required', 'string', 'max:100'],
            'driver_name' => ['required', 'string', 'max:150'],
            'qty' => ['nullable', 'integer', 'min:0'],
            'unit' => ['required', 'string', 'max:50'],
            'description_text' => ['required', 'string', 'max:2000'],
            'purpose' => ['nullable', 'string', 'max:100'],
            'remarks' => ['nullable', 'string', 'max:1000'],
        ], [
            'checklist_items.required' => 'Pilih minimal 1 kategori checklist Gate Pass.',
            'to_recipient.required' => 'Kolom To (Tujuan / Customer) wajib diisi.',
            'truck_no.required' => 'Nomor Truk / Kendaraan wajib diisi.',
            'driver_name.required' => 'Nama Sopir wajib diisi.',
            'unit.required' => 'Satuan (Unit) wajib diisi.',
            'description_text.required' => 'Deskripsi barang pada Gate Pass wajib diisi.',
        ]);

        try {
            $result = $service->approveGatePass($shipment, $user, $validated, (string) $request->ip());
        } catch (DomainException $e) {
            return redirect()->route('gate-pass.show', $shipment->id)
                ->withInput()
                ->with('error', $e->getMessage());
        }

        $gatePass = $result['gate_pass'];

        if (! $result['pdf_published']) {
            return redirect()->route('gate-pass.show', $shipment->id)
                ->with('warning', "Gate Pass {$gatePass->gate_pass_no} berhasil ditandatangani, namun PDF belum terbit. Silakan klik tombol Terbitkan Ulang PDF.");
        }

        return redirect()->route('gate-pass.show', $shipment->id)
            ->with('success', "Gate Pass {$gatePass->gate_pass_no} berhasil ditandatangani dan PDF resmi telah diterbitkan.");
    }

    /**
     * Coba ulang pembuatan PDF jika sebelumnya gagal (atau terbitkan versi baru untuk cetak ulang).
     */
    public function retryPdf(Shipment $shipment, StampPdfService $pdfService): RedirectResponse
    {
        $user = auth()->user();
        $gatePass = $shipment->gatePass;
        $stamp = $gatePass?->signatureStamp();

        if (! $gatePass || ! $stamp) {
            return redirect()->route('gate-pass.show', $shipment->id)
                ->with('error', 'Gate Pass belum memiliki stamp approval yang sah.');
        }

        try {
            $doc = $pdfService->publishVersion($stamp, $shipment, $user);
            $gatePass->update([
                'pdf_status' => 'published',
                'pdf_error' => null,
            ]);

            return redirect()->route('gate-pass.show', $shipment->id)
                ->with('success', "PDF resmi versi {$doc->version} berhasil diterbitkan.");
        } catch (Throwable $e) {
            $gatePass->update([
                'pdf_status' => 'failed',
                'pdf_error' => $e->getMessage(),
            ]);

            return redirect()->route('gate-pass.show', $shipment->id)
                ->with('error', 'Gagal menerbitkan PDF: '.$e->getMessage());
        }
    }

    /**
     * Halaman Preview & Cetak Browser (Print) dokumen Surat Jalan / Gate Pass.
     */
    public function preview(Shipment $shipment, GatePassApprovalService $service, StampPdfService $pdfService): View|RedirectResponse
    {
        if ($shipment->status !== 'submitted') {
            return redirect()->route('shipments.show', $shipment->id)
                ->with('error', 'Gate Pass hanya tersedia untuk shipment yang sudah Submitted.');
        }

        $shipment->load(['user', 'baleInspection', 'sodiumContainerInspection', 'sodiumPickingInspection', 'yarnPicklist.items', 'sliverPicklist', 'productVariant', 'gatePass.approver', 'gatePasses']);
        $gatePass = $shipment->resolvedGatePass();
        $gatePassShipments = $gatePass ? $gatePass->allShipments() : collect([$shipment]);
        $defaults = $service->buildDefaultDataForShipments($gatePassShipments);
        $stampData = $pdfService->buildStampViewData($gatePass?->signatureStamp());
        $allStamps = $pdfService->buildAllStampsForGatePass($gatePass);
        $stampDataUri = $stampData ? null : $service->resolveStampDataUri($gatePass);

        return view('gate-pass.document', [
            'shipment' => $shipment,
            'gatePass' => $gatePass,
            'gatePassShipments' => $gatePassShipments,
            'defaults' => $defaults,
            'stampDataUri' => $stampDataUri,
            'stampData' => $stampData,
            'allStamps' => $allStamps,
            'isPdf' => false,
        ]);
    }

    /**
     * Download dokumen Surat Jalan / Gate Pass dalam format PDF (.pdf).
     */
    public function downloadPdf(Shipment $shipment, GatePassApprovalService $service, StampPdfService $pdfService)
    {
        if ($shipment->status !== 'submitted') {
            return redirect()->route('shipments.show', $shipment->id)
                ->with('error', 'Gate Pass hanya tersedia untuk shipment yang sudah Submitted.');
        }

        $shipment->load(['user', 'baleInspection', 'sodiumContainerInspection', 'sodiumPickingInspection', 'yarnPicklist.items', 'sliverPicklist', 'productVariant', 'gatePass.approver', 'gatePasses']);
        $gatePass = $shipment->resolvedGatePass();

        if (! $gatePass || (! $gatePass->isPrintable() && ! auth()->user()?->isSuperadmin())) {
            return redirect()->route('gate-pass.show', $shipment->id)
                ->with('error', 'Dokumen hanya dapat di-preview sampai Security selesai menandatangani Gate Pass.');
        }

        $gatePassShipments = $gatePass->allShipments();
        $defaults = $service->buildDefaultDataForShipments($gatePassShipments);
        $stampData = $pdfService->buildStampViewData($gatePass?->signatureStamp());
        $allStamps = $pdfService->buildAllStampsForGatePass($gatePass);
        $stampDataUri = $stampData ? null : $service->resolveStampDataUri($gatePass);

        $fileCode = $gatePass?->gate_pass_no ?: ($shipment->packing_list_no ?: ('shipment-'.$shipment->id));
        $safeFileName = 'GatePass_'.preg_replace('/[^A-Za-z0-9_\-]/', '_', $fileCode).'.pdf';

        $pdf = Pdf::loadView('gate-pass.document', [
            'shipment' => $shipment,
            'gatePass' => $gatePass,
            'gatePassShipments' => $gatePassShipments,
            'defaults' => $defaults,
            'stampDataUri' => $stampDataUri,
            'stampData' => $stampData,
            'allStamps' => $allStamps,
            'isPdf' => true,
        ])
            ->setPaper('a4', 'portrait')
            ->setOption([
                'isRemoteEnabled' => true,
                'isHtml5ParserEnabled' => true,
                'defaultFont' => 'DejaVu Sans',
            ]);

        return $pdf->download($safeFileName);
    }

    /**
     * Halaman publik verifikasi keaslian Gate Pass via scan QR Approval (tanpa login).
     */
    public function verify(string $token, GatePassApprovalService $service): View
    {
        $cleanToken = strtoupper(trim($token));
        $gatePass = GatePass::with([
            'shipment.baleInspection',
            'shipment.sodiumPickingInspection',
            'approver',
        ])->where('verification_token', $cleanToken)->first();

        $isValid = $gatePass !== null
            && $gatePass->isApproved()
            && $gatePass->shipment !== null
            && ! $gatePass->shipment->trashed();
        $stampDataUri = $isValid ? $service->resolveStampDataUri($gatePass) : null;

        return view('gate-pass.verify', [
            'token' => $cleanToken,
            'gatePass' => $gatePass,
            'isValid' => $isValid,
            'stampDataUri' => $stampDataUri,
        ]);
    }
}
