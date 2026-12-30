<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\PostOrderOptions;
use App\Http\Resources\PostListResource;
use App\Models\Tag;
use App\Services\PostListService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Laravel\Head\Facades\Head;

class TagController extends Controller
{
    public function show(Request $request, PostListService $postListService, int $id): Response
    {
        $tag = Tag::query()->findOrFail($id);

        Head::title($tag->name);

        $order = (PostOrderOptions::tryFrom($request->string('order')->value()) ?? PostOrderOptions::LATEST)->value;

        return Inertia::render('posts/Index', [
            'tag' => [
                'id'   => $tag->id,
                'name' => $tag->name,
            ],
            'posts'   => PostListResource::collection($postListService->getPaginatedPosts(tagId: $tag->id, order: $order)),
            'order'   => $order,
            'badge'   => '標籤：'.$tag->name,
            'sidebar' => Inertia::once(fn (): array => $postListService->getSidebarData()),
        ]);
    }
}
