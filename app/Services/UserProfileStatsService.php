<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Category;
use App\Models\Comment;
use App\Models\Post;
use App\Models\Tag;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Cache;

final readonly class UserProfileStatsService
{
    /**
     * Gather public profile statistics, category distribution, and frequent tags.
     *
     * @return array{
     *     public_posts_count: int,
     *     posts_this_year_count: int,
     *     received_comments_count: int,
     *     sent_comments_count: int,
     *     total_words: int,
     *     latest_post_at: ?CarbonInterface,
     *     categories: Collection<int, Category>,
     *     frequent_tags: Collection<int, Tag>
     * }
     */
    public function getStats(User $user): array
    {
        $publicPostsQuery = Post::query()
            ->where('user_id', $user->id)
            ->where('is_private', false);

        $publicPostsCount = (clone $publicPostsQuery)->count();

        $postsThisYearCount = (clone $publicPostsQuery)
            ->whereYear('created_at', (string) now()->year)
            ->count();

        $receivedCommentsCount = Comment::query()
            ->join('posts', 'comments.post_id', '=', 'posts.id')
            ->where('posts.user_id', $user->id)
            ->where('posts.is_private', false)
            ->whereNull('posts.deleted_at')
            ->count();

        $sentCommentsCount = Comment::query()
            ->where('user_id', $user->id)
            ->whereHas('post', fn (Builder $query) => $query->where('is_private', false))
            ->count();

        $totalWords = $this->getTotalWordCount($user, $publicPostsCount);

        /** @var ?Post $latestPost */
        $latestPost = (clone $publicPostsQuery)->latest('created_at')->first(['created_at']);

        $categories = Category::query()
            ->withCount([
                'posts' => function (Builder $query) use ($user): void {
                    $query->where('user_id', $user->id)
                        ->where('is_private', false);
                },
            ])
            ->orderByDesc('posts_count')
            ->orderBy('id')
            ->get();

        $publicPostTagFilter = function (Builder $query) use ($user): void {
            $query->where('user_id', $user->id)
                ->where('is_private', false);
        };

        $frequentTags = Tag::query()
            ->whereHas('posts', $publicPostTagFilter)
            ->withCount(['posts' => $publicPostTagFilter])
            ->orderByDesc('posts_count')
            ->orderBy('name')
            ->limit(15)
            ->get(['id', 'name']);

        return [
            'public_posts_count'      => $publicPostsCount,
            'posts_this_year_count'   => $postsThisYearCount,
            'received_comments_count' => $receivedCommentsCount,
            'sent_comments_count'     => $sentCommentsCount,
            'total_words'             => $totalWords,
            'latest_post_at'          => $latestPost?->created_at,
            'categories'              => $categories,
            'frequent_tags'           => $frequentTags,
        ];
    }

    /**
     * Compute and cache cumulative words for a user's public posts.
     */
    private function getTotalWordCount(User $user, int $publicPostsCount): int
    {
        if ($publicPostsCount === 0) {
            return 0;
        }

        $latestUpdatedAt = Post::query()
            ->where('user_id', $user->id)
            ->where('is_private', false)
            ->max('updated_at');

        $latestUpdatedHash = md5((string) $latestUpdatedAt);
        $cacheKey = "user:{$user->id}:word_count:{$publicPostsCount}:{$latestUpdatedHash}";

        /** @var int $totalWords */
        $totalWords = Cache::remember($cacheKey, now()->addDay(), function () use ($user): int {
            $words = 0;

            Post::query()
                ->where('user_id', $user->id)
                ->where('is_private', false)
                ->select(['id', 'body'])
                ->chunkById(100, function (Collection $posts) use (&$words): void {
                    foreach ($posts as $post) {
                        $words += ContentService::getWordCount((string) $post->body);
                    }
                });

            return $words;
        });

        return $totalWords;
    }
}
