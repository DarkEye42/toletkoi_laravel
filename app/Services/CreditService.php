<?php

namespace App\Services;

use App\Exceptions\InsufficientCreditException;
use App\Models\ContactUnlock;
use App\Models\CreditTransaction;
use App\Models\CreditWallet;
use App\Models\Listing;
use App\Models\PaymentTransaction;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class CreditService
{
    /**
     * Cost per contact unlock in credits, configurable from site settings.
     */
    public function getUnlockCost(): int
    {
        return max(0, (int) setting('contact_unlock_credits', 5));
    }

    /**
     * Check if the user has an active subscription with unlock allowance remaining.
     */
    public function hasSubscriptionAllowance(User $user): bool
    {
        $subscription = $user->activeSubscription;

        if (! $subscription || ! $subscription->isActive() || ! $subscription->plan) {
            return false;
        }

        $limit = (int) $subscription->plan->contact_unlocks_per_month;

        if ($limit <= 0) {
            $limit = (int) ($subscription->plan->features['contact_unlocks_per_month'] ?? 0);
        }

        if ($limit <= 0) {
            return false;
        }

        $unlocksUsed = ContactUnlock::where('user_id', $user->id)
            ->whereBetween('created_at', [now()->startOfMonth(), now()->endOfMonth()])
            ->count();

        return $unlocksUsed < $limit;
    }

    /**
     * Get or create wallet for user.
     */
    public function getWallet(User $user): CreditWallet
    {
        return CreditWallet::firstOrCreate(
            ['user_id' => $user->id],
            ['balance' => 0]
        );
    }

    /**
     * Get current balance for a user.
     */
    public function getBalance(User $user): int
    {
        $wallet = $this->getWallet($user);

        return (int) ($wallet->balance ?? 0);
    }

    /**
     * Deduct credits for a contact unlock.
     *
     * Returns the credit transaction, or null when the contact was already
     * unlocked (or the user owns the listing) so callers never double-charge.
     *
     * @throws InsufficientCreditException
     */
    public function deductForUnlock(User $user, Listing $listing): ?CreditTransaction
    {
        if (! $listing->isPublished()) {
            throw new \DomainException('This listing is not available for contact unlock.');
        }

        if ($user->id === $listing->user_id) {
            return null;
        }

        if ($this->hasUnlocked($user, $listing)) {
            return null;
        }

        return DB::transaction(function () use ($user, $listing) {
            // Re-check inside the transaction; the unique (user_id, lead_id)
            // index is the final guard against two concurrent requests.
            if ($this->hasUnlocked($user, $listing)) {
                return null;
            }

            $unlockCost = $this->getUnlockCost();
            $wallet = $this->getWallet($user);

            if ($this->hasSubscriptionAllowance($user)) {
                $this->createUnlockRecord($user, $listing, 0);

                return CreditTransaction::create([
                    'wallet_id' => $wallet->id,
                    'user_id' => $user->id,
                    'type' => 'spend',
                    'amount' => 0,
                    'balance_after' => $wallet->balance,
                    'description' => "Contact unlock for listing #{$listing->id} (subscription)",
                    'reference_type' => Listing::class,
                    'reference_id' => $listing->id,
                ]);
            }

            // Lock the wallet row so concurrent unlocks can't both pass the
            // balance check.
            $lockedWallet = CreditWallet::where('user_id', $user->id)->lockForUpdate()->firstOrFail();

            if ($lockedWallet->balance < $unlockCost) {
                throw new InsufficientCreditException(
                    $unlockCost,
                    $lockedWallet->balance
                );
            }

            $lockedWallet->decrement('balance', $unlockCost);
            $lockedWallet->increment('total_spent', $unlockCost);

            $transaction = CreditTransaction::create([
                'wallet_id' => $lockedWallet->id,
                'user_id' => $user->id,
                'type' => 'spend',
                'amount' => $unlockCost,
                'balance_after' => $lockedWallet->fresh()->balance,
                'description' => "Contact unlock for listing #{$listing->id}",
                'reference_type' => Listing::class,
                'reference_id' => $listing->id,
            ]);

            $this->createUnlockRecord($user, $listing, $unlockCost);

            return $transaction;
        });
    }

    public function hasUnlocked(User $user, Listing $listing): bool
    {
        return ContactUnlock::where('user_id', $user->id)
            ->where('lead_id', $listing->id)
            ->exists();
    }

    /**
     * Add credits to a user's wallet (e.g., after purchase).
     */
    public function addCredits(User $user, int $amount, string $description, $referenceType = null, $referenceId = null, string $type = 'earn'): CreditTransaction
    {
        if ($amount <= 0) {
            throw new \InvalidArgumentException('Credit amount must be positive.');
        }

        $this->getWallet($user);

        return DB::transaction(function () use ($amount, $user, $description, $referenceType, $referenceId, $type) {
            $wallet = CreditWallet::where('user_id', $user->id)->lockForUpdate()->firstOrFail();
            $wallet->increment('balance', $amount);
            $wallet->increment('total_earned', $amount);

            return CreditTransaction::create([
                'wallet_id' => $wallet->id,
                'user_id' => $user->id,
                'type' => $type,
                'amount' => $amount,
                'balance_after' => $wallet->fresh()->balance,
                'description' => $description,
                'reference_type' => $referenceType,
                'reference_id' => $referenceId,
            ]);
        });
    }

    /**
     * Add purchased credits and record the purchase in the credit ledger.
     */
    public function addPurchasedCredits(User $user, int $amount, PaymentTransaction $payment, string $description): CreditTransaction
    {
        if ($amount <= 0) {
            throw new \InvalidArgumentException('Credit amount must be positive.');
        }

        $this->getWallet($user);

        return DB::transaction(function () use ($amount, $user, $payment, $description) {
            $wallet = CreditWallet::where('user_id', $user->id)->lockForUpdate()->firstOrFail();
            $wallet->increment('balance', $amount);
            $wallet->increment('total_purchased', $amount);

            return CreditTransaction::create([
                'wallet_id' => $wallet->id,
                'user_id' => $user->id,
                'type' => 'purchase',
                'amount' => $amount,
                'balance_after' => $wallet->fresh()->balance,
                'description' => $description,
                'reference_type' => PaymentTransaction::class,
                'reference_id' => $payment->id,
            ]);
        });
    }

    /**
     * Get credit transaction history for a user.
     */
    public function getTransactionHistory(User $user, int $perPage = 15)
    {
        return CreditTransaction::where('user_id', $user->id)
            ->orderByDesc('created_at')
            ->paginate($perPage);
    }

    /**
     * Record a contact unlock entry.
     */
    protected function createUnlockRecord(User $user, Listing $listing, int $creditsUsed): ContactUnlock
    {
        $unlock = ContactUnlock::create([
            'user_id' => $user->id,
            'lead_id' => $listing->id,
            'credits_used' => $creditsUsed,
            'contact_type' => 'phone',
        ]);

        app(FunnelRecorder::class)->record('contact_unlock', ['listing_id' => $listing->id]);

        return $unlock;
    }
}
