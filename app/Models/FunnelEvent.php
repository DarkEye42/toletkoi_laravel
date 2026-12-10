<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FunnelEvent extends Model
{
    public const STAGES = [
        'visitor',
        'registration',
        'profile_completion',
        'search',
        'listing_view',
        'favorite',
        'contact_attempt',
        'contact_unlock',
        'owner_response',
        'visit',
        'rental',
        'repeat_engagement',
    ];

    public $timestamps = false;

    protected $fillable = [
        'stage',
        'session_hash',
        'user_id',
        'listing_id',
        'campaign',
        'metadata',
        'created_at',
    ];

    protected $casts = [
        'campaign' => 'array',
        'metadata' => 'array',
        'created_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function listing(): BelongsTo
    {
        return $this->belongsTo(Listing::class);
    }
}
