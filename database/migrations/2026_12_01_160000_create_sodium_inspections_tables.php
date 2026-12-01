<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sodium_container_inspections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shipment_id')->constrained('shipments')->onDelete('cascade')->unique();

            // Header Container Check List (Sodium)
            $table->string('truck_id', 100)->nullable();
            $table->string('transporter', 255)->nullable();
            $table->string('customer', 255)->nullable();
            $table->string('container_no', 100)->nullable();
            $table->date('loading_date')->nullable();
            $table->string('packing_list_no', 100)->nullable();
            $table->date('production_date')->nullable();
            $table->integer('quantity_bags')->nullable();

            // External of the container (6 titik)
            $table->boolean('ext_clean')->default(true);
            $table->boolean('ext_doors_operational')->default(true);
            $table->boolean('ext_doors_accessories')->default(true);
            $table->boolean('ext_ventilator')->default(true);
            $table->boolean('ext_no_old_label')->default(true);
            $table->boolean('ext_no_damage_corrosion')->default(true);

            // Internal of the container (2 titik)
            $table->boolean('int_clean_no_odor')->default(true);
            $table->boolean('int_no_damage_rust')->default(true);

            // Sodium Loading Check List
            $table->boolean('taking_pictures')->default(true);
            $table->boolean('weighing_truck')->default(true);
            $table->integer('packaging_kg')->nullable(); // 25, 50, 1000, 2000

            // Pemeriksa & Loading Box
            $table->string('transporter_checker', 150)->nullable();
            $table->string('driver_name', 150)->nullable();
            $table->string('supervisor_name', 150)->nullable();
            $table->string('loading_checker_name', 150)->nullable();
            $table->string('loading_start_time', 10)->nullable();
            $table->string('loading_finish_time', 10)->nullable();
            $table->string('kesimpulan', 50)->default('layak');
            $table->text('catatan')->nullable();
            $table->timestamps();
        });

        Schema::create('sodium_picking_inspections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shipment_id')->constrained('shipments')->onDelete('cascade')->unique();

            // Header Sodium Picking & Loading Check List
            $table->string('no_polisi', 100)->nullable();
            $table->string('angkutan', 255)->nullable();
            $table->string('pelanggan', 255)->nullable();
            $table->date('tanggal_muat')->nullable();
            $table->string('surat_jalan', 100)->nullable();

            // Diisi oleh Data Entry
            $table->string('jenis_truck', 50)->nullable(); // ENGKEL, TRONTON, GANDENGAN, BUILT UP, CONTAINER, BOX
            $table->integer('jumlah_bags')->nullable();
            $table->decimal('jumlah_ton', 10, 3)->nullable();
            $table->string('grade', 20)->nullable(); // A, B
            $table->integer('packaging_kg')->nullable(); // 25, 50, 1000, 2000
            $table->date('tanggal_produksi')->nullable();

            // Diisi oleh Operator / Checker
            $table->string('kondisi_truck', 30)->default('BAIK'); // BAIK, SEDANG, BURUK
            $table->string('timbang_kosong', 30)->default('SUDAH'); // SUDAH, BELUM
            $table->string('cuaca_saat_muat', 50)->default('KERING'); // HUJAN LEBAT, HUJAN GERIMIS, KERING
            $table->integer('operator_jumlah_bags')->nullable();
            $table->decimal('operator_jumlah_ton', 10, 3)->nullable();
            $table->integer('operator_packaging_kg')->nullable();
            $table->string('kerapihan_tutup_terpal', 30)->default('BAIK'); // BAIK, SEDANG, BURUK
            $table->string('timbang_isi', 30)->default('SUDAH'); // SUDAH, BELUM
            $table->text('lain_lain')->nullable();

            // Diperiksa oleh & Loading Box
            $table->string('sopir_nama', 150)->nullable();
            $table->string('operator_forklift_nama', 150)->nullable();
            $table->string('foreman_nama', 150)->nullable();
            $table->date('loading_date')->nullable();
            $table->string('loading_start_time', 10)->nullable();
            $table->string('loading_finish_time', 10)->nullable();
            $table->string('loading_checker_name', 150)->nullable();
            $table->string('kesimpulan', 50)->default('layak');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sodium_picking_inspections');
        Schema::dropIfExists('sodium_container_inspections');
    }
};
