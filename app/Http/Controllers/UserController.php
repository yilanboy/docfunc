<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Tag;
use App\Models\User;
use App\Services\UserProfileStatsService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Laravel\Head\Facades\Head;

class UserController extends Controller
{
    public function show(Request $request, UserProfileStatsService $statsService, int $id): Response
    {
        $user = User::query()->findOrFail($id);

        Head::title($user->name.' 的個人資訊');

        $stats = $statsService->getStats($user);

        $publicPostsCount = $stats['public_posts_count'];
        $totalWords = $stats['total_words'];
        $formattedWords = $totalWords >= 1000
            ? rtrim(rtrim(number_format($totalWords / 1000, 1), '0'), '.').'k'
            : (string) $totalWords;

        $latestPostAt = $stats['latest_post_at'];
        $latestActivityLabel = $latestPostAt !== null ? $latestPostAt->diffForHumans() : '尚無紀錄';

        $categories = $stats['categories']
            ->map(function (Category $category) use ($publicPostsCount): array {
                $categoryPostsCount = (int) ($category->posts_count ?? 0);
                $percentage = $publicPostsCount > 0
                    ? (int) round(($categoryPostsCount / $publicPostsCount) * 100)
                    : 0;
                $barWidth = $categoryPostsCount > 0 && $publicPostsCount > 0
                    ? max(3, $percentage)
                    : 0;

                return [
                    'id'             => $category->id,
                    'name'           => $category->name,
                    'icon'           => $category->icon,
                    'link_with_name' => $category->link_with_name,
                    'posts_count'    => $categoryPostsCount,
                    'percentage'     => $percentage,
                    'bar_width'      => $barWidth,
                ];
            })
            ->values()
            ->all();

        $frequentTags = $stats['frequent_tags']
            ->map(fn (Tag $tag): array => [
                'id'   => $tag->id,
                'name' => $tag->name,
            ])
            ->values()
            ->all();

        return Inertia::render('users/show', [
            'profileUser' => [
                'id'               => $user->id,
                'name'             => $user->name,
                'gravatar_url'     => $user->gravatar_url,
                'introduction'     => $user->introduction,
                'created_at_date'  => $user->created_at?->format('Y/m/d'),
                'created_at_human' => $user->created_at?->diffForHumans(),
            ],
            'isOwner' => $request->user()?->id === $user->id,
            'stats'   => [
                'public_posts_count'      => $publicPostsCount,
                'posts_this_year_count'   => $stats['posts_this_year_count'],
                'received_comments_count' => $stats['received_comments_count'],
                'sent_comments_count'     => $stats['sent_comments_count'],
                'total_words'             => $totalWords,
                'formatted_words'         => $formattedWords,
                'latest_activity_label'   => $latestActivityLabel,
                'categories'              => $categories,
                'frequent_tags'           => $frequentTags,
            ],
        ]);
    }
}
