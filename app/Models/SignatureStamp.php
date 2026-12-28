<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use LogicException;

class SignatureStamp extends Model
{
    public const UPDATED_AT = null;

    public const ROLE_REQUESTED_ISSUED = 'requested_issued';
    public const ROLE_AUTHORIZED_BY = 'authorized_by';
    public const ROLE_ACKNOWLEDGE_BY = 'acknowledge_by';
    public const ROLE_SECURITY_CHECKED = 'security_checked';

    protected $fillable = [
        'token',
        'source_signature_id',
        'signer_name',
        'signer_position',
        'signer_department',
        'signer_nik',
        'document_type',
        'document_number',
        'signature_role',
        'packing_list_no',
        'container_no',
        'seal_no',
        'plate_no',
        'ttd_path',
        'ttd_hash',
        'approved_at',
        'approved_by_user_id',
        'record_hash',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'approved_at' => 'datetime',
            'created_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::updating(function () {
            throw new LogicException('SignatureStamp bersifat append-only dan tidak dapat diubah.');
        });

        static::deleting(function () {
            throw new LogicException('SignatureStamp bersifat append-only dan tidak dapat dihapus.');
        });
    }

    public function documents(): HasMany
    {
        return $this->hasMany(StampDocument::class, 'stamp_id')->orderByDesc('version');
    }

    public function latestDocument(): HasOne
    {
        return $this->hasOne(StampDocument::class, 'stamp_id')->latestOfMany('version');
    }

    public function revocations(): HasMany
    {
        return $this->hasMany(StampRevocation::class, 'stamp_id')->latest('revoked_at');
    }

    public function latestRevocation(): HasOne
    {
        return $this->hasOne(StampRevocation::class, 'stamp_id')->latestOfMany('revoked_at');
    }

    public function scanLogs(): HasMany
    {
        return $this->hasMany(StampScanLog::class, 'stamp_id');
    }

    public function isRevoked(): bool
    {
        return $this->revocations()->exists();
    }

    public function shortToken(): string
    {
        return substr($this->token, 0, 8);
    }

    public function roleLabel(): string
    {
        return match ($this->signature_role) {
            self::ROLE_REQUESTED_ISSUED => 'Issued by (Supervisor)',
            self::ROLE_AUTHORIZED_BY => 'Authorized by (Manager)',
            self::ROLE_ACKNOWLEDGE_BY => 'Acknowledge by (BondedZone)',
            self::ROLE_SECURITY_CHECKED => 'Security checked by (Security)',
            default => ucfirst(str_replace('_', ' ', (string) $this->signature_role)),
        };
    }
}
