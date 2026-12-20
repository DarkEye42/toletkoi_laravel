<?php

namespace App\Console\Commands;

use App\Models\Listing;
use App\Models\ListingUrlAlias;
use App\Services\ListingUrlGenerator;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Backfill `listing_url_aliases` with every pre-redesign (legacy) listing URL.
 *
 * Legacy structure: /listing/{district}/{area}/{propertyType}/{propertySubtype}/{slug}
 *
 * Safe to re-run: existing aliases are skipped (never re-pointed, never
 * duplicated). Ambiguous paths (two listings share the same legacy path) are
 * reported and NOT stored.
 */
class BackfillListingUrlAliases extends Command
{
    protected $signature = 'listings:backfill-url-aliases {--dry-run : Report what would be written without changing the database}';

    protected $description = 'Backfill historical listing URL aliases from the legacy URL structure.';

    public function handle(ListingUrlGenerator $generator): int
    {
        $dryRun = (bool) $this->option('dry-run');
        $created = 0;
        $existing = 0;
        $skipped = 0;
        $ambiguous = 0;
        $unresolvable = 0;

        // Pass 1: collect every legacy path and detect paths shared by more
        // than one listing. Ambiguous paths are never stored (no winner is
        // picked; the resolver will log and return 404 for them).
        /** @var array<int, array{listing: Listing, path: string}> $candidates */
        $candidates = [];
        /** @var array<string, array<int, int>> $pathOwners */
        $pathOwners = [];

        Listing::query()
            ->withTrashed()
            ->with(['district', 'area', 'propertyType', 'propertySubtype'])
            ->orderBy('id')
            ->chunkById(200, function ($listings) use ($generator, &$candidates, &$pathOwners, &$unresolvable) {
                foreach ($listings as $listing) {
                    $legacyPath = $generator->legacyPathFor($listing);

                    if ($legacyPath === null) {
                        $unresolvable++;
                        $this->line("  ! Listing #{$listing->id} has no legacy path (missing district/area/type/subtype/slug).");

                        continue;
                    }

                    $pathOwners[$legacyPath][] = (int) $listing->id;
                    $candidates[] = ['listing' => $listing, 'path' => $legacyPath];
                }
            });

        $ambiguousPaths = array_keys(array_filter($pathOwners, fn ($ids) => count(array_unique($ids)) > 1));

        // Pass 2: store unambiguous paths (chunked, transactional, idempotent).
        foreach (array_chunk($candidates, 200) as $chunk) {
            foreach ($chunk as ['listing' => $listing, 'path' => $legacyPath]) {
                if (in_array($legacyPath, $ambiguousPaths, true)) {
                    $ambiguous++;
                    $this->warn(sprintf(
                        '  ? Ambiguous legacy path shared by listings #%s: %s',
                        implode(', #', array_unique($pathOwners[$legacyPath])),
                        $legacyPath,
                    ));

                    continue;
                }

                // Never store the listing's own current canonical path as an alias.
                if ($generator->isCanonical($listing, $legacyPath)) {
                    $skipped++;

                    continue;
                }

                if (ListingUrlAlias::query()->forPath($legacyPath)->exists()) {
                    $existing++;

                    continue;
                }

                if (! $dryRun) {
                    DB::transaction(function () use ($generator, $listing, $legacyPath) {
                        $generator->rememberAlias($listing, $legacyPath);
                    });
                }

                $created++;
            }
        }

        $this->info(sprintf(
            '%s aliases: %d created, %d already present, %d skipped (current canonical), %d ambiguous, %d unresolvable.',
            $dryRun ? '[dry-run]' : 'Backfilled',
            $created,
            $existing,
            $skipped,
            $ambiguous,
            $unresolvable,
        ));

        return self::SUCCESS;
    }
}
