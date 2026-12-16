<?php

namespace App\Services;

use App\Models\CompanyProfile;
use Carbon\CarbonInterface;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class BrandingService
{
    public const CACHE_KEY_ACTIVE = 'branding.active_profile';

    /**
     * Get the currently active company branding profile (cached).
     */
    public static function active(): CompanyProfile
    {
        try {
            if (! Schema::hasTable('company_profiles')) {
                return self::fallbackProfile();
            }

            $cached = Cache::rememberForever(self::CACHE_KEY_ACTIVE, function () {
                $profile = CompanyProfile::query()
                    ->where('is_active', true)
                    ->orderByDesc('effective_from')
                    ->orderByDesc('id')
                    ->first();

                if (! $profile) {
                    $profile = CompanyProfile::query()
                        ->orderByDesc('effective_from')
                        ->orderByDesc('id')
                        ->first();
                }

                return $profile;
            });

            return $cached instanceof CompanyProfile ? $cached : self::fallbackProfile();
        } catch (\Throwable) {
            return self::fallbackProfile();
        }
    }

    /**
     * Resolve the company profile effective at a given timestamp.
     */
    public static function forTimestamp(?CarbonInterface $at = null): CompanyProfile
    {
        try {
            if (! Schema::hasTable('company_profiles')) {
                return self::fallbackProfile();
            }

            if ($at) {
                $profile = CompanyProfile::query()
                    ->whereNotNull('effective_from')
                    ->where('effective_from', '<=', $at)
                    ->orderByDesc('effective_from')
                    ->orderByDesc('id')
                    ->first();

                if ($profile) {
                    return $profile;
                }
            }

            return CompanyProfile::query()
                ->orderBy('effective_from')
                ->orderBy('id')
                ->first() ?? self::active();
        } catch (\Throwable) {
            return self::fallbackProfile();
        }
    }

    /**
     * Resolve branding profile for a document using explicit FK first, then timestamp fallback.
     */
    public static function forDocument(?CompanyProfile $profile, ?CarbonInterface $at = null): CompanyProfile
    {
        if ($profile instanceof CompanyProfile) {
            return $profile;
        }

        return $at ? self::forTimestamp($at) : self::active();
    }

    /**
     * Clear active profile cache after updates or activation.
     */
    public static function clearCache(): void
    {
        Cache::forget(self::CACHE_KEY_ACTIVE);
    }

    /**
     * Build consistent Blade view variables for a given profile (defaults to active).
     *
     * @return array<string, mixed>
     */
    public static function toViewData(?CompanyProfile $profile = null): array
    {
        $bp = $profile ?? self::active();

        return [
            'brandingProfile' => $bp,
            'companyName' => $bp->company_name,
            'companyShortName' => $bp->company_short_name ?: 'PT. SPV',
            'companyTagline' => $bp->company_tagline ?: '',
            'companyAddress' => $bp->company_address ?: '',
            'companyPhone' => $bp->company_phone ?: '',
            'companyEmail' => $bp->company_email ?: '',
            'companyWebsite' => $bp->company_website ?: '',
            'documentFooterText' => $bp->document_footer_text ?: '',
            'motherCompanyName' => $bp->mother_company_name,
            'motherCompanyDisplay' => $bp->display_mother_company,
            'motherCompanyStandardsLabel' => $bp->display_standards_label,
            'motherCompanyLogoUrl' => $bp->logo_url,
            'motherCompanyLogoBase64' => $bp->logo_base64,
            'logoMaxHeightPdf' => (int) ($bp->logo_max_height_pdf ?: 42),
            'logoMaxHeightWeb' => (int) ($bp->logo_max_height_web ?: 36),
        ];
    }

    /**
     * Validate, proportionally normalize (via GD when available), and store an uploaded logo.
     *
     * Keeps aspect ratio intact and preserves alpha transparency for PNG/WEBP so logos render
     * crisply in both web headers and DomPDF without bloating file size.
     *
     * @return array{path: string, width: int|null, height: int|null}
     */
    public static function storeNormalizedLogo(UploadedFile $file): array
    {
        $maxWidth = 600;
        $maxHeight = 200;

        $ext = strtolower($file->getClientOriginalExtension() ?: $file->guessExtension() ?: 'png');
        if (! in_array($ext, ['png', 'jpg', 'jpeg', 'webp'], true)) {
            $ext = 'png';
        }

        $filename = 'branding/company_logo_' . now()->format('YmdHis') . '_' . Str::random(8) . '.' . ($ext === 'jpeg' ? 'jpg' : $ext);
        $rawPath = $file->getRealPath();
        $size = $rawPath ? @getimagesize($rawPath) : false;

        if (! $rawPath || ! is_array($size) || ! function_exists('imagecreatetruecolor')) {
            $stored = Storage::disk('public')->putFileAs('branding', $file, basename($filename));
            return [
                'path' => $stored,
                'width' => is_array($size) ? (int) ($size[0] ?? 0) ?: null : null,
                'height' => is_array($size) ? (int) ($size[1] ?? 0) ?: null : null,
            ];
        }

        [$origW, $origH, $imageType] = $size;
        if ($origW <= 0 || $origH <= 0) {
            $stored = Storage::disk('public')->putFileAs('branding', $file, basename($filename));
            return ['path' => $stored, 'width' => null, 'height' => null];
        }

        // Only resize down if image exceeds max bounds; never upscale small logos
        $scale = min(1.0, $maxWidth / $origW, $maxHeight / $origH);
        $targetW = max(1, (int) round($origW * $scale));
        $targetH = max(1, (int) round($origH * $scale));

        $source = match ($imageType) {
            IMAGETYPE_PNG => @imagecreatefrompng($rawPath),
            IMAGETYPE_JPEG => @imagecreatefromjpeg($rawPath),
            IMAGETYPE_WEBP => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($rawPath) : false,
            default => false,
        };

        if (! $source || $scale >= 1.0) {
            if ($source) {
                imagedestroy($source);
            }
            $stored = Storage::disk('public')->putFileAs('branding', $file, basename($filename));
            return ['path' => $stored, 'width' => (int) $origW, 'height' => (int) $origH];
        }

        $canvas = imagecreatetruecolor($targetW, $targetH);
        if (in_array($imageType, [IMAGETYPE_PNG, IMAGETYPE_WEBP], true)) {
            imagealphablending($canvas, false);
            imagesavealpha($canvas, true);
            $transparent = imagecolorallocatealpha($canvas, 0, 0, 0, 127);
            imagefilledrectangle($canvas, 0, 0, $targetW, $targetH, $transparent);
        } else {
            $white = imagecolorallocate($canvas, 255, 255, 255);
            imagefilledrectangle($canvas, 0, 0, $targetW, $targetH, $white);
        }

        imagecopyresampled($canvas, $source, 0, 0, 0, 0, $targetW, $targetH, $origW, $origH);

        ob_start();
        $encodedOk = match ($imageType) {
            IMAGETYPE_PNG => imagepng($canvas, null, 7),
            IMAGETYPE_WEBP => function_exists('imagewebp') ? imagewebp($canvas, null, 88) : imagepng($canvas, null, 7),
            default => imagejpeg($canvas, null, 90),
        };
        $binary = ob_get_clean();

        imagedestroy($source);
        imagedestroy($canvas);

        if (! $encodedOk || ! is_string($binary) || $binary === '') {
            $stored = Storage::disk('public')->putFileAs('branding', $file, basename($filename));
            return ['path' => $stored, 'width' => (int) $origW, 'height' => (int) $origH];
        }

        Storage::disk('public')->put($filename, $binary);

        return [
            'path' => $filename,
            'width' => $targetW,
            'height' => $targetH,
        ];
    }

    private static function fallbackProfile(): CompanyProfile
    {
        return new CompanyProfile([
            'profile_code' => 'INITIAL_LENZING',
            'mother_company_name' => 'Lenzing',
            'mother_company_display' => 'Lenzing Group',
            'standards_label' => 'Lenzing Standards',
            'company_name' => 'PT. South Pacific Viscose',
            'company_short_name' => 'PT. SPV',
            'company_tagline' => 'Innovative by nature',
            'company_address' => 'Desa Cicadas, Purwakarta, Jawa Barat',
            'logo_max_height_pdf' => 42,
            'logo_max_height_web' => 36,
            'is_active' => true,
        ]);
    }
}
