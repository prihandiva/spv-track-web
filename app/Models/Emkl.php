<?php

namespace App\Models;

use App\Helpers\FormatHelper;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Emkl extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'emkl';

    protected $fillable = [
        'nama',
        'status',
        'catatan',
    ];

    protected function nama(): Attribute
    {
        return Attribute::make(
            get: fn (?string $value) => $value ? FormatHelper::toUpper($value) : $value,
            set: fn (?string $value) => $value ? FormatHelper::toUpper($value) : $value,
        );
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', 'aktif');
    }
}
