<script lang="ts">
    import { untrack } from 'svelte';

    interface Props {
        value?: string;
        tagsListUrl: string;
        onReady?: () => void;
    }

    let { value = $bindable(''), tagsListUrl, onReady }: Props = $props();

    let inputEl: HTMLInputElement | undefined = $state();

    $effect(() => {
        const element = inputEl;
        if (!element) {
            return;
        }

        const endpoint = tagsListUrl;
        const initialValue = untrack(() => value);
        const notifyReady = untrack(() => onReady);

        let disposed = false;
        let instance: { destroy: () => void } | null = null;
        const controller = new AbortController();

        void (async () => {
            try {
                const [{ createTagify }, response] = await Promise.all([
                    import('@/tagify'),
                    fetch(endpoint, {
                        headers: { Accept: 'application/json' },
                        signal: controller.signal,
                    }),
                ]);

                if (disposed) {
                    return;
                }

                const tagsList = await response.json();

                if (disposed) {
                    return;
                }

                element.value = '';
                const tagify = createTagify(element, tagsList);
                instance = tagify;

                if (initialValue) {
                    try {
                        const parsed = JSON.parse(initialValue);
                        if (Array.isArray(parsed)) {
                            tagify.addTags(parsed);
                        }
                    } catch (error) {
                        console.error('Error parsing tags:', error);
                    }
                }

                tagify.on('change', (event) => {
                    const next = event.detail.value;
                    if (next !== untrack(() => value)) {
                        value = next;
                    }
                });

                notifyReady?.();
            } catch (error) {
                if (
                    error instanceof DOMException &&
                    error.name === 'AbortError'
                ) {
                    return;
                }
                console.error('Failed to initialize Tagify:', error);
                if (!disposed) {
                    notifyReady?.();
                }
            }
        })();

        return () => {
            disposed = true;
            controller.abort();
            if (instance) {
                instance.destroy();
                instance = null;
            }
            element.value = '';
        };
    });
</script>

<div>
    <label class="hidden" for="tags">標籤 (最多 5 個)</label>

    <input
        bind:this={inputEl}
        class="tagify-custom-look inline-flex w-full items-center rounded-md border-zinc-300! bg-white dark:border-zinc-600! dark:bg-zinc-700"
        id="tags"
        type="text"
        placeholder="標籤 (最多 5 個)"
    />
</div>
