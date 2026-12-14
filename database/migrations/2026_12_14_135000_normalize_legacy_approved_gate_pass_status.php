<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Normalisasi nilai status legacy 'approved' -> 'authorized'
        // agar seluruh baris gate_passes memakai konstanta resmi GatePass::STATUS_*.
        DB::table('gate_passes')
            ->where('status', 'approved')
            ->update(['status' => 'authorized']);
    }

    public function down(): void
    {
        // Tidak mengembalikan ke nilai legacy 'approved' agar data tetap konsisten.
    }
};
