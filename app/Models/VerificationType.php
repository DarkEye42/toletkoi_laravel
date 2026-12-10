<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class VerificationType extends Model
{
    use HasFactory;

    public const KIND_TIER = 'tier';

    public const KIND_DOCUMENT = 'document';

    protected $fillable = [
        'name',
        'slug',
        'name_bn',
        'description',
        'price',
        'kind',
        'required_documents',
        'is_active',
        'sort_order',
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'required_documents' => 'array',
        'is_active' => 'boolean',
        'sort_order' => 'integer',
    ];

    // Relationships
    public function verifications()
    {
        return $this->hasMany(Verification::class);
    }

    // Scopes
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }
}
