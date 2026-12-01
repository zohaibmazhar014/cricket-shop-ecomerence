<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ProductSize;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class ProductSizeController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json([
            'sizes' => ProductSize::query()->latest()->get(),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $size = ProductSize::query()->create($this->validated($request));

        return response()->json(['size' => $size], 201);
    }

    public function show(ProductSize $productSize): JsonResponse
    {
        return response()->json(['size' => $productSize]);
    }

    public function update(Request $request, ProductSize $productSize): JsonResponse
    {
        $productSize->update($this->validated($request, $productSize->id));

        return response()->json(['size' => $productSize->fresh()]);
    }

    public function destroy(ProductSize $productSize): JsonResponse
    {
        $productSize->delete();

        return response()->json(['message' => 'Size deleted successfully.']);
    }

    private function validated(Request $request, ?int $ignoreId = null): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255'],
            'code' => ['nullable', 'string', 'max:50'],
            'status' => ['required', 'in:active,inactive'],
        ]);
        $slug = filled($data['slug'] ?? null) ? Str::slug($data['slug']) : Str::slug($data['name']);

        if (ProductSize::query()->where('slug', $slug)->when($ignoreId, fn ($query) => $query->whereKeyNot($ignoreId))->exists()) {
            abort(response()->json(['message' => 'The slug has already been taken.'], 422));
        }

        return [...$data, 'slug' => $slug];
    }
}
