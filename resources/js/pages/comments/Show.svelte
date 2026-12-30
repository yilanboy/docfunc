<script lang="ts">
    import { Link, router, usePage } from '@inertiajs/svelte';
    import { FileText } from '@lucide/svelte';
    import { onDestroy } from 'svelte';
    import CommentThread from '@/components/comments/CommentThread.svelte';
    import CreateCommentModal from '@/components/comments/CreateCommentModal.svelte';
    import EditCommentModal from '@/components/comments/EditCommentModal.svelte';
    import {
        CommentsController,
        setCommentsContext,
    } from '@/components/comments/commentStore.svelte';
    import type { AppPageProps, CommentItem } from '@/types';

    interface Props {
        comment: CommentItem;
        post: {
            id: number;
            title: string;
            user_id: number;
            link_with_slug: string;
        };
    }

    let { comment: initialComment, post }: Props = $props();

    // eslint-disable-next-line svelte/no-unused-svelte-ignore
    // svelte-ignore state_referenced_locally
    const comments = new CommentsController({
        postId: post.id,
        postUserId: post.user_id,
        initialCount: 1 + initialComment.children_count,
        initialComments: {
            comments: [initialComment],
            hasMore: false,
            nextCursor: null,
        },
        onRootDeleted: (redirect) => {
            router.visit(redirect ?? '/');
        },
    });

    setCommentsContext(comments);

    $effect(() => {
        comments.syncSingle(post.id, post.user_id, initialComment);
    });

    onDestroy(() => {
        comments.destroy();
    });

    const page = usePage<AppPageProps>();
    const currentUser = $derived(page.props.auth?.user ?? null);
    const activeThread = $derived(comments.threads[0]);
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

            {#if activeThread}
                <div class="w-full">
                    <CommentThread thread={activeThread} cardClass="w-full" />
                </div>
            {/if}
        </div>

        {#if activeThread?.isRoot}
            <CreateCommentModal />
        {/if}

        {#if currentUser !== null}
            <EditCommentModal />
        {/if}
    </div>
</div>
