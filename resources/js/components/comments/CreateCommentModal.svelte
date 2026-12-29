<script lang="ts">
    import { page, router, useHttp } from '@inertiajs/svelte';
    import { LoaderCircle, Reply } from '@lucide/svelte';
    import PostCommentController from '@/actions/App/Http/Controllers/PostCommentController';
    import CommentComposerSheet from '@/components/comments/CommentComposerSheet.svelte';
    import { getCommentsContext } from '@/components/comments/commentStore.svelte';
    import Button from '@/components/ui/Button.svelte';
    import Turnstile from '@/components/ui/Turnstile.svelte';
    import { showToast } from '@/lib/flashToast';
    import type { AppPageProps, CommentItem, ToastPayload } from '@/types';

    const comments = getCommentsContext();

    const submitHttp = useHttp<
        { parent_id: number | null; body: string; captchaToken: string },
        { comment?: CommentItem; toast?: ToastPayload }
    >({
        parent_id: null,
        body: '',
        captchaToken: '',
    });

    let body = $state('');
    let captchaToken = $state('');
    let turnstileRef: Turnstile | undefined = $state();

    const captchaSiteKey = $derived(
        (page.props as unknown as AppPageProps).captchaSiteKey ?? null,
    );
    const isSubmitEnabled = $derived(
        captchaToken !== '' && !submitHttp.processing,
    );
    const errorMessage = $derived(Object.values(submitHttp.errors)[0] ?? null);

    function resetCaptcha(): void {
        captchaToken = '';
        turnstileRef?.reset();
    }

    function handleClose(): void {
        submitHttp.clearErrors();
        comments.closeCreate();
    }

    function handleSubmit(event: SubmitEvent): void {
        event.preventDefault();

        if (!isSubmitEnabled) {
            return;
        }

        submitHttp
            .transform(() => ({
                parent_id: comments.replyParentId,
                body,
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
                    body = '';
                    comments.closeCreate();
                    resetCaptcha();
                },
                onError: (errors) => {
                    if (errors.captchaToken) {
                        resetCaptcha();
                    }
                },
                onHttpException: (response) => {
                    let parsed: { toast?: ToastPayload; redirect?: string } =
                        {};
                    try {
                        parsed = JSON.parse(response.data) as {
                            toast?: ToastPayload;
                            redirect?: string;
                        };
                    } catch {
                        // non-JSON response
                    }

                    if (parsed.toast) {
                        showToast(parsed.toast.status, parsed.toast.message);
                    }

                    if (response.status === 404 && parsed.redirect) {
                        comments.closeCreate();
                        router.visit(parsed.redirect);
                    }
                },
                onNetworkError: () => {
                    showToast('danger', '新增留言失敗，請稍後再試');
                },
            })
            .catch(() => {});
    }
</script>

<CommentComposerSheet
    open={comments.createModalOpen}
    keepMounted={true}
    title="新增留言"
    textareaId="create-comment-body"
    previewToggleId="create-comment-modal-preview"
    bind:body
    {errorMessage}
    focusKey={comments.createModalOpen}
    onClose={handleClose}
    onSubmit={handleSubmit}
>
    {#snippet banner()}
        {#if comments.replyToName !== ''}
            <div
                class="w-full rounded-lg bg-zinc-200/60 px-4 py-2 dark:bg-zinc-700/60 dark:text-zinc-50"
            >
                回覆 {comments.replyToName} 的留言
            </div>
        {/if}
    {/snippet}

    {#snippet extra()}
        <Turnstile
            bind:this={turnstileRef}
            siteKey={captchaSiteKey}
            onVerify={(token) => (captchaToken = token)}
            onExpire={() => resetCaptcha()}
            onError={() => (captchaToken = '')}
        />
    {/snippet}

    {#snippet submitButton()}
        <Button id="create-comment-submit-button" disabled={!isSubmitEnabled}>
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
    {/snippet}
</CommentComposerSheet>
