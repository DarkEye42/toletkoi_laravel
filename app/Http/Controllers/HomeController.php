<?php

namespace App\Http\Controllers;

use App\Models\Area;
use App\Models\BlogPost;
use App\Models\District;
use App\Models\Division;
use App\Models\Listing;
use App\Models\PropertyType;
use App\Models\Testimonial;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class HomeController extends Controller
{
    /**
     * Show the homepage.
     */
    public function index()
    {
        $featuredListings = Listing::with(['propertyType', 'area.district.division', 'images'])
            ->published()
            ->featured()
            ->limit(12)
            ->latest()
            ->get();

        $recentListings = Listing::with(['propertyType', 'area.district.division', 'images'])
            ->published()
            ->limit(12)
            ->latest()
            ->get();

        $propertyTypes = PropertyType::withCount('listings')
            ->whereHas('listings', fn ($q) => $q->published())
            ->get();

        $divisions = Division::withCount('listings')
            ->whereHas('listings', fn ($q) => $q->published())
            ->get();

        $popularAreas = Area::with(['district.division'])
            ->withCount(['listings' => fn ($q) => $q->published()])
            ->where(fn ($q) => $q->where('is_popular', true)
                ->orWhere('property_count', '>', 0)
                ->orWhereHas('listings', fn ($l) => $l->published()))
            ->orderByDesc('listings_count')
            ->orderByDesc('property_count')
            ->limit(12)
            ->get();

        $recentArticles = BlogPost::published()
            ->orderBy('published_at', 'desc')
            ->limit(4)
            ->get();

        $testimonials = collect();

        if (Schema::hasTable('testimonials')) {
            $testimonials = Testimonial::published()->limit(12)->get();
        }

        $jobFeed = collect();

        if (Schema::hasTable('koifind_requests')) {
            $jobFeed = DB::table('koifind_requests')
                ->where('status', 'pending')
                ->latest()
                ->limit(12)
                ->get()
                ->map(function ($job) {
                    $criteria = is_string($job->criteria ?? null) ? (json_decode($job->criteria, true) ?: []) : ($job->criteria ?? []);

                    return (object) [
                        'id' => $job->id,
                        'title' => trim(($criteria['bedrooms'] ?? '').' Room For '.ucfirst($criteria['type'] ?? $criteria['listing_type'] ?? 'Family')),
                        'need_from' => $job->preferred_date ? Carbon::parse($job->preferred_date)->format('F Y') : 'Anytime',
                        'budget' => $job->budget_max ?? $criteria['budget_max'] ?? $criteria['max_budget'] ?? null,
                    ];
                });
        }

        $categoryGroups = [
            ['title' => 'Family Homes', 'type' => 'family', 'query' => fn ($q) => $q->whereHas('propertyType', fn ($p) => $p->whereIn('slug', ['apartment', 'house']))],
            ['title' => 'Bachelor Rooms', 'type' => 'bachelor', 'query' => fn ($q) => $q->where(fn ($w) => $w->where('listing_type', 'shared')->orWhereHas('propertyType', fn ($p) => $p->where('slug', 'room')))],
            ['title' => 'Office Space', 'type' => 'office', 'query' => fn ($q) => $q->whereHas('propertyType', fn ($p) => $p->where('slug', 'office-space'))],
            ['title' => 'Sublet Homes', 'type' => 'sublet', 'query' => fn ($q) => $q->where('listing_type', 'sublet')],
            ['title' => 'Hostel Rooms', 'type' => 'hostel', 'query' => fn ($q) => $q->where(fn ($w) => $w->where('listing_type', 'shared')->orWhereHas('propertyType', fn ($p) => $p->where('slug', 'room')))],
        ];

        $recentByCategory = collect($categoryGroups)->map(function ($group) {
            return [
                'title' => $group['title'],
                'type' => $group['type'],
                'listings' => Listing::with(['propertyType', 'area.district.division', 'images'])
                    ->published()
                    ->where($group['query'])
                    ->latest()
                    ->limit(5)
                    ->get(),
            ];
        });

        $stats = [
            'total_listings' => Listing::published()->count(),
            'total_divisions' => Division::count(),
            'total_areas' => Area::count(),
            'years_experience' => max(1, (int) now()->year - 2016),
            'registered_users' => User::count(),
            'verified_listings' => Listing::published()->count(),
            'industry_experts' => User::whereHas('roles', fn ($q) => $q->whereIn('slug', ['agent', 'landlord', 'premium_landlord', 'property_manager', 'corporate']))
                ->orWhereHas('roles', fn ($q) => $q->whereIn('name', ['Agent', 'Landlord', 'Premium Landlord', 'Property Manager', 'Corporate']))
                ->count(),
        ];

        return view('home', compact(
            'featuredListings',
            'recentListings',
            'propertyTypes',
            'divisions',
            'popularAreas',
            'recentArticles',
            'testimonials',
            'jobFeed',
            'recentByCategory',
            'stats'
        ));
    }

    /**
     * Show listings for a division.
     */
    public function division(Division $division)
    {
        $districts = $division->districts()->withCount('listings')->get();

        $listings = Listing::with(['propertyType', 'area.district', 'images'])
            ->published()
            ->where('division_id', $division->id)
            ->latest()
            ->paginate(12);

        return view('pages.division', compact('division', 'districts', 'listings'));
    }

    /**
     * Show listings for a district.
     */
    public function district(Division $division, District $district)
    {
        $areas = $district->areas()->withCount('listings')->get();

        $listings = Listing::with(['propertyType', 'area', 'images'])
            ->published()
            ->where('district_id', $district->id)
            ->latest()
            ->paginate(12);

        return view('pages.district', compact('division', 'district', 'areas', 'listings'));
    }

    /**
     * Show listings for an area.
     */
    public function area(Division $division, District $district, Area $area)
    {
        $listings = Listing::with(['propertyType', 'images'])
            ->published()
            ->where('area_id', $area->id)
            ->latest()
            ->paginate(12);

        return view('pages.area', compact('division', 'district', 'area', 'listings'));
    }

    /**
     * Show listings by property type.
     */
    public function propertyType(PropertyType $propertyType)
    {
        $subtypes = $propertyType->subtypes()->withCount('listings')->get();

        $listings = Listing::with(['area.district.division', 'images'])
            ->published()
            ->where('property_type_id', $propertyType->id)
            ->latest()
            ->paginate(12);

        return view('pages.property-type', compact('propertyType', 'subtypes', 'listings'));
    }

    /**
     * AJAX endpoint for location search.
     */
    public function searchLocations(Request $request)
    {
        $query = $request->input('q', '');
        if (strlen($query) < 2) {
            return response()->json([]);
        }

        $areas = Area::where('name', 'like', "%{$query}%")
            ->limit(10)
            ->get(['id', 'name', 'name_bn', 'district_id'])
            ->map(fn ($a) => [
                'id' => $a->id,
                'name' => $a->name,
                'name_bn' => $a->name_bn,
                'type' => 'area',
                'district_name' => $a->district?->name,
            ]);

        $districts = District::where('name', 'like', "%{$query}%")
            ->limit(5)
            ->get(['id', 'name', 'division_id'])
            ->map(fn ($d) => [
                'id' => $d->id,
                'name' => $d->name,
                'type' => 'district',
            ]);

        $divisions = Division::where('name', 'like', "%{$query}%")
            ->limit(3)
            ->get(['id', 'name'])
            ->map(fn ($d) => [
                'id' => $d->id,
                'name' => $d->name,
                'type' => 'division',
            ]);

        return response()->json($areas->merge($districts)->merge($divisions)->values());
    }
}
