<?php

use App\Models\SiteSetting;
use Illuminate\Support\Facades\Cache;

if (!function_exists('setting')) {
    /**
     * Get a site setting value by key with optional default.
     * Usage: setting('site_name', 'ToLetKoi')
     */
    function setting(string $key, mixed $default = null): mixed
    {
        $settings = Cache::remember('site_settings_all', 3600, function () {
            try {
                return SiteSetting::pluck('value', 'key')->toArray();
            } catch (\Throwable) {
                return [];
            }
        });

        return $settings[$key] ?? $default;
    }
}
