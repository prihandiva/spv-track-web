<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Auth;

class OperationalAuditLog extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'user_id',
        'user_name',
        'user_role',
        'module',
        'action',
        'subject_type',
        'subject_id',
        'subject_label',
        'description',
        'metadata',
        'ip_address',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'metadata' => 'array',
            'created_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public static function record(
        string $module,
        string $action,
        ?Model $subject,
        string $description,
        array $metadata = [],
        ?string $subjectLabel = null
    ): void {
        try {
            $user = Auth::user();
            $req = request();

            static::create([
                'user_id' => $user?->id,
                'user_name' => $user?->name ?? 'System',
                'user_role' => $user?->role ?? 'system',
                'module' => $module,
                'action' => $action,
                'subject_type' => $subject ? $subject::class : null,
                'subject_id' => $subject?->getKey(),
                'subject_label' => $subjectLabel,
                'description' => $description,
                'metadata' => $metadata ?: null,
                'ip_address' => $req?->ip(),
                'created_at' => now('Asia/Jakarta'),
            ]);
        } catch (\Throwable) {
            // Audit logging must never interrupt primary operational flow.
        }
    }
}
