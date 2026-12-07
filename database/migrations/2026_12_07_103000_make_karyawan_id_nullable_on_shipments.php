<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $driver = DB::getDriverName();
        if ($driver === 'pgsql') {
            DB::statement('ALTER TABLE shipments ALTER COLUMN karyawan_id DROP NOT NULL');
        } else {
            Schema::table('shipments', function (Blueprint $table) {
                $table->unsignedBigInteger('karyawan_id')->nullable()->change();
            });
        }
    }

    public function down(): void
    {
        // Biarkan nullable agar draft parsial tidak error saat rollback
    }
};
