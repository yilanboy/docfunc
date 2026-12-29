<script lang="ts">
    import { page, router } from '@inertiajs/svelte';
    import { LoaderCircle, MessageCircle, Reply, X } from '@lucide/svelte';
    import { tick } from 'svelte';
    import PostCommentController from '@/actions/App/Http/Controllers/PostCommentController';
    import PreviewCommentController from '@/actions/App/Http/Controllers/PreviewCommentController';
    import Button from '@/components/ui/Button.svelte';
    import FloatingLabelTextarea from '@/components/ui/FloatingLabelTextarea.svelte';
    import Quote from '@/components/ui/Quote.svelte';
    import ToggleSwitch from '@/components/ui/ToggleSwitch.svelte';
    import Turnstile from '@/components/ui/Turnstile.svelte';
    import { csrfFetch } from '@/lib/csrfFetch';
    import { showToast } from '@/lib/flashToast';
    import { tabToFourSpaces } from '@/markdown-helper';
    import type { AppPageProps, CommentItem, ToastPayload } from '@/types';

    interface Props {
        postId: number;
        onCreated?: (comment: CommentItem) => void;
    }

    let { postId, onCreated }: Props = $props();

    let isOpen = $state(false);
    let parentId = $state<number | null>(null);
    let replyTo = $state('');
    let body = $state('');
    let captchaToken = $state('');
    let isPreviewEnabled = $state(false);
    let previewHtml = $state('');
    let isPreviewLoading = $state(false);
    let isSubmitting = $state(false);
    let errorMessage = $state<string | null>(null);

    let textareaRef: HTMLDivElement | undefined = $state();
    let turnstileRef: Turnstile | undefined = $state();

    const pageProps = $derived(page.props as unknown as AppPageProps);
    const currentUser = $derived(pageProps.auth?.user ?? null);
    const captchaSiteKey = $derived(pageProps.captchaSiteKey ?? null);
    const isSubmitEnabled = $derived(captchaToken !== '' && !isSubmitting);

    const todayLabel = new Intl.DateTimeFormat('zh-TW', {
        year: 'numeric',
        month: '2-digit',
        day: '2-digit',
    })
        .format(new Date())
        .replaceAll('/', ' 年 ')
        .replace(/(\d{2}) 年 (\d{2})$/, '$1 月 $2 日');

    export function open(options: {
        parentId: number | null;
        replyTo: string;
    }): void {
        parentId = options.parentId;
        replyTo = options.replyTo;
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

    function resetCaptcha(): void {
        captchaToken = '';
        turnstileRef?.reset();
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

        if (!isSubmitEnabled) {
            return;
        }

        isSubmitting = true;
        errorMessage = null;

        try {
            const response = await csrfFetch(
                PostCommentController.store.url(postId),
                {
                    method: 'POST',
                    body: JSON.stringify({
                        parent_id: parentId,
                        body,
                        captchaToken,
                    }),
                },
            );

            const data = (await response.json().catch(() => ({}))) as {
                comment?: CommentItem;
                toast?: ToastPayload;
                redirect?: string;
                errors?: Record<string, string[]>;
            };

            if (response.ok && data.comment) {
                if (data.toast) {
                    showToast(data.toast.status, data.toast.message);
                }

                onCreated?.(data.comment);
                body = '';
                parentId = null;
                replyTo = '';
                isPreviewEnabled = false;
                previewHtml = '';
                isOpen = false;
                resetCaptcha();
                return;
            }

            if (response.status === 404 && data.redirect) {
                if (data.toast) {
                    showToast(data.toast.status, data.toast.message);
                }
                isOpen = false;
                router.visit(data.redirect);
                return;
            }

            if (data.toast) {
                showToast(data.toast.status, data.toast.message);
            }

            const firstError = data.errors
                ? Object.values(data.errors).flat()[0]
                : null;
            errorMessage = firstError ?? null;

            if (data.errors?.captchaToken) {
                resetCaptcha();
            }
        } catch {
            showToast('danger', '新增留言失敗，請稍後再試');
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

<!-- Keep Turnstile mounted even when modal is hidden so token pre-verifies cleanly -->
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
                <span>新增留言</span>
            </div>

            {#if replyTo !== ''}
                <div
                    class="w-full rounded-lg bg-zinc-200/60 px-4 py-2 dark:bg-zinc-700/60 dark:text-zinc-50"
                >
                    回覆 {replyTo} 的留言
                </div>
            {/if}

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
                                {currentUser?.name ?? '訪客'}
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
                            id="create-comment-body"
                            bind:value={body}
                            onkeydown={handleTextareaKeydown}
                            rows={12}
                            placeholder="寫下你的留言吧！**支援 Markdown**"
                            required
                        />
                    </div>
                {/if}

                <Turnstile
                    bind:this={turnstileRef}
                    siteKey={captchaSiteKey}
                    onVerify={(token) => (captchaToken = token)}
                    onExpire={() => resetCaptcha()}
                    onError={() => (captchaToken = '')}
                />

                <div class="flex items-center justify-between space-x-3">
                    <ToggleSwitch
                        id="create-comment-modal-preview"
                        bind:checked={isPreviewEnabled}
                        disabled={body === ''}
                    >
                        預覽
                    </ToggleSwitch>

                    <Button
                        id="create-comment-submit-button"
                        disabled={!isSubmitEnabled}
                    >
                        {#if captchaToken !== ''}
                            <Reply class="mr-2 size-5" aria-hidden="true" />
                            <span>回覆</span>
                        {:else}
                            <LoaderCircle
                                class="mr-2 size-5 animate-spin text-zinc-50"
                                aria-hidden="true"
                            />
                            <span>驗證中</span>
                        {/if}
                    </Button>
                </div>
            </form>
        </div>
    </div>
</div>
