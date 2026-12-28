<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('shipments', function (Blueprint $table) {
            $table->foreignId('gate_entry_id')
                ->nullable()
                ->after('company_profile_id')
                ->constrained('gate_entries')
                ->nullOnDelete();
            $table->text('additional_shipment_nos')
                ->nullable()
                ->after('shipment_no');
        });
    }

    public function down(): void
    {
        Schema::table('shipments', function (Blueprint $table) {
            $table->dropConstrainedForeignId('gate_entry_id');
            $table->dropColumn('additional_shipment_nos');
        });
    }
};
