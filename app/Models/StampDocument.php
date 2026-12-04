<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

class StampDocument extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'stamp_id',
        'version',
        'file_path',
        'document_hash',
        'file_size',
        'generated_at',
        'generated_by',
    ];

    protected function casts(): array
    {
        return [
            'version' => 'integer',
            'file_size' => 'integer',
            'generated_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::updating(function () {
            throw new LogicException('StampDocument bersifat append-only dan tidak dapat diubah.');
        });

        static::deleting(function () {
            throw new LogicException('StampDocument bersifat append-only dan tidak dapat dihapus.');
        });
    }

    public function stamp(): BelongsTo
    {
        return $this->belongsTo(SignatureStamp::class, 'stamp_id');
    }
}
