<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\MaintenanceRequest;
use App\Models\RentalAgreement;
use App\Models\RentPayment;
use App\Models\Tenant;
use Illuminate\Http\Request;

class TenantRentalController extends Controller
{
    /**
     * Show the authenticated tenant's current tenancy, rent and maintenance.
     */
    public function index(Request $request)
    {
        $user = $request->user();

        $activeAgreement = RentalAgreement::query()
            ->where('tenant_id', $user->id)
            ->where('status', 'active')
            ->where(function ($query) {
                $query->whereNull('end_date')
                    ->orWhere('end_date', '>=', now()->toDateString());
            })
            ->with([
                'listing.primaryImage',
                'listing.area.district',
                'landlord',
            ])
            ->latest('start_date')
            ->first();

        $agreements = RentalAgreement::where('tenant_id', $user->id)
            ->with('listing')
            ->latest('start_date')
            ->limit(5)
            ->get();

        $upcomingPayments = RentPayment::where('tenant_id', $user->id)
            ->whereIn('status', ['pending', 'late'])
            ->with('agreement.listing')
            ->orderBy('due_date')
            ->limit(6)
            ->get();

        $recentPayments = RentPayment::where('tenant_id', $user->id)
            ->where('status', 'paid')
            ->with('agreement.listing')
            ->latest('paid_at')
            ->limit(6)
            ->get();

        $tenantProfileIds = Tenant::where('user_id', $user->id)->pluck('id');

        $maintenanceRequests = MaintenanceRequest::whereIn('tenant_id', $tenantProfileIds)
            ->latest()
            ->limit(6)
            ->get();

        $totalPaid = RentPayment::where('tenant_id', $user->id)
            ->where('status', 'paid')
            ->sum('amount');

        return view('dashboard.rental.index', compact(
            'activeAgreement',
            'agreements',
            'upcomingPayments',
            'recentPayments',
            'maintenanceRequests',
            'totalPaid'
        ));
    }
}
