<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Color extends Model
{
    protected $fillable = ['name_fr', 'name_ar', 'hex_code', 'sort_order'];

    public function variants(): HasMany
    {
        return $this->hasMany(ProductVariant::class);
    }

    public function getName(string $locale = 'fr'): string
    {
        return $locale === 'ar' && $this->name_ar ? $this->name_ar : $this->name_fr;
    }
}
