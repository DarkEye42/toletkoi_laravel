<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\VerificationType;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdminVerificationTypeController extends Controller
{
    public function index(Request $request): View
    {
        abort_unless($request->user()?->can('manage verification pricing'), 403);

        return view('admin.verification-types.index', [
            'types' => VerificationType::orderBy('kind')->orderBy('name')->get(),
        ]);
    }

    public function update(Request $request, VerificationType $verificationType): RedirectResponse
    {
        $validated = $request->validate([
            'price' => ['required', 'numeric', 'min:0', 'max:99999'],
            'is_active' => ['boolean'],
        ]);

        $verificationType->update($validated);

        return back()->with('success', 'Verification pricing updated.');
    }
}
