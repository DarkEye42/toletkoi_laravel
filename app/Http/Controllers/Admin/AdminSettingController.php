<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Division;
use App\Models\SiteSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AdminSettingController extends Controller
{
    public function index(): View
    {
        $settings = SiteSetting::getAll();
        $divisions = Division::orderBy('name')->get(['id', 'name']);

        return view('admin.settings.index', compact('settings', 'divisions'));
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'site_name' => ['required', 'string', 'max:120'],
            'site_tagline' => ['nullable', 'string', 'max:255'],
            'contact_email' => ['required', 'email', 'max:255'],
            'contact_phone' => ['nullable', 'string', 'max:30'],
            'contact_address' => ['nullable', 'string', 'max:255'],
            'default_listing_duration' => ['required', 'integer', 'min:1', 'max:365'],
            'listing_retention_days' => ['required', 'integer', 'min:7', 'max:365'],
            'contact_unlock_credits' => ['required', 'integer', 'min:0', 'max:500'],
            'max_images_per_listing' => ['required', 'integer', 'min:1', 'max:12'],
            'max_image_size_kb' => ['required', 'integer', 'min:256', 'max:10240'],
            'listing_approval_required' => ['nullable', 'boolean'],
            'default_locale' => ['required', 'in:en,bn'],
            'launch_division_id' => ['nullable', 'integer', 'exists:divisions,id'],
            'meta_title' => ['nullable', 'string', 'max:255'],
            'meta_description' => ['nullable', 'string', 'max:500'],
        ]);

        $map = [
            'site_name' => ['value' => $validated['site_name'], 'type' => 'text'],
            'site_tagline' => ['value' => $validated['site_tagline'] ?? '', 'type' => 'text'],
            'contact_email' => ['value' => $validated['contact_email'], 'type' => 'email'],
            'contact_phone' => ['value' => $validated['contact_phone'] ?? '', 'type' => 'text'],
            'contact_address' => ['value' => $validated['contact_address'] ?? '', 'type' => 'text'],
            'default_listing_duration' => ['value' => (string) $validated['default_listing_duration'], 'type' => 'number'],
            'listing_retention_days' => ['value' => (string) $validated['listing_retention_days'], 'type' => 'number'],
            'contact_unlock_credits' => ['value' => (string) $validated['contact_unlock_credits'], 'type' => 'number'],
            'max_images_per_listing' => ['value' => (string) $validated['max_images_per_listing'], 'type' => 'number'],
            'max_image_size_kb' => ['value' => (string) $validated['max_image_size_kb'], 'type' => 'number'],
            'listing_approval_required' => ['value' => $request->boolean('listing_approval_required') ? 'true' : 'false', 'type' => 'boolean'],
            'default_locale' => ['value' => $validated['default_locale'], 'type' => 'text'],
            'launch_division_id' => ['value' => isset($validated['launch_division_id']) ? (string) $validated['launch_division_id'] : '', 'type' => 'number'],
            'meta_title' => ['value' => $validated['meta_title'] ?? '', 'type' => 'text'],
            'meta_description' => ['value' => $validated['meta_description'] ?? '', 'type' => 'textarea'],
        ];

        $previous = SiteSetting::whereIn('key', array_keys($map))->pluck('value', 'key')->toArray();

        DB::transaction(function () use ($map, $previous, $request) {
            $lastSetting = null;
            foreach ($map as $key => $meta) {
                $lastSetting = SiteSetting::set($key, $meta['value'], $meta['type']);
            }

            if ($lastSetting) {
                AuditLog::log(
                    'settings.updated',
                    $lastSetting,
                    $previous,
                    array_map(fn ($m) => $m['value'], $map),
                    $request->user()->id
                );
            }
        });

        return back()->with('success', 'Platform settings updated.');
    }
}
