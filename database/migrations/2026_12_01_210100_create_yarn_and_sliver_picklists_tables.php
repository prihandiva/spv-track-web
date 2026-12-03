<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('yarn_picklists', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shipment_id')->constrained('shipments')->onDelete('cascade')->unique();
            $table->string('customer_name', 255)->nullable();
            $table->date('date_loading')->nullable();
            $table->string('plat_nomor', 100)->nullable();
            $table->string('driver_name', 150)->nullable();

            $table->integer('total_pallet')->default(0);
            $table->integer('total_karung')->default(0);
            $table->integer('total_cones')->default(0);
            $table->decimal('total_gross', 12, 3)->default(0);
            $table->decimal('total_tare', 12, 3)->default(0);
            $table->decimal('total_nett', 12, 3)->default(0);

            $table->string('data_entry_check_by', 150)->nullable();
            $table->string('loading_supervisi_by', 150)->nullable();
            $table->string('loading_operator_by', 150)->nullable();
            $table->date('loading_date')->nullable();
            $table->string('loading_start_time', 10)->nullable();
            $table->string('loading_finish_time', 10)->nullable();
            $table->string('kesimpulan', 50)->default('layak');
            $table->text('catatan')->nullable();
            $table->timestamps();
        });

        Schema::create('yarn_picklist_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('yarn_picklist_id')->constrained('yarn_picklists')->onDelete('cascade');
            $table->string('yarn_type', 100);
            $table->integer('pallet')->default(0);
            $table->integer('karung')->default(0);
            $table->integer('cones')->default(0);
            $table->decimal('gross', 12, 3)->nullable();
            $table->decimal('tare', 12, 3)->nullable();
            $table->decimal('nett', 12, 3)->nullable();
            $table->string('ket', 255)->nullable();
            $table->integer('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('sliver_picklists', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shipment_id')->constrained('shipments')->onDelete('cascade')->unique();
            $table->string('customer_name', 255)->nullable();
            $table->date('date_loading')->nullable();
            $table->string('plat_nomor', 100)->nullable();
            $table->string('driver_name', 150)->nullable();

            $table->string('sliver_type', 150)->nullable();
            $table->integer('total_bags')->default(0);
            $table->decimal('total_kgs', 12, 3)->default(0);
            $table->string('remark', 500)->nullable();

            $table->string('data_entry_check_by', 150)->nullable();
            $table->string('loading_supervisi_by', 150)->nullable();
            $table->string('loading_operator_by', 150)->nullable();
            $table->date('loading_date')->nullable();
            $table->string('loading_start_time', 10)->nullable();
            $table->string('loading_finish_time', 10)->nullable();
            $table->string('kesimpulan', 50)->default('layak');
            $table->text('catatan')->nullable();
            $table->timestamps();
        });

        Schema::create('sliver_picklist_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sliver_picklist_id')->constrained('sliver_picklists')->onDelete('cascade');
            $table->string('bag_no', 100);
            $table->decimal('weight_kgs', 10, 2);
            $table->date('production_date')->nullable();
            $table->integer('sort_order')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sliver_picklist_items');
        Schema::dropIfExists('sliver_picklists');
        Schema::dropIfExists('yarn_picklist_items');
        Schema::dropIfExists('yarn_picklists');
    }
};
