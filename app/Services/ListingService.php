<?php

namespace App\Services;

use App\Models\Listing;
use App\Models\ListingFeature;
use App\Models\PropertyImage;
use App\Models\User;
use App\Notifications\ListingSubmittedNotification;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use App\Services\Seo\UnicodeSlugger;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class ListingService
{
    public function __construct(
        protected ImageService $imageService,
        protected ListingLifecycleService $lifecycleService,
        protected PlanEntitlementService $plans,
    ) {}

    /**
     * Maximum gallery images per listing, configurable by admins.
     */
    public function maxImages(): int
    {
        return max(1, (int) setting('max_images_per_listing', 6));
    }

    public function maxImagesFor(User $user): int
    {
        return $this->plans->maxImagesFor($user);
    }

    /**
     * Boolean feature flags stored on the listing_features table.
     */
    protected const FEATURE_KEYS = [
        'has_parking', 'has_lift', 'has_generator', 'has_gas',
        'electricity_included', 'water_included', 'has_security',
        'has_cctv', 'has_wifi', 'is_furnished', 'has_ac',
        'has_washing_machine', 'shared_kitchen', 'attached_bathroom',
    ];

    /**
     * Create a new listing with features and images.
     */
    public function createListing(User $user, array $data): Listing
    {
        $this->plans->assertCanCreateListing($user);

        $approvalRequired = $this->lifecycleService->approvalRequired();

        $listing = DB::transaction(function () use ($user, $data, $approvalRequired) {
            $listing = Listing::create($this->buildAttributes($data, $user, true));

            $this->createFeatureRecord($listing, $data);

            if (! empty($data['images']) && is_array($data['images'])) {
                $this->uploadImages($listing, $data['images']);
            }

            if ($approvalRequired) {
                $this->lifecycleService->recordEvent(
                    $listing,
                    ListingLifecycleService::EVENT_REVIEW_REQUESTED,
                    $user,
                    null,
                    'pending'
                );
            } else {
                $this->lifecycleService->publishAutomatically($listing);
            }

            return $listing;
        });

        if ($approvalRequired) {
            try {
                $user->notify(new ListingSubmittedNotification($listing));
            } catch (\Throwable $e) {
                Log::warning('Listing submitted notification failed.', [
                    'listing_id' => $listing->id,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        return $listing;
    }

    /**
     * Update a listing with features and images.
     */
    public function updateListing(Listing $listing, array $data): Listing
    {
        return DB::transaction(function () use ($listing, $data) {
            $listing->update($this->buildAttributes($data, null, false));

            $this->updateFeatureRecord($listing, $data);

            if (! empty($data['images']) && is_array($data['images'])) {
                $this->uploadImages($listing, $data['images']);
            }

            return $listing;
        });
    }

    /**
     * Build the shared listing attribute array used by create and update.
     *
     * When $isCreate is true the contact fields fall back to the owner's
     * name/email and a unique slug plus pending status are generated.
     */
    protected function buildAttributes(array $data, ?User $user, bool $isCreate): array
    {
        $attributes = [
            'property_type_id' => $data['property_type_id'],
            'property_subtype_id' => $data['subtype_id'] ?? null,
            'division_id' => $data['division_id'],
            'district_id' => $data['district_id'],
            'area_id' => $data['area_id'] ?? null,
            'title' => $data['title'],
            'title_bn' => $data['title_bn'] ?? null,
            'description' => $data['description'],
            'description_bn' => $data['description_bn'] ?? null,
            'listing_type' => $data['listing_type'] ?? 'rent',
            'price' => $data['price'],
            'price_type' => $data['price_type'] ?? 'monthly',
            'bedrooms' => $data['bedrooms'] ?? 0,
            'bathrooms' => $data['bathrooms'] ?? 0,
            'balconies' => $data['balconies'] ?? 0,
            'floor_level' => $data['floor_level'] ?? null,
            'total_floors' => $data['total_floors'] ?? null,
            'area_sqft' => $data['area_sqft'] ?? null,
            'furnishing_status' => $data['furnishing_status'] ?? 'unfurnished',
            'address' => $data['address'],
            'address_bn' => $data['address_bn'] ?? null,
            'lat' => $data['lat'] ?? null,
            'lng' => $data['lng'] ?? null,
            'contact_name' => $data['contact_name'] ?? ($user?->name),
            'contact_phone' => $data['contact_phone'] ?? null,
            'contact_email' => $data['contact_email'] ?? ($user?->email),
            'available_from' => $data['available_from'] ?? null,
            'is_immediately_available' => $data['is_immediately_available'] ?? true,
        ];

        if ($isCreate && $user) {
            $attributes['user_id'] = $user->id;
            // Slug is generated by the ListingObserver (Unicode-aware, duplicates
            // allowed). A caller may still supply an explicit custom slug.
            if (! empty($data['slug'])) {
                $attributes['slug'] = $data['slug'];
            }
            $attributes['status'] = 'pending';
        }

        return $attributes;
    }

    /**
     * Delete a listing and its associated files.
     */
    public function deleteListing(Listing $listing): bool
    {
        // Collect both the full-size image and its thumbnail so no orphaned
        // files are left behind on the public disk.
        $paths = $listing->images
            ->flatMap(fn ($image) => array_filter([$image->path, $image->thumbnail_path]))
            ->values()
            ->all();

        DB::transaction(function () use ($listing) {
            $from = $listing->status;

            $listing->update(['status' => 'archived']);
            $listing->images()->delete();
            $listing->features()->delete();
            $listing->stats()->delete();
            $listing->views()->delete();

            // Soft delete keeps leads, rental agreements and financial history
            // intact while removing the listing from every public surface.
            $listing->delete();

            $this->lifecycleService->recordEvent(
                $listing,
                ListingLifecycleService::EVENT_ARCHIVED,
                null,
                $from,
                'archived',
                ['reason' => 'deleted']
            );
        });

        // Only remove the files once the database rows are committed, so a
        // rolled-back transaction never leaves orphaned rows pointing at
        // deleted files.
        $this->deleteStoredFiles($paths);

        return true;
    }

    /**
     * Delete stored files, logging (but not throwing on) failures so the
     * caller can retry the cleanup later.
     */
    protected function deleteStoredFiles(array $paths): void
    {
        foreach ($paths as $path) {
            try {
                if (! Storage::disk('public')->exists($path)) {
                    continue;
                }

                if (! Storage::disk('public')->delete($path)) {
                    Log::warning('Failed to delete listing image file.', ['path' => $path]);
                }
            } catch (\Throwable $e) {
                Log::warning('Error deleting listing image file.', [
                    'path' => $path,
                    'error' => $e->getMessage(),
                ]);
            }
        }
    }

    /**
     * Duplicate a listing as a new pending listing.
     */
    public function duplicateListing(Listing $original, User $user): Listing
    {
        $this->plans->assertCanCreateListing($user);

        $data = $original->toArray();
        unset(
            $data['id'], $data['created_at'], $data['updated_at'], $data['deleted_at'],
            $data['images'], $data['features'], $data['stats'], $data['user'],
            $data['property_type'], $data['property_subtype'], $data['division'],
            $data['district'], $data['area'],
            $data['published_at'], $data['expires_at'], $data['reviewed_at'],
            $data['approved_by'], $data['publication_cycle'], $data['status'],
        );
        $data['title'] = $data['title'].' (Copy)';
        $data['subtype_id'] = $data['property_subtype_id'];

        $imageRecords = $original->images()
            ->orderBy('sort_order')
            ->get();

        $listing = $this->createListing($user, $data);

        $sortOrder = 0;

        foreach ($imageRecords as $img) {
            if (! $img->path || ! Storage::disk('public')->exists($img->path)) {
                continue;
            }

            $filename = basename($img->path);
            $newPath = 'listings/'.$listing->id.'/'.$filename;
            Storage::disk('public')->put($newPath, Storage::disk('public')->get($img->path));

            $newThumbnailPath = null;

            if ($img->thumbnail_path && Storage::disk('public')->exists($img->thumbnail_path)) {
                $newThumbnailPath = 'listings/'.$listing->id.'/thumbnails/'.basename($img->thumbnail_path);
                Storage::disk('public')->put($newThumbnailPath, Storage::disk('public')->get($img->thumbnail_path));
            }

            PropertyImage::create([
                'listing_id' => $listing->id,
                'path' => $newPath,
                'thumbnail_path' => $newThumbnailPath,
                'original_name' => $img->original_name,
                'sort_order' => $sortOrder++,
                'is_primary' => $img->is_primary,
                'width' => $img->width,
                'height' => $img->height,
                'size' => $img->size,
            ]);
        }

        return $listing;
    }

    /**
     * Record a view using the listing_stats table.
     */
    public function recordView(Listing $listing): void
    {
        $stats = $listing->stats()->firstOrCreate(
            ['listing_id' => $listing->id],
            ['view_count' => 0, 'last_viewed_at' => now()]
        );

        $stats->increment('view_count');
        $stats->update(['last_viewed_at' => now()]);
    }

    /**
     * Create feature flags record for a new listing.
     */
    protected function createFeatureRecord(Listing $listing, array $data): void
    {
        ListingFeature::create(
            array_merge(['listing_id' => $listing->id], $this->mapFeatureValues($data, false))
        );
    }

    /**
     * Update feature flags record for an existing listing.
     */
    protected function updateFeatureRecord(Listing $listing, array $data): void
    {
        $featuresData = $this->mapFeatureValues($data, true);

        if (! empty($featuresData)) {
            $listing->features()->updateOrCreate(
                ['listing_id' => $listing->id],
                $featuresData
            );
        }
    }

    /**
     * Map the incoming request data onto the listing_features boolean columns.
     *
     * When $skipMissing is true only keys present in the payload are returned
     * (used for partial updates); otherwise every known feature key is mapped.
     */
    protected function mapFeatureValues(array $data, bool $skipMissing): array
    {
        $featuresData = [];

        foreach (self::FEATURE_KEYS as $key) {
            if ($skipMissing && ! array_key_exists($key, $data)) {
                continue;
            }

            $featuresData[$key] = ! empty($data[$key]);
        }

        return $featuresData;
    }

    /**
     * Upload images for a listing.
     *
     * Each upload is validated, re-encoded to WebP and given a thumbnail by
     * ImageService before being recorded against the listing.
     *
     * @param  array<int, UploadedFile>  $images
     */
    protected function uploadImages(Listing $listing, array $images): void
    {
        $existingCount = $listing->images()->count();
        $maxImages = $this->maxImagesFor($listing->user);

        if ($existingCount + count($images) > $maxImages) {
            $remaining = max(0, $maxImages - $existingCount);

            throw ValidationException::withMessages([
                'images' => $remaining === 0
                    ? "This listing already has the maximum of {$maxImages} images."
                    : "You can add {$remaining} more image(s); the maximum is {$maxImages} per listing.",
            ]);
        }

        $storedPaths = [];

        try {
            foreach ($images as $index => $image) {
                if (! $image instanceof UploadedFile) {
                    throw new \InvalidArgumentException(sprintf(
                        'Image at index %s must be an instance of %s, %s given.',
                        $index,
                        UploadedFile::class,
                        is_object($image) ? get_class($image) : gettype($image)
                    ));
                }

                $processed = $this->imageService->processListingImage(
                    $image,
                    'listings/'.$listing->id
                );

                $storedPaths[] = $processed['path'];
                $storedPaths[] = $processed['thumbnail_path'];

                PropertyImage::create([
                    'listing_id' => $listing->id,
                    'path' => $processed['path'],
                    'thumbnail_path' => $processed['thumbnail_path'],
                    'original_name' => $image->getClientOriginalName(),
                    'sort_order' => $existingCount + $index,
                    'is_primary' => ($existingCount === 0 && $index === 0),
                    'width' => $processed['width'],
                    'height' => $processed['height'],
                    'size' => $processed['size'],
                ]);
            }
        } catch (\Throwable $e) {
            // A failed upload must not leave orphaned files behind when the
            // surrounding transaction rolls back the database rows.
            $this->deleteStoredFiles($storedPaths);

            throw $e;
        }
    }

    /**
     * Add more gallery images to an existing listing.
     *
     * @param  array<int, UploadedFile>  $images
     */
    public function addImages(Listing $listing, array $images): void
    {
        DB::transaction(fn () => $this->uploadImages($listing, $images));
    }

    /**
     * Remove one image, promote a replacement primary image if needed and
     * only delete the stored files after the database change committed.
     */
    public function deleteImage(Listing $listing, PropertyImage $image): void
    {
        if ($image->listing_id !== $listing->id) {
            abort(404);
        }

        $paths = array_filter([$image->path, $image->thumbnail_path]);
        $wasPrimary = (bool) $image->is_primary;

        DB::transaction(function () use ($listing, $image, $wasPrimary) {
            $image->delete();

            if ($wasPrimary) {
                $replacement = $listing->images()->orderBy('sort_order')->first();

                if ($replacement) {
                    $listing->images()->update(['is_primary' => false]);
                    $replacement->update(['is_primary' => true]);
                }
            }

            $this->resequenceImages($listing);
        });

        $this->deleteStoredFiles($paths);
    }

    public function setPrimaryImage(Listing $listing, PropertyImage $image): void
    {
        if ($image->listing_id !== $listing->id) {
            abort(404);
        }

        DB::transaction(function () use ($listing, $image) {
            $listing->images()->update(['is_primary' => false]);
            $image->update(['is_primary' => true]);
        });
    }

    /**
     * Persist a new image order. The first image becomes the primary one.
     *
     * @param  array<int, int|string>  $imageIds
     */
    public function reorderImages(Listing $listing, array $imageIds): void
    {
        $ownedIds = $listing->images()->pluck('id')->map(fn ($id) => (int) $id)->all();

        $ordered = array_values(array_filter(array_map('intval', $imageIds)));
        sort($ownedIds);
        $sortedRequested = $ordered;
        sort($sortedRequested);

        if ($ownedIds !== $sortedRequested) {
            throw ValidationException::withMessages([
                'images' => 'The image order payload does not match this listing.',
            ]);
        }

        DB::transaction(function () use ($listing, $ordered) {
            foreach ($ordered as $index => $id) {
                $listing->images()->whereKey($id)->update([
                    'sort_order' => $index,
                    'is_primary' => $index === 0,
                ]);
            }
        });
    }

    protected function resequenceImages(Listing $listing): void
    {
        $images = $listing->images()->orderBy('sort_order')->orderBy('id')->get();

        foreach ($images as $index => $image) {
            $image->update(['sort_order' => $index]);
        }
    }

    /**
     * Generate a Unicode-aware slug from a title.
     *
     * Duplicate slugs are allowed: the listing ID identifies the resource, so
     * no uniqueness probe or numeric suffix is applied.
     */
    public function generateSlug(string $title, string $fallback = 'listing'): string
    {
        return app(UnicodeSlugger::class)->slugify($title, $fallback);
    }

    /**
     * Backward-compatible alias for generateSlug().
     */
    protected function generateUniqueSlug(string $title): string
    {
        return $this->generateSlug($title);
    }
}
