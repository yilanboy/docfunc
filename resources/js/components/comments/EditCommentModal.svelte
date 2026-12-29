<script lang="ts">
    import { useHttp } from '@inertiajs/svelte';
    import { Save } from '@lucide/svelte';
    import CommentController from '@/actions/App/Http/Controllers/CommentController';
    import CommentComposerSheet from '@/components/comments/CommentComposerSheet.svelte';
    import { getCommentsContext } from '@/components/comments/commentStore.svelte';
    import Button from '@/components/ui/Button.svelte';
    import { showToast } from '@/lib/flashToast';
    import type { CommentItem, ToastPayload } from '@/types';

    const comments = getCommentsContext();

    const submitHttp = useHttp<
        { body: string },
        { comment?: CommentItem; toast?: ToastPayload }
    >({
        body: '',
    });

    const comment = $derived(comments.editingComment);
    let body = $derived(comment?.body ?? '');
    const errorMessage = $derived(Object.values(submitHttp.errors)[0] ?? null);

    function handleClose(): void {
        submitHttp.clearErrors();
        comments.closeEdit();
    }

    function handleSubmit(event: SubmitEvent): void {
        event.preventDefault();

        if (comment === null || submitHttp.processing) {
            return;
        }

        submitHttp
            .transform(() => ({ body }))
            .patch(CommentController.update.url(comment.id), {
                onSuccess: (data) => {
                    if (!data?.comment) {
                        return;
                    }

                    comments.handleUpdated(data.comment);
                    comments.closeEdit();
                },
                onHttpException: (response) => {
                    try {
                        const parsed = JSON.parse(response.data) as {
                            toast?: ToastPayload;
                        };
                        if (parsed.toast) {
                            showToast(
                                parsed.toast.status,
                                parsed.toast.message,
                            );
                        }
                    } catch {
                        showToast('danger', '更新留言失敗，請稍後再試');
                    }
                },
                onNetworkError: () => {
                    showToast('danger', '更新留言失敗，請稍後再試');
                },
            })
            .catch(() => {});
    }
</script>

<CommentComposerSheet
    open={comment !== null}
    title="編輯留言"
    textareaId="edit-comment-body"
    previewToggleId="edit-comment-modal-preview"
    bind:body
    {errorMessage}
    focusKey={comment?.id ?? 0}
    authorFallback=""
    onClose={handleClose}
    onSubmit={handleSubmit}
>
    {#snippet submitButton()}
        <Button disabled={submitHttp.processing}>
            <Save class="size-5" aria-hidden="true" />
            <span class="ml-2">更新</span>
        </Button>
    {/snippet}
</CommentComposerSheet>
