<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class HomepageSection extends Model
{
    protected $fillable = ['key', 'title', 'content', 'is_active', 'sort_order'];

    protected $casts = [
        'content' => 'array',
        'is_active' => 'boolean',
    ];

    public static function getBlock(string $key, array $default = []): array
    {
        $row = static::where('key', $key)->where('is_active', true)->first();
        return $row?->content ?? $default;
    }
}
