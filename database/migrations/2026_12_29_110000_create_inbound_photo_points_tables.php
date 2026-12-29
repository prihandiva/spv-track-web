<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inbound_photo_points', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('urutan')->default(1);
            $table->string('nama_titik', 150);
            $table->string('deskripsi', 255)->nullable();
            $table->string('goods_type', 150)->nullable()->index();
            $table->boolean('wajib')->default(true);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('inbound_entry_photos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('inbound_entry_id')->constrained('inbound_entries')->cascadeOnDelete();
            $table->foreignId('inbound_photo_point_id')->nullable()->constrained('inbound_photo_points')->nullOnDelete();
            $table->string('point_name', 150);
            $table->string('photo_path');
            $table->timestamp('captured_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inbound_entry_photos');
        Schema::dropIfExists('inbound_photo_points');
    }
};
