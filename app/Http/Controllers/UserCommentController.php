<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Comment;
use App\Models\User;
use App\Traits\MarkdownConverter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Laravel\Head\Facades\Head;

class UserCommentController extends Controller
{
    use MarkdownConverter;

    public function index(Request $request, int $id): Response
    {
        $user = User::query()->findOrFail($id);

        Head::title($user->name.' 的留言紀錄');

        $viewerId = $request->user()?->id;

        $paginator = Comment::query()
            ->where('user_id', $user->id)
            ->select(['id', 'created_at', 'post_id', 'body'])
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

        $data = $paginator->getCollection()
            ->map(fn (Comment $comment): array => [
                'id'               => $comment->id,
                'rendered_body'    => $this->convertToHtml($comment->body),
                'created_at_date'  => $comment->created_at?->toDateString(),
                'created_at_title' => $comment->created_at?->format('Y/m/d H:i'),
                'created_at_human' => $comment->created_at?->diffForHumans(),
                'post_title'       => $comment->post->title,
                'comment_url'      => route('comments.show', ['id' => $comment->id]),
            ])
            ->values()
            ->all();

        $links = $paginator->linkCollection()
            ->map(fn (array $link): array => [
                'url'    => $link['url'],
                'label'  => (string) $link['label'],
                'active' => (bool) $link['active'],
            ])
            ->values()
            ->all();

        return Inertia::render('users/comments', [
            'profileUser' => [
                'id'   => $user->id,
                'name' => $user->name,
            ],
            'comments' => [
                'data'         => $data,
                'current_page' => $paginator->currentPage(),
                'last_page'    => $paginator->lastPage(),
                'total'        => $paginator->total(),
                'links'        => $links,
            ],
        ]);
    }
}
