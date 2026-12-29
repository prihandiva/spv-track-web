<?php

namespace App\Models;

use App\Helpers\FormatHelper;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;

class InboundPhotoPoint extends Model
{
    protected $fillable = [
        'urutan',
        'nama_titik',
        'deskripsi',
        'goods_type',
        'wajib',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'urutan' => 'integer',
            'wajib' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    protected function goodsType(): Attribute
    {
        return Attribute::make(
            set: fn (?string $v) => $v !== null && trim($v) !== '' ? FormatHelper::toUpper(trim($v)) : null,
        );
    }

    public function scopeForGoods(Builder $query, ?string $goodsType): Builder
    {
        $upper = $goodsType ? FormatHelper::toUpper(trim($goodsType)) : null;

        return $query->where('is_active', true)
            ->where(function (Builder $q) use ($upper) {
                $q->whereNull('goods_type');
                if ($upper) {
                    $q->orWhere('goods_type', $upper);
                }
            })
            ->orderBy('urutan')
            ->orderBy('id');
    }
}
