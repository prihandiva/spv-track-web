<?php

namespace App\Services;

use App\Models\GatePass;
use App\Models\Shipment;
use App\Models\SignatureStamp;
use App\Models\SystemSetting;
use App\Models\User;
use Carbon\Carbon;
use chillerlan\QRCode\Common\EccLevel;
use chillerlan\QRCode\Output\QRGdImagePNG;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

class GatePassApprovalService
{
    public function __construct(
        protected SignatureHashService $hashService,
        protected StampPdfService $stampPdfService
    ) {}
    /**
     * Normalisasi nomor surat jalan agar berawalan "SJ" tanpa duplikasi ("SJSJ...").
     */
    public static function formatSuratJalan(?string $raw): string
    {
        $clean = strtoupper(trim((string) $raw));
        if ($clean === '') {
            return 'SJ-';
        }

        if (str_starts_with($clean, 'SJ')) {
            return $clean;
        }

        return 'SJ'.$clean;
    }

    /**
     * Menyiapkan default payload form Gate Pass berdasarkan data Shipment & Inspeksi (Fiber & Sodium).
     */
    public function buildDefaultData(Shipment $shipment): array
    {
        $commodity = strtolower(trim((string) ($shipment->jenis_produk ?: 'fiber')));
        $variant = $shipment->productVariant;
        $purpose = strtolower((string) $shipment->jenis_pengiriman) === 'export' ? 'EXP' : 'LOKAL';
        $containerNo = trim((string) ($shipment->nomor_container_atau_plat ?? ''));
        $sealNo = trim((string) ($shipment->nomor_seal ?? ''));

        if ($commodity === 'sodium') {
            $picking = $shipment->sodiumPickingInspection;
            $sContainer = $shipment->sodiumContainerInspection;
            $variantAttrs = $variant?->attributes ?? [];

            $to = trim((string) ($shipment->tujuan_pengiriman ?: ($picking?->pelanggan ?: ($sContainer?->customer ?? ''))));
            $truckNo = trim((string) ($shipment->plat_nomor ?: ($picking?->no_polisi ?: ($sContainer?->truck_id ?? ''))));
            $driverName = trim((string) ($shipment->nama_sopir ?: ($picking?->sopir_nama ?: ($sContainer?->driver_name ?? ''))));
            $qty = $picking?->jumlah_bags ?? $sContainer?->quantity_bags;
            $unit = $variant?->default_unit ?: 'BAGS';

            $packagingKg = $picking?->packaging_kg ?? $sContainer?->packaging_kg ?? ($variantAttrs['packaging_kg'] ?? null);
            $sjRaw = $picking?->surat_jalan ?: ($sContainer?->packing_list_no ?: $shipment->packing_list_no);
            $sjFormatted = self::formatSuratJalan($sjRaw);

            $descriptionLines = array_values(array_filter([
                'Sodium Sulphate',
                ($containerNo !== '' && $containerNo !== '0') ? $containerNo : null,
                $sealNo !== '' ? $sealNo : null,
            ]));

            $remarksLines = array_values(array_filter([
                $packagingKg ? "@ {$packagingKg} kgs SPV Logo" : null,
                $sjFormatted,
                trim((string) ($shipment->agen_forwarding ?? '')) ?: null,
            ]));

            return [
                'commodity' => $commodity,
                'checklist_items' => GatePass::DEFAULT_CHECKLIST,
                'to_recipient' => $to,
                'truck_no' => $truckNo,
                'driver_name' => $driverName,
                'qty' => $qty,
                'unit' => $unit,
                'description_lines' => $descriptionLines,
                'purpose' => $purpose,
                'remarks' => implode("\n", $remarksLines),
            ];
        }

        if ($commodity === 'yarn') {
            $picklist = $shipment->yarnPicklist;
            $to = trim((string) ($shipment->tujuan_pengiriman ?: ($picklist?->customer_name ?? '')));
            $truckNo = trim((string) ($shipment->plat_nomor ?: ($picklist?->plat_nomor ?? '')));
            $driverName = trim((string) ($shipment->nama_sopir ?: ($picklist?->driver_name ?? '')));
            $qty = $picklist?->total_karung;
            $unit = $variant?->default_unit ?: 'Karung';

            $activeTypes = $picklist?->items?->filter(fn ($i) => ($i->karung > 0 || $i->pallet > 0))
                ->pluck('yarn_type')
                ->unique()
                ->implode(', ');
            $typeLabel = $activeTypes ?: ($shipment->product_variant_name ?: 'YARN');
            $sjFormatted = self::formatSuratJalan($shipment->packing_list_no);

            $descriptionLines = array_values(array_filter([
                '- YARN',
                $typeLabel,
                trim((($containerNo !== '' && $containerNo !== '0') ? $containerNo.'   ' : '').$sjFormatted),
                $sealNo !== '' ? $sealNo : null,
            ]));

            $remarksLines = array_values(array_filter([
                $picklist?->total_pallet ? "{$picklist->total_pallet} Pallet" : null,
                ($picklist && (float) $picklist->total_nett > 0) ? 'Nett: '.number_format((float) $picklist->total_nett, 3).' Kg' : null,
            ]));

            return [
                'commodity' => $commodity,
                'checklist_items' => GatePass::DEFAULT_CHECKLIST,
                'to_recipient' => $to,
                'truck_no' => $truckNo,
                'driver_name' => $driverName,
                'qty' => $qty,
                'unit' => $unit,
                'description_lines' => $descriptionLines,
                'purpose' => $purpose,
                'remarks' => implode("\n", $remarksLines),
            ];
        }

        if ($commodity === 'sliver') {
            $picklist = $shipment->sliverPicklist;
            $to = trim((string) ($shipment->tujuan_pengiriman ?: ($picklist?->customer_name ?? '')));
            $truckNo = trim((string) ($shipment->plat_nomor ?: ($picklist?->plat_nomor ?? '')));
            $driverName = trim((string) ($shipment->nama_sopir ?: ($picklist?->driver_name ?? '')));
            $qty = $picklist?->total_bags;
            $unit = $variant?->default_unit ?: 'Bags';
            $sliverType = $picklist?->sliver_type ?: ($shipment->product_variant_name ?: null);
            $sjFormatted = self::formatSuratJalan($shipment->packing_list_no);

            $descriptionLines = array_values(array_filter([
                '- SLIVER',
                $sliverType,
                trim((($containerNo !== '' && $containerNo !== '0') ? $containerNo.'   ' : '').$sjFormatted),
                $sealNo !== '' ? $sealNo : null,
            ]));

            $remarksLines = array_values(array_filter([
                ($picklist && (float) $picklist->total_kgs > 0) ? 'Total: '.number_format((float) $picklist->total_kgs, 3).' Kgs' : null,
                $picklist?->remark ?: null,
            ]));

            return [
                'commodity' => $commodity,
                'checklist_items' => GatePass::DEFAULT_CHECKLIST,
                'to_recipient' => $to,
                'truck_no' => $truckNo,
                'driver_name' => $driverName,
                'qty' => $qty,
                'unit' => $unit,
                'description_lines' => $descriptionLines,
                'purpose' => $purpose,
                'remarks' => implode("\n", $remarksLines),
            ];
        }

        $baleInspection = $shipment->baleInspection;

        $to = trim((string) ($shipment->tujuan_pengiriman ?: ($baleInspection?->nama_pelanggan ?? '')));
        $truckNo = trim((string) ($shipment->plat_nomor ?? ''));
        $driverName = trim((string) ($shipment->nama_sopir ?? ''));
        $qty = $baleInspection?->jumlah_bale;
        $unit = $variant?->default_unit ?: 'Bale';

        $sjRaw = $baleInspection?->nomor_surat_jalan ?: $shipment->packing_list_no;
        $sjFormatted = self::formatSuratJalan($sjRaw);

        $specLine = $shipment->product_variant_spec
            ?: ($variant?->short_spec ?: ($shipment->product_variant_code ?: null));

        $descriptionLines = array_values(array_filter([
            '- '.strtoupper($commodity ?: 'FIBER'),
            $specLine,
            trim($containerNo.'   '.$sjFormatted),
            $sealNo !== '' ? $sealNo : null,
        ], fn ($line) => $line !== null && trim((string) $line) !== ''));

        return [
            'commodity' => $commodity,
            'checklist_items' => GatePass::DEFAULT_CHECKLIST,
            'to_recipient' => $to,
            'truck_no' => $truckNo,
            'driver_name' => $driverName,
            'qty' => $qty,
            'unit' => $unit,
            'description_lines' => $descriptionLines,
            'purpose' => $purpose,
            'remarks' => '',
        ];
    }

    /**
     * Mengalokasikan nomor seri Gate Pass berikutnya secara atomik per komoditas.
     */
    public function allocateNextSerial(string $commodity): array
    {
        $key = strtolower(trim($commodity ?: 'fiber'));
        $defaults = match ($key) {
            'sodium' => ['prefix' => 'S', 'next' => 94704, 'digits' => 5],
            'yarn' => ['prefix' => 'Y', 'next' => 100001, 'digits' => 6],
            'sliver' => ['prefix' => 'SL', 'next' => 100001, 'digits' => 6],
            default => ['prefix' => 'F', 'next' => 175452, 'digits' => 6],
        };

        $prefixKey = "gate_pass_{$key}_prefix";
        $nextKey = "gate_pass_{$key}_next_number";
        $digitsKey = "gate_pass_{$key}_digits";

        return DB::transaction(function () use ($prefixKey, $nextKey, $digitsKey, $defaults) {
            $prefixRow = SystemSetting::where('key', $prefixKey)->lockForUpdate()->first();
            $nextRow = SystemSetting::where('key', $nextKey)->lockForUpdate()->first();
            $digitsRow = SystemSetting::where('key', $digitsKey)->lockForUpdate()->first();

            $prefix = strtoupper(trim((string) ($prefixRow?->value ?? $defaults['prefix']))) ?: $defaults['prefix'];
            $number = (int) ($nextRow?->value ?? $defaults['next']);
            $digits = max(1, (int) ($digitsRow?->value ?? $defaults['digits']));

            // Pastikan tidak pernah tabrakan jika sudah ada di gate_passes
            while (GatePass::where('gate_pass_no', $prefix.' '.str_pad((string) $number, $digits, '0', STR_PAD_LEFT))->exists()) {
                $number++;
            }

            $padded = str_pad((string) $number, $digits, '0', STR_PAD_LEFT);
            $gatePassNo = "{$prefix} {$padded}";

            SystemSetting::set($prefixKey, $prefix);
            SystemSetting::set($nextKey, $number + 1);
            SystemSetting::set($digitsKey, $digits);

            return [
                'prefix' => $prefix,
                'number' => $number,
                'gate_pass_no' => $gatePassNo,
            ];
        });
    }

    /**
     * Menghasilkan gambar stempel QR Approval PNG via PHP GD (mengikuti pola PhotoProcessingService)
     * dan menyimpannya ke storage publik.
     */
    public function generateApprovalStamp(GatePass $gatePass, User $signer, Carbon $signedAt): array
    {
        $signedAtWib = $signedAt->copy()->timezone('Asia/Jakarta');
        $token = $gatePass->verification_token ?: strtoupper(Str::random(12));

        $shipment = $gatePass->shipment;
        $containerNo = $shipment?->nomor_container_atau_plat ?: '-';
        $sjRaw = $shipment?->baleInspection?->nomor_surat_jalan
            ?: ($shipment?->sodiumPickingInspection?->surat_jalan ?: $shipment?->packing_list_no);
        $sjNo = self::formatSuratJalan($sjRaw);

        $qrPayloadLines = [
            'SPV-TRACK GATE PASS APPROVAL',
            'Gate Pass No : '.$gatePass->gate_pass_no,
            'Signed By    : '.strtoupper((string) $signer->nama_warehouse),
            'Position     : '.($signer->posisi ?: '-'),
            'Department   : '.($signer->departemen ?: '-'),
            'Employee No  : '.($signer->nomor_karyawan ?: '-'),
            'Signed Date  : '.$signedAtWib->format('d/m/Y H:i:s').' WIB',
            'Container    : '.$containerNo,
            'Surat Jalan  : '.$sjNo,
            'Verify Token : '.$token,
            'Verify URL   : '.route('gate-pass.verify', $token),
        ];
        $qrPayload = implode("\n", $qrPayloadLines);

        // 1. Render QR Code sebagai GD image resource
        $options = new QROptions([
            'outputInterface' => QRGdImagePNG::class,
            'returnResource' => true,
            'eccLevel' => EccLevel::M,
            'scale' => 6,
            'quietzoneSize' => 1,
            'imageTransparent' => false,
        ]);

        $qrResource = (new QRCode($options))->render($qrPayload);
        if (! $qrResource) {
            throw new RuntimeException('Gagal membuat resource QR Code untuk stempel Gate Pass.');
        }

        $qrW = imagesx($qrResource);
        $qrH = imagesy($qrResource);

        // 2. Kanvas kartu stempel approval (mengikuti referensi gambar hijau + checklist + QR + detail signer)
        $canvasW = 680;
        $canvasH = 260;
        $canvas = imagecreatetruecolor($canvasW, $canvasH);
        imagealphablending($canvas, true);
        imagesavealpha($canvas, true);

        $white = imagecolorallocate($canvas, 255, 255, 255);
        $green = imagecolorallocate($canvas, 5, 158, 61);
        $greenSoft = imagecolorallocate($canvas, 220, 252, 231);
        $darkText = imagecolorallocate($canvas, 17, 24, 39);
        $mutedText = imagecolorallocate($canvas, 75, 85, 99);
        $borderGray = imagecolorallocate($canvas, 229, 231, 235);

        imagefilledrectangle($canvas, 0, 0, $canvasW, $canvasH, $white);

        // Border luar halus kartu stempel
        imagerectangle($canvas, 1, 1, $canvasW - 2, $canvasH - 2, $borderGray);

        // Garis aksen bracket hijau di sisi kiri (meniru desain referensi)
        imagefilledrectangle($canvas, 14, 20, 20, $canvasH - 20, $green);
        imagefilledrectangle($canvas, 14, 20, 44, 25, $green);
        imagefilledrectangle($canvas, 14, $canvasH - 25, 44, $canvasH - 20, $green);

        // Lingkaran & ikon checklist hijau di kiri atas ("Signed by:")
        $cx = 64;
        $cy = 34;
        imagefilledellipse($canvas, $cx, $cy, 28, 28, $greenSoft);
        imagesetthickness($canvas, 3);
        imageline($canvas, $cx - 7, $cy + 1, $cx - 2, $cy + 6, $green);
        imageline($canvas, $cx - 2, $cy + 6, $cx + 7, $cy - 5, $green);
        imagesetthickness($canvas, 1);

        $fontBold = $this->resolveFont(true);
        $fontRegular = $this->resolveFont(false);

        $this->drawText($canvas, $fontRegular, 14, 86, 40, $mutedText, 'Signed by:');

        // 3. Tempel QR Code di sisi kiri bawah "Signed by:"
        $targetQrSize = 166;
        $qrX = 48;
        $qrY = 58;
        imagecopyresampled($canvas, $qrResource, $qrX, $qrY, 0, 0, $targetQrSize, $targetQrSize, $qrW, $qrH);
        imagedestroy($qrResource);

        // 4. Tulis metadata penandatangan di sebelah kanan QR Code
        $textX = $qrX + $targetQrSize + 24;
        $maxTextW = $canvasW - $textX - 18;

        $signerName = strtoupper(trim((string) $signer->nama_warehouse));
        $this->drawFittedText($canvas, $fontBold, 20, $textX, 92, $maxTextW, $darkText, $signerName);
        $this->drawFittedText($canvas, $fontBold, 13, $textX, 122, $maxTextW, $green, (string) ($signer->posisi ?: 'Manager'));
        $this->drawFittedText($canvas, $fontRegular, 12, $textX, 148, $maxTextW, $mutedText, 'Dept: '.($signer->departemen ?: '-'));
        $this->drawFittedText($canvas, $fontRegular, 12, $textX, 172, $maxTextW, $mutedText, 'NIK : '.($signer->nomor_karyawan ?: '-'));
        $this->drawFittedText($canvas, $fontRegular, 11, $textX, 198, $maxTextW, $mutedText, 'Date: '.$signedAtWib->format('d/m/Y H:i').' WIB');
        $this->drawFittedText($canvas, $fontBold, 11, $textX, 222, $maxTextW, $darkText, 'GP No: '.$gatePass->gate_pass_no);

        // 5. Simpan PNG ke disk publik
        $relativePath = sprintf(
            'gate-pass-stamps/%s/stamp_%d_%s.png',
            $signedAtWib->format('Y/m'),
            $gatePass->shipment_id,
            $signedAtWib->format('YmdHis')
        );

        ob_start();
        imagepng($canvas, null, 6);
        $pngBinary = ob_get_clean();
        imagedestroy($canvas);

        if (! $pngBinary) {
            throw new RuntimeException('Gagal mengonversi stempel approval menjadi PNG.');
        }

        Storage::disk('public')->put($relativePath, $pngBinary);
        $sha256 = hash('sha256', $pngBinary);

        return [
            'qr_payload' => $qrPayload,
            'stamp_image_path' => $relativePath,
            'stamp_sha256' => $sha256,
            'verification_token' => $token,
        ];
    }

    protected function resolveFont(bool $bold): ?string
    {
        $candidates = $bold
            ? [
                resource_path('fonts/bold.ttf'),
                'C:/Windows/Fonts/arialbd.ttf',
                'C:/Windows/Fonts/calibrib.ttf',
                '/usr/share/fonts/truetype/dejavu/DejaVuSans-Bold.ttf',
            ]
            : [
                resource_path('fonts/regular.ttf'),
                'C:/Windows/Fonts/arial.ttf',
                'C:/Windows/Fonts/calibri.ttf',
                '/usr/share/fonts/truetype/dejavu/DejaVuSans.ttf',
            ];

        foreach ($candidates as $path) {
            if ($path && file_exists($path)) {
                return $path;
            }
        }

        return null;
    }

    protected function drawText($canvas, ?string $fontFile, float $size, int $x, int $y, int $color, string $text): void
    {
        if ($fontFile && function_exists('imagettftext')) {
            imagettftext($canvas, $size, 0, $x, $y, $color, $fontFile, $text);
        } else {
            imagestring($canvas, 4, $x, max(0, $y - 14), $text, $color);
        }
    }

    protected function drawFittedText($canvas, ?string $fontFile, float $startSize, int $x, int $y, int $maxWidth, int $color, string $text): void
    {
        if ($fontFile && function_exists('imagettfbbox')) {
            $size = $startSize;
            while ($size > 8) {
                $bbox = imagettfbbox($size, 0, $fontFile, $text);
                $width = abs($bbox[2] - $bbox[0]);
                if ($width <= $maxWidth) {
                    break;
                }
                $size -= 1;
            }
            imagettftext($canvas, $size, 0, $x, $y, $color, $fontFile, $text);
        } else {
            imagestring($canvas, 4, $x, max(0, $y - 14), $text, $color);
        }
    }

    /**
     * Mengubah file PNG stempel Gate Pass di storage publik menjadi data URI base64.
     */
    public function resolveStampDataUri(?GatePass $gatePass): ?string
    {
        if (! $gatePass || ! $gatePass->stamp_image_path) {
            return null;
        }

        if (! Storage::disk('public')->exists($gatePass->stamp_image_path)) {
            return null;
        }

        $binary = Storage::disk('public')->get($gatePass->stamp_image_path);

        return 'data:image/png;base64,'.base64_encode($binary);
    }

    /**
     * Proses approve Gate Pass dengan snapshot beku di `signature_stamps` (Tahap 1 DB transaction),
     * dilanjutkan pembuatan PDF di `stamp_documents` setelah commit (Tahap 2).
     *
     * @return array{gate_pass: GatePass, stamp: SignatureStamp, pdf_published: bool, pdf_error: ?string}
     */
    public function approveGatePass(Shipment $shipment, User $signer, array $validated, string $ipAddress = ''): array
    {
        if (! $signer->canSignGatePass()) {
            throw new DomainException('Akses ditolak: Hanya Superadmin (Manager) yang berwenang menandatangani Gate Pass.');
        }

        if ($shipment->status !== 'submitted') {
            throw new DomainException('Gate Pass hanya dapat ditandatangani setelah staging selesai (status Submitted).');
        }

        if (! $signer->hasCompleteSignerProfile()) {
            throw new DomainException('Profil penandatangan Anda (Posisi, Departemen, Nomor Karyawan) belum lengkap. Silakan lengkapi di menu Pengaturan > Manajemen Pengguna terlebih dahulu.');
        }

        $existingGatePass = $shipment->gatePass;
        if ($existingGatePass && ($existingGatePass->isApproved() || $existingGatePass->signatureStamp() !== null)) {
            throw new DomainException('Dokumen Gate Pass ini sudah memiliki stamp approval dan tidak dapat di-approve ulang.');
        }

        $disk = (string) config('signature.storage_disk', 'local');
        $activeSignature = $signer->activeApprovedSignature();
        if (! $activeSignature || ! Storage::disk($disk)->exists($activeSignature->file_path)) {
            throw new DomainException('Anda belum memiliki TTD aktif, silakan atur di menu Tanda Tangan Saya.');
        }

        $ttdBinary = Storage::disk($disk)->get($activeSignature->file_path);
        if (! $ttdBinary) {
            throw new DomainException('File tanda tangan aktif tidak dapat dibaca. Silakan unggah ulang di menu Tanda Tangan Saya.');
        }

        // 4. Token acak CSPRNG base62 (>= 16 karakter)
        do {
            $token = $this->hashService->generateToken(20);
        } while (SignatureStamp::where('token', $token)->exists());

        // 5. Salin file TTD ke stamps/{token}.png dan hitung ttd_hash
        $copiedTtdPath = "stamps/{$token}.png";
        if (! Storage::disk($disk)->put($copiedTtdPath, $ttdBinary)) {
            throw new RuntimeException('Gagal menyalin file TTD ke penyimpanan stamp.');
        }
        $copiedBytes = Storage::disk($disk)->get($copiedTtdPath);
        $ttdHash = hash('sha256', $copiedBytes);

        // 6. Tetapkan approved_at dari server SATU KALI
        $approvedAtUtc = now();

        $descriptionLines = array_values(array_filter(
            array_map('trim', preg_split('/\r\n|\r|\n/', (string) ($validated['description_text'] ?? '')) ?: []),
            fn ($line) => $line !== ''
        ));

        $commodity = strtolower(trim((string) ($shipment->jenis_produk ?: 'fiber')));
        $signerName = strtoupper(trim((string) $signer->nama_warehouse));
        $signerPosition = trim((string) $signer->posisi);
        $signerDepartment = trim((string) $signer->departemen);
        $signerNik = trim((string) $signer->nomor_karyawan);
        $plateNo = strtoupper(trim((string) $validated['truck_no']));

        try {
            [$gatePass, $stamp] = DB::transaction(function () use (
                $shipment,
                $existingGatePass,
                $commodity,
                $validated,
                $descriptionLines,
                $signer,
                $signerName,
                $signerPosition,
                $signerDepartment,
                $signerNik,
                $plateNo,
                $token,
                $activeSignature,
                $copiedTtdPath,
                $ttdHash,
                $approvedAtUtc,
                $ipAddress
            ) {
                $gatePass = $existingGatePass;
                if (! $gatePass) {
                    $serial = $this->allocateNextSerial($commodity);
                    $gatePass = new GatePass([
                        'shipment_id' => $shipment->id,
                        'commodity' => $commodity,
                        'serial_prefix' => $serial['prefix'],
                        'serial_number' => $serial['number'],
                        'gate_pass_no' => $serial['gate_pass_no'],
                    ]);
                }

                if (SignatureStamp::where('document_type', 'gate_pass')
                    ->where('document_number', $gatePass->gate_pass_no)
                    ->exists()) {
                    throw new DomainException("Dokumen {$gatePass->gate_pass_no} sudah memiliki stamp approval.");
                }

                $verifyUrl = $this->hashService->buildVerifyUrl($token);

                $gatePass->fill([
                    'commodity' => $commodity,
                    'checklist_items' => array_values($validated['checklist_items']),
                    'to_recipient' => trim((string) $validated['to_recipient']),
                    'truck_no' => $plateNo,
                    'driver_name' => strtoupper(trim((string) $validated['driver_name'])),
                    'qty' => isset($validated['qty']) && $validated['qty'] !== '' ? (int) $validated['qty'] : null,
                    'unit' => trim((string) $validated['unit']),
                    'description_lines' => $descriptionLines,
                    'purpose' => strtoupper(trim((string) ($validated['purpose'] ?? ''))),
                    'remarks' => trim((string) ($validated['remarks'] ?? '')) ?: null,
                    'status' => 'approved',
                    'approved_by' => $signer->id,
                    'approved_at' => $approvedAtUtc,
                    'signer_name' => $signerName,
                    'signer_position' => $signerPosition,
                    'signer_department' => $signerDepartment,
                    'signer_employee_no' => $signerNik,
                    'qr_payload' => $verifyUrl,
                    'stamp_image_path' => $copiedTtdPath,
                    'stamp_sha256' => $ttdHash,
                    'verification_token' => $token,
                    'pdf_status' => 'pending',
                    'pdf_error' => null,
                ]);
                $gatePass->save();

                $stampPayload = [
                    'token' => $token,
                    'source_signature_id' => $activeSignature->id,
                    'signer_name' => $signerName,
                    'signer_position' => $signerPosition,
                    'signer_department' => $signerDepartment,
                    'signer_nik' => $signerNik,
                    'document_type' => 'gate_pass',
                    'document_number' => $gatePass->gate_pass_no,
                    'packing_list_no' => $shipment->packing_list_no,
                    'container_no' => $shipment->nomor_container_atau_plat,
                    'seal_no' => $shipment->nomor_seal,
                    'plate_no' => $plateNo,
                    'ttd_path' => $copiedTtdPath,
                    'ttd_hash' => $ttdHash,
                    'approved_at' => $approvedAtUtc,
                    'approved_by_user_id' => $signer->id,
                ];

                $stampPayload['record_hash'] = $this->hashService->computeRecordHash($stampPayload);
                $stampPayload['created_at'] = $approvedAtUtc;

                $stamp = SignatureStamp::create($stampPayload);

                // Catat audit log
                $shipment->logActivity(
                    action: 'gate_pass_approved',
                    title: "Gate Pass {$gatePass->gate_pass_no} Ditandatangani",
                    description: "Otorisasi digital oleh {$signerName} ({$signerPosition}) dari IP {$ipAddress}",
                    changes: [
                        'gate_pass_no' => ['label' => 'No. Seri Gate Pass', 'old' => '-', 'new' => $gatePass->gate_pass_no],
                        'authorized_by' => ['label' => 'Authorized By', 'old' => '-', 'new' => "{$signerName} ({$signerNik})"],
                        'verify_token' => ['label' => 'ID Verifikasi', 'old' => '-', 'new' => $stamp->shortToken()],
                        'ip_address' => ['label' => 'IP Address', 'old' => '-', 'new' => $ipAddress ?: '-'],
                    ],
                    user: $signer
                );

                return [$gatePass, $stamp];
            });
        } catch (Throwable $e) {
            // Hapus file salinan TTD yang terlanjur dibuat jika transaksi DB gagal
            Storage::disk($disk)->delete($copiedTtdPath);
            throw $e;
        }

        // Tahap 2: Pembuatan PDF SETELAH transaksi commit. Kegagalan PDF tidak membatalkan approve.
        $pdfPublished = false;
        $pdfError = null;
        try {
            $this->stampPdfService->publishVersion($stamp, $shipment, $signer);
            $gatePass->update([
                'pdf_status' => 'published',
                'pdf_error' => null,
            ]);
            $pdfPublished = true;
        } catch (Throwable $e) {
            $pdfError = $e->getMessage();
            Log::error('Gagal menerbitkan PDF setelah approve Gate Pass', [
                'shipment_id' => $shipment->id,
                'gate_pass_no' => $gatePass->gate_pass_no,
                'stamp_token' => $stamp->token,
                'error' => $pdfError,
            ]);
            $gatePass->update([
                'pdf_status' => 'failed',
                'pdf_error' => $pdfError,
            ]);
        }

        return [
            'gate_pass' => $gatePass->fresh(),
            'stamp' => $stamp,
            'pdf_published' => $pdfPublished,
            'pdf_error' => $pdfError,
        ];
    }

    /**
     * Gabungkan default data Gate Pass dari 1 atau beberapa Shipment dalam 1 truk yang sama.
     */
    public function buildDefaultDataForShipments(\Illuminate\Support\Collection $shipments): array
    {
        /** @var Shipment $first */
        $first = $shipments->first();
        $base = $this->buildDefaultData($first);

        if ($shipments->count() <= 1) {
            return $base;
        }

        $totalQty = 0;
        $descLines = [];
        $remarksLines = [];
        $seenSpecs = [];

        foreach ($shipments as $s) {
            $d = $this->buildDefaultData($s);
            if ($d['qty'] !== null) {
                $totalQty += (int) $d['qty'];
            }
            foreach ((array) $d['description_lines'] as $line) {
                $clean = trim((string) $line);
                if ($clean !== '' && ! in_array($clean, $seenSpecs, true)) {
                    $descLines[] = $clean;
                    // Hanya deduplikasi header komoditas/spec, biarkan baris SJ per shipment tetap tampil
                    if (str_starts_with($clean, '- ')) {
                        $seenSpecs[] = $clean;
                    }
                }
            }
            if (! empty($d['remarks'])) {
                $remarksLines[] = trim((string) $d['remarks']);
            }
        }

        $base['qty'] = $totalQty > 0 ? $totalQty : $base['qty'];
        $base['description_lines'] = $descLines ?: $base['description_lines'];
        $base['remarks'] = implode("\n", array_values(array_unique(array_filter($remarksLines))));

        return $base;
    }

    /**
     * Admin membuat Draft Gate Pass dari 1 atau beberapa Shipment (plat nomor & driver yang sama).
     */
    public function createDraftFromShipments(array $shipmentIds, User $actor, array $overrides = []): GatePass
    {
        if (! $actor->canCreateGatePassDraft()) {
            throw new DomainException('Hanya Admin atau Superadmin yang dapat membuat draft Gate Pass.');
        }

        $ids = array_values(array_unique(array_map('intval', $shipmentIds)));
        if (empty($ids)) {
            throw new DomainException('Pilih minimal 1 shipment berstatus Submitted.');
        }

        $shipments = Shipment::with([
            'baleInspection',
            'sodiumContainerInspection',
            'sodiumPickingInspection',
            'yarnPicklist.items',
            'sliverPicklist',
            'productVariant',
            'gatePasses',
            'gatePass',
        ])->whereIn('id', $ids)->get();

        if ($shipments->count() !== count($ids)) {
            throw new DomainException('Sebagian shipment yang dipilih tidak ditemukan.');
        }

        foreach ($shipments as $s) {
            if ($s->status !== 'submitted') {
                throw new DomainException("Shipment #{$s->id} ({$s->packing_list_no}) belum berstatus Submitted.");
            }
            if ($s->resolvedGatePass() !== null) {
                throw new DomainException("Shipment #{$s->id} ({$s->packing_list_no}) sudah tergabung dalam Gate Pass.");
            }
        }

        // Validasi kesamaan truk (plat nomor, driver, dan nomor container bila ada)
        $normPlate = fn (?string $v) => strtoupper(preg_replace('/\s+/', '', trim((string) $v)));
        $normText = fn (?string $v) => strtoupper(trim((string) $v));

        $first = $shipments->first();
        $expectedPlate = $normPlate($first->plat_nomor);
        $expectedDriver = $normText($first->nama_sopir);
        $expectedContainer = $normPlate($first->nomor_container_atau_plat);

        foreach ($shipments as $s) {
            if ($normPlate($s->plat_nomor) !== $expectedPlate || $normText($s->nama_sopir) !== $expectedDriver) {
                throw new DomainException('Shipment yang digabung dalam 1 Gate Pass harus memiliki Plat Nomor dan Nama Sopir yang sama.');
            }
            if ($expectedContainer !== '' && $expectedContainer !== '0'
                && $normPlate($s->nomor_container_atau_plat) !== '' && $normPlate($s->nomor_container_atau_plat) !== '0'
                && $normPlate($s->nomor_container_atau_plat) !== $expectedContainer) {
                throw new DomainException('Shipment yang digabung dalam 1 Gate Pass harus memiliki Nomor Kontainer yang sama.');
            }
        }

        $defaults = $this->buildDefaultDataForShipments($shipments);
        $commodity = strtolower(trim((string) ($first->jenis_produk ?: 'fiber')));

        return DB::transaction(function () use ($shipments, $first, $defaults, $commodity, $overrides, $actor) {
            $serial = $this->allocateNextSerial($commodity);

            $descriptionLines = isset($overrides['description_text'])
                ? array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', (string) $overrides['description_text']) ?: [])))
                : $defaults['description_lines'];

            $gatePass = GatePass::create([
                'shipment_id' => $first->id,
                'commodity' => $commodity,
                'serial_prefix' => $serial['prefix'],
                'serial_number' => $serial['number'],
                'gate_pass_no' => $serial['gate_pass_no'],
                'checklist_items' => $overrides['checklist_items'] ?? $defaults['checklist_items'],
                'to_recipient' => trim((string) ($overrides['to_recipient'] ?? $defaults['to_recipient'])),
                'truck_no' => strtoupper(trim((string) ($overrides['truck_no'] ?? $defaults['truck_no']))),
                'driver_name' => strtoupper(trim((string) ($overrides['driver_name'] ?? $defaults['driver_name']))),
                'qty' => isset($overrides['qty']) ? (int) $overrides['qty'] : $defaults['qty'],
                'unit' => trim((string) ($overrides['unit'] ?? $defaults['unit'])),
                'description_lines' => $descriptionLines,
                'purpose' => strtoupper(trim((string) ($overrides['purpose'] ?? $defaults['purpose']))),
                'remarks' => trim((string) ($overrides['remarks'] ?? $defaults['remarks'])) ?: null,
                'status' => GatePass::STATUS_DRAFT,
            ]);

            $gatePass->shipments()->attach($shipments->pluck('id')->all());

            foreach ($shipments as $s) {
                $s->logActivity(
                    action: 'gate_pass_draft_created',
                    title: "Draft Gate Pass {$gatePass->gate_pass_no} Dibuat",
                    description: "Dikelompokkan oleh {$actor->nama_warehouse} ({$shipments->count()} shipment).",
                    user: $actor
                );
            }

            return $gatePass->fresh(['shipments']);
        });
    }

    /**
     * Proses tanda tangan berjenjang (Requested & Issued by Supervisor -> Authorized by Manager -> Security checked by Security).
     * Setiap tahap membuat token unik & snapshot TTD beku tersendiri di `signature_stamps`.
     * PDF resmi (`stamp_documents` v1) diterbitkan setelah Security menandatangani.
     */
    public function signStage(
        GatePass $gatePass,
        User $signer,
        string $roleSlot,
        array $validated = [],
        string $ipAddress = ''
    ): array {
        $stageConfig = match ($roleSlot) {
            SignatureStamp::ROLE_REQUESTED_ISSUED => [
                'allowed' => $signer->canSignRequestedIssued(),
                'required_status' => [GatePass::STATUS_DRAFT, 'pending'],
                'next_status' => GatePass::STATUS_SUPERVISOR_SIGNED,
                'error_role' => 'Hanya Supervisor atau Superadmin yang berwenang menandatangani Requested by & Issued by.',
                'error_stage' => 'Gate Pass harus berstatus Draft sebelum ditandatangani Supervisor.',
            ],
            SignatureStamp::ROLE_AUTHORIZED_BY => [
                'allowed' => $signer->canSignGatePass(),
                'required_status' => [GatePass::STATUS_SUPERVISOR_SIGNED],
                'next_status' => GatePass::STATUS_AUTHORIZED,
                'error_role' => 'Hanya Manager atau Superadmin yang berwenang menandatangani Authorized by.',
                'error_stage' => 'Gate Pass harus sudah ditandatangani Supervisor (Requested & Issued by) terlebih dahulu.',
            ],
            SignatureStamp::ROLE_SECURITY_CHECKED => [
                'allowed' => $signer->canSignSecurity(),
                'required_status' => [GatePass::STATUS_AUTHORIZED, 'approved'],
                'next_status' => GatePass::STATUS_SECURITY_CHECKED,
                'error_role' => 'Hanya Security atau Superadmin yang berwenang menandatangani Security checked by.',
                'error_stage' => 'Gate Pass harus sudah di-Authorized oleh Manager sebelum diperiksa Security.',
            ],
            default => throw new DomainException('Slot tanda tangan tidak dikenali.'),
        };

        if (! $stageConfig['allowed']) {
            throw new DomainException($stageConfig['error_role']);
        }

        if (! in_array($gatePass->status, $stageConfig['required_status'], true)) {
            throw new DomainException($stageConfig['error_stage']);
        }

        if (! $signer->hasCompleteSignerProfile()) {
            throw new DomainException('Profil penandatangan Anda (Posisi, Departemen, Nomor Karyawan) belum lengkap. Silakan lengkapi di menu Pengaturan > Manajemen Pengguna.');
        }

        if ($gatePass->stampForRole($roleSlot) !== null) {
            throw new DomainException('Tahap tanda tangan ini sudah dilakukan dan terkunci.');
        }

        $disk = (string) config('signature.storage_disk', 'local');
        $activeSignature = $signer->activeApprovedSignature();
        if (! $activeSignature || ! Storage::disk($disk)->exists($activeSignature->file_path)) {
            throw new DomainException('Anda belum memiliki TTD aktif, silakan atur di menu Tanda Tangan Saya.');
        }

        $ttdBinary = Storage::disk($disk)->get($activeSignature->file_path);
        if (! $ttdBinary) {
            throw new RuntimeException('File tanda tangan aktif tidak dapat dibaca.');
        }

        do {
            $token = $this->hashService->generateToken(20);
        } while (SignatureStamp::where('token', $token)->exists());

        $copiedTtdPath = "stamps/{$token}.png";
        if (! Storage::disk($disk)->put($copiedTtdPath, $ttdBinary)) {
            throw new RuntimeException('Gagal menyalin file TTD ke penyimpanan stamp.');
        }
        $ttdHash = hash('sha256', Storage::disk($disk)->get($copiedTtdPath));
        $signedAt = now();

        $shipments = $gatePass->allShipments();
        $primaryShipment = $shipments->first();
        $packingLists = $shipments->pluck('packing_list_no')->filter()->unique()->implode(', ');
        $containers = $shipments->pluck('nomor_container_atau_plat')->filter(fn ($v) => $v && $v !== '0')->unique()->implode(', ');
        $seals = $shipments->pluck('nomor_seal')->filter()->unique()->implode(', ');

        $signerName = strtoupper(trim((string) $signer->nama_warehouse));
        $signerPosition = trim((string) $signer->posisi);
        $signerDepartment = trim((string) $signer->departemen);
        $signerNik = trim((string) $signer->nomor_karyawan);

        try {
            [$gatePass, $stamp] = DB::transaction(function () use (
                $gatePass,
                $roleSlot,
                $stageConfig,
                $validated,
                $signer,
                $signerName,
                $signerPosition,
                $signerDepartment,
                $signerNik,
                $token,
                $activeSignature,
                $copiedTtdPath,
                $ttdHash,
                $signedAt,
                $packingLists,
                $containers,
                $seals,
                $shipments,
                $ipAddress
            ) {
                $updates = ['status' => $stageConfig['next_status']];

                // Izinkan edit rincian form hanya sebelum Manager Authorize
                if (in_array($roleSlot, [SignatureStamp::ROLE_REQUESTED_ISSUED, SignatureStamp::ROLE_AUTHORIZED_BY], true) && ! empty($validated)) {
                    if (isset($validated['checklist_items'])) {
                        $updates['checklist_items'] = array_values($validated['checklist_items']);
                    }
                    if (isset($validated['to_recipient'])) {
                        $updates['to_recipient'] = trim((string) $validated['to_recipient']);
                    }
                    if (isset($validated['truck_no'])) {
                        $updates['truck_no'] = strtoupper(trim((string) $validated['truck_no']));
                    }
                    if (isset($validated['driver_name'])) {
                        $updates['driver_name'] = strtoupper(trim((string) $validated['driver_name']));
                    }
                    if (array_key_exists('qty', $validated)) {
                        $updates['qty'] = $validated['qty'] !== null && $validated['qty'] !== '' ? (int) $validated['qty'] : null;
                    }
                    if (isset($validated['unit'])) {
                        $updates['unit'] = trim((string) $validated['unit']);
                    }
                    if (isset($validated['description_text'])) {
                        $updates['description_lines'] = array_values(array_filter(
                            array_map('trim', preg_split('/\r\n|\r|\n/', (string) $validated['description_text']) ?: []),
                            fn ($line) => $line !== ''
                        ));
                    }
                    if (array_key_exists('purpose', $validated)) {
                        $updates['purpose'] = strtoupper(trim((string) ($validated['purpose'] ?? '')));
                    }
                    if (array_key_exists('remarks', $validated)) {
                        $updates['remarks'] = trim((string) ($validated['remarks'] ?? '')) ?: null;
                    }
                }

                $verifyUrl = $this->hashService->buildVerifyUrl($token);

                if ($roleSlot === SignatureStamp::ROLE_REQUESTED_ISSUED) {
                    $updates['supervisor_signed_by'] = $signer->id;
                    $updates['supervisor_signed_at'] = $signedAt;
                } elseif ($roleSlot === SignatureStamp::ROLE_AUTHORIZED_BY) {
                    $updates['approved_by'] = $signer->id;
                    $updates['approved_at'] = $signedAt;
                    $updates['signer_name'] = $signerName;
                    $updates['signer_position'] = $signerPosition;
                    $updates['signer_department'] = $signerDepartment;
                    $updates['signer_employee_no'] = $signerNik;
                    $updates['qr_payload'] = $verifyUrl;
                    $updates['stamp_image_path'] = $copiedTtdPath;
                    $updates['stamp_sha256'] = $ttdHash;
                    $updates['verification_token'] = $token;
                } elseif ($roleSlot === SignatureStamp::ROLE_SECURITY_CHECKED) {
                    $updates['security_signed_by'] = $signer->id;
                    $updates['security_signed_at'] = $signedAt;
                    $updates['pdf_status'] = 'pending';
                    $updates['pdf_error'] = null;
                }

                $gatePass->update($updates);
                $gatePass->refresh();

                $stampPayload = [
                    'token' => $token,
                    'source_signature_id' => $activeSignature->id,
                    'signer_name' => $signerName,
                    'signer_position' => $signerPosition,
                    'signer_department' => $signerDepartment,
                    'signer_nik' => $signerNik,
                    'document_type' => 'gate_pass',
                    'document_number' => $gatePass->gate_pass_no,
                    'signature_role' => $roleSlot,
                    'packing_list_no' => $packingLists ?: null,
                    'container_no' => $containers ?: null,
                    'seal_no' => $seals ?: null,
                    'plate_no' => $gatePass->truck_no,
                    'ttd_path' => $copiedTtdPath,
                    'ttd_hash' => $ttdHash,
                    'approved_at' => $signedAt,
                    'approved_by_user_id' => $signer->id,
                ];

                $stampPayload['record_hash'] = $this->hashService->computeRecordHash($stampPayload);
                $stampPayload['created_at'] = $signedAt;

                $stamp = SignatureStamp::create($stampPayload);

                foreach ($shipments as $s) {
                    $s->logActivity(
                        action: 'gate_pass_'.$roleSlot,
                        title: "Gate Pass {$gatePass->gate_pass_no}: {$stamp->roleLabel()}",
                        description: "Ditandatangani oleh {$signerName} ({$signerPosition}) dari IP {$ipAddress}",
                        changes: [
                            'gate_pass_no' => ['label' => 'No. Seri Gate Pass', 'old' => '-', 'new' => $gatePass->gate_pass_no],
                            'role_slot' => ['label' => 'Tahap TTD', 'old' => '-', 'new' => $stamp->roleLabel()],
                            'verify_token' => ['label' => 'ID Verifikasi', 'old' => '-', 'new' => $stamp->shortToken()],
                        ],
                        user: $signer
                    );
                }

                return [$gatePass, $stamp];
            });
        } catch (Throwable $e) {
            Storage::disk($disk)->delete($copiedTtdPath);
            throw $e;
        }

        // PDF resmi diterbitkan SETELAH Security menandatangani (gate pass siap cetak)
        $pdfPublished = false;
        $pdfError = null;
        if ($roleSlot === SignatureStamp::ROLE_SECURITY_CHECKED && $primaryShipment) {
            $anchorStamp = $gatePass->stampForRole(SignatureStamp::ROLE_AUTHORIZED_BY) ?? $stamp;
            try {
                $this->stampPdfService->publishVersion($anchorStamp, $primaryShipment, $signer);
                $gatePass->update(['pdf_status' => 'published', 'pdf_error' => null]);
                $pdfPublished = true;
            } catch (Throwable $e) {
                $pdfError = $e->getMessage();
                Log::error('Gagal menerbitkan PDF resmi setelah Security sign', [
                    'gate_pass_no' => $gatePass->gate_pass_no,
                    'error' => $pdfError,
                ]);
                $gatePass->update(['pdf_status' => 'failed', 'pdf_error' => $pdfError]);
            }
        }

        return [
            'gate_pass' => $gatePass->fresh(),
            'stamp' => $stamp,
            'pdf_published' => $pdfPublished,
            'pdf_error' => $pdfError,
        ];
    }
}
