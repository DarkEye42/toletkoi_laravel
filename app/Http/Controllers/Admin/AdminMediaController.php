<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PropertyImage;
use App\Models\User;
use App\Services\ListingService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class AdminMediaController extends Controller
{
    public function __construct(
        protected ListingService $listingService,
    ) {}

    /**
     * Browse every listing image with search, owner filter and storage stats.
     */
    public function index(Request $request)
    {
        $images = PropertyImage::query()
            ->with(['listing.user'])
            ->whereHas('listing')
            ->when($request->filled('q'), function ($query) use ($request) {
                $term = $request->input('q');

                $query->where(fn ($sub) => $sub
                    ->where('original_name', 'like', "%{$term}%")
                    ->orWhereHas('listing', fn ($listing) => $listing->where('title', 'like', "%{$term}%")));
            })
            ->when($request->filled('owner_id'), fn ($query) => $query->whereHas(
                'listing',
                fn ($listing) => $listing->where('user_id', $request->integer('owner_id'))
            ))
            ->latest()
            ->paginate(24)
            ->withQueryString();

        $disk = Storage::disk('public');
        $orphanFiles = $this->orphanedFiles();

        $stats = [
            'count' => PropertyImage::count(),
            'bytes' => (int) PropertyImage::sum('size'),
            'disk_bytes' => collect($disk->allFiles('listings'))->sum(fn ($file) => $disk->size($file)),
            'orphan_count' => count($orphanFiles),
            'orphan_bytes' => collect($orphanFiles)->sum(fn ($file) => $disk->size($file)),
        ];

        $owners = User::query()
            ->whereHas('listings')
            ->orderBy('name')
            ->get(['id', 'name']);

        return view('admin.media.index', compact('images', 'stats', 'owners'));
    }

    /**
     * Delete one image record plus its full-size file and thumbnail.
     */
    public function destroy(PropertyImage $image)
    {
        $listing = $image->listing;

        if ($listing) {
            $this->listingService->deleteImage($listing, $image);
        } else {
            $paths = array_filter([$image->path, $image->thumbnail_path]);

            $image->delete();
            Storage::disk('public')->delete($paths);
        }

        return back()->with('success', 'Image deleted.');
    }

    /**
     * Remove files on disk that no property_images row references.
     */
    public function cleanOrphans()
    {
        $files = $this->orphanedFiles();
        $disk = Storage::disk('public');

        foreach ($files as $file) {
            $disk->delete($file);
        }

        $count = count($files);

        return back()->with(
            'success',
            $count > 0 ? "Deleted {$count} orphaned file(s)." : 'No orphaned files found.'
        );
    }

    /**
     * Files under listings/ that are not referenced by any image record.
     *
     * @return array<int, string>
     */
    protected function orphanedFiles(): array
    {
        $disk = Storage::disk('public');

        $known = PropertyImage::query()
            ->get(['path', 'thumbnail_path'])
            ->flatMap(fn (PropertyImage $image) => array_filter([$image->path, $image->thumbnail_path]))
            ->flip();

        return collect($disk->allFiles('listings'))
            ->reject(fn (string $file) => $known->has($file))
            ->values()
            ->all();
    }
}
