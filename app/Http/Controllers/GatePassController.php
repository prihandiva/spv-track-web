<?php

namespace App\Http\Controllers;

use App\Models\GatePass;
use App\Models\Shipment;
use App\Models\SignatureStamp;
use App\Services\GatePassApprovalService;
use App\Services\StampPdfService;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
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
        $user = auth()->user();
        $isSupervisorQueue = $user && $user->isSupervisor();
        $isManagerQueue = $user && $user->isManager();
        $isSecurityQueue = $user && $user->isSecurity();
        $queueMode = $isSupervisorQueue
            ? 'supervisor'
            : ($isManagerQueue ? 'manager' : ($isSecurityQueue ? 'security' : null));

        $statusFilter = (string) $request->input('status', 'all');
        $commodityFilter = strtolower((string) $request->input('commodity', 'all'));
        $dateFilter = (string) $request->input('date_filter', 'all');
        $sort = (string) $request->input('sort', 'newest');
        $search = trim((string) $request->input('search', ''));

        $filterByGatePassStatuses = static function ($query, array $statuses): void {
            $query->where(function ($q) use ($statuses) {
                $q->whereHas('gatePass', fn ($gq) => $gq->whereIn('status', $statuses))
                    ->orWhereHas('gatePasses', fn ($gq) => $gq->whereIn('status', $statuses));
            });
        };

        $applyCommonFilters = static function ($query) use ($commodityFilter, $dateFilter, $search, $sort): void {
            if ($commodityFilter !== 'all' && $commodityFilter !== '') {
                $query->whereRaw('LOWER(jenis_produk) = ?', [$commodityFilter]);
            }

            if ($dateFilter === 'today') {
                $todayStartUtc = Carbon::today('Asia/Jakarta')->utc();
                $todayEndUtc = Carbon::today('Asia/Jakarta')->endOfDay()->utc();
                $query->where(function ($q) use ($todayStartUtc, $todayEndUtc) {
                    $q->whereBetween('submitted_at', [$todayStartUtc, $todayEndUtc])
                        ->orWhereHas('gatePass', fn ($gq) => $gq->whereBetween('gate_passes.created_at', [$todayStartUtc, $todayEndUtc]))
                        ->orWhereHas('gatePasses', fn ($gq) => $gq->whereBetween('gate_passes.created_at', [$todayStartUtc, $todayEndUtc]));
                });
            }

            if ($search !== '') {
                $compactSearch = strtoupper(preg_replace('/\s+/', '', $search) ?? '');
                $query->where(function ($q) use ($search, $compactSearch) {
                    $q->where('packing_list_no', 'like', "%{$search}%")
                        ->orWhere('nomor_container_atau_plat', 'like', "%{$search}%")
                        ->orWhere('plat_nomor', 'like', "%{$search}%")
                        ->orWhere('nama_sopir', 'like', "%{$search}%")
                        ->orWhere('tujuan_pengiriman', 'like', "%{$search}%")
                        ->orWhereHas('gatePass', fn ($gq) => $gq->where('gate_pass_no', 'like', "%{$search}%")
                            ->orWhere('truck_no', 'like', "%{$search}%")
                            ->orWhere('driver_name', 'like', "%{$search}%"))
                        ->orWhereHas('gatePasses', fn ($gq) => $gq->where('gate_pass_no', 'like', "%{$search}%")
                            ->orWhere('truck_no', 'like', "%{$search}%")
                            ->orWhere('driver_name', 'like', "%{$search}%"));

                    if ($compactSearch !== '') {
                        $q->orWhereRaw("REPLACE(UPPER(COALESCE(plat_nomor, '')), ' ', '') LIKE ?", ["%{$compactSearch}%"])
                            ->orWhereHas('gatePass', fn ($gq) => $gq->whereRaw("REPLACE(UPPER(COALESCE(truck_no, '')), ' ', '') LIKE ?", ["%{$compactSearch}%"]))
                            ->orWhereHas('gatePasses', fn ($gq) => $gq->whereRaw("REPLACE(UPPER(COALESCE(truck_no, '')), ' ', '') LIKE ?", ["%{$compactSearch}%"]));
                    }
                });
            }

            if ($sort === 'oldest') {
                $query->oldest('submitted_at');
            } else {
                $query->latest('submitted_at');
            }
        };

        $baseQuery = Shipment::query()
            ->where('status', 'submitted')
            ->with(['user', 'baleInspection', 'sodiumContainerInspection', 'sodiumPickingInspection', 'yarnPicklist', 'sliverPicklist', 'productVariant', 'gatePass.approver', 'gatePasses']);

        $signedShipments = null;

        if ($isSupervisorQueue || $isManagerQueue || $isSecurityQueue) {
            $pendingStatuses = $isSupervisorQueue
                ? [GatePass::STATUS_DRAFT, 'pending']
                : ($isManagerQueue ? [GatePass::STATUS_SUPERVISOR_SIGNED] : [GatePass::STATUS_AUTHORIZED, 'approved']);

            $signedStatuses = $isSupervisorQueue
                ? [GatePass::STATUS_SUPERVISOR_SIGNED, GatePass::STATUS_AUTHORIZED, GatePass::STATUS_SECURITY_CHECKED, 'approved']
                : ($isManagerQueue ? [GatePass::STATUS_AUTHORIZED, GatePass::STATUS_SECURITY_CHECKED, 'approved'] : [GatePass::STATUS_SECURITY_CHECKED]);

            $filterByGatePassStatuses($baseQuery, $pendingStatuses);
            $applyCommonFilters($baseQuery);

            $signedQuery = Shipment::query()
                ->where('status', 'submitted')
                ->with(['user', 'baleInspection', 'sodiumContainerInspection', 'sodiumPickingInspection', 'yarnPicklist', 'sliverPicklist', 'productVariant', 'gatePass.approver', 'gatePasses']);
            $filterByGatePassStatuses($signedQuery, $signedStatuses);
            $applyCommonFilters($signedQuery);

            $signedShipments = $signedQuery->paginate(10, ['*'], 'signed_page')->withQueryString();
        } else {
            $applyCommonFilters($baseQuery);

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
        }

        $shipments = $baseQuery->paginate(15)->withQueryString();

        // Daftar shipment submitted yang belum tergabung di Gate Pass mana pun (untuk checklist Admin)
        $unassignedShipments = ($user && $user->canCreateGatePassDraft())
            ? Shipment::query()
                ->where('status', 'submitted')
                ->whereDoesntHave('gatePasses')
                ->whereDoesntHave('gatePass')
                ->latest('submitted_at')
                ->limit(50)
                ->get()
            : collect();

        // Daftar Gate Pass aktif (multi-shipment)
        $gatePasses = GatePass::with(['shipments', 'approver', 'supervisorSigner', 'securitySigner'])
            ->latest('id')
            ->paginate(10, ['*'], 'gp_page')
            ->withQueryString();

        if ($isSupervisorQueue || $isManagerQueue || $isSecurityQueue) {
            $queuePendingQuery = Shipment::where('status', 'submitted');
            $filterByGatePassStatuses($queuePendingQuery, $pendingStatuses);
            $pendingCount = $queuePendingQuery->count();

            $queueSignedQuery = Shipment::where('status', 'submitted');
            $filterByGatePassStatuses($queueSignedQuery, $signedStatuses);
            $approvedCount = $queueSignedQuery->count();

            $totalSubmitted = $pendingCount + $approvedCount;
            $securityCheckedCount = $isSecurityQueue ? $approvedCount : 0;
        } else {
            $totalSubmitted = Shipment::where('status', 'submitted')->count();
            $approvedCount = Shipment::where('status', 'submitted')
                ->where(function ($q) {
                    $q->whereHas('gatePass', fn ($gq) => $gq->whereIn('status', [GatePass::STATUS_AUTHORIZED, GatePass::STATUS_SECURITY_CHECKED, 'approved']))
                        ->orWhereHas('gatePasses', fn ($gq) => $gq->whereIn('status', [GatePass::STATUS_AUTHORIZED, GatePass::STATUS_SECURITY_CHECKED, 'approved']));
                })
                ->count();
            $securityCheckedCount = Shipment::where('status', 'submitted')
                ->where(function ($q) {
                    $q->whereHas('gatePass', fn ($gq) => $gq->where('status', GatePass::STATUS_SECURITY_CHECKED))
                        ->orWhereHas('gatePasses', fn ($gq) => $gq->where('status', GatePass::STATUS_SECURITY_CHECKED));
                })
                ->count();
            $pendingCount = max(0, $totalSubmitted - $approvedCount);
        }

        return view('gate-pass.index', compact(
            'shipments',
            'signedShipments',
            'unassignedShipments',
            'gatePasses',
            'statusFilter',
            'commodityFilter',
            'dateFilter',
            'sort',
            'search',
            'totalSubmitted',
            'approvedCount',
            'securityCheckedCount',
            'pendingCount',
            'queueMode'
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
                ->with('success', "Draft Gate Pass {$gatePass->gate_pass_no} berhasil dibuat ({$gatePass->shipments->count()} shipment). Periksa atau ubah isinya sebelum ditandatangani Supervisor.");
        } catch (DomainException $e) {
            return redirect()->route('gate-pass.index')->with('error', $e->getMessage());
        }
    }

    // =========================================================================
    // FUNGSI : updateDraft
    // TUJUAN : Mengizinkan Admin/Supervisor/Superadmin merevisi isi Draft Gate
    //          Pass sebelum ditandatangani Supervisor (tanpa mengubah status).
    // ALUR   : 1. Pastikan status Gate Pass masih STATUS_DRAFT.
    //          2. Validasi seluruh field formulir Gate Pass.
    //          3. Simpan perubahan ke gate_passes dan catat ke ShipmentActivity.
    // =========================================================================
    public function updateDraft(Request $request, GatePass $gatePass): RedirectResponse
    {
        if ($gatePass->status !== GatePass::STATUS_DRAFT) {
            return back()->with('error', 'Isi Gate Pass sudah terkunci karena telah melewati tahap Draft.');
        }

        $validated = $request->validate([
            'checklist_items' => ['required', 'array', 'min:1'],
            'checklist_items.*' => ['string', 'in:'.implode(',', array_keys(GatePass::CHECKLIST_OPTIONS))],
            'to_recipient' => ['required', 'string', 'max:500'],
            'truck_no' => ['required', 'string', 'max:100'],
            'driver_name' => ['required', 'string', 'max:150'],
            'qty' => ['nullable', 'integer', 'min:0'],
            'unit' => ['required', 'string', 'max:50'],
            'description_text' => ['nullable', 'string', 'max:3000'],
            'purpose' => ['nullable', 'string', 'max:100'],
            'remarks' => ['nullable', 'string', 'max:2000'],
        ], [
            'checklist_items.required' => 'Minimal 1 checklist kategori Gate Pass wajib dipilih.',
            'to_recipient.required' => 'Kolom To (Tujuan) wajib diisi.',
            'truck_no.required' => 'Nomor truk/plat wajib diisi.',
            'driver_name.required' => 'Nama sopir wajib diisi.',
            'unit.required' => 'Satuan wajib diisi.',
        ]);

        $descriptionLines = array_values(array_filter(
            array_map('trim', preg_split('/\r\n|\r|\n/', (string) ($validated['description_text'] ?? '')) ?: []),
            fn (string $line) => $line !== ''
        ));

        $gatePass->update([
            'checklist_items' => array_values($validated['checklist_items']),
            'to_recipient' => trim($validated['to_recipient']),
            'truck_no' => strtoupper(trim($validated['truck_no'])),
            'driver_name' => strtoupper(trim($validated['driver_name'])),
            'qty' => isset($validated['qty']) ? (int) $validated['qty'] : null,
            'unit' => trim($validated['unit']),
            'description_lines' => $descriptionLines,
            'purpose' => strtoupper(trim((string) ($validated['purpose'] ?? ''))),
            'remarks' => trim((string) ($validated['remarks'] ?? '')) ?: null,
        ]);

        $firstShipmentId = $gatePass->shipments()->first()?->id ?? $gatePass->shipment_id;

        return redirect()->route('gate-pass.show', $firstShipmentId)
            ->with('success', "Perubahan Draft Gate Pass {$gatePass->gate_pass_no} berhasil disimpan.");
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

        $shipment->load(['user', 'activities', 'baleInspection', 'sodiumContainerInspection', 'sodiumPickingInspection', 'yarnPicklist.items', 'sliverPicklist', 'productVariant', 'gatePass.approver', 'gatePasses']);
        $gatePass = $shipment->resolvedGatePass();
        if ($gatePass) {
            $gatePass->loadMissing(['approver', 'supervisorSigner', 'securitySigner']);
        }
        $gatePassShipments = $gatePass ? $gatePass->allShipments()->load('user') : collect([$shipment]);
        $defaults = $service->buildDefaultDataForShipments($gatePassShipments);

        $stampDataUri = $service->resolveStampDataUri($gatePass);
        $signatureStamp = $gatePass?->signatureStamp();
        $signatureStamp?->loadMissing('documents');
        $allStamps = $pdfService->buildAllStampsForGatePass($gatePass);
        $olderVersions = ($signatureStamp && $signatureStamp->documents->count() > 1)
            ? $signatureStamp->documents->sortBy('version')->slice(0, -1)->values()
            : collect();
        $timelineEvents = $this->buildTimelineEvents($shipment, $gatePass, $gatePassShipments, $olderVersions);

        return view('gate-pass.show', compact(
            'shipment',
            'gatePass',
            'gatePassShipments',
            'defaults',
            'stampDataUri',
            'signatureStamp',
            'allStamps',
            'timelineEvents'
        ));
    }

    /**
     * Menyusun timeline riwayat proses Gate Pass secara kronologis menurun (terbaru di atas).
     *
     * @param  Collection<int, Shipment>  $gatePassShipments
     * @param  Collection<int, \App\Models\StampDocument>|null  $olderVersions
     * @return array<int, array<string, mixed>>
     */
    protected function buildTimelineEvents(Shipment $shipment, ?GatePass $gatePass, Collection $gatePassShipments, ?Collection $olderVersions = null): array
    {
        $events = [];

        foreach ($gatePassShipments as $item) {
            $submittedAt = $item->submitted_at ?? $item->created_at;
            if (! $submittedAt) {
                continue;
            }
            $events[] = [
                'priority' => 10,
                'timestamp' => $submittedAt,
                'title' => 'Operator Submit Shipment',
                'subtitle' => $item->packing_list_no ? "No. SJ/PL: {$item->packing_list_no}" : "Shipment #{$item->id}",
                'actor' => $item->user?->nama_warehouse ?: 'Operator',
                'note' => null,
                'tone' => 'teal',
                'icon' => 'ph-paper-plane-tilt',
            ];
        }

        if ($gatePass) {
            $draftActivity = $shipment->activities->firstWhere('action', 'gate_pass_draft_created');
            $draftCreatedAt = $draftActivity?->created_at ?? $gatePass->created_at;
            if ($draftCreatedAt) {
                $events[] = [
                    'priority' => 20,
                    'timestamp' => $draftCreatedAt,
                    'title' => 'Admin Membuat Draft Gate Pass',
                    'subtitle' => $gatePass->gate_pass_no ? "No. Seri: {$gatePass->gate_pass_no}" : null,
                    'actor' => $draftActivity?->user_name ?: 'Admin',
                    'note' => $gatePassShipments->count() > 1 ? "Menggabungkan {$gatePassShipments->count()} shipment dalam 1 truk" : null,
                    'tone' => 'slate',
                    'icon' => 'ph-file-plus',
                ];
            }

            $stamps = $gatePass->allStamps()->load('revocations.revoker');
            $stampsByRole = $stamps->keyBy('signature_role');

            if ($gatePass->supervisor_signed_at) {
                $spvStamp = $stampsByRole->get(SignatureStamp::ROLE_REQUESTED_ISSUED);
                $events[] = [
                    'priority' => 30,
                    'timestamp' => $gatePass->supervisor_signed_at,
                    'title' => 'Supervisor TTD (Requested & Issued by)',
                    'subtitle' => $spvStamp ? "ID Stamp: {$spvStamp->shortToken()}" : null,
                    'actor' => $gatePass->supervisorSigner?->nama_warehouse ?: ($spvStamp?->signer_name ?: 'Supervisor'),
                    'note' => null,
                    'tone' => 'blue',
                    'icon' => 'ph-pen-nib',
                ];
            }

            if ($gatePass->approved_at) {
                $mgrStamp = $stampsByRole->get(SignatureStamp::ROLE_AUTHORIZED_BY);
                $events[] = [
                    'priority' => 40,
                    'timestamp' => $gatePass->approved_at,
                    'title' => 'Manager TTD (Authorized by)',
                    'subtitle' => $mgrStamp ? "ID Stamp: {$mgrStamp->shortToken()}" : null,
                    'actor' => $gatePass->signer_name ?: ($gatePass->approver?->nama_warehouse ?: ($mgrStamp?->signer_name ?: 'Manager')),
                    'note' => null,
                    'tone' => 'emerald',
                    'icon' => 'ph-seal-check',
                ];
            }

            if ($gatePass->security_signed_at) {
                $secStamp = $stampsByRole->get(SignatureStamp::ROLE_SECURITY_CHECKED);
                $events[] = [
                    'priority' => 50,
                    'timestamp' => $gatePass->security_signed_at,
                    'title' => 'Security TTD (Security checked by)',
                    'subtitle' => $secStamp ? "ID Stamp: {$secStamp->shortToken()}" : null,
                    'actor' => $gatePass->securitySigner?->nama_warehouse ?: ($secStamp?->signer_name ?: 'Security'),
                    'note' => null,
                    'older_versions' => ($olderVersions && $olderVersions->isNotEmpty()) ? $olderVersions : collect(),
                    'tone' => 'indigo',
                    'icon' => 'ph-shield-check',
                ];
            }

            foreach ($stamps as $stamp) {
                foreach ($stamp->revocations as $revocation) {
                    $revokedAt = $revocation->revoked_at ?? $revocation->created_at;
                    if (! $revokedAt) {
                        continue;
                    }
                    $events[] = [
                        'priority' => 60,
                        'timestamp' => $revokedAt,
                        'title' => 'Pencabutan TTD (' . $stamp->roleLabel() . ')',
                        'subtitle' => "ID Stamp: {$stamp->shortToken()} &bull; Status QR: DICABUT",
                        'actor' => $revocation->revoker?->nama_warehouse ?: 'Admin / Superadmin',
                        'note' => 'Alasan: ' . $revocation->reason,
                        'tone' => 'red',
                        'icon' => 'ph-prohibit',
                    ];
                }
            }
        }

        usort($events, static function (array $a, array $b): int {
            $timeCmp = $b['timestamp']->timestamp <=> $a['timestamp']->timestamp;
            if ($timeCmp !== 0) {
                return $timeCmp;
            }

            return $b['priority'] <=> $a['priority'];
        });

        return $events;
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
        $allStamps = $pdfService->buildAllStampsForGatePass($gatePass);
        $stampData = $allStamps['authorized_by'];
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
        $allStamps = $pdfService->buildAllStampsForGatePass($gatePass);
        $stampData = $allStamps['authorized_by'];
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
     * Preview arsip versi PDF sebelumnya (misalnya v1) dengan watermark versi.
     */
    public function previewVersion(Shipment $shipment, int $version): View|RedirectResponse
    {
        $gatePass = $shipment->resolvedGatePass();
        $stamp = $gatePass?->signatureStamp();
        $doc = $stamp?->documents()->where('version', $version)->first();

        if (! $doc) {
            return redirect()->route('gate-pass.show', $shipment->id)
                ->with('error', "Arsip versi v{$version} tidak ditemukan.");
        }

        return view('gate-pass.version-preview', [
            'shipment' => $shipment,
            'gatePass' => $gatePass,
            'doc' => $doc,
            'streamUrl' => route('gate-pass.version-stream', [$shipment->id, $doc->version]),
        ]);
    }

    /**
     * Stream PDF Gate Pass saja (tanpa form/foto warehouse) secara inline untuk preview arsip versi lama.
     */
    public function streamVersion(Shipment $shipment, int $version, GatePassApprovalService $service, StampPdfService $pdfService)
    {
        $shipment->load(['user', 'baleInspection', 'sodiumContainerInspection', 'sodiumPickingInspection', 'yarnPicklist.items', 'sliverPicklist', 'productVariant', 'gatePass.approver', 'gatePasses']);
        $gatePass = $shipment->resolvedGatePass();
        $stamp = $gatePass?->signatureStamp();
        $doc = $stamp?->documents()->where('version', $version)->first();

        if (! $gatePass || ! $doc) {
            abort(404, 'Arsip Gate Pass tidak ditemukan.');
        }

        $gatePassShipments = $gatePass->allShipments();
        $defaults = $service->buildDefaultDataForShipments($gatePassShipments);
        $allStamps = $pdfService->buildAllStampsForGatePass($gatePass);
        $stampData = $allStamps['authorized_by'];
        $stampDataUri = $stampData ? null : $service->resolveStampDataUri($gatePass);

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

        return $pdf->stream('GatePass_v'.$doc->version.'.pdf');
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
