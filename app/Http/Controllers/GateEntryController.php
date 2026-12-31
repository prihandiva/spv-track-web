<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreGateEntryRequest;
use App\Models\BannedEntry;
use App\Models\GateEntry;
use App\Models\SignatureStamp;
use App\Models\User;
use App\Services\GateEntryExportService;
use App\Services\GateEntryImportService;
use App\Services\GateMasterService;
use App\Services\GatePassApprovalService;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class GateEntryController extends Controller
{
    public function __construct(
        private readonly GateMasterService $masterService,
        private readonly GateEntryExportService $exportService,
        private readonly GateEntryImportService $importService,
    ) {}

    public function index(Request $request): View
    {
        $tab = $request->query('tab', 'active');
        $today = Carbon::today('Asia/Jakarta');
        $currentYear = $today->year;
        $year = (int) $request->query('year', $currentYear);
        $month = (string) $request->query('month', (string) $today->month);

        $filters = $this->extractFilters($request);
        $baseQuery = $this->buildFilteredQuery($filters);

        if ($tab === 'history') {
            $entries = (clone $baseQuery)
                ->whereIn('status', [GateEntry::STATUS_CHECKED_OUT, GateEntry::STATUS_CANCELLED])
                ->orderByDesc('checked_out_at')
                ->orderByDesc('id')
                ->paginate(25)
                ->withQueryString();
        } elseif ($tab === 'all') {
            $allQuery = (clone $baseQuery)->whereYear('checked_in_at', $year);
            if ($month !== 'all' && ctype_digit($month) && (int) $month >= 1 && (int) $month <= 12) {
                $allQuery->whereMonth('checked_in_at', (int) $month);
            }
            $entries = $allQuery
                ->orderBy('no_antri_timbang')
                ->orderBy('checked_in_at')
                ->orderBy('id')
                ->paginate(50)
                ->withQueryString();
        } else {
            $entries = (clone $baseQuery)
                ->whereIn('status', [
                    GateEntry::STATUS_CHECKED_IN,
                    GateEntry::STATUS_APPROVED,
                    GateEntry::STATUS_IN_PROCESS,
                    GateEntry::STATUS_READY_OUT,
                ])
                ->orderByDesc('checked_in_at')
                ->orderByDesc('id')
                ->paginate(25)
                ->withQueryString();
        }

        $stats = [
            'in_plant_total' => GateEntry::query()
                ->whereIn('status', [GateEntry::STATUS_CHECKED_IN, GateEntry::STATUS_APPROVED, GateEntry::STATUS_IN_PROCESS, GateEntry::STATUS_READY_OUT])
                ->count(),
            'waiting_count' => GateEntry::query()->whereIn('status', [GateEntry::STATUS_CHECKED_IN, GateEntry::STATUS_APPROVED])->count(),
            'in_process_count' => GateEntry::query()->where('status', GateEntry::STATUS_IN_PROCESS)->count(),
            'ready_out_count' => GateEntry::query()->where('status', GateEntry::STATUS_READY_OUT)->count(),
            'checked_out_today' => GateEntry::query()
                ->where('status', GateEntry::STATUS_CHECKED_OUT)
                ->whereDate('checked_out_at', $today)
                ->count(),
            'banned_active_count' => BannedEntry::query()->where('is_active', true)->count(),
            'overdue_sla_count' => GateEntry::query()
                ->whereIn('status', [GateEntry::STATUS_CHECKED_IN, GateEntry::STATUS_APPROVED, GateEntry::STATUS_IN_PROCESS, GateEntry::STATUS_READY_OUT])
                ->whereNull('checked_out_at')
                ->where('checked_in_at', '<=', now('Asia/Jakarta')->subHours(GateEntry::slaHours()))
                ->count(),
        ];

        $lastQueueNumber = GateEntry::query()
            ->whereYear('checked_in_at', $currentYear)
            ->whereNotNull('no_antri_timbang')
            ->max('no_antri_timbang');
        $nextQueueNumber = $lastQueueNumber ? ((int) $lastQueueNumber + 1) : 1;

        $availableYears = range(max($currentYear, $year), min($currentYear - 2, $year));

        $bannedEntries = BannedEntry::query()
            ->with('banner')
            ->orderByDesc('is_active')
            ->orderByDesc('id')
            ->get();

        $dropdowns = $this->masterService->getDropdownOptions();
        $authUser = $request->user();
        $defaultSecurityId = $authUser && $authUser->isSecurity() ? $authUser->id : null;

        return view('gate-entry.index', [
            'tab' => $tab,
            'entries' => $entries,
            'stats' => $stats,
            'bannedEntries' => $bannedEntries,
            'dropdowns' => $dropdowns,
            'defaultSecurityId' => $defaultSecurityId,
            'defaultShift' => GateEntry::resolveShiftByTime(),
            'nextQueueNumber' => $nextQueueNumber,
            'selectedYear' => $year,
            'selectedMonth' => $month,
            'availableYears' => $availableYears,
            'filters' => $filters,
        ]);
    }

    public function exportPdf(Request $request, \App\Services\LogisticsReportService $reportService): \Illuminate\Http\Response
    {
        $entries = $reportService->queryGateEntries($request);

        return $reportService->downloadPdf('reports.gate-entry-pdf', [
            'entries' => $entries,
        ], 'Laporan_Gate_Entry_SPV');
    }

    public function export(Request $request): StreamedResponse
    {
        $today = Carbon::today('Asia/Jakarta');
        $year = (int) $request->query('year', $today->year);
        $month = (string) $request->query('month', 'all');

        $filters = $this->extractFilters($request);
        $query = $this->buildFilteredQuery($filters)->whereYear('checked_in_at', $year);

        if ($month !== 'all' && ctype_digit($month) && (int) $month >= 1 && (int) $month <= 12) {
            $query->whereMonth('checked_in_at', (int) $month);
            $periodSuffix = sprintf('%d_%02d', $year, (int) $month);
        } else {
            $periodSuffix = (string) $year;
        }

        $entries = $query
            ->orderBy('no_antri_timbang')
            ->orderBy('checked_in_at')
            ->orderBy('id')
            ->get();

        $bannedEntries = BannedEntry::query()
            ->with('banner')
            ->orderBy('id')
            ->get();

        $spreadsheet = $this->exportService->buildSpreadsheet($entries, $bannedEntries);
        $filename = "Data_IN_&_OUT_{$periodSuffix}.xlsx";

        return response()->streamDownload(function () use ($spreadsheet) {
            $writer = new Xlsx($spreadsheet);
            $writer->save('php://output');
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    public function import(Request $request): RedirectResponse
    {
        $request->validate([
            'file' => ['required', 'file', 'mimes:xlsx,xls', 'max:20480'],
        ], [
            'file.required' => 'File Excel wajib dipilih.',
            'file.mimes' => 'Format file harus .xlsx atau .xls.',
        ]);

        $summary = $this->importService->import(
            $request->file('file')->getRealPath(),
            $request->user()?->id
        );

        return redirect()
            ->route('gate-entry.index', ['tab' => 'all'])
            ->with(
                'success',
                "Import Excel selesai: {$summary['imported_entries']} transaksi masuk ditambahkan"
                . ($summary['skipped_entries'] > 0 ? " ({$summary['skipped_entries']} duplikat dilewati)" : '')
                . ($summary['imported_banned'] > 0 ? ", {$summary['imported_banned']} data banned ditambahkan" : '')
                . '.'
            );
    }

    /**
     * @return array{search: string, user_category: string, purpose: string, shift: string}
     */
    private function extractFilters(Request $request): array
    {
        return [
            'search' => trim((string) $request->query('search', '')),
            'user_category' => trim((string) $request->query('user_category', '')),
            'purpose' => trim((string) $request->query('purpose', '')),
            'shift' => trim((string) $request->query('shift', '')),
        ];
    }

    /**
     * @param  array{search: string, user_category: string, purpose: string, shift: string}  $filters
     */
    private function buildFilteredQuery(array $filters): Builder
    {
        $query = GateEntry::query()->with(['checkedInUser', 'checkedOutUser', 'shipments.gatePass', 'shipments.gatePasses', 'inboundEntry']);

        if ($filters['search'] !== '') {
            $upperSearch = mb_strtoupper($filters['search'], 'UTF-8');
            $query->where(function ($q) use ($upperSearch) {
                $q->where('plate_number', 'like', "%{$upperSearch}%")
                    ->orWhere('driver_name', 'like', "%{$upperSearch}%")
                    ->orWhere('driver_ktp', 'like', "%{$upperSearch}%")
                    ->orWhere('document_no', 'like', "%{$upperSearch}%")
                    ->orWhere('shipment_group', 'like', "%{$upperSearch}%")
                    ->orWhere('transporter_name', 'like', "%{$upperSearch}%")
                    ->orWhere('supplier_customer', 'like', "%{$upperSearch}%");
            });
        }

        if ($filters['user_category'] !== '') {
            $query->where('user_category', mb_strtoupper($filters['user_category'], 'UTF-8'));
        }

        if ($filters['purpose'] !== '') {
            $query->where('purpose', mb_strtoupper($filters['purpose'], 'UTF-8'));
        }

        if ($filters['shift'] !== '') {
            $query->where('shift', mb_strtoupper($filters['shift'], 'UTF-8'));
        }

        return $query;
    }

    public function store(StoreGateEntryRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $banned = $this->masterService->checkBanned(
            $validated['driver_ktp'] ?? null,
            $validated['plate_number'] ?? null,
            $validated['driver_name'] ?? null
        );

        if ($banned) {
            return back()
                ->withInput()
                ->with('banned_alert', [
                    'driver_name' => $banned->driver_name,
                    'driver_ktp' => $banned->driver_ktp,
                    'plate_number' => $banned->plate_number,
                    'reason' => $banned->reason,
                ]);
        }

        $checkedInAt = ! empty($validated['checked_in_at'])
            ? Carbon::parse($validated['checked_in_at'], 'Asia/Jakarta')
            : now('Asia/Jakarta');

        $securityUser = ! empty($validated['checked_in_by'])
            ? User::find($validated['checked_in_by'])
            : $request->user();

        $securityName = $securityUser?->name ?? $request->user()?->name;

        $entry = GateEntry::create([
            'no_antri_timbang' => $validated['no_antri_timbang'] ?? null,
            'checked_in_at' => $checkedInAt,
            'checked_in_by' => $securityUser?->id,
            'checked_in_security_name' => $securityName,
            'driver_name' => $validated['driver_name'],
            'driver_ktp' => $validated['driver_ktp'] ?? null,
            'driver_id_card' => $validated['driver_id_card'] ?? null,
            'co_driver_name' => $validated['co_driver_name'] ?? null,
            'co_driver_ktp' => $validated['co_driver_ktp'] ?? null,
            'co_driver_id_card' => $validated['co_driver_id_card'] ?? null,
            'phone' => $validated['phone'] ?? null,
            'document_no' => $validated['document_no'] ?? null,
            'shipment_group' => $validated['shipment_group'] ?? null,
            'plate_number' => $validated['plate_number'],
            'user_category' => $validated['user_category'],
            'goods_type' => $validated['goods_type'],
            'transporter_name' => $validated['transporter_name'] ?? null,
            'supplier_customer' => $validated['supplier_customer'] ?? null,
            'purpose' => $validated['purpose'],
            'shift' => $validated['shift'],
            'notes' => $validated['notes'] ?? null,
            'status' => GateEntry::STATUS_CHECKED_IN,
        ]);

        $this->masterService->learnFromEntryData($entry->toArray());

        \App\Models\OperationalAuditLog::record(
            'gate_entry',
            'check_in',
            $entry,
            "Check-In kendaraan {$entry->plate_number} ({$entry->driver_name}) - {$entry->user_category} / {$entry->goods_type}",
            ['purpose' => $entry->purpose, 'shift' => $entry->shift],
            $entry->plate_number
        );

        return redirect()
            ->route('gate-entry.index')
            ->with('success', "Check-In berhasil: {$entry->plate_number} ({$entry->driver_name}) tercatat masuk pukul {$checkedInAt->format('H:i')} WIB.");
    }

    public function update(StoreGateEntryRequest $request, GateEntry $gateEntry): RedirectResponse
    {
        if (in_array($gateEntry->status, [GateEntry::STATUS_CHECKED_OUT, GateEntry::STATUS_CANCELLED], true)) {
            return back()->with('error', 'Data kendaraan yang sudah keluar atau dibatalkan tidak dapat diubah.');
        }

        $validated = $request->validated();

        $banned = $this->masterService->checkBanned(
            $validated['driver_ktp'] ?? null,
            $validated['plate_number'] ?? null,
            $validated['driver_name'] ?? null
        );

        if ($banned) {
            return back()
                ->withInput()
                ->with('banned_alert', [
                    'driver_name' => $banned->driver_name,
                    'driver_ktp' => $banned->driver_ktp,
                    'plate_number' => $banned->plate_number,
                    'reason' => $banned->reason,
                ]);
        }

        $checkedInAt = ! empty($validated['checked_in_at'])
            ? Carbon::parse($validated['checked_in_at'], 'Asia/Jakarta')
            : $gateEntry->checked_in_at;

        $securityUser = ! empty($validated['checked_in_by'])
            ? User::find($validated['checked_in_by'])
            : $gateEntry->checkedInUser;

        $gateEntry->update([
            'no_antri_timbang' => $validated['no_antri_timbang'] ?? null,
            'checked_in_at' => $checkedInAt,
            'checked_in_by' => $securityUser?->id,
            'checked_in_security_name' => $securityUser?->name ?? $gateEntry->checked_in_security_name,
            'driver_name' => $validated['driver_name'],
            'driver_ktp' => $validated['driver_ktp'] ?? null,
            'driver_id_card' => $validated['driver_id_card'] ?? null,
            'co_driver_name' => $validated['co_driver_name'] ?? null,
            'co_driver_ktp' => $validated['co_driver_ktp'] ?? null,
            'co_driver_id_card' => $validated['co_driver_id_card'] ?? null,
            'phone' => $validated['phone'] ?? null,
            'document_no' => $validated['document_no'] ?? null,
            'shipment_group' => $validated['shipment_group'] ?? null,
            'plate_number' => $validated['plate_number'],
            'user_category' => $validated['user_category'],
            'goods_type' => $validated['goods_type'],
            'transporter_name' => $validated['transporter_name'] ?? null,
            'supplier_customer' => $validated['supplier_customer'] ?? null,
            'purpose' => $validated['purpose'],
            'shift' => $validated['shift'],
            'notes' => $validated['notes'] ?? null,
        ]);

        $this->masterService->learnFromEntryData($gateEntry->toArray());

        return redirect()
            ->route('gate-entry.index')
            ->with('success', "Data Gate Entry {$gateEntry->plate_number} ({$gateEntry->driver_name}) berhasil diperbarui.");
    }

    public function checkOut(Request $request, GateEntry $gateEntry, GatePassApprovalService $gpService): RedirectResponse
    {
        if ($gateEntry->status === GateEntry::STATUS_CHECKED_OUT) {
            return back()->with('error', 'Kendaraan ini sudah Check-Out sebelumnya.');
        }

        // Guard Driver Banned: truk tetap di SPV dan tidak boleh keluar sebelum driver pengganti diinput
        if ($gateEntry->hasPendingDriverReplacement()) {
            return back()->with('error', "Check-Out ditolak: Driver {$gateEntry->driver_name} sedang berstatus BANNED. Input nama & KTP driver pengganti terlebih dahulu.");
        }

        // Guard Inbound: wajib sudah Timbang Out oleh Admin WB (kecuali PULP)
        if ($gateEntry->purpose === GateEntry::PURPOSE_BONGKAR
            && $gateEntry->requiresWeighBridgeTicket()
            && $gateEntry->wb_out_at === null) {
            return back()->with('error', "Check-Out ditolak: Truk {$gateEntry->plate_number} belum dilakukan Timbang Out oleh Admin WB (Inbound).");
        }

        // Guard Outbound: jika ada Shipment terkait, Gate Pass wajib sudah sampai BondedZone
        $readyGatePasses = collect();
        if ($gateEntry->isOutboundDispatch()) {
            $guard = $gateEntry->outboundGatePassState();
            if ($guard['blocked']) {
                return back()->with('error', $guard['reason']);
            }
            $readyGatePasses = $guard['ready_gate_passes'];
        }

        $validated = $request->validate([
            'checked_out_at' => ['nullable', 'date'],
            'checked_out_by' => ['nullable', 'integer', 'exists:users,id'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'wb_ticket_photo' => ['nullable', 'image', 'max:5120'],
        ], [
            'checked_out_at.date' => 'Format Tanggal & Jam Keluar (WIB) tidak valid.',
            'checked_out_by.exists' => 'Petugas Security (Keluar) yang dipilih tidak ditemukan.',
            'notes.max' => 'Keterangan keluar maksimal 1000 karakter.',
            'wb_ticket_photo.image' => 'Foto kertas Weigh Bridge harus berupa file gambar.',
            'wb_ticket_photo.max' => 'Ukuran foto kertas Weigh Bridge maksimal 5 MB.',
        ]);

        $checkedOutAt = ! empty($validated['checked_out_at'])
            ? Carbon::parse($validated['checked_out_at'], 'Asia/Jakarta')
            : now('Asia/Jakarta');

        $securityUser = ! empty($validated['checked_out_by'])
            ? User::find($validated['checked_out_by'])
            : $request->user();

        $wbPhotoPath = $gateEntry->wb_ticket_photo_path;
        if ($gateEntry->requiresWeighBridgeTicket() && $request->hasFile('wb_ticket_photo')) {
            $wbPhotoPath = $request->file('wb_ticket_photo')->store('gate-wb-tickets', 'local');
        }

        $gateEntry->update([
            'checked_out_at' => $checkedOutAt,
            'checked_out_by' => $securityUser?->id,
            'checked_out_security_name' => $securityUser?->name ?? $request->user()?->name,
            'status' => GateEntry::STATUS_CHECKED_OUT,
            'wb_ticket_photo_path' => $wbPhotoPath,
            'notes' => isset($validated['notes']) && trim((string) $validated['notes']) !== ''
                ? $validated['notes']
                : $gateEntry->notes,
        ]);

        // TTD otomatis Security checked by pada Gate Pass yang siap keluar
        $gpSigner = $request->user();
        if ($readyGatePasses->isNotEmpty() && $gpSigner && $gpSigner->canSignSecurity()) {
            foreach ($readyGatePasses as $gp) {
                if (! $gp->isSecurityChecked()) {
                    try {
                        $gpService->signStage($gp, $gpSigner, SignatureStamp::ROLE_SECURITY_CHECKED, [], (string) $request->ip());
                    } catch (\Throwable) {
                        // Tetap izinkan Check-Out jika profil/TTD Security belum dilengkapi; dapat TTD manual di Gate Pass
                    }
                }
            }
        }

        \App\Models\OperationalAuditLog::record(
            'gate_entry',
            'check_out',
            $gateEntry,
            "Check-Out kendaraan {$gateEntry->plate_number} (Durasi: {$gateEntry->dwelling_formatted})",
            ['dwelling_minutes' => $gateEntry->dwelling_minutes],
            $gateEntry->plate_number
        );

        return redirect()
            ->route('gate-entry.index')
            ->with('success', "Check-Out berhasil: {$gateEntry->plate_number} keluar pukul {$checkedOutAt->format('H:i')} WIB (Durasi: {$gateEntry->dwelling_formatted}).");
    }

    public function approveDispatch(Request $request, GateEntry $gateEntry): RedirectResponse
    {
        $user = $request->user();
        if (! $user || (! $user->isSuperadmin() && ! ($user->isAdmin() && ! $user->isInboundScope()))) {
            abort(403, 'Hanya Admin Outbound atau Superadmin yang berwenang melakukan approval Dispatch.');
        }

        if ($gateEntry->status !== GateEntry::STATUS_CHECKED_IN) {
            return back()->with('error', 'Kendaraan ini sudah di-approve atau sudah keluar.');
        }

        $validated = $request->validate([
            'approval_notes' => ['required', 'string', 'max:500'],
        ], [
            'approval_notes.required' => 'Catatan arahan lokasi staging wajib diisi.',
        ]);

        $gateEntry->update([
            'approved_by' => $user->id,
            'approved_at' => now('Asia/Jakarta'),
            'approval_notes' => \App\Helpers\FormatHelper::toUpper($validated['approval_notes']),
            'status' => GateEntry::STATUS_APPROVED,
        ]);

        \App\Models\OperationalAuditLog::record(
            'gate_entry',
            'approve_dispatch',
            $gateEntry,
            "Approval Dispatch {$gateEntry->plate_number}: {$gateEntry->approval_notes}",
            [],
            $gateEntry->plate_number
        );

        return back()->with('success', "Approval berhasil: {$gateEntry->plate_number} diarahkan ({$gateEntry->approval_notes}).");
    }

    public function cancel(Request $request, GateEntry $gateEntry): RedirectResponse
    {
        if (in_array($gateEntry->status, [GateEntry::STATUS_CHECKED_OUT, GateEntry::STATUS_CANCELLED], true)) {
            return back()->with('error', 'Kendaraan ini sudah keluar atau sudah dibatalkan sebelumnya.');
        }

        $validated = $request->validate([
            'notes' => ['required', 'string', 'max:500'],
        ], [
            'notes.required' => 'Alasan pembatalan wajib diisi.',
        ]);

        $prefix = $gateEntry->purpose === GateEntry::PURPOSE_BONGKAR ? 'BATAL BONGKAR' : 'BATAL MUAT';
        $reason = trim((string) $validated['notes']);
        $formattedNotes = str_starts_with(mb_strtoupper($reason, 'UTF-8'), 'BATAL')
            ? $reason
            : "{$prefix} — {$reason}";

        $gateEntry->update([
            'status' => GateEntry::STATUS_CANCELLED,
            'checked_out_at' => $gateEntry->checked_out_at ?? now('Asia/Jakarta'),
            'checked_out_by' => $gateEntry->checked_out_by ?? $request->user()?->id,
            'checked_out_security_name' => $gateEntry->checked_out_security_name ?? $request->user()?->name,
            'notes' => $formattedNotes,
        ]);

        \App\Models\OperationalAuditLog::record(
            'gate_entry',
            'cancel',
            $gateEntry,
            "Pembatalan {$gateEntry->plate_number}: {$formattedNotes}",
            [],
            $gateEntry->plate_number
        );

        return redirect()
            ->route('gate-entry.index')
            ->with('success', "Gate Entry {$gateEntry->plate_number} ditandai {$prefix}.");
    }

    public function banFromEntry(Request $request, GateEntry $gateEntry): RedirectResponse
    {
        $validated = $request->validate([
            'reason' => ['required', 'string', 'max:1000'],
            'ban_scope' => ['required', 'string', 'in:both,driver_only,plate_only'],
            'cancel_entry' => ['nullable', 'boolean'],
        ], [
            'reason.required' => 'Alasan banned wajib diisi.',
        ]);

        $scope = $validated['ban_scope'];
        $driverKtp = $scope === 'plate_only' ? null : $gateEntry->driver_ktp;
        $plateNumber = $scope === 'driver_only' ? null : $gateEntry->plate_number;

        BannedEntry::create([
            'driver_name' => $scope === 'plate_only' ? "KENDARAAN {$gateEntry->plate_number}" : $gateEntry->driver_name,
            'driver_ktp' => $driverKtp,
            'plate_number' => $plateNumber,
            'transporter_name' => $gateEntry->transporter_name,
            'reason' => $validated['reason'],
            'is_active' => true,
            'banned_at' => now('Asia/Jakarta'),
            'banned_by' => $request->user()?->id,
        ]);

        $shouldCancel = $request->boolean('cancel_entry', false);
        if ($shouldCancel && ! in_array($gateEntry->status, [GateEntry::STATUS_CHECKED_OUT, GateEntry::STATUS_CANCELLED], true)) {
            $upperReason = mb_strtoupper(trim($validated['reason']), 'UTF-8');
            $gateEntry->update([
                'status' => GateEntry::STATUS_CANCELLED,
                'checked_out_at' => $gateEntry->checked_out_at ?? now('Asia/Jakarta'),
                'checked_out_by' => $gateEntry->checked_out_by ?? $request->user()?->id,
                'checked_out_security_name' => $gateEntry->checked_out_security_name ?? $request->user()?->name,
                'notes' => "BANNED — {$upperReason}",
            ]);
        } elseif (! in_array($gateEntry->status, [GateEntry::STATUS_CHECKED_OUT, GateEntry::STATUS_CANCELLED], true)) {
            // Truk tetap berada di dalam SPV dan terkunci dari Check-Out sampai driver pengganti diinputkan
            $gateEntry->update([
                'original_driver_name' => $gateEntry->original_driver_name ?? $gateEntry->driver_name,
                'original_driver_ktp' => $gateEntry->original_driver_ktp ?? $gateEntry->driver_ktp,
                'driver_banned_at' => now('Asia/Jakarta'),
                'driver_ban_reason' => \App\Helpers\FormatHelper::toUpper($validated['reason']),
                'driver_replaced_at' => null,
            ]);
        }

        \App\Models\OperationalAuditLog::record(
            'gate_entry',
            'ban_driver',
            $gateEntry,
            "Banned {$gateEntry->driver_name} ({$gateEntry->plate_number}): {$validated['reason']}",
            ['scope' => $scope, 'stay_in_plant' => ! $shouldCancel],
            $gateEntry->plate_number
        );

        return redirect()
            ->route('gate-entry.index')
            ->with('success', "{$gateEntry->driver_name} ({$gateEntry->plate_number}) masuk List Banned. Truk tetap berada di SPV hingga driver pengganti diinputkan.");
    }

    public function replaceDriver(Request $request, GateEntry $gateEntry): RedirectResponse
    {
        if (in_array($gateEntry->status, [GateEntry::STATUS_CHECKED_OUT, GateEntry::STATUS_CANCELLED], true)) {
            return back()->with('error', 'Kendaraan yang sudah keluar atau dibatalkan tidak dapat diganti drivernya.');
        }

        $validated = $request->validate([
            'driver_name' => ['required', 'string', 'max:150'],
            'driver_ktp' => ['required', 'string', 'max:50'],
            'driver_id_card' => ['nullable', 'string', 'max:50'],
            'phone' => ['nullable', 'string', 'max:40'],
        ], [
            'driver_name.required' => 'Nama driver pengganti wajib diisi.',
            'driver_ktp.required' => 'No. KTP driver pengganti wajib diisi.',
        ]);

        $banned = $this->masterService->checkBanned(
            $validated['driver_ktp'],
            null,
            $validated['driver_name']
        );

        if ($banned) {
            return back()
                ->withInput()
                ->with('error', "Driver pengganti ({$banned->driver_name}) juga terdaftar di List Banned: {$banned->reason}");
        }

        $oldDriverName = $gateEntry->original_driver_name ?? $gateEntry->driver_name;
        $oldDriverKtp = $gateEntry->original_driver_ktp ?? $gateEntry->driver_ktp;
        $newDriverUpper = \App\Helpers\FormatHelper::toUpper($validated['driver_name']);

        $gateEntry->update([
            'original_driver_name' => $oldDriverName,
            'original_driver_ktp' => $oldDriverKtp,
            'driver_name' => $newDriverUpper,
            'driver_ktp' => $validated['driver_ktp'],
            'driver_id_card' => $validated['driver_id_card'] ?? $gateEntry->driver_id_card,
            'phone' => $validated['phone'] ?? $gateEntry->phone,
            'driver_banned_at' => $gateEntry->driver_banned_at ?? now('Asia/Jakarta'),
            'driver_replaced_at' => now('Asia/Jakarta'),
            'driver_replaced_by' => $request->user()?->id,
        ]);

        $this->masterService->learnFromEntryData($gateEntry->toArray());

        // Sinkronisasi ke tabel shipments (Outbound): ganti nama_sopir menjadi driver baru
        $linkedShipments = \App\Models\Shipment::where('gate_entry_id', $gateEntry->id)->get();
        foreach ($linkedShipments as $shipment) {
            $shipment->update(['nama_sopir' => $newDriverUpper]);
            $gp = $shipment->resolvedGatePass();
            if ($gp && ! $gp->isSecurityChecked()) {
                $gp->update(['driver_name' => $newDriverUpper]);
            }
        }

        \App\Models\OperationalAuditLog::record(
            'gate_entry',
            'replace_driver',
            $gateEntry,
            "Ganti driver {$gateEntry->plate_number}: {$oldDriverName} -> {$newDriverUpper}",
            ['old_driver' => $oldDriverName, 'new_driver' => $newDriverUpper],
            $gateEntry->plate_number
        );

        return redirect()
            ->route('gate-entry.index')
            ->with('success', "Driver pengganti {$newDriverUpper} berhasil disimpan untuk {$gateEntry->plate_number} (Ex-Driver: {$oldDriverName}).");
    }

    public function serveWbPhoto(GateEntry $gateEntry): BinaryFileResponse
    {
        abort_if(! $gateEntry->wb_ticket_photo_path, 404);
        $disk = Storage::disk('local');
        abort_if(! $disk->exists($gateEntry->wb_ticket_photo_path), 404);

        return response()->file($disk->path($gateEntry->wb_ticket_photo_path));
    }

    public function checkBannedAjax(Request $request): JsonResponse
    {
        $banned = $this->masterService->checkBanned(
            $request->query('driver_ktp'),
            $request->query('plate_number'),
            $request->query('driver_name')
        );

        if (! $banned) {
            return response()->json(['banned' => false]);
        }

        return response()->json([
            'banned' => true,
            'data' => [
                'driver_name' => $banned->driver_name,
                'driver_ktp' => $banned->driver_ktp,
                'plate_number' => $banned->plate_number,
                'reason' => $banned->reason,
            ],
        ]);
    }

    public function storeBanned(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'driver_name' => ['required', 'string', 'max:150'],
            'driver_ktp' => ['nullable', 'string', 'max:50'],
            'plate_number' => ['nullable', 'string', 'max:30'],
            'transporter_name' => ['nullable', 'string', 'max:150'],
            'reason' => ['required', 'string', 'max:1000'],
        ]);

        BannedEntry::create([
            'driver_name' => $validated['driver_name'],
            'driver_ktp' => $validated['driver_ktp'] ?? null,
            'plate_number' => $validated['plate_number'] ?? null,
            'transporter_name' => $validated['transporter_name'] ?? null,
            'reason' => $validated['reason'],
            'is_active' => true,
            'banned_at' => now('Asia/Jakarta'),
            'banned_by' => $request->user()?->id,
        ]);

        return redirect()
            ->route('gate-entry.index', ['tab' => 'banned'])
            ->with('success', 'Data berhasil ditambahkan ke List Banned Entry.');
    }

    public function toggleBanned(BannedEntry $bannedEntry): RedirectResponse
    {
        $bannedEntry->update([
            'is_active' => ! $bannedEntry->is_active,
        ]);

        $state = $bannedEntry->is_active ? 'diaktifkan kembali' : 'dinonaktifkan';

        return redirect()
            ->route('gate-entry.index', ['tab' => 'banned'])
            ->with('success', "Status Banned untuk {$bannedEntry->driver_name} {$state}.");
    }
}
