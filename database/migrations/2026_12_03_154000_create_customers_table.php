<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('customers', function (Blueprint $table) {
            $table->id();
            $table->string('customer_no', 50)->nullable()->index();
            $table->string('sales_organization', 20)->nullable()->index();
            $table->string('description', 100)->nullable()->index();
            $table->string('name', 255)->index();
            $table->string('name_2', 255)->nullable();
            $table->string('street', 255)->nullable();
            $table->string('street_2', 255)->nullable();
            $table->string('street_3', 255)->nullable();
            $table->string('street_4', 255)->nullable();
            $table->string('street_5', 255)->nullable();
            $table->string('incoterms_part_2', 150)->nullable();
            $table->string('shipping_conditions', 50)->nullable();
            $table->string('status', 20)->default('aktif')->index();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('customers');
    }
};
