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
        Schema::table('shipments', function (Blueprint $table) {
            $table->string('waktu', 20)->change();
        });

        Schema::table('bale_inspections', function (Blueprint $table) {
            $table->string('waktu', 20)->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::table('shipments')->where('waktu', 'pagi')->update(['waktu' => 'siang']);
        DB::table('bale_inspections')->where('waktu', 'pagi')->update(['waktu' => 'siang']);

        Schema::table('shipments', function (Blueprint $table) {
            $table->enum('waktu', ['siang', 'sore', 'malam'])->change();
        });

        Schema::table('bale_inspections', function (Blueprint $table) {
            $table->enum('waktu', ['siang', 'sore', 'malam'])->nullable()->change();
        });
    }
};
