<script lang="ts">
    import { Link, router } from '@inertiajs/svelte';
    import { Pencil, Trash2 } from '@lucide/svelte';
    import PostController from '@/actions/App/Http/Controllers/PostController';

    interface Props {
        postId: number;
    }

    let { postId }: Props = $props();

    function handleDestroy(): void {
        if (!window.confirm('你確定要刪除文章嗎？（7 天之內可以還原）')) {
            return;
        }

        router.delete(PostController.destroy.url(postId));
    }
</script>

<div
    class="isolate mb-6 inline-flex w-full items-center justify-end rounded-md text-sm text-zinc-400 xl:hidden"
>
    <Link
        class="relative inline-flex items-center rounded-l-xl border border-zinc-300 bg-zinc-50/95 px-4 py-2 text-zinc-400 hover:bg-zinc-100 focus:z-10 dark:border-zinc-700/70 dark:bg-zinc-800/95 dark:hover:bg-zinc-700"
        href={PostController.edit.url(postId)}
    >
        <Pencil class="size-4" aria-hidden="true" />
        <span class="ml-2">編輯</span>
    </Link>

    <button
        class="relative -ml-px inline-flex cursor-pointer items-center rounded-r-xl border border-zinc-300 bg-zinc-50/95 px-4 py-2 text-zinc-400 hover:bg-zinc-100 focus:z-10 dark:border-zinc-700/70 dark:bg-zinc-800/95 dark:hover:bg-zinc-700"
        type="button"
        onclick={handleDestroy}
    >
        <Trash2 class="size-4" aria-hidden="true" />
        <span class="ml-2">刪除</span>
    </button>
</div>
