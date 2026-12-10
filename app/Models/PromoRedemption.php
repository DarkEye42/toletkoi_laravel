<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PromoRedemption extends Model
{
    use HasFactory;

    protected $fillable = [
        'promo_code_id',
        'user_id',
        'payment_transaction_id',
        'discount_amount',
        'status',
    ];

    protected $casts = [
        'discount_amount' => 'decimal:2',
        'status' => 'string',
    ];

    public function promoCode()
    {
        return $this->belongsTo(PromoCode::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function paymentTransaction()
    {
        return $this->belongsTo(PaymentTransaction::class);
    }

    public static function reserve(PromoCode $code, User $user, PaymentTransaction $payment): self
    {
        return DB::transaction(function () use ($code, $user, $payment) {
            $code = PromoCode::whereKey($code->id)->lockForUpdate()->firstOrFail();

            if (! $code->isCurrentlyRedeemable()) {
                throw ValidationException::withMessages(['promo_code' => 'This promo code is not currently redeemable.']);
            }

            if ($code->max_redemptions !== null && $code->redemptions_count >= $code->max_redemptions) {
                throw ValidationException::withMessages(['promo_code' => 'This promo code has reached the maximum number of redemptions.']);
            }

            $userReservedAndApplied = static::where('user_id', $user->id)
                ->whereIn('status', ['reserved', 'applied'])
                ->count();

            if ($userReservedAndApplied >= $code->per_user_limit) {
                throw ValidationException::withMessages(['promo_code' => 'You have reached the limit for this promo code.']);
            }

            $originalAmount = (float) ($payment->metadata['original_amount'] ?? $payment->amount);

            $redemption = static::create([
                'promo_code_id' => $code->id,
                'user_id' => $user->id,
                'payment_transaction_id' => $payment->id,
                'discount_amount' => round($originalAmount - (float) $payment->amount, 2),
                'status' => 'reserved',
            ]);

            $code->increment('redemptions_count');

            return $redemption;
        });
    }

    public static function apply(PaymentTransaction $payment): void
    {
        DB::transaction(function () use ($payment) {
            $redemption = static::where('payment_transaction_id', $payment->id)
                ->lockForUpdate()
                ->first();

            if ($redemption && $redemption->status === 'reserved') {
                $redemption->update(['status' => 'applied']);
            }
        });
    }

    public static function release(PaymentTransaction $payment): void
    {
        DB::transaction(function () use ($payment) {
            $redemption = static::where('payment_transaction_id', $payment->id)
                ->lockForUpdate()
                ->first();

            if (! $redemption || $redemption->status === 'released') {
                return;
            }

            $redemption->update(['status' => 'released']);

            PromoCode::whereKey($redemption->promo_code_id)
                ->where('redemptions_count', '>', 0)
                ->decrement('redemptions_count');
        });
    }
}
