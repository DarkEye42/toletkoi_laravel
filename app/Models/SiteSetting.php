<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class SiteSetting extends Model
{
    use HasFactory;

    protected static function booted(): void
    {
        $flush = static fn () => Cache::forget('site_settings_all');
        static::saved($flush);
        static::deleted($flush);
    }

    protected $fillable = [
        'key',
        'value',
        'type',
    ];

    protected $casts = [
        //
    ];

    // Helpers
    public static function get($key, $default = null)
    {
        $setting = static::where('key', $key)->first();

        return $setting ? $setting->value : $default;
    }

    public static function set($key, $value, $type = 'text')
    {
        return static::updateOrCreate(
            ['key' => $key],
            [
                'value' => $value,
                'type' => $type,
            ]
        );
    }

    public static function getAll()
    {
        return static::pluck('value', 'key')->toArray();
    }
}
