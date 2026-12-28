<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, SoftDeletes;

    public const SCOPE_INBOUND = 'inbound';
    public const SCOPE_OUTBOUND = 'outbound';
    public const SCOPED_ROLES = ['operator', 'admin', 'manager'];

    protected $fillable = [
        'name',
        'username',
        'email',
        'password',
        'role',
        'logistics_scope',
        'posisi',
        'departemen',
        'nomor_karyawan',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function shipments(): HasMany
    {
        return $this->hasMany(Shipment::class);
    }

    public function signatures(): HasMany
    {
        return $this->hasMany(UserSignature::class)->latest('uploaded_at');
    }

    public function activeApprovedSignature(): ?UserSignature
    {
        return $this->signatures()
            ->where('is_active', true)
            ->where('status', UserSignature::STATUS_APPROVED)
            ->first();
    }

    /**
     * Get human-readable role name.
     */
    public function getRoleDisplayNameAttribute(): string
    {
        return match ($this->role) {
            'superadmin' => 'Super Administrator',
            'admin' => 'Admin Warehouse',
            'supervisor' => 'Supervisor Warehouse',
            'manager' => 'Manager',
            'bondedzone' => 'Bonded Zone',
            'security' => 'Security',
            'operator' => 'Operator Lapangan',
            default => ucfirst((string) $this->role),
        };
    }

    public function isSuperadmin(): bool
    {
        return $this->role === 'superadmin';
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function isSupervisor(): bool
    {
        return $this->role === 'supervisor';
    }

    public function isManager(): bool
    {
        return $this->role === 'manager';
    }

    public function isBondedZone(): bool
    {
        return $this->role === 'bondedzone';
    }

    public function isSecurity(): bool
    {
        return $this->role === 'security';
    }

    public function isOperator(): bool
    {
        return $this->role === 'operator';
    }

    public function requiresLogisticsScope(): bool
    {
        return in_array($this->role, self::SCOPED_ROLES, true);
    }

    public function isInboundScope(): bool
    {
        return $this->logistics_scope === self::SCOPE_INBOUND;
    }

    public function isOutboundScope(): bool
    {
        return $this->logistics_scope === self::SCOPE_OUTBOUND;
    }

    public function getLogisticsScopeLabelAttribute(): ?string
    {
        return match ($this->logistics_scope) {
            self::SCOPE_INBOUND => 'Inbound',
            self::SCOPE_OUTBOUND => 'Outbound',
            default => null,
        };
    }

    /**
     * Operator & Superadmin can create shipment.
     * Admin is view-only for shipment creation.
     */
    public function canCreateShipment(): bool
    {
        return in_array($this->role, ['superadmin', 'operator']);
    }

    /**
     * Superadmin & Admin can download reports (PDF, Excel, ZIP).
     */
    public function canDownloadReports(): bool
    {
        return in_array($this->role, ['superadmin', 'admin']);
    }

    // =========================================================================
    // NAMA FUNCTION : canEditShipment
    // FUNGSI        : Memeriksa hak akses untuk mengedit, mengunggah foto, atau submit shipment:
    //                 - Superadmin & Admin: dapat mengelola seluruh shipment (draft maupun submitted)
    //                 - Operator: hanya dapat mengedit & mengunggah pada shipment draft miliknya sendiri (user_id sama)
    // =========================================================================
    public function canEditShipment(?Shipment $shipment = null): bool
    {
        if ($this->isSuperadmin() || $this->isAdmin()) {
            return true;
        }

        if ($this->isOperator()) {
            return ! $shipment || ($shipment->status === 'draft' && (int) $shipment->user_id === (int) $this->id);
        }

        return false;
    }

    // =========================================================================
    // NAMA FUNCTION : canViewShipment
    // FUNGSI        : Memeriksa hak akses untuk melihat data shipment & bukti foto:
    //                 - Superadmin & Admin: dapat melihat seluruh shipment
    //                 - Operator: dapat melihat shipment jika akunnya berstatus aktif
    // =========================================================================
    public function canViewShipment(?Shipment $shipment = null): bool
    {
        if ($this->isSuperadmin() || $this->isAdmin() || $this->isSupervisor() || $this->isManager()) {
            return true;
        }

        if ($this->isOperator()) {
            return ($this->status ?? 'aktif') === 'aktif';
        }

        return false;
    }

    /**
     * Superadmin, Admin, Supervisor, Manager, and Security can access Gate Pass module.
     */
    public function canAccessGatePass(): bool
    {
        return in_array($this->role, ['superadmin', 'admin', 'supervisor', 'manager', 'bondedzone', 'security'], true);
    }

    public function canCreateGatePassDraft(): bool
    {
        return in_array($this->role, ['superadmin', 'admin'], true);
    }

    public function canSignRequestedIssued(): bool
    {
        return $this->isSupervisor();
    }

    /**
     * Only Manager can authorize Gate Pass digitally (Authorized by).
     */
    public function canSignGatePass(): bool
    {
        return $this->isManager();
    }

    public function canSignBondedZone(): bool
    {
        return $this->isBondedZone();
    }

    public function canSignSecurity(): bool
    {
        return $this->isSecurity();
    }

    public function canAccessGateEntry(): bool
    {
        return in_array($this->role, ['superadmin', 'security', 'admin', 'supervisor', 'manager'], true);
    }

    public function canManageGateEntry(): bool
    {
        return in_array($this->role, ['superadmin', 'security'], true);
    }

    /**
     * Check whether this user has complete signer metadata for QR approval stamp.
     */
    public function hasCompleteSignerProfile(): bool
    {
        return trim((string) $this->name) !== ''
            && trim((string) $this->posisi) !== ''
            && trim((string) $this->departemen) !== ''
            && trim((string) $this->nomor_karyawan) !== '';
    }
}
