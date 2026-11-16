<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\Listing;
use App\Models\Favorite;
use App\Models\ContactUnlock;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class DashboardController extends Controller
{
    /**
     * Show the user dashboard.
     */
    public function index()
    {
        $user = Auth::user();
        $user->load('profile', 'activeSubscription.plan');

        $myListingIds = Listing::where('user_id', $user->id)->pluck('id');

        $stats = [
            'total_listings' => $myListingIds->count(),
            'active_listings' => Listing::where('user_id', $user->id)
                ->published()->count(),
            'pending_listings' => Listing::where('user_id', $user->id)
                ->where('status', 'pending')->count(),
            'expired_listings' => Listing::where('user_id', $user->id)
                ->where('status', 'expired')->count(),
            'rejected_listings' => Listing::where('user_id', $user->id)
                ->where('status', 'rejected')->count(),
            'total_views' => (int) \App\Models\ListingStat::whereIn('listing_id', $myListingIds)->sum('view_count'),
            'listing_contact_unlocks' => ContactUnlock::whereIn('lead_id', $myListingIds)->count(),
            'favorites_count' => Favorite::where('user_id', $user->id)->count(),
            'contact_unlocks' => ContactUnlock::where('user_id', $user->id)->count(),
        ];

        $recentListings = Listing::where('user_id', $user->id)
            ->with('images')
            ->latest()
            ->limit(5)
            ->get();

        return view('dashboard.index', compact('user', 'stats', 'recentListings'));
    }
}
