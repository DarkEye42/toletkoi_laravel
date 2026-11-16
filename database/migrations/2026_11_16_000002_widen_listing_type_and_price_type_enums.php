<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Phase 1 - Align stored enum values with the rental UI.
 *
 * - listing_type gains 'sublet' and 'shared' (both rental products).
 * - price_type gains 'yearly' and 'one_time' so sale/long-term listings can be
 *   represented without silently truncating or failing the insert.
 */
return new class extends Migration
{
    protected const LISTING_TYPES = ['rent', 'sale', 'sublet', 'shared'];

    protected const PRICE_TYPES = ['monthly', 'weekly', 'daily', 'yearly', 'one_time', 'negotiable'];

    public function up(): void
    {
        if (!Schema::hasTable('listings')) {
            return;
        }

        if (DB::getDriverName() === 'sqlite') {
            $this->widenSqliteCheck('listing_type', self::LISTING_TYPES);
            $this->widenSqliteCheck('price_type', self::PRICE_TYPES);

            return;
        }

        if (DB::getDriverName() === 'mysql' || DB::getDriverName() === 'mariadb') {
            $listingTypes = "'" . implode("','", self::LISTING_TYPES) . "'";
            $priceTypes = "'" . implode("','", self::PRICE_TYPES) . "'";

            DB::statement("ALTER TABLE listings MODIFY listing_type ENUM({$listingTypes}) NOT NULL DEFAULT 'rent'");
            DB::statement("ALTER TABLE listings MODIFY price_type ENUM({$priceTypes}) NOT NULL DEFAULT 'monthly'");
        }
    }

    public function down(): void
    {
        // Widening an enum is intentionally not reversed: reverting could
        // truncate rows that already use sublet/shared/yearly/one_time.
    }

    /**
     * Laravel's SQLite enum is a varchar with a check constraint. Patch the
     * table definition in place so existing rows/foreign keys are preserved.
     *
     * @param  array<int, string>  $allowed
     */
    protected function widenSqliteCheck(string $column, array $allowed): void
    {
        $table = DB::selectOne("SELECT sql FROM sqlite_master WHERE type='table' AND name='listings'");

        if (!$table) {
            return;
        }

        $original = (string) $table->sql;
        $list = "'" . implode("','", $allowed) . "'";

        if (str_contains($original, $list)) {
            return;
        }

        $widened = preg_replace(
            "/check\s*\(\s*[`\"']?" . preg_quote($column, '/') . "[`\"']?\s+in\s*\([^)]*\)\s*\)/i",
            "check ({$column} in ({$list}))",
            $original,
            1
        );

        if ($widened === null || $widened === $original) {
            return;
        }

        DB::statement('PRAGMA writable_schema = ON');
        DB::statement(
            "UPDATE sqlite_master SET sql = ? WHERE type = 'table' AND name = 'listings'",
            [$widened]
        );
        DB::statement('PRAGMA writable_schema = OFF');
        DB::statement('PRAGMA schema_version = ' . (DB::selectOne('PRAGMA schema_version')->schema_version + 1));
    }
};
