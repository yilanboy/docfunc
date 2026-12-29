<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Post;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

class TogglePostPrivacyController extends Controller
{
    public function __invoke(int $postId): RedirectResponse
    {
        $post = Post::withTrashed()->findOrFail($postId);

        Gate::authorize('update', $post);

        $post->is_private = ! $post->is_private;

        $post->withoutTimestamps(fn () => $post->save());

        return back()->with('toast', [
            'status'  => 'success',
            'message' => $post->is_private ? '文章狀態已切換為私人' : '文章狀態已切換為公開',
        ]);
    }
}
