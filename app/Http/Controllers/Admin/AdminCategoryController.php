<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PropertySubtype;
use App\Models\PropertyType;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AdminCategoryController extends Controller
{
    public function index(): View
    {
        $propertyTypes = PropertyType::query()
            ->with(['subtypes' => fn ($q) => $q->orderBy('sort_order')->orderBy('name')])
            ->withCount('listings')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        return view('admin.categories.index', compact('propertyTypes'));
    }

    public function storeType(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'name_bn' => ['required', 'string', 'max:100'],
            'icon' => ['nullable', 'string', 'max:60'],
            'description' => ['nullable', 'string', 'max:500'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:999'],
        ]);

        $slug = Str::slug($validated['name']);
        if (PropertyType::where('slug', $slug)->exists()) {
            return back()->withErrors(['name' => "A property category with slug \"{$slug}\" already exists."]);
        }

        PropertyType::create([
            'name' => $validated['name'],
            'name_bn' => $validated['name_bn'],
            'slug' => $slug,
            'icon' => $validated['icon'] ?? 'apartment',
            'description' => $validated['description'] ?? null,
            'sort_order' => (int) ($validated['sort_order'] ?? 0),
            'is_active' => true,
        ]);

        return back()->with('success', "Category \"{$validated['name']}\" added.");
    }

    public function updateType(Request $request, PropertyType $propertyType): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'name_bn' => ['required', 'string', 'max:100'],
            'icon' => ['nullable', 'string', 'max:60'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:999'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $propertyType->update([
            'name' => $validated['name'],
            'name_bn' => $validated['name_bn'],
            'icon' => $validated['icon'] ?? $propertyType->icon,
            'sort_order' => (int) ($validated['sort_order'] ?? $propertyType->sort_order),
            'is_active' => $request->boolean('is_active', $propertyType->is_active),
        ]);

        return back()->with('success', "Category \"{$propertyType->name}\" updated.");
    }

    public function toggleType(PropertyType $propertyType): RedirectResponse
    {
        $propertyType->update(['is_active' => !$propertyType->is_active]);

        return back()->with('success', "Category \"{$propertyType->name}\" " . ($propertyType->is_active ? 'activated' : 'deactivated') . '.');
    }

    public function storeSubtype(Request $request, PropertyType $propertyType): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'name_bn' => ['required', 'string', 'max:100'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:999'],
        ]);

        $baseSlug = Str::slug($validated['name']);
        $slug = $baseSlug;
        if (PropertySubtype::where('slug', $slug)->exists()) {
            $slug = $propertyType->slug . '-' . $baseSlug;
        }
        if (PropertySubtype::where('slug', $slug)->exists()) {
            return back()->withErrors(['name' => 'A subtype with this slug already exists.']);
        }

        PropertySubtype::create([
            'property_type_id' => $propertyType->id,
            'name' => $validated['name'],
            'name_bn' => $validated['name_bn'],
            'slug' => $slug,
            'sort_order' => (int) ($validated['sort_order'] ?? 0),
            'is_active' => true,
        ]);

        return back()->with('success', "Subtype \"{$validated['name']}\" added under {$propertyType->name}.");
    }

    public function toggleSubtype(PropertySubtype $propertySubtype): RedirectResponse
    {
        $propertySubtype->update(['is_active' => !$propertySubtype->is_active]);

        return back()->with('success', "Subtype \"{$propertySubtype->name}\" " . ($propertySubtype->is_active ? 'activated' : 'deactivated') . '.');
    }
}
