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
            DB::statement('ALTER TABLE users DROP CONSTRAINT IF EXISTS users_role_check');
            DB::statement("ALTER TABLE users ALTER COLUMN role TYPE VARCHAR(50), ALTER COLUMN role SET DEFAULT 'operator'");
        } else {
            Schema::table('users', function (Blueprint $table) {
                $table->string('role', 50)->default('operator')->change();
            });
        }
    }

    public function down(): void
    {
        // Tidak mengembalikan ke enum lama agar data role baru tetap aman
    }
};
