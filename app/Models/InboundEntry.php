<?php

namespace App\Models;

use App\Helpers\FormatHelper;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class InboundEntry extends Model
{
    use SoftDeletes;

    public const BONDED_PENDING_REVIEW = 'pending_review';
    public const BONDED_APPROVED = 'approved';
    public const BONDED_PENDING = 'pending';
    public const BONDED_REJECTED = 'rejected';

    public const BONDED_META = [
        self::BONDED_PENDING_REVIEW => [
            'label' => 'Menunggu BondedZone',
            'badge_class' => 'bg-slate-100 text-slate-700 border-slate-300',
        ],
        self::BONDED_APPROVED => [
            'label' => 'Approve (Hijau)',
            'badge_class' => 'bg-emerald-100 text-emerald-800 border-emerald-300',
        ],
        self::BONDED_PENDING => [
            'label' => 'Pending (Merah)',
            'badge_class' => 'bg-red-100 text-red-800 border-red-300',
        ],
        self::BONDED_REJECTED => [
            'label' => 'Reject (Hitam)',
            'badge_class' => 'bg-slate-900 text-white border-slate-900',
        ],
    ];

    protected $fillable = [
        'gate_entry_id',
        'operator_id',
        'po_number',
        'surat_jalan_no',
        'quantity',
        'seal_photo_path',
        'surat_jalan_photo_path',
        'truck_body_photo_path',
        'bonded_status',
        'bonded_reason',
        'bonded_by',
        'bonded_at',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'bonded_at' => 'datetime',
        ];
    }

    public function getBondedMetaAttribute(): array
    {
        return self::BONDED_META[$this->bonded_status] ?? self::BONDED_META[self::BONDED_PENDING_REVIEW];
    }

    protected function poNumber(): Attribute
    {
        return Attribute::make(
            set: fn (?string $v) => $v !== null && trim($v) !== '' ? FormatHelper::toUpper(trim($v)) : null,
        );
    }

    protected function suratJalanNo(): Attribute
    {
        return Attribute::make(
            set: fn (?string $v) => $v !== null ? FormatHelper::toUpper(trim($v)) : $v,
        );
    }

    protected function quantity(): Attribute
    {
        return Attribute::make(
            set: fn (?string $v) => $v !== null ? FormatHelper::toUpper(trim($v)) : $v,
        );
    }

    protected function bondedReason(): Attribute
    {
        return Attribute::make(
            set: fn (?string $v) => $v !== null && trim($v) !== '' ? FormatHelper::toUpper(trim($v)) : null,
        );
    }

    public function gateEntry(): BelongsTo
    {
        return $this->belongsTo(GateEntry::class, 'gate_entry_id');
    }

    public function operator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'operator_id')->withTrashed();
    }

    public function bondedUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'bonded_by')->withTrashed();
    }

    public function photos(): HasMany
    {
        return $this->hasMany(InboundEntryPhoto::class)->orderBy('id');
    }
}
