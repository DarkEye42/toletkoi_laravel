<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Duplicate listing slugs are legitimate now: the canonical URL ends with
     * the listing primary key, so the slug is descriptive metadata rather than
     * a unique resource key. Drop only the global unique index on
     * `listings.slug` (created by create_marketplace_tables) and replace it
     * with a normal lookup index.
     */
    public function up(): void
    {
        $unique = $this->findSlugIndex(unique: true);

        if ($unique !== null && $unique !== 'listings_slug_index') {
            Schema::table('listings', function (Blueprint $table) use ($unique) {
                $table->dropUnique($unique);
            });
        }

        if ($this->findSlugIndex(unique: false) === null) {
            Schema::table('listings', function (Blueprint $table) {
                $table->index('slug', 'listings_slug_index');
            });
        }
    }

    public function down(): void
    {
        $index = $this->findSlugIndex(unique: false);

        if ($index !== null) {
            Schema::table('listings', function (Blueprint $table) use ($index) {
                $table->dropIndex($index);
            });
        }

        // Re-creating the unique index fails if duplicate slugs were stored in
        // the meantime; roll back is therefore intentionally strict and leaves
        // duplicate rows to be resolved manually before re-running.
        $unique = $this->findSlugIndex(unique: true);

        if ($unique === null) {
            Schema::table('listings', function (Blueprint $table) {
                $table->unique('slug', 'listings_slug_unique');
            });
        }
    }

    /**
     * Find a single-column index on `listings.slug` with the requested
     * uniqueness. Returns the index name or null.
     */
    private function findSlugIndex(bool $unique): ?string
    {
        $connection = Schema::getConnection();
        $prefix = $connection->getTablePrefix();
        $table = $prefix.'listings';

        if ($connection->getDriverName() === 'sqlite') {
            $rows = $connection->select('PRAGMA index_list("'.$table.'")');
            foreach ($rows as $row) {
                if ((int) $row->unique !== ($unique ? 1 : 0)) {
                    continue;
                }
                $columns = $connection->select('PRAGMA index_info("'.$row->name.'")');
                if (count($columns) === 1 && ($columns[0]->name ?? null) === 'slug') {
                    return $row->name;
                }
            }

            return null;
        }

        // MySQL / MariaDB: inspect the listing's indexes directly so the exact
        // index name is discovered rather than assumed.
        $database = $connection->getDatabaseName();
        $rows = $connection->select(
            'SELECT INDEX_NAME AS name, NON_UNIQUE AS non_unique
               FROM information_schema.STATISTICS
              WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ? AND COLUMN_NAME = ?
              GROUP BY INDEX_NAME, NON_UNIQUE
             HAVING COUNT(*) = 1',
            [$database, 'listings', 'slug']
        );

        foreach ($rows as $row) {
            $isUnique = (int) $row->non_unique === 0;
            if ($isUnique === $unique) {
                return $row->name;
            }
        }

        return null;
    }
};
