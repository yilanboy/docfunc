<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Services\CommentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PreviewCommentController extends Controller
{
    public function __invoke(Request $request, CommentService $commentService): JsonResponse
    {
        return response()->json([
            'html' => $commentService->renderMarkdown($request->string('body')->value()),
        ]);
    }
}
