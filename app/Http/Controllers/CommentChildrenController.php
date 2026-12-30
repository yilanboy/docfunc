<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Comment;
use App\Services\CommentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class CommentChildrenController extends Controller
{
    public function __invoke(Request $request, CommentService $commentService, int $comment): JsonResponse
    {
        $parent = Comment::query()->with('post:id,user_id,is_private')->findOrFail($comment, ['id', 'post_id']);

        if ($parent->post === null) {
            abort(404);
        }

        Gate::authorize('view', $parent->post);

        $cursor = $request->string('cursor')->value() ?: null;

        return response()->json($commentService->getChildrenPage($parent->id, $cursor));
    }
}
