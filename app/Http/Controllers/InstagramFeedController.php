<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class InstagramFeedController extends Controller
{
    public function index(): JsonResponse
    {
        $handle = config('services.instagram.handle', 'ngsports04');
        $token = config('services.instagram.access_token');

        if (! $token) {
            return response()->json([
                'handle' => $handle,
                'posts' => [],
            ]);
        }

        $posts = Cache::remember("instagram_feed_{$handle}", now()->addMinutes(15), function () use ($token) {
            $response = Http::timeout(10)->get('https://graph.instagram.com/me/media', [
                'fields' => 'id,caption,media_type,media_url,permalink,thumbnail_url,timestamp,username',
                'limit' => 6,
                'access_token' => $token,
            ]);

            if (! $response->successful()) {
                return [];
            }

            return collect($response->json('data', []))
                ->take(6)
                ->map(fn (array $post) => [
                    'id' => $post['id'] ?? null,
                    'caption' => Str::limit($post['caption'] ?? 'Latest cricket update from ngsports04.', 90),
                    'media_type' => $post['media_type'] ?? null,
                    'media_url' => $post['media_url'] ?? null,
                    'thumbnail_url' => $post['thumbnail_url'] ?? null,
                    'permalink' => $post['permalink'] ?? 'https://www.instagram.com/ngsports04/',
                    'timestamp' => $post['timestamp'] ?? null,
                    'username' => $post['username'] ?? 'ngsports04',
                ])
                ->values();
        });

        return response()->json([
            'handle' => $handle,
            'posts' => $posts,
        ]);
    }
}
