<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ListingPromotion extends Model
{
    use HasFactory;

    public const STATUS_PENDING = 'pending';

    public const STATUS_ACTIVE = 'active';

    public const STATUS_EXPIRED = 'expired';

    public const STATUS_CANCELLED = 'cancelled';

    protected $fillable = [
        'listing_id',
        'user_id',
        'payment_transaction_id',
        'type',
        'price',
        'starts_at',
        'ends_at',
        'status',
        'metadata',
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'starts_at' => 'datetime',
        'ends_at' => 'datetime',
        'metadata' => 'array',
    ];

    public function listing()
    {
        return $this->belongsTo(Listing::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function paymentTransaction()
    {
        return $this->belongsTo(PaymentTransaction::class);
    }

    public function scopeActive($query)
    {
        return $query->where('status', self::STATUS_ACTIVE)
            ->where('ends_at', '>', now());
    }

    public function isActive(): bool
    {
        return $this->status === self::STATUS_ACTIVE && $this->ends_at->isFuture();
    }

    /**
     * Expire ended promotions and clear listing flags whose dates have passed.
     *
     * @return array{promotions: int, listings: int}
     */
    public static function expireDue(): array
    {
        $now = now();

        $promotions = static::where('status', self::STATUS_ACTIVE)
            ->where('ends_at', '<=', $now)
            ->update(['status' => self::STATUS_EXPIRED]);

        $featuredListings = Listing::where('is_featured', true)
            ->whereNotNull('featured_until')
            ->where('featured_until', '<=', $now)
            ->update(['is_featured' => false, 'featured_until' => null]);

        $promotedListings = Listing::where('is_promoted', true)
            ->whereNotNull('promoted_until')
            ->where('promoted_until', '<=', $now)
            ->update(['is_promoted' => false, 'promoted_until' => null]);

        return [
            'promotions' => $promotions,
            'listings' => $featuredListings + $promotedListings,
        ];
    }
}
