<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Concerns\HandlesPaymentInitiation;
use App\Http\Controllers\Controller;
use App\Models\Listing;
use App\Models\User;
use App\Payments\GatewayManager;
use App\Services\PaymentService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ListingPromotionController extends Controller
{
    use HandlesPaymentInitiation;

    public function show(Request $request, Listing $listing, GatewayManager $gateways)
    {
        $this->authorizeOwner($request->user(), $listing);

        abort_if(
            $listing->promotions()->active()->exists(),
            422,
            'This listing already has an active promotion.'
        );

        return view('dashboard.listings.promote', [
            'listing' => $listing,
            'types' => config('promotions.types', []),
            'gateways' => $gateways->available(),
            'defaultGateway' => $gateways->defaultKey(),
        ]);
    }

    public function checkout(
        Request $request,
        Listing $listing,
        PaymentService $payments,
        GatewayManager $gateways,
    ) {
        $this->authorizeOwner($request->user(), $listing);

        $data = $request->validate([
            'type' => ['required', Rule::in(array_keys(config('promotions.types', [])))],
            'days' => ['required', 'integer'],
            'gateway' => ['required', 'string', Rule::in(array_keys($gateways->available()))],
        ]);

        $durations = config("promotions.types.{$data['type']}.durations", []);

        if (! array_key_exists($data['days'], $durations)) {
            throw ValidationException::withMessages([
                'days' => 'Invalid duration for this promotion type.',
            ]);
        }

        if ($listing->promotions()->active()->exists()) {
            throw ValidationException::withMessages([
                'promotion' => 'This listing already has an active promotion.',
            ]);
        }

        ['transaction' => $payment, 'initiation' => $initiation] = $payments->checkoutPromotion(
            $request->user(),
            $listing,
            $data['type'],
            (int) $data['days'],
            $data['gateway'],
            $request->ip(),
        );

        return $this->paymentInitiationResponse($payment, $initiation);
    }

    protected function authorizeOwner(User $user, Listing $listing): void
    {
        abort_unless((int) $user->id === (int) $listing->user_id, 403, 'You do not own this listing.');
    }
}
