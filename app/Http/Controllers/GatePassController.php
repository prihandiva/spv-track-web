<?php

namespace App\Http\Controllers;

use App\Models\GatePass;
use App\Models\Shipment;
use App\Services\GatePassApprovalService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class GatePassController extends Controller
{
    /**
     * Daftar antrian & arsip Gate Pass (fokus shipment berstatus submitted).
     */
    public function index(Request $request): View
    {
        $statusFilter = (string) $request->input('status', 'all');
        $commodityFilter = strtolower((string) $request->input('commodity', 'all'));
        $search = trim((string) $request->input('search', ''));

        $baseQuery = Shipment::query()
            ->where('status', 'submitted')
            ->with(['user', 'baleInspection', 'sodiumContainerInspection', 'sodiumPickingInspection', 'yarnPicklist', 'sliverPicklist', 'productVariant', 'gatePass.approver']);

        if ($commodityFilter !== 'all' && $commodityFilter !== '') {
            $baseQuery->whereRaw('LOWER(jenis_produk) = ?', [$commodityFilter]);
        }

        if ($search !== '') {
            $baseQuery->where(function ($q) use ($search) {
                $q->where('packing_list_no', 'like', "%{$search}%")
                    ->orWhere('nomor_container_atau_plat', 'like', "%{$search}%")
                    ->orWhere('plat_nomor', 'like', "%{$search}%")
                    ->orWhere('tujuan_pengiriman', 'like', "%{$search}%")
                    ->orWhereHas('gatePass', fn ($gq) => $gq->where('gate_pass_no', 'like', "%{$search}%"));
            });
        }

        if ($statusFilter === 'pending') {
            $baseQuery->where(function ($q) {
                $q->whereDoesntHave('gatePass')
                    ->orWhereHas('gatePass', fn ($gq) => $gq->where('status', '!=', 'approved'));
            });
        } elseif ($statusFilter === 'approved') {
            $baseQuery->whereHas('gatePass', fn ($gq) => $gq->where('status', 'approved'));
        }

        $shipments = $baseQuery->latest('submitted_at')->paginate(15)->withQueryString();

        $totalSubmitted = Shipment::where('status', 'submitted')->count();
        $approvedCount = Shipment::where('status', 'submitted')
            ->whereHas('gatePass', fn ($gq) => $gq->where('status', 'approved'))
            ->count();
        $pendingCount = max(0, $totalSubmitted - $approvedCount);

        return view('gate-pass.index', compact(
            'shipments',
            'statusFilter',
            'commodityFilter',
            'search',
            'totalSubmitted',
            'approvedCount',
            'pendingCount'
        ));
    }

    /**
     * Workbench review & tanda tangan digital Gate Pass untuk sebuah shipment.
     */
    public function show(Shipment $shipment, GatePassApprovalService $service): View|RedirectResponse
    {
        if ($shipment->status !== 'submitted') {
            return redirect()->route('shipments.show', $shipment->id)
                ->with('error', 'Gate Pass hanya dapat diproses setelah staging shipment selesai dengan status Submitted.');
        }

        $shipment->load(['user', 'baleInspection', 'sodiumContainerInspection', 'sodiumPickingInspection', 'yarnPicklist.items', 'sliverPicklist', 'productVariant', 'gatePass.approver']);
        $gatePass = $shipment->gatePass;
        $defaults = $service->buildDefaultData($shipment);

        $stampDataUri = $service->resolveStampDataUri($gatePass);

        return view('gate-pass.show', compact('shipment', 'gatePass', 'defaults', 'stampDataUri'));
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

        $descriptionLines = array_values(array_filter(
            array_map('trim', preg_split('/\r\n|\r|\n/', $validated['description_text']) ?: []),
            fn ($line) => $line !== ''
        ));

        $commodity = strtolower(trim((string) ($shipment->jenis_produk ?: 'fiber')));
        $gatePass = $shipment->gatePass;

        if (! $gatePass) {
            $serial = $service->allocateNextSerial($commodity);
            $gatePass = new GatePass([
                'shipment_id' => $shipment->id,
                'commodity' => $commodity,
                'serial_prefix' => $serial['prefix'],
                'serial_number' => $serial['number'],
                'gate_pass_no' => $serial['gate_pass_no'],
            ]);
        }

        $signedAt = now('Asia/Jakarta');

        $gatePass->fill([
            'commodity' => $commodity,
            'checklist_items' => array_values($validated['checklist_items']),
            'to_recipient' => trim($validated['to_recipient']),
            'truck_no' => strtoupper(trim($validated['truck_no'])),
            'driver_name' => strtoupper(trim($validated['driver_name'])),
            'qty' => $validated['qty'] !== null ? (int) $validated['qty'] : null,
            'unit' => trim($validated['unit']),
            'description_lines' => $descriptionLines,
            'purpose' => strtoupper(trim((string) ($validated['purpose'] ?? ''))),
            'remarks' => trim((string) ($validated['remarks'] ?? '')) ?: null,
            'status' => 'approved',
            'approved_by' => $user->id,
            'approved_at' => $signedAt,
            'signer_name' => strtoupper((string) $user->nama_warehouse),
            'signer_position' => $user->posisi,
            'signer_department' => $user->departemen,
            'signer_employee_no' => $user->nomor_karyawan,
        ]);
        $gatePass->save();
        $gatePass->load('shipment.baleInspection', 'shipment.sodiumPickingInspection', 'shipment.sodiumContainerInspection');

        // Panggil Service untuk stamping QR Code approval PNG -> kembalikan metadata ke Controller
        $stampResult = $service->generateApprovalStamp($gatePass, $user, $signedAt);

        $gatePass->update([
            'qr_payload' => $stampResult['qr_payload'],
            'stamp_image_path' => $stampResult['stamp_image_path'],
            'stamp_sha256' => $stampResult['stamp_sha256'],
            'verification_token' => $stampResult['verification_token'],
        ]);

        $shipment->logActivity(
            action: 'gate_pass_approved',
            title: "Gate Pass {$gatePass->gate_pass_no} Ditandatangani",
            description: "Otorisasi digital (QR Approval) oleh {$user->nama_warehouse} ({$user->posisi})",
            changes: [
                'gate_pass_no' => ['label' => 'No. Seri Gate Pass', 'old' => '-', 'new' => $gatePass->gate_pass_no],
                'authorized_by' => ['label' => 'Authorized By', 'old' => '-', 'new' => "{$user->nama_warehouse} ({$user->nomor_karyawan})"],
            ],
            user: $user
        );

        return redirect()->route('gate-pass.preview', $shipment->id)
            ->with('success', "Gate Pass {$gatePass->gate_pass_no} berhasil ditandatangani dengan stempel QR Approval.");
    }

    /**
     * Halaman Preview & Cetak Browser (Print) dokumen Surat Jalan / Gate Pass.
     */
    public function preview(Shipment $shipment, GatePassApprovalService $service): View|RedirectResponse
    {
        if ($shipment->status !== 'submitted') {
            return redirect()->route('shipments.show', $shipment->id)
                ->with('error', 'Gate Pass hanya tersedia untuk shipment yang sudah Submitted.');
        }

        $shipment->load(['user', 'baleInspection', 'sodiumContainerInspection', 'sodiumPickingInspection', 'yarnPicklist.items', 'sliverPicklist', 'productVariant', 'gatePass.approver']);
        $gatePass = $shipment->gatePass;
        $defaults = $service->buildDefaultData($shipment);
        $stampDataUri = $service->resolveStampDataUri($gatePass);

        return view('gate-pass.document', [
            'shipment' => $shipment,
            'gatePass' => $gatePass,
            'defaults' => $defaults,
            'stampDataUri' => $stampDataUri,
            'isPdf' => false,
        ]);
    }

    /**
     * Download dokumen Surat Jalan / Gate Pass dalam format PDF (.pdf).
     */
    public function downloadPdf(Shipment $shipment, GatePassApprovalService $service)
    {
        if ($shipment->status !== 'submitted') {
            return redirect()->route('shipments.show', $shipment->id)
                ->with('error', 'Gate Pass hanya tersedia untuk shipment yang sudah Submitted.');
        }

        $shipment->load(['user', 'baleInspection', 'sodiumContainerInspection', 'sodiumPickingInspection', 'yarnPicklist.items', 'sliverPicklist', 'productVariant', 'gatePass.approver']);
        $gatePass = $shipment->gatePass;
        $defaults = $service->buildDefaultData($shipment);
        $stampDataUri = $service->resolveStampDataUri($gatePass);

        $fileCode = $gatePass?->gate_pass_no ?: ($shipment->packing_list_no ?: ('shipment-'.$shipment->id));
        $safeFileName = 'GatePass_'.preg_replace('/[^A-Za-z0-9_\-]/', '_', $fileCode).'.pdf';

        $pdf = Pdf::loadView('gate-pass.document', [
            'shipment' => $shipment,
            'gatePass' => $gatePass,
            'defaults' => $defaults,
            'stampDataUri' => $stampDataUri,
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
