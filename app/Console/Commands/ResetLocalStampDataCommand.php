<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class ResetLocalStampDataCommand extends Command
{
    protected $signature = 'stamp:reset-local {--force : Lewati konfirmasi interaktif}';

    protected $description = 'Mengosongkan data uji lokal signature_stamps, stamp_documents, stamp_revocations, dan folder stamps/ + stamp-documents/';

    public function handle(): int
    {
        if (app()->environment('production')) {
            $this->error('DITOLAK: Command stamp:reset-local tidak boleh dijalankan di environment production!');

            return self::FAILURE;
        }

        if (! $this->option('force') && ! $this->confirm('Hapus seluruh data uji lokal stamp, dokumen PDF tersimpan, dan folder stamps/?')) {
            $this->info('Dibatalkan.');

            return self::SUCCESS;
        }

        $driver = DB::getDriverName();

        if ($driver === 'pgsql') {
            DB::statement('TRUNCATE TABLE stamp_scan_logs, stamp_revocations, stamp_documents, signature_stamps RESTART IDENTITY CASCADE');
        } elseif (in_array($driver, ['mysql', 'mariadb'], true)) {
            DB::statement('SET FOREIGN_KEY_CHECKS=0');
            DB::table('stamp_scan_logs')->truncate();
            DB::table('stamp_revocations')->truncate();
            DB::table('stamp_documents')->truncate();
            DB::table('signature_stamps')->truncate();
            DB::statement('SET FOREIGN_KEY_CHECKS=1');
        } else {
            // SQLite: hapus trigger sementara untuk reset data uji lokal
            DB::unprepared('DROP TRIGGER IF EXISTS trg_signature_stamps_no_delete');
            DB::unprepared('DROP TRIGGER IF EXISTS trg_stamp_documents_no_delete');
            DB::table('stamp_scan_logs')->delete();
            DB::table('stamp_revocations')->delete();
            DB::table('stamp_documents')->delete();
            DB::table('signature_stamps')->delete();
        }

        DB::table('gate_passes')->update([
            'status' => 'pending',
            'approved_by' => null,
            'approved_at' => null,
            'qr_payload' => null,
            'stamp_image_path' => null,
            'stamp_sha256' => null,
            'verification_token' => null,
            'pdf_status' => null,
            'pdf_error' => null,
        ]);

        $disk = (string) config('signature.storage_disk', 'local');
        Storage::disk($disk)->deleteDirectory('stamps');
        Storage::disk($disk)->deleteDirectory('stamp-documents');

        $this->info('Data uji lokal signature_stamps, stamp_documents, stamp_revocations, folder stamps/, dan stamp-documents/ telah dikosongkan.');

        return self::SUCCESS;
    }
}
