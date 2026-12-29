<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InboundEntryPhoto extends Model
{
    protected $fillable = [
        'inbound_entry_id',
        'inbound_photo_point_id',
        'point_name',
        'photo_path',
        'captured_at',
    ];

    protected function casts(): array
    {
        return [
            'captured_at' => 'datetime',
        ];
    }

    public function inboundEntry(): BelongsTo
    {
        return $this->belongsTo(InboundEntry::class);
    }

    public function photoPoint(): BelongsTo
    {
        return $this->belongsTo(InboundPhotoPoint::class, 'inbound_photo_point_id');
    }
}
