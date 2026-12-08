<?php

declare(strict_types=1);

use App\Models\Post;
use Livewire\Attributes\Locked;
use Livewire\Component;

new class extends Component
{
    #[Locked]
    public int $postId;

    public function destroy(Post $post): void
    {
        $this->authorize('destroy', $post);

        $post->withoutTimestamps(fn () => $post->delete());

        $this->dispatch('toast', status: 'success', message: '成功刪除文章！');

        $this->redirect(
            route('users.posts', [
                'id'                 => auth()->id(),
                'current-posts-year' => $post->created_at->format('Y'),
            ]),
        );
    }
};
?>

<div class="isolate mb-6 inline-flex w-full items-center justify-end rounded-md text-sm text-zinc-400 xl:hidden">
    <a
        class="relative inline-flex items-center rounded-l-xl border border-zinc-200/80 bg-zinc-50/95 px-4 py-2 text-zinc-400 hover:bg-zinc-100 focus:z-10 dark:border-zinc-700/70 dark:bg-zinc-800/95 dark:hover:bg-zinc-700"
        href="{{ route('posts.edit', ['id' => $postId]) }}"
    >
        <x-icons.pencil class="w-4" />
        <span class="ml-2">編輯</span>
    </a>

    <button
        class="relative -ml-px inline-flex cursor-pointer items-center rounded-r-xl border border-zinc-200/80 bg-zinc-50/95 px-4 py-2 text-zinc-400 hover:bg-zinc-100 focus:z-10 dark:border-zinc-700/70 dark:bg-zinc-800/95 dark:hover:bg-zinc-700"
        type="button"
        wire:confirm="你確定要刪除文章嗎？（7 天之內可以還原）"
        wire:click="destroy({{ $postId }})"
    >
        <x-icons.trash class="w-4" />
        <span class="ml-2">刪除</span>
    </button>
</div>
