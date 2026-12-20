<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class KoifindRequest extends Model
{
    use HasFactory;

    public const STATUS_PENDING = 'pending';

    public const STATUS_ASSIGNED = 'assigned';

    public const STATUS_IN_PROGRESS = 'in_progress';

    public const STATUS_COMPLETED = 'completed';

    public const STATUS_CANCELLED = 'cancelled';

    public const STATUSES = [
        self::STATUS_PENDING,
        self::STATUS_ASSIGNED,
        self::STATUS_IN_PROGRESS,
        self::STATUS_COMPLETED,
        self::STATUS_CANCELLED,
    ];

    protected $fillable = [
        'user_id',
        'agent_id',
        'status',
        'criteria',
        'notes',
        'budget_min',
        'budget_max',
        'bounty',
        'bounty_negotiable',
        'bounty_paid_at',
        'paid_bounty_amount',
        'bounty_payment_id',
        'preferred_area',
        'preferred_date',
        'assigned_at',
        'completed_at',
        'cancelled_at',
    ];

    protected $casts = [
        'criteria' => 'array',
        'budget_min' => 'decimal:2',
        'budget_max' => 'decimal:2',
        'bounty' => 'decimal:2',
        'bounty_negotiable' => 'boolean',
        'bounty_paid_at' => 'datetime',
        'paid_bounty_amount' => 'decimal:2',
        'preferred_date' => 'date',
        'assigned_at' => 'datetime',
        'completed_at' => 'datetime',
        'cancelled_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function agent(): BelongsTo
    {
        return $this->belongsTo(User::class, 'agent_id');
    }

    public function candidates(): HasMany
    {
        return $this->hasMany(KoifindCandidate::class);
    }

    public function shortlists(): HasMany
    {
        return $this->hasMany(KoifindShortlist::class);
    }

    public function applications(): HasMany
    {
        return $this->hasMany(KoifindApplication::class);
    }

    public function scopePending(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_PENDING);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->whereIn('status', [
            self::STATUS_PENDING,
            self::STATUS_ASSIGNED,
            self::STATUS_IN_PROGRESS,
        ]);
    }

    public function scopeCompleted(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_COMPLETED);
    }

    public function scopeCancelled(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_CANCELLED);
    }

    public function getTitleAttribute(): string
    {
        $title = trim((string) ($this->criteria['title'] ?? ''));

        if ($title !== '') {
            return $title;
        }

        $bedrooms = $this->criteria['bedrooms'] ?? null;

        if ($bedrooms !== null && $bedrooms !== '') {
            $type = $this->criteria['type'] ?? $this->criteria['listing_type'] ?? 'Family';

            return sprintf('%s Room For %s', $bedrooms, ucfirst((string) $type));
        }

        return 'KoiFind Request';
    }

    public function getSlugAttribute(): string
    {
        $slug = Str::slug($this->title);

        return $slug !== '' ? $slug : 'job';
    }

    public function getUrl(): string
    {
        return route('jobs.show', [
            'slug' => $this->slug,
            'koifindRequest' => $this->id,
        ]);
    }

    public function getListingTypeAttribute(): string
    {
        return (string) ($this->criteria['listing_type'] ?? 'rent');
    }

    public function getBedroomsAttribute(): ?int
    {
        $bedrooms = $this->criteria['bedrooms'] ?? null;

        return $bedrooms === null || $bedrooms === '' ? null : (int) $bedrooms;
    }

    public function getDescriptionAttribute(): ?string
    {
        return $this->notes;
    }
}
