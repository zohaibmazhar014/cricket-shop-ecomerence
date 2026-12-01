<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\ProductCategory;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProductBrowseController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $products = Product::query()
            ->with(['category:id,name,slug', 'images:id,product_id,url,sort_order'])
            ->whereIn('status', ['active', 'out_of_stock'])
            ->when($request->filled('category'), fn ($query) => $query->where('product_category_id', $request->integer('category')))
            ->when($request->filled('featured'), fn ($query) => $query->where('featured', $request->boolean('featured')))
            ->when($request->filled('new_arrival'), fn ($query) => $query->where('new_arrival', $request->boolean('new_arrival')))
            ->when($request->filled('min_price'), fn ($query) => $query->where('price', '>=', $request->input('min_price')))
            ->when($request->filled('max_price'), fn ($query) => $query->where('price', '<=', $request->input('max_price')))
            ->when($request->filled('search'), function ($query) use ($request) {
                $query->where(function ($query) use ($request) {
                    $query->where('title', 'like', '%'.$request->input('search').'%')
                        ->orWhere('sku', 'like', '%'.$request->input('search').'%');
                });
            })
            ->latest()
            ->get();

        return response()->json([
            'products' => $products,
            'categories' => ProductCategory::query()->where('status', 'active')->orderBy('name')->get(['id', 'name', 'slug', 'image_url']),
        ]);
    }

    public function show(Product $product): JsonResponse
    {
        abort_unless(in_array($product->status, ['active', 'out_of_stock'], true), 404);

        return response()->json([
            'product' => $product->load([
                'category:id,name,slug',
                'images:id,product_id,url,sort_order',
                'colourStocks.colour:id,name,slug,hex_code',
                'sizeStocks.size:id,name,slug,code',
                'weightStocks.weight:id,name,slug,value,unit',
            ]),
        ]);
    }
}
