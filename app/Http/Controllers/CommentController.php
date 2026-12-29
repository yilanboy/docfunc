<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\Comments\UpdateCommentRequest;
use App\Models\Comment;
use App\Services\CommentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;
use Laravel\Head\Facades\Head;

class CommentController extends Controller
{
    public function show(CommentService $commentService, int $id): Response
    {
        $comment = Comment::query()
            ->with(['user', 'post'])
            ->withCount('children')
            ->findOrFail($id);

        $authorName = $comment->user !== null ? $comment->user->name : '訪客';

        Head::title($authorName.'的留言');

        return Inertia::render('comments/Show', [
            'comment' => $commentService->formatComment(
                $comment,
                userName: $comment->user?->name,
                userEmail: $comment->user?->email,
                childrenCount: (int) ($comment->getAttribute('children_count') ?? 0),
            ),
            'post' => [
                'id'             => $comment->post->id,
                'title'          => $comment->post->title,
                'user_id'        => $comment->post->user_id,
                'link_with_slug' => $comment->post->link_with_slug,
            ],
        ]);
    }

    public function update(
        UpdateCommentRequest $request,
        CommentService $commentService,
        int $comment,
    ): JsonResponse|RedirectResponse {
        $model = Comment::query()->with('user')->find($comment);

        if ($model === null) {
            $toast = ['status' => 'danger', 'message' => '該留言已被刪除！'];

            return $request->expectsJson()
                ? response()->json(['toast' => $toast], 404)
                : back()->with('toast', $toast);
        }

        Gate::authorize('update', $model);

        $model->update(['body' => $request->string('body')->value()]);
        $model->refresh()->load('user')->loadCount('children');

        $formatted = $commentService->formatComment(
            $model,
            userName: $model->user?->name,
            userEmail: $model->user?->email,
            childrenCount: (int) ($model->getAttribute('children_count') ?? 0),
        );

        return $request->expectsJson()
            ? response()->json(['comment' => $formatted])
            : back();
    }

    public function destroy(Request $request, int $comment): JsonResponse|RedirectResponse
    {
        $model = Comment::query()->find($comment, ['id', 'user_id', 'post_id']);

        if ($model === null) {
            $toast = ['status' => 'danger', 'message' => '該留言已被刪除！'];

            return $request->expectsJson()
                ? response()->json(['toast' => $toast, 'redirect' => route('root')], 404)
                : redirect()->route('root')->with('toast', $toast);
        }

        Gate::authorize('destroy', $model);

        $model->delete();

        $toast = ['status' => 'success', 'message' => '成功刪除留言！'];

        return $request->expectsJson()
            ? response()->json(['toast' => $toast])
            : redirect()->route('root')->with('toast', $toast);
    }
}
