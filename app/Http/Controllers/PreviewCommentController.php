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
        $validated = $request->validate([
            'body' => ['nullable', 'string', 'max:2000'],
        ]);

        return response()->json([
            'html' => $commentService->renderMarkdown((string) ($validated['body'] ?? '')),
        ]);
    }
}
