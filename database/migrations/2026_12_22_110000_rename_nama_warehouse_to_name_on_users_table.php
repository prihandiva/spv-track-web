<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('users') && Schema::hasColumn('users', 'nama_warehouse') && ! Schema::hasColumn('users', 'name')) {
            Schema::table('users', function (Blueprint $table) {
                $table->renameColumn('nama_warehouse', 'name');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('users') && Schema::hasColumn('users', 'name') && ! Schema::hasColumn('users', 'nama_warehouse')) {
            Schema::table('users', function (Blueprint $table) {
                $table->renameColumn('name', 'nama_warehouse');
            });
        }
    }
};
