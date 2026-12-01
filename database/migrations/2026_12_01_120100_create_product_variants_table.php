<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('product_variants', function (Blueprint $table) {
            $table->id();
            $table->string('commodity', 50)->index();
            $table->string('code', 100);
            $table->string('name', 255);
            $table->string('short_spec', 100)->nullable();
            $table->string('default_unit', 50)->default('Bale');
            $table->json('attributes')->nullable();
            $table->integer('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['commodity', 'code']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_variants');
    }
};
