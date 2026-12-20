<?php

namespace App\Http\Controllers;

use App\Exceptions\InsufficientCreditException;
use App\Models\ContactUnlock;
use App\Models\Favorite;
use App\Models\Listing;
use App\Models\ListingView;
use App\Models\User;
use App\Notifications\ContactUnlockedNotification;
use App\Services\CreditService;
use App\Services\FunnelRecorder;
use App\Services\KoifindWorkflowService;
use App\Services\ListingService;
use App\Services\SearchService;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ListingController extends Controller
{
    public function __construct(
        protected SearchService $searchService,
        protected CreditService $creditService,
        protected ListingService $listingService,
        protected KoifindWorkflowService $koifindWorkflow,
    ) {}

    /**
     * Show all listings.
     */
    public function index()
    {
        app(FunnelRecorder::class)->record('search');

        $listings = $this->searchService->search(request())->paginate(12);

        return view('listings.index', compact('listings'));
    }

    /**
     * Show a single listing detail page (legacy route binding).
     *
     * The public URL is handled by ListingUrlResolverController; this method is
     * kept for backward compatibility with any direct route/call and resolves
     * the listing by ID through the same canonical pipeline.
     */
    public function show(Request $request)
    {
        return app(\App\Http\Controllers\ListingUrlResolverController::class)($request);
    }

    /**
     * Render the listing detail page for an already-resolved, published listing.
     * Called by ListingUrlResolverController only when the request path is the
     * listing's current canonical URL.
     */
    public function render(Request $request, Listing $listing)
    {
        if (! $listing->isPublished()) {
            abort(404);
        }

        // The resolver already eager-loads these; keep the guard for any direct
        // caller that passes a bare model.
        $listing->loadMissing([
            'propertyType',
            'propertySubtype',
            'district.division',
            'area.district.division',
            'division',
            'images',
            'features',
            'stats',
            'user.profile',
        ]);

        $this->listingService->recordView($listing);

        // Track view
        ListingView::create([
            'listing_id' => $listing->id,
            'user_id' => Auth::id(),
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
        ]);

        app(FunnelRecorder::class)->record('listing_view', ['listing_id' => $listing->id]);

        $contactUnlocked = false;
        if (Auth::check()) {
            $contactUnlocked = ContactUnlock::where('user_id', Auth::id())
                ->where('lead_id', $listing->id)
                ->exists();
        }

        // Current favorite state so the "Save to Favorites" button renders
        // its actual saved/unsaved state instead of a static label.
        $isFavorited = false;
        if (Auth::check()) {
            $isFavorited = Favorite::where('user_id', Auth::id())
                ->where('listing_id', $listing->id)
                ->exists();
        }

        $relatedListings = $this->searchService->getRelated($listing);
        $unlockCost = $this->creditService->getUnlockCost();
        $walletBalance = Auth::check() ? $this->creditService->getBalance(Auth::user()) : null;
        $koifindRestriction = Auth::check()
            ? $this->koifindWorkflow->restrictedRequestForListing($listing, Auth::user())
            : null;

        $canonicalUrl = app(\App\Services\ListingUrlGenerator::class)->for($listing);

        return view('listings.show', compact('listing', 'contactUnlocked', 'isFavorited', 'relatedListings', 'unlockCost', 'walletBalance', 'koifindRestriction', 'canonicalUrl'));
    }

    /**
     * Unlock contact information for a listing.
     * AJAX endpoint - requires auth + verification.
     */
    public function unlockContact(Request $request, Listing $listing)
    {
        /** @var User $user */
        $user = Auth::user();
        abort_if(! $user, 401, 'Unauthenticated.');

        if (! $listing->isPublished()) {
            return response()->json([
                'success' => false,
                'message' => 'This listing is no longer available.',
            ], 404);
        }

        if (! $listing->contact_phone && ! $listing->contact_email) {
            return response()->json([
                'success' => false,
                'message' => 'This listing has no contact information available.',
            ], 422);
        }

        $koifindRestriction = $this->koifindWorkflow->restrictedRequestForListing($listing, $user);

        if ($koifindRestriction !== null && ! $this->creditService->hasUnlocked($user, $listing)) {
            return response()->json([
                'success' => false,
                'message' => KoifindWorkflowService::CONTACT_RESTRICTION_MESSAGE,
            ], 403);
        }

        try {
            $transaction = $this->creditService->deductForUnlock($user, $listing);
        } catch (InsufficientCreditException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
                'credits_needed' => $e->creditsNeeded,
                'credits_available' => $e->creditsAvailable,
            ], 402);
        } catch (\DomainException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 404);
        } catch (QueryException $e) {
            // Lost a race against a concurrent unlock; the unique index means
            // the contact is already available and no double charge occurred.
            if (! $this->creditService->hasUnlocked($user, $listing)) {
                throw $e;
            }

            $transaction = null;
        }

        if ($transaction !== null) {
            $user->notify(new ContactUnlockedNotification($user, $listing, $this->creditService->getUnlockCost()));
        }

        return response()->json([
            'success' => true,
            'message' => $transaction === null ? 'Contact already unlocked.' : 'Contact information unlocked successfully.',
            'credits_charged' => (int) ($transaction?->amount ?? 0),
            'contact' => [
                'name' => $listing->contact_name,
                'phone' => $listing->contact_phone,
                'email' => $listing->contact_email,
            ],
        ]);
    }
}
