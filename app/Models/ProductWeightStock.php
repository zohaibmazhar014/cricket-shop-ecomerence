<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['product_id', 'product_weight_id', 'quantity'])]
class ProductWeightStock extends Model
{
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function weight(): BelongsTo
    {
        return $this->belongsTo(ProductWeight::class, 'product_weight_id');
    }
}
