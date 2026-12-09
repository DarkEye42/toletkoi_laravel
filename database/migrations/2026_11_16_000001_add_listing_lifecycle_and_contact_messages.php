<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Phase 1 - Property Rental MVP.
 *
 * - Adds the publication lifecycle columns required by the 30-day listing
 *   cycle (published_at / expires_at / reminder flags / reviewer metadata).
 * - Widens listings.status with 'expired' and 'archived'.
 * - Creates listing_lifecycle_events as an append-only moderation history.
 * - Creates contact_messages so the public contact form stores real rows.
 * - Prevents duplicate contact unlock charges with a unique index.
 */
return new class extends Migration
{
    protected const STATUSES = [
        'pending', 'active', 'inactive', 'rented', 'sold', 'rejected', 'expired', 'archived',
    ];

    public function up(): void
    {
        if (! Schema::hasTable('listings')) {
            return;
        }

        Schema::table('listings', function (Blueprint $table) {
            if (! Schema::hasColumn('listings', 'published_at')) {
                $table->timestamp('published_at')->nullable()->after('rejection_reason');
            }

            if (! Schema::hasColumn('listings', 'expires_at')) {
                $table->timestamp('expires_at')->nullable()->after('published_at');
            }

            if (! Schema::hasColumn('listings', 'reviewed_at')) {
                $table->timestamp('reviewed_at')->nullable()->after('expires_at');
            }

            if (! Schema::hasColumn('listings', 'approved_by')) {
                $table->foreignId('approved_by')->nullable()->after('reviewed_at')
                    ->constrained('users')->nullOnDelete();
            }

            if (! Schema::hasColumn('listings', 'reminder_25_sent_at')) {
                $table->timestamp('reminder_25_sent_at')->nullable()->after('approved_by');
            }

            if (! Schema::hasColumn('listings', 'reminder_28_sent_at')) {
                $table->timestamp('reminder_28_sent_at')->nullable()->after('reminder_25_sent_at');
            }

            if (! Schema::hasColumn('listings', 'publication_cycle')) {
                $table->unsignedInteger('publication_cycle')->default(1)->after('reminder_28_sent_at');
            }
        });

        Schema::table('listings', function (Blueprint $table) {
            $table->index('expires_at', 'listings_expires_at_index');
            $table->index(['status', 'expires_at'], 'listings_status_expires_at_index');
        });

        $this->widenStatusEnum();
        $this->backfillPublicationDates();

        if (! Schema::hasTable('listing_lifecycle_events')) {
            Schema::create('listing_lifecycle_events', function (Blueprint $table) {
                $table->id();
                $table->foreignId('listing_id')->constrained()->cascadeOnDelete();
                $table->string('event', 50);
                $table->string('from_status', 30)->nullable();
                $table->string('to_status', 30)->nullable();
                $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
                $table->text('notes')->nullable();
                $table->json('metadata')->nullable();
                $table->timestamps();

                $table->index(['listing_id', 'created_at'], 'listing_events_listing_created_index');
                $table->index('event');
            });
        }

        if (! Schema::hasTable('contact_messages')) {
            Schema::create('contact_messages', function (Blueprint $table) {
                $table->id();
                $table->string('name');
                $table->string('email');
                $table->string('phone', 30)->nullable();
                $table->string('subject');
                $table->text('message');
                $table->string('status', 20)->default('new');
                $table->string('ip_address', 45)->nullable();
                $table->timestamps();

                $table->index('status');
                $table->index('created_at');
            });
        }

        $this->addContactUnlockUniqueIndex();
    }

    public function down(): void
    {
        if (Schema::hasTable('contact_messages')) {
            Schema::dropIfExists('contact_messages');
        }

        if (Schema::hasTable('listing_lifecycle_events')) {
            Schema::dropIfExists('listing_lifecycle_events');
        }

        if (Schema::hasTable('listings')) {
            Schema::table('listings', function (Blueprint $table) {
                $table->dropIndex('listings_expires_at_index');
                $table->dropIndex('listings_status_expires_at_index');
            });

            Schema::table('listings', function (Blueprint $table) {
                foreach ([
                    'publication_cycle', 'reminder_28_sent_at', 'reminder_25_sent_at',
                    'approved_by', 'reviewed_at', 'expires_at', 'published_at',
                ] as $column) {
                    if (Schema::hasColumn('listings', $column)) {
                        $table->dropColumn($column);
                    }
                }
            });

            if (DB::getDriverName() !== 'sqlite') {
                $list = "'pending','active','inactive','rented','sold','rejected'";
                DB::statement("ALTER TABLE listings MODIFY status ENUM({$list}) NOT NULL DEFAULT 'pending'");
            }
        }
    }

    /**
     * Widen the status enum without rebuilding the table (foreign keys from
     * listing_stats, contact_unlocks, etc. reference it).
     */
    protected function widenStatusEnum(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            $table = DB::selectOne("SELECT sql FROM sqlite_master WHERE type='table' AND name='listings'");

            if (! $table) {
                return;
            }

            $original = (string) $table->sql;

            if (str_contains($original, "'expired'")) {
                return;
            }

            $widened = preg_replace(
                "/check\s*\(\s*[`\"']?status[`\"']?\s+in\s*\([^)]*\)\s*\)/i",
                "check (status in ('pending','active','inactive','rented','sold','rejected','expired','archived'))",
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
            DB::statement('PRAGMA schema_version = '.(DB::selectOne('PRAGMA schema_version')->schema_version + 1));

            return;
        }

        $list = "'".implode("','", self::STATUSES)."'";
        DB::statement("ALTER TABLE listings MODIFY status ENUM({$list}) NOT NULL DEFAULT 'pending'");
    }

    /**
     * Give already-published rows a publication window so the 30-day cycle
     * applies to them too. Uses created_at so no listing is expired early.
     */
    protected function backfillPublicationDates(): void
    {
        $durationDays = (int) (DB::table('site_settings')
            ->where('key', 'default_listing_duration')
            ->value('value') ?: 30);

        DB::table('listings')
            ->where('status', 'active')
            ->whereNull('published_at')
            ->orderBy('id')
            ->chunkById(200, function ($rows) use ($durationDays) {
                foreach ($rows as $row) {
                    $created = $row->created_at ?: now();

                    DB::table('listings')->where('id', $row->id)->update([
                        'published_at' => $created,
                        'expires_at' => Carbon::parse($created)->addDays($durationDays),
                    ]);
                }
            });
    }

    /**
     * Add a unique (user_id, lead_id) index after removing any historical
     * duplicates, so concurrent unlock requests can never double-charge.
     */
    protected function addContactUnlockUniqueIndex(): void
    {
        if (! Schema::hasTable('contact_unlocks')) {
            return;
        }

        $duplicates = DB::table('contact_unlocks')
            ->select('user_id', 'lead_id', DB::raw('MIN(id) as keep_id'))
            ->groupBy('user_id', 'lead_id')
            ->havingRaw('COUNT(*) > 1')
            ->get();

        foreach ($duplicates as $duplicate) {
            DB::table('contact_unlocks')
                ->where('user_id', $duplicate->user_id)
                ->where('lead_id', $duplicate->lead_id)
                ->where('id', '!=', $duplicate->keep_id)
                ->delete();
        }

        try {
            Schema::table('contact_unlocks', function (Blueprint $table) {
                $table->unique(['user_id', 'lead_id'], 'contact_unlocks_user_lead_unique');
            });
        } catch (Throwable) {
            // The index already exists on databases that ran this migration
            // before the index name was fixed.
        }
    }
};
