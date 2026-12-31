<script lang="ts">
    import { useHttp } from '@inertiajs/svelte';
    import { ChevronDown, LoaderCircle } from '@lucide/svelte';
    import { onDestroy } from 'svelte';
    import CommentChildrenController from '@/actions/App/Http/Controllers/CommentChildrenController';
    import CommentCard from '@/components/comments/CommentCard.svelte';
    import type { CommentEditor } from '@/components/comments/CommentEditorModal.svelte';
    import { showToast } from '@/lib/flashToast';
    import type { CommentItem, CommentPageData } from '@/types';

    interface Props {
        comment: CommentItem;
        postUserId: number;
        onOpen: (editor: CommentEditor) => void;
        onDelete: (comment: CommentItem) => Promise<boolean>;
        onCountChange: (delta: number) => void;
    }

    let {
        comment = $bindable(),
        postUserId,
        onOpen,
        onDelete,
        onCountChange,
    }: Props = $props();

    const request = useHttp<object, CommentPageData>();
    let replies = $state<CommentItem[]>([]);
    let nextCursor = $state<string | null>(null);
    let loaded = $state(false);

    const remaining = $derived(comment.children_count - replies.length);
    const hasMore = $derived(loaded ? nextCursor !== null : remaining > 0);
    const loadMoreLabel = $derived(
        loaded ? '顯示更多回覆' : `${remaining} 則回覆`,
    );

    onDestroy(() => request.cancel());

    function addReply(reply: CommentItem): void {
        const index = replies.findIndex((item) => item.id === reply.id);
        if (index === -1) {
            comment.children_count++;
            onCountChange(1);
        } else {
            // A concurrent page request may already have included this reply.
            replies.splice(index, 1);
        }
        replies.unshift(reply);
    }

    function openReply(): void {
        onOpen({ kind: 'create', replyTo: comment, onSave: addReply });
    }

    function openEdit(target: CommentItem): void {
        onOpen({ kind: 'edit', comment: target, onSave: updateComment });
    }

    function updateComment(updated: CommentItem): void {
        if (updated.id === comment.id) {
            onCountChange(updated.children_count - comment.children_count);
            comment = updated;
            return;
        }

        const index = replies.findIndex((reply) => reply.id === updated.id);
        if (index !== -1) {
            replies[index] = updated;
        }
    }

    async function deleteReply(target: CommentItem): Promise<void> {
        if (await onDelete(target)) {
            replies = replies.filter((reply) => reply.id !== target.id);
            comment.children_count = Math.max(0, comment.children_count - 1);
        }
    }

    function loadFailed(): void {
        showToast('danger', '載入回覆失敗，請稍後再試');
    }

    async function loadReplies(): Promise<void> {
        if (request.processing) {
            return;
        }

        const url = CommentChildrenController.url(comment.id, {
            query: nextCursor ? { cursor: nextCursor } : {},
        });
        const data = await request
            .get(url, {
                onHttpException: loadFailed,
                onNetworkError: loadFailed,
            })
            .catch(() => null);
        if (!data) {
            return;
        }

        const ids = new Set(replies.map((reply) => reply.id));
        replies.push(...data.comments.filter((reply) => !ids.has(reply.id)));
        if (replies.length > comment.children_count) {
            onCountChange(replies.length - comment.children_count);
            comment.children_count = replies.length;
        }
        loaded = true;
        nextCursor = data.hasMore ? data.nextCursor : null;
    }
</script>

<CommentCard
    {comment}
    {postUserId}
    onReply={comment.parent_id === null ? openReply : undefined}
    onEdit={openEdit}
    {onDelete}
/>

{#if comment.parent_id === null && (replies.length > 0 || hasMore)}
    <div
        class="relative pl-4 before:absolute before:top-0 before:bottom-0 before:left-0 before:w-0.5 before:rounded-full before:bg-zinc-300/80 before:contain-none md:pl-8 dark:before:bg-zinc-700/80"
        data-test-id="comments.children-list"
    >
        {#each replies as reply (reply.id)}
            <CommentCard
                comment={reply}
                {postUserId}
                onEdit={openEdit}
                onDelete={deleteReply}
            />
        {/each}

        {#if hasMore}
            <button
                class="mt-3 flex cursor-pointer items-center gap-2 rounded-full px-3 py-1.5 text-base font-medium text-zinc-600 transition-colors hover:bg-zinc-300/60 hover:text-zinc-900 dark:text-zinc-300 dark:hover:bg-zinc-800 dark:hover:text-zinc-50"
                data-test-id="comments.children.load-more"
                type="button"
                disabled={request.processing}
                onclick={loadReplies}
            >
                <span>{loadMoreLabel}</span>
                {#if request.processing}
                    <LoaderCircle
                        class="size-5 animate-spin"
                        aria-hidden="true"
                    />
                {:else}
                    <ChevronDown class="size-4" aria-hidden="true" />
                {/if}
            </button>
        {/if}
    </div>
{/if}
