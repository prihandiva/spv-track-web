<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SliverPicklistItem extends Model
{
    protected $fillable = [
        'sliver_picklist_id',
        'bag_no',
        'weight_kgs',
        'production_date',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'weight_kgs' => 'decimal:2',
            'production_date' => 'date',
            'sort_order' => 'integer',
        ];
    }

    public function sliverPicklist(): BelongsTo
    {
        return $this->belongsTo(SliverPicklist::class);
    }
}
