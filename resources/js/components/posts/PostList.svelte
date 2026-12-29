<script lang="ts">
    import { Link, router } from '@inertiajs/svelte';
    import {
        Calendar,
        ChevronLeft,
        ChevronRight,
        MessageSquareText,
        Sparkles,
        Tags,
        User,
        Wrench,
    } from '@lucide/svelte';
    import type { Component } from 'svelte';
    import CategoryIcon from '@/components/CategoryIcon.svelte';
    import Card from '@/components/ui/Card.svelte';
    import TabsButton from '@/components/ui/TabsButton.svelte';
    import TabsNav from '@/components/ui/TabsNav.svelte';
    import Tag from '@/components/ui/Tag.svelte';
    import type { PaginatedPosts, PostOrder } from '@/types';

    interface Props {
        posts: PaginatedPosts;
        order: PostOrder;
        badge: string;
    }

    interface OrderTab {
        value: PostOrder;
        label: string;
        icon: Component;
    }

    const orderTabs: OrderTab[] = [
        { value: 'latest', label: '最新文章', icon: Sparkles },
        { value: 'recent', label: '最近更新', icon: Wrench },
        { value: 'comment', label: '最多留言', icon: MessageSquareText },
    ];

    let { posts, order, badge }: Props = $props();

    function changeOrder(nextOrder: PostOrder): void {
        if (nextOrder === order) {
            return;
        }

        router.get(
            window.location.pathname,
            { order: nextOrder },
            { preserveState: true, preserveScroll: false },
        );
    }

    function formatPageLabel(raw: string): string {
        if (raw.includes('Previous') || raw.includes('&laquo;')) {
            return 'prev';
        }

        if (raw.includes('Next') || raw.includes('&raquo;')) {
            return 'next';
        }

        return raw;
    }
</script>

<div class="space-y-6">
    <!-- Sort tabs & badge -->
    <div class="flex w-full text-sm md:flex-row md:justify-between">
        <TabsNav class="md:w-fit" aria-label="文章排序">
            {#each orderTabs as tab (tab.value)}
                <TabsButton
                    id={`${tab.value}-tab-button`}
                    class={tab.value === order
                        ? 'rounded-[calc(var(--radius-xl)-(--spacing(1)))] bg-zinc-50 text-zinc-900 dark:bg-zinc-800 dark:text-zinc-50'
                        : 'text-zinc-600 hover:text-zinc-900 dark:text-zinc-300 dark:hover:text-zinc-50'}
                    aria-pressed={tab.value === order}
                    onclick={() => changeOrder(tab.value)}
                >
                    <tab.icon class="size-3.5 shrink-0" aria-hidden="true" />
                    <span>{tab.label}</span>
                </TabsButton>
            {/each}
        </TabsNav>

        <div
            class="hidden items-center justify-center rounded-xl border border-zinc-300 bg-zinc-50/95 px-3 py-1.5 md:flex dark:border-zinc-700/70 dark:bg-zinc-800/95 dark:text-zinc-50"
        >
            {badge}
        </div>
    </div>

    <!-- Post list -->
    {#if posts.data.length > 0}
        {#each posts.data as post (post.id)}
            <Card
                class="group dark:hover:border-lividus-500/80 relative isolate grid cursor-pointer grid-cols-1 gap-4 overflow-hidden p-4 transition-colors hover:border-emerald-400"
            >
                <!-- Category icon watermark -->
                <div
                    class="pointer-events-none absolute -right-4 -bottom-16 z-0 size-56 rotate-12 text-zinc-200/60 transition-all duration-300 group-hover:right-0 group-hover:-bottom-4 dark:text-zinc-700/60"
                >
                    <CategoryIcon name={post.category.icon} class="size-full" />
                </div>

                <!-- Card link overlay -->
                <Link
                    class="absolute inset-0 z-20"
                    href={post.link_with_slug}
                    title={post.title}
                />

                <!-- Title -->
                <div class="z-10">
                    <h2
                        class="group-gradient-underline-grow inline text-xl font-semibold dark:text-zinc-50"
                    >
                        {post.title}
                    </h2>
                </div>

                <!-- Excerpt -->
                {#if post.excerpt}
                    <div class="z-10 text-base leading-relaxed text-zinc-500">
                        {post.excerpt}
                    </div>
                {/if}

                <!-- Tags -->
                {#if post.tags_count > 0}
                    <div
                        class="z-20 flex w-fit flex-wrap items-center text-base"
                    >
                        <Tags
                            class="dark:text-lividus-700 mr-1 size-4 text-emerald-200"
                            aria-hidden="true"
                        />

                        {#each post.tags as tag (tag.id)}
                            <Tag href={`/tags/${tag.id}`}>{tag.name}</Tag>
                        {/each}
                    </div>
                {/if}

                <!-- Metadata -->
                <div
                    class="z-10 hidden space-x-2 text-base text-neutral-500 md:flex md:items-center"
                >
                    <div class="flex items-center">
                        <CategoryIcon
                            name={post.category.icon}
                            class="size-4 shrink-0"
                        />
                        <span class="ml-2">{post.category.name}</span>
                    </div>

                    <div>&bull;</div>

                    <div class="flex items-center">
                        <User class="size-4 shrink-0" aria-hidden="true" />
                        <span class="ml-2">{post.user.name}</span>
                    </div>

                    <div>&bull;</div>

                    <div class="flex items-center">
                        <Calendar class="size-4 shrink-0" aria-hidden="true" />
                        <time
                            class="ml-2"
                            datetime={post.created_at_date ?? undefined}
                        >
                            {post.created_at_human}
                        </time>
                    </div>

                    <div>&bull;</div>

                    <div class="flex items-center">
                        <MessageSquareText
                            class="size-4 shrink-0"
                            aria-hidden="true"
                        />
                        <span class="ml-2">{post.comments_count}</span>
                    </div>
                </div>
            </Card>
        {/each}
    {:else}
        <Card
            class="flex h-36 w-full items-center justify-center p-4 transition duration-150 ease-in hover:-translate-x-2 dark:text-zinc-50"
        >
            <span>Whoops！此分類底下還沒有文章，趕緊寫一篇吧！</span>
        </Card>
    {/if}

    <!-- Pagination -->
    {#if posts.last_page > 1}
        <nav
            class="flex items-center justify-center gap-1 pt-2"
            aria-label="Pagination Navigation"
        >
            {#each posts.links as link, index (index)}
                {#if link.url === null}
                    <span
                        class="inline-flex h-9 min-w-9 items-center justify-center rounded-lg border border-zinc-200 bg-zinc-50/60 px-2.5 text-sm text-zinc-400 dark:border-zinc-700/60 dark:bg-zinc-800/60 dark:text-zinc-500"
                        aria-disabled="true"
                    >
                        {#if formatPageLabel(link.label) === 'prev'}
                            <ChevronLeft class="size-4" aria-hidden="true" />
                        {:else if formatPageLabel(link.label) === 'next'}
                            <ChevronRight class="size-4" aria-hidden="true" />
                        {:else}
                            {formatPageLabel(link.label)}
                        {/if}
                    </span>
                {:else}
                    <Link
                        href={link.url}
                        aria-current={link.active ? 'page' : undefined}
                        class={`inline-flex h-9 min-w-9 items-center justify-center rounded-lg border px-2.5 text-sm transition-colors ${
                            link.active
                                ? 'dark:border-lividus-500 dark:bg-lividus-600 border-emerald-500 bg-emerald-600 font-medium text-white'
                                : 'border-zinc-300 bg-zinc-50 text-zinc-700 hover:bg-zinc-200 dark:border-zinc-700 dark:bg-zinc-800 dark:text-zinc-200 dark:hover:bg-zinc-700'
                        }`}
                    >
                        {#if formatPageLabel(link.label) === 'prev'}
                            <ChevronLeft class="size-4" aria-hidden="true" />
                        {:else if formatPageLabel(link.label) === 'next'}
                            <ChevronRight class="size-4" aria-hidden="true" />
                        {:else}
                            {formatPageLabel(link.label)}
                        {/if}
                    </Link>
                {/if}
            {/each}
        </nav>
    {/if}
</div>
