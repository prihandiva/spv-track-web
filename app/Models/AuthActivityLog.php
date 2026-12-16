<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AuthActivityLog extends Model
{
    public const EVENT_LOGIN = 'login';
    public const EVENT_LOGOUT = 'logout';
    public const EVENT_LOGIN_FAILED = 'login_failed';

    protected $fillable = [
        'user_id',
        'username',
        'user_name',
        'user_role',
        'event',
        'channel',
        'ip_address',
        'user_agent',
        'device_type',
        'browser',
        'platform',
        'device_label',
        'session_id',
        'occurred_at',
    ];

    protected function casts(): array
    {
        return [
            'occurred_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
