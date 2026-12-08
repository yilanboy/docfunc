@props([
    'comment',
    'postUserId',
    'listName',
    'renderedBody',
    'replyable' => false,
])

@php
    $isRegisteredUser = $comment['user_id'] !== null;
    $authorName = $comment['user_name'] ?? '訪客';
    $isEdited = $comment['created_at'] !== $comment['updated_at'];
    $createdTimestamp = strtotime($comment['created_at']);
    $canEdit = auth()->check() && auth()->id() === $comment['user_id'];
    $canDelete = auth()->check() && ($canEdit || auth()->id() === $postUserId);
@endphp

<div {{ $attributes->merge(['class' => 'comment-card mt-4 rounded-2xl border border-zinc-200/80 bg-zinc-50/95 p-5 dark:border-zinc-700/70 dark:bg-zinc-800/95']) }}>
    <div class="flex flex-col">
        <div class="flex items-center justify-between gap-3">
            <div class="flex min-w-0 items-center gap-3">
                @if ($isRegisteredUser)
                    <a class="shrink-0" href="{{ route('users.show', ['id' => $comment['user_id']]) }}" wire:navigate>
                        <img
                            class="size-9 rounded-full object-cover ring-1 ring-zinc-200 transition-shadow hover:ring-2 hover:ring-emerald-400 dark:ring-zinc-700 dark:hover:ring-lividus-400"
                            src="{{ $comment['user_gravatar_url'] }}"
                            alt="{{ $authorName }}"
                        />
                    </a>

                    <a
                        class="truncate text-base font-semibold text-zinc-900 transition-colors hover:text-emerald-600 dark:text-zinc-50 dark:hover:text-lividus-400"
                        href="{{ route('users.show', ['id' => $comment['user_id']]) }}"
                        wire:navigate
                    >
                        {{ $authorName }}
                    </a>
                @else
                    <x-icons.question-circle-fill class="size-9 shrink-0 text-zinc-400 dark:text-zinc-500" />

                    <span class="truncate text-base font-semibold text-zinc-700 dark:text-zinc-200">
                        {{ $authorName }}
                    </span>
                @endif

                @if ($isEdited)
                    <span class="shrink-0 text-sm text-zinc-500 dark:text-zinc-400">(已編輯)</span>
                @endif
            </div>

            <time
                class="font-jetbrains-mono shrink-0 text-sm tabular-nums text-zinc-500 dark:text-zinc-400"
                datetime="{{ date('Y-m-d', $createdTimestamp) }}"
            >{{ date('Y/m/d', $createdTimestamp) }}</time>
        </div>

        <div class="rich-text mt-3">{!! $renderedBody !!}</div>

        @if ($canEdit || $canDelete || $replyable)
            <div class="mt-3 flex items-center justify-end gap-5 text-sm font-medium text-zinc-500 dark:text-zinc-400">
                @if ($canEdit)
                    <button
                        class="flex cursor-pointer items-center gap-1.5 transition-colors hover:text-emerald-600 dark:hover:text-lividus-400"
                        data-test-id="comments.card.edit"
                        type="button"
                        x-on:click="$dispatch('open-edit-comment-modal', {
                            listName: @js($listName),
                            id: @js($comment['id']),
                            body: @js($comment['body'])
                        })"
                    >
                        <x-icons.pencil class="size-4" />
                        <span>編輯</span>
                    </button>
                @endif

                @if ($canDelete)
                    <button
                        class="flex cursor-pointer items-center gap-1.5 transition-colors hover:text-red-600 dark:hover:text-red-400"
                        data-test-id="comments.card.delete"
                        type="button"
                        wire:click="destroyComment({{ $comment['id'] }})"
                        wire:confirm="你確定要刪除該留言？"
                    >
                        <x-icons.trash class="size-4" />
                        <span>刪除</span>
                    </button>
                @endif

                @if ($replyable)
                    <button
                        class="flex cursor-pointer items-center gap-1.5 transition-colors hover:text-emerald-600 dark:hover:text-lividus-400"
                        data-test-id="comments.card.reply"
                        type="button"
                        x-on:click="$dispatch('open-create-comment-modal', {
                            parentId: @js($comment['id']),
                            replyTo: @js($authorName)
                        })"
                    >
                        <x-icons.reply-fill class="size-4" />
                        <span>回覆</span>
                    </button>
                @endif
            </div>
        @endif
    </div>
</div>
