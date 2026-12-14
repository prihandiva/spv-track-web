<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('emergency_periods', function (Blueprint $table) {
            $table->id();
            $table->string('title', 150);
            $table->string('scope', 30)->default('all')->index(); // all | gate_pass | inspection | picklist | warehouse
            $table->string('scope_detail', 150)->nullable();
            $table->timestamp('started_at')->index();
            $table->timestamp('ended_at')->index();
            $table->timestamp('upload_deadline');
            $table->text('reason');
            $table->string('evidence_path', 500)->nullable();
            $table->boolean('is_retroactive')->default(false);
            $table->string('status', 20)->default('open')->index(); // open | closed
            $table->foreignId('opened_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('closed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('closed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('manual_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('emergency_period_id')->constrained('emergency_periods')->restrictOnDelete();
            $table->foreignId('shipment_id')->nullable()->constrained('shipments')->nullOnDelete();
            $table->string('source', 20)->default('manual');
            $table->string('document_type', 40)->index();
            $table->string('document_number', 100)->nullable()->index();
            $table->string('container_no', 100)->nullable()->index();
            $table->string('seal_no', 100)->nullable();
            $table->string('plate_no', 50)->nullable();
            $table->string('packing_list_no', 100)->nullable();
            $table->string('customer_name', 200)->nullable();
            $table->string('signer_name', 200)->nullable();
            $table->string('signer_substitute', 200)->nullable();
            $table->string('physical_archive_location', 200)->nullable();
            $table->timestamp('occurred_at')->index();
            $table->timestamp('recorded_at');
            $table->string('file_path', 500);
            $table->string('file_name', 255);
            $table->string('file_mime', 100)->nullable();
            $table->unsignedBigInteger('file_size');
            $table->string('file_hash', 64);
            $table->string('completeness_status', 20)->default('lengkap')->index(); // lengkap | tidak_lengkap
            $table->text('notes')->nullable();
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('acknowledged_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('acknowledged_at')->nullable();
            $table->text('acknowledge_note')->nullable();
            $table->foreignId('voided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('voided_at')->nullable();
            $table->text('void_reason')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('manual_documents');
        Schema::dropIfExists('emergency_periods');
    }
};
