<?php

declare(strict_types=1);

use App\Models\Post;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Component;

new class extends Component
{
    public int $userId;

    /**
     * @var array<Collection>|Collection
     */
    public array|Collection $posts;

    public string $year;

    public function privateStatusToggle(int $postId): void
    {
        $post = Post::withTrashed()->find($postId);

        $this->authorize('update', $post);

        $post->is_private = ! $post->is_private;

        $post->withoutTimestamps(fn () => $post->save());

        $this->refreshPostsByYear();

        $this->dispatch('toast', status: 'success',
            message: $post->is_private ? '文章狀態已切換為私人' : '文章狀態已切換為公開');
    }

    public function restore(int $postId): void
    {
        $post = Post::withTrashed()->find($postId);

        $this->authorize('update', $post);

        $post->withoutTimestamps(fn () => $post->restore());

        $this->refreshPostsByYear();

        $this->dispatch('toast', status: 'success', message: '文章已恢復');
    }

    public function destroy(Post $post): void
    {
        $this->authorize('destroy', $post);

        $post->withoutTimestamps(fn () => $post->delete());

        $this->refreshPostsByYear();

        $this->dispatch('refreshUserPosts');

        $this->dispatch('toast', status: 'success', message: '文章已刪除');
    }

    public function refreshPostsByYear(): void
    {
        $this->posts = Post::whereUserId($this->userId)
            ->when(
                auth()->id() === $this->userId,
                function ($query) {
                    return $query->withTrashed();
                },
                function ($query) {
                    return $query->where('is_private', false);
                },
            )
            ->whereYear('created_at', $this->year)
            ->with('category')
            ->latest()
            ->get();
    }
};
?>

<ul class="space-y-1">
    @foreach ($posts as $post)
        <li
            class="group flex items-center justify-between gap-3 rounded-lg px-2 py-3 transition-colors hover:bg-zinc-200/50 dark:hover:bg-zinc-700/40"
            {{-- in this list, these post attribue will be change in the loop, so we have to track them down --}}
            wire:key="{{ $post->id . $post->is_private . $post->deleted_at }}"
        >
            <div class="flex min-w-0 flex-1 items-center gap-3">
                <time
                    class="font-jetbrains-mono w-13 shrink-0 text-sm text-zinc-500 tabular-nums dark:text-zinc-400"
                    datetime="{{ $post->created_at->toDateString() }}"
                >{{ $post->created_at->format('m/d') }}</time>

                @if ($post->category)
                    <span class="w-4 shrink-0 text-zinc-500 dark:text-zinc-400" title="{{ $post->category->name }}">
                        {!! $post->category->icon !!}
                    </span>
                @endif

                <div class="flex min-w-0 items-center gap-2">
                    @if ($post->trashed())
                        <span class="truncate text-base text-zinc-500 line-through dark:text-zinc-400">
                            {{ $post->title }}
                        </span>
                        <span class="shrink-0 rounded-md bg-red-100 px-2 py-0.5 text-sm font-medium text-red-700 dark:bg-red-950/60 dark:text-red-300">
                            已刪除
                        </span>
                    @elseif ($post->is_private)
                        <a
                            class="dark:hover:text-lividus-300 truncate text-base font-medium text-zinc-800 transition-colors hover:text-emerald-700 dark:text-zinc-100"
                            href="{{ $post->link_with_slug }}"
                            wire:navigate
                        >
                            {{ $post->title }}
                        </a>
                        <span class="shrink-0 rounded-md bg-zinc-200/90 px-2 py-0.5 text-sm font-medium text-zinc-600 dark:bg-zinc-700 dark:text-zinc-300">
                            未公開
                        </span>
                    @else
                        <a
                            class="dark:hover:text-lividus-300 truncate text-base font-medium text-zinc-800 transition-colors hover:text-emerald-700 dark:text-zinc-100"
                            href="{{ $post->link_with_slug }}"
                            wire:navigate
                        >
                            {{ $post->title }}
                        </a>
                    @endif
                </div>
            </div>

            @if ($post->user_id === auth()->id())
                <div class="flex shrink-0 items-center gap-1 transition-opacity duration-150 lg:opacity-0 lg:group-focus-within:opacity-100 lg:group-hover:opacity-100">
                    @if ($post->trashed())
                        <button
                            class="inline-flex size-7 cursor-pointer items-center justify-center rounded-md text-zinc-500 transition-colors hover:bg-zinc-200/80 hover:text-zinc-900 dark:text-zinc-400 dark:hover:bg-zinc-600/60 dark:hover:text-zinc-50"
                            type="button"
                            title="還原文章"
                            aria-label="還原文章"
                            wire:loading.attr="disabled"
                            wire:confirm="你確定要還原該文章？"
                            wire:click="restore({{ $post->id }})"
                        >
                            <x-icons.arrow-counterclockwise class="size-4" />
                        </button>
                    @else
                        @if ($post->is_private)
                            <button
                                class="inline-flex size-7 cursor-pointer items-center justify-center rounded-md text-zinc-500 transition-colors hover:bg-zinc-200/80 hover:text-zinc-900 dark:text-zinc-400 dark:hover:bg-zinc-600/60 dark:hover:text-zinc-50"
                                type="button"
                                title="公開文章"
                                aria-label="公開文章"
                                wire:loading.attr="disabled"
                                wire:confirm="你確定要將該文章設為公開？"
                                wire:click="privateStatusToggle({{ $post->id }})"
                            >
                                <x-icons.lock class="size-4" />
                            </button>
                        @else
                            <button
                                class="inline-flex size-7 cursor-pointer items-center justify-center rounded-md text-zinc-500 transition-colors hover:bg-zinc-200/80 hover:text-zinc-900 dark:text-zinc-400 dark:hover:bg-zinc-600/60 dark:hover:text-zinc-50"
                                type="button"
                                title="關閉文章"
                                aria-label="關閉文章"
                                wire:loading.attr="disabled"
                                wire:confirm="你確定要將該文章設為不公開？"
                                wire:click="privateStatusToggle({{ $post->id }})"
                            >
                                <x-icons.unlock class="size-4" />
                            </button>
                        @endif

                        <a
                            class="inline-flex size-7 items-center justify-center rounded-md text-zinc-500 transition-colors hover:bg-zinc-200/80 hover:text-zinc-900 dark:text-zinc-400 dark:hover:bg-zinc-600/60 dark:hover:text-zinc-50"
                            href="{{ route('posts.edit', ['id' => $post->id]) }}"
                            title="編輯文章"
                            aria-label="編輯文章"
                            role="button"
                            wire:navigate
                        >
                            <x-icons.pencil-square class="size-4" />
                        </a>

                        <button
                            class="inline-flex size-7 cursor-pointer items-center justify-center rounded-md text-red-500 transition-colors hover:bg-red-100 hover:text-red-700 dark:text-red-400 dark:hover:bg-red-950/60 dark:hover:text-red-200"
                            type="button"
                            title="刪除文章"
                            aria-label="刪除文章"
                            wire:loading.attr="disabled"
                            wire:confirm="你確定要刪除文章嗎？（7 天之內可以還原）"
                            wire:click.stop="destroy({{ $post->id }})"
                        >
                            <x-icons.x class="size-4" />
                        </button>
                    @endif
                </div>
            @endif
        </li>
    @endforeach
</ul>
