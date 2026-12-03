<?php

namespace App\Services;

use App\Models\GatePass;
use App\Models\Shipment;
use App\Models\SystemSetting;
use App\Models\User;
use Carbon\Carbon;
use chillerlan\QRCode\Common\EccLevel;
use chillerlan\QRCode\Output\QRGdImagePNG;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

class GatePassApprovalService
{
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
}
