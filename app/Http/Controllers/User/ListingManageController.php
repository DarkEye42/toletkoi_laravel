<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Http\Requests\ListingRequest;
use App\Models\ActivityLog;
use App\Models\Division;
use App\Models\Listing;
use App\Models\PropertyImage;
use App\Models\PropertyType;
use App\Services\ImageService;
use App\Services\ListingLifecycleService;
use App\Services\ListingService;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;

class ListingManageController extends Controller
{
    public function __construct(
        protected ListingService $listingService,
        protected ListingLifecycleService $lifecycleService,
    ) {}

    /**
     * Show user's listings.
     */
    public function index(Request $request)
    {
        $query = Listing::where('user_id', Auth::id())->with([
            'images',
            'stats',
            'promotions' => fn ($query) => $query->active(),
        ]);

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $listings = $query->latest()->paginate(10);

        return view('dashboard.listings.index', compact('listings'));
    }

    /**
     * Show create listing form.
     */
    public function create()
    {
        $propertyTypes = PropertyType::with('subtypes')->orderBy('name')->get();
        $divisions = Division::orderBy('name')->get();
        $maxImages = $this->listingService->maxImagesFor(Auth::user());

        return view('dashboard.listings.create', compact('propertyTypes', 'divisions', 'maxImages'));
    }

    /**
     * Store a new listing.
     */
    public function store(ListingRequest $request)
    {
        $validated = $request->validated();

        // validated() returns scalar input only, so uploaded files must be
        // pulled from the request explicitly or the ListingService never
        // receives them and no images are ever stored.
        $validated['images'] = $this->uploadedImages($request);

        $listing = $this->listingService->createListing(Auth::user(), $validated);

        ActivityLog::log('listing_created', "Listing created: {$listing->title}.", $listing);

        return redirect()->route('dashboard.listings.index')
            ->with('success', $listing->status === 'active'
                ? 'Listing created successfully and published!'
                : 'Listing created successfully! It will be visible after admin approval.');
    }

    /**
     * Collect the validated image uploads from the request.
     *
     * @return array<int, UploadedFile>
     */
    protected function uploadedImages(ListingRequest $request): array
    {
        $files = $request->file('images') ?? [];

        return array_values(array_filter(
            is_array($files) ? $files : [$files],
            fn ($file) => $file instanceof UploadedFile && $file->isValid()
        ));
    }

    /**
     * Show owner preview of a listing.
     */
    public function show(Listing $listing)
    {
        $this->authorize('view', $listing);

        $listing->load([
            'propertyType', 'propertySubtype', 'division', 'district',
            'area', 'images', 'features', 'stats', 'lifecycleEvents.actor',
        ]);

        return view('dashboard.listings.show', compact('listing'));
    }

    /**
     * Show edit listing form.
     */
    public function edit(Listing $listing)
    {
        $this->authorize('update', $listing);

        abort_if($listing->status === 'archived', 403, 'Archived listings can no longer be edited.');

        $listing->load(['images', 'features']);
        $propertyTypes = PropertyType::with('subtypes')->orderBy('name')->get();
        $divisions = Division::orderBy('name')->get();
        $districts = $listing->division ? $listing->division->districts()->orderBy('name')->get() : collect();
        $areas = $listing->district ? $listing->district->areas()->orderBy('name')->get() : collect();

        return view('dashboard.listings.edit', compact('listing', 'propertyTypes', 'divisions', 'districts', 'areas'));
    }

    /**
     * Update a listing.
     */
    public function update(ListingRequest $request, Listing $listing)
    {
        $this->authorize('update', $listing);

        abort_if($listing->status === 'archived', 403, 'Archived listings can no longer be edited.');

        $previousStatus = $listing->status;
        $validated = $request->validated();

        // Files are not part of validated() output; merge them in so
        // ListingService::updateListing() can store new images.
        $validated['images'] = $this->uploadedImages($request);

        $this->listingService->updateListing($listing, $validated);

        $needsReview = $this->lifecycleService->approvalRequired()
            && in_array($previousStatus, ['active', 'rejected', 'expired', 'inactive'], true);
        if ($needsReview) {
            $this->lifecycleService->submitForReview($listing->refresh(), Auth::user(), 'owner_edit');
        }

        ActivityLog::log('listing_updated', "Listing updated: {$listing->title}.", $listing);

        return redirect()->route('dashboard.listings.index')
            ->with('success', $needsReview
                ? 'Listing updated and submitted for moderation.'
                : 'Listing updated successfully!');
    }

    /**
     * Delete a listing.
     */
    public function destroy(Listing $listing)
    {
        $this->authorize('delete', $listing);

        $title = $listing->title;
        $this->listingService->deleteListing($listing);

        ActivityLog::log('listing_archived', "Listing archived: {$title}.", $listing);

        return redirect()->route('dashboard.listings.index')
            ->with('success', 'Listing deleted successfully!');
    }

    /**
     * Duplicate a listing.
     */
    public function duplicate(Listing $listing)
    {
        $this->authorize('update', $listing);

        $this->listingService->duplicateListing($listing, Auth::user());

        return redirect()->route('dashboard.listings.index')
            ->with('success', 'Listing duplicated as a new draft!');
    }

    /**
     * Ask for a fresh publication cycle on an expired/rejected listing.
     */
    public function reactivate(Listing $listing)
    {
        $this->authorize('update', $listing);

        if (! $listing->canBeReactivated()) {
            return back()->withErrors([
                'listing' => 'Only expired, inactive or rejected listings can be reactivated.',
            ]);
        }

        $this->lifecycleService->requestReactivation($listing, Auth::user());

        return redirect()->route('dashboard.listings.index')
            ->with('success', 'Listing submitted for review. It will be published for another 30 days once approved.');
    }

    /**
     * Add more images to an existing listing gallery.
     */
    public function addImages(Request $request, Listing $listing)
    {
        $this->authorize('manageImages', $listing);

        $request->validate([
            'images' => ['required', 'array', 'max:'.$this->listingService->maxImagesFor($request->user())],
            'images.*' => ['image', 'mimes:jpeg,png,jpg,gif,webp', 'max:'.app(ImageService::class)->maxFileKilobytes()],
        ]);

        $this->listingService->addImages($listing, $this->uploadedImages($request));

        return back()->with('success', 'Images uploaded successfully.');
    }

    public function deleteImage(Listing $listing, PropertyImage $image)
    {
        $this->authorize('manageImages', $listing);

        $this->listingService->deleteImage($listing, $image);

        return back()->with('success', 'Image deleted.');
    }

    public function setPrimaryImage(Listing $listing, PropertyImage $image)
    {
        $this->authorize('manageImages', $listing);

        $this->listingService->setPrimaryImage($listing, $image);

        return back()->with('success', 'Primary image updated.');
    }

    public function reorderImages(Request $request, Listing $listing)
    {
        $this->authorize('manageImages', $listing);

        $validated = $request->validate([
            'image_ids' => ['required', 'array'],
            'image_ids.*' => ['integer'],
        ]);

        $this->listingService->reorderImages($listing, $validated['image_ids']);

        return back()->with('success', 'Image order updated.');
    }
}
