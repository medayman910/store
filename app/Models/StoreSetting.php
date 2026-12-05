<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class StoreSetting extends Model
{
    protected $fillable = ['key', 'group', 'value'];

    public static function getValue(string $key, mixed $default = null): mixed
    {
        $all = Cache::remember('adrin_store_settings', 300, function () {
            return static::pluck('value', 'key')->toArray();
        });

        return array_key_exists($key, $all) && $all[$key] !== null ? $all[$key] : $default;
    }

    public static function setValue(string $key, mixed $value, string $group = 'general'): void
    {
        static::updateOrCreate(['key' => $key], ['value' => $value, 'group' => $group]);
        Cache::forget('adrin_store_settings');
    }

    public static function allAsMap(): array
    {
        return Cache::remember('adrin_store_settings', 300, function () {
            return static::pluck('value', 'key')->toArray();
        });
    }
}
