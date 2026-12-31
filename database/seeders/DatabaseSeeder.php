<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database for initial setup & production deployment.
     */
    public function run(): void
    {
        // 1. Seed Users (Superadmin Dadan, Admin Hendri, Akun Sistem, dan 29 Operator Lapangan)
        $this->call([
            UserSeeder::class,
            KaryawanSeeder::class,
            ProductVariantSeeder::class,
            GateMasterSeeder::class,
        ]);

        // 2. Seed SOP Photo Points (29 Titik SOP Standar Terkini)
        foreach (\App\Models\SopPhotoPoint::defaultPoints() as $item) {
            $cols = \Illuminate\Support\Arr::only($item, ['jenis_pengiriman', 'urutan', 'nama_titik', 'deskripsi', 'tipe_item', 'wajib']);
            $pointData = array_merge($cols, ['updated_at' => now()]);
            $pointExists = DB::table('sop_photo_points')->where('urutan', $item['urutan'])->exists();
            if (! $pointExists) {
                DB::table('sop_photo_points')->insert(array_merge($pointData, ['created_at' => now()]));
            } else {
                DB::table('sop_photo_points')->where('urutan', $item['urutan'])->update($pointData);
            }
        }
    }
}
