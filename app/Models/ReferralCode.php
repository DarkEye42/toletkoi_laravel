<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class ReferralCode extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'code',
        'kind',
        'expires_at',
        'is_active',
        'max_uses',
        'uses_count',
    ];

    protected $casts = [
        'expires_at' => 'date',
        'is_active' => 'boolean',
        'max_uses' => 'integer',
        'uses_count' => 'integer',
    ];

    public static function boot()
    {
        parent::boot();

        static::creating(function ($model) {
            $model->code = $model->generateCode();
        });
    }

    public static function forUser($user): static
    {
        $attributes = [
            'code' => Str::random(10),
            'kind' => 'tier',
            'expires_at' => null,
            'is_active' => true,
            'max_uses' => null,
        ];

        return static::firstOrCreate(
            ['user_id' => $user->id],
            $attributes
        );
    }

    protected function generateCode(): string
    {
        $code = strtoupper(Str::random(10));

        while (static::where('code', $code)->exists()) {
            $code = strtoupper(Str::random(10));
        }

        return $code;
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true)
            ->where(function ($query) {
                $query->whereNull('expires_at')
                    ->orWhereDate('expires_at', '>=', now()->toDateString());
            });
    }

    public function maxUsesReached(): bool
    {
        if (! $this->is_active) {
            return true;
        }

        $max = $this->max_uses;

        if (! $max || $max <= 0) {
            return false;
        }

        $current = $this->uses_count ?? 0;

        return $current >= $max;
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function referrals()
    {
        return $this->hasMany(Referral::class, 'referral_code_id');
    }
}
