<script lang="ts">
    import { page } from '@inertiajs/svelte';
    import { LoaderCircle, MessageCircle, Save, X } from '@lucide/svelte';
    import { tick } from 'svelte';
    import CommentController from '@/actions/App/Http/Controllers/CommentController';
    import PreviewCommentController from '@/actions/App/Http/Controllers/PreviewCommentController';
    import Button from '@/components/ui/Button.svelte';
    import FloatingLabelTextarea from '@/components/ui/FloatingLabelTextarea.svelte';
    import Quote from '@/components/ui/Quote.svelte';
    import ToggleSwitch from '@/components/ui/ToggleSwitch.svelte';
    import { csrfFetch } from '@/lib/csrfFetch';
    import { showToast } from '@/lib/flashToast';
    import { tabToFourSpaces } from '@/markdown-helper';
    import type { AppPageProps, CommentItem, ToastPayload } from '@/types';

    interface Props {
        onUpdated?: (comment: CommentItem) => void;
    }

    let { onUpdated }: Props = $props();

    let isOpen = $state(false);
    let commentId = $state<number | null>(null);
    let body = $state('');
    let isPreviewEnabled = $state(false);
    let previewHtml = $state('');
    let isPreviewLoading = $state(false);
    let isSubmitting = $state(false);
    let errorMessage = $state<string | null>(null);

    let textareaRef: HTMLDivElement | undefined = $state();

    const currentUser = $derived(
        (page.props as unknown as AppPageProps).auth?.user ?? null,
    );

    const todayLabel = new Intl.DateTimeFormat('zh-TW', {
        year: 'numeric',
        month: '2-digit',
        day: '2-digit',
    })
        .format(new Date())
        .replaceAll('/', ' 年 ')
        .replace(/(\d{2}) 年 (\d{2})$/, '$1 月 $2 日');

    export function open(comment: CommentItem): void {
        commentId = comment.id;
        body = comment.body;
        isPreviewEnabled = false;
        previewHtml = '';
        errorMessage = null;
        isOpen = true;

        void tick().then(() => {
            textareaRef
                ?.querySelector<HTMLTextAreaElement>('textarea')
                ?.focus();
        });
    }

    function close(): void {
        isOpen = false;
    }

    function handleTextareaKeydown(event: KeyboardEvent): void {
        if (event.key === 'Tab') {
            event.preventDefault();
            tabToFourSpaces(event);
            if (event.target instanceof HTMLTextAreaElement) {
                body = event.target.value;
            }
        }
    }

    async function loadPreview(): Promise<void> {
        if (!isPreviewEnabled) {
            return;
        }

        isPreviewLoading = true;

        try {
            const response = await csrfFetch(PreviewCommentController.url(), {
                method: 'POST',
                body: JSON.stringify({ body }),
            });
            const data = (await response.json()) as { html?: string };
            previewHtml = data.html ?? '';
        } catch {
            previewHtml = '<p class="text-red-400">預覽載入失敗</p>';
        } finally {
            isPreviewLoading = false;
        }
    }

    $effect(() => {
        if (isPreviewEnabled) {
            void loadPreview();
        }
    });

    async function handleSubmit(event: SubmitEvent): Promise<void> {
        event.preventDefault();

        if (commentId === null || isSubmitting) {
            return;
        }

        isSubmitting = true;
        errorMessage = null;

        try {
            const response = await csrfFetch(
                CommentController.update.url(commentId),
                {
                    method: 'PATCH',
                    body: JSON.stringify({ body }),
                },
            );
            const data = (await response.json().catch(() => ({}))) as {
                comment?: CommentItem;
                toast?: ToastPayload;
                errors?: Record<string, string[]>;
            };

            if (response.ok && data.comment) {
                isPreviewEnabled = false;
                previewHtml = '';
                isOpen = false;
                onUpdated?.(data.comment);
                return;
            }

            if (data.toast) {
                showToast(data.toast.status, data.toast.message);
            }

            const firstError = data.errors
                ? Object.values(data.errors).flat()[0]
                : null;
            errorMessage = firstError ?? null;
        } catch {
            showToast('danger', '更新留言失敗，請稍後再試');
        } finally {
            isSubmitting = false;
        }
    }
</script>

<svelte:window
    onkeydown={(event) => {
        if (isOpen && event.key === 'Escape') {
            close();
        }
    }}
/>

<div
    class={isOpen
        ? 'fixed inset-0 z-30 flex min-h-screen items-end justify-center'
        : 'hidden'}
    aria-hidden={!isOpen}
>
    <!-- svelte-ignore a11y_click_events_have_key_events -->
    <!-- svelte-ignore a11y_no_static_element_interactions -->
    <div
        class="fixed inset-0 bg-zinc-500/75 transition-opacity"
        onclick={close}
    ></div>

    <div
        class="relative mx-2 w-full transform overflow-auto rounded-t-2xl border-x border-t border-zinc-300 bg-zinc-50 p-5 transition-all md:max-w-2xl dark:border-zinc-700/70 dark:bg-zinc-800"
    >
        <div class="absolute top-5 right-5">
            <button
                class="cursor-pointer text-zinc-400 hover:text-zinc-500 dark:hover:text-zinc-300"
                type="button"
                aria-label="關閉"
                onclick={close}
            >
                <X class="size-8" aria-hidden="true" />
            </button>
        </div>

        <div class="flex flex-col gap-5">
            <div
                class="flex items-center justify-center space-x-2 text-2xl text-zinc-900 dark:text-zinc-50"
            >
                <MessageCircle class="size-8" aria-hidden="true" />
                <span>編輯留言</span>
            </div>

            <form class="space-y-6" onsubmit={handleSubmit}>
                {#if errorMessage}
                    <Quote variant="danger">
                        {errorMessage}
                    </Quote>
                {/if}

                {#if isPreviewEnabled}
                    <div class="relative space-y-2">
                        <div class="space-x-4">
                            <span class="font-semibold dark:text-zinc-50">
                                {currentUser?.name ?? ''}
                            </span>
                            <span class="text-zinc-400">{todayLabel}</span>
                        </div>

                        <div class="rich-text h-80 overflow-auto">
                            <!-- eslint-disable-next-line svelte/no-at-html-tags -->
                            {@html previewHtml}
                        </div>

                        {#if isPreviewLoading}
                            <LoaderCircle
                                class="absolute top-1/2 left-1/2 size-10 -translate-x-1/2 -translate-y-1/2 animate-spin dark:text-zinc-50"
                                aria-hidden="true"
                            />
                        {/if}
                    </div>
                {:else}
                    <div bind:this={textareaRef}>
                        <FloatingLabelTextarea
                            class="font-jetbrains-mono"
                            id="edit-comment-body"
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
                        id="edit-comment-modal-preview"
                        bind:checked={isPreviewEnabled}
                        disabled={body === ''}
                    >
                        預覽
                    </ToggleSwitch>

                    <Button disabled={isSubmitting}>
                        <Save class="size-5" aria-hidden="true" />
                        <span class="ml-2">更新</span>
                    </Button>
                </div>
            </form>
        </div>
    </div>
</div>
