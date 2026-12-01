<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ProductColour;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class ProductColourController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json([
            'colours' => ProductColour::query()->latest()->get(),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $colour = ProductColour::query()->create($this->validated($request));

        return response()->json(['colour' => $colour], 201);
    }

    public function show(ProductColour $productColour): JsonResponse
    {
        return response()->json(['colour' => $productColour]);
    }

    public function update(Request $request, ProductColour $productColour): JsonResponse
    {
        $productColour->update($this->validated($request, $productColour->id));

        return response()->json(['colour' => $productColour->fresh()]);
    }

    public function destroy(ProductColour $productColour): JsonResponse
    {
        $productColour->delete();

        return response()->json(['message' => 'Colour deleted successfully.']);
    }

    private function validated(Request $request, ?int $ignoreId = null): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255'],
            'hex_code' => ['nullable', 'string', 'max:20'],
            'status' => ['required', 'in:active,inactive'],
        ]);
        $slug = filled($data['slug'] ?? null) ? Str::slug($data['slug']) : Str::slug($data['name']);

        if (ProductColour::query()->where('slug', $slug)->when($ignoreId, fn ($query) => $query->whereKeyNot($ignoreId))->exists()) {
            abort(response()->json(['message' => 'The slug has already been taken.'], 422));
        }

        return [...$data, 'slug' => $slug];
    }
}
