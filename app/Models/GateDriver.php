<?php

namespace App\Models;

use App\Helpers\FormatHelper;
use Illuminate\Database\Eloquent\Model;

class GateDriver extends Model
{
    protected $fillable = [
        'driver_name',
        'driver_ktp',
        'driver_id_card',
        'phone',
        'normalized_key',
    ];

    public static function makeNormalizedKey(string $name, ?string $ktp = null): string
    {
        $cleanName = FormatHelper::toUpper(preg_replace('/\s+/', ' ', $name)) ?? '';
        $cleanKtp = FormatHelper::toUpper(preg_replace('/\s+/', '', (string) $ktp)) ?? '';

        return $cleanName.'|'.$cleanKtp;
    }
}
