<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('shipments', function (Blueprint $table) {
            if (! Schema::hasColumn('shipments', 'product_variant_id')) {
                $table->foreignId('product_variant_id')
                    ->nullable()
                    ->after('jenis_produk')
                    ->constrained('product_variants')
                    ->nullOnDelete();
            }
            if (! Schema::hasColumn('shipments', 'product_variant_code')) {
                $table->string('product_variant_code', 100)->nullable()->after('product_variant_id');
            }
            if (! Schema::hasColumn('shipments', 'product_variant_name')) {
                $table->string('product_variant_name', 255)->nullable()->after('product_variant_code');
            }
            if (! Schema::hasColumn('shipments', 'product_variant_spec')) {
                $table->string('product_variant_spec', 100)->nullable()->after('product_variant_name');
            }
        });
    }

    public function down(): void
    {
        Schema::table('shipments', function (Blueprint $table) {
            if (Schema::hasColumn('shipments', 'product_variant_id')) {
                $table->dropConstrainedForeignId('product_variant_id');
            }
            $cols = array_filter(
                ['product_variant_code', 'product_variant_name', 'product_variant_spec'],
                fn (string $col) => Schema::hasColumn('shipments', $col)
            );
            if (! empty($cols)) {
                $table->dropColumn($cols);
            }
        });
    }
};
