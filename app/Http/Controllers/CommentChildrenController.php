<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Services\CommentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CommentChildrenController extends Controller
{
    public function index(Request $request, CommentService $commentService, int $comment): JsonResponse
    {
        $raw = $request->input('exclude', []);

        if (is_string($raw)) {
            $raw = $raw === '' ? [] : explode(',', $raw);
        }

        $excludeIds = is_array($raw)
            ? array_values(array_filter(
                array_map(fn (mixed $id): int => is_numeric($id) ? (int) $id : 0, $raw),
                fn (int $id): bool => $id > 0,
            ))
            : [];

        $cursor = $request->string('cursor')->value() ?: null;

        return response()->json($commentService->getChildrenPage($comment, $excludeIds, $cursor));
    }
}
