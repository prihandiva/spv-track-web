<?php

use App\Models\SystemSetting;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('system_settings')) {
            return;
        }

        $current = SystemSetting::get('product_types', []);
        if (is_string($current)) {
            $current = json_decode($current, true) ?: [];
        }

        $desired = ['Fiber', 'Sodium', 'Sliver', 'Yarn'];
        $merged = [];
        $seen = [];

        foreach (array_merge($desired, is_array($current) ? $current : []) as $item) {
            $trimmed = trim((string) $item);
            $lower = strtolower($trimmed);
            if ($trimmed !== '' && ! in_array($lower, $seen, true)) {
                $seen[] = $lower;
                $merged[] = $trimmed;
            }
        }

        SystemSetting::set('product_types', $merged);
    }

    public function down(): void
    {
        // Keep product_types intact on rollback to avoid losing user-configured commodities.
    }
};
