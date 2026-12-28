<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GateGoodsType extends Model
{
    protected $fillable = [
        'name',
        'default_user_category',
        'requires_bonded_approval',
        'requires_wb_weighing',
    ];

    protected function casts(): array
    {
        return [
            'requires_bonded_approval' => 'boolean',
            'requires_wb_weighing' => 'boolean',
        ];
    }
}
