<?php

namespace App\Services;

use App\Helpers\FormatHelper;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use thiagoalessio\TesseractOCR\TesseractOCR;

class OcrShipmentOrderService
{
    /**
     * Simpan gambar sementara, optimasi ukuran, jalankan Tesseract OCR, dan parse field dokumen.
     *
     * @return array<string, mixed>
     */
    public function extractFromUpload(UploadedFile $image): array
    {
        $path = $image->store('ocr', 'public');
        $fullPath = storage_path('app/public/'.$path);

        $this->optimizeImageForOcr($fullPath);
        $text = $this->runTesseract($fullPath);

        $data = $this->parseText($text);
        $data['success'] = true;
        $data['image_url'] = asset('storage/'.$path);
        $data['raw_text'] = $text;

        return $data;
    }

    /**
     * Parse teks mentah hasil OCR menjadi field Shipment Order terstruktur.
     *
     * @return array<string, mixed>
     */
    public function parseText(string $text): array
    {
        $data = [
            'packing_list_no' => '',
            'delivery_no' => '',
            'shipment_group' => '',
            'shipment_no' => '',
            'agen_forwarding' => '',
            'tujuan_pengiriman' => '',
            'plat_nomor' => '',
            'nama_sopir' => '',
            'nomor_seal' => '',
            'container_no' => '',
        ];

        if ($text !== '') {
            // 1. Shipment Group: Prioritas tepat 9 digit angka (misal: 869026487)
            if (preg_match('/Shipment\s*Group[^\d\n\r]*([0-9]{9})\b/i', $text, $matches)) {
                $data['shipment_group'] = trim($matches[1]);
            } elseif (preg_match('/(?:Group\s*No|Group)[^\d\n\r]*([0-9]{9})\b/i', $text, $matches)) {
                $data['shipment_group'] = trim($matches[1]);
            } elseif (preg_match('/Shipment\s*Group[^\d\n\r]*([0-9]{6,12})/i', $text, $matches)) {
                $data['shipment_group'] = substr(trim($matches[1]), 0, 9);
            }

            // 2. Shipment No: Prioritas tepat 9 digit angka (misal: 860110918)
            if (preg_match('/(?:Shipment\s*No|No\.?\s*Shipment|Shipment\s*Number|Shpt\s*No)[^\d\n\r]*([0-9]{9})\b/i', $text, $matches)) {
                $data['shipment_no'] = trim($matches[1]);
            } elseif (preg_match('/(?:Shipment\s*No|No\.?\s*Shipment|Shipment\s*Number|Shpt\s*No)[^\d\n\r]*([0-9]{6,12})/i', $text, $matches)) {
                $data['shipment_no'] = substr(trim($matches[1]), 0, 9);
            }

            // 3. Nomor Surat Jalan / Delivery / Packing List: Prioritas tepat 9 digit angka (misal: 800123456)
            $deliveryNo = $this->extractDeliveryNo($text, $data['shipment_group'], $data['shipment_no']);
            $data['packing_list_no'] = $deliveryNo;
            $data['delivery_no'] = $deliveryNo;

            // 4. Plat Nomor (Format UPPERCASE dan pisahkan huruf dan angka dengan spasi)
            if (preg_match('/(?:Plat|No\.?\s*Pol|Polisi|Nopol)[\s\.:]*([A-Z]{1,2}\s*[0-9]{1,4}\s*[A-Z]{1,3})/i', $text, $matches)) {
                $data['plat_nomor'] = FormatHelper::formatPlatNomor($matches[1]);
            } elseif (preg_match('/\b([A-Z]{1,2}\s*[0-9]{1,4}\s*[A-Z]{1,3})\b/', $text, $matches)) {
                $data['plat_nomor'] = FormatHelper::formatPlatNomor($matches[1]);
            }

            // 5. Nomor Container (ISO format 4 huruf + 7 digit, atau berlabel Container)
            if (preg_match('/\b([A-Z]{4}\s*[0-9]{7})\b/', $text, $matches)) {
                $data['container_no'] = strtoupper(preg_replace('/\s+/', '', $matches[1]));
            } elseif (preg_match('/(?:Container|Kontainer)\s*(?:No|Number)?[\s\.:]*([A-Z0-9\s-]{8,15})/i', $text, $matches)) {
                $cleanC = strtoupper(trim(preg_replace('/[^A-Z0-9]/', '', $matches[1])));
                if (strlen($cleanC) >= 7) {
                    $data['container_no'] = $cleanC;
                }
            }

            // 6. Nama Sopir (UPPERCASE jika tertera)
            if (preg_match('/(?:Driver|Sopir|Nama\s*Sopir)[\s\.:]*([A-Za-z\s]{3,30})/i', $text, $matches)) {
                $cleanSopir = trim($matches[1]);
                if (! preg_match('/(?:Shipment|Vessel|Port|Date|Order)/i', $cleanSopir)) {
                    $data['nama_sopir'] = FormatHelper::toUpper($cleanSopir);
                }
            }

            // 7. Agen Forwarding (UPPERCASE)
            if (preg_match('/(?:forwarding agent|forwarder|agen forwarding|agent\s*name)[\s\.:]*(.*?)(?:BANGKOK|via TANJUNG|Seal no|Container no|Port|Vessel|\r|\n|$)/im', $text, $matches)) {
                $cleanAgent = trim($matches[1]);
                if (strlen($cleanAgent) >= 3 && ! preg_match('/(?:Shipment|Delivery|Order|Date)/i', $cleanAgent)) {
                    $data['agen_forwarding'] = FormatHelper::toUpper($cleanAgent);
                }
            }

            // 8. Tujuan Pengiriman (UPPERCASE)
            if (preg_match('/(?:tujuan|destination|destinasi|ship to|consignee)[\s\.:]*(.*?)(?:forwarding|seal|container|date|\r|\n|$)/im', $text, $matches)) {
                $cleanTujuan = trim($matches[1]);
                if (strlen($cleanTujuan) >= 3 && ! preg_match('/(?:Shipment|Delivery|Order|Date)/i', $cleanTujuan)) {
                    $data['tujuan_pengiriman'] = FormatHelper::toUpper($cleanTujuan);
                }
            }

            // 9. Nomor Seal (UPPERCASE)
            if (preg_match('/(?:Seal\s*No|Seal\s*Number|Nomor\s*Seal|No\.?\s*Seal|Segel)[\s\.:]*([A-Z0-9-]{4,25})/i', $text, $matches)) {
                $data['nomor_seal'] = FormatHelper::toUpper($matches[1]);
            }
        }

        $data['extracted_count'] = count(array_filter([
            $data['packing_list_no'],
            $data['shipment_group'],
            $data['shipment_no'],
            $data['agen_forwarding'],
            $data['tujuan_pengiriman'],
            $data['plat_nomor'],
            $data['container_no'],
            $data['nama_sopir'],
            $data['nomor_seal'],
        ]));

        return $data;
    }

    private function extractDeliveryNo(string $text, string $shipmentGroup, string $shipmentNo): string
    {
        $deliveryNo = '';

        if (preg_match('/(?:Delivery\s*No|Delivery\s*#|Delivery\s*Number)[\s\.:\t]*([0-9]{9})\b/i', $text, $matches)) {
            $deliveryNo = trim($matches[1]);
        } elseif (preg_match('/Delivery[\s\.:\t=]+([0-9]{9})\b/i', $text, $matches)) {
            $deliveryNo = trim($matches[1]);
        } elseif (preg_match('/Delivery[^\r\n0-9]*[\r\n]+[^\d\r\n]*([0-9]{9})\b/i', $text, $matches)) {
            $deliveryNo = trim($matches[1]);
        } elseif (preg_match('/(?:DN|Deliv\.?)\s*[:#\s]*([0-9]{9})\b/i', $text, $matches)) {
            $deliveryNo = trim($matches[1]);
        } elseif (preg_match('/(?:Packing\s*List|P[\/-]?L|Surat\s*Jalan|No\.?\s*SJ)[\s\.:#]*([0-9]{9})\b/i', $text, $matches)) {
            $deliveryNo = trim($matches[1]);
        }

        // Pencarian di kolom Delivery jika tabel memiliki header
        if ($deliveryNo === '' && stripos($text, 'Delivery') !== false) {
            $lines = preg_split('/[\r\n]+/', $text) ?: [];
            $foundDeliveryHeader = false;
            foreach ($lines as $line) {
                if (stripos($line, 'Delivery') !== false) {
                    $foundDeliveryHeader = true;
                    if (preg_match('/Delivery[^\d]*([0-9]{9})\b/i', $line, $m)) {
                        $deliveryNo = trim($m[1]);
                        break;
                    }

                    continue;
                }
                if ($foundDeliveryHeader && preg_match('/\b([0-9]{9})\b/', $line, $m)) {
                    $candidate = trim($m[1]);
                    if ($candidate !== $shipmentGroup && $candidate !== $shipmentNo) {
                        $deliveryNo = $candidate;
                        break;
                    }
                }
            }
        }

        // Fallback: cari angka 9 digit yang belum digunakan oleh group atau shipment no
        if ($deliveryNo === '' && preg_match_all('/\b([0-9]{9})\b/', $text, $allNines)) {
            foreach ($allNines[1] as $candidate) {
                if ($candidate !== $shipmentGroup && $candidate !== $shipmentNo) {
                    $deliveryNo = $candidate;
                    break;
                }
            }
        }

        return $deliveryNo;
    }

    private function runTesseract(string $fullPath): string
    {
        try {
            $ocr = new TesseractOCR($fullPath);
            $tesseractPath = (string) config('services.tesseract.path', PHP_OS_FAMILY === 'Windows' ? 'C:\\Program Files\\Tesseract-OCR\\tesseract.exe' : '/usr/bin/tesseract');
            if (file_exists($tesseractPath) || PHP_OS_FAMILY !== 'Windows') {
                $ocr->executable($tesseractPath);
            }
            $ocr->lang('ind', 'eng');

            return $ocr->run();
        } catch (\Throwable $e) {
            Log::warning('Tesseract OCR error in shipment order: '.$e->getMessage());

            return '';
        }
    }

    private function optimizeImageForOcr(string $filePath): void
    {
        if (! extension_loaded('gd') || ! file_exists($filePath)) {
            return;
        }

        [$width, $height, $imageType] = @getimagesize($filePath) ?: [0, 0, 0];
        if ($width <= 0 || $height <= 0) {
            return;
        }

        $maxDim = 1800;
        if ($width <= $maxDim && $height <= $maxDim) {
            return;
        }

        $ratio = min($maxDim / $width, $maxDim / $height);
        $newWidth = (int) round($width * $ratio);
        $newHeight = (int) round($height * $ratio);

        $srcImage = match ($imageType) {
            IMAGETYPE_JPEG => @imagecreatefromjpeg($filePath),
            IMAGETYPE_PNG => @imagecreatefrompng($filePath),
            IMAGETYPE_WEBP => @imagecreatefromwebp($filePath),
            default => null,
        };

        if (! $srcImage) {
            return;
        }

        $dstImage = imagecreatetruecolor($newWidth, $newHeight);
        imagecopyresampled($dstImage, $srcImage, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);
        imagejpeg($dstImage, $filePath, 90);
        imagedestroy($srcImage);
        imagedestroy($dstImage);
    }
}
