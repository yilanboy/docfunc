<script lang="ts">
    import { page, useForm } from '@inertiajs/svelte';
    import { LoaderCircle, Pencil, Save } from '@lucide/svelte';
    import PostController from '@/actions/App/Http/Controllers/PostController';
    import PostDraftController from '@/actions/App/Http/Controllers/PostDraftController';
    import CKEditor from '@/components/posts/CKEditor.svelte';
    import EditorDesktopSideMenu from '@/components/posts/EditorDesktopSideMenu.svelte';
    import Tagify from '@/components/posts/Tagify.svelte';
    import UploadCoverImage from '@/components/posts/UploadCoverImage.svelte';
    import Button from '@/components/ui/Button.svelte';
    import Card from '@/components/ui/Card.svelte';
    import Checkbox from '@/components/ui/Checkbox.svelte';
    import Input from '@/components/ui/Input.svelte';
    import Quote from '@/components/ui/Quote.svelte';
    import Select from '@/components/ui/Select.svelte';
    import AppLayout from '@/layouts/AppLayout.svelte';
    import { csrfFetch } from '@/lib/csrfFetch';

    interface CategoryOption {
        id: number;
        name: string;
    }

    interface DraftData {
        category_id: number;
        is_private: boolean;
        cover_image_url: string | null;
        title: string;
        tags: string;
        body: string;
    }

    interface Props {
        categories: CategoryOption[];
        draft: DraftData;
        imageUploadUrl: string;
        tagsListUrl: string;
        maxCharacters: number;
    }

    let {
        categories,
        draft,
        imageUploadUrl,
        tagsListUrl,
        maxCharacters,
    }: Props = $props();

    const form = useForm<DraftData>({
        category_id: 1,
        is_private: false,
        cover_image_url: null,
        title: '',
        tags: '',
        body: '',
    });

    let ckeditorReady = $state(false);
    let tagifyReady = $state(false);
    let initialized = $state(false);
    let draftTimer: ReturnType<typeof setTimeout> | null = null;

    const isReady = $derived(ckeditorReady && tagifyReady);
    const firstError = $derived(
        Object.values(form.errors)[0] ??
            Object.values(
                (page.props.errors ?? {}) as Record<string, string>,
            )[0] ??
            null,
    );

    $effect(() => {
        if (initialized) {
            return;
        }
        form.category_id = draft.category_id;
        form.is_private = draft.is_private;
        form.cover_image_url = draft.cover_image_url;
        form.title = draft.title;
        form.tags = draft.tags;
        form.body = draft.body;
        initialized = true;
    });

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
            void csrfFetch(PostDraftController.url(), {
                method: 'POST',
                body: JSON.stringify(snapshot),
            });
            draftTimer = null;
        }, 800);

        return () => {
            if (draftTimer !== null) {
                clearTimeout(draftTimer);
                draftTimer = null;
            }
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

<AppLayout>
    <div class="container mx-auto grow">
        {#if !isReady}
            <div class="flex items-center justify-center py-20">
                <LoaderCircle
                    class="dark:text-lividus-500 size-8 animate-spin text-emerald-500"
                    aria-hidden="true"
                />
            </div>
        {/if}

        <div
            class={isReady
                ? 'flex items-stretch justify-center space-x-4'
                : 'hidden'}
        >
            <div class="hidden xl:block xl:w-1/5"></div>

            <div class="w-full max-w-3xl p-2 xl:p-0">
                <div
                    class="flex w-full flex-col items-center justify-center space-y-6"
                >
                    <div
                        class="flex items-center fill-current text-2xl text-zinc-700 dark:text-zinc-50"
                    >
                        <Pencil class="size-6" aria-hidden="true" />
                        <span class="ml-4">新增文章</span>
                    </div>

                    <Card class="w-full p-4">
                        {#if firstError}
                            <Quote variant="danger" class="mb-4">
                                {firstError}
                            </Quote>
                        {/if}

                        <form id="create-post" onsubmit={handleSubmit}>
                            <div class="grid grid-cols-2 gap-5">
                                <UploadCoverImage
                                    bind:imageUrl={form.cover_image_url}
                                    uploadUrl={imageUploadUrl}
                                />

                                <div class="col-span-2 md:col-span-1">
                                    <Select
                                        id="category_id"
                                        name="category_id"
                                        label="分類"
                                        bind:value={form.category_id}
                                        required
                                    >
                                        {#each categories as category (category.id)}
                                            <option value={category.id}>
                                                {category.name}
                                            </option>
                                        {/each}
                                    </Select>
                                </div>

                                <div
                                    class="col-span-2 flex items-center md:col-span-1"
                                >
                                    <Checkbox
                                        id="is-private"
                                        name="is-private"
                                        bind:checked={form.is_private}
                                    >
                                        文章不公開
                                    </Checkbox>
                                </div>

                                <div class="col-span-2">
                                    <Input
                                        id="title"
                                        name="title"
                                        type="text"
                                        bind:value={form.title}
                                        placeholder="文章標題"
                                        required
                                        autofocus
                                    />
                                </div>

                                <div class="col-span-2">
                                    <Tagify
                                        bind:value={form.tags}
                                        {tagsListUrl}
                                        onReady={() => (tagifyReady = true)}
                                    />
                                </div>

                                <div class="col-span-2 max-w-none">
                                    <CKEditor
                                        bind:value={form.body}
                                        {maxCharacters}
                                        {imageUploadUrl}
                                        onReady={() => (ckeditorReady = true)}
                                    />
                                </div>
                            </div>

                            <div
                                class="mt-4 flex items-center justify-between xl:hidden"
                            >
                                <div class="dark:text-zinc-50">
                                    <span class="character-counter"></span>
                                </div>

                                <Button disabled={form.processing}>
                                    {#if form.processing}
                                        <LoaderCircle
                                            class="size-5 animate-spin"
                                            aria-hidden="true"
                                        />
                                    {:else}
                                        <Save
                                            class="size-6"
                                            aria-hidden="true"
                                        />
                                    {/if}
                                    <span class="ml-2">儲存</span>
                                </Button>
                            </div>
                        </form>
                    </Card>
                </div>
            </div>

            <EditorDesktopSideMenu
                formId="create-post"
                processing={form.processing}
            />
        </div>
    </div>
</AppLayout>
