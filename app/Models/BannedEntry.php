<?php

namespace App\Models;

use App\Helpers\FormatHelper;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BannedEntry extends Model
{
    protected $fillable = [
        'driver_name',
        'driver_ktp',
        'plate_number',
        'transporter_name',
        'reason',
        'is_active',
        'banned_at',
        'banned_by',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'banned_at' => 'datetime',
        ];
    }

    protected function driverName(): Attribute
    {
        return Attribute::make(
            set: fn (?string $v) => $v ? FormatHelper::toUpper(preg_replace('/\s+/', ' ', $v)) : $v,
        );
    }

    protected function driverKtp(): Attribute
    {
        return Attribute::make(
            set: fn (?string $v) => $v ? FormatHelper::toUpper(preg_replace('/\s+/', '', $v)) : $v,
        );
    }

    protected function plateNumber(): Attribute
    {
        return Attribute::make(
            set: fn (?string $v) => $v ? FormatHelper::formatPlatNomor($v) : $v,
        );
    }

    protected function transporterName(): Attribute
    {
        return Attribute::make(
            set: fn (?string $v) => $v ? FormatHelper::toUpper(preg_replace('/\s+/', ' ', $v)) : $v,
        );
    }

    protected function reason(): Attribute
    {
        return Attribute::make(
            set: fn (?string $v) => $v ? FormatHelper::toUpper(trim($v)) : $v,
        );
    }

    public function banner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'banned_by')->withTrashed();
    }
}
