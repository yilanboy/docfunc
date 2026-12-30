<script lang="ts">
    import { useForm } from '@inertiajs/svelte';
    import { SquarePen } from '@lucide/svelte';
    import PostController from '@/actions/App/Http/Controllers/PostController';
    import PostEditor, {
        type PostFormData,
    } from '@/components/posts/PostEditor.svelte';

    interface EditablePost extends PostFormData {
        id: number;
    }

    interface Props {
        post: EditablePost;
        maxCharacters: number;
    }

    let { post, maxCharacters }: Props = $props();

    // eslint-disable-next-line svelte/no-unused-svelte-ignore
    // svelte-ignore state_referenced_locally
    const form = useForm<PostFormData>({
        category_id: post.category_id,
        is_private: post.is_private,
        cover_image_url: post.cover_image_url,
        title: post.title,
        tags: post.tags,
        body: post.body,
    });

    function handleSubmit(event: SubmitEvent): void {
        event.preventDefault();

        form.put(PostController.update.url(post.id));
    }
</script>

<PostEditor
    formId="edit-post"
    heading="編輯文章"
    icon={SquarePen}
    {form}
    {maxCharacters}
    editorKey={post.id}
    onsubmit={handleSubmit}
/>
