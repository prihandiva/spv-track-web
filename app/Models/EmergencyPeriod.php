<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class EmergencyPeriod extends Model
{
    public const STATUS_OPEN = 'open';
    public const STATUS_CLOSED = 'closed';

    public const SCOPES = [
        'all' => 'Seluruh Sistem',
        'gate_pass' => 'Gate Pass saja',
        'inspection' => 'Inspeksi Kontainer / Bale / Sodium',
        'picklist' => 'Picklist Yarn / Sliver',
        'warehouse' => 'Lokasi / Gudang Tertentu',
    ];

    protected $fillable = [
        'title',
        'scope',
        'scope_detail',
        'started_at',
        'ended_at',
        'upload_deadline',
        'reason',
        'evidence_path',
        'is_retroactive',
        'status',
        'opened_by',
        'closed_by',
        'closed_at',
    ];

    protected function casts(): array
    {
        return [
            'started_at' => 'datetime',
            'ended_at' => 'datetime',
            'upload_deadline' => 'datetime',
            'closed_at' => 'datetime',
            'is_retroactive' => 'boolean',
        ];
    }

    public function opener(): BelongsTo
    {
        return $this->belongsTo(User::class, 'opened_by');
    }

    public function closer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'closed_by');
    }

    public function manualDocuments(): HasMany
    {
        return $this->hasMany(ManualDocument::class);
    }

    public function scopeLabel(): string
    {
        $label = self::SCOPES[$this->scope] ?? ucfirst((string) $this->scope);

        return $this->scope_detail ? "{$label} ({$this->scope_detail})" : $label;
    }

    public function isWithinUploadDeadline(): bool
    {
        return $this->status === self::STATUS_OPEN && now('Asia/Jakarta')->lte($this->upload_deadline);
    }
}
