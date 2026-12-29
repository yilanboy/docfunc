<script lang="ts">
    import { ChevronDown, LoaderCircle } from '@lucide/svelte';
    import CommentChildrenController from '@/actions/App/Http/Controllers/CommentChildrenController';
    import CommentController from '@/actions/App/Http/Controllers/CommentController';
    import CommentCard from '@/components/comments/CommentCard.svelte';
    import { csrfFetch } from '@/lib/csrfFetch';
    import { showToast } from '@/lib/flashToast';
    import type { CommentItem, CommentPageData, ToastPayload } from '@/types';

    interface Props {
        parentId: number;
        postUserId: number;
        childrenCount: number;
        onEdit?: (comment: CommentItem) => void;
        onDeleted?: () => void;
    }

    let { parentId, postUserId, childrenCount, onEdit, onDeleted }: Props =
        $props();

    let comments = $state<CommentItem[]>([]);
    let hasMore = $state(false);
    let hasLoadedOnce = $state(false);
    let isLoading = $state(false);
    let loadMoreLabel = $state('');

    $effect(() => {
        if (!hasLoadedOnce) {
            hasMore = childrenCount > 0;
            loadMoreLabel = childrenCount > 0 ? `${childrenCount} 則回覆` : '';
        }
    });

    export function prependReply(comment: CommentItem): void {
        if (comments.some((item) => item.id === comment.id)) {
            return;
        }

        comments = [comment, ...comments];
    }

    export function updateReply(updated: CommentItem): void {
        comments = comments.map((item) =>
            item.id === updated.id ? updated : item,
        );
    }

    async function loadMoreChildren(): Promise<void> {
        if (isLoading) {
            return;
        }

        isLoading = true;

        try {
            const exclude = comments.map((item) => item.id).join(',');
            const url = CommentChildrenController.index.url(parentId, {
                query: exclude ? { exclude } : undefined,
            });
            const response = await csrfFetch(url);

            if (!response.ok) {
                throw new Error(`Failed to load replies: ${response.status}`);
            }

            const data = (await response.json()) as CommentPageData;
            const existingIds = new Set(comments.map((item) => item.id));
            const nextItems = data.comments.filter(
                (item) => !existingIds.has(item.id),
            );

            comments = [...comments, ...nextItems];
            hasMore = data.hasMore;
            hasLoadedOnce = true;
            loadMoreLabel = '顯示更多回覆';
        } catch {
            showToast('danger', '載入回覆失敗，請稍後再試');
        } finally {
            isLoading = false;
        }
    }

    async function handleDelete(comment: CommentItem): Promise<void> {
        if (!window.confirm('你確定要刪除該留言？')) {
            return;
        }

        try {
            const response = await csrfFetch(
                CommentController.destroy.url(comment.id),
                { method: 'DELETE' },
            );
            const data = (await response.json().catch(() => ({}))) as {
                toast?: ToastPayload;
            };

            if (response.status === 404) {
                if (data.toast) {
                    showToast(data.toast.status, data.toast.message);
                }
                comments = comments.filter((item) => item.id !== comment.id);
                return;
            }

            if (!response.ok) {
                showToast('danger', '刪除留言失敗，請稍後再試');
                return;
            }

            comments = comments.filter((item) => item.id !== comment.id);
            if (data.toast) {
                showToast(data.toast.status, data.toast.message);
            }
            onDeleted?.();
        } catch {
            showToast('danger', '刪除留言失敗，請稍後再試');
        }
    }
</script>

<div
    class="relative pl-4 before:absolute before:top-0 before:bottom-0 before:left-0 before:w-0.5 before:rounded-full before:bg-zinc-300/80 before:contain-none md:pl-8 dark:before:bg-zinc-700/80"
    data-test-id="comments.children-list"
>
    {#each comments as comment (comment.id)}
        <CommentCard {comment} {postUserId} {onEdit} onDelete={handleDelete} />
    {/each}

    {#if hasMore}
        <button
            class="mt-3 flex cursor-pointer items-center gap-2 rounded-full px-3 py-1.5 text-base font-medium text-zinc-600 transition-colors hover:bg-zinc-300/60 hover:text-zinc-900 dark:text-zinc-300 dark:hover:bg-zinc-800 dark:hover:text-zinc-50"
            data-test-id="comments.children.load-more"
            type="button"
            disabled={isLoading}
            onclick={loadMoreChildren}
        >
            <span>{loadMoreLabel}</span>

            {#if isLoading}
                <LoaderCircle class="size-5 animate-spin" aria-hidden="true" />
            {:else}
                <ChevronDown class="size-4" aria-hidden="true" />
            {/if}
        </button>
    {/if}
</div>
