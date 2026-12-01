<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ProductCategory;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ProductCategoryController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json([
            'categories' => ProductCategory::query()->latest()->get(),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $this->validated($request);
        $category = ProductCategory::query()->create($data);
        $this->storeImage($request, $category);

        return response()->json(['category' => $category->fresh()], 201);
    }

    public function show(ProductCategory $productCategory): JsonResponse
    {
        return response()->json(['category' => $productCategory]);
    }

    public function update(Request $request, ProductCategory $productCategory): JsonResponse
    {
        $productCategory->update($this->validated($request, $productCategory->id));

        if ($request->boolean('remove_image')) {
            $this->deleteImage($productCategory);
        }

        $this->storeImage($request, $productCategory);

        return response()->json(['category' => $productCategory->fresh()]);
    }

    public function destroy(ProductCategory $productCategory): JsonResponse
    {
        $this->deleteImage($productCategory);
        $productCategory->delete();

        return response()->json(['message' => 'Category deleted successfully.']);
    }

    private function validated(Request $request, ?int $ignoreId = null): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'image' => ['nullable', 'image', 'max:4096'],
            'remove_image' => ['boolean'],
            'status' => ['required', 'in:active,inactive'],
        ]);
        $slug = filled($data['slug'] ?? null) ? Str::slug($data['slug']) : Str::slug($data['name']);

        if (ProductCategory::query()->where('slug', $slug)->when($ignoreId, fn ($query) => $query->whereKeyNot($ignoreId))->exists()) {
            abort(response()->json(['message' => 'The slug has already been taken.'], 422));
        }

        return [
            'name' => $data['name'],
            'slug' => $slug,
            'description' => $data['description'] ?? null,
            'status' => $data['status'],
        ];
    }

    private function storeImage(Request $request, ProductCategory $productCategory): void
    {
        if (! $request->hasFile('image')) {
            return;
        }

        $this->deleteImage($productCategory);

        $path = $request->file('image')->store('categories', 'public');

        $productCategory->update([
            'image_path' => $path,
            'image_url' => Storage::disk('public')->url($path),
        ]);
    }

    private function deleteImage(ProductCategory $productCategory): void
    {
        if (! $productCategory->image_path) {
            return;
        }

        Storage::disk('public')->delete($productCategory->image_path);

        $productCategory->update([
            'image_path' => null,
            'image_url' => null,
        ]);
    }
}
