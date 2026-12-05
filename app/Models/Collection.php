<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Collection extends Model
{
    protected $fillable = [
        'slug', 'name_fr', 'name_ar', 'description_fr', 'description_ar',
        'banner_image', 'sort_order', 'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function products(): HasMany
    {
        return $this->hasMany(Product::class)->orderBy('sort_order');
    }

    public function getName(string $locale = 'fr'): string
    {
        return $locale === 'ar' && $this->name_ar ? $this->name_ar : $this->name_fr;
    }
}
