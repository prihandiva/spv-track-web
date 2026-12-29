<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('gate_entries', function (Blueprint $table) {
            $table->string('original_driver_name', 150)->nullable()->after('driver_id_card');
            $table->string('original_driver_ktp', 50)->nullable()->after('original_driver_name');
            $table->timestamp('driver_banned_at')->nullable()->after('original_driver_ktp');
            $table->string('driver_ban_reason', 500)->nullable()->after('driver_banned_at');
            $table->timestamp('driver_replaced_at')->nullable()->after('driver_ban_reason');
            $table->foreignId('driver_replaced_by')->nullable()->after('driver_replaced_at')->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('gate_entries', function (Blueprint $table) {
            $table->dropConstrainedForeignId('driver_replaced_by');
            $table->dropColumn([
                'original_driver_name',
                'original_driver_ktp',
                'driver_banned_at',
                'driver_ban_reason',
                'driver_replaced_at',
            ]);
        });
    }
};
