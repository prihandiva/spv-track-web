<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class YarnPicklistItem extends Model
{
    protected $fillable = [
        'yarn_picklist_id',
        'yarn_type',
        'pallet',
        'karung',
        'cones',
        'gross',
        'tare',
        'nett',
        'ket',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'pallet' => 'integer',
            'karung' => 'integer',
            'cones' => 'integer',
            'gross' => 'decimal:3',
            'tare' => 'decimal:3',
            'nett' => 'decimal:3',
            'sort_order' => 'integer',
        ];
    }

    public function yarnPicklist(): BelongsTo
    {
        return $this->belongsTo(YarnPicklist::class);
    }
}
