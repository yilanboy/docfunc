<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\PostOrderOptions;
use App\Models\Link;
use App\Models\Post;
use App\Models\Tag;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Cache;

class PostListService
{
    /**
     * @return LengthAwarePaginator<int, Post>
     */
    public function getPaginatedPosts(
        ?int $categoryId = null,
        ?int $tagId = null,
        string $order = PostOrderOptions::LATEST->value,
    ): LengthAwarePaginator {
        return Post::query()
            ->select(['id', 'category_id', 'user_id', 'title', 'excerpt', 'slug', 'created_at', 'updated_at'])
            ->withCount('tags')
            ->when($categoryId, fn ($query) => $query->where('category_id', $categoryId))
            ->when($tagId, fn ($query) => $query->whereHas('tags', fn ($subQuery) => $subQuery->where('tag_id', $tagId)))
            ->where('is_private', false)
            ->withOrder($order)
            ->with(['user:id,name', 'category:id,icon,name', 'tags:id,name'])
            ->paginate(10)
            ->onEachSide(1)
            ->withQueryString();
    }

    /**
     * @return array{
     *     popularTags: list<array{id: int, name: string, posts_count: int}>,
     *     links: list<array{id: int, title: string, url: string}>,
     *     feedUrl: string
     * }
     */
    public function getSidebarData(): array
    {
        /** @var list<array{id: int, name: string, posts_count: int}> $popularTags */
        $popularTags = Cache::remember('popularTags', now()->addDay(), function (): array {
            return Tag::query()
                ->withCount('posts')
                ->orderByDesc('posts_count')
                ->limit(20)
                ->get(['id', 'name'])
                ->map(fn (Tag $tag): array => [
                    'id'          => $tag->id,
                    'name'        => $tag->name,
                    'posts_count' => (int) ($tag->posts_count ?? 0),
                ])
                ->values()
                ->all();
        });

        /** @var list<array{id: int, title: string, url: string}> $links */
        $links = Cache::remember('links', now()->addDay(), function (): array {
            return Link::query()
                ->get(['id', 'title', 'url'])
                ->map(fn (Link $link): array => [
                    'id'    => $link->id,
                    'title' => $link->title,
                    'url'   => $link->url,
                ])
                ->values()
                ->all();
        });

        return [
            'popularTags' => $popularTags,
            'links'       => $links,
            'feedUrl'     => route('feeds.main'),
        ];
    }
}
