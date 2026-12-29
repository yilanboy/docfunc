<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Post;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

class RestorePostController extends Controller
{
    public function __invoke(int $postId): RedirectResponse
    {
        $post = Post::withTrashed()->findOrFail($postId);

        Gate::authorize('update', $post);

        $post->withoutTimestamps(fn () => $post->restore());

        return back()->with('toast', [
            'status'  => 'success',
            'message' => '文章已恢復',
        ]);
    }
}
