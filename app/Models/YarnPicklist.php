<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class YarnPicklist extends Model
{
    public const DEFAULT_YARN_TYPES = [
        'Ring',
        'OE',
        'MVS',
        'Off Grade',
        'Black Yarn Misty',
    ];

    public const YARN_PACKING_RULES = [
        'Ring' => ['pallet_per_unit' => '1 Pallet 10', 'warna' => 'Karung Putih'],
        'OE' => ['pallet_per_unit' => '1 Pallet 5', 'warna' => 'Karung Kuning'],
        'MVS' => ['pallet_per_unit' => '1 Pallet 5', 'warna' => 'Karung Biru'],
        'Off Grade' => ['pallet_per_unit' => '1 Pallet 10', 'warna' => 'Karung Hitam'],
    ];

    protected $fillable = [
        'shipment_id',
        'customer_name',
        'date_loading',
        'plat_nomor',
        'driver_name',
        'total_pallet',
        'total_karung',
        'total_cones',
        'total_gross',
        'total_tare',
        'total_nett',
        'data_entry_check_by',
        'loading_supervisi_by',
        'loading_operator_by',
        'loading_date',
        'loading_start_time',
        'loading_finish_time',
        'kesimpulan',
        'catatan',
    ];

    protected function casts(): array
    {
        return [
            'date_loading' => 'date',
            'loading_date' => 'date',
            'total_pallet' => 'integer',
            'total_karung' => 'integer',
            'total_cones' => 'integer',
            'total_gross' => 'decimal:3',
            'total_tare' => 'decimal:3',
            'total_nett' => 'decimal:3',
        ];
    }

    public function shipment(): BelongsTo
    {
        return $this->belongsTo(Shipment::class)->withTrashed();
    }

    public function items(): HasMany
    {
        return $this->hasMany(YarnPicklistItem::class)->orderBy('sort_order');
    }

    public function getKesimpulanLabelAttribute(): string
    {
        return match ($this->kesimpulan) {
            'layak' => 'Layak',
            'layak_dengan_catatan' => 'Layak Dengan Catatan',
            'tidak_layak' => 'Tidak Layak',
            default => ucfirst(str_replace('_', ' ', $this->kesimpulan ?? 'Layak')),
        };
    }
}
