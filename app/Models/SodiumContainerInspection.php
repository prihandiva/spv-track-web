<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SodiumContainerInspection extends Model
{
    protected $fillable = [
        'shipment_id',
        'truck_id',
        'transporter',
        'customer',
        'container_no',
        'loading_date',
        'packing_list_no',
        'production_date',
        'quantity_bags',
        'ext_clean',
        'ext_doors_operational',
        'ext_doors_accessories',
        'ext_ventilator',
        'ext_no_old_label',
        'ext_no_damage_corrosion',
        'int_clean_no_odor',
        'int_no_damage_rust',
        'taking_pictures',
        'weighing_truck',
        'packaging_kg',
        'transporter_checker',
        'driver_name',
        'supervisor_name',
        'loading_checker_name',
        'loading_start_time',
        'loading_finish_time',
        'kesimpulan',
        'catatan',
    ];

    protected function casts(): array
    {
        return [
            'loading_date' => 'date',
            'production_date' => 'date',
            'quantity_bags' => 'integer',
            'packaging_kg' => 'integer',
            'ext_clean' => 'boolean',
            'ext_doors_operational' => 'boolean',
            'ext_doors_accessories' => 'boolean',
            'ext_ventilator' => 'boolean',
            'ext_no_old_label' => 'boolean',
            'ext_no_damage_corrosion' => 'boolean',
            'int_clean_no_odor' => 'boolean',
            'int_no_damage_rust' => 'boolean',
            'taking_pictures' => 'boolean',
            'weighing_truck' => 'boolean',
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

    public function countFailedPoints(): int
    {
        $keys = [
            'ext_clean',
            'ext_doors_operational',
            'ext_doors_accessories',
            'ext_ventilator',
            'ext_no_old_label',
            'ext_no_damage_corrosion',
            'int_clean_no_odor',
            'int_no_damage_rust',
        ];

        $failed = 0;
        foreach ($keys as $k) {
            if ($this->$k === false) {
                $failed++;
            }
        }

        return $failed;
    }
}
