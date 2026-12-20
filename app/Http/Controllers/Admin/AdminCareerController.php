<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\JobApplication;
use App\Models\JobOpening;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\View\View;

class AdminCareerController extends Controller
{
    public function index(): View
    {
        $this->ensureTableExists('job_openings');

        return view('admin.careers.index', [
            'openings' => JobOpening::orderBy('sort_order')->orderBy('id')->paginate(20),
        ]);
    }

    public function create(): View
    {
        return view('admin.careers.form', ['opening' => new JobOpening]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $data['slug'] = $this->uniqueSlug($data['title']);

        JobOpening::create($data);

        return redirect()->route('admin.careers.index')->with('success', 'Opening created.');
    }

    public function edit(JobOpening $opening): View
    {
        return view('admin.careers.form', compact('opening'));
    }

    public function update(Request $request, JobOpening $opening): RedirectResponse
    {
        $opening->update($this->validated($request));

        return redirect()->route('admin.careers.index')->with('success', 'Opening updated.');
    }

    public function destroy(JobOpening $opening): RedirectResponse
    {
        $opening->delete();

        return redirect()->route('admin.careers.index')->with('success', 'Opening deleted.');
    }

    public function applications(): View
    {
        $this->ensureTableExists('job_applications');

        return view('admin.careers.applications', [
            'applications' => JobApplication::with('jobOpening')->latest()->paginate(20),
        ]);
    }

    public function updateApplicationStatus(Request $request, JobApplication $application): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'in:pending,reviewed,hired,rejected'],
        ]);

        $application->update($validated);

        return back()->with('success', 'Application updated.');
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:160'],
            'department' => ['nullable', 'string', 'max:80'],
            'location' => ['nullable', 'string', 'max:80'],
            'type' => ['nullable', 'string', 'max:40'],
            'description' => ['required', 'string'],
            'requirements' => ['nullable', 'string'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
        ]);

        $data['is_published'] = $request->boolean('is_published');
        $data['sort_order'] = $data['sort_order'] ?? 0;

        return $data;
    }

    private function uniqueSlug(string $title): string
    {
        $slug = Str::slug($title);
        $original = $slug;
        $suffix = 2;

        while (JobOpening::where('slug', $slug)->exists()) {
            $slug = $original.'-'.$suffix++;
        }

        return $slug;
    }

    private function ensureTableExists(string $table): void
    {
        abort_unless(Schema::hasTable($table), 404);
    }
}
