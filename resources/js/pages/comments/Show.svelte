<script lang="ts">
    import { Link, router } from '@inertiajs/svelte';
    import { FileText } from '@lucide/svelte';
    import Comments from '@/components/comments/Comments.svelte';
    import { root } from '@/routes';
    import type { CommentItem } from '@/types';

    interface Props {
        comment: CommentItem;
        post: {
            id: number;
            title: string;
            user_id: number;
            link_with_slug: string;
        };
    }

    let { comment, post }: Props = $props();
</script>

<div class="container mx-auto grow">
    <div class="flex items-stretch justify-center px-4 pb-12">
        <div class="flex w-full max-w-3xl flex-col items-center justify-start">
            <div
                class="mb-2 flex w-full items-center justify-end text-base text-zinc-600 md:justify-between dark:text-zinc-400"
            >
                <span class="hidden truncate pr-4 md:inline">
                    「{post.title}」的留言
                </span>

                <Link
                    class="dark:hover:text-lividus-400 inline-flex shrink-0 items-center gap-1.5 transition-colors hover:text-emerald-600"
                    href={post.link_with_slug}
                >
                    <FileText class="size-4" aria-hidden="true" />
                    <span>返回文章</span>
                </Link>
            </div>

            {#key comment.id}
                <Comments
                    postId={post.id}
                    postUserId={post.user_id}
                    initialComments={{
                        comments: [comment],
                        hasMore: false,
                        nextCursor: null,
                    }}
                    onRootDeleted={(redirect) =>
                        router.visit(redirect ?? root.url())
                    }
                />
            {/key}
        </div>
    </div>
</div>
