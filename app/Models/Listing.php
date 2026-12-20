<?php

namespace App\Models;

use App\Observers\ListingObserver;
use App\Services\ListingUrlGenerator;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Collection;

#[ObservedBy([ListingObserver::class])]
class Listing extends Model
{
    use HasFactory, SoftDeletes;

    /**
     * Canonical path captured before a URL-affecting change is persisted,
     * used by ListingObserver::updated() to store the historical alias.
     */
    protected ?string $previousCanonicalPath = null;

    protected $fillable = [
        'user_id',
        'property_type_id',
        'property_subtype_id',
        'division_id',
        'district_id',
        'area_id',
        'title',
        'title_bn',
        'slug',
        'description',
        'description_bn',
        'listing_type',
        'price',
        'price_type',
        'bedrooms',
        'bathrooms',
        'balconies',
        'floor_level',
        'total_floors',
        'area_sqft',
        'furnishing_status',
        'address',
        'address_bn',
        'lat',
        'lng',
        'available_from',
        'is_immediately_available',
        'status',
        'rejection_reason',
        'published_at',
        'expires_at',
        'reviewed_at',
        'approved_by',
        'reminder_25_sent_at',
        'reminder_28_sent_at',
        'publication_cycle',
        'is_featured',
        'featured_until',
        'is_promoted',
        'promoted_until',
        'contact_name',
        'contact_phone',
        'contact_email',
        'meta_title',
        'meta_description',
    ];

    protected $hidden = [
        'contact_name',
        'contact_phone',
        'contact_email',
        'rejection_reason',
        'approved_by',
        'deleted_at',
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'bedrooms' => 'integer',
        'bathrooms' => 'integer',
        'balconies' => 'integer',
        'floor_level' => 'integer',
        'total_floors' => 'integer',
        'area_sqft' => 'decimal:2',
        'lat' => 'decimal:8',
        'lng' => 'decimal:8',
        'available_from' => 'date',
        'is_immediately_available' => 'boolean',
        'published_at' => 'datetime',
        'expires_at' => 'datetime',
        'reviewed_at' => 'datetime',
        'reminder_25_sent_at' => 'datetime',
        'reminder_28_sent_at' => 'datetime',
        'publication_cycle' => 'integer',
        'is_featured' => 'boolean',
        'featured_until' => 'datetime',
        'is_promoted' => 'boolean',
        'promoted_until' => 'datetime',
    ];

    // Relationships

    public function promotions()
    {
        return $this->hasMany(ListingPromotion::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function propertyType()
    {
        return $this->belongsTo(PropertyType::class);
    }

    public function propertySubtype()
    {
        return $this->belongsTo(PropertySubtype::class);
    }

    public function division()
    {
        return $this->belongsTo(Division::class);
    }

    public function district()
    {
        return $this->belongsTo(District::class);
    }

    public function area()
    {
        return $this->belongsTo(Area::class);
    }

    public function images()
    {
        return $this->hasMany(PropertyImage::class)->orderBy('sort_order');
    }

    public function primaryImage()
    {
        return $this->hasOne(PropertyImage::class)->where('is_primary', true);
    }

    public function features()
    {
        return $this->hasOne(ListingFeature::class);
    }

    public function stats()
    {
        return $this->hasOne(ListingStat::class);
    }

    public function views()
    {
        return $this->hasMany(ListingView::class);
    }

    public function favorites()
    {
        return $this->hasMany(Favorite::class);
    }

    public function leads()
    {
        return $this->hasMany(Lead::class);
    }

    public function lifecycleEvents()
    {
        return $this->hasMany(ListingLifecycleEvent::class)->latest();
    }

    public function urlAliases()
    {
        return $this->hasMany(ListingUrlAlias::class);
    }

    public function approvedBy()
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    // Scopes
    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }

    /**
     * Listings that may be shown to the public: approved, active and not past
     * their publication window.
     */
    public function scopePublished($query)
    {
        return $query->where('status', 'active')
            ->where(function ($q) {
                $q->whereNull('expires_at')
                    ->orWhere('expires_at', '>', now());
            });
    }

    public function scopePending($query)
    {
        return $query->where('status', 'pending');
    }

    public function scopeFeatured($query)
    {
        return $query->where('is_featured', true)
            ->where(function ($q) {
                $q->whereNull('featured_until')
                    ->orWhere('featured_until', '>', now());
            });
    }

    public function scopePromoted($query)
    {
        return $query->where('is_promoted', true)
            ->where(function ($q) {
                $q->whereNull('promoted_until')
                    ->orWhere('promoted_until', '>', now());
            });
    }

    public function scopeForRent($query)
    {
        return $query->where('listing_type', 'rent');
    }

    public function scopeForSale($query)
    {
        return $query->where('listing_type', 'sale');
    }

    public function scopeInArea($query, $areaId)
    {
        return $query->where('area_id', $areaId);
    }

    public function scopeInDistrict($query, $districtId)
    {
        return $query->where('district_id', $districtId);
    }

    public function scopeInDivision($query, $divisionId)
    {
        return $query->where('division_id', $divisionId);
    }

    public function scopePriceBetween($query, $min, $max)
    {
        return $query->whereBetween('price', [$min, $max]);
    }

    public function scopeWithBedrooms($query, $bedrooms)
    {
        return $query->where('bedrooms', $bedrooms);
    }

    // Helper Methods

    /**
     * Get route parameters for the canonical listing URL.
     * Returns an array suitable for route('listing.resolve', $listing->getUrlParams())
     * or null when a required location/category relation is missing.
     * (The legacy route name `listings.show` was replaced by `listing.resolve`.)
     *
     * @return array{district: string, area: string, category: string, slug: string, post_id: int}|null
     */
    public function getUrlParams(): ?array
    {
        return $this->urlGenerator()->paramsFor($this);
    }

    /**
     * Get the full canonical URL for this listing.
     *
     * @see \App\Services\ListingUrlGenerator::for()
     */
    public function getUrl(): string
    {
        return $this->urlGenerator()->for($this);
    }

    /**
     * Canonical URL path (no scheme/host) for this listing.
     */
    public function getUrlPath(): string
    {
        return $this->urlGenerator()->pathFor($this);
    }

    /**
     * Whether the given path is this listing's current canonical path.
     */
    public function isCurrentUrl(string $path): bool
    {
        return $this->urlGenerator()->isCanonical($this, $path);
    }

    protected function urlGenerator(): ListingUrlGenerator
    {
        return app(ListingUrlGenerator::class);
    }

    /**
     * Remember the canonical path as it was before an in-flight URL-affecting
     * change, so the observer can persist it as a historical alias.
     */
    protected function rememberPreviousCanonicalPath(): void
    {
        if (! $this->exists || $this->previousCanonicalPath !== null) {
            return;
        }

        // `title` is included because the observer regenerates the slug from
        // it during the `updating` event (after this pre-save capture).
        $dirtyAttributes = ['title', 'district_id', 'area_id', 'property_type_id', 'slug'];

        $changed = false;
        foreach ($dirtyAttributes as $attribute) {
            if ($this->isDirty($attribute)) {
                $changed = true;
                break;
            }
        }

        if (! $changed) {
            return;
        }

        // Build the pre-change state from the original attribute values so the
        // captured path reflects the URL as it was BEFORE this save (the
        // model's current attributes already hold the new slug/location).
        $previous = clone $this;
        foreach (['district_id', 'area_id', 'property_type_id', 'slug'] as $attribute) {
            $previous->setAttribute($attribute, $this->getOriginal($attribute));
        }
        // Loaded relations still point at the NEW district/area/type; drop them
        // so the generator resolves the original foreign keys instead.
        $previous->unsetRelations();

        $this->previousCanonicalPath = $this->urlGenerator()->pathFor($previous);
    }

    public function save(array $options = [])
    {
        $this->previousCanonicalPath = null;
        $this->rememberPreviousCanonicalPath();

        try {
            return parent::save($options);
        } finally {
            // The observer consumes this during the save; clearing it here
            // guarantees a stale path can never leak into a later save.
            $this->previousCanonicalPath = null;
        }
    }

    public function saveQuietly(array $options = [])
    {
        $this->previousCanonicalPath = null;
        $this->rememberPreviousCanonicalPath();

        try {
            return parent::saveQuietly($options);
        } finally {
            $this->previousCanonicalPath = null;
        }
    }

    /**
     * Path this listing had before the current save (only set when a
     * URL-affecting attribute was dirty at save time).
     */
    public function getPreviousCanonicalPathAttribute(): ?string
    {
        return $this->previousCanonicalPath;
    }

    public function getPrimaryImageUrl()
    {
        $primaryImage = $this->primaryImage;

        return $primaryImage ? asset('storage/'.$primaryImage->path) : null;
    }

    public function getAddressAttribute()
    {
        $parts = array_filter([
            $this->attributes['address'],
            $this->area->name ?? null,
            $this->district->name ?? null,
            $this->division->name ?? null,
        ]);

        return implode(', ', $parts);
    }

    public function getFormattedPriceAttribute()
    {
        return '৳'.number_format((float) $this->price);
    }

    public function isPublished(): bool
    {
        return $this->status === 'active'
            && ($this->expires_at === null || $this->expires_at->isFuture());
    }

    public function isExpired(): bool
    {
        return $this->status === 'expired'
            || ($this->status === 'active' && $this->expires_at !== null && $this->expires_at->isPast());
    }

    public function canBeReactivated(): bool
    {
        return in_array($this->status, ['expired', 'inactive', 'rejected'], true);
    }

    public function daysRemaining(): ?int
    {
        if ($this->expires_at === null) {
            return null;
        }

        return max(0, (int) now()->diffInDays($this->expires_at, false));
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            'pending' => 'Pending review',
            'active' => 'Active',
            'inactive' => 'Inactive',
            'rejected' => 'Rejected',
            'expired' => 'Expired',
            'archived' => 'Archived',
            'rented' => 'Rented',
            'sold' => 'Sold',
            default => ucfirst((string) $this->status),
        };
    }
}
