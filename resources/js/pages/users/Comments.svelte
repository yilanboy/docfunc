<script module lang="ts">
    import AppLayout from '@/layouts/AppLayout.svelte';
    import ProfileLayout from '@/layouts/ProfileLayout.svelte';

    export const layout = [AppLayout, ProfileLayout];
</script>

<script lang="ts">
    import { Link } from '@inertiajs/svelte';
    import { FileText, MessageSquareText } from '@lucide/svelte';
    import type { Attachment } from 'svelte/attachments';
    import Card from '@/components/ui/Card.svelte';
    import Pagination from '@/components/ui/Pagination.svelte';
    import type { PaginatedUserComments } from '@/types';

    interface Props {
        profileUser: {
            id: number;
            name: string;
        };
        comments: PaginatedUserComments;
    }

    let { comments }: Props = $props();

    const highlightComments: Attachment<HTMLDivElement> = (container) => {
        // Re-run highlighting when page changes
        void comments.meta.current_page;

        if (!container.querySelector('pre')) {
            return;
        }

        let cancelled = false;

        void import('@/shiki').then(({ highlightAllInElement }) => {
            if (!cancelled) {
                void highlightAllInElement(container);
            }
        });

        return () => {
            cancelled = true;
        };
    };
</script>

<div {@attach highlightComments} class="w-full space-y-4">
    {#each comments.data as comment (comment.id)}
        <Card
            class="group dark:hover:border-lividus-500/80 relative p-5 transition-colors hover:border-emerald-400"
        >
            <Link
                class="absolute inset-0 z-10 rounded-2xl bg-transparent"
                href={comment.comment_url}
                aria-label={`查看「${comment.post_title}」的留言`}
            />

            <div class="flex items-center justify-between gap-3">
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
                    datetime={comment.created_at_date ?? undefined}
                    title={comment.created_at_title ?? undefined}
                >
                    {comment.created_at_human}
                </time>
            </div>

            <div class="mt-3 max-h-56 overflow-hidden mask-b-from-65%">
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
            <MessageSquareText class="size-5" aria-hidden="true" />
            <span>找篇文章留言吧！</span>
        </Card>
    {/each}

    <Pagination meta={comments.meta} />
</div>
