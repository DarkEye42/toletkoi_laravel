<?php

namespace App\Observers;

use App\Models\Listing;
use App\Services\ListingUrlGenerator;
use App\Services\Seo\UnicodeSlugger;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Keeps a listing's descriptive slug and its historical URL aliases in sync
 * with the attributes that shape the canonical URL (title, district, area,
 * category, explicit slug edits).
 *
 * Slug policy
 * -----------
 * - New listings without a slug (or saved without one) get a Unicode slug
 *   generated from the title, with a `listing-{id}` fallback.
 * - When the title changes the slug is regenerated automatically, unless the
 *   slug was manually customised (it no longer matches the previous title's
 *   slug) — in that case the custom slug is preserved.
 * - Unrelated saves never touch the slug.
 * - Duplicate slugs are allowed; no numeric/random suffix is ever added.
 *
 * Alias policy
 * ------------
 * When the canonical URL changes (slug, district, area or category change),
 * the previous canonical path is stored in `listing_url_aliases`. Every alias
 * therefore points directly at the listing's *current* canonical URL — the
 * resolver derives the destination from the listing, so alias chains cannot
 * form.
 */
class ListingObserver
{
    public function __construct(
        protected ListingUrlGenerator $generator,
        protected UnicodeSlugger $slugger,
    ) {}

    public function creating(Listing $listing): void
    {
        $slug = trim((string) ($listing->slug ?? ''));

        if ($slug === '') {
            $listing->slug = $this->generateSlug($listing);
        }
    }

    public function created(Listing $listing): void
    {
        $this->normalizeFallbackSlug($listing);
    }

    public function updating(Listing $listing): void
    {
        $titleChanged = $listing->isDirty('title');
        $slugChanged = $listing->isDirty('slug');

        if ($slugChanged) {
            // An explicitly submitted slug: normalise it, but keep the
            // author's intent (a manual custom slug is never overwritten).
            $submitted = trim((string) $listing->slug);
            $listing->slug = $submitted === '' ? $this->generateSlug($listing) : $submitted;
        } elseif ($titleChanged) {
            // Only regenerate when the current slug is still the automatic
            // derivation of the previous title; otherwise it was customised.
            $previousTitleSlug = $this->slugForTitle($listing, (string) $listing->getOriginal('title'));
            $currentSlug = (string) ($listing->getOriginal('slug') ?? '');

            if ($currentSlug === $previousTitleSlug || $currentSlug === '') {
                $listing->slug = $this->generateSlug($listing);
            }
        }
    }

    public function updated(Listing $listing): void
    {
        $listing->unsetRelation('urlAliases');

        if ($this->canonicalUrlAffectingAttributeChanged($listing)) {
            $previousPath = $listing->previousCanonicalPath;

            if ($previousPath !== null) {
                // Drop relations cached from before the save (they still point
                // at the old district/area/category) so the generator evaluates
                // the listing's current foreign keys.
                $listing->unsetRelations();

                $this->generator->rememberAlias($listing, $previousPath);
            }
        }

        $this->normalizeFallbackSlug($listing);
    }

    /**
     * When the title (and therefore the generated slug) is still empty /
     * placeholder, re-derive it now that the model has an ID so the fallback
     * `listing-{id}` is persisted.
     */
    protected function normalizeFallbackSlug(Listing $listing): void
    {
        $slug = trim((string) ($listing->slug ?? ''));

        if ($slug === '' || $slug === 'listing') {
            $fallback = 'listing-'.$listing->getKey();

            DB::table($listing->getTable())
                ->where($listing->getKeyName(), $listing->getKey())
                ->update(['slug' => $fallback]);

            $listing->slug = $fallback;
            $listing->syncOriginalAttribute('slug');
        }
    }

    /**
     * Whether a change on this save affects the canonical URL path
     * (district, area, category or slug).
     */
    protected function canonicalUrlAffectingAttributeChanged(Listing $listing): bool
    {
        foreach (['district_id', 'area_id', 'property_type_id', 'slug'] as $attribute) {
            if ($listing->wasChanged($attribute)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Slug generated from the listing's current title.
     */
    protected function generateSlug(Listing $listing): string
    {
        $title = trim((string) ($listing->title ?? ''));
        $fallbackId = $listing->getKey() ?? $listing->getOriginal($listing->getKeyName());

        return $this->slugForTitle($listing, $title, $fallbackId !== null ? (int) $fallbackId : null);
    }

    protected function slugForTitle(Listing $listing, string $title, ?int $fallbackId = null): string
    {
        $fallbackId ??= $listing->getKey() !== null ? (int) $listing->getKey() : null;
        $fallback = $fallbackId !== null ? 'listing-'.$fallbackId : 'listing';

        if ($title === '') {
            return $fallback;
        }

        try {
            return $this->slugger->slugify($title, $fallback);
        } catch (\Throwable $e) {
            // Never let an unexpected slugging failure block a save.
            Log::warning('Listing slug generation failed; using fallback.', [
                'listing_id' => $listing->getKey(),
                'error' => $e->getMessage(),
            ]);

            return $fallback;
        }
    }
}
