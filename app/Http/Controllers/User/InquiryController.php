<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\ContactUnlock;
use App\Models\Lead;
use App\Models\Listing;
use Illuminate\Support\Facades\Auth;

class InquiryController extends Controller
{
    /**
     * Show inquiries received by hosts or contacts unlocked by seekers.
     */
    public function index()
    {
        $user = Auth::user();
        $role = $user->getPrimaryRole();
        $isHost = in_array($role?->slug, ['landlord', 'premium_landlord', 'agent'], true)
            || Listing::where('user_id', $user->id)->exists();

        if ($isHost) {
            $listingIds = Listing::where('user_id', $user->id)->pluck('id');

            $unlocks = ContactUnlock::whereIn('lead_id', $listingIds)
                ->with([
                    'user',
                    'lead.primaryImage',
                    'lead.user',
                    'lead.propertyType',
                    'lead.propertySubtype',
                    'lead.area',
                    'lead.district',
                    'lead.division',
                ])
                ->latest()
                ->paginate(15);

            $leads = Lead::where('owner_id', $user->id)
                ->with(['listing', 'user'])
                ->latest()
                ->paginate(15);
        } else {
            $unlocks = ContactUnlock::where('user_id', $user->id)
                ->with([
                    'lead.primaryImage',
                    'lead.user',
                    'lead.propertyType',
                    'lead.propertySubtype',
                    'lead.area',
                    'lead.district',
                    'lead.division',
                ])
                ->latest()
                ->paginate(15);

            $leads = Lead::where('user_id', $user->id)
                ->with(['listing', 'owner'])
                ->latest()
                ->paginate(15);
        }

        return view('dashboard.inquiries.index', compact('isHost', 'unlocks', 'leads'));
    }
}
