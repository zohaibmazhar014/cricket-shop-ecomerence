<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

#[Fillable(['title', 'slug', 'category', 'excerpt', 'description', 'read_time', 'cover_image_path', 'cover_image_url', 'featured', 'status', 'published_at'])]
class Blog extends Model
{
    protected function casts(): array
    {
        return [
            'featured' => 'boolean',
            'published_at' => 'datetime',
        ];
    }

    protected function coverImageUrl(): Attribute
    {
        return Attribute::make(
            get: fn (?string $value) => $this->absoluteUrl($value),
        );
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
