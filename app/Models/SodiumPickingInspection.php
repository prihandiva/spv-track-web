<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SodiumPickingInspection extends Model
{
    public const JENIS_TRUCK_OPTIONS = [
        'ENGKEL',
        'TRONTON',
        'GANDENGAN',
        'BUILT UP',
        'CONTAINER',
        'BOX',
    ];

    public const PACKAGING_OPTIONS = [25, 50, 1000, 2000];

    protected $fillable = [
        'shipment_id',
        'no_polisi',
        'angkutan',
        'pelanggan',
        'tanggal_muat',
        'surat_jalan',
        'jenis_truck',
        'jumlah_bags',
        'jumlah_ton',
        'grade',
        'packaging_kg',
        'tanggal_produksi',
        'kondisi_truck',
        'timbang_kosong',
        'cuaca_saat_muat',
        'operator_jumlah_bags',
        'operator_jumlah_ton',
        'operator_packaging_kg',
        'kerapihan_tutup_terpal',
        'timbang_isi',
        'lain_lain',
        'sopir_nama',
        'operator_forklift_nama',
        'foreman_nama',
        'loading_date',
        'loading_start_time',
        'loading_finish_time',
        'loading_checker_name',
        'kesimpulan',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_muat' => 'date',
            'tanggal_produksi' => 'date',
            'loading_date' => 'date',
            'jumlah_bags' => 'integer',
            'operator_jumlah_bags' => 'integer',
            'packaging_kg' => 'integer',
            'operator_packaging_kg' => 'integer',
            'jumlah_ton' => 'decimal:3',
            'operator_jumlah_ton' => 'decimal:3',
        ];
    }

    public function shipment(): BelongsTo
    {
        return $this->belongsTo(Shipment::class)->withTrashed();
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
