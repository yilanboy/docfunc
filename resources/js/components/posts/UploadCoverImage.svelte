<script lang="ts">
    import { useHttp } from '@inertiajs/svelte';
    import { CircleX, LoaderCircle, Upload } from '@lucide/svelte';
    import UploadImageController from '@/actions/App/Http/Controllers/Api/UploadImageController';
    import { cn } from '@/lib/utils';

    interface Props {
        imageUrl?: string | null;
    }

    let { imageUrl = $bindable<string | null>(null) }: Props = $props();

    const uploadHttp = useHttp<
        { upload: File | null },
        { url?: string; error?: { message?: string } }
    >({
        upload: null,
    });

    let isDragging = $state(false);
    let errorMessage = $state<string | null>(null);

    function removeCoverImage(): void {
        if (window.confirm('你確定要刪除封面圖嗎？')) {
            imageUrl = null;
        }
    }

    function uploadImage(event: Event): void {
        const input = event.target as HTMLInputElement;
        const file = input.files?.[0];
        if (!file) {
            return;
        }

        errorMessage = null;

        uploadHttp
            .transform(() => ({ upload: file }))
            .post(UploadImageController.url(), {
                onSuccess: (result) => {
                    if (result?.url) {
                        imageUrl = result.url;
                    } else {
                        errorMessage =
                            result?.error?.message ?? '上傳失敗，請稍後再試';
                    }
                },
                onError: (errors) => {
                    errorMessage = errors.upload ?? '上傳失敗，請稍後再試';
                },
                onHttpException: (response) => {
                    try {
                        const result = JSON.parse(response.data) as {
                            error?: { message?: string };
                        };
                        errorMessage =
                            result.error?.message ?? '上傳失敗，請稍後再試';
                    } catch {
                        errorMessage = '上傳失敗，請稍後再試';
                    }
                },
                onNetworkError: () => {
                    errorMessage = '上傳過程發生錯誤';
                },
                onFinish: () => {
                    input.value = '';
                },
            })
            .catch(() => {});
    }
</script>

<div class="col-span-2 text-base">
    {#if imageUrl !== null}
        <div class="relative w-full">
            <img
                class="rounded-lg"
                id="image-url"
                src={imageUrl}
                alt="Cover preview"
            />

            <button
                class="group absolute top-0 right-0 flex h-full w-full cursor-pointer items-center justify-center rounded-lg transition-all duration-150 hover:bg-zinc-600/50 hover:backdrop-blur-xs"
                type="button"
                aria-label="刪除封面圖"
                onclick={removeCoverImage}
            >
                <CircleX
                    class="size-24 opacity-0 transition-all duration-150 group-hover:text-zinc-50 group-hover:opacity-100"
                    aria-hidden="true"
                />
            </button>

            <span
                class="absolute top-2 right-2 inline-flex items-center rounded-md bg-emerald-50 px-2 py-1 text-sm font-medium text-emerald-700 ring-1 ring-emerald-700/10 ring-inset dark:bg-gray-50 dark:text-gray-700 dark:ring-gray-700/10"
            >
                封面圖
            </span>
        </div>
    {:else}
        <div
            class={cn(
                'relative flex cursor-pointer flex-col items-center rounded-lg border-2 border-dashed bg-transparent px-4 py-6 tracking-wide transition-all duration-300 hover:border-emerald-600 hover:text-emerald-600 dark:hover:border-indigo-300 dark:hover:text-indigo-300',
                isDragging
                    ? 'border-emerald-600 text-emerald-600 dark:border-indigo-300 dark:text-indigo-300'
                    : 'border-emerald-500 text-emerald-500 dark:border-indigo-400 dark:text-indigo-400',
            )}
        >
            <input
                class="absolute inset-0 z-50 m-0 h-full w-full cursor-pointer p-0 opacity-0 outline-hidden"
                type="file"
                accept="image/jpeg,image/png"
                onchange={uploadImage}
                ondragenter={() => (isDragging = true)}
                ondragleave={() => (isDragging = false)}
                ondrop={() => (isDragging = false)}
            />

            <div
                class="flex flex-col items-center justify-center space-y-2 text-center"
            >
                {#if uploadHttp.processing}
                    <LoaderCircle
                        class="size-10 animate-spin"
                        aria-hidden="true"
                    />
                {:else}
                    <Upload class="size-10" aria-hidden="true" />
                {/if}

                <p>封面圖 (jpg, jpeg or png)</p>

                {#if errorMessage}
                    <span class="text-red-500">{errorMessage}</span>
                {/if}
            </div>
        </div>
    {/if}
</div>
