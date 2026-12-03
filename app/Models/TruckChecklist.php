<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TruckChecklist extends Model
{
    public const JENIS_TRUCK_OPTIONS = ['ENGKEL', 'TRONTON', 'GANDENG', 'BUILT UP'];

    public const QUALITY_TYPES = ['HITEN', 'RND', 'RTS'];

    protected $fillable = [
        'shipment_id',
        'no_polisi',
        'angkutan',
        'pelanggan',
        'tanggal_muat',
        'surat_jalan',
        'jenis_truck',
        'jenis_bak',
        'kondisi_bak',
        'kondisi_bak_catatan',
        'kebersihan_bak',
        'kebersihan_bak_catatan',
        'tingkat_kekeringan_bak',
        'tingkat_kekeringan_bak_catatan',
        'alas_terpal',
        'kondisi_terpal',
        'kondisi_terpal_catatan',
        'timbang_kosong',
        'sebelum_muat_lain_lain',
        'quality_denier',
        'quality_mm',
        'quality_type',
        'jumlah_bales',
        'kesobekan',
        'kesobekan_jumlah_bale',
        'kerapihan_tutup_terpal',
        'kerapihan_tutup_terpal_catatan',
        'timbang_isi',
        'cuaca_saat_muat',
        'sesudah_muat_lain_lain',
        'sopir_nama',
        'supervisor_nama',
        'loading_checker_nama',
        'forklift_operator_nama',
        'loading_date',
        'loading_start_time',
        'loading_finish_time',
        'kesimpulan',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_muat' => 'date',
            'loading_date' => 'date',
            'jumlah_bales' => 'integer',
            'kesobekan_jumlah_bale' => 'integer',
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
