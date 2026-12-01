<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'slug', 'hex_code', 'status'])]
class ProductColour extends Model
{
    public function stocks(): HasMany
    {
        return $this->hasMany(ProductColourStock::class);
    }
}
