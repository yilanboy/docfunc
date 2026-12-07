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

<x-dashed-card {{ $attributes->merge(['class' => 'comment-card mt-6']) }}>
    <div class="flex flex-col">
        <div class="flex items-center space-x-4 text-base">
            @if ($isRegisteredUser)
                <a href="{{ route('users.show', ['id' => $comment['user_id']]) }}" wire:navigate>
                    <img
                        class="size-10 rounded-full hover:ring-2 hover:ring-blue-400"
                        src="{{ $comment['user_gravatar_url'] }}"
                        alt="{{ $authorName }}"
                    />
                </a>

                <span class="dark:text-zinc-50">{{ $authorName }}</span>
            @else
                <x-icons.question-circle-fill class="size-10 text-zinc-300 dark:text-zinc-500" />

                <span class="dark:text-zinc-50">{{ $authorName }}</span>
            @endif

            <time
                class="hidden text-zinc-400 md:block"
                datetime="{{ date('Y-m-d', $createdTimestamp) }}"
            >{{ date('Y 年 m 月 d 日', $createdTimestamp) }}</time>

            @if ($isEdited)
                <span class="text-zinc-400">(已編輯)</span>
            @endif
        </div>

        <div class="rich-text">{!! $renderedBody !!}</div>

        <div class="flex items-center justify-end gap-6 text-base text-zinc-400">
            @if ($canEdit)
                <button
                    class="flex cursor-pointer items-center hover:text-zinc-500 dark:hover:text-zinc-300"
                    data-test-id="comments.card.edit"
                    type="button"
                    x-on:click="$dispatch('open-edit-comment-modal', {
                        listName: @js($listName),
                        id: @js($comment['id']),
                        body: @js($comment['body'])
                    })"
                >
                    <x-icons.pencil class="w-4" />
                    <span class="ml-2">編輯</span>
                </button>
            @endif

            @if ($canDelete)
                <button
                    class="flex cursor-pointer items-center hover:text-zinc-500 dark:hover:text-zinc-300"
                    data-test-id="comments.card.delete"
                    type="button"
                    wire:click="destroyComment({{ $comment['id'] }})"
                    wire:confirm="你確定要刪除該留言？"
                >
                    <x-icons.trash class="w-4" />
                    <span class="ml-2">刪除</span>
                </button>
            @endif

            @if ($replyable)
                <button
                    class="flex cursor-pointer items-center hover:text-zinc-500 dark:hover:text-zinc-300"
                    data-test-id="comments.card.reply"
                    type="button"
                    x-on:click="$dispatch('open-create-comment-modal', {
                        parentId: @js($comment['id']),
                        replyTo: @js($authorName)
                    })"
                >
                    <x-icons.reply-fill class="w-4" />
                    <span class="ml-2">回覆</span>
                </button>
            @endif
        </div>
    </div>
</x-dashed-card>
