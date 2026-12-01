<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Permission;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class PermissionController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json([
            'permissions' => Permission::query()
                ->latest()
                ->get(['id', 'name', 'slug', 'created_at']),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255', 'unique:permissions,slug'],
        ]);
        $slug = filled($data['slug'] ?? null) ? Str::slug($data['slug']) : Str::slug($data['name']);

        if (Permission::query()->where('slug', $slug)->exists()) {
            return response()->json(['message' => 'The slug has already been taken.'], 422);
        }

        $permission = Permission::query()->create([
            'name' => $data['name'],
            'slug' => $slug,
        ]);

        return response()->json(['permission' => $permission], 201);
    }

    public function show(Permission $permission): JsonResponse
    {
        return response()->json(['permission' => $permission]);
    }

    public function update(Request $request, Permission $permission): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255'],
        ]);
        $slug = filled($data['slug'] ?? null) ? Str::slug($data['slug']) : Str::slug($data['name']);

        if (Permission::query()->where('slug', $slug)->whereKeyNot($permission->id)->exists()) {
            return response()->json(['message' => 'The slug has already been taken.'], 422);
        }

        $permission->update([
            'name' => $data['name'],
            'slug' => $slug,
        ]);

        return response()->json(['permission' => $permission]);
    }
}
