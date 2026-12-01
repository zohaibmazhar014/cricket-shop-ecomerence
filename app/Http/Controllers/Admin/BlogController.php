<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Blog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class BlogController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json([
            'blogs' => Blog::query()->latest()->get(),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $blog = Blog::query()->create($this->validated($request));
        $this->storeCoverImage($request, $blog);

        return response()->json(['blog' => $blog->fresh()], 201);
    }

    public function show(Blog $blog): JsonResponse
    {
        return response()->json(['blog' => $blog]);
    }

    public function update(Request $request, Blog $blog): JsonResponse
    {
        $blog->update($this->validated($request, $blog->id));

        if ($request->boolean('remove_cover_image')) {
            $this->deleteCoverImage($blog);
        }

        $this->storeCoverImage($request, $blog);

        return response()->json(['blog' => $blog->fresh()]);
    }

    public function destroy(Blog $blog): JsonResponse
    {
        $this->deleteCoverImage($blog);
        $blog->delete();

        return response()->json(['message' => 'Blog deleted successfully.']);
    }

    private function validated(Request $request, ?int $ignoreId = null): array
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255'],
            'category' => ['nullable', 'string', 'max:255'],
            'excerpt' => ['nullable', 'string', 'max:500'],
            'description' => ['nullable', 'string'],
            'read_time' => ['nullable', 'string', 'max:50'],
            'cover_image' => ['nullable', 'image', 'max:4096'],
            'remove_cover_image' => ['boolean'],
            'featured' => ['boolean'],
            'status' => ['required', 'in:draft,published,inactive'],
            'published_at' => ['nullable', 'date'],
        ]);
        $slug = filled($data['slug'] ?? null) ? Str::slug($data['slug']) : Str::slug($data['title']);

        if (Blog::query()->where('slug', $slug)->when($ignoreId, fn ($query) => $query->whereKeyNot($ignoreId))->exists()) {
            abort(response()->json(['message' => 'The slug has already been taken.'], 422));
        }

        return [
            'title' => $data['title'],
            'slug' => $slug,
            'category' => $data['category'] ?? null,
            'excerpt' => $data['excerpt'] ?? null,
            'description' => $data['description'] ?? null,
            'read_time' => $data['read_time'] ?? null,
            'featured' => $request->boolean('featured'),
            'status' => $data['status'],
            'published_at' => $data['published_at'] ?? null,
        ];
    }

    private function storeCoverImage(Request $request, Blog $blog): void
    {
        if (! $request->hasFile('cover_image')) {
            return;
        }

        $this->deleteCoverImage($blog);

        $path = $request->file('cover_image')->store('blogs', 'public');

        $blog->update([
            'cover_image_path' => $path,
            'cover_image_url' => Storage::disk('public')->url($path),
        ]);
    }

    private function deleteCoverImage(Blog $blog): void
    {
        if (! $blog->cover_image_path) {
            return;
        }

        Storage::disk('public')->delete($blog->cover_image_path);

        $blog->update([
            'cover_image_path' => null,
            'cover_image_url' => null,
        ]);
    }
}
