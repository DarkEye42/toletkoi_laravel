<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PromoCode extends Model
{
    use HasFactory;

    protected $fillable = [
        'code',
        'type',
        'value',
        'applies_to',
        'max_redemptions',
        'redemptions_count',
        'per_user_limit',
        'starts_at',
        'ends_at',
        'is_active',
        'created_by',
    ];

    protected $casts = [
        'type' => 'string',
        'value' => 'decimal:2',
        'applies_to' => 'array',
        'max_redemptions' => 'integer',
        'redemptions_count' => 'integer',
        'per_user_limit' => 'integer',
        'starts_at' => 'datetime',
        'ends_at' => 'datetime',
        'is_active' => 'boolean',
    ];

    // =====================================================
    // MUTATOR
    // =====================================================

    public function setCodeAttribute($value)
    {
        $this->attributes['code'] = strtoupper($value);
    }

    // =====================================================
    // SCOPES
    // =====================================================

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeApplicableTo($query, string $product)
    {
        return $query->whereJsonContains('applies_to', $product);
    }

    // =====================================================
    // MODEL METHODS
    // =====================================================

    public function isCurrentlyRedeemable(): bool
    {
        return $this->is_active
            && $this->starts_at <= now()
            && ($this->ends_at === null || $this->ends_at >= now());
    }

    public function applicableTo(string $product): bool
    {
        return in_array($product, $this->applies_to ?? [], true);
    }

    public function discountFor(float $amount): float
    {
        if ($this->type === 'percent') {
            return round($amount * (1 - $this->value / 100), 2);
        }

        return max(0, $amount - $this->value);
    }
}
