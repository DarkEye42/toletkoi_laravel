<?php

namespace App\Http\Controllers;

use App\Models\JobOpening;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class CareerController extends Controller
{
    public function index(): View
    {
        return view('careers.index', [
            'openings' => Schema::hasTable('job_openings')
                ? JobOpening::published()->get()
                : collect(),
        ]);
    }

    public function show(string $opening): View
    {
        $opening = $this->resolveOpening($opening);

        abort_unless($opening->is_published, 404);

        return view('careers.show', compact('opening'));
    }

    public function apply(Request $request, string $opening): RedirectResponse
    {
        $opening = $this->resolveOpening($opening);

        abort_unless($opening->is_published, 404);
        abort_unless(Schema::hasTable('job_applications'), 404);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:160'],
            'phone' => ['nullable', 'string', 'max:30'],
            'cover_letter' => ['nullable', 'string', 'max:3000'],
            'resume' => ['nullable', 'file', 'mimes:pdf,doc,docx', 'max:5120'],
        ]);

        $resumePath = null;

        if ($request->hasFile('resume')) {
            $resumePath = $request->file('resume')->store('resumes', 'public');
        }

        $opening->applications()->create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'] ?? null,
            'cover_letter' => $validated['cover_letter'] ?? null,
            'resume_path' => $resumePath,
        ]);

        return back()->with('success', 'Application submitted. Thank you!');
    }

    private function resolveOpening(string $slug): JobOpening
    {
        abort_unless(Schema::hasTable('job_openings'), 404);

        return JobOpening::where('slug', $slug)->firstOrFail();
    }
}
