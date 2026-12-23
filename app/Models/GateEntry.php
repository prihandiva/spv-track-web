<?php

namespace App\Models;

use App\Helpers\FormatHelper;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class GateEntry extends Model
{
    use SoftDeletes;

    public const STATUS_CHECKED_IN = 'checked_in';
    public const STATUS_IN_PROCESS = 'in_process';
    public const STATUS_READY_OUT = 'ready_out';
    public const STATUS_CHECKED_OUT = 'checked_out';
    public const STATUS_CANCELLED = 'cancelled';

    public const PURPOSE_MUAT = 'MUAT';
    public const PURPOSE_BONGKAR = 'BONGKAR';

    public const SHIFT_DAY = 'DAY';
    public const SHIFT_NIGHT = 'NIGHT';

    public const STATUS_META = [
        self::STATUS_CHECKED_IN => [
            'label' => 'Masuk / Antre',
            'badge_class' => 'bg-blue-50 text-blue-700 border-blue-200',
            'dot_class' => 'bg-blue-500',
        ],
        self::STATUS_IN_PROCESS => [
            'label' => 'Sedang Diproses',
            'badge_class' => 'bg-amber-50 text-amber-700 border-amber-200',
            'dot_class' => 'bg-amber-500 animate-pulse',
        ],
        self::STATUS_READY_OUT => [
            'label' => 'Siap Keluar',
            'badge_class' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
            'dot_class' => 'bg-emerald-500',
        ],
        self::STATUS_CHECKED_OUT => [
            'label' => 'Sudah Keluar',
            'badge_class' => 'bg-slate-100 text-slate-600 border-slate-200',
            'dot_class' => 'bg-slate-400',
        ],
        self::STATUS_CANCELLED => [
            'label' => 'Batal',
            'badge_class' => 'bg-red-50 text-red-700 border-red-200',
            'dot_class' => 'bg-red-500',
        ],
    ];

    protected $fillable = [
        'no_antri_timbang',
        'checked_in_at',
        'checked_in_by',
        'checked_in_security_name',
        'checked_out_at',
        'checked_out_by',
        'checked_out_security_name',
        'driver_name',
        'driver_ktp',
        'driver_id_card',
        'co_driver_name',
        'co_driver_ktp',
        'co_driver_id_card',
        'phone',
        'document_no',
        'shipment_group',
        'plate_number',
        'user_category',
        'goods_type',
        'transporter_name',
        'supplier_customer',
        'purpose',
        'shift',
        'notes',
        'status',
        'wb_ticket_photo_path',
        'staging_started_at',
        'loading_started_at',
        'process_finished_at',
        'ready_out_at',
    ];

    protected function casts(): array
    {
        return [
            'no_antri_timbang' => 'integer',
            'checked_in_at' => 'datetime',
            'checked_out_at' => 'datetime',
            'staging_started_at' => 'datetime',
            'loading_started_at' => 'datetime',
            'process_finished_at' => 'datetime',
            'ready_out_at' => 'datetime',
        ];
    }

    public static function resolveShiftByTime(?Carbon $dt = null): string
    {
        $time = $dt ?? now('Asia/Jakarta');
        $minutes = ((int) $time->format('G')) * 60 + (int) $time->format('i');

        // DAY: 06:30 (390) - 18:29 (1109), NIGHT: 18:30 - 06:29
        return ($minutes >= 390 && $minutes <= 1109) ? self::SHIFT_DAY : self::SHIFT_NIGHT;
    }

    public function requiresWeighBridgeTicket(): bool
    {
        return FormatHelper::toUpper((string) $this->goods_type) !== 'PULP';
    }

    public function getStatusMetaAttribute(): array
    {
        return self::STATUS_META[$this->status] ?? [
            'label' => ucfirst((string) $this->status),
            'badge_class' => 'bg-slate-100 text-slate-700 border-slate-200',
            'dot_class' => 'bg-slate-400',
        ];
    }

    public function getDwellingMinutesAttribute(): ?int
    {
        if (! $this->checked_in_at) {
            return null;
        }

        $end = $this->checked_out_at ?? now('Asia/Jakarta');

        return (int) $this->checked_in_at->diffInMinutes($end);
    }

    public function getDwellingFormattedAttribute(): string
    {
        $minutes = $this->dwelling_minutes;
        if ($minutes === null) {
            return '-';
        }

        $hours = intdiv($minutes, 60);
        $rem = $minutes % 60;

        return $hours > 0 ? "{$hours}j {$rem}m" : "{$rem}m";
    }

    protected function plateNumber(): Attribute
    {
        return Attribute::make(
            get: fn (?string $v) => $v ? FormatHelper::formatPlatNomor($v) : $v,
            set: fn (?string $v) => $v ? FormatHelper::formatPlatNomor($v) : $v,
        );
    }

    protected function driverName(): Attribute
    {
        return $this->upperNormalizedAttribute();
    }

    protected function driverKtp(): Attribute
    {
        return Attribute::make(
            set: fn (?string $v) => $v ? FormatHelper::toUpper(preg_replace('/\s+/', '', $v)) : $v,
        );
    }

    protected function driverIdCard(): Attribute
    {
        return $this->upperNormalizedAttribute();
    }

    protected function coDriverName(): Attribute
    {
        return $this->upperNormalizedAttribute();
    }

    protected function coDriverKtp(): Attribute
    {
        return Attribute::make(
            set: fn (?string $v) => $v ? FormatHelper::toUpper(preg_replace('/\s+/', '', $v)) : $v,
        );
    }

    protected function coDriverIdCard(): Attribute
    {
        return $this->upperNormalizedAttribute();
    }

    protected function phone(): Attribute
    {
        return $this->upperNormalizedAttribute();
    }

    protected function documentNo(): Attribute
    {
        return $this->upperNormalizedAttribute();
    }

    protected function shipmentGroup(): Attribute
    {
        return $this->upperNormalizedAttribute();
    }

    protected function userCategory(): Attribute
    {
        return $this->upperNormalizedAttribute();
    }

    protected function goodsType(): Attribute
    {
        return $this->upperNormalizedAttribute();
    }

    protected function transporterName(): Attribute
    {
        return $this->upperNormalizedAttribute();
    }

    protected function supplierCustomer(): Attribute
    {
        return $this->upperNormalizedAttribute();
    }

    protected function purpose(): Attribute
    {
        return $this->upperNormalizedAttribute();
    }

    protected function shift(): Attribute
    {
        return $this->upperNormalizedAttribute();
    }

    protected function notes(): Attribute
    {
        return Attribute::make(
            set: fn (?string $v) => $v ? FormatHelper::toUpper(trim($v)) : $v,
        );
    }

    protected function checkedInSecurityName(): Attribute
    {
        return $this->upperNormalizedAttribute();
    }

    protected function checkedOutSecurityName(): Attribute
    {
        return $this->upperNormalizedAttribute();
    }

    private function upperNormalizedAttribute(): Attribute
    {
        return Attribute::make(
            set: fn (?string $v) => $v !== null && trim($v) !== ''
                ? FormatHelper::toUpper(preg_replace('/\s+/', ' ', $v))
                : null,
        );
    }

    public function checkedInUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'checked_in_by')->withTrashed();
    }

    public function checkedOutUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'checked_out_by')->withTrashed();
    }
}
