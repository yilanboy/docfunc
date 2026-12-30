<script lang="ts">
    import { Link, router } from '@inertiajs/svelte';
    import { Lock, LockOpen, RotateCcw, SquarePen, X } from '@lucide/svelte';
    import PostController from '@/actions/App/Http/Controllers/PostController';
    import RestorePostController from '@/actions/App/Http/Controllers/RestorePostController';
    import TogglePostPrivacyController from '@/actions/App/Http/Controllers/TogglePostPrivacyController';
    import CategoryIcon from '@/components/CategoryIcon.svelte';
    import type { UserPostItem, UserPostsYearGroup } from '@/types';

    interface Props {
        posts: UserPostItem[];
        isOwner: boolean;
    }

    let { posts, isOwner }: Props = $props();

    let busyPostId: number | null = $state(null);

    function updatePostOptimistically(
        postId: number,
        updater: (post: UserPostItem) => UserPostItem,
    ) {
        return router.optimistic<{ postsByYear: UserPostsYearGroup[] }>(
            (props) => ({
                postsByYear: props.postsByYear.map((group) => ({
                    ...group,
                    posts: group.posts.map((item) =>
                        item.id === postId ? updater(item) : item,
                    ),
                })),
            }),
        );
    }

    function handleTogglePrivacy(post: UserPostItem): void {
        const message = post.is_private
            ? '你確定要將該文章設為公開？'
            : '你確定要將該文章設為不公開？';

        if (!window.confirm(message)) {
            return;
        }

        busyPostId = post.id;
        updatePostOptimistically(post.id, (item) => ({
            ...item,
            is_private: !item.is_private,
        })).patch(
            TogglePostPrivacyController.url(post.id),
            {},
            {
                only: ['postsByYear', 'flash'],
                preserveScroll: true,
                onFinish: () => {
                    busyPostId = null;
                },
            },
        );
    }

    function handleRestore(post: UserPostItem): void {
        if (!window.confirm('你確定要還原該文章？')) {
            return;
        }

        busyPostId = post.id;
        updatePostOptimistically(post.id, (item) => ({
            ...item,
            is_trashed: false,
        })).post(
            RestorePostController.url(post.id),
            {},
            {
                only: ['postsByYear', 'flash'],
                preserveScroll: true,
                onFinish: () => {
                    busyPostId = null;
                },
            },
        );
    }

    function handleDestroy(post: UserPostItem): void {
        if (!window.confirm('你確定要刪除文章嗎？（7 天之內可以還原）')) {
            return;
        }

        busyPostId = post.id;
        updatePostOptimistically(post.id, (item) => ({
            ...item,
            is_trashed: true,
        })).delete(
            PostController.destroy.url(post.id, { query: { stay: 1 } }),
            {
                only: ['postsByYear', 'flash'],
                preserveScroll: true,
                onFinish: () => {
                    busyPostId = null;
                },
            },
        );
    }
</script>

<ul class="space-y-1">
    {#each posts as post (post.id)}
        <li
            class="group flex items-center justify-between gap-3 rounded-lg px-2 py-3 transition-colors hover:bg-zinc-200/50 dark:hover:bg-zinc-700/40"
        >
            <div class="flex min-w-0 flex-1 items-center gap-3">
                <time
                    class="font-jetbrains-mono w-13 shrink-0 text-sm text-zinc-500 tabular-nums dark:text-zinc-400"
                    datetime={post.created_at_date ?? undefined}
                >
                    {post.created_at_md}
                </time>

                {#if post.category}
                    <span
                        class="w-4 shrink-0 text-zinc-500 dark:text-zinc-400"
                        title={post.category.name}
                    >
                        <CategoryIcon
                            name={post.category.icon}
                            class="size-4"
                        />
                    </span>
                {/if}

                <div class="flex min-w-0 items-center gap-2">
                    {#if post.is_trashed}
                        <span
                            class="truncate text-base text-zinc-500 line-through dark:text-zinc-400"
                        >
                            {post.title}
                        </span>
                        <span
                            class="shrink-0 rounded-md bg-red-100 px-2 py-0.5 text-sm font-medium text-red-700 dark:bg-red-950/60 dark:text-red-300"
                        >
                            已刪除
                        </span>
                    {:else if post.is_private}
                        <Link
                            class="dark:hover:text-lividus-300 truncate text-base font-medium text-zinc-800 transition-colors hover:text-emerald-700 dark:text-zinc-100"
                            href={post.link_with_slug}
                        >
                            {post.title}
                        </Link>
                        <span
                            class="shrink-0 rounded-md bg-zinc-200/90 px-2 py-0.5 text-sm font-medium text-zinc-600 dark:bg-zinc-700 dark:text-zinc-300"
                        >
                            未公開
                        </span>
                    {:else}
                        <Link
                            class="dark:hover:text-lividus-300 truncate text-base font-medium text-zinc-800 transition-colors hover:text-emerald-700 dark:text-zinc-100"
                            href={post.link_with_slug}
                        >
                            {post.title}
                        </Link>
                    {/if}
                </div>
            </div>

            {#if isOwner}
                <div
                    class="flex shrink-0 items-center gap-1 transition-opacity duration-150 lg:opacity-0 lg:group-focus-within:opacity-100 lg:group-hover:opacity-100"
                >
                    {#if post.is_trashed}
                        <button
                            class="inline-flex size-7 cursor-pointer items-center justify-center rounded-md text-zinc-500 transition-colors hover:bg-zinc-200/80 hover:text-zinc-900 disabled:opacity-50 dark:text-zinc-400 dark:hover:bg-zinc-600/60 dark:hover:text-zinc-50"
                            type="button"
                            title="還原文章"
                            aria-label="還原文章"
                            disabled={busyPostId === post.id}
                            onclick={() => handleRestore(post)}
                        >
                            <RotateCcw class="size-4" aria-hidden="true" />
                        </button>
                    {:else}
                        {#if post.is_private}
                            <button
                                class="inline-flex size-7 cursor-pointer items-center justify-center rounded-md text-zinc-500 transition-colors hover:bg-zinc-200/80 hover:text-zinc-900 disabled:opacity-50 dark:text-zinc-400 dark:hover:bg-zinc-600/60 dark:hover:text-zinc-50"
                                type="button"
                                title="公開文章"
                                aria-label="公開文章"
                                disabled={busyPostId === post.id}
                                onclick={() => handleTogglePrivacy(post)}
                            >
                                <Lock class="size-4" aria-hidden="true" />
                            </button>
                        {:else}
                            <button
                                class="inline-flex size-7 cursor-pointer items-center justify-center rounded-md text-zinc-500 transition-colors hover:bg-zinc-200/80 hover:text-zinc-900 disabled:opacity-50 dark:text-zinc-400 dark:hover:bg-zinc-600/60 dark:hover:text-zinc-50"
                                type="button"
                                title="關閉文章"
                                aria-label="關閉文章"
                                disabled={busyPostId === post.id}
                                onclick={() => handleTogglePrivacy(post)}
                            >
                                <LockOpen class="size-4" aria-hidden="true" />
                            </button>
                        {/if}

                        <Link
                            class="inline-flex size-7 items-center justify-center rounded-md text-zinc-500 transition-colors hover:bg-zinc-200/80 hover:text-zinc-900 dark:text-zinc-400 dark:hover:bg-zinc-600/60 dark:hover:text-zinc-50"
                            href={PostController.edit.url(post.id)}
                            title="編輯文章"
                            aria-label="編輯文章"
                        >
                            <SquarePen class="size-4" aria-hidden="true" />
                        </Link>

                        <button
                            class="inline-flex size-7 cursor-pointer items-center justify-center rounded-md text-red-500 transition-colors hover:bg-red-100 hover:text-red-700 disabled:opacity-50 dark:text-red-400 dark:hover:bg-red-950/60 dark:hover:text-red-200"
                            type="button"
                            title="刪除文章"
                            aria-label="刪除文章"
                            disabled={busyPostId === post.id}
                            onclick={() => handleDestroy(post)}
                        >
                            <X class="size-4" aria-hidden="true" />
                        </button>
                    {/if}
                </div>
            {/if}
        </li>
    {/each}
</ul>
