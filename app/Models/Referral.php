<?php

namespace App\Models;

use App\Services\CreditService;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class Referral extends Model
{
    use HasFactory;

    protected $fillable = [
        'referrer_id',
        'referred_id',
        'referral_code_id',
        'status',
        'rewarded_at',
        'session_hash',
    ];

    protected $casts = [
        'status' => 'string',
        'rewarded_at' => 'datetime',
    ];

    public function referrer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'referrer_id');
    }

    public function referred(): BelongsTo
    {
        return $this->belongsTo(User::class, 'referred_id');
    }

    public function referralCode(): BelongsTo
    {
        return $this->belongsTo(ReferralCode::class, 'referral_code_id');
    }

    public static function registerReward(User $referred, ReferralCode $code): ?self
    {
        return DB::transaction(function () use ($referred, $code) {
            $code = ReferralCode::whereKey($code->id)->lockForUpdate()->firstOrFail();

            if ($code->maxUsesReached()) {
                throw new RuntimeException('Max uses reached for referral code');
            }

            $existingReferral = static::where('referred_id', $referred->id)
                ->lockForUpdate()
                ->first();

            if ($existingReferral) {
                return $existingReferral;
            }

            $referral = static::create([
                'referrer_id' => $code->user_id,
                'referred_id' => $referred->id,
                'referral_code_id' => $code->id,
                'status' => 'qualified',
                'rewarded_at' => now(),
            ]);

            $rewardCredits = (int) config('referral.reward_credits', 50);
            $referrer = User::findOrFail($code->user_id);

            app(CreditService::class)->addCredits(
                $referrer,
                $rewardCredits,
                'Referral reward',
                Referral::class,
                $referral->id,
                'earn'
            );

            $code->increment('uses_count');

            return $referral;
        });
    }
}
