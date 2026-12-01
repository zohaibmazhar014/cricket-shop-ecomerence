<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\ProductImage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class ProductController extends Controller
{
    private const STATUSES = ['draft', 'active', 'inactive', 'out_of_stock', 'pending_review', 'scheduled', 'archived'];

    public function index(): JsonResponse
    {
        return response()->json([
            'products' => Product::query()
                ->with(['category:id,name,slug', 'images:id,product_id,url,sort_order'])
                ->latest()
                ->get(),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $product = Product::query()->create($this->validated($request));

        $this->storeImages($request, $product);
        $this->syncColourStocks($request, $product);
        $this->syncSizeStocks($request, $product);
        $this->syncWeightStocks($request, $product);

        return response()->json(['product' => $this->loadProduct($product)], 201);
    }

    public function show(Product $product): JsonResponse
    {
        return response()->json(['product' => $this->loadProduct($product)]);
    }

    public function update(Request $request, Product $product): JsonResponse
    {
        $product->update($this->validated($request, $product->id));

        $this->deleteImages($request, $product);
        $this->storeImages($request, $product);
        $this->syncColourStocks($request, $product);
        $this->syncSizeStocks($request, $product);
        $this->syncWeightStocks($request, $product);

        return response()->json(['product' => $this->loadProduct($product)]);
    }

    public function destroy(Product $product): JsonResponse
    {
        foreach ($product->images as $image) {
            Storage::disk('public')->delete($image->path);
        }

        $product->delete();

        return response()->json(['message' => 'Product deleted successfully.']);
    }

    private function validated(Request $request, ?int $ignoreId = null): array
    {
        $data = $request->validate([
            'product_category_id' => ['required', 'integer', Rule::exists('product_categories', 'id')],
            'title' => ['required', 'string', 'max:255'],
            'sku' => ['required', 'string', 'max:255', Rule::unique('products', 'sku')->ignore($ignoreId)],
            'short_description' => ['nullable', 'string'],
            'long_description' => ['nullable', 'string'],
            'price' => ['required', 'numeric', 'min:0'],
            'old_price' => ['nullable', 'numeric', 'min:0'],
            'featured' => ['boolean'],
            'new_arrival' => ['boolean'],
            'quantity' => ['required', 'integer', 'min:0'],
            'has_colours' => ['boolean'],
            'has_sizes' => ['boolean'],
            'has_weights' => ['boolean'],
            'seo_title' => ['nullable', 'string', 'max:255'],
            'seo_description' => ['nullable', 'string'],
            'seo_keywords' => ['nullable', 'string'],
            'status' => ['required', Rule::in(self::STATUSES)],
            'scheduled_at' => ['nullable', 'date'],
            'images' => ['array'],
            'images.*' => ['image', 'max:4096'],
            'remove_images' => ['array'],
            'remove_images.*' => ['integer', Rule::exists('product_images', 'id')],
            'colours' => ['array'],
            'colours.*.product_colour_id' => ['required_with:colours', 'integer', Rule::exists('product_colours', 'id')],
            'colours.*.quantity' => ['required_with:colours', 'integer', 'min:0'],
            'sizes' => ['array'],
            'sizes.*.product_size_id' => ['required_with:sizes', 'integer', Rule::exists('product_sizes', 'id')],
            'sizes.*.quantity' => ['required_with:sizes', 'integer', 'min:0'],
            'weights' => ['array'],
            'weights.*.product_weight_id' => ['required_with:weights', 'integer', Rule::exists('product_weights', 'id')],
            'weights.*.quantity' => ['required_with:weights', 'integer', 'min:0'],
        ]);
        $quantity = $request->boolean('has_colours')
            ? collect($data['colours'] ?? [])->sum(fn (array $colour) => (int) $colour['quantity'])
            : $data['quantity'];

        return [
            'product_category_id' => $data['product_category_id'],
            'title' => $data['title'],
            'sku' => $data['sku'],
            'short_description' => $data['short_description'] ?? null,
            'long_description' => $data['long_description'] ?? null,
            'price' => $data['price'],
            'quantity' => $quantity,
            'seo_title' => $data['seo_title'] ?? null,
            'seo_description' => $data['seo_description'] ?? null,
            'seo_keywords' => $data['seo_keywords'] ?? null,
            'status' => $data['status'],
            'featured' => $request->boolean('featured'),
            'new_arrival' => $request->boolean('new_arrival'),
            'has_colours' => $request->boolean('has_colours'),
            'has_sizes' => $request->boolean('has_sizes'),
            'has_weights' => $request->boolean('has_weights'),
            'old_price' => filled($data['old_price'] ?? null) ? $data['old_price'] : null,
            'scheduled_at' => filled($data['scheduled_at'] ?? null) ? $data['scheduled_at'] : null,
        ];
    }

    private function storeImages(Request $request, Product $product): void
    {
        foreach ($request->file('images', []) as $index => $image) {
            $path = $image->store('products', 'public');

            ProductImage::query()->create([
                'product_id' => $product->id,
                'path' => $path,
                'url' => Storage::disk('public')->url($path),
                'sort_order' => $product->images()->count() + $index,
            ]);
        }
    }

    private function deleteImages(Request $request, Product $product): void
    {
        $imageIds = collect($request->input('remove_images', []))->filter()->values();

        if ($imageIds->isEmpty()) {
            return;
        }

        $images = $product->images()->whereIn('id', $imageIds)->get();

        foreach ($images as $image) {
            Storage::disk('public')->delete($image->path);
            $image->delete();
        }
    }

    private function syncColourStocks(Request $request, Product $product): void
    {
        $product->colourStocks()->delete();

        if (! $request->boolean('has_colours')) {
            return;
        }

        foreach ($request->input('colours', []) as $colour) {
            $product->colourStocks()->create([
                'product_colour_id' => $colour['product_colour_id'],
                'quantity' => $colour['quantity'],
            ]);
        }
    }

    private function syncSizeStocks(Request $request, Product $product): void
    {
        $product->sizeStocks()->delete();

        if (! $request->boolean('has_sizes')) {
            return;
        }

        foreach ($request->input('sizes', []) as $size) {
            $product->sizeStocks()->create([
                'product_size_id' => $size['product_size_id'],
                'quantity' => $size['quantity'],
            ]);
        }
    }

    private function syncWeightStocks(Request $request, Product $product): void
    {
        $product->weightStocks()->delete();

        if (! $request->boolean('has_weights')) {
            return;
        }

        foreach ($request->input('weights', []) as $weight) {
            $product->weightStocks()->create([
                'product_weight_id' => $weight['product_weight_id'],
                'quantity' => $weight['quantity'],
            ]);
        }
    }

    private function loadProduct(Product $product): Product
    {
        return $product->fresh([
            'category:id,name,slug',
            'images:id,product_id,path,url,sort_order',
            'colourStocks.colour:id,name,slug,hex_code',
            'sizeStocks.size:id,name,slug,code',
            'weightStocks.weight:id,name,slug,value,unit',
        ]);
    }
}
