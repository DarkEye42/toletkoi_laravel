<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Concerns\HandlesPaymentInitiation;
use App\Http\Controllers\Controller;
use App\Models\KoifindRequest;
use App\Payments\GatewayManager;
use App\Services\PaymentService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class KoiFindBountyController extends Controller
{
    use HandlesPaymentInitiation;

    public function checkout(
        Request $request,
        KoifindRequest $koifindRequest,
        PaymentService $payments,
        GatewayManager $gateways,
    ) {
        abort_unless(Schema::hasTable('koifind_requests'), 404);
        abort_unless((int) $koifindRequest->user_id === (int) $request->user()->id, 403);

        $validated = $request->validate([
            'gateway' => ['required', 'string', Rule::in(array_keys($gateways->available()))],
            'candidate_id' => ['nullable', 'integer'],
        ]);

        if (! empty($validated['candidate_id'])) {
            $candidate = $koifindRequest->candidates()->whereKey($validated['candidate_id'])->first();

            if ($candidate === null) {
                throw ValidationException::withMessages([
                    'candidate_id' => 'The selected candidate does not belong to this job.',
                ]);
            }
        }

        ['transaction' => $payment, 'initiation' => $initiation] = $payments->checkoutBounty(
            $request->user(),
            $koifindRequest,
            $validated['gateway'],
            $request->ip(),
        );

        return $this->paymentInitiationResponse($payment, $initiation);
    }
}
