<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private array $softDeleteTables = [
        'users',
        'karyawans',
        'external_warehouses',
        'product_variants',
        'emkl',
        'sop_photo_points',
        'shipments',
    ];

    /**
     * Run the migrations.
     */
    public function up(): void
    {
        foreach ($this->softDeleteTables as $tableName) {
            if (Schema::hasTable($tableName) && ! Schema::hasColumn($tableName, 'deleted_at')) {
                Schema::table($tableName, function (Blueprint $table) {
                    $table->softDeletes();
                });
            }
        }

        // Convert rigid full-table unique constraints on soft-deletable master tables
        // into partial unique indexes (WHERE deleted_at IS NULL) so archived rows never block re-creation.
        $this->replaceUniqueWithPartial('users', 'users_email_unique', 'users_email_active_unique', ['email']);
        $this->replaceUniqueWithPartial('users', 'users_username_unique', 'users_username_active_unique', ['username']);
        $this->replaceUniqueWithPartial('external_warehouses', 'external_warehouses_nama_unique', 'external_warehouses_nama_active_unique', ['nama']);
        $this->replaceUniqueWithPartial('emkl', 'emkl_nama_unique', 'emkl_nama_active_unique', ['nama']);
        $this->replaceUniqueWithPartial('product_variants', 'product_variants_commodity_code_unique', 'product_variants_commodity_code_active_unique', ['commodity', 'code']);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $this->restoreFullUnique('product_variants', 'product_variants_commodity_code_active_unique', ['commodity', 'code']);
        $this->restoreFullUnique('emkl', 'emkl_nama_active_unique', ['nama']);
        $this->restoreFullUnique('external_warehouses', 'external_warehouses_nama_active_unique', ['nama']);
        $this->restoreFullUnique('users', 'users_username_active_unique', ['username']);
        $this->restoreFullUnique('users', 'users_email_active_unique', ['email']);

        foreach (array_reverse($this->softDeleteTables) as $tableName) {
            if (Schema::hasTable($tableName) && Schema::hasColumn($tableName, 'deleted_at')) {
                Schema::table($tableName, function (Blueprint $table) {
                    $table->dropSoftDeletes();
                });
            }
        }
    }

    private function replaceUniqueWithPartial(string $table, string $oldIndexName, string $newIndexName, array $columns): void
    {
        if (! Schema::hasTable($table)) {
            return;
        }

        $indexes = collect(Schema::getIndexes($table))->keyBy('name');

        if ($indexes->has($oldIndexName)) {
            Schema::table($table, function (Blueprint $bp) use ($oldIndexName) {
                $bp->dropUnique($oldIndexName);
            });
        }

        if (! $indexes->has($newIndexName)) {
            $colsSql = implode(', ', $columns);
            DB::statement("CREATE UNIQUE INDEX {$newIndexName} ON {$table} ({$colsSql}) WHERE deleted_at IS NULL");
        }
    }

    private function restoreFullUnique(string $table, string $partialIndexName, array $columns): void
    {
        if (! Schema::hasTable($table)) {
            return;
        }

        $indexes = collect(Schema::getIndexes($table))->keyBy('name');
        if ($indexes->has($partialIndexName)) {
            DB::statement("DROP INDEX IF EXISTS {$partialIndexName}");
        }

        Schema::table($table, function (Blueprint $bp) use ($columns) {
            $bp->unique($columns);
        });
    }
};
