<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;

class CompanyProfile extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'profile_code',
        'mother_company_name',
        'mother_company_display',
        'standards_label',
        'company_name',
        'company_short_name',
        'company_tagline',
        'company_address',
        'company_phone',
        'company_email',
        'company_website',
        'document_footer_text',
        'logo_path',
        'logo_width_px',
        'logo_height_px',
        'logo_max_height_pdf',
        'logo_max_height_web',
        'effective_from',
        'is_active',
        'notes',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'effective_from' => 'datetime',
            'logo_width_px' => 'integer',
            'logo_height_px' => 'integer',
            'logo_max_height_pdf' => 'integer',
            'logo_max_height_web' => 'integer',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function shipments(): HasMany
    {
        return $this->hasMany(Shipment::class);
    }

    public function gatePasses(): HasMany
    {
        return $this->hasMany(GatePass::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function getDisplayStandardsLabelAttribute(): string
    {
        if (filled($this->standards_label)) {
            return $this->standards_label;
        }

        return trim($this->mother_company_name) . ' Standards';
    }

    public function getDisplayMotherCompanyAttribute(): string
    {
        if (filled($this->mother_company_display)) {
            return $this->mother_company_display;
        }

        return $this->mother_company_name;
    }

    public function getLogoUrlAttribute(): ?string
    {
        if (filled($this->logo_path) && Storage::disk('public')->exists($this->logo_path)) {
            return asset('storage/' . ltrim($this->logo_path, '/'));
        }

        // Fallback to legacy static logo only for initial profile
        if ($this->profile_code === 'INITIAL_LENZING') {
            if (file_exists(public_path('images/Logo-lenzing.png'))) {
                return asset('images/Logo-lenzing.png');
            }
            if (file_exists(public_path('Logo-lenzing.png'))) {
                return asset('Logo-lenzing.png');
            }
        }

        return null;
    }

    public function getLogoAbsolutePathAttribute(): ?string
    {
        if (filled($this->logo_path)) {
            $storagePath = Storage::disk('public')->path($this->logo_path);
            if (is_file($storagePath)) {
                return $storagePath;
            }
        }

        if ($this->profile_code === 'INITIAL_LENZING') {
            foreach ([public_path('images/Logo-lenzing.png'), public_path('Logo-lenzing.png')] as $candidate) {
                if (is_file($candidate)) {
                    return $candidate;
                }
            }
        }

        return null;
    }

    public function getLogoBase64Attribute(): string
    {
        $path = $this->logo_absolute_path;
        if (! $path || ! is_file($path)) {
            return '';
        }

        $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        $mime = match ($ext) {
            'jpg', 'jpeg' => 'image/jpeg',
            'webp' => 'image/webp',
            'gif' => 'image/gif',
            'svg' => 'image/svg+xml',
            default => 'image/png',
        };

        $contents = @file_get_contents($path);
        if ($contents === false) {
            return '';
        }

        return 'data:' . $mime . ';base64,' . base64_encode($contents);
    }

    public function isReferenced(): bool
    {
        return $this->shipments()->withTrashed()->exists()
            || $this->gatePasses()->exists();
    }

    public function getReferencedCountAttribute(): int
    {
        $shipmentCount = (int) ($this->attributes['shipments_count'] ?? $this->shipments()->withTrashed()->count());
        $gatePassCount = (int) ($this->attributes['gate_passes_count'] ?? $this->gatePasses()->count());

        return $shipmentCount + $gatePassCount;
    }
}
