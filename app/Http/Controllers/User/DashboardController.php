<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\ContactUnlock;
use App\Models\CreditWallet;
use App\Models\Favorite;
use App\Models\Listing;
use App\Models\ListingStat;
use App\Models\SavedSearch;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;

class DashboardController extends Controller
{
    /**
     * Roles that get the property-management (host) dashboard.
     */
    protected const HOST_SLUGS = ['landlord', 'premium_landlord', 'agent'];

    /**
     * Show the dashboard for the user's current role perspective.
     *
     * Landlords and agents get a property-management view; tenants and renters
     * (and users without a role) get a property-search view.
     */
    public function index()
    {
        $user = Auth::user();
        if (Schema::hasTable('user_profiles')) {
            $user->load('profile');
            if (Schema::hasTable('subscriptions')) {
                $user->load('activeSubscription.plan');
            }
        }

        $primaryRole = $user->getPrimaryRole();
        $perspective = in_array($primaryRole?->slug, self::HOST_SLUGS, true) ? 'host' : 'seeker';

        if ($perspective === 'host') {
            $myListingIds = $this->getMyListingIds($user);

            $stats = [
                'active_listings' => $this->getActiveListingsCount($myListingIds, $user),
                'pending_listings' => $this->getPendingListingsCount($myListingIds, $user),
                'total_views' => $this->getTotalViewsCount($myListingIds),
                'listing_contact_unlocks' => $this->getListingContactUnlocksCount($myListingIds),
            ];

            $recentListings = $this->getRecentListings($user);

            $recentFavorites = collect();
        } else {
            $publishedFavorites = $this->getPublishedFavorites($user);

            $stats = [
                'favorites_count' => $this->getFavoritesCount($publishedFavorites),
                'contact_unlocks' => $this->getContactUnlocksCount($user),
                'saved_searches_count' => $this->getSavedSearchesCount($user),
                'credits_balance' => $this->getCreditsBalance($user),
                'owned_listings_count' => $this->getOwnedListingsCount($user),
            ];

            $recentListings = collect();

            $recentFavorites = (clone $publishedFavorites)
                ->with([
                    'listing.primaryImage',
                    'listing.propertyType',
                    'listing.propertySubtype',
                    'listing.area',
                    'listing.district',
                    'listing.division',
                ])
                ->latest()
                ->limit(5)
                ->get();
        }

        return view('dashboard.index', compact(
            'user',
            'stats',
            'recentListings',
            'recentFavorites',
            'perspective'
        ));
    }

    private function getMyListingIds($user): Collection
    {
        if (! Schema::hasTable('listings')) {
            return collect();
        }

        return Listing::where('user_id', $user->id)->pluck('id');
    }

    private function getActiveListingsCount(?Collection $myListingIds, $user): int
    {
        if (! $myListingIds) {
            return 0;
        }
        if (! Schema::hasTable('listings')) {
            return 0;
        }

        return Listing::where('user_id', $user->id)
            ->published()
            ->count();
    }

    private function getPendingListingsCount(?Collection $myListingIds, $user): int
    {
        if (! $myListingIds) {
            return 0;
        }
        if (! Schema::hasTable('listings')) {
            return 0;
        }

        return Listing::where('user_id', $user->id)
            ->where('status', 'pending')
            ->count();
    }

    private function getTotalViewsCount(?Collection $myListingIds): int
    {
        if (! $myListingIds) {
            return 0;
        }
        if (! Schema::hasTable('listing_stats')) {
            return 0;
        }

        return (int) ListingStat::whereIn('listing_id', $myListingIds)->sum('view_count');
    }

    private function getListingContactUnlocksCount(?Collection $myListingIds): int
    {
        if (! $myListingIds) {
            return 0;
        }
        if (! Schema::hasTable('contact_unlocks')) {
            return 0;
        }

        return ContactUnlock::whereIn('lead_id', $myListingIds)->count();
    }

    private function getRecentListings($user): Collection
    {
        if (! Schema::hasTable('listings')) {
            return collect();
        }

        return Listing::where('user_id', $user->id)
            ->with(['images', 'propertyType'])
            ->latest()
            ->limit(5)
            ->get();
    }

    private function getPublishedFavorites($user)
    {
        if (! Schema::hasTable('favorites')) {
            return collect();
        }
        if (! Schema::hasTable('listings')) {
            return collect();
        }

        return Favorite::where('user_id', $user->id)
            ->whereHas('listing', fn ($query) => $query->published());
    }

    private function getFavoritesCount($publishedFavorites): int
    {
        if (! $publishedFavorites) {
            return 0;
        }

        return (clone $publishedFavorites)->count();
    }

    private function getContactUnlocksCount($user): int
    {
        if (! Schema::hasTable('contact_unlocks')) {
            return 0;
        }

        return ContactUnlock::where('user_id', $user->id)->count();
    }

    private function getSavedSearchesCount($user): int
    {
        if (! Schema::hasTable('saved_searches')) {
            return 0;
        }

        return SavedSearch::where('user_id', $user->id)->count();
    }

    private function getCreditsBalance($user): float
    {
        if (! Schema::hasTable('credit_wallets')) {
            return 0;
        }

        return (float) (CreditWallet::where('user_id', $user->id)->value('balance') ?? 0);
    }

    private function getOwnedListingsCount($user): int
    {
        if (! Schema::hasTable('listings')) {
            return 0;
        }

        return Listing::where('user_id', $user->id)->count();
    }
}
