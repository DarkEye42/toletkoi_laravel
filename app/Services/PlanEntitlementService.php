<?php

namespace App\Services;

use App\Models\SubscriptionPlan;
use App\Models\User;
use Illuminate\Validation\ValidationException;

class PlanEntitlementService
{
    public function activePlan(User $user): ?SubscriptionPlan
    {
        $subscription = $user->activeSubscription;

        return $subscription?->isActive() ? $subscription->plan : null;
    }

    public function maxListings(User $user): int
    {
        return (int) ($this->activePlan($user)?->max_listings ?? 2);
    }

    public function maxImagesFor(User $user): int
    {
        $planLimit = $this->activePlan($user)?->max_images_per_listing;
        $global = max(1, (int) setting('max_images_per_listing', 6));

        return $planLimit !== null && $planLimit > 0 ? (int) $planLimit : $global;
    }

    public function monthlyContactUnlocks(User $user): int
    {
        return (int) ($this->activePlan($user)?->contact_unlocks_per_month ?? 0);
    }

    public function assertCanCreateListing(User $user): void
    {
        $limit = $this->maxListings($user);

        if ($limit === -1 || $user->listings()->count() < $limit) {
            return;
        }

        throw ValidationException::withMessages([
            'listing' => "Your current plan allows {$limit} listings. Upgrade to add more.",
        ]);
    }
}
