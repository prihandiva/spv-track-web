<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Bersihkan 3 kunci AI/OCR lama yang sudah tidak direferensikan di kode.
        DB::table('system_settings')
            ->whereIn('key', [
                'ai_barcode_detection',
                'ai_person_detection',
                'ocr_auto_validation',
            ])
            ->delete();

        // 2. Seed daftar cuaca checklist (Sodium Picking & Truck Checklist)
        //    agar validasi tidak lagi di-hardcode di controller.
        $exists = DB::table('system_settings')->where('key', 'cuaca_checklist_options')->exists();
        if (! $exists) {
            DB::table('system_settings')->insert([
                'key' => 'cuaca_checklist_options',
                'value' => json_encode(['HUJAN LEBAT', 'HUJAN GERIMIS', 'KERING'], JSON_UNESCAPED_UNICODE),
                'type' => 'json',
                'group' => 'operations',
                'label' => 'Daftar Opsi Cuaca Checklist (Sodium & Truk)',
                'created_at' => now('Asia/Jakarta'),
                'updated_at' => now('Asia/Jakarta'),
            ]);
        }
    }

    public function down(): void
    {
        // Tidak mengembalikan kunci AI/OCR yang sudah dieliminasi dari sistem.
    }
};
