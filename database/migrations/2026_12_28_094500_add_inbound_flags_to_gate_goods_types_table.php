<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('gate_goods_types', function (Blueprint $table) {
            $table->boolean('requires_bonded_approval')->default(false)->after('default_user_category');
            $table->boolean('requires_wb_weighing')->default(true)->after('requires_bonded_approval');
        });

        // PULP exempted from weighbridge weighing
        DB::table('gate_goods_types')
            ->where('name', 'PULP')
            ->update(['requires_wb_weighing' => false]);
    }

    public function down(): void
    {
        Schema::table('gate_goods_types', function (Blueprint $table) {
            $table->dropColumn(['requires_bonded_approval', 'requires_wb_weighing']);
        });
    }
};
