<?php

namespace App\Services;

use App\Models\User;
use App\Models\UserSignature;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use InvalidArgumentException;
use RuntimeException;

class UserSignatureService
{
    public const MAX_WIDTH = 600;
    public const MAX_HEIGHT = 300;
    public const MAX_BYTES = 2097152; // 2 MB

    /**
     * Proses dan simpan TTD dari kanvas (base64 data URI PNG) atau file unggahan (PNG/JPG/WebP).
     * Selalu decode -> re-encode PNG transparan di server untuk membuang metadata.
     */
    public function storePendingSignature(
        User $user,
        string $rawBinary,
        string $sourceType,
        bool $stripWhiteBackground = false
    ): UserSignature {
        if (strlen($rawBinary) > self::MAX_BYTES) {
            throw new InvalidArgumentException('Ukuran gambar tanda tangan maksimal 2 MB.');
        }

        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->buffer($rawBinary);
        if (! in_array($mime, ['image/png', 'image/jpeg', 'image/webp'], true)) {
            throw new InvalidArgumentException('Format file harus PNG, JPG, atau WebP.');
        }

        $src = @imagecreatefromstring($rawBinary);
        if (! $src) {
            throw new InvalidArgumentException('File gambar tidak valid atau rusak.');
        }

        $origW = imagesx($src);
        $origH = imagesy($src);
        if ($origW < 10 || $origH < 10) {
            imagedestroy($src);
            throw new InvalidArgumentException('Dimensi gambar tanda tangan terlalu kecil.');
        }

        // Hitung ukuran standar proporsional (maks 600x300)
        $scale = min(self::MAX_WIDTH / $origW, self::MAX_HEIGHT / $origH, 1.0);
        $targetW = max(1, (int) round($origW * $scale));
        $targetH = max(1, (int) round($origH * $scale));

        $dst = imagecreatetruecolor($targetW, $targetH);
        imagealphablending($dst, false);
        imagesavealpha($dst, true);
        $transparent = imagecolorallocatealpha($dst, 0, 0, 0, 127);
        imagefilledrectangle($dst, 0, 0, $targetW, $targetH, $transparent);

        imagecopyresampled($dst, $src, 0, 0, 0, 0, $targetW, $targetH, $origW, $origH);
        imagedestroy($src);

        if ($stripWhiteBackground) {
            $this->makeWhiteTransparent($dst, $targetW, $targetH);
        }

        ob_start();
        imagepng($dst, null, 6);
        $pngBinary = ob_get_clean();
        imagedestroy($dst);

        if (! $pngBinary) {
            throw new RuntimeException('Gagal memproses gambar tanda tangan menjadi PNG.');
        }

        $disk = (string) config('signature.storage_disk', 'local');
        $relativePath = sprintf('user-signatures/%d/%s.png', $user->id, Str::uuid()->toString());

        if (! Storage::disk($disk)->put($relativePath, $pngBinary)) {
            throw new RuntimeException('Gagal menyimpan file tanda tangan ke storage.');
        }

        $fileHash = hash('sha256', $pngBinary);

        return UserSignature::create([
            'user_id' => $user->id,
            'file_path' => $relativePath,
            'file_hash' => $fileHash,
            'source_type' => $sourceType,
            'status' => UserSignature::STATUS_PENDING,
            'is_active' => false,
            'uploaded_by' => $user->id,
            'uploaded_at' => now(),
        ]);
    }

    public function storeFromUploadedFile(User $user, UploadedFile $file, bool $stripWhiteBackground = true): UserSignature
    {
        $realPath = $file->getRealPath();
        if (! $realPath || ! is_readable($realPath)) {
            throw new InvalidArgumentException('File unggahan tidak dapat dibaca.');
        }

        $binary = file_get_contents($realPath);
        if ($binary === false) {
            throw new InvalidArgumentException('Gagal membaca isi file unggahan.');
        }

        return $this->storePendingSignature(
            $user,
            $binary,
            UserSignature::SOURCE_UPLOADED,
            $stripWhiteBackground
        );
    }

    public function storeFromDataUri(User $user, string $dataUri): UserSignature
    {
        if (! preg_match('/^data:image\/(png|jpeg|webp);base64,(.+)$/i', trim($dataUri), $matches)) {
            throw new InvalidArgumentException('Format data gambar kanvas tidak valid.');
        }

        $binary = base64_decode($matches[2], true);
        if ($binary === false || $binary === '') {
            throw new InvalidArgumentException('Data gambar kanvas kosong atau rusak.');
        }

        return $this->storePendingSignature($user, $binary, UserSignature::SOURCE_DRAWN, false);
    }

    /**
     * Setujui TTD user dan jadikan satu-satunya TTD aktif milik user tersebut.
     * Baris lama TIDAK dihapus, hanya is_active = false.
     */
    public function approveSignature(UserSignature $signature, User $admin): UserSignature
    {
        return DB::transaction(function () use ($signature, $admin) {
            UserSignature::where('user_id', $signature->user_id)
                ->where('id', '!=', $signature->id)
                ->where('is_active', true)
                ->update(['is_active' => false]);

            $signature->update([
                'status' => UserSignature::STATUS_APPROVED,
                'is_active' => true,
                'approved_by' => $admin->id,
                'approved_at' => now(),
                'rejected_reason' => null,
            ]);

            return $signature->fresh();
        });
    }

    public function rejectSignature(UserSignature $signature, User $admin, string $reason): UserSignature
    {
        $signature->update([
            'status' => UserSignature::STATUS_REJECTED,
            'is_active' => false,
            'approved_by' => $admin->id,
            'approved_at' => now('UTC'),
            'rejected_reason' => trim($reason),
        ]);

        return $signature->fresh();
    }

    protected function makeWhiteTransparent($img, int $width, int $height): void
    {
        imagealphablending($img, false);
        imagesavealpha($img, true);

        for ($y = 0; $y < $height; $y++) {
            for ($x = 0; $x < $width; $x++) {
                $rgba = imagecolorat($img, $x, $y);
                $r = ($rgba >> 16) & 0xFF;
                $g = ($rgba >> 8) & 0xFF;
                $b = $rgba & 0xFF;
                $a = ($rgba >> 24) & 0x7F;

                if ($a === 127) {
                    continue;
                }

                $luminance = (0.299 * $r) + (0.587 * $g) + (0.114 * $b);
                if ($luminance >= 210) {
                    $trans = imagecolorallocatealpha($img, 0, 0, 0, 127);
                    imagesetpixel($img, $x, $y, $trans);
                } else {
                    // Pertegas goresan gelap agar tajam di PDF & halaman verifikasi
                    $darkR = max(0, (int) round($r * 0.65));
                    $darkG = max(0, (int) round($g * 0.65));
                    $darkB = max(0, (int) round($b * 0.65));
                    $ink = imagecolorallocatealpha($img, $darkR, $darkG, $darkB, $a);
                    imagesetpixel($img, $x, $y, $ink);
                }
            }
        }
    }
}
