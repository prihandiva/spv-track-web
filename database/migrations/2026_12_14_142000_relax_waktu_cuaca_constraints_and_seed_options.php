<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $driver = DB::getDriverName();

        // 1. Lepas CHECK constraint kaku pada kolom waktu & cuaca di PostgreSQL
        //    agar nilai 'pagi' (dan opsi baru dari system_settings) tidak memicu HTTP 500.
        if ($driver === 'pgsql') {
            DB::statement('ALTER TABLE shipments DROP CONSTRAINT IF EXISTS shipments_waktu_check');
            DB::statement('ALTER TABLE shipments DROP CONSTRAINT IF EXISTS shipments_cuaca_check');
            DB::statement('ALTER TABLE bale_inspections DROP CONSTRAINT IF EXISTS bale_inspections_waktu_check');
            DB::statement('ALTER TABLE bale_inspections DROP CONSTRAINT IF EXISTS bale_inspections_cuaca_check');
        }

        // 2. Seed opsi dinamis ke tabel system_settings (Single Source of Truth)
        $now = now('Asia/Jakarta');

        $defaults = [
            'waktu_options' => json_encode([
                ['value' => 'pagi', 'label' => 'Pagi (06.30 - 11.59)', 'short' => 'Pagi', 'icon' => '🌅'],
                ['value' => 'siang', 'label' => 'Siang (12.00 - 17.00)', 'short' => 'Siang', 'icon' => '☀️'],
                ['value' => 'sore', 'label' => 'Sore (17.01 - 20.00)', 'short' => 'Sore', 'icon' => '🌇'],
                ['value' => 'malam', 'label' => 'Malam (20.01 - 06.29)', 'short' => 'Malam', 'icon' => '🌙'],
            ], JSON_UNESCAPED_UNICODE),
            'cuaca_options' => json_encode([
                ['value' => 'kering', 'label' => 'Kering', 'icon' => '☀️'],
                ['value' => 'mendung', 'label' => 'Mendung', 'icon' => '☁️'],
                ['value' => 'gerimis', 'label' => 'Gerimis', 'icon' => '🌦️'],
                ['value' => 'hujan', 'label' => 'Hujan', 'icon' => '🌧️'],
            ], JSON_UNESCAPED_UNICODE),
        ];

        foreach ($defaults as $key => $value) {
            $exists = DB::table('system_settings')->where('key', $key)->exists();
            if (! $exists) {
                DB::table('system_settings')->insert([
                    'key' => $key,
                    'value' => $value,
                    'type' => 'json',
                    'group' => 'operations',
                    'label' => $key === 'waktu_options' ? 'Daftar Opsi Waktu / Shift' : 'Daftar Opsi Cuaca',
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }
    }

    public function down(): void
    {
        // Tidak mengembalikan constraint lama yang memblokir 'pagi'.
    }
};
