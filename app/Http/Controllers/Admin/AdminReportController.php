<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ContactUnlock;
use App\Models\Lead;
use App\Models\Listing;
use App\Models\ListingView;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class AdminReportController extends Controller
{
    /**
     * Platform analytics: growth, engagement and content performance.
     * All figures are real aggregates over the configured period.
     */
    public function index()
    {
        $days = min(90, max(7, (int) request()->query('days', 30)));
        $since = now()->subDays($days - 1)->startOfDay();

        $overview = [
            'new_users' => User::where('created_at', '>=', $since)->count(),
            'new_listings' => Listing::where('created_at', '>=', $since)->count(),
            'listing_views' => ListingView::where('created_at', '>=', $since)->count(),
            'leads' => Lead::where('created_at', '>=', $since)->count(),
            'contact_unlocks' => ContactUnlock::where('created_at', '>=', $since)->count(),
        ];

        $userSeries = $this->dailySeries(User::class, $since, $days);
        $listingSeries = $this->dailySeries(Listing::class, $since, $days);
        $viewSeries = $this->dailySeries(ListingView::class, $since, $days);

        // Role distribution of the user base (spatie's model_has_roles pivot,
        // which is what assignRole() actually writes).
        $usersByRole = DB::table('model_has_roles')
            ->join('roles', 'roles.id', '=', 'model_has_roles.role_id')
            ->selectRaw('roles.name as role, COUNT(*) as total')
            ->groupBy('roles.name')
            ->orderByDesc('total')
            ->pluck('total', 'role');

        // Listings by status.
        $listingsByStatus = Listing::selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->orderByDesc('total')
            ->pluck('total', 'status');

        // Most viewed listings in the period.
        $topListings = Listing::query()
            ->with(['user', 'propertyType'])
            ->withCount(['views' => fn ($q) => $q->where('listing_views.created_at', '>=', $since)])
            ->orderByDesc('views_count')
            ->limit(10)
            ->get();

        // Most popular areas by listing count.
        $topAreas = DB::table('listings')
            ->join('areas', 'areas.id', '=', 'listings.area_id')
            ->selectRaw('areas.name as area, COUNT(*) as total')
            ->groupBy('areas.name')
            ->orderByDesc('total')
            ->limit(10)
            ->pluck('total', 'area');

        return view('admin.reports.index', compact(
            'days', 'overview', 'userSeries', 'listingSeries', 'viewSeries',
            'usersByRole', 'listingsByStatus', 'topListings', 'topAreas',
        ));
    }

    /**
     * Fill a zero-padded daily series for charting.
     */
    protected function dailySeries(string $model, $since, int $days)
    {
        $rows = $model::selectRaw('DATE(created_at) as day, COUNT(*) as total')
            ->where('created_at', '>=', $since)
            ->groupBy('day')
            ->pluck('total', 'day');

        return collect(range($days - 1, 0))->mapWithKeys(function ($daysAgo) use ($rows) {
            $date = now()->subDays($daysAgo)->toDateString();

            return [$date => (int) ($rows[$date] ?? 0)];
        });
    }
}
