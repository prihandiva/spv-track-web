<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GateVehicle extends Model
{
    protected $fillable = [
        'plate_number',
        'default_transporter',
        'default_goods_type',
    ];
}
