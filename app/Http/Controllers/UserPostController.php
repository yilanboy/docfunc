<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Post;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Laravel\Head\Facades\Head;

class UserPostController extends Controller
{
    public function index(Request $request, int $id): Response
    {
        $user = User::query()->findOrFail($id);

        Head::title($user->name.' 的發布文章');

        $isOwner = $request->user()?->id === $user->id;

        $posts = Post::query()
            ->where('user_id', $user->id)
            ->when(
                $isOwner,
                fn (Builder $query): Builder => $query->withTrashed(),
                fn (Builder $query): Builder => $query->where('is_private', false),
            )
            ->with('category')
            ->latest()
            ->get();

        /** @var array<string, list<array<string, mixed>>> $grouped */
        $grouped = [];

        foreach ($posts as $post) {
            $year = $post->created_at?->format('Y') ?? '';

            if (! isset($grouped[$year])) {
                $grouped[$year] = [];
            }

            $grouped[$year][] = [
                'id'              => $post->id,
                'title'           => $post->title,
                'link_with_slug'  => $post->link_with_slug,
                'is_private'      => $post->is_private,
                'is_trashed'      => $post->trashed(),
                'created_at_date' => $post->created_at?->toDateString(),
                'created_at_md'   => $post->created_at?->format('m/d'),
                'category'        => $post->category ? [
                    'id'   => $post->category->id,
                    'name' => $post->category->name,
                    'icon' => $post->category->icon,
                ] : null,
            ];
        }

        $postsByYear = [];

        foreach ($grouped as $year => $yearPosts) {
            $postsByYear[] = [
                'year'  => (string) $year,
                'posts' => $yearPosts,
            ];
        }

        $requestedYear = $request->string('year')->value();

        if ($requestedYear === '') {
            $requestedYear = $request->string('current-posts-year')->value();
        }

        $availableYears = array_keys($grouped);
        $activeYear = in_array($requestedYear, array_map('strval', $availableYears), true)
            ? $requestedYear
            : (isset($postsByYear[0]) ? $postsByYear[0]['year'] : '');

        return Inertia::render('users/posts', [
            'profileUser' => [
                'id'   => $user->id,
                'name' => $user->name,
            ],
            'isOwner'     => $isOwner,
            'postsByYear' => $postsByYear,
            'activeYear'  => $activeYear,
        ]);
    }
}
