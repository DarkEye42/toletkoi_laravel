<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KoifindShortlist extends Model
{
    use HasFactory;

    protected $fillable = [
        'koifind_request_id',
        'user_id',
        'name',
        'notes',
    ];

    public function koifindRequest(): BelongsTo
    {
        return $this->belongsTo(KoifindRequest::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
