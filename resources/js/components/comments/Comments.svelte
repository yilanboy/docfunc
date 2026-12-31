<script lang="ts">
    import { useHttp } from '@inertiajs/svelte';
    import { LoaderCircle } from '@lucide/svelte';
    import { onDestroy, tick, untrack } from 'svelte';
    import type { Attachment } from 'svelte/attachments';
    import CommentController from '@/actions/App/Http/Controllers/CommentController';
    import PostCommentController from '@/actions/App/Http/Controllers/PostCommentController';
    import CommentEditorModal, {
        type CommentEditor,
    } from '@/components/comments/CommentEditorModal.svelte';
    import CommentThread from '@/components/comments/CommentThread.svelte';
    import CommentToolbar from '@/components/comments/CommentToolbar.svelte';
    import { parseCommentNotFound } from '@/components/comments/parseCommentNotFound';
    import { showToast } from '@/lib/flashToast';
    import type {
        CommentItem,
        CommentOrder,
        CommentPageData,
        ToastPayload,
    } from '@/types';

    interface Props {
        postId: number;
        postUserId: number;
        initialComments: CommentPageData;
        totalCount?: number;
        onRootDeleted?: (redirect?: string) => void;
    }

    interface DeleteResponse {
        toast?: ToastPayload;
        redirect?: string;
    }

    let {
        postId,
        postUserId,
        initialComments,
        totalCount = $bindable(),
        onRootDeleted,
    }: Props = $props();

    const initial = untrack(() => initialComments);
    let roots = $state(initial.comments.map((comment) => ({ ...comment })));
    let nextCursor = $state(initial.hasMore ? initial.nextCursor : null);
    let order = $state<CommentOrder>('popular');
    let editor = $state.raw<CommentEditor | null>(null);
    let draft = $state('');
    let draftParentId: number | null = null;

    const loadOptions = {
        onHttpException: loadFailed,
        onNetworkError: loadFailed,
    };
    const sorting = useHttp<object, CommentPageData>();
    const paging = useHttp<object, CommentPageData>();
    const deleting = useHttp<object, DeleteResponse>();

    onDestroy(() => {
        sorting.cancel();
        paging.cancel();
        deleting.cancel();
    });

    function changeCount(delta: number): void {
        if (totalCount !== undefined) {
            totalCount = Math.max(0, totalCount + delta);
        }
    }

    function openEditor(next: CommentEditor): void {
        if (next.kind === 'create') {
            const parentId = next.replyTo?.id ?? null;
            if (draftParentId !== parentId) {
                draft = '';
                draftParentId = parentId;
            }
        }
        editor = next;
    }

    function closeEditor(source: CommentEditor, body = ''): void {
        if (source !== editor) {
            return;
        }

        if (editor.kind === 'create') {
            draft = body;
        }
        editor = null;
    }

    function addRoot(comment: CommentItem): void {
        // A concurrent page can include this comment without updating the total.
        const index = roots.findIndex((root) => root.id === comment.id);
        if (index !== -1) {
            roots.splice(index, 1);
        }
        roots.unshift(comment);
        changeCount(1);
    }

    function loadFailed(): void {
        showToast('danger', '載入留言失敗，請稍後再試');
    }

    async function changeOrder(nextOrder: CommentOrder): Promise<void> {
        if (nextOrder === order || sorting.processing) {
            return;
        }

        paging.cancel();
        const url = PostCommentController.index.url(postId, {
            query: { order: nextOrder },
        });
        const data = await sorting.get(url, loadOptions).catch(() => null);
        if (data) {
            order = nextOrder;
            roots = data.comments;
            nextCursor = data.hasMore ? data.nextCursor : null;
        }
    }

    async function loadMore(): Promise<void> {
        if (!nextCursor || paging.processing || sorting.processing) {
            return;
        }

        const url = PostCommentController.index.url(postId, {
            query: { order, cursor: nextCursor },
        });
        const data = await paging.get(url, loadOptions).catch(() => null);
        if (!data) {
            return;
        }

        const scrollY = window.scrollY;
        const ids = new Set(roots.map((comment) => comment.id));
        roots.push(...data.comments.filter((comment) => !ids.has(comment.id)));
        nextCursor = data.hasMore ? data.nextCursor : null;
        await tick();
        if (window.scrollY !== scrollY) {
            window.scrollTo({ top: scrollY, behavior: 'instant' });
        }
    }

    const observeSentinel: Attachment<HTMLDivElement> = (el) => {
        const observer = new IntersectionObserver(
            ([entry]) => {
                if (entry.isIntersecting && el.isConnected) {
                    void loadMore();
                }
            },
            { rootMargin: '0px 0px 200px 0px' },
        );
        observer.observe(el);
        return () => observer.disconnect();
    };

    async function deleteComment(target: CommentItem): Promise<boolean> {
        if (deleting.processing || !window.confirm('你確定要刪除該留言？')) {
            return false;
        }

        let missing: DeleteResponse | undefined;
        const result = await deleting
            .delete(CommentController.destroy.url(target.id), {
                onHttpException: ({ status, data }) => {
                    if (status === 404) {
                        missing = parseCommentNotFound(data);
                    }
                    if (!missing) {
                        showToast('danger', '刪除留言失敗，請稍後再試');
                    }
                },
                onNetworkError: () =>
                    showToast('danger', '刪除留言失敗，請稍後再試'),
            })
            .catch(() => missing);
        if (!result) {
            return false;
        }

        if (result.toast) {
            showToast(result.toast.status, result.toast.message);
        }
        const index = roots.findIndex((root) => root.id === target.id);
        if (index !== -1) {
            if (onRootDeleted) {
                onRootDeleted(result.redirect);
                return true;
            }
            roots.splice(index, 1);
        }
        changeCount(-1 - target.children_count);
        return true;
    }
</script>

<div
    class="w-full"
    inert={sorting.processing || deleting.processing || editor !== null}
>
    {#if totalCount !== undefined}
        <CommentToolbar
            {totalCount}
            {order}
            loading={sorting.processing}
            onOrder={changeOrder}
            onCreate={() =>
                openEditor({ kind: 'create', replyTo: null, onSave: addRoot })
            }
        />
    {/if}

    <div id="root-comment-list" data-test-id="comments.root-list">
        {#key order}
            {#each roots as comment, index (comment.id)}
                <CommentThread
                    bind:comment={roots[index]}
                    {postUserId}
                    onOpen={openEditor}
                    onDelete={deleteComment}
                    onCountChange={changeCount}
                />
            {/each}
        {/key}

        {#if nextCursor && !sorting.processing}
            {#key nextCursor}
                <div
                    {@attach observeSentinel}
                    class="mt-6 flex w-full items-center justify-center [overflow-anchor:none]"
                >
                    <span
                        class="flex gap-2 text-sm text-emerald-600 dark:text-zinc-50"
                    >
                        <LoaderCircle
                            class="size-5 animate-spin"
                            aria-hidden="true"
                        />
                        <span>顯示更多留言</span>
                    </span>
                </div>
            {/key}
        {/if}
    </div>
</div>

{#key editor}
    {#if editor}
        <CommentEditorModal {postId} {editor} {draft} onClose={closeEditor} />
    {/if}
{/key}
