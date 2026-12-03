<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('truck_checklists', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shipment_id')->constrained('shipments')->onDelete('cascade')->unique();

            // Header Info
            $table->string('no_polisi', 100)->nullable();
            $table->string('angkutan', 255)->nullable();
            $table->string('pelanggan', 255)->nullable();
            $table->date('tanggal_muat')->nullable();
            $table->string('surat_jalan', 100)->nullable();

            // Kondisi Sebelum Muat
            $table->string('jenis_truck', 50)->default('TRONTON'); // ENGKEL, TRONTON, GANDENG, BUILT UP
            $table->string('jenis_bak', 30)->default('BESI'); // KAYU, BESI
            $table->string('kondisi_bak', 30)->default('BAIK');
            $table->string('kondisi_bak_catatan', 255)->nullable();
            $table->string('kebersihan_bak', 30)->default('BAIK');
            $table->string('kebersihan_bak_catatan', 255)->nullable();
            $table->string('tingkat_kekeringan_bak', 30)->default('BAIK');
            $table->string('tingkat_kekeringan_bak_catatan', 255)->nullable();
            $table->string('alas_terpal', 20)->default('PAKAI'); // PAKAI, TIDAK
            $table->string('kondisi_terpal', 30)->default('BAIK');
            $table->string('kondisi_terpal_catatan', 255)->nullable();
            $table->string('timbang_kosong', 20)->default('SUDAH'); // SUDAH, BELUM
            $table->string('sebelum_muat_lain_lain', 500)->nullable();

            // Kondisi Sesudah Muat
            $table->string('quality_denier', 30)->nullable();
            $table->string('quality_mm', 30)->nullable();
            $table->string('quality_type', 30)->default('RND'); // HITEN, RND, RTS
            $table->integer('jumlah_bales')->nullable();
            $table->string('kesobekan', 20)->default('TIDAK ADA'); // ADA, TIDAK ADA
            $table->integer('kesobekan_jumlah_bale')->nullable();
            $table->string('kerapihan_tutup_terpal', 30)->default('BAIK');
            $table->string('kerapihan_tutup_terpal_catatan', 255)->nullable();
            $table->string('timbang_isi', 20)->default('SUDAH'); // SUDAH, BELUM
            $table->string('cuaca_saat_muat', 50)->default('KERING'); // HUJAN LEBAT, HUJAN GERIMIS, KERING
            $table->string('sesudah_muat_lain_lain', 500)->nullable();

            // Pemeriksa & Loading Box
            $table->string('sopir_nama', 150)->nullable();
            $table->string('supervisor_nama', 150)->nullable();
            $table->string('loading_checker_nama', 150)->nullable();
            $table->string('forklift_operator_nama', 150)->nullable();
            $table->date('loading_date')->nullable();
            $table->string('loading_start_time', 10)->nullable();
            $table->string('loading_finish_time', 10)->nullable();
            $table->string('kesimpulan', 50)->default('layak');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('truck_checklists');
    }
};
