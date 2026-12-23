<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('gate_user_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name', 50)->unique();
            $table->string('flow_direction', 20)->default('other'); // outbound, inbound, other
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('gate_drivers', function (Blueprint $table) {
            $table->id();
            $table->string('driver_name', 150);
            $table->string('driver_ktp', 50)->nullable()->index();
            $table->string('driver_id_card', 30)->nullable();
            $table->string('phone', 30)->nullable();
            $table->string('normalized_key', 210)->unique();
            $table->timestamps();
        });

        Schema::create('gate_vehicles', function (Blueprint $table) {
            $table->id();
            $table->string('plate_number', 30)->unique();
            $table->string('default_transporter', 150)->nullable();
            $table->string('default_goods_type', 150)->nullable();
            $table->timestamps();
        });

        Schema::create('gate_transporters', function (Blueprint $table) {
            $table->id();
            $table->string('name', 150)->unique();
            $table->timestamps();
        });

        Schema::create('gate_parties', function (Blueprint $table) {
            $table->id();
            $table->string('name', 150)->unique();
            $table->timestamps();
        });

        Schema::create('gate_goods_types', function (Blueprint $table) {
            $table->id();
            $table->string('name', 150)->unique();
            $table->string('default_user_category', 50)->nullable();
            $table->timestamps();
        });

        Schema::create('gate_entries', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('no_antri_timbang')->nullable();

            // Masuk & Keluar
            $table->dateTime('checked_in_at')->nullable()->index();
            $table->foreignId('checked_in_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('checked_in_security_name', 100)->nullable();

            $table->dateTime('checked_out_at')->nullable()->index();
            $table->foreignId('checked_out_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('checked_out_security_name', 100)->nullable();

            // Data Driver & Co-Driver (sesuai kolom Excel)
            $table->string('driver_name', 150);
            $table->string('driver_ktp', 50)->nullable()->index();
            $table->string('driver_id_card', 30)->nullable();
            $table->string('co_driver_name', 150)->nullable();
            $table->string('co_driver_ktp', 50)->nullable();
            $table->string('co_driver_id_card', 30)->nullable();
            $table->string('phone', 30)->nullable();

            // Data Kendaraan (sesuai kolom Excel)
            $table->string('document_no', 100)->nullable()->index();
            $table->string('shipment_group', 100)->nullable()->index();
            $table->string('plate_number', 30)->index();
            $table->string('user_category', 50)->index();
            $table->string('goods_type', 150);
            $table->string('transporter_name', 150)->nullable();
            $table->string('supplier_customer', 150)->nullable();
            $table->string('purpose', 20)->index();
            $table->string('shift', 10);
            $table->text('notes')->nullable();

            // Status Gerbang & Bukti Timbang WB
            $table->string('status', 20)->default('checked_in')->index();
            $table->string('wb_ticket_photo_path', 255)->nullable();

            // Milestone KPI Timestamps
            $table->dateTime('staging_started_at')->nullable();
            $table->dateTime('loading_started_at')->nullable();
            $table->dateTime('process_finished_at')->nullable();
            $table->dateTime('ready_out_at')->nullable();

            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('banned_entries', function (Blueprint $table) {
            $table->id();
            $table->string('driver_name', 150);
            $table->string('driver_ktp', 50)->nullable()->index();
            $table->string('plate_number', 30)->nullable()->index();
            $table->string('transporter_name', 150)->nullable();
            $table->text('reason');
            $table->boolean('is_active')->default(true)->index();
            $table->dateTime('banned_at')->nullable();
            $table->foreignId('banned_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('banned_entries');
        Schema::dropIfExists('gate_entries');
        Schema::dropIfExists('gate_goods_types');
        Schema::dropIfExists('gate_parties');
        Schema::dropIfExists('gate_transporters');
        Schema::dropIfExists('gate_vehicles');
        Schema::dropIfExists('gate_drivers');
        Schema::dropIfExists('gate_user_categories');
    }
};
