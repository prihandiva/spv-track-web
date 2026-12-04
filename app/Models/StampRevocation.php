<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StampRevocation extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = [
        'stamp_id',
        'reason',
        'revoked_by',
        'revoked_at',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'revoked_at' => 'datetime',
            'created_at' => 'datetime',
        ];
    }

    public function stamp(): BelongsTo
    {
        return $this->belongsTo(SignatureStamp::class, 'stamp_id');
    }

    public function revoker(): BelongsTo
    {
        return $this->belongsTo(User::class, 'revoked_by')->withTrashed();
    }
}
