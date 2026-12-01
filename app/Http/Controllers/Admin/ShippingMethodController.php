<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ShippingMethod;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class ShippingMethodController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json([
            'shipping_methods' => ShippingMethod::query()->latest()->get(),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $shippingMethod = ShippingMethod::query()->create($this->validated($request));

        return response()->json(['shipping_method' => $shippingMethod], 201);
    }

    public function show(ShippingMethod $shippingMethod): JsonResponse
    {
        return response()->json(['shipping_method' => $shippingMethod]);
    }

    public function update(Request $request, ShippingMethod $shippingMethod): JsonResponse
    {
        $shippingMethod->update($this->validated($request, $shippingMethod->id));

        return response()->json(['shipping_method' => $shippingMethod->fresh()]);
    }

    public function destroy(ShippingMethod $shippingMethod): JsonResponse
    {
        $shippingMethod->delete();

        return response()->json(['message' => 'Shipping method deleted successfully.']);
    }

    private function validated(Request $request, ?int $ignoreId = null): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'charge' => ['required', 'numeric', 'min:0'],
            'status' => ['required', 'in:active,inactive'],
        ]);
        $slug = filled($data['slug'] ?? null) ? Str::slug($data['slug']) : Str::slug($data['name']);

        if (ShippingMethod::query()->where('slug', $slug)->when($ignoreId, fn ($query) => $query->whereKeyNot($ignoreId))->exists()) {
            abort(response()->json(['message' => 'The slug has already been taken.'], 422));
        }

        return [...$data, 'slug' => $slug];
    }
}
