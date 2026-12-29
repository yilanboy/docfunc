<script lang="ts">
    import { Link } from '@inertiajs/svelte';
    import { FileText, MessageSquareText } from '@lucide/svelte';
    import Card from '@/components/ui/Card.svelte';
    import Pagination from '@/components/ui/Pagination.svelte';
    import ProfileNav from '@/components/users/ProfileNav.svelte';
    import AppLayout from '@/layouts/AppLayout.svelte';
    import { highlightAllInElement, highlightObserver } from '@/shiki';
    import type { PaginatedUserComments } from '@/types';

    interface Props {
        profileUser: {
            id: number;
            name: string;
        };
        comments: PaginatedUserComments;
    }

    let { profileUser, comments }: Props = $props();

    let commentsContainerRef: HTMLDivElement | undefined = $state();

    $effect(() => {
        const container = commentsContainerRef;
        // Re-run highlighting when page changes
        const currentPage = comments.current_page;

        if (!container || currentPage < 1) {
            return;
        }

        let cancelled = false;
        let observer: MutationObserver | null = null;

        void (async () => {
            await highlightAllInElement(container);
            if (cancelled) {
                return;
            }

            observer = await highlightObserver(container);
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
</script>

<AppLayout>
    <div class="container mx-auto grow">
        <div class="flex flex-col items-center justify-start px-4 pb-12">
            <div class="w-full max-w-3xl">
                <ProfileNav userId={profileUser.id} activeSection="comments" />

                <div bind:this={commentsContainerRef} class="w-full space-y-4">
                    {#each comments.data as comment (comment.id)}
                        <Card
                            class="group dark:hover:border-lividus-500/80 relative p-5 transition-colors hover:border-emerald-400"
                        >
                            <Link
                                class="absolute inset-0 z-10 rounded-2xl bg-transparent"
                                href={comment.comment_url}
                                aria-label={`查看「${comment.post_title}」的留言`}
                            />

                            <div
                                class="flex items-center justify-between gap-3"
                            >
                                <div class="flex min-w-0 items-center gap-2">
                                    <FileText
                                        class="dark:text-lividus-400 size-4 shrink-0 text-emerald-600"
                                        aria-hidden="true"
                                    />
                                    <span
                                        class="dark:group-hover:text-lividus-300 truncate text-lg font-semibold text-zinc-900 transition-colors group-hover:text-emerald-700 dark:text-zinc-50"
                                    >
                                        {comment.post_title}
                                    </span>
                                </div>

                                <time
                                    class="font-jetbrains-mono shrink-0 text-sm text-zinc-500 tabular-nums dark:text-zinc-400"
                                    datetime={comment.created_at_date ??
                                        undefined}
                                    title={comment.created_at_title ??
                                        undefined}
                                >
                                    {comment.created_at_human}
                                </time>
                            </div>

                            <div
                                class="mt-3 max-h-56 overflow-hidden mask-b-from-65%"
                            >
                                <div class="rich-text">
                                    <!-- eslint-disable-next-line svelte/no-at-html-tags -->
                                    {@html comment.rendered_body}
                                </div>
                            </div>
                        </Card>
                    {:else}
                        <Card
                            class="flex items-center justify-center gap-2 p-10 text-base text-zinc-500 dark:text-zinc-400"
                        >
                            <MessageSquareText
                                class="size-5"
                                aria-hidden="true"
                            />
                            <span>找篇文章留言吧！</span>
                        </Card>
                    {/each}

                    <Pagination
                        links={comments.links}
                        lastPage={comments.last_page}
                    />
                </div>
            </div>
        </div>
    </div>
</AppLayout>
