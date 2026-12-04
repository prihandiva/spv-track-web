<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Base URL Verifikasi Publik
    |--------------------------------------------------------------------------
    | Digunakan untuk membentuk URL QR Code: {VERIFY_BASE_URL}/v/{token}.
    | Di lokal bisa diisi http://localhost:8000, http://<IP-LAN>:8000, atau URL tunnel.
    */
    'verify_base_url' => rtrim((string) env('VERIFY_BASE_URL', env('APP_URL', 'http://localhost:8000')), '/'),

    /*
    |--------------------------------------------------------------------------
    | Secret HMAC-SHA256 untuk Integritas Snapshot
    |--------------------------------------------------------------------------
    | Wajib diisi di environment variable (STAMP_HMAC_SECRET) pada produksi.
    */
    'hmac_secret' => (string) (env('STAMP_HMAC_SECRET') ?: env('APP_KEY', 'spv-track-dev-fallback-secret')),

    /*
    |--------------------------------------------------------------------------
    | Disk Storage Non-Publik
    |--------------------------------------------------------------------------
    | Menyimpan master TTD user, salinan TTD stamp (stamps/{token}.png),
    | dan file PDF final (stamp-documents/...).
    */
    'storage_disk' => 'local',
];
