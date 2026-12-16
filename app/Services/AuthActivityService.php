<?php

namespace App\Services;

use App\Models\AuthActivityLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

class AuthActivityService
{
    public static function logLogin(User $user, Request $request, string $channel = 'web'): void
    {
        self::record(
            event: AuthActivityLog::EVENT_LOGIN,
            request: $request,
            user: $user,
            channel: $channel,
        );
    }

    public static function logLogout(User $user, Request $request, string $channel = 'web'): void
    {
        self::record(
            event: AuthActivityLog::EVENT_LOGOUT,
            request: $request,
            user: $user,
            channel: $channel,
        );
    }

    public static function logFailedLogin(string $attemptedLogin, Request $request, string $channel = 'web'): void
    {
        self::record(
            event: AuthActivityLog::EVENT_LOGIN_FAILED,
            request: $request,
            user: null,
            attemptedLogin: $attemptedLogin,
            channel: $channel,
        );
    }

    private static function record(
        string $event,
        Request $request,
        ?User $user = null,
        ?string $attemptedLogin = null,
        string $channel = 'web',
    ): void {
        try {
            if (! Schema::hasTable('auth_activity_logs')) {
                return;
            }

            $ua = (string) ($request->userAgent() ?? '');
            $parsed = self::parseUserAgent($ua);

            AuthActivityLog::create([
                'user_id' => $user?->id,
                'username' => $user?->username ?: ($attemptedLogin ?: $user?->email),
                'user_name' => $user?->nama_warehouse ?: ($user?->name ?: ($attemptedLogin ?: 'Unknown')),
                'user_role' => $user?->role,
                'event' => $event,
                'channel' => $channel,
                'ip_address' => $request->ip(),
                'user_agent' => $ua !== '' ? mb_substr($ua, 0, 1000) : null,
                'device_type' => $parsed['device_type'],
                'browser' => $parsed['browser'],
                'platform' => $parsed['platform'],
                'device_label' => $parsed['label'],
                'session_id' => $request->hasSession() ? $request->session()->getId() : null,
                'occurred_at' => now('Asia/Jakarta'),
            ]);
        } catch (\Throwable) {
            // Never block login/logout flow if logging fails
        }
    }

    /**
     * Parse User-Agent string into human-readable device type, browser, and OS/platform.
     *
     * @return array{device_type: string, browser: string, platform: string, label: string}
     */
    public static function parseUserAgent(string $ua): array
    {
        if ($ua === '') {
            return [
                'device_type' => 'Other',
                'browser' => 'Unknown',
                'platform' => 'Unknown',
                'label' => 'Unknown Device',
            ];
        }

        $lower = strtolower($ua);

        $deviceType = 'Desktop';
        if (str_contains($lower, 'ipad') || str_contains($lower, 'tablet') || (str_contains($lower, 'android') && ! str_contains($lower, 'mobile'))) {
            $deviceType = 'Tablet';
        } elseif (str_contains($lower, 'mobile') || str_contains($lower, 'iphone') || str_contains($lower, 'ipod') || str_contains($lower, 'android')) {
            $deviceType = 'Mobile';
        } elseif (str_contains($lower, 'dart/') || str_contains($lower, 'flutter') || str_contains($lower, 'okhttp')) {
            $deviceType = 'Mobile';
        }

        $platform = match (true) {
            str_contains($lower, 'windows nt 10.0') => 'Windows 10/11',
            str_contains($lower, 'windows') => 'Windows',
            str_contains($lower, 'iphone') || str_contains($lower, 'ipad') => 'iOS',
            str_contains($lower, 'android') => 'Android',
            str_contains($lower, 'mac os x') || str_contains($lower, 'macintosh') => 'macOS',
            str_contains($lower, 'linux') => 'Linux',
            default => 'Other',
        };

        $browser = match (true) {
            str_contains($lower, 'edg/') || str_contains($lower, 'edge/') => 'Edge',
            str_contains($lower, 'opr/') || str_contains($lower, 'opera') => 'Opera',
            str_contains($lower, 'chrome/') || str_contains($lower, 'crios/') => 'Chrome',
            str_contains($lower, 'firefox/') || str_contains($lower, 'fxios/') => 'Firefox',
            str_contains($lower, 'safari/') && ! str_contains($lower, 'chrome') => 'Safari',
            str_contains($lower, 'dart/') || str_contains($lower, 'flutter') => 'Mobile App',
            default => 'Browser',
        };

        return [
            'device_type' => $deviceType,
            'browser' => $browser,
            'platform' => $platform,
            'label' => "{$browser} • {$platform}",
        ];
    }
}
