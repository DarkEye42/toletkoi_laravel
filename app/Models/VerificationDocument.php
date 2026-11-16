<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class VerificationDocument extends Model
{
    use HasFactory;

    protected $fillable = [
        'verification_id',
        'path',
        'original_name',
        'mime_type',
        'size',
    ];

    protected $casts = [
        'size' => 'integer',
    ];

    // Relationships
    public function verification()
    {
        return $this->belongsTo(Verification::class);
    }

    // KYC documents live on the private disk; there is intentionally no public
    // URL. Authorised admins receive a temporary URL from the review screen.
}
