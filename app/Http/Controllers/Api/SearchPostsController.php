<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\SearchPostResource;
use App\Models\Post;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class SearchPostsController extends Controller
{
    public function __invoke(Request $request): AnonymousResourceCollection|JsonResponse
    {
        $trimmed = trim($request->string('q')->value());

        if (mb_strlen($trimmed) < 2) {
            return response()->json([]);
        }

        $posts = Post::search($trimmed)
            ->query(fn ($builder) => $builder->where('is_private', false)->select(['id', 'title', 'slug', 'excerpt']))
            ->take(10)
            ->get();

        return SearchPostResource::collection($posts);
    }
}
