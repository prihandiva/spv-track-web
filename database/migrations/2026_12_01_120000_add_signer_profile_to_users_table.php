<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (! Schema::hasColumn('users', 'posisi')) {
                $table->string('posisi', 150)->nullable()->after('role');
            }
            if (! Schema::hasColumn('users', 'departemen')) {
                $table->string('departemen', 150)->nullable()->after('posisi');
            }
            if (! Schema::hasColumn('users', 'nomor_karyawan')) {
                $table->string('nomor_karyawan', 100)->nullable()->after('departemen');
            }
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $cols = array_filter(
                ['posisi', 'departemen', 'nomor_karyawan'],
                fn (string $col) => Schema::hasColumn('users', $col)
            );
            if (! empty($cols)) {
                $table->dropColumn($cols);
            }
        });
    }
};
