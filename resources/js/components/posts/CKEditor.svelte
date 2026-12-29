<script lang="ts">
    import { untrack } from 'svelte';

    interface Props {
        value?: string;
        maxCharacters: number;
        imageUploadUrl: string;
        classNames?: string[];
        onReady?: () => void;
    }

    let {
        value = $bindable(''),
        maxCharacters,
        imageUploadUrl,
        classNames = ['rich-text'],
        onReady,
    }: Props = $props();

    let editorEl: HTMLDivElement | undefined = $state();

    $effect(() => {
        const element = editorEl;
        if (!element) {
            return;
        }

        const initialData = untrack(() => value);
        const maxChars = maxCharacters;
        const uploadUrl = imageUploadUrl;
        const wrapperClasses = untrack(() => [...classNames]);
        const notifyReady = untrack(() => onReady);

        let disposed = false;
        let instance: { destroy: () => Promise<unknown> } | null = null;

        void (async () => {
            const { createClassicEditor } = await import('@/ckeditor/ckeditor');

            if (disposed) {
                return;
            }

            const csrfToken =
                document.querySelector<HTMLMetaElement>(
                    'meta[name="csrf-token"]',
                )?.content ?? '';

            const editor = await createClassicEditor(
                element,
                initialData,
                maxChars,
                uploadUrl,
                csrfToken,
            );

            if (disposed) {
                await editor.destroy();
                return;
            }

            instance = editor;

            editor.model.document.on('change:data', () => {
                value = editor.getData();
            });

            const parent = editor.ui.view.editable.element?.parentElement;
            if (parent) {
                parent.classList.add(...wrapperClasses);
            }

            notifyReady?.();
        })();

        return () => {
            disposed = true;
            if (instance) {
                const toDestroy = instance;
                instance = null;
                void toDestroy.destroy();
            }
        };
    });
</script>

<div>
    <div bind:this={editorEl}></div>
</div>
