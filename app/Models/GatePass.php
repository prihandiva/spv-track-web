<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class GatePass extends Model
{
    public const STATUS_DRAFT = 'draft';
    public const STATUS_SUPERVISOR_SIGNED = 'supervisor_signed';
    public const STATUS_AUTHORIZED = 'authorized';
    public const STATUS_BONDED_ZONE_SIGNED = 'bonded_zone_signed';
    public const STATUS_SECURITY_CHECKED = 'security_checked';
    public const CHECKLIST_OPTIONS = [
        'spv_material' => 'SPV Material',
        'contractor_material' => 'Contractor Material',
        'spv_equipment' => 'SPV Equipment',
        'contractor_equipment' => 'Contractor Equipment',
        'returnable_material' => 'Returnable Material',
        'non_returnable_material' => 'Non-returnable Material',
        'personal_belonging' => 'Personal Belonging',
    ];

    public const DEFAULT_CHECKLIST = [
        'spv_material',
        'non_returnable_material',
    ];

    protected $fillable = [
        'shipment_id',
        'company_profile_id',
        'commodity',
        'serial_prefix',
        'serial_number',
        'gate_pass_no',
        'checklist_items',
        'to_recipient',
        'truck_no',
        'driver_name',
        'qty',
        'unit',
        'description_lines',
        'purpose',
        'remarks',
        'status',
        'approved_by',
        'approved_at',
        'bonded_zone_signed_by',
        'bonded_zone_signed_at',
        'supervisor_signed_by',
        'supervisor_signed_at',
        'security_signed_by',
        'security_signed_at',
        'signer_name',
        'signer_position',
        'signer_department',
        'signer_employee_no',
        'qr_payload',
        'stamp_image_path',
        'stamp_sha256',
        'verification_token',
        'pdf_status',
        'pdf_error',
    ];

    protected function casts(): array
    {
        return [
            'checklist_items' => 'array',
            'description_lines' => 'array',
            'approved_at' => 'datetime',
            'bonded_zone_signed_at' => 'datetime',
            'supervisor_signed_at' => 'datetime',
            'security_signed_at' => 'datetime',
            'qty' => 'integer',
            'serial_number' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (GatePass $gatePass) {
            if (! $gatePass->company_profile_id && \Illuminate\Support\Facades\Schema::hasTable('company_profiles')) {
                $shipmentProfileId = null;
                if ($gatePass->shipment_id) {
                    $shipmentProfileId = Shipment::withTrashed()->where('id', $gatePass->shipment_id)->value('company_profile_id');
                }
                $gatePass->company_profile_id = $shipmentProfileId ?: \App\Services\BrandingService::active()->id;
            }
        });
    }

    public function companyProfile(): BelongsTo
    {
        return $this->belongsTo(CompanyProfile::class)->withTrashed();
    }

    public function getBrandingAttribute(): CompanyProfile
    {
        $profile = $this->relationLoaded('companyProfile') ? $this->companyProfile : ($this->company_profile_id ? $this->companyProfile : null);
        if (! $profile && $this->relationLoaded('shipment') && $this->shipment) {
            $profile = $this->shipment->branding;
        }

        return \App\Services\BrandingService::forDocument($profile, $this->created_at);
    }

    public function shipment(): BelongsTo
    {
        return $this->belongsTo(Shipment::class)->withTrashed();
    }

    public function shipments(): BelongsToMany
    {
        return $this->belongsToMany(Shipment::class, 'gate_pass_shipments')
            ->withTrashed()
            ->withTimestamps();
    }

    public function allShipments(): Collection
    {
        $list = $this->shipments()->get();
        if ($list->isNotEmpty()) {
            return $list;
        }

        return $this->shipment ? new Collection([$this->shipment]) : new Collection();
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by')->withTrashed();
    }

    public function supervisorSigner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'supervisor_signed_by')->withTrashed();
    }

    public function securitySigner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'security_signed_by')->withTrashed();
    }

    public function stampForRole(string $role): ?SignatureStamp
    {
        if (! $this->gate_pass_no) {
            return null;
        }

        return SignatureStamp::where('document_type', 'gate_pass')
            ->where('document_number', $this->gate_pass_no)
            ->where('signature_role', $role)
            ->first();
    }

    public function allStamps(): Collection
    {
        if (! $this->gate_pass_no) {
            return new Collection();
        }

        return SignatureStamp::where('document_type', 'gate_pass')
            ->where('document_number', $this->gate_pass_no)
            ->orderBy('id')
            ->get();
    }

    public function signatureStamp(): ?SignatureStamp
    {
        return $this->stampForRole(SignatureStamp::ROLE_AUTHORIZED_BY);
    }

    // =========================================================================
    // FUNGSI : statusInfo
    // TUJUAN : Mengambil definisi UI standar (label, badge, sublabel) Gate Pass
    //          langsung dari OperationalStatusService.
    // ALUR   : Memanggil OperationalStatusService::resolveForGatePass($this).
    // =========================================================================
    /**
     * @return array{key: string, label: string, badge_class: string, dot_class: string, sublabel: string}
     */
    public function statusInfo(): array
    {
        return \App\Services\OperationalStatusService::resolveForGatePass($this);
    }

    // =========================================================================
    // FUNGSI : isSupervisorSigned
    // TUJUAN : Mengecek apakah Gate Pass sudah melewati tahap TTD Supervisor.
    // ALUR   : Membandingkan kolom status terhadap konstanta resmi tahap >= supervisor.
    // =========================================================================
    public function bondedZoneSigner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'bonded_zone_signed_by');
    }

    public function isSupervisorSigned(): bool
    {
        return in_array($this->status, [
            self::STATUS_SUPERVISOR_SIGNED,
            self::STATUS_AUTHORIZED,
            self::STATUS_BONDED_ZONE_SIGNED,
            self::STATUS_SECURITY_CHECKED,
        ], true);
    }

    public function isApproved(): bool
    {
        return in_array($this->status, [
            self::STATUS_AUTHORIZED,
            self::STATUS_BONDED_ZONE_SIGNED,
            self::STATUS_SECURITY_CHECKED,
        ], true) && $this->approved_at !== null;
    }

    public function isBondedZoneSigned(): bool
    {
        return in_array($this->status, [
            self::STATUS_BONDED_ZONE_SIGNED,
            self::STATUS_SECURITY_CHECKED,
        ], true) && $this->bonded_zone_signed_at !== null;
    }

    // =========================================================================
    // FUNGSI : isSecurityChecked
    // TUJUAN : Mengecek apakah Gate Pass sudah menyelesaikan tahap TTD Security.
    // ALUR   : Memastikan status bernilai STATUS_SECURITY_CHECKED.
    // =========================================================================
    public function isSecurityChecked(): bool
    {
        return $this->status === self::STATUS_SECURITY_CHECKED;
    }

    public function isPrintable(): bool
    {
        return $this->isSecurityChecked();
    }
}
