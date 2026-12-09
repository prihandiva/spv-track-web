<?php

namespace App\Http\Controllers;

use App\Models\Shipment;
use App\Models\SignatureStamp;
use App\Models\StampRevocation;
use App\Models\StampScanLog;
use App\Services\SignatureHashService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

class VerificationController extends Controller
{
    public function show(string $token, Request $request, SignatureHashService $hashService): Response
    {
        $stamp = SignatureStamp::with(['documents', 'latestRevocation'])
            ->where('token', trim($token))
            ->first();

        if (! $stamp) {
            return $this->withSecurityHeaders(
                response()->view('verification.not-found', [], 404)
            );
        }

        $disk = (string) config('signature.storage_disk', 'local');
        $recordHashValid = $hashService->verifyRecordHash($stamp);
        $ttdHashValid = $stamp->ttd_path
            && Storage::disk($disk)->exists($stamp->ttd_path)
            && hash_equals(
                (string) $stamp->ttd_hash,
                hash('sha256', Storage::disk($disk)->get($stamp->ttd_path))
            );

        $integrityValid = $recordHashValid && $ttdHashValid;

        if (! $integrityValid) {
            Log::warning('Integritas data stamp verifikasi tidak valid', [
                'token' => $stamp->token,
                'record_hash_valid' => $recordHashValid,
                'ttd_hash_valid' => $ttdHashValid,
                'ip' => $request->ip(),
            ]);
        }

        try {
            StampScanLog::create([
                'stamp_id' => $stamp->id,
                'scanned_at' => now(),
                'ip_hash' => hash('sha256', ((string) $request->ip()).'|'.config('app.key')),
                'user_agent' => Str::limit((string) $request->userAgent(), 495, ''),
            ]);
        } catch (Throwable) {
            // Logging scan bersifat opsional dan tidak boleh menggagalkan verifikasi
        }

        $revocation = $stamp->latestRevocation;
        $status = ! $integrityValid
            ? 'invalid'
            : ($revocation ? 'revoked' : 'valid');

        $latestDoc = $stamp->documents->first();
        $pdfHashPrefix = $latestDoc ? substr((string) $latestDoc->document_hash, 0, 8) : null;

        return $this->withSecurityHeaders(
            response()->view('verification.show', [
                'stamp' => $stamp,
                'status' => $status,
                'revocation' => $revocation,
                'latestDoc' => $latestDoc,
                'pdfHashPrefix' => $pdfHashPrefix,
                'shortToken' => $stamp->shortToken(),
            ])
        );
    }

    public function ttdImage(string $token): Response
    {
        $stamp = SignatureStamp::where('token', trim($token))->first();
        if (! $stamp || ! $stamp->ttd_path) {
            abort(404);
        }

        $disk = (string) config('signature.storage_disk', 'local');
        if (! Storage::disk($disk)->exists($stamp->ttd_path)) {
            abort(404);
        }

        $rawPng = Storage::disk($disk)->get($stamp->ttd_path);
        $watermarkedPng = $this->applySubtleWatermark($rawPng, 'ID: '.$stamp->shortToken());

        $response = response($watermarkedPng, 200, [
            'Content-Type' => 'image/png',
            'Content-Disposition' => 'inline; filename="ttd-'.$stamp->shortToken().'.png"',
            'Cache-Control' => 'private, max-age=0, no-store',
        ]);

        return $this->withSecurityHeaders($response);
    }

    public function checkPdf(string $token, Request $request): JsonResponse|RedirectResponse
    {
        $stamp = SignatureStamp::with('documents')
            ->where('token', trim($token))
            ->first();

        if (! $stamp) {
            if ($request->expectsJson()) {
                return response()->json(['matched' => false, 'message' => 'Dokumen tidak ditemukan.'], 404);
            }

            return back()->with('pdf_check_result', [
                'matched' => false,
                'message' => 'Dokumen tidak ditemukan.',
            ]);
        }

        $request->validate([
            'pdf_file' => ['required', 'file', 'mimes:pdf', 'max:51200'],
        ], [
            'pdf_file.required' => 'Pilih file PDF terlebih dahulu.',
            'pdf_file.mimes' => 'File yang diunggah harus berformat PDF.',
        ]);

        $uploadedPath = $request->file('pdf_file')->getRealPath();
        $uploadedHash = hash_file('sha256', $uploadedPath);

        $matchedDoc = $stamp->documents->first(
            fn ($doc) => hash_equals((string) $doc->document_hash, $uploadedHash)
        );

        $result = $matchedDoc
            ? [
                'matched' => true,
                'version' => $matchedDoc->version,
                'message' => "Cocok (versi {$matchedDoc->version})",
            ]
            : [
                'matched' => false,
                'version' => null,
                'message' => 'Tidak cocok',
            ];

        if ($request->expectsJson()) {
            return response()->json($result);
        }

        return back()->with('pdf_check_result', $result);
    }

    public function revoke(Request $request, Shipment $shipment): RedirectResponse
    {
        $user = auth()->user();
        if (! $user || ! ($user->isSuperadmin() || $user->isAdmin())) {
            abort(403, 'Hanya Admin/Superadmin yang dapat mencabut stamp.');
        }

        $validated = $request->validate([
            'reason' => ['required', 'string', 'min:5', 'max:1000'],
        ], [
            'reason.required' => 'Alasan pencabutan wajib diisi.',
            'reason.min' => 'Alasan pencabutan minimal 5 karakter.',
        ]);

        $gatePass = $shipment->resolvedGatePass();
        $stamp = $gatePass?->signatureStamp();
        if (! $stamp) {
            return redirect()->route('gate-pass.show', $shipment->id)
                ->with('error', 'Stamp verifikasi tidak ditemukan untuk Gate Pass ini.');
        }

        StampRevocation::create([
            'stamp_id' => $stamp->id,
            'reason' => trim($validated['reason']),
            'revoked_by' => $user->id,
            'revoked_at' => now(),
            'created_at' => now(),
        ]);

        $shipment->logActivity(
            action: 'gate_pass_revoked',
            title: "Stamp Gate Pass {$stamp->document_number} Dicabut",
            description: "Dicabut oleh {$user->nama_warehouse}. Alasan: ".trim($validated['reason']),
            changes: [
                'stamp_token' => ['label' => 'ID Verifikasi', 'old' => $stamp->shortToken(), 'new' => 'DICABUT'],
                'reason' => ['label' => 'Alasan Pencabutan', 'old' => '-', 'new' => trim($validated['reason'])],
            ],
            user: $user
        );

        return redirect()->route('gate-pass.show', $shipment->id)
            ->with('success', "Stamp {$stamp->document_number} telah dicabut. Data asli tetap tersimpan dan status verifikasi publik kini menampilkan DICABUT.");
    }

    protected function applySubtleWatermark(string $pngBinary, string $label): string
    {
        $img = @imagecreatefromstring($pngBinary);
        if (! $img) {
            return $pngBinary;
        }

        imagesavealpha($img, true);
        imagealphablending($img, true);

        $w = imagesx($img);
        $h = imagesy($img);
        // Abu-abu sangat halus agar tidak mengganggu keterbacaan TTD
        $watermarkColor = imagecolorallocatealpha($img, 100, 116, 139, 90);
        $x = max(8, $w - (strlen($label) * 7) - 10);
        $y = max(6, $h - 18);
        imagestring($img, 2, $x, $y, $label, $watermarkColor);

        ob_start();
        imagepng($img, null, 6);
        $out = ob_get_clean();
        imagedestroy($img);

        return $out ?: $pngBinary;
    }

    protected function withSecurityHeaders(Response $response): Response
    {
        return $response
            ->header('Content-Security-Policy', "frame-ancestors 'none'")
            ->header('X-Frame-Options', 'DENY')
            ->header('X-Content-Type-Options', 'nosniff')
            ->header('Referrer-Policy', 'no-referrer')
            ->header('X-Robots-Tag', 'noindex');
    }
}
