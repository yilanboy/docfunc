<script lang="ts">
    import { router, useHttp, usePage } from '@inertiajs/svelte';
    import {
        LoaderCircle,
        MessageCircle,
        Reply,
        Save,
        X,
    } from '@lucide/svelte';
    import type { Attachment } from 'svelte/attachments';
    import { cubicIn, cubicOut } from 'svelte/easing';
    import { prefersReducedMotion } from 'svelte/motion';
    import { fade, fly } from 'svelte/transition';
    import CommentController from '@/actions/App/Http/Controllers/CommentController';
    import PostCommentController from '@/actions/App/Http/Controllers/PostCommentController';
    import PreviewCommentController from '@/actions/App/Http/Controllers/PreviewCommentController';
    import { getCommentsContext } from '@/components/comments/commentStore.svelte';
    import Button from '@/components/ui/Button.svelte';
    import FloatingLabelTextarea from '@/components/ui/FloatingLabelTextarea.svelte';
    import Quote from '@/components/ui/Quote.svelte';
    import ToggleSwitch from '@/components/ui/ToggleSwitch.svelte';
    import Turnstile from '@/components/ui/Turnstile.svelte';
    import { showToast } from '@/lib/flashToast';
    import { tabToFourSpaces } from '@/markdown-helper';
    import type { AppPageProps, CommentItem, ToastPayload } from '@/types';

    interface Props {
        canCreate?: boolean;
    }

    let { canCreate = true }: Props = $props();

    const comments = getCommentsContext();
    const page = usePage<AppPageProps>();
    const currentUser = $derived(page.props.auth?.user ?? null);
    const captchaSiteKey = $derived(page.props.captchaSiteKey ?? null);

    const previewHttp = useHttp<{ body: string }, { html?: string }>({
        body: '',
    });
    const submitHttp = useHttp<
        { parent_id?: number | null; body: string; captchaToken?: string },
        { comment?: CommentItem; toast?: ToastPayload }
    >({ body: '' });

    let captchaToken = $state('');
    let turnstileRef: Turnstile | undefined = $state();

    const composer = $derived(comments.composer);
    const isEdit = $derived(composer?.kind === 'edit');
    const composerKey = $derived(
        composer === null
            ? 'closed'
            : composer.kind === 'edit'
              ? `edit:${composer.comment.id}`
              : `create:${composer.replyTo?.id ?? 'root'}`,
    );
    const isCreateSubmitEnabled = $derived(
        captchaToken !== '' && !submitHttp.processing,
    );
    const errorMessage = $derived(Object.values(submitHttp.errors)[0] ?? null);

    let isPreviewEnabled = $derived((void composerKey, false));
    let previewHtml = $derived((void composerKey, ''));

    const todayLabel = new Intl.DateTimeFormat('zh-TW', {
        year: 'numeric',
        month: '2-digit',
        day: '2-digit',
    })
        .format(new Date())
        .replaceAll('/', ' 年 ')
        .replace(/(\d{2}) 年 (\d{2})$/, '$1 月 $2 日');

    const focusTextarea: Attachment<HTMLDivElement> = (el) => {
        void composerKey;
        if (composer !== null) {
            el.querySelector<HTMLTextAreaElement>('textarea')?.focus();
        }
    };

    function resetCaptcha(): void {
        captchaToken = '';
        turnstileRef?.reset();
    }

    function handleClose(): void {
        submitHttp.clearErrors();
        comments.closeComposer();
    }

    function handleTextareaKeydown(event: KeyboardEvent): void {
        if (event.key === 'Tab') {
            event.preventDefault();
            tabToFourSpaces(event);
            if (event.target instanceof HTMLTextAreaElement) {
                comments.composerBody = event.target.value;
            }
        }
    }

    function loadPreview(): void {
        previewHttp
            .transform(() => ({ body: comments.composerBody }))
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

    function handleHttpException(
        status: number,
        raw: string,
        fallback: string,
        isCreateMode: boolean,
    ): void {
        let parsed: { toast?: ToastPayload; redirect?: string } = {};
        try {
            parsed = JSON.parse(raw) as {
                toast?: ToastPayload;
                redirect?: string;
            };
        } catch {
            if (!isCreateMode) {
                showToast('danger', fallback);
            }
            return;
        }

        if (parsed.toast) {
            showToast(parsed.toast.status, parsed.toast.message);
        }

        if (isCreateMode && status === 404 && parsed.redirect) {
            comments.closeComposer();
            router.visit(parsed.redirect);
        }
    }

    function handleSubmit(event: SubmitEvent): void {
        event.preventDefault();

        if (composer === null || submitHttp.processing) {
            return;
        }

        if (composer.kind === 'edit') {
            const targetId = composer.comment.id;

            submitHttp
                .transform(() => ({ body: comments.composerBody }))
                .patch(CommentController.update.url(targetId), {
                    onSuccess: (data) => {
                        if (!data?.comment) {
                            return;
                        }

                        comments.handleUpdated(data.comment);
                        comments.closeComposer();
                    },
                    onHttpException: (response) => {
                        handleHttpException(
                            response.status,
                            response.data,
                            '更新留言失敗，請稍後再試',
                            false,
                        );
                    },
                    onNetworkError: () => {
                        showToast('danger', '更新留言失敗，請稍後再試');
                    },
                })
                .catch(() => {});

            return;
        }

        if (!isCreateSubmitEnabled) {
            return;
        }

        const parentId = composer.replyTo?.id ?? null;

        submitHttp
            .transform(() => ({
                parent_id: parentId,
                body: comments.composerBody,
                captchaToken,
            }))
            .post(PostCommentController.store.url(comments.postId), {
                onSuccess: (data) => {
                    if (!data?.comment) {
                        return;
                    }

                    if (data.toast) {
                        showToast(data.toast.status, data.toast.message);
                    }

                    comments.handleCreated(data.comment);
                    comments.clearCreateDraft();
                    comments.closeComposer();
                    resetCaptcha();
                },
                onError: (errors) => {
                    if (errors.captchaToken) {
                        resetCaptcha();
                    }
                },
                onHttpException: (response) => {
                    handleHttpException(
                        response.status,
                        response.data,
                        '新增留言失敗，請稍後再試',
                        true,
                    );
                },
                onNetworkError: () => {
                    showToast('danger', '新增留言失敗，請稍後再試');
                },
            })
            .catch(() => {});
    }
</script>

<svelte:window
    onkeydown={(event) => {
        if (composer !== null && event.key === 'Escape') {
            handleClose();
        }
    }}
/>

{#if canCreate}
    <Turnstile
        bind:this={turnstileRef}
        siteKey={captchaSiteKey}
        onVerify={(token) => (captchaToken = token)}
        onExpire={() => resetCaptcha()}
        onError={() => (captchaToken = '')}
    />
{/if}

{#if composer !== null}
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
            onclick={handleClose}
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
                    onclick={handleClose}
                >
                    <X class="size-8" aria-hidden="true" />
                </button>
            </div>

            <div class="flex flex-col gap-5">
                <div
                    class="flex items-center justify-center space-x-2 text-2xl text-zinc-900 dark:text-zinc-50"
                >
                    <MessageCircle class="size-8" aria-hidden="true" />
                    <span>{isEdit ? '編輯留言' : '新增留言'}</span>
                </div>

                {#if composer.kind === 'create' && composer.replyTo !== null}
                    <div
                        class="w-full rounded-lg bg-zinc-200/60 px-4 py-2 dark:bg-zinc-700/60 dark:text-zinc-50"
                    >
                        回覆 {composer.replyTo.user_name ?? '訪客'} 的留言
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
                                    {currentUser?.name ??
                                        (isEdit ? '' : '訪客')}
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
                                id={
                                    isEdit
                                        ? 'edit-comment-body'
                                        : 'create-comment-body'
                                }
                                bind:value={comments.composerBody}
                                onkeydown={handleTextareaKeydown}
                                rows={12}
                                placeholder="寫下你的留言吧！**支援 Markdown**"
                                required
                            />
                        </div>
                    {/if}

                    <div class="flex items-center justify-between space-x-3">
                        <ToggleSwitch
                            id={
                                isEdit
                                    ? 'edit-comment-modal-preview'
                                    : 'create-comment-modal-preview'
                            }
                            bind:checked={isPreviewEnabled}
                            disabled={comments.composerBody === ''}
                            onchange={(event) => {
                                if (event.currentTarget.checked) {
                                    loadPreview();
                                }
                            }}
                        >
                            預覽
                        </ToggleSwitch>

                        {#if isEdit}
                            <Button disabled={submitHttp.processing}>
                                <Save class="size-5" aria-hidden="true" />
                                <span class="ml-2">更新</span>
                            </Button>
                        {:else}
                            <Button
                                id="create-comment-submit-button"
                                disabled={!isCreateSubmitEnabled}
                            >
                                {#if captchaToken !== ''}
                                    <Reply
                                        class="mr-2 size-5"
                                        aria-hidden="true"
                                    />
                                    <span>回覆</span>
                                {:else}
                                    <LoaderCircle
                                        class="mr-2 size-5 animate-spin text-zinc-50"
                                        aria-hidden="true"
                                    />
                                    <span>驗證中</span>
                                {/if}
                            </Button>
                        {/if}
                    </div>
                </form>
            </div>
        </div>
    </div>
{/if}
