<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\Comments\UpdateCommentRequest;
use App\Models\Comment;
use App\Services\CommentService;
use Illuminate\Http\JsonResponse;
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

        if ($comment->post === null) {
            abort(404);
        }

        Gate::authorize('view', $comment->post);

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
    ): JsonResponse {
        $model = Comment::query()->with('user')->find($comment);

        if ($model === null) {
            return response()->json([
                'toast' => ['status' => 'danger', 'message' => '該留言已被刪除！'],
            ], 404);
        }

        Gate::authorize('update', $model);

        $model->update(['body' => $request->string('body')->value()]);
        $model->refresh()->load('user')->loadCount('children');

        return response()->json([
            'comment' => $commentService->formatComment(
                $model,
                userName: $model->user?->name,
                userEmail: $model->user?->email,
                childrenCount: (int) ($model->getAttribute('children_count') ?? 0),
            ),
        ]);
    }

    public function destroy(int $comment): JsonResponse
    {
        $model = Comment::query()->find($comment, ['id', 'user_id', 'post_id']);

        if ($model === null) {
            return response()->json([
                'toast'    => ['status' => 'danger', 'message' => '該留言已被刪除！'],
                'redirect' => route('root'),
            ], 404);
        }

        Gate::authorize('destroy', $model);

        $model->delete();

        return response()->json([
            'toast' => ['status' => 'success', 'message' => '成功刪除留言！'],
        ]);
    }
}
