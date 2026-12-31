<script module lang="ts">
    import type { CommentItem } from '@/types';

    export type CommentEditor = (
        | { kind: 'create'; replyTo: CommentItem | null }
        | { kind: 'edit'; comment: CommentItem }
    ) & { onSave: (comment: CommentItem) => void };
</script>

<script lang="ts">
    import { page, router, useHttp } from '@inertiajs/svelte';
    import {
        LoaderCircle,
        MessageCircle,
        Reply,
        Save,
        X,
    } from '@lucide/svelte';
    import { onDestroy, untrack } from 'svelte';
    import type { Attachment } from 'svelte/attachments';
    import { cubicIn, cubicOut } from 'svelte/easing';
    import { prefersReducedMotion } from 'svelte/motion';
    import { fade, fly } from 'svelte/transition';
    import CommentController from '@/actions/App/Http/Controllers/CommentController';
    import PostCommentController from '@/actions/App/Http/Controllers/PostCommentController';
    import PreviewCommentController from '@/actions/App/Http/Controllers/PreviewCommentController';
    import { parseCommentNotFound } from '@/components/comments/parseCommentNotFound';
    import Button from '@/components/ui/Button.svelte';
    import FloatingLabelTextarea from '@/components/ui/FloatingLabelTextarea.svelte';
    import Quote from '@/components/ui/Quote.svelte';
    import ToggleSwitch from '@/components/ui/ToggleSwitch.svelte';
    import Turnstile from '@/components/ui/Turnstile.svelte';
    import { showToast } from '@/lib/flashToast';
    import { tabToFourSpaces } from '@/markdown-helper';
    import type { ToastPayload } from '@/types';

    interface Props {
        postId: number;
        editor: CommentEditor;
        draft: string;
        onClose: (source: CommentEditor, draft?: string) => void;
    }

    interface SaveResponse {
        comment: CommentItem;
        toast?: ToastPayload;
    }

    let { postId, editor: initialEditor, draft, onClose }: Props = $props();

    // During the outro another editor may already be handling window events.
    const editor = untrack(() => initialEditor);

    const form = useHttp<
        { body: string; parent_id?: number | null; captchaToken?: string },
        SaveResponse
    >(() =>
        editor.kind === 'edit'
            ? { body: editor.comment.body }
            : {
                  body: draft,
                  parent_id: editor.replyTo?.id ?? null,
                  captchaToken: '',
              },
    );
    const preview = useHttp<{ body: string }, { html: string }>({ body: '' });
    let turnstileRef: Turnstile | undefined = $state();
    let isPreviewEnabled = $state(false);
    let previewHtml = $state('');

    const isEdit = $derived(editor.kind === 'edit');
    const errorMessage = $derived(form.errors.body ?? form.errors.captchaToken);

    onDestroy(() => {
        form.cancel();
        preview.cancel();
    });

    const todayLabel = new Intl.DateTimeFormat('zh-TW', {
        year: 'numeric',
        month: '2-digit',
        day: '2-digit',
    })
        .format(new Date())
        .replaceAll('/', ' 年 ')
        .replace(/(\d{2}) 年 (\d{2})$/, '$1 月 $2 日');

    const focusTextarea: Attachment<HTMLDivElement> = (el) => {
        el.querySelector<HTMLTextAreaElement>('textarea')?.focus();
    };

    function resetCaptcha(): void {
        form.captchaToken = '';
        turnstileRef?.reset();
    }

    function handleTextareaKeydown(event: KeyboardEvent): void {
        if (event.key === 'Tab') {
            event.preventDefault();
            tabToFourSpaces(event);
            if (event.target instanceof HTMLTextAreaElement) {
                form.body = event.target.value;
            }
        }
    }

    async function loadPreview(): Promise<void> {
        preview.body = form.body;
        previewHtml = '';
        const data = await preview
            .post(PreviewCommentController.url())
            .catch(() => null);
        previewHtml = data?.html ?? '<p class="text-red-400">預覽載入失敗</p>';
    }

    function close(): void {
        if (!form.processing) {
            onClose(editor, form.body);
        }
    }

    function saveFailed(): void {
        showToast(
            'danger',
            isEdit ? '更新留言失敗，請稍後再試' : '新增留言失敗，請稍後再試',
        );
    }

    function handleSubmit(event: SubmitEvent): void {
        event.preventDefault();
        if (form.processing || (!isEdit && !form.captchaToken)) {
            return;
        }

        const action =
            editor.kind === 'edit'
                ? CommentController.update(editor.comment.id)
                : PostCommentController.store(postId);
        form.submit(action, {
            onSuccess: ({ comment, toast }) => {
                if (toast) {
                    showToast(toast.status, toast.message);
                }
                editor.onSave(comment);
                onClose(editor);
            },
            onError: (errors) => {
                if (errors.parent_id) {
                    showToast('danger', errors.parent_id);
                }
                if (errors.captchaToken || errors.parent_id) {
                    resetCaptcha();
                }
            },
            onHttpException: ({ status, data }) => {
                const missing =
                    status === 404 ? parseCommentNotFound(data) : undefined;
                if (!missing) {
                    saveFailed();
                    return;
                }
                const { toast, redirect } = missing;
                showToast(toast.status, toast.message);
                if (redirect) {
                    router.visit(redirect);
                }
            },
            onNetworkError: saveFailed,
        }).catch(() => {});
    }
</script>

<svelte:window
    onkeydown={(event) => {
        if (event.key === 'Escape') {
            close();
        }
    }}
/>

{#if !isEdit}
    <Turnstile
        bind:this={turnstileRef}
        siteKey={page.props.captchaSiteKey ?? null}
        onVerify={(token) => (form.captchaToken = token)}
        onExpire={resetCaptcha}
        onError={() => (form.captchaToken = '')}
    />
{/if}

<div class="fixed inset-0 z-30 flex min-h-screen items-end justify-center">
    <!-- svelte-ignore a11y_click_events_have_key_events -->
    <!-- svelte-ignore a11y_no_static_element_interactions -->
    <div
        class="fixed inset-0 bg-zinc-500/75"
        in:fade|global={{
            duration: prefersReducedMotion.current ? 0 : 220,
            easing: cubicOut,
        }}
        out:fade|global={{
            duration: prefersReducedMotion.current ? 0 : 180,
            easing: cubicIn,
        }}
        onclick={close}
    ></div>

    <div
        class="relative mx-2 w-full overflow-auto rounded-t-2xl border-x border-t border-zinc-300 bg-zinc-50 p-5 md:max-w-2xl dark:border-zinc-700/70 dark:bg-zinc-800"
        in:fly|global={{
            y: 32,
            duration: prefersReducedMotion.current ? 0 : 250,
            easing: cubicOut,
        }}
        out:fly|global={{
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
                disabled={form.processing}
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
                <span>{isEdit ? '編輯留言' : '新增留言'}</span>
            </div>

            {#if editor.kind === 'create' && editor.replyTo !== null}
                <div
                    class="w-full rounded-lg bg-zinc-200/60 px-4 py-2 dark:bg-zinc-700/60 dark:text-zinc-50"
                >
                    回覆 {editor.replyTo.user_name ?? '訪客'} 的留言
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
                                {page.props.auth?.user?.name ??
                                    (isEdit ? '' : '訪客')}
                            </span>
                            <span class="text-zinc-400">{todayLabel}</span>
                        </div>

                        <div class="rich-text h-80 overflow-auto">
                            <!-- eslint-disable-next-line svelte/no-at-html-tags -->
                            {@html previewHtml}
                        </div>

                        {#if preview.processing}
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
                            bind:value={form.body}
                            disabled={form.processing}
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
                        disabled={
                            !form.body || preview.processing || form.processing
                        }
                        onchange={(event) => {
                            if (event.currentTarget.checked) {
                                loadPreview();
                            }
                        }}
                    >
                        預覽
                    </ToggleSwitch>

                    {#if isEdit}
                        <Button disabled={form.processing}>
                            <Save class="size-5" aria-hidden="true" />
                            <span class="ml-2">更新</span>
                        </Button>
                    {:else}
                        <Button
                            id="create-comment-submit-button"
                            disabled={!form.captchaToken || form.processing}
                        >
                            {#if form.captchaToken}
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
                    {/if}
                </div>
            </form>
        </div>
    </div>
</div>
