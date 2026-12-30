<script lang="ts">
    import { useHttp, usePage } from '@inertiajs/svelte';
    import { LoaderCircle, MessageCircle, X } from '@lucide/svelte';
    import type { Snippet } from 'svelte';
    import type { Attachment } from 'svelte/attachments';
    import { cubicIn, cubicOut } from 'svelte/easing';
    import { prefersReducedMotion } from 'svelte/motion';
    import { fade, fly } from 'svelte/transition';
    import PreviewCommentController from '@/actions/App/Http/Controllers/PreviewCommentController';
    import FloatingLabelTextarea from '@/components/ui/FloatingLabelTextarea.svelte';
    import Quote from '@/components/ui/Quote.svelte';
    import ToggleSwitch from '@/components/ui/ToggleSwitch.svelte';
    import { tabToFourSpaces } from '@/markdown-helper';
    import type { AppPageProps } from '@/types';

    interface Props {
        open: boolean;
        title: string;
        textareaId: string;
        previewToggleId: string;
        body?: string;
        errorMessage?: string | null;
        focusKey?: number | string | boolean;
        authorFallback?: string;
        onClose: () => void;
        onSubmit: (event: SubmitEvent) => void;
        banner?: Snippet;
        submitButton: Snippet;
    }

    let {
        open,
        title,
        textareaId,
        previewToggleId,
        body = $bindable(''),
        errorMessage = null,
        focusKey = false,
        authorFallback = '訪客',
        onClose,
        onSubmit,
        banner,
        submitButton,
    }: Props = $props();

    const previewHttp = useHttp<{ body: string }, { html?: string }>({
        body: '',
    });

    let isPreviewEnabled = $derived((void open, void focusKey, false));
    let previewHtml = $derived((void open, void focusKey, ''));

    const page = usePage<AppPageProps>();
    const currentUser = $derived(page.props.auth?.user ?? null);

    const todayLabel = new Intl.DateTimeFormat('zh-TW', {
        year: 'numeric',
        month: '2-digit',
        day: '2-digit',
    })
        .format(new Date())
        .replaceAll('/', ' 年 ')
        .replace(/(\d{2}) 年 (\d{2})$/, '$1 月 $2 日');

    const focusTextarea: Attachment<HTMLDivElement> = (el) => {
        void focusKey;
        if (!open) {
            return;
        }

        el.querySelector<HTMLTextAreaElement>('textarea')?.focus();
    };

    function handleTextareaKeydown(event: KeyboardEvent): void {
        if (event.key === 'Tab') {
            event.preventDefault();
            tabToFourSpaces(event);
            if (event.target instanceof HTMLTextAreaElement) {
                body = event.target.value;
            }
        }
    }

    function loadPreview(): void {
        previewHttp
            .transform(() => ({ body }))
            .post(PreviewCommentController.url(), {
                onSuccess: (data) => {
                    previewHtml = data?.html ?? '';
                },
                onHttpException: () => {
                    previewHtml = '<p class="text-red-400">預覽載入失敗</p>';
                },
                onNetworkError: () => {
                    previewHtml = '<p class="text-red-400">預覽載入失敗</p>';
                },
            })
            .catch(() => {});
    }
</script>

<svelte:window
    onkeydown={(event) => {
        if (open && event.key === 'Escape') {
            onClose();
        }
    }}
/>

{#if open}
    <div class="fixed inset-0 z-30 flex min-h-screen items-end justify-center">
        <!-- svelte-ignore a11y_click_events_have_key_events -->
        <!-- svelte-ignore a11y_no_static_element_interactions -->
        <div
            class="fixed inset-0 bg-zinc-500/75"
            in:fade={{
                duration: prefersReducedMotion.current ? 0 : 220,
                easing: cubicOut,
            }}
            out:fade={{
                duration: prefersReducedMotion.current ? 0 : 180,
                easing: cubicIn,
            }}
            onclick={onClose}
        ></div>

        <div
            class="relative mx-2 w-full overflow-auto rounded-t-2xl border-x border-t border-zinc-300 bg-zinc-50 p-5 md:max-w-2xl dark:border-zinc-700/70 dark:bg-zinc-800"
            in:fly={{
                y: 32,
                duration: prefersReducedMotion.current ? 0 : 250,
                easing: cubicOut,
            }}
            out:fly={{
                y: 32,
                duration: prefersReducedMotion.current ? 0 : 180,
                easing: cubicIn,
            }}
        >
            <div class="absolute top-5 right-5">
                <button
                    class="cursor-pointer text-zinc-400 hover:text-zinc-500 dark:hover:text-zinc-300"
                    type="button"
                    aria-label="關閉"
                    onclick={onClose}
                >
                    <X class="size-8" aria-hidden="true" />
                </button>
            </div>

            <div class="flex flex-col gap-5">
                <div
                    class="flex items-center justify-center space-x-2 text-2xl text-zinc-900 dark:text-zinc-50"
                >
                    <MessageCircle class="size-8" aria-hidden="true" />
                    <span>{title}</span>
                </div>

                {@render banner?.()}

                <form class="space-y-6" onsubmit={onSubmit}>
                    {#if errorMessage}
                        <Quote variant="danger">
                            {errorMessage}
                        </Quote>
                    {/if}

                    {#if isPreviewEnabled}
                        <div class="relative space-y-2">
                            <div class="space-x-4">
                                <span class="font-semibold dark:text-zinc-50">
                                    {currentUser?.name ?? authorFallback}
                                </span>
                                <span class="text-zinc-400">{todayLabel}</span>
                            </div>

                            <div class="rich-text h-80 overflow-auto">
                                <!-- eslint-disable-next-line svelte/no-at-html-tags -->
                                {@html previewHtml}
                            </div>

                            {#if previewHttp.processing}
                                <LoaderCircle
                                    class="absolute top-1/2 left-1/2 size-10 -translate-x-1/2 -translate-y-1/2 animate-spin dark:text-zinc-50"
                                    aria-hidden="true"
                                />
                            {/if}
                        </div>
                    {:else}
                        <div {@attach focusTextarea}>
                            <FloatingLabelTextarea
                                class="font-jetbrains-mono"
                                id={textareaId}
                                bind:value={body}
                                onkeydown={handleTextareaKeydown}
                                rows={12}
                                placeholder="寫下你的留言吧！**支援 Markdown**"
                                required
                            />
                        </div>
                    {/if}

                    <div class="flex items-center justify-between space-x-3">
                        <ToggleSwitch
                            id={previewToggleId}
                            bind:checked={isPreviewEnabled}
                            disabled={body === ''}
                            onchange={(event) => {
                                if (event.currentTarget.checked) {
                                    loadPreview();
                                }
                            }}
                        >
                            預覽
                        </ToggleSwitch>

                        {@render submitButton()}
                    </div>
                </form>
            </div>
        </div>
    </div>
{/if}
