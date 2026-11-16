<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CmsPage;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class AdminCmsPageController extends Controller
{
    /**
     * Static page list.
     */
    public function index()
    {
        $pages = CmsPage::ordered()->get();

        return view('admin.cms.index', compact('pages'));
    }

    public function create()
    {
        return view('admin.cms.create', ['page' => new CmsPage(['is_active' => true])]);
    }

    public function store(Request $request)
    {
        $validated = $this->validatePage($request);

        $page = CmsPage::create(array_merge($validated, [
            'slug' => $this->uniqueSlug($validated['title']),
        ]));

        return redirect()->route('admin.cms.edit', $page)
            ->with('success', "Page \"{$page->title}\" created.");
    }

    public function edit(CmsPage $page)
    {
        return view('admin.cms.edit', compact('page'));
    }

    public function update(Request $request, CmsPage $page)
    {
        $validated = $this->validatePage($request);

        $page->update($validated);

        return redirect()->route('admin.cms.edit', $page)
            ->with('success', "Page \"{$page->title}\" updated.");
    }

    /**
     * Activate/deactivate a page (deactivated pages 404 publicly).
     */
    public function toggleActive(CmsPage $page)
    {
        $page->update(['is_active' => ! $page->is_active]);

        return back()->with(
            'success',
            "Page \"{$page->title}\" ".($page->is_active ? 'activated' : 'deactivated').'.'
        );
    }

    public function destroy(CmsPage $page)
    {
        $title = $page->title;
        $page->delete();

        return redirect()->route('admin.cms.index')
            ->with('success', "Page \"{$title}\" deleted.");
    }

    protected function validatePage(Request $request): array
    {
        return $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'content' => ['required', 'string'],
            'meta_title' => ['nullable', 'string', 'max:255'],
            'meta_description' => ['nullable', 'string', 'max:500'],
            'is_active' => ['nullable', 'boolean'],
        ]);
    }

    protected function uniqueSlug(string $title): string
    {
        $base = Str::slug($title) ?: 'page';
        $slug = $base;
        $i = 2;
        while (CmsPage::where('slug', $slug)->exists()) {
            $slug = $base.'-'.$i++;
        }

        return $slug;
    }
}
