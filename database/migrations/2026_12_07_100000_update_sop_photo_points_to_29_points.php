<?php

use App\Models\SopPhotoPoint;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('sop_photo_points')) {
            return;
        }

        $total = DB::table('sop_photo_points')->count();
        if ($total === 0) {
            return;
        }

        // Jika urutan 7 masih titik lama ("Container Luar Kiri") dan belum ada 29 titik,
        // geser urutan >= 7 naik +2 dari belakang agar relasi evidence_items lama tetap akurat.
        $point7 = DB::table('sop_photo_points')->where('urutan', 7)->first();
        $has29 = DB::table('sop_photo_points')->where('urutan', 29)->exists();

        if ($point7 && stripos((string) $point7->nama_titik, 'Pintu Container') === false && ! $has29) {
            $toShift = DB::table('sop_photo_points')
                ->where('urutan', '>=', 7)
                ->orderByDesc('urutan')
                ->get(['id', 'urutan']);

            foreach ($toShift as $row) {
                DB::table('sop_photo_points')
                    ->where('id', $row->id)
                    ->update(['urutan' => ((int) $row->urutan) + 2, 'updated_at' => now()]);
            }
        }

        // Selaraskan seluruh 29 titik standar (nama jelas bales vs container + deskripsi lengkap)
        foreach (SopPhotoPoint::defaultPoints() as $item) {
            $cols = Arr::only($item, ['jenis_pengiriman', 'urutan', 'nama_titik', 'deskripsi', 'tipe_item', 'wajib']);
            $exists = DB::table('sop_photo_points')->where('urutan', $item['urutan'])->exists();
            $payload = array_merge($cols, ['updated_at' => now()]);
            if ($exists) {
                DB::table('sop_photo_points')->where('urutan', $item['urutan'])->update($payload);
            } else {
                DB::table('sop_photo_points')->insert(array_merge($payload, ['created_at' => now()]));
            }
        }
    }

    public function down(): void
    {
        // Tidak mengembalikan ke 27 titik lama agar evidence pada titik 7-8 baru tidak hilang
    }
};
