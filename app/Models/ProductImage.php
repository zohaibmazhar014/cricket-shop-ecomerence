<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

#[Fillable(['product_id', 'path', 'url', 'sort_order'])]
class ProductImage extends Model
{
    protected function url(): Attribute
    {
        return Attribute::make(
            get: fn (?string $value) => $this->absoluteUrl($value),
        );
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    private function absoluteUrl(?string $value): ?string
    {
        if (! $value) {
            return $value;
        }

        $path = parse_url($value, PHP_URL_PATH) ?: $value;

        if (Str::startsWith($path, '/storage/')) {
            return rtrim(config('app.url'), '/').$path;
        }

        if (Str::startsWith($value, ['http://', 'https://'])) {
            return $value;
        }

        return rtrim(config('app.url'), '/').'/'.ltrim($value, '/');
    }
}
