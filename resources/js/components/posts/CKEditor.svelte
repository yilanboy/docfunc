<script lang="ts">
    import { untrack } from 'svelte';
    import type { Attachment } from 'svelte/attachments';
    import UploadImageController from '@/actions/App/Http/Controllers/Api/UploadImageController';

    interface Props {
        value?: string;
        characterCount?: number;
        classNames?: string[];
        onReady?: () => void;
    }

    let {
        value = $bindable(''),
        characterCount = $bindable(0),
        classNames = ['rich-text'],
        onReady,
    }: Props = $props();

    const attachEditor: Attachment<HTMLDivElement> = (element) => {
        const initialData = untrack(() => value);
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
                UploadImageController.url(),
                csrfToken,
                (count) => {
                    characterCount = count;
                },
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
    };
</script>

<div>
    <div {@attach attachEditor}></div>
</div>
