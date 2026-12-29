<script lang="ts">
    import { Link, page } from '@inertiajs/svelte';
    import { CircleQuestionMark, Pencil, Reply, Trash } from '@lucide/svelte';
    import type { Attachment } from 'svelte/attachments';
    import { getCommentsContext } from '@/components/comments/commentStore.svelte';
    import Card from '@/components/ui/Card.svelte';
    import { cn } from '@/lib/utils';
    import type { AppPageProps, CommentItem } from '@/types';

    interface Props {
        comment: CommentItem;
        class?: string;
    }

    let { comment, class: className = '' }: Props = $props();

    const comments = getCommentsContext();

    const currentUser = $derived(
        (page.props as unknown as AppPageProps).auth?.user ?? null,
    );
    const isRegisteredUser = $derived(comment.user_id !== null);
    const authorName = $derived(comment.user_name ?? '訪客');
    const replyable = $derived(comment.parent_id === null);
    const canEdit = $derived(
        currentUser !== null && currentUser.id === comment.user_id,
    );
    const canDelete = $derived(
        currentUser !== null &&
            (canEdit || currentUser.id === comments.postUserId),
    );
    const deleting = $derived(comments.isDeleting(comment.id));

    const highlightCode: Attachment<HTMLDivElement> = (el) => {
        void comment.rendered_body;

        if (!el.querySelector('pre')) {
            return;
        }

        let cancelled = false;

        void import('@/shiki').then(({ highlightAllInElement }) => {
            if (!cancelled) {
                void highlightAllInElement(el);
            }
        });

        return () => {
            cancelled = true;
        };
    };
</script>

<Card class={cn('mt-4 p-5', className)} data-test-id="comments.card">
    <div class="flex flex-col">
        <div class="flex items-center justify-between gap-3">
            <div class="flex min-w-0 items-center gap-3">
                {#if isRegisteredUser}
                    <Link class="shrink-0" href={`/users/${comment.user_id}`}>
                        <img
                            class="dark:hover:ring-lividus-400 size-9 rounded-full object-cover ring-1 ring-zinc-200 transition-shadow hover:ring-2 hover:ring-emerald-400 dark:ring-zinc-700"
                            src={comment.user_gravatar_url ?? ''}
                            alt={authorName}
                        />
                    </Link>

                    <Link
                        class="dark:hover:text-lividus-400 truncate text-base font-semibold text-zinc-900 transition-colors hover:text-emerald-600 dark:text-zinc-50"
                        href={`/users/${comment.user_id}`}
                    >
                        {authorName}
                    </Link>
                {:else}
                    <CircleQuestionMark
                        class="size-9 shrink-0 text-zinc-400 dark:text-zinc-500"
                        aria-hidden="true"
                    />

                    <span
                        class="truncate text-base font-semibold text-zinc-700 dark:text-zinc-200"
                    >
                        {authorName}
                    </span>
                {/if}

                {#if comment.is_edited}
                    <span
                        class="shrink-0 text-sm text-zinc-500 dark:text-zinc-400"
                    >
                        (已編輯)
                    </span>
                {/if}
            </div>

            <time
                class="font-jetbrains-mono shrink-0 text-sm text-zinc-500 tabular-nums dark:text-zinc-400"
                datetime={comment.created_at_date}
            >
                {comment.created_at_display}
            </time>
        </div>

        <div {@attach highlightCode} class="rich-text mt-3">
            <!-- eslint-disable-next-line svelte/no-at-html-tags -->
            {@html comment.rendered_body}
        </div>

        {#if canEdit || canDelete || replyable}
            <div
                class="mt-3 flex items-center justify-end gap-5 text-sm font-medium text-zinc-500 dark:text-zinc-400"
            >
                {#if canEdit}
                    <button
                        class="dark:hover:text-lividus-400 flex cursor-pointer items-center gap-1.5 transition-colors hover:text-emerald-600"
                        data-test-id="comments.card.edit"
                        type="button"
                        onclick={() => comments.openEdit(comment)}
                    >
                        <Pencil class="size-4" aria-hidden="true" />
                        <span>編輯</span>
                    </button>
                {/if}

                {#if canDelete}
                    <button
                        class="flex cursor-pointer items-center gap-1.5 transition-colors hover:text-red-600 disabled:cursor-not-allowed disabled:opacity-50 dark:hover:text-red-400"
                        data-test-id="comments.card.delete"
                        type="button"
                        disabled={deleting}
                        onclick={() => void comments.deleteComment(comment)}
                    >
                        <Trash class="size-4" aria-hidden="true" />
                        <span>刪除</span>
                    </button>
                {/if}

                {#if replyable}
                    <button
                        class="dark:hover:text-lividus-400 flex cursor-pointer items-center gap-1.5 transition-colors hover:text-emerald-600"
                        data-test-id="comments.card.reply"
                        type="button"
                        onclick={() => comments.openCreate(comment)}
                    >
                        <Reply class="size-4" aria-hidden="true" />
                        <span>回覆</span>
                    </button>
                {/if}
            </div>
        {/if}
    </div>
</Card>
