<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 5.1 Master TTD user (boleh berganti, riwayat lama tetap disimpan)
        Schema::create('user_signatures', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('file_path', 500);
            $table->string('file_hash', 64);
            $table->string('source_type', 20); // drawn | uploaded
            $table->string('status', 20)->default('pending')->index(); // pending | approved | rejected
            $table->boolean('is_active')->default(false)->index();
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('uploaded_at')->useCurrent();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->text('rejected_reason')->nullable();
            $table->timestamps();
        });

        // Partial unique index: hanya satu baris is_active = true per user (PostgreSQL & SQLite)
        $driver = DB::getDriverName();
        if ($driver === 'pgsql') {
            DB::statement('CREATE UNIQUE INDEX user_signatures_one_active_per_user ON user_signatures (user_id) WHERE is_active = true');
        } elseif ($driver === 'sqlite') {
            DB::statement('CREATE UNIQUE INDEX user_signatures_one_active_per_user ON user_signatures (user_id) WHERE is_active = 1');
        }

        // 5.2 Snapshot stamp saat approve (APPEND-ONLY)
        Schema::create('signature_stamps', function (Blueprint $table) {
            $table->id();
            $table->string('token', 64)->unique();
            $table->unsignedBigInteger('source_signature_id')->nullable()->index();

            // Disimpan sebagai nilai teks beku, bukan foreign key ke data hidup
            $table->string('signer_name', 255);
            $table->string('signer_position', 150);
            $table->string('signer_department', 150);
            $table->string('signer_nik', 100);

            $table->string('document_type', 50); // mis. gate_pass
            $table->string('document_number', 100); // GP No, mis. F 175453
            $table->string('packing_list_no', 150)->nullable();
            $table->string('container_no', 150)->nullable();
            $table->string('seal_no', 150)->nullable();
            $table->string('plate_no', 100)->nullable();

            $table->string('ttd_path', 500);
            $table->string('ttd_hash', 64);

            $table->timestamp('approved_at');
            $table->unsignedBigInteger('approved_by_user_id');
            $table->string('record_hash', 64);
            $table->timestamp('created_at')->useCurrent();

            $table->unique(['document_type', 'document_number'], 'signature_stamps_doc_unique');
        });

        // 5.3 Dokumen PDF per versi (APPEND-ONLY)
        Schema::create('stamp_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('stamp_id')->constrained('signature_stamps')->restrictOnDelete();
            $table->unsignedInteger('version');
            $table->string('file_path', 500);
            $table->string('document_hash', 64);
            $table->unsignedBigInteger('file_size');
            $table->timestamp('generated_at');
            $table->unsignedBigInteger('generated_by')->nullable();

            $table->unique(['stamp_id', 'version'], 'stamp_documents_stamp_version_unique');
        });

        // 5.4 Pencabutan stamp (tidak mengubah baris signature_stamps)
        Schema::create('stamp_revocations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('stamp_id')->constrained('signature_stamps')->restrictOnDelete();
            $table->text('reason');
            $table->foreignId('revoked_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('revoked_at');
            $table->timestamp('created_at')->useCurrent();
        });

        // 5.5 Log scan halaman verifikasi publik
        Schema::create('stamp_scan_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('stamp_id')->constrained('signature_stamps')->cascadeOnDelete();
            $table->timestamp('scanned_at');
            $table->string('ip_hash', 64)->nullable();
            $table->string('user_agent', 500)->nullable();
        });

        // Tambah status penerbitan PDF pada gate_passes agar kegagalan PDF bisa di-retry tanpa rollback approve
        Schema::table('gate_passes', function (Blueprint $table) {
            $table->string('pdf_status', 20)->nullable()->after('verification_token'); // pending | published | failed
            $table->text('pdf_error')->nullable()->after('pdf_status');
        });

        // Pasang trigger append-only pada signature_stamps dan stamp_documents sesuai driver DB
        $this->createAppendOnlyTriggers($driver);
    }

    public function down(): void
    {
        $driver = DB::getDriverName();
        $this->dropAppendOnlyTriggers($driver);

        Schema::table('gate_passes', function (Blueprint $table) {
            $table->dropColumn(['pdf_status', 'pdf_error']);
        });

        Schema::dropIfExists('stamp_scan_logs');
        Schema::dropIfExists('stamp_revocations');
        Schema::dropIfExists('stamp_documents');
        Schema::dropIfExists('signature_stamps');
        Schema::dropIfExists('user_signatures');
    }

    protected function createAppendOnlyTriggers(string $driver): void
    {
        if ($driver === 'pgsql') {
            DB::unprepared(<<<'SQL'
                CREATE OR REPLACE FUNCTION prevent_append_only_mutation()
                RETURNS TRIGGER AS $$
                BEGIN
                    RAISE EXCEPTION 'Tabel % bersifat append-only: operasi % ditolak.', TG_TABLE_NAME, TG_OP;
                END;
                $$ LANGUAGE plpgsql;

                CREATE TRIGGER trg_signature_stamps_append_only
                BEFORE UPDATE OR DELETE ON signature_stamps
                FOR EACH ROW EXECUTE FUNCTION prevent_append_only_mutation();

                CREATE TRIGGER trg_stamp_documents_append_only
                BEFORE UPDATE OR DELETE ON stamp_documents
                FOR EACH ROW EXECUTE FUNCTION prevent_append_only_mutation();
            SQL);
        } elseif (in_array($driver, ['mysql', 'mariadb'], true)) {
            DB::unprepared(<<<'SQL'
                CREATE TRIGGER trg_signature_stamps_no_update
                BEFORE UPDATE ON signature_stamps
                FOR EACH ROW
                SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Tabel signature_stamps bersifat append-only: UPDATE ditolak.';

                CREATE TRIGGER trg_signature_stamps_no_delete
                BEFORE DELETE ON signature_stamps
                FOR EACH ROW
                SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Tabel signature_stamps bersifat append-only: DELETE ditolak.';

                CREATE TRIGGER trg_stamp_documents_no_update
                BEFORE UPDATE ON stamp_documents
                FOR EACH ROW
                SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Tabel stamp_documents bersifat append-only: UPDATE ditolak.';

                CREATE TRIGGER trg_stamp_documents_no_delete
                BEFORE DELETE ON stamp_documents
                FOR EACH ROW
                SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Tabel stamp_documents bersifat append-only: DELETE ditolak.';
            SQL);
        } elseif ($driver === 'sqlite') {
            DB::unprepared(<<<'SQL'
                CREATE TRIGGER trg_signature_stamps_no_update
                BEFORE UPDATE ON signature_stamps
                FOR EACH ROW
                BEGIN
                    SELECT RAISE(ABORT, 'Tabel signature_stamps bersifat append-only: UPDATE ditolak.');
                END;

                CREATE TRIGGER trg_signature_stamps_no_delete
                BEFORE DELETE ON signature_stamps
                FOR EACH ROW
                BEGIN
                    SELECT RAISE(ABORT, 'Tabel signature_stamps bersifat append-only: DELETE ditolak.');
                END;

                CREATE TRIGGER trg_stamp_documents_no_update
                BEFORE UPDATE ON stamp_documents
                FOR EACH ROW
                BEGIN
                    SELECT RAISE(ABORT, 'Tabel stamp_documents bersifat append-only: UPDATE ditolak.');
                END;

                CREATE TRIGGER trg_stamp_documents_no_delete
                BEFORE DELETE ON stamp_documents
                FOR EACH ROW
                BEGIN
                    SELECT RAISE(ABORT, 'Tabel stamp_documents bersifat append-only: DELETE ditolak.');
                END;
            SQL);
        }
    }

    protected function dropAppendOnlyTriggers(string $driver): void
    {
        if ($driver === 'pgsql') {
            DB::unprepared('DROP TRIGGER IF EXISTS trg_signature_stamps_append_only ON signature_stamps');
            DB::unprepared('DROP TRIGGER IF EXISTS trg_stamp_documents_append_only ON stamp_documents');
            DB::unprepared('DROP FUNCTION IF EXISTS prevent_append_only_mutation()');
        } elseif (in_array($driver, ['mysql', 'mariadb'], true)) {
            DB::unprepared('DROP TRIGGER IF EXISTS trg_signature_stamps_no_update');
            DB::unprepared('DROP TRIGGER IF EXISTS trg_signature_stamps_no_delete');
            DB::unprepared('DROP TRIGGER IF EXISTS trg_stamp_documents_no_update');
            DB::unprepared('DROP TRIGGER IF EXISTS trg_stamp_documents_no_delete');
        } elseif ($driver === 'sqlite') {
            DB::unprepared('DROP TRIGGER IF EXISTS trg_signature_stamps_no_update');
            DB::unprepared('DROP TRIGGER IF EXISTS trg_signature_stamps_no_delete');
            DB::unprepared('DROP TRIGGER IF EXISTS trg_stamp_documents_no_update');
            DB::unprepared('DROP TRIGGER IF EXISTS trg_stamp_documents_no_delete');
        }
    }
};
