<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\ContactUnlock;
use App\Models\CreditWallet;
use App\Models\Favorite;
use App\Models\Listing;
use App\Models\ListingStat;
use App\Models\SavedSearch;
use Illuminate\Support\Facades\Auth;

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
        $user->load('profile', 'activeSubscription.plan');

        $primaryRole = $user->getPrimaryRole();
        $perspective = in_array($primaryRole?->slug, self::HOST_SLUGS, true) ? 'host' : 'seeker';

        if ($perspective === 'host') {
            $myListingIds = Listing::where('user_id', $user->id)->pluck('id');

            $stats = [
                'active_listings' => Listing::where('user_id', $user->id)
                    ->published()->count(),
                'pending_listings' => Listing::where('user_id', $user->id)
                    ->where('status', 'pending')->count(),
                'total_views' => (int) ListingStat::whereIn('listing_id', $myListingIds)->sum('view_count'),
                'listing_contact_unlocks' => ContactUnlock::whereIn('lead_id', $myListingIds)->count(),
            ];

            $recentListings = Listing::where('user_id', $user->id)
                ->with(['images', 'propertyType'])
                ->latest()
                ->limit(5)
                ->get();

            $recentFavorites = collect();
        } else {
            $publishedFavorites = Favorite::where('user_id', $user->id)
                ->whereHas('listing', fn ($query) => $query->published());

            $stats = [
                'favorites_count' => (clone $publishedFavorites)->count(),
                'contact_unlocks' => ContactUnlock::where('user_id', $user->id)->count(),
                'saved_searches_count' => SavedSearch::where('user_id', $user->id)->count(),
                'credits_balance' => (float) (CreditWallet::where('user_id', $user->id)->value('balance') ?? 0),
                'owned_listings_count' => Listing::where('user_id', $user->id)->count(),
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
}
