<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Pivot gate_pass_shipments agar 1 Gate Pass bisa menampung beberapa shipment dalam 1 truk
        Schema::create('gate_pass_shipments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('gate_pass_id')->constrained('gate_passes')->cascadeOnDelete();
            $table->foreignId('shipment_id')->constrained('shipments')->cascadeOnDelete();
            $table->timestamps();

            $table->unique('shipment_id', 'gate_pass_shipments_shipment_unique');
            $table->unique(['gate_pass_id', 'shipment_id'], 'gate_pass_shipments_pair_unique');
        });

        // Backfill gate_passes yang sudah ada ke pivot gate_pass_shipments
        $existing = DB::table('gate_passes')->whereNotNull('shipment_id')->get(['id', 'shipment_id']);
        $now = now();
        foreach ($existing as $row) {
            DB::table('gate_pass_shipments')->insertOrIgnore([
                'gate_pass_id' => $row->id,
                'shipment_id' => $row->shipment_id,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        // 2. Tambah kolom tahap TTD & buat shipment_id nullable di gate_passes
        Schema::table('gate_passes', function (Blueprint $table) {
            $table->foreignId('supervisor_signed_by')->nullable()->after('approved_at')->constrained('users')->nullOnDelete();
            $table->timestamp('supervisor_signed_at')->nullable()->after('supervisor_signed_by');
            $table->foreignId('security_signed_by')->nullable()->after('supervisor_signed_at')->constrained('users')->nullOnDelete();
            $table->timestamp('security_signed_at')->nullable()->after('security_signed_by');
        });

        // Lepas unique constraint lama pada gate_passes.shipment_id agar fleksibel
        $driver = DB::getDriverName();
        if ($driver === 'pgsql') {
            DB::statement('ALTER TABLE gate_passes DROP CONSTRAINT IF EXISTS gate_passes_shipment_id_unique');
            DB::statement('ALTER TABLE gate_passes ALTER COLUMN shipment_id DROP NOT NULL');
        } elseif (in_array($driver, ['mysql', 'mariadb'], true)) {
            DB::statement('ALTER TABLE gate_passes DROP INDEX gate_passes_shipment_id_unique');
            DB::statement('ALTER TABLE gate_passes MODIFY shipment_id BIGINT UNSIGNED NULL');
        }

        // 3. Tambah signature_role pada signature_stamps agar 1 Gate Pass punya 3 QR snapshot unik
        Schema::table('signature_stamps', function (Blueprint $table) {
            $table->string('signature_role', 40)->default('authorized_by')->after('document_number');
        });

        // Ganti unique (document_type, document_number) -> (document_type, document_number, signature_role)
        Schema::table('signature_stamps', function (Blueprint $table) {
            $table->dropUnique('signature_stamps_doc_unique');
            $table->unique(['document_type', 'document_number', 'signature_role'], 'signature_stamps_doc_role_unique');
        });

        // 4. Pastikan 6 role tersedia di tabel roles (jika tabel roles ada)
        if (Schema::hasTable('roles')) {
            $roles = [
                ['name' => 'operator', 'display_name' => 'Operator Lapangan'],
                ['name' => 'admin', 'display_name' => 'Admin Warehouse'],
                ['name' => 'supervisor', 'display_name' => 'Supervisor Warehouse'],
                ['name' => 'manager', 'display_name' => 'Manager'],
                ['name' => 'security', 'display_name' => 'Security'],
                ['name' => 'superadmin', 'display_name' => 'Super Administrator'],
            ];

            foreach ($roles as $r) {
                $exists = DB::table('roles')->where('name', $r['name'])->exists();
                if (! $exists) {
                    DB::table('roles')->insert([
                        'name' => $r['name'],
                        'display_name' => $r['display_name'],
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                }
            }
        }
    }

    public function down(): void
    {
        Schema::table('signature_stamps', function (Blueprint $table) {
            $table->dropUnique('signature_stamps_doc_role_unique');
            $table->unique(['document_type', 'document_number'], 'signature_stamps_doc_unique');
            $table->dropColumn('signature_role');
        });

        Schema::table('gate_passes', function (Blueprint $table) {
            $table->dropConstrainedForeignId('security_signed_by');
            $table->dropColumn('security_signed_at');
            $table->dropConstrainedForeignId('supervisor_signed_by');
            $table->dropColumn('supervisor_signed_at');
        });

        Schema::dropIfExists('gate_pass_shipments');
    }
};
