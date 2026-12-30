<script lang="ts">
    import { useForm, useHttp } from '@inertiajs/svelte';
    import { Pencil } from '@lucide/svelte';
    import PostController from '@/actions/App/Http/Controllers/PostController';
    import PostDraftController from '@/actions/App/Http/Controllers/PostDraftController';
    import PostEditor, {
        type PostFormData,
    } from '@/components/posts/PostEditor.svelte';

    interface Props {
        draft: PostFormData;
        maxCharacters: number;
    }

    let { draft, maxCharacters }: Props = $props();

    // eslint-disable-next-line svelte/no-unused-svelte-ignore
    // svelte-ignore state_referenced_locally
    const form = useForm<PostFormData>({
        category_id: draft.category_id,
        is_private: draft.is_private,
        cover_image_url: draft.cover_image_url,
        title: draft.title,
        tags: draft.tags,
        body: draft.body,
    });

    const draftHttp = useHttp<PostFormData>({
        category_id: 1,
        is_private: false,
        cover_image_url: null,
        title: '',
        tags: '',
        body: '',
    });

    let isReady = $state(false);
    let draftTimer: ReturnType<typeof setTimeout> | null = null;

    $effect(() => {
        const snapshot = {
            category_id: Number(form.category_id),
            is_private: form.is_private,
            cover_image_url: form.cover_image_url,
            title: form.title,
            tags: form.tags,
            body: form.body,
        };

        if (!isReady || form.processing) {
            return;
        }

        if (draftTimer !== null) {
            clearTimeout(draftTimer);
        }

        draftTimer = setTimeout(() => {
            draftHttp
                .transform(() => snapshot)
                .post(PostDraftController.url())
                .catch(() => {});
            draftTimer = null;
        }, 800);

        return () => {
            if (draftTimer !== null) {
                clearTimeout(draftTimer);
                draftTimer = null;
            }
            draftHttp.cancel();
        };
    });

    function handleSubmit(event: SubmitEvent): void {
        event.preventDefault();

        if (draftTimer !== null) {
            clearTimeout(draftTimer);
            draftTimer = null;
        }

        form.post(PostController.store.url());
    }
</script>

<PostEditor
    formId="create-post"
    heading="新增文章"
    icon={Pencil}
    {form}
    {maxCharacters}
    onReadyChange={(ready) => (isReady = ready)}
    onsubmit={handleSubmit}
/>
