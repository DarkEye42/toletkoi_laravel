<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A historical path that used to point at a listing (legacy URL, previous
 * canonical URL after a title/location/category change, etc.).
 *
 * `path` stores the normalised path (no scheme/host, no query string, decoded
 * UTF-8, lower-case slug segments); `path_hash` is its SHA-256 hex digest and
 * is the unique lookup key.
 */
class ListingUrlAlias extends Model
{
    protected $table = 'listing_url_aliases';

    protected $fillable = [
        'listing_id',
        'path',
        'path_hash',
    ];

    public function listing(): BelongsTo
    {
        return $this->belongsTo(Listing::class);
    }

    /**
     * Build an alias record payload for a path.
     *
     * @return array{path: string, path_hash: string}
     */
    public static function makePayload(string $normalizedPath): array
    {
        return [
            'path' => $normalizedPath,
            'path_hash' => self::hashPath($normalizedPath),
        ];
    }

    public static function hashPath(string $normalizedPath): string
    {
        return hash('sha256', $normalizedPath);
    }

    public function scopeForPath($query, string $normalizedPath)
    {
        return $query->where('path_hash', self::hashPath($normalizedPath));
    }
}
