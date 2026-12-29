<script lang="ts">
    import { Link, page, router } from '@inertiajs/svelte';
    import { FileText } from '@lucide/svelte';
    import CommentController from '@/actions/App/Http/Controllers/CommentController';
    import CommentCard from '@/components/comments/CommentCard.svelte';
    import CommentChildrenList from '@/components/comments/CommentChildrenList.svelte';
    import CreateCommentModal from '@/components/comments/CreateCommentModal.svelte';
    import EditCommentModal from '@/components/comments/EditCommentModal.svelte';
    import AppLayout from '@/layouts/AppLayout.svelte';
    import { csrfFetch } from '@/lib/csrfFetch';
    import { showToast } from '@/lib/flashToast';
    import { highlightAllInElement, highlightObserver } from '@/shiki';
    import type { AppPageProps, CommentItem, ToastPayload } from '@/types';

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

    let comment = $state<CommentItem | null>(null);
    let rootRef: HTMLDivElement | undefined = $state();
    let childrenListRef: CommentChildrenList | undefined = $state();
    let createModalRef: CreateCommentModal | undefined = $state();
    let editModalRef: EditCommentModal | undefined = $state();

    const currentUser = $derived(
        (page.props as unknown as AppPageProps).auth?.user ?? null,
    );
    const activeComment = $derived(comment ?? initialComment);

    $effect(() => {
        comment = initialComment;
    });

    $effect(() => {
        const root = rootRef;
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

    function handleCreated(created: CommentItem): void {
        childrenListRef?.prependReply(created);
    }

    function handleUpdated(updated: CommentItem): void {
        if (updated.id === activeComment.id) {
            comment = updated;
            return;
        }

        childrenListRef?.updateReply(updated);
    }

    async function handleDeleteMain(target: CommentItem): Promise<void> {
        if (!window.confirm('你確定要刪除該留言？')) {
            return;
        }

        try {
            const response = await csrfFetch(
                CommentController.destroy.url(target.id),
                { method: 'DELETE' },
            );
            const data = (await response.json().catch(() => ({}))) as {
                toast?: ToastPayload;
                redirect?: string;
            };

            if (data.toast) {
                showToast(data.toast.status, data.toast.message);
            }

            if (response.ok || response.status === 404) {
                router.visit(data.redirect ?? '/');
            }
        } catch {
            showToast('danger', '刪除留言失敗，請稍後再試');
        }
    }
</script>

<AppLayout>
    <div bind:this={rootRef} class="container mx-auto grow">
        <div class="flex items-stretch justify-center px-4 pb-12">
            <div
                class="flex w-full max-w-3xl flex-col items-center justify-start"
            >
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

                <CommentCard
                    class="w-full"
                    comment={activeComment}
                    postUserId={post.user_id}
                    replyable={activeComment.parent_id === null}
                    onEdit={(item) => editModalRef?.open(item)}
                    onDelete={handleDeleteMain}
                    onReply={(item) =>
                        createModalRef?.open({
                            parentId: item.id,
                            replyTo: item.user_name ?? '訪客',
                        })}
                />

                {#if activeComment.parent_id === null}
                    <div class="w-full">
                        <CommentChildrenList
                            bind:this={childrenListRef}
                            parentId={activeComment.id}
                            postUserId={post.user_id}
                            childrenCount={activeComment.children_count}
                            onEdit={(item) => editModalRef?.open(item)}
                        />
                    </div>
                {/if}
            </div>

            {#if activeComment.parent_id === null}
                <CreateCommentModal
                    bind:this={createModalRef}
                    postId={post.id}
                    onCreated={handleCreated}
                />
            {/if}

            {#if currentUser !== null}
                <EditCommentModal
                    bind:this={editModalRef}
                    onUpdated={handleUpdated}
                />
            {/if}
        </div>
    </div>
</AppLayout>
