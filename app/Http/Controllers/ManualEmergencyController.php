<?php

namespace App\Http\Controllers;

use App\Models\EmergencyPeriod;
use App\Models\ManualDocument;
use App\Models\Shipment;
use App\Models\ShipmentActivity;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ManualEmergencyController extends Controller
{
    /**
     * Halaman utama Mode Darurat & Unggah Dokumen Manual.
     */
    public function index(Request $request): View
    {
        $periods = EmergencyPeriod::with(['opener', 'closer'])
            ->withCount([
                'manualDocuments',
                'manualDocuments as active_documents_count' => fn ($q) => $q->whereNull('voided_at'),
                'manualDocuments as acknowledged_documents_count' => fn ($q) => $q->whereNull('voided_at')->whereNotNull('acknowledged_at'),
            ])
            ->latest('started_at')
            ->get();

        $openPeriods = $periods->filter(fn (EmergencyPeriod $p) => $p->isWithinUploadDeadline())->values();

        $docQuery = ManualDocument::with(['period', 'shipment', 'uploader', 'acknowledger', 'voider'])
            ->latest('recorded_at');

        if ($periodId = $request->integer('period_id')) {
            $docQuery->where('emergency_period_id', $periodId);
        }

        if ($type = $request->input('document_type')) {
            if (array_key_exists($type, ManualDocument::DOCUMENT_TYPES)) {
                $docQuery->where('document_type', $type);
            }
        }

        if ($status = $request->input('status')) {
            match ($status) {
                'active' => $docQuery->whereNull('voided_at'),
                'pending_ack' => $docQuery->whereNull('voided_at')->whereNull('acknowledged_at'),
                'acknowledged' => $docQuery->whereNull('voided_at')->whereNotNull('acknowledged_at'),
                'incomplete' => $docQuery->whereNull('voided_at')->where('completeness_status', ManualDocument::COMPLETENESS_TIDAK_LENGKAP),
                'voided' => $docQuery->whereNotNull('voided_at'),
                default => null,
            };
        }

        if ($search = trim((string) $request->input('search', ''))) {
            $docQuery->where(function ($q) use ($search) {
                $q->where('document_number', 'like', "%{$search}%")
                    ->orWhere('container_no', 'like', "%{$search}%")
                    ->orWhere('seal_no', 'like', "%{$search}%")
                    ->orWhere('plate_no', 'like', "%{$search}%")
                    ->orWhere('packing_list_no', 'like', "%{$search}%")
                    ->orWhere('customer_name', 'like', "%{$search}%")
                    ->orWhere('signer_name', 'like', "%{$search}%");
            });
        }

        $documents = $docQuery->paginate(20)->withQueryString();

        $stats = [
            'open_periods' => $periods->where('status', EmergencyPeriod::STATUS_OPEN)->count(),
            'total_active' => ManualDocument::whereNull('voided_at')->count(),
            'pending_ack' => ManualDocument::whereNull('voided_at')->whereNull('acknowledged_at')->count(),
            'incomplete' => ManualDocument::whereNull('voided_at')->where('completeness_status', ManualDocument::COMPLETENESS_TIDAK_LENGKAP)->count(),
        ];

        $recentShipments = Shipment::orderByDesc('created_at')
            ->limit(100)
            ->get(['id', 'shipment_no', 'nomor_container_atau_plat', 'nomor_seal', 'packing_list_no', 'created_at']);

        return view('manual-emergency.index', compact(
            'periods',
            'openPeriods',
            'documents',
            'stats',
            'recentShipments'
        ));
    }

    /**
     * Deklarasi periode darurat baru (Manager / Superadmin), mendukung retroaktif.
     */
    public function storePeriod(Request $request): RedirectResponse
    {
        $user = $request->user();
        if (! $user || ! in_array($user->role, ['superadmin', 'manager', 'admin'], true)) {
            abort(403, 'Hanya Manager, Admin, atau Superadmin yang dapat membuka periode darurat.');
        }

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'scope' => ['required', 'in:'.implode(',', array_keys(EmergencyPeriod::SCOPES))],
            'scope_detail' => ['nullable', 'string', 'max:150'],
            'started_at' => ['required', 'date'],
            'ended_at' => ['required', 'date', 'after:started_at'],
            'upload_deadline' => ['nullable', 'date', 'after_or_equal:ended_at'],
            'reason' => ['required', 'string', 'max:2000'],
            'is_retroactive' => ['nullable', 'boolean'],
            'evidence_file' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf,txt,log', 'max:5120'],
        ], [
            'title.required' => 'Judul periode darurat wajib diisi.',
            'started_at.required' => 'Waktu mulai gangguan wajib diisi.',
            'ended_at.required' => 'Waktu selesai gangguan wajib diisi.',
            'ended_at.after' => 'Waktu selesai gangguan harus setelah waktu mulai.',
            'reason.required' => 'Alasan gangguan wajib diisi.',
        ]);

        $startedAt = Carbon::parse($validated['started_at'], 'Asia/Jakarta');
        $endedAt = Carbon::parse($validated['ended_at'], 'Asia/Jakarta');
        $deadline = ! empty($validated['upload_deadline'])
            ? Carbon::parse($validated['upload_deadline'], 'Asia/Jakarta')
            : $endedAt->copy()->addDays(2);

        $evidencePath = null;
        if ($request->hasFile('evidence_file')) {
            $evidencePath = $request->file('evidence_file')->store('manual-emergency/evidence', 'local');
        }

        $period = EmergencyPeriod::create([
            'title' => $validated['title'],
            'scope' => $validated['scope'],
            'scope_detail' => $validated['scope_detail'] ?? null,
            'started_at' => $startedAt,
            'ended_at' => $endedAt,
            'upload_deadline' => $deadline,
            'reason' => $validated['reason'],
            'evidence_path' => $evidencePath,
            'is_retroactive' => $request->boolean('is_retroactive', $endedAt->isPast()),
            'status' => EmergencyPeriod::STATUS_OPEN,
            'opened_by' => $user->id,
        ]);

        return redirect()->route('manual-emergency.index')
            ->with('success', "Periode darurat \"{$period->title}\" berhasil dibuka (batas unggah: {$deadline->format('d/m/Y H:i')} WIB).");
    }

    /**
     * Menutup periode darurat.
     */
    public function closePeriod(Request $request, EmergencyPeriod $period): RedirectResponse
    {
        $user = $request->user();
        if (! $user || ! in_array($user->role, ['superadmin', 'manager', 'admin'], true)) {
            abort(403, 'Hanya Manager, Admin, atau Superadmin yang dapat menutup periode darurat.');
        }

        if ($period->status === EmergencyPeriod::STATUS_CLOSED) {
            return back()->with('error', 'Periode darurat ini sudah ditutup.');
        }

        $period->update([
            'status' => EmergencyPeriod::STATUS_CLOSED,
            'closed_by' => $user->id,
            'closed_at' => now('Asia/Jakarta'),
        ]);

        return redirect()->route('manual-emergency.index')
            ->with('success', "Periode darurat \"{$period->title}\" telah ditutup.");
    }

    /**
     * Unggah dokumen manual (tanpa digital stamping ulang).
     */
    public function storeDocument(Request $request): RedirectResponse
    {
        $user = $request->user();
        if (! $user || ! in_array($user->role, ['superadmin', 'admin', 'supervisor', 'manager'], true)) {
            abort(403, 'Anda tidak memiliki izin untuk mengunggah dokumen manual.');
        }

        $validated = $request->validate([
            'emergency_period_id' => ['required', 'exists:emergency_periods,id'],
            'shipment_id' => ['nullable', 'exists:shipments,id'],
            'document_type' => ['required', 'in:'.implode(',', array_keys(ManualDocument::DOCUMENT_TYPES))],
            'document_number' => ['nullable', 'string', 'max:100'],
            'container_no' => ['nullable', 'string', 'max:100'],
            'seal_no' => ['nullable', 'string', 'max:100'],
            'plate_no' => ['nullable', 'string', 'max:50'],
            'packing_list_no' => ['nullable', 'string', 'max:100'],
            'customer_name' => ['nullable', 'string', 'max:200'],
            'signer_name' => ['nullable', 'string', 'max:200'],
            'signer_substitute' => ['nullable', 'string', 'max:200'],
            'physical_archive_location' => ['nullable', 'string', 'max:200'],
            'occurred_at' => ['required', 'date'],
            'completeness_status' => ['required', 'in:lengkap,tidak_lengkap'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'document_file' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:15360'],
        ], [
            'emergency_period_id.required' => 'Periode darurat wajib dipilih.',
            'document_type.required' => 'Jenis dokumen wajib dipilih.',
            'occurred_at.required' => 'Waktu kejadian menurut dokumen kertas wajib diisi.',
            'document_file.required' => 'File scan/foto dokumen wajib diunggah (PDF/JPG/PNG, maks 15 MB).',
        ]);

        $period = EmergencyPeriod::findOrFail($validated['emergency_period_id']);

        if (! $period->isWithinUploadDeadline()) {
            return back()->withInput()->with('error', 'Periode darurat sudah ditutup atau melewati batas waktu unggah (SLA).');
        }

        $occurredAt = Carbon::parse($validated['occurred_at'], 'Asia/Jakarta');
        $recordedAt = now('Asia/Jakarta');

        if ($occurredAt->isFuture()) {
            return back()->withInput()->with('error', 'Waktu kejadian (occurred_at) tidak boleh di masa depan.');
        }

        if ($occurredAt->lt($period->started_at) || $occurredAt->gt($period->ended_at)) {
            return back()->withInput()->with(
                'error',
                "Waktu kejadian harus berada dalam rentang periode darurat ({$period->started_at->format('d/m/Y H:i')} – {$period->ended_at->format('d/m/Y H:i')} WIB)."
            );
        }

        // Cek peringatan duplikasi (tidak memblokir unggahan, hanya memberi warning)
        $duplicateWarnings = [];
        $docNo = trim((string) ($validated['document_number'] ?? ''));
        if ($docNo !== '') {
            $dupCount = ManualDocument::whereNull('voided_at')
                ->where('document_type', $validated['document_type'])
                ->where('document_number', $docNo)
                ->count();
            if ($dupCount > 0) {
                $duplicateWarnings[] = "No. dokumen {$docNo} sudah pernah diunggah sebelumnya ({$dupCount} dokumen aktif).";
            }
        }

        $containerNo = trim((string) ($validated['container_no'] ?? ''));
        $sealNo = trim((string) ($validated['seal_no'] ?? ''));
        if ($containerNo !== '' && $sealNo !== '') {
            $dupCs = ManualDocument::whereNull('voided_at')
                ->where('container_no', $containerNo)
                ->where('seal_no', $sealNo)
                ->count();
            if ($dupCs > 0) {
                $duplicateWarnings[] = "Kombinasi Container {$containerNo} + Seal {$sealNo} sudah ada di arsip manual.";
            }
        }

        $file = $request->file('document_file');
        $fileHash = hash_file('sha256', $file->getRealPath());
        $filePath = $file->store('manual-emergency/documents/' . $period->id, 'local');

        $doc = ManualDocument::create([
            'emergency_period_id' => $period->id,
            'shipment_id' => $validated['shipment_id'] ?? null,
            'source' => ManualDocument::SOURCE_MANUAL,
            'document_type' => $validated['document_type'],
            'document_number' => $docNo !== '' ? $docNo : null,
            'container_no' => $containerNo !== '' ? $containerNo : null,
            'seal_no' => $sealNo !== '' ? $sealNo : null,
            'plate_no' => trim((string) ($validated['plate_no'] ?? '')) ?: null,
            'packing_list_no' => trim((string) ($validated['packing_list_no'] ?? '')) ?: null,
            'customer_name' => trim((string) ($validated['customer_name'] ?? '')) ?: null,
            'signer_name' => trim((string) ($validated['signer_name'] ?? '')) ?: null,
            'signer_substitute' => trim((string) ($validated['signer_substitute'] ?? '')) ?: null,
            'physical_archive_location' => trim((string) ($validated['physical_archive_location'] ?? '')) ?: null,
            'occurred_at' => $occurredAt,
            'recorded_at' => $recordedAt,
            'file_path' => $filePath,
            'file_name' => $file->getClientOriginalName(),
            'file_mime' => $file->getMimeType(),
            'file_size' => (int) $file->getSize(),
            'file_hash' => $fileHash,
            'completeness_status' => $validated['completeness_status'],
            'notes' => $validated['notes'] ?? null,
            'uploaded_by' => $user->id,
        ]);

        if ($doc->shipment_id) {
            ShipmentActivity::create([
                'shipment_id' => $doc->shipment_id,
                'user_id' => $user->id,
                'action' => 'manual_document_uploaded',
                'description' => "Mengunggah dokumen MANUAL ({$doc->typeLabel()}" . ($doc->document_number ? " #{$doc->document_number}" : '') . ") tanpa digital stamping. Kejadian: {$occurredAt->format('d/m/Y H:i')} WIB.",
            ]);
        }

        $redirect = redirect()->route('manual-emergency.show', $doc)
            ->with('success', 'Dokumen manual berhasil diarsipkan (tanpa digital stamping ulang).');

        if (! empty($duplicateWarnings)) {
            $redirect->with('warning', 'Perhatian potensi duplikasi: ' . implode(' ', $duplicateWarnings));
        }

        return $redirect;
    }

    /**
     * Detail dokumen manual.
     */
    public function showDocument(ManualDocument $manualDocument): View
    {
        $manualDocument->load(['period', 'shipment', 'uploader', 'acknowledger', 'voider']);

        return view('manual-emergency.show', [
            'document' => $manualDocument,
        ]);
    }

    /**
     * Unduh / preview file scan dokumen manual (append-only).
     */
    public function downloadDocument(Request $request, ManualDocument $manualDocument): StreamedResponse
    {
        abort_unless(Storage::disk('local')->exists($manualDocument->file_path), 404, 'Berkas dokumen manual tidak ditemukan.');

        $inline = $request->boolean('inline');
        $disposition = $inline ? 'inline' : 'attachment';

        return Storage::disk('local')->response(
            $manualDocument->file_path,
            $manualDocument->file_name,
            [
                'Content-Type' => $manualDocument->file_mime ?: 'application/octet-stream',
                'Content-Disposition' => "{$disposition}; filename=\"" . addslashes($manualDocument->file_name) . '"',
            ]
        );
    }

    /**
     * Manager menandai dokumen manual "Sudah Diperiksa" (acknowledge tanpa stamp).
     */
    public function acknowledge(Request $request, ManualDocument $manualDocument): RedirectResponse
    {
        $user = $request->user();
        if (! $user || ! in_array($user->role, ['superadmin', 'manager'], true)) {
            abort(403, 'Hanya Manager atau Superadmin yang dapat menandai dokumen manual sudah diperiksa.');
        }

        if ($manualDocument->isVoided()) {
            return back()->with('error', 'Dokumen yang sudah di-void tidak dapat diperiksa.');
        }

        if ($manualDocument->isAcknowledged()) {
            return back()->with('error', 'Dokumen ini sudah ditandai selesai diperiksa.');
        }

        $validated = $request->validate([
            'acknowledge_note' => ['nullable', 'string', 'max:1000'],
        ]);

        $manualDocument->update([
            'acknowledged_by' => $user->id,
            'acknowledged_at' => now('Asia/Jakarta'),
            'acknowledge_note' => $validated['acknowledge_note'] ?? null,
        ]);

        if ($manualDocument->shipment_id) {
            ShipmentActivity::create([
                'shipment_id' => $manualDocument->shipment_id,
                'user_id' => $user->id,
                'action' => 'manual_document_acknowledged',
                'description' => "Manager menandai dokumen MANUAL ({$manualDocument->typeLabel()}" . ($manualDocument->document_number ? " #{$manualDocument->document_number}" : '') . ') sudah diperiksa (tanpa stamp digital).',
            ]);
        }

        return back()->with('success', 'Dokumen manual berhasil ditandai "Sudah Diperiksa" (tanpa digital stamp).');
    }

    /**
     * Void dokumen manual (koreksi kesalahan tanpa menghapus atau mengedit file).
     */
    public function void(Request $request, ManualDocument $manualDocument): RedirectResponse
    {
        $user = $request->user();
        if (! $user || ! in_array($user->role, ['superadmin', 'manager', 'admin'], true)) {
            abort(403, 'Hanya Admin, Manager, atau Superadmin yang dapat melakukan void dokumen manual.');
        }

        if ($manualDocument->isVoided()) {
            return back()->with('error', 'Dokumen ini sudah berstatus void.');
        }

        $validated = $request->validate([
            'void_reason' => ['required', 'string', 'max:1000'],
        ], [
            'void_reason.required' => 'Alasan void wajib diisi untuk jejak audit.',
        ]);

        $manualDocument->update([
            'voided_by' => $user->id,
            'voided_at' => now('Asia/Jakarta'),
            'void_reason' => $validated['void_reason'],
        ]);

        if ($manualDocument->shipment_id) {
            ShipmentActivity::create([
                'shipment_id' => $manualDocument->shipment_id,
                'user_id' => $user->id,
                'action' => 'manual_document_voided',
                'description' => "Melakukan VOID dokumen MANUAL ({$manualDocument->typeLabel()}" . ($manualDocument->document_number ? " #{$manualDocument->document_number}" : '') . "): {$validated['void_reason']}",
            ]);
        }

        return back()->with('success', 'Dokumen manual ditandai VOID. Silakan unggah ulang versi koreksi jika diperlukan.');
    }

    /**
     * Halaman verifikasi publik tanpa login untuk nomor dokumen manual.
     */
    public function publicVerify(string $documentNumber): View
    {
        $documents = ManualDocument::with(['period', 'acknowledger'])
            ->where('document_number', $documentNumber)
            ->orderByDesc('recorded_at')
            ->get();

        return view('manual-emergency.verify', [
            'documentNumber' => $documentNumber,
            'documents' => $documents,
        ]);
    }
}
