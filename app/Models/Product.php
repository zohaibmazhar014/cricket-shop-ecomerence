<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['product_category_id', 'title', 'sku', 'short_description', 'long_description', 'price', 'old_price', 'featured', 'new_arrival', 'quantity', 'has_colours', 'has_sizes', 'has_weights', 'seo_title', 'seo_description', 'seo_keywords', 'status', 'scheduled_at'])]
class Product extends Model
{
    use SoftDeletes;

    protected function casts(): array
    {
        return [
            'featured' => 'boolean',
            'new_arrival' => 'boolean',
            'has_colours' => 'boolean',
            'has_sizes' => 'boolean',
            'has_weights' => 'boolean',
            'price' => 'decimal:2',
            'old_price' => 'decimal:2',
            'scheduled_at' => 'datetime',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(ProductCategory::class, 'product_category_id');
    }

    public function images(): HasMany
    {
        return $this->hasMany(ProductImage::class)->orderBy('sort_order');
    }

    public function colourStocks(): HasMany
    {
        return $this->hasMany(ProductColourStock::class);
    }

    public function sizeStocks(): HasMany
    {
        return $this->hasMany(ProductSizeStock::class);
    }

    public function weightStocks(): HasMany
    {
        return $this->hasMany(ProductWeightStock::class);
    }
}
