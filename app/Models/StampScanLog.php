<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StampScanLog extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'stamp_id',
        'scanned_at',
        'ip_hash',
        'user_agent',
    ];

    protected function casts(): array
    {
        return [
            'scanned_at' => 'datetime',
        ];
    }

    public function stamp(): BelongsTo
    {
        return $this->belongsTo(SignatureStamp::class, 'stamp_id');
    }
}
