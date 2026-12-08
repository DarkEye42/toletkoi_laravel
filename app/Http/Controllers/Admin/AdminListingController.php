<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Listing;
use App\Models\PropertyType;
use App\Notifications\ListingApprovedNotification;
use App\Services\ListingLifecycleService;
use App\Services\ListingService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class AdminListingController extends Controller
{
    public function __construct(
        protected ListingLifecycleService $lifecycleService,
    ) {}

    /**
     * Paginated listing queue with status and search filters.
     */
    public function index(Request $request)
    {
        $listings = Listing::query()
            ->with(['user', 'propertyType', 'division', 'district', 'area', 'images'])
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->input('status')))
            ->when($request->filled('property_type_id'), fn ($q) => $q->where('property_type_id', $request->input('property_type_id')))
            ->when($request->filled('q'), function ($q) use ($request) {
                $term = $request->input('q');
                $q->where(fn ($sub) => $sub
                    ->where('title', 'like', "%{$term}%")
                    ->orWhere('address', 'like', "%{$term}%"));
            })
            ->when($request->input('sort') === 'oldest', fn ($q) => $q->oldest(), fn ($q) => $q->latest())
            ->paginate(20)
            ->withQueryString();

        $propertyTypes = PropertyType::orderBy('name')->get();

        $counts = [
            'all' => Listing::count(),
            'pending' => Listing::where('status', 'pending')->count(),
            'active' => Listing::where('status', 'active')->count(),
            'rejected' => Listing::where('status', 'rejected')->count(),
            'expired' => Listing::where('status', 'expired')->count(),
        ];

        return view('admin.listings.index', compact('listings', 'propertyTypes', 'counts'));
    }

    /**
     * Full listing detail for moderation review.
     */
    public function show(Listing $listing)
    {
        $listing->load([
            'user', 'propertyType', 'propertySubtype', 'division', 'district',
            'area', 'images', 'features', 'stats', 'lifecycleEvents.actor', 'approvedBy',
        ]);

        return view('admin.listings.show', compact('listing'));
    }

    /**
     * Approve a listing and start a fresh publication window.
     */
    public function approve(Listing $listing)
    {
        $this->lifecycleService->approve($listing, request()->user());

        try {
            $listing->user->notify(new ListingApprovedNotification($listing));
        } catch (\Throwable $e) {
            // Notification delivery must never block moderation.
            Log::warning('Listing approval notification failed.', [
                'listing_id' => $listing->id,
                'error' => $e->getMessage(),
            ]);
        }

        return back()->with('success', "Listing \"{$listing->title}\" approved and published.");
    }

    /**
     * Reject a listing with a reason shown to the owner.
     */
    public function reject(Request $request, Listing $listing)
    {
        $validated = $request->validate([
            'rejection_reason' => ['required', 'string', 'max:500'],
        ]);

        $this->lifecycleService->reject($listing, $request->user(), $validated['rejection_reason']);

        return back()->with('success', "Listing \"{$listing->title}\" rejected.");
    }

    /**
     * Apply a moderation action to several listings at once.
     */
    public function bulk(Request $request)
    {
        $validated = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer', 'exists:listings,id'],
            'action' => ['required', 'in:approve,reject,feature,unfeature,delete'],
            'rejection_reason' => ['required_if:action,reject', 'nullable', 'string', 'max:500'],
        ]);

        $action = $validated['action'];
        $listings = Listing::whereIn('id', $validated['ids'])->get();
        $affected = 0;
        $skipped = 0;

        foreach ($listings as $listing) {
            if ($action === 'approve' && ! in_array($listing->status, ['pending', 'rejected', 'expired'], true)) {
                $skipped++;

                continue;
            }

            if ($action === 'reject' && $listing->status !== 'pending') {
                $skipped++;

                continue;
            }

            try {
                switch ($action) {
                    case 'approve':
                        $this->lifecycleService->approve($listing, $request->user());

                        try {
                            $listing->user?->notify(new ListingApprovedNotification($listing));
                        } catch (\Throwable $e) {
                            Log::warning('Listing approval notification failed.', [
                                'listing_id' => $listing->id,
                                'error' => $e->getMessage(),
                            ]);
                        }
                        break;

                    case 'reject':
                        $this->lifecycleService->reject($listing, $request->user(), $validated['rejection_reason']);
                        break;

                    case 'feature':
                        $listing->update([
                            'is_featured' => true,
                            'featured_until' => now()->addDays(30),
                        ]);
                        break;

                    case 'unfeature':
                        $listing->update([
                            'is_featured' => false,
                            'featured_until' => null,
                        ]);
                        break;

                    case 'delete':
                        app(ListingService::class)->deleteListing($listing);
                        break;
                }

                $affected++;
            } catch (\Throwable $e) {
                Log::warning('Bulk listing action failed.', [
                    'listing_id' => $listing->id,
                    'action' => $action,
                    'error' => $e->getMessage(),
                ]);
                $skipped++;
            }
        }

        $message = "{$affected} listing(s) updated.";
        if ($skipped > 0) {
            $message .= " {$skipped} skipped (not eligible).";
        }

        return back()->with('success', $message);
    }

    /**
     * Toggle the featured flag used for homepage promotion.
     */
    public function toggleFeatured(Listing $listing)
    {
        $featured = ! $listing->is_featured;

        $listing->update([
            'is_featured' => $featured,
            'featured_until' => $featured ? now()->addDays(30) : null,
        ]);

        return back()->with(
            'success',
            $featured
                ? "Listing \"{$listing->title}\" is now featured for 30 days."
                : "Listing \"{$listing->title}\" removed from featured."
        );
    }

    /**
     * Permanently delete a listing and its stored files.
     */
    public function destroy(Listing $listing)
    {
        $title = $listing->title;

        app(ListingService::class)->deleteListing($listing);

        return redirect()->route('admin.listings.index')
            ->with('success', "Listing \"{$title}\" deleted.");
    }
}
