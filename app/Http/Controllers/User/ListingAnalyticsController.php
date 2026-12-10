<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\ContactUnlock;
use App\Models\Favorite;
use App\Models\Lead;
use App\Models\Listing;

class ListingAnalyticsController extends Controller
{
    /**
     * Show traffic and engagement analytics for one owned listing.
     */
    public function show(Listing $listing)
    {
        $listing->load([
            'primaryImage',
            'propertyType',
            'propertySubtype',
            'area.district.division',
            'stats',
            'promotions' => fn ($query) => $query->active(),
        ]);

        $stat = $listing->stats;

        $stats = [
            'views' => (int) ($stat?->view_count ?? $listing->views()->count()),
            'unique_viewers' => $listing->views()->whereNotNull('user_id')->distinct()->count('user_id'),
            'favorites' => Favorite::where('listing_id', $listing->id)->count(),
            'leads' => Lead::where('listing_id', $listing->id)->count(),
            'contact_unlocks' => ContactUnlock::where('lead_id', $listing->id)->count(),
            'last_viewed_at' => $stat?->last_viewed_at,
        ];

        $viewsByDay = $listing->views()
            ->where('created_at', '>=', now()->subDays(13)->startOfDay())
            ->selectRaw('DATE(created_at) as day, COUNT(*) as total')
            ->groupBy('day')
            ->pluck('total', 'day');

        $chart = collect(range(13, 0))->map(function (int $daysAgo) use ($viewsByDay) {
            $date = now()->subDays($daysAgo);

            return [
                'date' => $date->toDateString(),
                'label' => $date->format('M j'),
                'count' => (int) ($viewsByDay[$date->toDateString()] ?? 0),
            ];
        });

        $peakViews = max(1, (int) $chart->max('count'));
        $activePromotion = $listing->promotions->first();
        $recentLeads = Lead::where('listing_id', $listing->id)
            ->with('user')
            ->latest()
            ->limit(5)
            ->get();

        return view('dashboard.listings.analytics', compact(
            'listing',
            'stats',
            'chart',
            'peakViews',
            'activePromotion',
            'recentLeads'
        ));
    }
}
