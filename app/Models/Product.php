<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    protected $fillable = [
        'collection_id', 'slug', 'name_fr', 'name_ar', 'subtitle_fr', 'subtitle_ar',
        'description_fr', 'description_ar', 'story_fr', 'story_ar',
        'price', 'cost_price', 'dimensions_fr', 'dimensions_ar',
        'materials_fr', 'materials_ar', 'interior_fr', 'interior_ar',
        'functional_details_fr', 'functional_details_ar', 'care_fr', 'care_ar',
        'primary_image', 'secondary_image', 'gallery_images', 'video_url', 'hotspots',
        'is_featured', 'is_new', 'is_active', 'allow_preorder', 'preorder_note_fr', 'preorder_note_ar',
        'duo_offer_enabled', 'duo_offer_min_qty', 'duo_offer_percent',
        'meta_title', 'meta_description', 'sort_order',
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'cost_price' => 'decimal:2',
        'gallery_images' => 'array',
        'hotspots' => 'array',
        'is_featured' => 'boolean',
        'is_new' => 'boolean',
        'is_active' => 'boolean',
        'allow_preorder' => 'boolean',
        'duo_offer_enabled' => 'boolean',
        'duo_offer_min_qty' => 'integer',
        'duo_offer_percent' => 'decimal:2',
    ];

    public function collection(): BelongsTo
    {
        return $this->belongsTo(Collection::class);
    }

    public function variants(): HasMany
    {
        return $this->hasMany(ProductVariant::class);
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class)->where('is_approved', true);
    }

    public function visits(): HasMany
    {
        return $this->hasMany(PageVisit::class);
    }

    public function getTotalStockAttribute(): int
    {
        return (int) $this->variants->where('is_active', true)->sum('stock_quantity');
    }

    public function getInStockAttribute(): bool
    {
        return $this->total_stock > 0;
    }

    public function localized(string $field, string $locale = 'fr'): ?string
    {
        $ar = $this->{"{$field}_ar"} ?? null;
        $fr = $this->{"{$field}_fr"} ?? null;
        return ($locale === 'ar' && filled($ar)) ? $ar : $fr;
    }

    public function imageUrl(?string $path): string
    {
        if (! $path) {
            return asset('images/adrin/adrin-classic.jpg');
        }
        if (str_starts_with($path, 'http') || str_starts_with($path, '/')) {
            return $path;
        }
        if (str_starts_with($path, 'images/')) {
            return asset($path);
        }
        return asset('storage/' . $path);
    }
}
