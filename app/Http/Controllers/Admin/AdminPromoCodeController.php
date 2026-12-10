<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PromoCode;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdminPromoCodeController extends Controller
{
    public function create(): View
    {
        return view('admin.promo-codes.create');
    }

    public function index(): View
    {
        $promoCodes = PromoCode::query()
            ->when(request()->filled('status'), fn ($q) => $q->where('is_active', request('status') === 'active'))
            ->latest()
            ->paginate(20);

        return view('admin.promo-codes.index', compact('promoCodes'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'max:40', 'regex:/^[A-Za-z0-9_-]+$/', 'unique:promo_codes,code'],
            'type' => ['required', 'in:percent,fixed'],
            'value' => ['required', 'numeric', 'min:0.01'],
            'applies_to' => ['required', 'array', 'min:1'],
            'applies_to.*' => ['in:credit_package,subscription'],
            'starts_at' => ['required', 'date'],
            'ends_at' => ['nullable', 'date', 'after:starts_at'],
            'per_user_limit' => ['required', 'integer', 'min:1'],
            'max_redemptions' => ['nullable', 'integer', 'min:1'],
        ]);

        $data['code'] = strtoupper($data['code']);
        $data['created_by'] = $request->user()->id;

        PromoCode::create($data);

        return back()->with('success', 'Promo code created.');
    }

    public function update(Request $request, string $promoCode): RedirectResponse
    {
        $promoCode = PromoCode::findOrFail($promoCode);

        $data = $request->validate([
            'type' => ['sometimes', 'required', 'in:percent,fixed'],
            'value' => ['sometimes', 'required', 'numeric', 'min:0.01'],
            'applies_to' => ['sometimes', 'required', 'array', 'min:1'],
            'applies_to.*' => ['in:credit_package,subscription'],
            'starts_at' => ['sometimes', 'required', 'date'],
            'ends_at' => ['nullable', 'date', 'after:starts_at'],
            'per_user_limit' => ['sometimes', 'required', 'integer', 'min:1'],
            'max_redemptions' => ['nullable', 'integer', 'min:1'],
        ]);

        $promoCode->update($data);

        return back()->with('success', 'Promo code updated.');
    }

    public function destroy(string $promoCode): RedirectResponse
    {
        $promoCode = PromoCode::findOrFail($promoCode);

        if ($promoCode->redemptions_count > 0) {
            $promoCode->is_active = false;
            $promoCode->save();

            return back()->with('success', 'Promo code deactivated.');
        }

        $promoCode->delete();

        return back()->with('success', 'Promo code deleted.');
    }
}
