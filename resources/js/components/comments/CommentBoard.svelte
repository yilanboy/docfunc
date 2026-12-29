<script lang="ts">
    import { page } from '@inertiajs/svelte';
    import {
        ListFilter,
        LoaderCircle,
        MessageCircle,
        MessageSquareText,
    } from '@lucide/svelte';
    import CommentController from '@/actions/App/Http/Controllers/CommentController';
    import PostCommentController from '@/actions/App/Http/Controllers/PostCommentController';
    import CommentCard from '@/components/comments/CommentCard.svelte';
    import CommentChildrenList from '@/components/comments/CommentChildrenList.svelte';
    import CreateCommentModal from '@/components/comments/CreateCommentModal.svelte';
    import EditCommentModal from '@/components/comments/EditCommentModal.svelte';
    import { csrfFetch } from '@/lib/csrfFetch';
    import { showToast } from '@/lib/flashToast';
    import { highlightAllInElement, highlightObserver } from '@/shiki';
    import type {
        AppPageProps,
        CommentItem,
        CommentOrder,
        CommentPageData,
        ToastPayload,
    } from '@/types';

    interface Props {
        postId: number;
        postUserId: number;
        initialCount: number;
        initialComments: CommentPageData;
    }

    const orderOptions: Array<{ value: CommentOrder; label: string }> = [
        { value: 'popular', label: '熱門留言' },
        { value: 'latest', label: '由新到舊' },
        { value: 'oldest', label: '由舊到新' },
    ];

    let { postId, postUserId, initialCount, initialComments }: Props = $props();

    let commentCounts = $state(0);
    let comments = $state<CommentItem[]>([]);
    let hasMore = $state(false);
    let order = $state<CommentOrder>('popular');
    let isOrderDropdownOpen = $state(false);
    let isLoadingMore = $state(false);
    let isChangingOrder = $state(false);

    let boardRef: HTMLDivElement | undefined = $state();
    let orderDropdownRef: HTMLDivElement | undefined = $state();
    let sentinelRef: HTMLDivElement | undefined = $state();
    let createModalRef: CreateCommentModal | undefined = $state();
    let editModalRef: EditCommentModal | undefined = $state();
    const childrenRefs: Record<number, CommentChildrenList | undefined> = {};

    const currentUser = $derived(
        (page.props as unknown as AppPageProps).auth?.user ?? null,
    );

    $effect(() => {
        const _id = postId;
        void _id;
        commentCounts = initialCount;
        comments = initialComments.comments;
        hasMore = initialComments.hasMore;
        order = 'popular';
    });

    $effect(() => {
        const root = boardRef;
        if (!root) {
            return;
        }

        let cancelled = false;
        let observer: MutationObserver | null = null;

        void (async () => {
            await highlightAllInElement(root);
            if (cancelled) {
                return;
            }
            observer = await highlightObserver(root);
            if (cancelled) {
                observer.disconnect();
                observer = null;
            }
        })();

        return () => {
            cancelled = true;
            observer?.disconnect();
        };
    });

    $effect(() => {
        const el = sentinelRef;
        if (!el || !hasMore) {
            return;
        }

        const observer = new IntersectionObserver((entries) => {
            if (entries.some((entry) => entry.isIntersecting)) {
                void loadMoreComments();
            }
        });

        observer.observe(el);

        return () => observer.disconnect();
    });

    function handleWindowClick(event: MouseEvent): void {
        if (
            isOrderDropdownOpen &&
            orderDropdownRef &&
            event.target instanceof Node &&
            !orderDropdownRef.contains(event.target)
        ) {
            isOrderDropdownOpen = false;
        }
    }

    async function changeOrder(nextOrder: CommentOrder): Promise<void> {
        isOrderDropdownOpen = false;

        if (nextOrder === order || isChangingOrder) {
            return;
        }

        isChangingOrder = true;
        order = nextOrder;

        try {
            const url = PostCommentController.index.url(postId, {
                query: { order: nextOrder },
            });
            const response = await csrfFetch(url);

            if (!response.ok) {
                throw new Error(`Order switch failed: ${response.status}`);
            }

            const data = (await response.json()) as CommentPageData;
            comments = data.comments;
            hasMore = data.hasMore;
        } catch {
            showToast('danger', '載入留言失敗，請稍後再試');
        } finally {
            isChangingOrder = false;
        }
    }

    async function loadMoreComments(): Promise<void> {
        if (isLoadingMore || !hasMore) {
            return;
        }

        isLoadingMore = true;
        const scrollY = window.scrollY;

        try {
            const exclude = comments.map((item) => item.id).join(',');
            const url = PostCommentController.index.url(postId, {
                query: {
                    order,
                    ...(exclude ? { exclude } : {}),
                },
            });
            const response = await csrfFetch(url);

            if (!response.ok) {
                throw new Error(`Load more failed: ${response.status}`);
            }

            const data = (await response.json()) as CommentPageData;
            const existingIds = new Set(comments.map((item) => item.id));
            const nextItems = data.comments.filter(
                (item) => !existingIds.has(item.id),
            );

            comments = [...comments, ...nextItems];
            hasMore = data.hasMore;

            requestAnimationFrame(() => {
                window.scrollTo({ top: scrollY, behavior: 'instant' });
            });
        } catch {
            showToast('danger', '載入留言失敗，請稍後再試');
        } finally {
            isLoadingMore = false;
        }
    }

    function handleCreated(comment: CommentItem): void {
        commentCounts += 1;

        if (comment.parent_id === null) {
            comments = [comment, ...comments];
            return;
        }

        childrenRefs[comment.parent_id]?.prependReply(comment);
        comments = comments.map((item) =>
            item.id === comment.parent_id
                ? { ...item, children_count: item.children_count + 1 }
                : item,
        );
    }

    function handleUpdated(comment: CommentItem): void {
        if (comment.parent_id === null) {
            comments = comments.map((item) =>
                item.id === comment.id ? comment : item,
            );
            return;
        }

        childrenRefs[comment.parent_id]?.updateReply(comment);
    }

    async function handleDeleteRoot(comment: CommentItem): Promise<void> {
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
            commentCounts = Math.max(
                0,
                commentCounts - 1 - comment.children_count,
            );
            if (data.toast) {
                showToast(data.toast.status, data.toast.message);
            }
        } catch {
            showToast('danger', '刪除留言失敗，請稍後再試');
        }
    }
</script>

<svelte:window onclick={handleWindowClick} />

<div bind:this={boardRef} class="w-full">
    <div class="mt-6 w-full">
        <div class="flex justify-between">
            <div class="flex items-center justify-center gap-6">
                <div class="flex items-center gap-2 dark:text-zinc-50">
                    <MessageSquareText class="size-5" aria-hidden="true" />
                    <span>{commentCounts}</span>
                    則留言
                </div>

                <div
                    bind:this={orderDropdownRef}
                    class="relative inline-block text-left"
                >
                    <button
                        class="inline-flex w-full cursor-pointer items-center justify-center gap-2 text-zinc-900 dark:text-zinc-50"
                        data-test-id="comments.order.toggle"
                        type="button"
                        onclick={() =>
                            (isOrderDropdownOpen = !isOrderDropdownOpen)}
                    >
                        {#if isChangingOrder}
                            <LoaderCircle
                                class="size-5 animate-spin"
                                aria-hidden="true"
                            />
                        {:else}
                            <ListFilter class="size-5" aria-hidden="true" />
                        {/if}
                        <span>排序依據</span>
                    </button>

                    {#if isOrderDropdownOpen}
                        <div
                            class="absolute right-0 z-10 mt-2 w-32 origin-top-right rounded-xl border border-zinc-300 bg-zinc-50/95 shadow-lg focus:outline-hidden dark:border-zinc-700/70 dark:bg-zinc-800/95"
                        >
                            <div class="w-full py-1">
                                {#each orderOptions as option (option.value)}
                                    <button
                                        data-order-value={option.value}
                                        data-test-id="comments.order.option"
                                        type="button"
                                        class={`flex w-full cursor-pointer justify-start px-4 py-2 ${
                                            order === option.value
                                                ? 'bg-zinc-200 text-zinc-900 outline-hidden dark:bg-zinc-600 dark:text-zinc-50'
                                                : 'text-zinc-700 hover:bg-zinc-100 dark:text-zinc-400 dark:hover:bg-zinc-700'
                                        }`}
                                        onclick={() =>
                                            changeOrder(option.value)}
                                    >
                                        {option.label}
                                    </button>
                                {/each}
                            </div>
                        </div>
                    {/if}
                </div>
            </div>

            <button
                class="before:bg-lividus-600 group dark:bg-lividus-700 relative transform-[translateZ(0)] cursor-pointer overflow-hidden rounded-xl bg-emerald-600 px-6 py-2 before:absolute before:bottom-0 before:left-0 before:h-full before:w-full before:origin-bottom-right before:scale-x-0 before:transition before:duration-500 before:ease-in-out hover:before:origin-top-left hover:before:scale-x-100 dark:before:bg-emerald-700"
                type="button"
                onclick={() =>
                    createModalRef?.open({ parentId: null, replyTo: '' })}
            >
                <div
                    class="relative z-0 flex items-center text-lg text-zinc-200 transition duration-500 ease-in-out"
                >
                    <MessageCircle class="size-5" aria-hidden="true" />
                    <span class="ml-2">
                        {currentUser !== null ? '新增留言' : '訪客留言'}
                    </span>
                </div>
            </button>
        </div>
    </div>

    <div
        class="w-full"
        id="root-comment-list"
        data-test-id="comments.root-list"
    >
        {#each comments as comment (comment.id)}
            <CommentCard
                {comment}
                {postUserId}
                replyable={true}
                onEdit={(item) => editModalRef?.open(item)}
                onDelete={handleDeleteRoot}
                onReply={(item) =>
                    createModalRef?.open({
                        parentId: item.id,
                        replyTo: item.user_name ?? '訪客',
                    })}
            />

            <CommentChildrenList
                bind:this={childrenRefs[comment.id]}
                parentId={comment.id}
                {postUserId}
                childrenCount={comment.children_count}
                onEdit={(item) => editModalRef?.open(item)}
                onDeleted={() => {
                    commentCounts = Math.max(0, commentCounts - 1);
                }}
            />
        {/each}

        {#if hasMore}
            <div
                bind:this={sentinelRef}
                class="mt-6 flex w-full items-center justify-center"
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
        {/if}
    </div>

    <CreateCommentModal
        bind:this={createModalRef}
        {postId}
        onCreated={handleCreated}
    />

    {#if currentUser !== null}
        <EditCommentModal bind:this={editModalRef} onUpdated={handleUpdated} />
    {/if}
</div>
