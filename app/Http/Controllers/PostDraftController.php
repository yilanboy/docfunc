<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class PostDraftController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $key = 'auto_save_user_'.$request->user()->id.'_create_post';

        Cache::put(
            $key,
            json_encode([
                'category_id'     => $request->integer('category_id', 1),
                'is_private'      => $request->boolean('is_private'),
                'cover_image_url' => $request->filled('cover_image_url')
                    ? $request->string('cover_image_url')->value()
                    : null,
                'title' => $request->string('title')->value(),
                'tags'  => $request->string('tags')->value(),
                'body'  => $request->string('body')->value(),
            ], JSON_UNESCAPED_UNICODE),
            now()->addMonth(),
        );

        return response()->json(['saved' => true]);
    }
}
