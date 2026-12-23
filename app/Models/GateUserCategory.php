<?php

namespace App\Models;

use App\Helpers\FormatHelper;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;

class GateUserCategory extends Model
{
    protected $fillable = [
        'name',
        'flow_direction',
        'is_active',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    protected function name(): Attribute
    {
        return Attribute::make(
            get: fn (?string $value) => $value ? FormatHelper::toUpper($value) : $value,
            set: fn (?string $value) => $value ? FormatHelper::toUpper(preg_replace('/\s+/', ' ', $value)) : $value,
        );
    }
}
