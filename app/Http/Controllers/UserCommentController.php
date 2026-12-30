<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Resources\UserCommentResource;
use App\Models\Comment;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Laravel\Head\Facades\Head;

class UserCommentController extends Controller
{
    public function index(Request $request, int $id): Response
    {
        $user = User::query()->findOrFail($id);

        Head::title($user->name.' 的留言紀錄');

        $viewerId = $request->user()?->id;

        $paginator = Comment::query()
            ->where('user_id', $user->id)
            ->select(['id', 'created_at', 'post_id', 'body', 'rendered_body'])
            ->whereHas('post', function (Builder $query) use ($viewerId): void {
                $query->whereNull('deleted_at')
                    ->where(function (Builder $subQuery) use ($viewerId): void {
                        $subQuery->where('is_private', false);

                        if ($viewerId !== null) {
                            $subQuery->orWhere('user_id', $viewerId);
                        }
                    });
            })
            ->with('post:id,title,slug')
            ->latest()
            ->paginate(10, ['*'], 'comments-page')
            ->withQueryString()
            ->onEachSide(1);

        return Inertia::render('users/Comments', [
            'profileUser' => [
                'id'   => $user->id,
                'name' => $user->name,
            ],
            'comments' => UserCommentResource::collection($paginator),
        ]);
    }
}
