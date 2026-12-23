<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('logistics_scope', 20)->nullable()->after('role')->index();
        });

        // Existing operator, admin, and manager accounts belong to outbound by default
        DB::table('users')
            ->whereIn('role', ['operator', 'admin', 'manager'])
            ->whereNull('logistics_scope')
            ->update(['logistics_scope' => 'outbound']);
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex(['logistics_scope']);
            $table->dropColumn('logistics_scope');
        });
    }
};
