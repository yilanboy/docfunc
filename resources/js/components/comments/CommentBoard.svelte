<script lang="ts">
    import { usePage } from '@inertiajs/svelte';
    import {
        ListFilter,
        LoaderCircle,
        MessageCircle,
        MessageSquareText,
    } from '@lucide/svelte';
    import { onDestroy, tick } from 'svelte';
    import type { Attachment } from 'svelte/attachments';
    import { cubicIn, cubicOut } from 'svelte/easing';
    import { prefersReducedMotion } from 'svelte/motion';
    import { scale } from 'svelte/transition';
    import CommentComposerModal from '@/components/comments/CommentComposerModal.svelte';
    import CommentThread from '@/components/comments/CommentThread.svelte';
    import {
        CommentsController,
        setCommentsContext,
    } from '@/components/comments/commentStore.svelte';
    import { cn } from '@/lib/utils';
    import type { AppPageProps, CommentOrder, CommentPageData } from '@/types';

    interface Props {
        postId: number;
        postUserId: number;
        initialCount: number;
        initialComments: CommentPageData;
        onCountChange?: (count: number) => void;
    }

    const orderOptions: Array<{ value: CommentOrder; label: string }> = [
        { value: 'popular', label: '熱門留言' },
        { value: 'latest', label: '由新到舊' },
        { value: 'oldest', label: '由舊到新' },
    ];

    let {
        postId,
        postUserId,
        initialCount,
        initialComments,
        onCountChange,
    }: Props = $props();

    // eslint-disable-next-line svelte/no-unused-svelte-ignore
    // svelte-ignore state_referenced_locally
    const comments = new CommentsController({
        postId,
        postUserId,
        initialCount,
        initialComments,
    });

    setCommentsContext(comments);

    $effect(() => {
        onCountChange?.(comments.totalCount);
    });

    onDestroy(() => {
        comments.destroy();
    });

    const SENTINEL_MARGIN_PX = 200;

    let isOrderDropdownOpen = $state(false);
    let orderDropdownRef: HTMLDivElement | undefined = $state();
    let sentinelEl = $state<HTMLDivElement | undefined>();

    const page = usePage<AppPageProps>();
    const currentUser = $derived(page.props.auth?.user ?? null);

    function isSentinelNearViewport(): boolean {
        if (!sentinelEl) {
            return false;
        }

        const rect = sentinelEl.getBoundingClientRect();

        return (
            rect.top <= window.innerHeight + SENTINEL_MARGIN_PX &&
            rect.bottom >= 0
        );
    }

    async function loadMoreUntilFilled(): Promise<void> {
        while (comments.hasMore && isSentinelNearViewport()) {
            const loaded = await comments.loadMore();
            if (!loaded) {
                break;
            }
        }
    }

    const observeSentinel: Attachment<HTMLDivElement> = (el) => {
        sentinelEl = el;

        const observer = new IntersectionObserver(
            (entries) => {
                if (entries.some((entry) => entry.isIntersecting)) {
                    void loadMoreUntilFilled();
                }
            },
            { rootMargin: `0px 0px ${SENTINEL_MARGIN_PX}px 0px` },
        );

        observer.observe(el);

        return () => {
            observer.disconnect();
            if (sentinelEl === el) {
                sentinelEl = undefined;
            }
        };
    };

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

    async function selectOrder(nextOrder: CommentOrder): Promise<void> {
        isOrderDropdownOpen = false;
        await comments.changeOrder(nextOrder);
        await tick();
        void loadMoreUntilFilled();
    }
</script>

<svelte:window onclick={handleWindowClick} />

<div class="w-full">
    <div class="mt-6 w-full">
        <div class="flex justify-between">
            <div class="flex items-center justify-center gap-6">
                <div class="flex items-center gap-2 dark:text-zinc-50">
                    <MessageSquareText class="size-5" aria-hidden="true" />
                    <span>{comments.totalCount}</span>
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
                            (isOrderDropdownOpen = !isOrderDropdownOpen)
                        }
                    >
                        {#if comments.loadingOrder}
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
                            in:scale={{
                                start: 0.95,
                                duration: prefersReducedMotion.current
                                    ? 0
                                    : 100,
                                easing: cubicOut,
                            }}
                            out:scale={{
                                start: 0.95,
                                duration: prefersReducedMotion.current ? 0 : 75,
                                easing: cubicIn,
                            }}
                        >
                            <div class="w-full py-1">
                                {#each orderOptions as option (option.value)}
                                    <button
                                        data-order-value={option.value}
                                        data-test-id="comments.order.option"
                                        type="button"
                                        class={cn(
                                            'flex w-full cursor-pointer justify-start px-4 py-2',
                                            comments.order === option.value
                                                ? 'bg-zinc-200 text-zinc-900 outline-hidden dark:bg-zinc-600 dark:text-zinc-50'
                                                : 'text-zinc-700 hover:bg-zinc-100 dark:text-zinc-400 dark:hover:bg-zinc-700',
                                        )}
                                        onclick={() =>
                                            selectOrder(option.value)
                                        }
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
                onclick={() => comments.openCreate(null)}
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
        {#each comments.threads as thread (thread.comment.id)}
            <CommentThread {thread} />
        {/each}

        {#if comments.hasMore}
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
        {/if}
    </div>

    <CommentComposerModal />
</div>
