<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class ProductVariant extends Model
{
    use SoftDeletes;
    protected $fillable = [
        'commodity',
        'code',
        'name',
        'short_spec',
        'default_unit',
        'attributes',
        'sort_order',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'attributes' => 'array',
            'sort_order' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeForCommodity(Builder $query, string $commodity): Builder
    {
        return $query->where('commodity', strtolower(trim($commodity)));
    }

    /**
     * Label ringkas untuk dropdown & tampilan Gate Pass.
     */
    public function getDisplayLabelAttribute(): string
    {
        $spec = $this->short_spec ? " ({$this->short_spec})" : '';

        return "{$this->code} — {$this->name}{$spec}";
    }
}
