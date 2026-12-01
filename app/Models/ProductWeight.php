<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'slug', 'value', 'unit', 'status'])]
class ProductWeight extends Model
{
    protected function casts(): array
    {
        return [
            'value' => 'decimal:2',
        ];
    }

    public function stocks(): HasMany
    {
        return $this->hasMany(ProductWeightStock::class);
    }
}
