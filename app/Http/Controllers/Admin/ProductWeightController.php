<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ProductWeight;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class ProductWeightController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json([
            'weights' => ProductWeight::query()->latest()->get(),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $weight = ProductWeight::query()->create($this->validated($request));

        return response()->json(['weight' => $weight], 201);
    }

    public function show(ProductWeight $productWeight): JsonResponse
    {
        return response()->json(['weight' => $productWeight]);
    }

    public function update(Request $request, ProductWeight $productWeight): JsonResponse
    {
        $productWeight->update($this->validated($request, $productWeight->id));

        return response()->json(['weight' => $productWeight->fresh()]);
    }

    public function destroy(ProductWeight $productWeight): JsonResponse
    {
        $productWeight->delete();

        return response()->json(['message' => 'Weight deleted successfully.']);
    }

    private function validated(Request $request, ?int $ignoreId = null): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255'],
            'value' => ['nullable', 'numeric', 'min:0'],
            'unit' => ['nullable', 'string', 'max:20'],
            'status' => ['required', 'in:active,inactive'],
        ]);
        $slug = filled($data['slug'] ?? null) ? Str::slug($data['slug']) : Str::slug($data['name']);

        if (ProductWeight::query()->where('slug', $slug)->when($ignoreId, fn ($query) => $query->whereKeyNot($ignoreId))->exists()) {
            abort(response()->json(['message' => 'The slug has already been taken.'], 422));
        }

        return [
            ...$data,
            'slug' => $slug,
            'value' => filled($data['value'] ?? null) ? $data['value'] : null,
            'unit' => filled($data['unit'] ?? null) ? $data['unit'] : null,
        ];
    }
}
