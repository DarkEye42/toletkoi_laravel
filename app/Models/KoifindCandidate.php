<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KoifindCandidate extends Model
{
    use HasFactory;

    public const STATUS_PENDING = 'pending';

    public const STATUS_SHORTLISTED = 'shortlisted';

    public const STATUS_SELECTED = 'selected';

    public const STATUS_REJECTED = 'rejected';

    public const STATUSES = [
        self::STATUS_PENDING,
        self::STATUS_SHORTLISTED,
        self::STATUS_SELECTED,
        self::STATUS_REJECTED,
    ];

    protected $fillable = [
        'koifind_request_id',
        'listing_id',
        'description',
        'price',
        'address',
        'lat',
        'lng',
        'images',
        'status',
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'lat' => 'decimal:8',
        'lng' => 'decimal:8',
        'images' => 'array',
    ];

    public function koifindRequest(): BelongsTo
    {
        return $this->belongsTo(KoifindRequest::class);
    }

    public function listing(): BelongsTo
    {
        return $this->belongsTo(Listing::class);
    }

    public function scopePending(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_PENDING);
    }

    public function scopeShortlisted(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_SHORTLISTED);
    }

    public function scopeSelected(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_SELECTED);
    }

    public function scopeRejected(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_REJECTED);
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderByDesc('id');
    }
}
