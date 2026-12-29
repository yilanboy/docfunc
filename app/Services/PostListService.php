<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\PostOrderOptions;
use App\Models\Link;
use App\Models\Post;
use App\Models\Tag;
use Illuminate\Support\Facades\Cache;

class PostListService
{
    /**
     * @return array{
     *     data: list<array<string, mixed>>,
     *     current_page: int,
     *     last_page: int,
     *     per_page: int,
     *     total: int,
     *     prev_page_url: ?string,
     *     next_page_url: ?string,
     *     links: list<array{url: ?string, label: string, active: bool}>
     * }
     */
    public function getPaginatedPosts(
        ?int $categoryId = null,
        ?int $tagId = null,
        string $order = PostOrderOptions::LATEST->value,
    ): array {
        $paginator = Post::query()
            ->select(['id', 'category_id', 'user_id', 'title', 'excerpt', 'slug', 'created_at', 'updated_at'])
            ->withCount('tags')
            ->when($categoryId, fn ($query) => $query->where('category_id', $categoryId))
            ->when($tagId, fn ($query) => $query->whereHas('tags', fn ($subQuery) => $subQuery->where('tag_id', $tagId)))
            ->where('is_private', false)
            ->withOrder($order)
            ->with(['user:id,name', 'category:id,icon,name', 'tags:id,name'])
            ->paginate(10)
            ->withQueryString();

        /** @var list<array<string, mixed>> $items */
        $items = $paginator->getCollection()
            ->map(fn (Post $post): array => [
                'id'               => $post->id,
                'title'            => $post->title,
                'excerpt'          => $post->excerpt,
                'link_with_slug'   => $post->link_with_slug,
                'created_at_date'  => $post->created_at?->toDateString(),
                'created_at_human' => $post->created_at?->diffForHumans(),
                'comments_count'   => (int) ($post->comments_count ?? 0),
                'tags_count'       => (int) ($post->tags_count ?? 0),
                'category'         => [
                    'id'   => $post->category->id,
                    'name' => $post->category->name,
                    'icon' => $post->category->icon,
                ],
                'user' => [
                    'id'   => $post->user->id,
                    'name' => $post->user->name,
                ],
                'tags' => $post->tags
                    ->map(fn (Tag $tag): array => [
                        'id'   => $tag->id,
                        'name' => $tag->name,
                    ])
                    ->values()
                    ->all(),
            ])
            ->values()
            ->all();

        /** @var list<array{url: ?string, label: string, active: bool}> $links */
        $links = collect($paginator->linkCollection())
            ->map(fn (array $link): array => [
                'url'    => is_string($link['url'] ?? null) ? $link['url'] : null,
                'label'  => (string) ($link['label'] ?? ''),
                'active' => (bool) ($link['active'] ?? false),
            ])
            ->values()
            ->all();

        return [
            'data'          => $items,
            'current_page'  => $paginator->currentPage(),
            'last_page'     => $paginator->lastPage(),
            'per_page'      => $paginator->perPage(),
            'total'         => $paginator->total(),
            'prev_page_url' => $paginator->previousPageUrl(),
            'next_page_url' => $paginator->nextPageUrl(),
            'links'         => $links,
        ];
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
