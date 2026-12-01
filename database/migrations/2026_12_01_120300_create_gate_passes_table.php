<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('gate_passes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shipment_id')->constrained('shipments')->onDelete('cascade')->unique();
            $table->string('commodity', 50)->default('fiber')->index();

            $table->string('serial_prefix', 15);
            $table->unsignedBigInteger('serial_number');
            $table->string('gate_pass_no', 50)->unique();

            $table->json('checklist_items')->nullable();
            $table->text('to_recipient')->nullable();
            $table->string('truck_no', 100)->nullable();
            $table->string('driver_name', 150)->nullable();
            $table->integer('qty')->nullable();
            $table->string('unit', 50)->default('Bale');
            $table->json('description_lines')->nullable();
            $table->string('purpose', 100)->nullable();
            $table->text('remarks')->nullable();

            $table->string('status', 30)->default('pending')->index();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();

            $table->string('signer_name', 255)->nullable();
            $table->string('signer_position', 150)->nullable();
            $table->string('signer_department', 150)->nullable();
            $table->string('signer_employee_no', 100)->nullable();

            $table->text('qr_payload')->nullable();
            $table->string('stamp_image_path', 500)->nullable();
            $table->string('stamp_sha256', 64)->nullable();
            $table->string('verification_token', 64)->nullable()->unique();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('gate_passes');
    }
};
