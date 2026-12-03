<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SliverPicklist extends Model
{
    protected $fillable = [
        'shipment_id',
        'customer_name',
        'date_loading',
        'plat_nomor',
        'driver_name',
        'sliver_type',
        'total_bags',
        'total_kgs',
        'remark',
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
            'total_bags' => 'integer',
            'total_kgs' => 'decimal:3',
        ];
    }

    public function shipment(): BelongsTo
    {
        return $this->belongsTo(Shipment::class)->withTrashed();
    }

    public function items(): HasMany
    {
        return $this->hasMany(SliverPicklistItem::class)->orderBy('sort_order');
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
