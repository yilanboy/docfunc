<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Post;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SearchPostsController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $trimmed = trim($request->string('q')->value());

        if (mb_strlen($trimmed) < 2) {
            return response()->json([]);
        }

        $results = Post::search($trimmed)
            ->query(fn ($builder) => $builder->where('is_private', false)->select(['id', 'title', 'slug', 'excerpt']))
            ->take(10)
            ->get()
            ->map(fn (Post $post): array => [
                'id'             => $post->id,
                'title'          => $post->title,
                'excerpt'        => $post->excerpt,
                'link_with_slug' => $post->link_with_slug,
            ])
            ->values()
            ->all();

        return response()->json($results);
    }
}
