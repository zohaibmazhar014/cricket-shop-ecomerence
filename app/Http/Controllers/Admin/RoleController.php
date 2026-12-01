<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Role;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class RoleController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json([
            'roles' => Role::query()
                ->with('permissions:id,name,slug')
                ->latest()
                ->get(),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255', 'unique:roles,slug'],
            'permissions' => ['array'],
            'permissions.*' => ['integer', Rule::exists('permissions', 'id')],
        ]);
        $slug = filled($data['slug'] ?? null) ? Str::slug($data['slug']) : Str::slug($data['name']);

        if (Role::query()->where('slug', $slug)->exists()) {
            return response()->json(['message' => 'The slug has already been taken.'], 422);
        }

        $role = Role::query()->create([
            'name' => $data['name'],
            'slug' => $slug,
        ]);

        $role->permissions()->sync($data['permissions'] ?? []);
        $role->load('permissions:id,name,slug');

        return response()->json(['role' => $role], 201);
    }

    public function show(Role $role): JsonResponse
    {
        $role->load('permissions:id,name,slug');

        return response()->json(['role' => $role]);
    }

    public function update(Request $request, Role $role): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255'],
            'permissions' => ['array'],
            'permissions.*' => ['integer', Rule::exists('permissions', 'id')],
        ]);
        $slug = filled($data['slug'] ?? null) ? Str::slug($data['slug']) : Str::slug($data['name']);

        if (Role::query()->where('slug', $slug)->whereKeyNot($role->id)->exists()) {
            return response()->json(['message' => 'The slug has already been taken.'], 422);
        }

        $role->update([
            'name' => $data['name'],
            'slug' => $slug,
        ]);
        $role->permissions()->sync($data['permissions'] ?? []);
        $role->load('permissions:id,name,slug');

        return response()->json(['role' => $role]);
    }

    public function syncPermissions(Request $request, Role $role): JsonResponse
    {
        $data = $request->validate([
            'permissions' => ['array'],
            'permissions.*' => ['integer', Rule::exists('permissions', 'id')],
        ]);

        $role->permissions()->sync($data['permissions'] ?? []);
        $role->load('permissions:id,name,slug');

        return response()->json(['role' => $role]);
    }
}
