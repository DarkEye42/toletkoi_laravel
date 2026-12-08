<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\ListingView;
use Illuminate\Support\Facades\Auth;

class SearchHistoryController extends Controller
{
    /**
     * Show properties the authenticated user has viewed.
     */
    public function index()
    {
        $views = ListingView::where('user_id', Auth::id())
            ->whereHas('listing', fn ($query) => $query->published())
            ->with(['listing.primaryImage', 'listing.propertyType'])
            ->latest()
            ->paginate(20);

        return view('dashboard.search-history.index', compact('views'));
    }
}
