<script lang="ts">
    import { Link } from '@inertiajs/svelte';
    import {
        BookOpen,
        Calendar,
        MessageSquareText,
        Tags,
        Wrench,
    } from '@lucide/svelte';
    import type { Attachment } from 'svelte/attachments';
    import TagController from '@/actions/App/Http/Controllers/TagController';
    import UserController from '@/actions/App/Http/Controllers/UserController';
    import CategoryIcon from '@/components/CategoryIcon.svelte';
    import CommentBoard from '@/components/comments/CommentBoard.svelte';
    import DesktopMenu from '@/components/posts/DesktopMenu.svelte';
    import LightboxModal, {
        type LightboxState,
    } from '@/components/posts/LightboxModal.svelte';
    import MobileMenu from '@/components/posts/MobileMenu.svelte';
    import PostOutline from '@/components/posts/PostOutline.svelte';
    import ProgressBar from '@/components/posts/ProgressBar.svelte';
    import ScrollToTopButton from '@/components/posts/ScrollToTopButton.svelte';
    import Card from '@/components/ui/Card.svelte';
    import Tag from '@/components/ui/Tag.svelte';
    import { processTwitterOembeds } from '@/oembed/embed-twitter-oembed';
    import { processYoutubeOembeds } from '@/oembed/embed-youtube-oembed';
    import { codeBlockHelper } from '@/reader-helpers/code-block-helper';
    import { imageBlockHelper } from '@/reader-helpers/image-block-helper';
    import type { CommentPageData, PostDetail } from '@/types';

    interface Props {
        post: PostDetail;
        canManage: boolean;
        initialComments: CommentPageData;
    }

    let { post, canManage, initialComments }: Props = $props();

    let commentsCount = $derived(post.comments_count);
    let postBodyRef: HTMLDivElement | undefined = $state();
    let postCardRef: HTMLDivElement | undefined = $state();
    let lightbox = $state<LightboxState>(null);

    const enhancePostBody: Attachment<HTMLDivElement> = (bodyEl) => {
        let cancelled = false;
        const cleanups: Array<() => void> = [];

        if (window.location.hash !== '') {
            document
                .querySelector(window.location.hash)
                ?.scrollIntoView({ behavior: 'smooth' });
        }

        void (async () => {
            if (bodyEl.querySelector('pre')) {
                const { highlightAllInElement } = await import('@/shiki');
                await highlightAllInElement(bodyEl);
                if (cancelled) {
                    return;
                }
            }

            if (bodyEl.querySelector('code.language-mermaid')) {
                const { renderMermaidDiagrams } = await import('@/mermaid');
                await renderMermaidDiagrams(bodyEl, (svg) => {
                    lightbox = { kind: 'mermaid', svg };
                });
                if (cancelled) {
                    return;
                }
            }

            cleanups.push(
                codeBlockHelper(bodyEl, (html) => {
                    lightbox = { kind: 'pre', html };
                }),
            );
            cleanups.push(
                imageBlockHelper(bodyEl, (src, alt) => {
                    lightbox = { kind: 'image', src, alt };
                }),
            );
            processYoutubeOembeds(bodyEl);
            await processTwitterOembeds(bodyEl);
        })();

        return () => {
            cancelled = true;
            lightbox = null;
            for (const cleanup of cleanups) {
                cleanup();
            }
        };
    };
</script>

{#key post.id}
    <div class="relative grow">
        <ProgressBar target={postCardRef} />

        <ScrollToTopButton />

        <div class="container mx-auto">
            <div class="flex items-stretch justify-center lg:space-x-4">
                <!-- Outline sidebar -->
                <div class="hidden min-w-0 xl:block xl:w-1/5 xl:shrink-0">
                    <div
                        class="sticky top-20 flex h-[calc(100dvh-10rem)] flex-col justify-center"
                    >
                        <PostOutline bodyEl={postBodyRef} />
                    </div>
                </div>

                <!-- Main article column -->
                <div
                    class="flex w-full max-w-3xl flex-col items-center justify-start px-4 pb-12 xl:px-0"
                >
                    {#if canManage}
                        <MobileMenu postId={post.id} />
                    {/if}

                    <div bind:this={postCardRef} class="w-full">
                        <Card class="w-full overflow-hidden">
                            <article>
                                {#if post.cover_image_url}
                                    <div
                                        class="border-b border-zinc-200/80 dark:border-zinc-700/70"
                                        id="post-cover-image"
                                    >
                                        <img
                                            class="w-full"
                                            src={post.cover_image_url}
                                            alt={post.title}
                                        />
                                    </div>
                                {/if}

                                <div class="p-5 sm:p-8">
                                    <header
                                        class="border-b border-zinc-200/80 pb-6 dark:border-zinc-700/70"
                                    >
                                        <h1
                                            class="text-2xl leading-snug font-bold tracking-tight text-zinc-900 sm:text-3xl md:text-4xl dark:text-zinc-50"
                                        >
                                            {post.title}
                                        </h1>

                                        <div
                                            class="mt-4 flex flex-wrap items-center gap-x-4 gap-y-2 text-sm text-zinc-500 dark:text-zinc-400"
                                        >
                                            <div
                                                class="inline-flex items-center gap-1.5"
                                            >
                                                <CategoryIcon
                                                    name={post.category.icon}
                                                    class="size-4 shrink-0"
                                                />
                                                <span>
                                                    {post.category.name}
                                                </span>
                                            </div>

                                            <div
                                                class="inline-flex items-center gap-1.5"
                                                title="發布時間"
                                            >
                                                <Calendar
                                                    class="size-4 shrink-0"
                                                    aria-hidden="true"
                                                />
                                                <time
                                                    class="font-jetbrains-mono tabular-nums"
                                                    datetime={
                                                        post.created_at_date ??
                                                        undefined
                                                    }
                                                >
                                                    {post.created_at_date}
                                                </time>
                                            </div>

                                            {#if post.is_revised}
                                                <div
                                                    class="inline-flex items-center gap-1.5"
                                                    title="最後更新時間"
                                                >
                                                    <Wrench
                                                        class="size-4 shrink-0"
                                                        aria-hidden="true"
                                                    />
                                                    <time
                                                        class="font-jetbrains-mono tabular-nums"
                                                        datetime={
                                                            post.updated_at_date ??
                                                            undefined
                                                        }
                                                    >
                                                        更新於
                                                        {post.updated_at_date}
                                                    </time>
                                                </div>
                                            {/if}

                                            <div
                                                class="inline-flex items-center gap-1.5"
                                                title="預計閱讀時間"
                                            >
                                                <BookOpen
                                                    class="size-4 shrink-0"
                                                    aria-hidden="true"
                                                />
                                                <span>
                                                    <span
                                                        class="font-jetbrains-mono tabular-nums"
                                                    >
                                                        {post.read_time}
                                                    </span>
                                                    分鐘閱讀
                                                </span>
                                            </div>

                                            <div
                                                class="inline-flex items-center gap-1.5"
                                                title="留言數"
                                            >
                                                <MessageSquareText
                                                    class="size-4 shrink-0"
                                                    aria-hidden="true"
                                                />
                                                <span
                                                    class="font-jetbrains-mono tabular-nums"
                                                >
                                                    {commentsCount}
                                                </span>
                                            </div>
                                        </div>

                                        {#if post.tags.length > 0}
                                            <div
                                                class="mt-4 flex items-center gap-2"
                                            >
                                                <Tags
                                                    class="dark:text-lividus-400 size-4 shrink-0 text-emerald-600/80"
                                                    aria-hidden="true"
                                                />

                                                <div
                                                    class="-m-1 flex flex-wrap items-center"
                                                >
                                                    {#each
                                                        post.tags as tag (tag.id)
                                                    }
                                                        <Tag
                                                            href={TagController.show.url(
                                                                tag.id,
                                                            )}
                                                        >
                                                            {tag.name}
                                                        </Tag>
                                                    {/each}
                                                </div>
                                            </div>
                                        {/if}
                                    </header>

                                    <div
                                        bind:this={postBodyRef}
                                        {@attach enhancePostBody}
                                        class="rich-text mt-6 sm:mt-8"
                                    >
                                        <!-- eslint-disable-next-line svelte/no-at-html-tags -->
                                        {@html post.body}
                                    </div>
                                </div>
                            </article>
                        </Card>
                    </div>

                    <!-- Author card -->
                    <Card as="section" class="mt-6 w-full p-5 sm:p-6">
                        <div
                            class="flex items-start gap-4 sm:items-center sm:gap-5"
                        >
                            <Link
                                class="shrink-0"
                                href={UserController.show.url(post.user.id)}
                            >
                                <img
                                    class="dark:ring-lividus-400/30 dark:hover:ring-lividus-400/60 size-14 rounded-full object-cover ring-2 ring-emerald-500/20 transition-shadow hover:ring-emerald-500/50 sm:size-16"
                                    src={post.user.gravatar_url}
                                    alt={post.user.name}
                                />
                            </Link>

                            <div class="min-w-0 flex-1">
                                <div
                                    class="flex flex-wrap items-center justify-start gap-2"
                                >
                                    <Link
                                        class="gradient-underline-grow inline-block truncate text-xl font-semibold text-zinc-900 dark:text-zinc-50"
                                        href={UserController.show.url(
                                            post.user.id,
                                        )}
                                    >
                                        {post.user.name}
                                    </Link>
                                </div>

                                {#if post.user.introduction}
                                    <p
                                        class="mt-2 text-base leading-relaxed text-zinc-600 dark:text-zinc-300"
                                    >
                                        {post.user.introduction}
                                    </p>
                                {/if}
                            </div>
                        </div>
                    </Card>

                    <CommentBoard
                        postId={post.id}
                        postUserId={post.user.id}
                        initialCount={post.comments_count}
                        {initialComments}
                        onCountChange={(count) => (commentsCount = count)}
                    />
                </div>

                <!-- Right action menu -->
                <div class="hidden min-w-0 xl:block xl:w-1/5 xl:shrink-0">
                    <DesktopMenu
                        postId={post.id}
                        postTitle={post.title}
                        postUrl={post.link_with_slug}
                        {canManage}
                    />
                </div>
            </div>
        </div>
    </div>
{/key}

<LightboxModal state={lightbox} onClose={() => (lightbox = null)} />
