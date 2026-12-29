<script lang="ts">
    import { ChevronDown, LoaderCircle } from '@lucide/svelte';
    import CommentCard from '@/components/comments/CommentCard.svelte';
    import {
        type CommentThread as CommentThreadModel,
        getCommentsContext,
    } from '@/components/comments/commentStore.svelte';

    interface Props {
        thread: CommentThreadModel;
        cardClass?: string;
    }

    let { thread, cardClass = '' }: Props = $props();

    const comments = getCommentsContext();
</script>

<CommentCard comment={thread.comment} class={cardClass} />

{#if thread.isRoot && (thread.replies.length > 0 || thread.hasMore)}
    <div
        class="relative pl-4 before:absolute before:top-0 before:bottom-0 before:left-0 before:w-0.5 before:rounded-full before:bg-zinc-300/80 before:contain-none md:pl-8 dark:before:bg-zinc-700/80"
        data-test-id="comments.children-list"
    >
        {#each thread.replies as reply (reply.id)}
            <CommentCard comment={reply} />
        {/each}

        {#if thread.hasMore}
            <button
                class="mt-3 flex cursor-pointer items-center gap-2 rounded-full px-3 py-1.5 text-base font-medium text-zinc-600 transition-colors hover:bg-zinc-300/60 hover:text-zinc-900 dark:text-zinc-300 dark:hover:bg-zinc-800 dark:hover:text-zinc-50"
                data-test-id="comments.children.load-more"
                type="button"
                disabled={thread.loadingReplies}
                onclick={() => void comments.loadReplies(thread)}
            >
                <span>{thread.loadMoreLabel}</span>

                {#if thread.loadingReplies}
                    <LoaderCircle
                        class="size-5 animate-spin"
                        aria-hidden="true"
                    />
                {:else}
                    <ChevronDown class="size-4" aria-hidden="true" />
                {/if}
            </button>
        {/if}
    </div>
{/if}
