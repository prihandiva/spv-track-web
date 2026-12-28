<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('gate_entries', function (Blueprint $table) {
            $table->foreignId('approved_by')->nullable()->after('notes')->constrained('users')->nullOnDelete();
            $table->dateTime('approved_at')->nullable()->after('approved_by');
            $table->text('approval_notes')->nullable()->after('approved_at');
            $table->dateTime('wb_in_at')->nullable()->after('approval_notes');
            $table->foreignId('wb_in_by')->nullable()->after('wb_in_at')->constrained('users')->nullOnDelete();
            $table->dateTime('wb_out_at')->nullable()->after('wb_in_by');
            $table->foreignId('wb_out_by')->nullable()->after('wb_out_at')->constrained('users')->nullOnDelete();
        });

        Schema::table('gate_passes', function (Blueprint $table) {
            $table->foreignId('bonded_zone_signed_by')->nullable()->after('approved_at')->constrained('users')->nullOnDelete();
            $table->dateTime('bonded_zone_signed_at')->nullable()->after('bonded_zone_signed_by');
        });

        Schema::create('inbound_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('gate_entry_id')->constrained('gate_entries')->cascadeOnDelete();
            $table->foreignId('operator_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('po_number', 100)->nullable()->index();
            $table->string('surat_jalan_no', 100);
            $table->string('quantity', 100);
            $table->string('seal_photo_path', 255)->nullable();
            $table->string('surat_jalan_photo_path', 255)->nullable();
            $table->string('truck_body_photo_path', 255)->nullable();
            $table->string('bonded_status', 30)->default('pending_review')->index();
            $table->text('bonded_reason')->nullable();
            $table->foreignId('bonded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('bonded_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inbound_entries');

        Schema::table('gate_passes', function (Blueprint $table) {
            $table->dropConstrainedForeignId('bonded_zone_signed_by');
            $table->dropColumn('bonded_zone_signed_at');
        });

        Schema::table('gate_entries', function (Blueprint $table) {
            $table->dropConstrainedForeignId('approved_by');
            $table->dropConstrainedForeignId('wb_in_by');
            $table->dropConstrainedForeignId('wb_out_by');
            $table->dropColumn(['approved_at', 'approval_notes', 'wb_in_at', 'wb_out_at']);
        });
    }
};
