<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('auth_activity_logs')) {
            Schema::create('auth_activity_logs', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('username', 100)->nullable()->index();
                $table->string('user_name', 150)->nullable();
                $table->string('user_role', 50)->nullable()->index();
                $table->string('event', 20)->index(); // login, logout, login_failed
                $table->string('channel', 20)->default('web');
                $table->string('ip_address', 45)->nullable();
                $table->text('user_agent')->nullable();
                $table->string('device_type', 30)->nullable()->index(); // Desktop, Mobile, Tablet, Other
                $table->string('browser', 60)->nullable();
                $table->string('platform', 60)->nullable();
                $table->string('device_label', 150)->nullable();
                $table->string('session_id', 120)->nullable();
                $table->timestamp('occurred_at')->index();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('auth_activity_logs');
    }
};
