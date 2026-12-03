<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('emkl', function (Blueprint $table) {
            $table->id();
            $table->string('nama')->unique();
            $table->string('status', 20)->default('aktif');
            $table->text('catatan')->nullable();
            $table->timestamps();
        });

        $now = now();
        $initialEmkl = [
            ['nama' => 'CEVA AIR & OCEAN INDONESIA', 'status' => 'aktif', 'catatan' => 'Master EMKL & Forwarding', 'created_at' => $now, 'updated_at' => $now],
            ['nama' => 'LX PANTOS INDONESIA', 'status' => 'aktif', 'catatan' => 'Master EMKL & Forwarding', 'created_at' => $now, 'updated_at' => $now],
            ['nama' => 'WAHANA INDAH GEMACA', 'status' => 'aktif', 'catatan' => 'Master EMKL & Forwarding', 'created_at' => $now, 'updated_at' => $now],
            ['nama' => 'SREE LOGISTICS', 'status' => 'aktif', 'catatan' => 'Master EMKL & Forwarding', 'created_at' => $now, 'updated_at' => $now],
        ];

        DB::table('emkl')->insertOrIgnore($initialEmkl);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('emkl');
    }
};
