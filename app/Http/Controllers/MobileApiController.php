<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Emkl;
use App\Models\EvidenceItem;
use App\Models\Karyawan;
use App\Models\ProductVariant;
use App\Models\Shipment;
use App\Models\SopPhotoPoint;
use App\Models\User;
use App\Services\OcrShipmentOrderService;
use App\Services\PhotoProcessingService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class MobileApiController extends Controller
{
    /**
     * Dashboard KPI & statistik operasional untuk aplikasi mobile.
     */
    public function dashboard(): JsonResponse
    {
        $totalShipments = Shipment::count();
        $totalSubmitted = Shipment::where('status', 'submitted')->count();
        $totalDraft = Shipment::where('status', 'draft')->count();
        $totalPetugas = Karyawan::where('status', 'aktif')->count();
        $successRate = $totalShipments > 0 ? round(($totalSubmitted / $totalShipments) * 100, 1) : 0;

        $todayDate = Carbon::today('Asia/Jakarta');
        $todayShipments = Shipment::whereDate('tanggal_staging', $todayDate)
            ->orWhere(function ($q) use ($todayDate) {
                $q->whereNull('tanggal_staging')->whereDate('created_at', $todayDate);
            })->count();

        $todaySubmitted = Shipment::where('status', 'submitted')
            ->where(function ($q) use ($todayDate) {
                $q->whereDate('tanggal_staging', $todayDate)
                    ->orWhere(function ($sq) use ($todayDate) {
                        $sq->whereNull('tanggal_staging')->whereDate('created_at', $todayDate);
                    });
            })->count();

        // 5 Shipment Terbaru
        $recentShipments = Shipment::with(['karyawan', 'evidenceItems'])
            ->latest()
            ->take(6)
            ->get()
            ->map(function ($s) {
                return [
                    'id' => $s->id,
                    'packing_list_no' => $s->packing_list_no,
                    'nomor_container_atau_plat' => $s->nomor_container_atau_plat,
                    'plat_nomor' => $s->plat_nomor,
                    'nama_sopir' => $s->nama_sopir,
                    'nomor_seal' => $s->nomor_seal,
                    'shipment_no' => $s->shipment_no,
                    'shipment_group' => $s->shipment_group,
                    'jenis_produk' => $s->jenis_produk,
                    'jenis_pengiriman' => $s->jenis_pengiriman,
                    'status' => $s->status,
                    'cuaca' => $s->cuaca,
                    'waktu' => $s->waktu,
                    'warehouse_lokasi' => $s->warehouse_lokasi,
                    'agen_forwarding' => $s->agen_forwarding,
                    'tujuan_pengiriman' => $s->tujuan_pengiriman,
                    'tanggal_staging' => $s->tanggal_staging ? Carbon::parse($s->tanggal_staging)->format('Y-m-d') : null,
                    'petugas_nama' => $s->karyawan?->nama ?? 'Petugas Lapangan',
                    'evidence_count' => $s->evidenceItems->count(),
                    'created_at' => $s->created_at->format('d M Y H:i'),
                ];
            });

        // Produk & Jenis
        $fiberCount = Shipment::where('jenis_produk', 'fiber')->count();
        $sodiumCount = Shipment::where('jenis_produk', 'sodium')->count();
        $yarnCount = Shipment::where('jenis_produk', 'yarn')->count();
        $sliverCount = Shipment::where('jenis_produk', 'sliver')->count();
        $exportCount = Shipment::where('jenis_pengiriman', 'export')->count();
        $lokalCount = Shipment::where('jenis_pengiriman', 'lokal')->count();

        return response()->json([
            'success' => true,
            'data' => [
                'total_shipments' => $totalShipments,
                'total_submitted' => $totalSubmitted,
                'total_draft' => $totalDraft,
                'total_petugas' => $totalPetugas,
                'success_rate' => $successRate,
                'today_shipments' => $todayShipments,
                'today_submitted' => $todaySubmitted,
                'jenis_produk' => [
                    'fiber' => $fiberCount,
                    'sodium' => $sodiumCount,
                    'yarn' => $yarnCount,
                    'sliver' => $sliverCount,
                ],
                'jenis_pengiriman' => [
                    'export' => $exportCount,
                    'lokal' => $lokalCount,
                ],
                'recent_shipments' => $recentShipments,
            ],
        ]);
    }

    /**
     * Daftar seluruh Shipment dengan pencarian & filter.
     */
    public function shipments(Request $request): JsonResponse
    {
        $query = Shipment::with(['karyawan', 'karyawans', 'evidenceItems'])->latest();

        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('packing_list_no', 'like', "%{$search}%")
                    ->orWhere('nomor_container_atau_plat', 'like', "%{$search}%")
                    ->orWhere('plat_nomor', 'like', "%{$search}%")
                    ->orWhere('shipment_no', 'like', "%{$search}%")
                    ->orWhere('shipment_group', 'like', "%{$search}%")
                    ->orWhere('nama_sopir', 'like', "%{$search}%")
                    ->orWhere('agen_forwarding', 'like', "%{$search}%")
                    ->orWhere('tujuan_pengiriman', 'like', "%{$search}%");
            });
        }

        if ($type = $request->input('type')) {
            if ($type !== 'semua') {
                $query->where('jenis_pengiriman', $type);
            }
        }

        if ($status = $request->input('status')) {
            if ($status !== 'semua') {
                $query->where('status', $status);
            }
        }

        $shipments = $query->paginate($request->input('per_page', 20));

        return response()->json([
            'success' => true,
            'data' => $shipments->items(),
            'current_page' => $shipments->currentPage(),
            'last_page' => $shipments->lastPage(),
            'total' => $shipments->total(),
        ]);
    }

    /**
     * Detail Shipment dan seluruh item evidence.
     */
    public function shipmentDetail(Shipment $shipment): JsonResponse
    {
        $shipment->load(['karyawan', 'karyawans', 'productVariant', 'evidenceItems.sopPhotoPoint']);

        $evidenceList = $shipment->evidenceItems->map(function ($ev) {
            return [
                'id' => $ev->id,
                'sop_photo_point_id' => $ev->sop_photo_point_id,
                'point_urutan' => $ev->sopPhotoPoint?->urutan,
                'point_nama' => $ev->sopPhotoPoint?->nama_titik ?? 'Foto Ekstra',
                'file_name' => $ev->file_name,
                'file_url' => asset('storage/'.$ev->file_path),
                'api_file_url' => url('api/evidence/'.$ev->id.'/file'),
                'tipe_item' => $ev->tipe_item,
                'captured_at' => $ev->captured_at ? $ev->captured_at->format('Y-m-d H:i:s \W\I\B') : null,
                'is_tambahan' => $ev->is_tambahan,
            ];
        });


        return response()->json([
            'success' => true,
            'data' => [
                'shipment' => $shipment,
                'evidence_items' => $evidenceList,
                'required_inspection_forms' => $shipment->requiredInspectionForms(),
                'variant_display_label' => $shipment->variant_display_label,
            ],
        ]);
    }

    /**
     * Buat data Shipment baru (Draft) dari Field App.
     */
    public function storeShipment(Request $request): JsonResponse
    {
        if (! $request->has('karyawan_ids') && $request->filled('karyawan_id')) {
            $request->merge(['karyawan_ids' => [(int) $request->input('karyawan_id')]]);
        }

        $validated = $request->validate([
            'user_id' => 'nullable|exists:users,id',
            'jenis_produk' => 'required|string|max:100',
            'product_variant_id' => 'nullable|exists:product_variants,id',
            'jenis_pengiriman' => 'required|in:export,lokal',
            'packing_list_no' => 'required|numeric|digits:9',
            'shipment_group' => 'required_if:jenis_pengiriman,export|nullable|numeric|digits:9',
            'shipment_no' => 'required|numeric|digits:9',
            'agen_forwarding' => 'nullable|string',
            'tujuan_pengiriman' => 'nullable|string',
            'plat_nomor' => 'required|string|max:255',
            'nama_sopir' => 'nullable|string|max:255',
            'nomor_seal' => 'nullable|string|max:255',
            'nomor_container_atau_plat' => 'required|string|max:255',
            'cuaca' => ['required', \Illuminate\Validation\Rule::in(\App\Services\SystemOptionService::cuacaValues())],
            'waktu' => ['required', \Illuminate\Validation\Rule::in(\App\Services\SystemOptionService::waktuValues())],
            'tanggal_staging' => 'required|date',
            'warehouse_lokasi' => 'required|string|max:50',
            'karyawan_ids' => 'required|array|min:1',
        ]);

        $validated['jenis_produk'] = strtolower(trim((string) $validated['jenis_produk']));

        if (! empty($validated['product_variant_id'])) {
            $variant = ProductVariant::find($validated['product_variant_id']);
            if ($variant) {
                $validated['product_variant_code'] = $variant->code;
                $validated['product_variant_name'] = $variant->name;
                $validated['product_variant_spec'] = $variant->short_spec;
            }
        }

        $karyawanIds = array_values(array_unique(array_filter((array) $validated['karyawan_ids'])));
        $validated['karyawan_id'] = $karyawanIds[0] ?? null;

        // Tentukan user_id: prioritas dari payload request / auth, atau akun operator/admin aktif secara dinamis
        $targetUserId = $validated['user_id'] ?? auth()->id();
        if (! $targetUserId) {
            $targetUserId = User::where('role', 'operator')->value('id')
                ?? User::where('role', 'admin')->value('id')
                ?? User::value('id');
        }

        if (! $targetUserId) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal membuat shipment: Tidak ditemukan akun pengguna aktif di sistem.',
            ], 422);
        }

        $validated['user_id'] = $targetUserId;
        $validated['status'] = 'draft';
        if (empty($validated['nama_sopir'])) {
            $validated['nama_sopir'] = '-';
        }

        $shipment = Shipment::create(collect($validated)->except(['karyawan_ids'])->toArray());
        $shipment->karyawans()->sync($karyawanIds);

        return response()->json([
            'success' => true,
            'message' => 'Shipment draft berhasil dibuat',
            'data' => $shipment->load(['karyawans', 'productVariant']),
            'required_inspection_forms' => $shipment->requiredInspectionForms(),
        ], 201);
    }

    /**
     * Upload evidence foto/video untuk SOP point.
     */
    public function uploadEvidence(Request $request, Shipment $shipment): JsonResponse
    {
        if ($shipment->status === 'submitted') {
            return response()->json([
                'success' => false,
                'message' => 'Dokumen pengiriman telah disubmit final. Bukti foto evidence telah dikunci permanen demi keaslian timestamp dan tidak dapat diubah lagi.',
            ], 403);
        }

        if (auth()->check() && ! auth()->user()->canEditShipment($shipment)) {
            $creator = $shipment->user?->nama_warehouse ? 'Dibuat oleh: ' . $shipment->user->nama_warehouse : 'Operator lain';
            return response()->json([
                'success' => false,
                'message' => "Akses ditolak: Anda hanya diperbolehkan mengunggah bukti foto untuk shipment milik akun Anda ({$creator}).",
            ], 403);
        }

        try {
            $request->validate([
                'sop_photo_point_id' => 'nullable|exists:sop_photo_points,id',
                'file' => [
                    'required',
                    'file',
                    'max:51200', // 50MB
                    function ($attribute, $value, $fail) use ($request) {
                        $ext = strtolower($value->getClientOriginalExtension());
                        $mime = $value->getMimeType() ?? '';
                        $pointId = $request->input('sop_photo_point_id');
                        $point = $pointId ? SopPhotoPoint::find($pointId) : null;

                        $isVideo = in_array($ext, ['mp4', 'mov', 'webm', '3gp', 'avi', 'm4v', 'quicktime'])
                            || str_starts_with($mime, 'video/')
                            || ($point && $point->tipe_item === 'video');

                        if ($isVideo) {
                            $maxBytes = 6 * 1024 * 1024; // 6MB
                            if ($value->getSize() > $maxBytes) {
                                $sizeMb = round($value->getSize() / (1024 * 1024), 2);
                                $fail("Ukuran video ({$sizeMb}MB) melebihi batas maksimal 6MB. Gagal unggah video.");
                            }
                        }
                    },
                ],
                'is_tambahan' => 'nullable|boolean',
                'captured_at' => 'nullable|string',
            ], [
                'file.required' => 'File bukti wajib diunggah.',
                'file.file' => 'Berkas yang diunggah harus berupa file yang valid.',
                'file.max' => 'Ukuran file melebihi batas maksimal server.',
            ]);

            $file = $request->file('file');
            $ext = strtolower($file->getClientOriginalExtension());
            $pointId = $request->input('sop_photo_point_id');

            $capturedAt = $request->input('captured_at') ? Carbon::parse($request->input('captured_at')) : now();
            $timestampText = $capturedAt->format('Y-m-d H:i:s').' WIB';

            // Penamaan berkas: gunakan nomor kontainer, atau fallback ke nomor plat jika kontainer bernilai '0' / kosong
            $identitasFile = $shipment->identitas_pengiriman;
            $safePrefix = preg_replace('/[^A-Za-z0-9]/', '', $identitasFile) ?: 'SPV';
            $count = $shipment->evidenceItems()->count() + 1;
            $fileName = "{$safePrefix}_p{$pointId}_{$count}.{$ext}";

            $storageDir = storage_path("app/public/shipments/{$shipment->id}");
            if (! is_dir($storageDir)) {
                @mkdir($storageDir, 0775, true);
            }
            $targetPath = "{$storageDir}/{$fileName}";
            $relPath = "shipments/{$shipment->id}/{$fileName}";

            $point = $pointId ? SopPhotoPoint::find($pointId) : null;
            $pointTitle = $point ? "TITIK {$point->urutan}: {$point->nama_titik}" : ($request->boolean('is_tambahan') ? 'FOTO EKSTRA' : 'EVIDENCE');
            $watermarkSubText = ($identitasFile !== 'SPV') ? $identitasFile : null;

            $isVideo = in_array($ext, ['mp4', 'mov', 'webm', '3gp', 'avi', 'm4v', 'quicktime'])
                || str_starts_with($file->getMimeType() ?? '', 'video/')
                || ($point && $point->tipe_item === 'video');

            try {
                if ($isVideo) {
                    app(PhotoProcessingService::class)->watermarkVideoSingleFile(
                        sourcePath: $file->getPathname(),
                        targetPath: $targetPath,
                        stampText: $timestampText,
                        title: $pointTitle,
                        subText: $watermarkSubText
                    );
                } elseif (in_array($ext, ['jpg', 'jpeg', 'png', 'webp']) && extension_loaded('gd')) {
                    app(PhotoProcessingService::class)->watermarkSingleFile(
                        sourcePath: $file->getPathname(),
                        targetPath: $targetPath,
                        stampText: $timestampText,
                        title: $pointTitle,
                        subText: $watermarkSubText
                    );
                } else {
                    $file->move($storageDir, $fileName);
                }
            } catch (\Throwable $e) {
                Log::warning('Mobile upload evidence watermark failed: '.$e->getMessage());
                if (! file_exists($targetPath)) {
                    $file->move($storageDir, $fileName);
                }
            }

            // Pastikan ukuran file video yang tersimpan di server tidak melebihi 6MB
            $fileSize = file_exists($targetPath) ? filesize($targetPath) : null;
            if ($isVideo && $fileSize && $fileSize > 6 * 1024 * 1024) {
                @unlink($targetPath);
                return response()->json([
                    'success' => false,
                    'message' => 'Ukuran video yang tersimpan di server melebihi batas maksimal 6MB. Gagal menyimpan video.',
                ], 422);
            }

            $evidence = EvidenceItem::updateOrCreate(
                [
                    'shipment_id' => $shipment->id,
                    'sop_photo_point_id' => $pointId,
                ],
                [
                    'file_path' => $relPath,
                    'file_name' => $fileName,
                    'size' => $fileSize,
                    'sha256' => file_exists($targetPath) ? hash_file('sha256', $targetPath) : null,
                    'tipe_item' => $isVideo ? 'video' : 'foto',
                    'captured_at' => $capturedAt,
                    'gps_lat' => $request->filled('gps_lat') ? (float) $request->input('gps_lat') : null,
                    'gps_lng' => $request->filled('gps_lng') ? (float) $request->input('gps_lng') : null,
                    'is_tambahan' => $request->boolean('is_tambahan', false),
                    'uploaded_by' => $request->input('user_id') ?: auth()->id(),
                ]
            );

            return response()->json([
                'success' => true,
                'message' => 'Evidence berhasil diunggah',
                'data' => [
                    'evidence_id' => $evidence->id,
                    'file_url' => asset('storage/'.$relPath),
                    'captured_at' => $capturedAt->format('Y-m-d H:i:s \W\I\B'),
                    'uploaded_count' => $shipment->evidenceItems()->count(),
                ],
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Validasi gagal: '.implode(', ', array_map(fn ($v) => implode(' ', $v), $e->errors())),
                'errors' => $e->errors(),
            ], 422);
        } catch (\Throwable $e) {
            Log::error('Upload evidence error: '.$e->getMessage(), [
                'exception' => $e,
                'file' => $e->getFile(),
                'line' => $e->getLine(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Gagal mengunggah evidence: '.$e->getMessage(),
            ], 500);
        }
    }

    /**
     * Submit final shipment.
     */
    public function finalizeShipment(Request $request, Shipment $shipment): JsonResponse
    {
        if ($shipment->status === 'submitted') {
            return response()->json([
                'success' => false,
                'message' => 'Dokumen pengiriman telah disubmit final sebelumnya.',
            ], 403);
        }

        if (auth()->check() && ! auth()->user()->canEditShipment($shipment)) {
            $creator = $shipment->user?->nama_warehouse ? 'Dibuat oleh: ' . $shipment->user->nama_warehouse : 'Operator lain';
            return response()->json([
                'success' => false,
                'message' => "Akses ditolak: Anda hanya diperbolehkan melakukan submit final untuk shipment milik akun Anda ({$creator}).",
            ], 403);
        }
        $validated = $request->validate([
            'waktu_kedatangan_container' => 'required|date',
            'waktu_keberangkatan_container' => 'required|date',
            'packing_list_no' => 'nullable|string|max:255',
            'tujuan_pengiriman' => 'nullable|string',
            'agen_forwarding' => 'nullable|string',
        ]);

        $mandatoryPointIds = SopPhotoPoint::where('wajib', true)->pluck('id');
        $uploadedPointIds = $shipment->evidenceItems()->whereNotNull('sop_photo_point_id')->pluck('sop_photo_point_id')->unique();
        $missingPoints = $mandatoryPointIds->diff($uploadedPointIds);

        if ($missingPoints->isNotEmpty()) {
            return response()->json([
                'success' => false,
                'message' => 'Seluruh titik foto wajib ('.$mandatoryPointIds->count().' titik) harus diunggah sebelum submit.',
                'missing_count' => $missingPoints->count(),
            ], 422);
        }

        $updates = [
            'waktu_kedatangan_container' => $validated['waktu_kedatangan_container'],
            'waktu_keberangkatan_container' => $validated['waktu_keberangkatan_container'],
            'status' => 'submitted',
            'submitted_at' => now(),
        ];

        if (! empty($validated['packing_list_no'])) {
            $updates['packing_list_no'] = $validated['packing_list_no'];
        }
        if (! empty($validated['tujuan_pengiriman'])) {
            $updates['tujuan_pengiriman'] = $validated['tujuan_pengiriman'];
        }
        if (! empty($validated['agen_forwarding'])) {
            $updates['agen_forwarding'] = $validated['agen_forwarding'];
        }

        $shipment->update($updates);

        // Catat jejak audit aktivitas Dokumen Disubmit Final via Mobile
        $actorUser = auth()->user() ?? ($request->filled('user_id') ? User::find($request->input('user_id')) : null);
        $roleName = $actorUser ? $actorUser->role_display_name : 'Operator Mobile App';
        $shipment->logActivity(
            action: 'submitted',
            title: "Dokumen Disubmit Final oleh {$roleName}",
            description: 'Seluruh foto evidence SOP telah diverifikasi dan dokumen disubmit ke sistem via Mobile App',
            changes: [
                'status' => [
                    'from' => 'draft',
                    'to' => 'submitted',
                ],
            ],
            user: $actorUser
        );

        return response()->json([
            'success' => true,
            'message' => 'Shipment berhasil diselesaikan dan disubmit secara permanen!',
            'data' => $shipment,
        ]);
    }

    /**
     * Daftar Master Karyawan / Petugas Aktif.
     */
    public function getKaryawans(): JsonResponse
    {
        $karyawans = Karyawan::where('status', 'aktif')->orderBy('nama')->get();

        return response()->json([
            'success' => true,
            'data' => $karyawans,
        ]);
    }

    /**
     * Daftar 27 SOP Photo Points.
     */
    public function getSopPoints(): JsonResponse
    {
        $points = SopPhotoPoint::orderBy('urutan')->get();

        return response()->json([
            'success' => true,
            'data' => $points,
        ]);
    }

    /**
     * Daftar Master Varian & Spesifikasi Produk Aktif (Fiber, Sodium, Yarn, Sliver).
     */
    public function getProductVariants(Request $request): JsonResponse
    {
        $query = ProductVariant::where('is_active', true)
            ->orderBy('commodity')
            ->orderBy('sort_order')
            ->orderBy('code');

        if ($commodity = $request->input('commodity')) {
            $query->where('commodity', strtolower(trim((string) $commodity)));
        }

        $variants = $query->get();

        return response()->json([
            'success' => true,
            'data' => $variants,
            'grouped' => $variants->groupBy('commodity'),
        ]);
    }

    /**
     * Daftar Master EMKL & Agen Forwarding Aktif.
     */
    public function getEmkls(): JsonResponse
    {
        $emkls = Emkl::active()
            ->orderBy('nama')
            ->get(['id', 'nama']);

        return response()->json([
            'success' => true,
            'data' => $emkls,
        ]);
    }

    /**
     * Daftar Master Customer Aktif (deduplicated Name untuk dropdown).
     */
    public function getCustomers(): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => Customer::getDropdownOptions(),
        ]);
    }

    /**
     * OCR Shipment Order untuk Auto-Fill.
     */
    public function ocrShipmentOrder(Request $request, OcrShipmentOrderService $ocrService): JsonResponse
    {
        $request->validate(['image' => 'required|image|max:20480']);

        return response()->json(
            $ocrService->extractFromUpload($request->file('image'))
        );
    }

    /**
     * Stream file evidence langsung dari storage dengan header CORS.
     */
    public function serveEvidenceFile(EvidenceItem $evidence)
    {
        $path = storage_path('app/public/' . $evidence->file_path);
        if (! file_exists($path)) {
            return response()->json(['error' => 'File tidak ditemukan'], 404);
        }

        return response()->file($path, [
            'Content-Type' => $evidence->tipe_item === 'video' ? 'video/mp4' : 'image/jpeg',
            'Access-Control-Allow-Origin' => '*',
            'Access-Control-Allow-Methods' => 'GET, POST, OPTIONS',
            'Access-Control-Allow-Headers' => '*',
            'Cross-Origin-Resource-Policy' => 'cross-origin',
            'Cache-Control' => 'no-cache, private',
        ]);
    }
}

