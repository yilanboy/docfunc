<script lang="ts" module>
    export interface PostFormData {
        category_id: number;
        is_private: boolean;
        cover_image_url: string | null;
        title: string;
        tags: string;
        body: string;
    }
</script>

<script lang="ts">
    import { type InertiaForm, usePage } from '@inertiajs/svelte';
    import { LoaderCircle, Save } from '@lucide/svelte';
    import type { Component } from 'svelte';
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
    import { cn } from '@/lib/utils';
    import type { AppPageProps } from '@/types';

    interface Props {
        formId: string;
        heading: string;
        icon: Component;
        form: InertiaForm<PostFormData>;
        maxCharacters: number;
        editorKey?: number | string;
        onReadyChange?: (ready: boolean) => void;
        onsubmit: (event: SubmitEvent) => void;
    }

    let {
        formId,
        heading,
        icon: HeadingIcon,
        form,
        maxCharacters,
        editorKey = 'new',
        onReadyChange,
        onsubmit,
    }: Props = $props();

    const page = usePage<AppPageProps>();
    const categories = $derived(page.props.categories ?? []);

    let ckeditorReady = $state(false);
    let tagifyReady = $state(false);
    let characterCount = $state(0);

    const isReady = $derived(ckeditorReady && tagifyReady);
    const firstError = $derived(
        Object.values(form.errors)[0] ??
            Object.values(
                (page.props.errors ?? {}) as Record<string, string>,
            )[0] ??
            null,
    );
    const counterClass = $derived(
        cn(
            'character-counter',
            characterCount > maxCharacters
                ? 'text-red-400'
                : characterCount > maxCharacters * 0.8 && 'text-yellow-500',
        ),
    );

    $effect(() => {
        onReadyChange?.(isReady);
    });
</script>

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
                    <HeadingIcon class="size-6" aria-hidden="true" />
                    <span class="ml-4">{heading}</span>
                </div>

                <Card class="w-full p-4">
                    {#if firstError}
                        <Quote variant="danger" class="mb-4">
                            {firstError}
                        </Quote>
                    {/if}

                    <form id={formId} {onsubmit}>
                        <div class="grid grid-cols-2 gap-5">
                            <UploadCoverImage
                                bind:imageUrl={form.cover_image_url}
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

                            {#key editorKey}
                                <div class="col-span-2">
                                    <Tagify
                                        bind:value={form.tags}
                                        onReady={() => (tagifyReady = true)}
                                    />
                                </div>

                                <div class="col-span-2 max-w-none">
                                    <CKEditor
                                        bind:value={form.body}
                                        bind:characterCount
                                        onReady={() => (ckeditorReady = true)}
                                    />
                                </div>
                            {/key}
                        </div>

                        <div
                            class="mt-4 flex items-center justify-between xl:hidden"
                        >
                            <div class="dark:text-zinc-50">
                                <span class={counterClass}>
                                    {characterCount} / {maxCharacters}
                                </span>
                            </div>

                            <Button disabled={form.processing}>
                                {#if form.processing}
                                    <LoaderCircle
                                        class="size-5 animate-spin"
                                        aria-hidden="true"
                                    />
                                {:else}
                                    <Save class="size-6" aria-hidden="true" />
                                {/if}
                                <span class="ml-2">儲存</span>
                            </Button>
                        </div>
                    </form>
                </Card>
            </div>
        </div>

        <EditorDesktopSideMenu
            {formId}
            {characterCount}
            {maxCharacters}
            processing={form.processing}
        />
    </div>
</div>
