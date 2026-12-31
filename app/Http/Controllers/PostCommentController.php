<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Actions\CreateCommentAction;
use App\Enums\CommentOrderOptions;
use App\Http\Requests\Comments\StoreCommentRequest;
use App\Models\Comment;
use App\Models\Post;
use App\Services\CommentService;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;

class PostCommentController extends Controller
{
    public function index(Request $request, CommentService $commentService, int $post): JsonResponse
    {
        $postModel = Post::query()->findOrFail($post, ['id', 'user_id', 'is_private']);
        Gate::authorize('view', $postModel);

        $order = CommentOrderOptions::tryFrom($request->string('order')->value()) ?? CommentOrderOptions::POPULAR;
        $cursor = $request->string('cursor')->value() ?: null;

        return response()->json($commentService->getRootCommentsPage($postModel->id, $order, $cursor));
    }

    public function store(
        StoreCommentRequest $request,
        CreateCommentAction $createComment,
        CommentService $commentService,
    ): JsonResponse {
        $postModel = $request->resolvedPost();

        if ($postModel === null) {
            return $this->postDeletedResponse();
        }

        $parentId = $request->filled('parent_id') ? $request->integer('parent_id') : null;

        if ($parentId !== null) {
            $parentExists = Comment::query()
                ->where('id', $parentId)
                ->where('post_id', $postModel->id)
                ->whereNull('parent_id')
                ->exists();

            if (! $parentExists) {
                return $this->parentDeletedResponse();
            }
        }

        $user = $request->user();

        // user_id is always derived from the authenticated user, never from the browser
        try {
            $comment = $createComment->handle($postModel, [
                'user_id'   => $user?->id,
                'parent_id' => $parentId,
                'body'      => $request->string('body')->value(),
            ]);
        } catch (QueryException $e) {
            if (Post::query()->whereKey($postModel->id)->doesntExist()) {
                return $this->postDeletedResponse();
            }

            if ($parentId !== null && Comment::query()->whereKey($parentId)->doesntExist()) {
                return $this->parentDeletedResponse();
            }

            throw $e;
        }

        RateLimiter::increment($request->throttleKey(), StoreCommentRequest::RATE_LIMIT_DECAY_SECONDS);

        return response()->json([
            'comment' => $commentService->formatComment(
                $comment,
                userName: $user?->name,
                userEmail: $user?->email,
                childrenCount: 0,
            ),
            'toast' => ['status' => 'success', 'message' => '成功新增留言！'],
        ], 201);
    }

    private function postDeletedResponse(): JsonResponse
    {
        return response()->json([
            'toast'    => ['status' => 'danger', 'message' => '無法回覆！文章已被刪除！'],
            'redirect' => route('posts.index'),
        ], 404);
    }

    private function parentDeletedResponse(): JsonResponse
    {
        $message = '無法回覆！留言已被刪除！';

        return response()->json([
            'errors' => ['parent_id' => [$message]],
            'toast'  => ['status' => 'danger', 'message' => $message],
        ], 422);
    }
}
