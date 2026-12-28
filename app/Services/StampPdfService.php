<?php

namespace App\Services;

use App\Models\GatePass;
use App\Models\Shipment;
use App\Models\SignatureStamp;
use App\Models\StampDocument;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use chillerlan\QRCode\Common\EccLevel;
use chillerlan\QRCode\Output\QRGdImagePNG;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class StampPdfService
{
    public function __construct(
        protected SignatureHashService $hashService
    ) {}

    /**
     * Hasilkan QR Code PNG resolusi tinggi (quietzone 4 modul, ECC M, hitam di atas putih)
     * yang hanya berisi URL verifikasi {VERIFY_BASE_URL}/v/{token}.
     */
    public function generateQrPngDataUri(string $token): string
    {
        $url = $this->hashService->buildVerifyUrl($token);

        $options = new QROptions([
            'outputInterface' => QRGdImagePNG::class,
            'returnResource' => true,
            'eccLevel' => EccLevel::M,
            'scale' => 10,
            'quietzoneSize' => 4,
            'imageTransparent' => false,
        ]);

        $qrResource = (new QRCode($options))->render($url);
        if (! $qrResource) {
            throw new RuntimeException('Gagal membuat QR Code verifikasi.');
        }

        ob_start();
        imagepng($qrResource, null, 6);
        $pngBinary = ob_get_clean();
        imagedestroy($qrResource);

        if (! $pngBinary) {
            throw new RuntimeException('Gagal mengonversi QR Code menjadi PNG.');
        }

        return 'data:image/png;base64,'.base64_encode($pngBinary);
    }

    /**
     * Ambil gambar TTD transparan dari salinan beku stamp (storage non-publik).
     */
    public function resolveTtdDataUri(?SignatureStamp $stamp): ?string
    {
        if (! $stamp || ! $stamp->ttd_path) {
            return null;
        }

        $disk = (string) config('signature.storage_disk', 'local');
        if (! Storage::disk($disk)->exists($stamp->ttd_path)) {
            return null;
        }

        $binary = Storage::disk($disk)->get($stamp->ttd_path);

        return 'data:image/png;base64,'.base64_encode($binary);
    }

    /**
     * Siapkan seluruh 3 stamp QR beku (Supervisor, Manager, Security) untuk sebuah Gate Pass.
     *
     * @return array{requested_issued: ?array, authorized_by: ?array, security_checked: ?array}
     */
    public function buildAllStampsForGatePass(?GatePass $gatePass): array
    {
        if (! $gatePass) {
            return [
                'requested_issued' => null,
                'authorized_by' => null,
                'acknowledge_by' => null,
                'security_checked' => null,
            ];
        }

        return [
            'requested_issued' => $this->buildStampViewData($gatePass->stampForRole(SignatureStamp::ROLE_REQUESTED_ISSUED)),
            'authorized_by' => $this->buildStampViewData($gatePass->stampForRole(SignatureStamp::ROLE_AUTHORIZED_BY)),
            'acknowledge_by' => $this->buildStampViewData($gatePass->stampForRole(SignatureStamp::ROLE_ACKNOWLEDGE_BY)),
            'security_checked' => $this->buildStampViewData($gatePass->stampForRole(SignatureStamp::ROLE_SECURITY_CHECKED)),
        ];
    }

    /**
     * Siapkan data stamp beku dari SignatureStamp untuk view PDF & preview.
     */
    public function buildStampViewData(?SignatureStamp $stamp): ?array
    {
        if (! $stamp) {
            return null;
        }

        return [
            'stamp' => $stamp,
            'token' => $stamp->token,
            'short_token' => $stamp->shortToken(),
            'signature_role' => $stamp->signature_role,
            'role_label' => $stamp->roleLabel(),
            'verify_url' => $this->hashService->buildVerifyUrl($stamp->token),
            'qr_data_uri' => $this->generateQrPngDataUri($stamp->token),
            'ttd_data_uri' => $this->resolveTtdDataUri($stamp),
            'signer_name' => $stamp->signer_name,
            'signer_position' => $stamp->signer_position,
            'signer_department' => $stamp->signer_department,
            'signer_nik' => $stamp->signer_nik,
            'document_number' => $stamp->document_number,
            'approved_at_wib' => $stamp->approved_at?->copy()->timezone('Asia/Jakarta')->format('d/m/Y H:i:s').' WIB',
        ];
    }

    /**
     * Terbitkan PDF versi baru untuk stamp (version 1 saat approve, version N+1 saat cetak ulang).
     * File disimpan sekali ke storage non-publik; hash SHA-256 dihitung dari file tersimpan.
     */
    public function publishVersion(SignatureStamp $stamp, Shipment $shipment, ?User $actor = null): StampDocument
    {
        @ini_set('memory_limit', '512M');
        @set_time_limit(180);

        $shipment->unsetRelation('gatePass');
        $shipment->unsetRelation('gatePasses');

        $shipment->loadMissing([
            'user',
            'karyawan',
            'karyawans',
            'productVariant',
            'evidenceItems.sopPhotoPoint',
            'containerInspection',
            'baleInspection.items',
            'truckChecklist',
            'sodiumContainerInspection',
            'sodiumPickingInspection',
            'yarnPicklist.items',
            'sliverPicklist',
            'gatePass.approver',
        ]);

        $shipmentPhotos = $this->collectReportPhotos($shipment, forPdf: true);
        $gatePass = $shipment->resolvedGatePass();
        $stampData = $this->buildStampViewData($stamp);
        $allStamps = $this->buildAllStampsForGatePass($gatePass);

        $pdf = Pdf::loadView('shipments.pdf', [
            'shipment' => $shipment,
            'shipmentPhotos' => $shipmentPhotos,
            'gatePassStampDataUri' => null,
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

        $pdfBinary = $pdf->output();
        if (! $pdfBinary) {
            throw new RuntimeException('Output PDF kosong saat rendering laporan.');
        }

        $disk = (string) config('signature.storage_disk', 'local');

        return DB::transaction(function () use ($stamp, $pdfBinary, $disk, $actor) {
            $nextVersion = ((int) StampDocument::where('stamp_id', $stamp->id)->max('version')) + 1;
            $relativePath = "stamp-documents/{$stamp->token}/v{$nextVersion}.pdf";

            if (! Storage::disk($disk)->put($relativePath, $pdfBinary)) {
                throw new RuntimeException('Gagal menyimpan file PDF ke storage non-publik.');
            }

            $storedBytes = Storage::disk($disk)->get($relativePath);
            $documentHash = hash('sha256', $storedBytes);
            $fileSize = strlen($storedBytes);

            return StampDocument::create([
                'stamp_id' => $stamp->id,
                'version' => $nextVersion,
                'file_path' => $relativePath,
                'document_hash' => $documentHash,
                'file_size' => $fileSize,
                'generated_at' => now(),
                'generated_by' => $actor?->id,
            ]);
        });
    }

    /**
     * Kumpulkan item foto evidence untuk laporan print / DomPDF.
     */
    public function collectReportPhotos(Shipment $shipment, bool $forPdf): Collection
    {
        $photoItems = collect();

        foreach ($shipment->evidenceItems as $ev) {
            $ext = strtolower(pathinfo($ev->file_path, PATHINFO_EXTENSION));
            if ($ev->tipe_item !== 'foto' || in_array($ext, ['mp4', 'mov', 'webm', '3gp', 'avi', 'm4v'], true)) {
                continue;
            }

            $fullPath = storage_path('app/public/'.$ev->file_path);
            if (! file_exists($fullPath)) {
                continue;
            }

            $src = $forPdf
                ? $this->prepareImageBase64ForPdf($fullPath)
                : asset('storage/'.$ev->file_path);

            if (! $src) {
                continue;
            }

            $photoItems->push([
                'point_no' => $ev->sopPhotoPoint?->urutan,
                'point_name' => $ev->sopPhotoPoint?->nama_titik ?? 'Bukti Loading',
                'point_desc' => $ev->sopPhotoPoint?->deskripsi ?? null,
                'is_extra' => (bool) $ev->is_tambahan,
                'tipe_item' => 'foto',
                'timestamp_wib' => $ev->captured_at
                    ? $ev->captured_at->format('d/m/Y H:i:s \W\I\B')
                    : ($ev->created_at ? $ev->created_at->format('d/m/Y H:i:s \W\I\B') : '-'),
                'image_src' => $src,
            ]);
        }

        return $photoItems->sortBy(fn ($item) => $item['point_no'] ?? 999)->values();
    }

    /**
     * Mempersiapkan base64 data URI teroptimasi untuk rendering DomPDF yang cepat dan ringan.
     */
    protected function prepareImageBase64ForPdf(string $filePath, int $maxDim = 1000): ?string
    {
        $info = @getimagesize($filePath);
        if (! $info) {
            return null;
        }

        $w = $info[0];
        $h = $info[1];
        $ext = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));

        if ($w > $h) {
            $newW = min($w, $maxDim);
            $newH = (int) round($h * ($newW / $w));
        } else {
            $newH = min($h, $maxDim);
            $newW = (int) round($w * ($newH / $h));
        }

        $src = match ($ext) {
            'png' => @imagecreatefrompng($filePath),
            'webp' => @imagecreatefromwebp($filePath),
            default => @imagecreatefromjpeg($filePath),
        };

        if (! $src) {
            return 'data:image/jpeg;base64,'.base64_encode(file_get_contents($filePath));
        }

        $dst = imagecreatetruecolor($newW, $newH);
        $white = imagecolorallocate($dst, 255, 255, 255);
        imagefilledrectangle($dst, 0, 0, $newW, $newH, $white);

        imagecopyresampled($dst, $src, 0, 0, 0, 0, $newW, $newH, $w, $h);
        imagedestroy($src);

        ob_start();
        imagejpeg($dst, null, 75);
        $data = ob_get_clean();
        imagedestroy($dst);

        if ($data) {
            return 'data:image/jpeg;base64,'.base64_encode($data);
        }

        return null;
    }
}
