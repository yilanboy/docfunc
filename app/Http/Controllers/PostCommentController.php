<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Actions\CreateCommentAction;
use App\Enums\CommentOrderOptions;
use App\Http\Requests\Comments\StoreCommentRequest;
use App\Models\Comment;
use App\Models\Post;
use App\Services\CommentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;

class PostCommentController extends Controller
{
    public function index(Request $request, CommentService $commentService, int $post): JsonResponse
    {
        $order = CommentOrderOptions::tryFrom($request->string('order')->value()) ?? CommentOrderOptions::POPULAR;
        $excludeIds = $this->parseExcludeIds($request);
        $cursor = $request->string('cursor')->value() ?: null;

        return response()->json($commentService->getRootCommentsPage($post, $order, $excludeIds, $cursor));
    }

    public function store(
        StoreCommentRequest $request,
        CreateCommentAction $createComment,
        CommentService $commentService,
        int $post,
    ): JsonResponse|RedirectResponse {
        $postModel = Post::query()->find($post, ['id', 'user_id']);

        if ($postModel === null) {
            $toast = ['status' => 'danger', 'message' => '無法回覆！文章已被刪除！'];

            return $request->expectsJson()
                ? response()->json(['toast' => $toast, 'redirect' => route('posts.index')], 404)
                : redirect()->route('posts.index')->with('toast', $toast);
        }

        $parentId = $request->filled('parent_id') ? $request->integer('parent_id') : null;

        if ($parentId !== null) {
            $parentExists = Comment::query()
                ->where('id', $parentId)
                ->where('post_id', $postModel->id)
                ->whereNull('parent_id')
                ->exists();

            if (! $parentExists) {
                $toast = ['status' => 'danger', 'message' => '無法回覆！留言已被刪除！'];

                return $request->expectsJson()
                    ? response()->json(['toast' => $toast], 422)
                    : back()->with('toast', $toast);
            }
        }

        $user = $request->user();

        // user_id is always derived from the authenticated user, never from the browser
        $comment = $createComment->handle($postModel, [
            'user_id'   => $user?->id,
            'parent_id' => $parentId,
            'body'      => $request->string('body')->value(),
        ]);

        RateLimiter::increment($request->throttleKey(), StoreCommentRequest::RATE_LIMIT_DECAY_SECONDS);

        $formatted = $commentService->formatComment(
            $comment,
            userName: $user?->name,
            userEmail: $user?->email,
            childrenCount: 0,
        );

        $toast = ['status' => 'success', 'message' => '成功新增留言！'];

        return $request->expectsJson()
            ? response()->json(['comment' => $formatted, 'toast' => $toast], 201)
            : back()->with('toast', $toast);
    }

    /**
     * @return list<int>
     */
    private function parseExcludeIds(Request $request): array
    {
        $raw = $request->input('exclude', []);

        if (is_string($raw)) {
            $raw = $raw === '' ? [] : explode(',', $raw);
        }

        if (! is_array($raw)) {
            return [];
        }

        return array_values(array_filter(
            array_map(fn (mixed $id): int => is_numeric($id) ? (int) $id : 0, $raw),
            fn (int $id): bool => $id > 0,
        ));
    }
}
