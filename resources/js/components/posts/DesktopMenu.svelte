<script lang="ts">
    import { Link, router, usePage } from '@inertiajs/svelte';
    import { House, LinkHorizontal, SquarePen, Trash } from '@lucide/svelte';
    import PostController from '@/actions/App/Http/Controllers/PostController';
    import Tooltip from '@/components/ui/Tooltip.svelte';
    import { index as postsIndex } from '@/routes/posts';
    import type { AppPageProps } from '@/types';

    interface Props {
        postId: number;
        postTitle: string;
        postUrl: string;
        canManage: boolean;
    }

    let { postId, postTitle, postUrl, canManage }: Props = $props();

    const page = usePage<AppPageProps>();
    const appName = $derived(page.props.name ?? 'DocFunc');

    const decodedUrl = $derived.by(() => {
        try {
            return decodeURI(postUrl);
        } catch {
            return postUrl;
        }
    });

    function openPopup(url: string): void {
        const width = 600;
        const height = 480;
        const left = window.innerWidth / 2 - width / 2 + window.screenX;
        const top = window.innerHeight / 2 - height / 2 + window.screenY;

        window
            .open(
                url,
                '',
                `scrollbars=no,width=${width},height=${height},top=${top},left=${left}`,
            )
            ?.focus();
    }

    function shareFacebook(): void {
        const params = new URLSearchParams({
            u: postUrl,
            hashtag: appName.startsWith('#') ? appName : `#${appName}`,
        });
        openPopup(`https://www.facebook.com/sharer/sharer.php?${params}`);
    }

    function shareX(): void {
        const params = new URLSearchParams({
            text: postTitle,
            url: postUrl,
            hashtags: appName,
        });
        openPopup(`https://x.com/intent/tweet/?${params}`);
    }

    function copyLink(): void {
        void navigator.clipboard.writeText(decodedUrl);
    }

    function handleDestroy(): void {
        if (!window.confirm('你確定要刪除文章嗎？（7 天之內可以還原）')) {
            return;
        }

        router.delete(PostController.destroy.url(postId));
    }
</script>

<div class="sticky top-1/2 flex -translate-y-1/2 flex-col space-y-2">
    <Tooltip tooltipText="返回首頁" tooltipPosition="right">
        <Link
            class="group flex h-14 w-14 cursor-pointer items-center justify-center text-zinc-500 dark:text-zinc-400"
            href={postsIndex.url()}
            aria-label="返回首頁"
        >
            <House
                class="size-6 transition duration-150 ease-in group-hover:scale-125 group-hover:rotate-12"
                aria-hidden="true"
            />
        </Link>
    </Tooltip>

    <Tooltip tooltipText="分享至 FB" clickText="好耶！" tooltipPosition="right">
        <button
            class="group flex h-14 w-14 cursor-pointer items-center justify-center text-zinc-500 dark:text-zinc-400"
            type="button"
            aria-label="分享至 Facebook"
            onclick={shareFacebook}
        >
            <svg
                class="size-6 transition duration-150 ease-in group-hover:scale-125 group-hover:rotate-12"
                xmlns="http://www.w3.org/2000/svg"
                fill="currentColor"
                viewBox="0 0 16 16"
                aria-hidden="true"
            >
                <path
                    d="M16 8.049c0-4.446-3.582-8.05-8-8.05C3.58 0-.002 3.603-.002 8.05c0 4.017 2.926 7.347 6.75 7.951v-5.625h-2.03V8.05H6.75V6.275c0-2.017 1.195-3.131 3.022-3.131.876 0 1.791.157 1.791.157v1.98h-1.009c-.993 0-1.303.621-1.303 1.258v1.51h2.218l-.354 2.326H9.25V16c3.824-.604 6.75-3.934 6.75-7.951"
                />
            </svg>
        </button>
    </Tooltip>

    <Tooltip tooltipText="分享至 X" clickText="稍等..." tooltipPosition="right">
        <button
            class="group flex h-14 w-14 cursor-pointer items-center justify-center text-zinc-500 dark:text-zinc-400"
            type="button"
            aria-label="分享至 X"
            onclick={shareX}
        >
            <svg
                class="size-6 transition duration-150 ease-in group-hover:scale-125 group-hover:rotate-12"
                xmlns="http://www.w3.org/2000/svg"
                fill="currentColor"
                viewBox="0 0 16 16"
                aria-hidden="true"
            >
                <path
                    d="M12.6.75h2.454l-5.36 6.142L16 15.25h-4.937l-3.867-5.07-4.425 5.07H.316l5.733-6.57L0 .75h5.063l3.495 4.633L12.601.75Zm-.86 13.028h1.36L4.323 2.145H2.865z"
                />
            </svg>
        </button>
    </Tooltip>

    <Tooltip tooltipText="複製連結" clickText="好囉！" tooltipPosition="right">
        <button
            class="group flex h-14 w-14 cursor-pointer items-center justify-center text-zinc-500 dark:text-zinc-400"
            type="button"
            aria-label="複製連結"
            onclick={copyLink}
        >
            <LinkHorizontal
                class="size-6 transition duration-150 ease-in group-hover:scale-125 group-hover:rotate-12"
                aria-hidden="true"
            />
        </button>
    </Tooltip>

    {#if canManage}
        <div class="h-[1px] w-14 bg-zinc-300 dark:bg-zinc-600"></div>

        <Tooltip tooltipText="編輯文章" tooltipPosition="right">
            <Link
                class="group flex h-14 w-14 cursor-pointer items-center justify-center text-zinc-500 dark:text-zinc-400"
                href={PostController.edit.url(postId)}
                aria-label="編輯文章"
            >
                <SquarePen
                    class="size-6 transition duration-150 ease-in group-hover:scale-125 group-hover:rotate-12"
                    aria-hidden="true"
                />
            </Link>
        </Tooltip>

        <Tooltip tooltipText="刪除文章" tooltipPosition="right">
            <button
                class="group flex h-14 w-14 cursor-pointer items-center justify-center text-zinc-500 dark:text-zinc-400"
                type="button"
                title="刪除文章"
                aria-label="刪除文章"
                onclick={handleDestroy}
            >
                <Trash
                    class="size-6 transition duration-150 ease-in group-hover:scale-125 group-hover:rotate-12"
                    aria-hidden="true"
                />
            </button>
        </Tooltip>
    {/if}
</div>
