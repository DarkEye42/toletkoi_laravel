<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Listing;
use App\Models\User;

class ListingPolicy
{
    /**
     * Admins and super admins may inspect any listing for moderation.
     */
    public function view(User $user, Listing $listing): bool
    {
        return $user->id === $listing->user_id
            || $user->hasAnyRole(['Admin', 'Super Admin']);
    }

    public function update(User $user, Listing $listing): bool
    {
        return $user->id === $listing->user_id;
    }

    public function delete(User $user, Listing $listing): bool
    {
        return $user->id === $listing->user_id;
    }

    public function manageImages(User $user, Listing $listing): bool
    {
        return $user->id === $listing->user_id;
    }
}
