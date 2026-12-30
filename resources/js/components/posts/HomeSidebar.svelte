<script lang="ts">
    import { Link } from '@inertiajs/svelte';
    import {
        FileCodeCorner,
        LinkHorizontal,
        Pencil,
        Rss,
        Tags,
    } from '@lucide/svelte';
    import { onDestroy } from 'svelte';
    import PostController from '@/actions/App/Http/Controllers/PostController';
    import TagController from '@/actions/App/Http/Controllers/TagController';
    import Card from '@/components/ui/Card.svelte';
    import Tag from '@/components/ui/Tag.svelte';
    import type { SidebarData } from '@/types';

    interface Props {
        sidebar: SidebarData;
    }

    let { sidebar }: Props = $props();

    let rssLinkLabel = $state('訂閱 RSS');
    let resetTimer: ReturnType<typeof setTimeout> | null = null;

    function copyWebFeedUrl(event: MouseEvent): void {
        event.preventDefault();

        navigator.clipboard.writeText(sidebar.feedUrl).then(
            () => (rssLinkLabel = '複製成功'),
            () => (rssLinkLabel = '複製失敗'),
        );

        if (resetTimer) {
            clearTimeout(resetTimer);
        }

        resetTimer = setTimeout(() => {
            rssLinkLabel = '複製 RSS 網址';
            resetTimer = null;
        }, 2000);
    }

    onDestroy(() => {
        if (resetTimer) {
            clearTimeout(resetTimer);
        }
    });
</script>

<div class="space-y-6">
    <!-- Intro -->
    <Card class="group p-4 dark:text-zinc-50">
        <p
            class="font-jetbrains-mono w-full bg-linear-to-r from-green-500 via-emerald-500 to-teal-500 bg-clip-text text-center text-xl font-semibold text-transparent dark:border-white dark:from-indigo-500 dark:via-violet-500 dark:to-purple-500"
        >
            echo 'Hello World';
        </p>

        <hr class="my-4 h-[1px] border-0 bg-zinc-300 dark:bg-zinc-700" />

        <span class="group-gradient-underline-grow leading-relaxed">
            這是一個使用 Laravel + Svelte + Inertia
            開發的部落格，用來記錄自己學習的過程，與生活上的大小事。🚀
        </span>

        <div class="mt-8 flex items-center justify-center">
            <Link
                class="before:bg-lividus-600 group dark:bg-lividus-700 relative flex w-full transform-[translateZ(0)] items-center justify-center overflow-hidden rounded-lg bg-emerald-600 px-4 py-2 before:absolute before:top-1/2 before:left-1/2 before:size-8 before:-translate-x-1/2 before:-translate-y-1/2 before:scale-0 before:rounded-full before:opacity-0 before:transition before:duration-700 before:ease-in-out hover:before:scale-[10] hover:before:opacity-100 dark:before:bg-emerald-700"
                href={PostController.create.url()}
            >
                <div
                    class="relative z-0 flex items-center text-zinc-200 transition duration-500 ease-in-out"
                >
                    <Pencil class="size-5" aria-hidden="true" />
                    <span class="ml-2">新增文章</span>
                </div>
            </Link>
        </div>
    </Card>

    <!-- RSS -->
    <Card class="p-4 dark:text-zinc-50">
        <div class="flex items-center justify-center">
            <Rss class="size-5" aria-hidden="true" />
            <span class="ml-2">RSS 訂閱</span>
        </div>

        <hr class="my-4 h-[1px] border-0 bg-zinc-300 dark:bg-zinc-700" />

        <span class="group-gradient-underline-grow leading-relaxed">
            取得最新文章的通知！🔔
        </span>

        <div class="mt-8 flex items-center justify-center">
            <a
                class="flex w-full items-center justify-center rounded-lg bg-zinc-500 px-4 py-2 tracking-widest text-zinc-50 ring-zinc-300 transition duration-150 ease-in-out hover:bg-zinc-600 focus:ring-3 focus:outline-hidden active:bg-zinc-500 dark:bg-zinc-600 dark:ring-zinc-800 dark:hover:bg-zinc-500 dark:active:bg-zinc-600"
                href={sidebar.feedUrl}
                onclick={copyWebFeedUrl}
            >
                <Rss class="size-5 h-lh" aria-hidden="true" />
                <span class="ml-2">{rssLinkLabel}</span>
            </a>
        </div>
    </Card>

    <!-- Popular tags -->
    {#if sidebar.popularTags.length > 0}
        <Card class="p-4 dark:text-zinc-50">
            <div class="flex items-center justify-center">
                <Tags class="size-5" aria-hidden="true" />
                <span class="ml-2">熱門標籤</span>
            </div>

            <hr class="my-4 h-[1px] border-0 bg-zinc-300 dark:bg-zinc-700" />

            <div class="flex flex-wrap">
                {#each sidebar.popularTags as popularTag (popularTag.id)}
                    <Tag href={TagController.show.url(popularTag.id)}>
                        {popularTag.name}
                    </Tag>
                {/each}
            </div>
        </Card>
    {/if}

    <!-- Recommended links -->
    {#if sidebar.links.length > 0}
        <Card class="p-4 dark:text-zinc-50">
            <div class="flex items-center justify-center">
                <FileCodeCorner class="size-5" aria-hidden="true" />
                <span class="ml-2">學習資源推薦</span>
            </div>

            <hr class="my-4 h-[1px] border-0 bg-zinc-300 dark:bg-zinc-700" />

            <div class="flex flex-col">
                {#each sidebar.links as link (link.id)}
                    <a
                        class="flex items-center rounded-md p-2 hover:bg-zinc-200 dark:text-zinc-50 dark:hover:bg-zinc-700"
                        href={link.url}
                        target="_blank"
                        rel="nofollow noopener noreferrer"
                    >
                        <span class="mr-2 flex h-lh items-center">
                            <LinkHorizontal class="size-5" aria-hidden="true" />
                        </span>
                        {link.title}
                    </a>
                {/each}
            </div>
        </Card>
    {/if}
</div>
