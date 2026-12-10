<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\Listing;
use Illuminate\Http\Request;

class CompareController extends Controller
{
    public const SESSION_KEY = 'dashboard.compare';

    public const LIMIT = 4;

    /**
     * Show the saved comparison list.
     */
    public function index(Request $request)
    {
        $ids = collect($request->session()->get(self::SESSION_KEY, []))
            ->map(fn ($id) => (int) $id)
            ->filter()
            ->unique()
            ->values();

        $listings = Listing::published()
            ->with([
                'primaryImage',
                'propertyType',
                'propertySubtype',
                'area',
                'district',
                'division',
                'features',
                'stats',
            ])
            ->whereIn('id', $ids)
            ->get()
            ->sortBy(fn (Listing $listing) => $ids->search($listing->id))
            ->values();

        return view('dashboard.compare.index', compact('listings'));
    }

    /**
     * Add a published listing to the comparison.
     */
    public function add(Request $request, Listing $listing)
    {
        if (! $listing->isPublished()) {
            abort(404);
        }

        $ids = collect($request->session()->get(self::SESSION_KEY, []))
            ->map(fn ($id) => (int) $id)
            ->filter()
            ->unique()
            ->values();

        if ($ids->contains($listing->id)) {
            return back()->with('success', 'This property is already in your comparison.');
        }

        if ($ids->count() >= self::LIMIT) {
            return back()->with('error', 'You can compare up to '.self::LIMIT.' properties at a time.');
        }

        $ids->push($listing->id);
        $request->session()->put(self::SESSION_KEY, $ids->values()->all());

        return back()->with('success', 'Added to your comparison.');
    }

    /**
     * Remove one listing from the comparison.
     */
    public function remove(Request $request, Listing $listing)
    {
        $ids = collect($request->session()->get(self::SESSION_KEY, []))
            ->map(fn ($id) => (int) $id)
            ->reject(fn (int $id) => $id === $listing->id)
            ->values();

        $request->session()->put(self::SESSION_KEY, $ids->all());

        return back()->with('success', 'Removed from your comparison.');
    }

    /**
     * Clear the comparison list.
     */
    public function clear(Request $request)
    {
        $request->session()->forget(self::SESSION_KEY);

        return redirect()
            ->route('dashboard.compare.index')
            ->with('success', 'Comparison cleared.');
    }
}
