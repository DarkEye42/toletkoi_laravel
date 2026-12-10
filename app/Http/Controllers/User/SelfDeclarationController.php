<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\SelfDeclaration;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class SelfDeclarationController extends Controller
{
    public function store(Request $request)
    {
        $user = Auth::user();

        $existing = SelfDeclaration::where('user_id', $user->id)->exists();

        if ($existing) {
            return back()->withErrors([
                'document' => 'You already have a self declaration on file.',
            ]);
        }

        $validated = $request->validate([
            'document' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
        ]);

        $file = $validated['document'];

        $path = $file->store('self-declarations/'.$user->id, 'local');

        SelfDeclaration::create([
            'user_id' => $user->id,
            'document_path' => $path,
            'status' => 'pending',
        ]);

        return back()->with('success', 'Self declaration submitted for review. It will be reviewed within 24-48 hours.');
    }
}
