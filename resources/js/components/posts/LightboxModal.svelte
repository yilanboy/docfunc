<script lang="ts" module>
    export type LightboxState =
        | { kind: 'mermaid'; svg: string }
        | { kind: 'pre'; html: string }
        | { kind: 'image'; src: string; alt: string }
        | null;
</script>

<script lang="ts">
    import { CircleX } from '@lucide/svelte';
    import type { Attachment } from 'svelte/attachments';
    import { cubicIn, cubicOut } from 'svelte/easing';
    import { prefersReducedMotion } from 'svelte/motion';
    import { fade, scale } from 'svelte/transition';

    interface Props {
        state: LightboxState;
        onClose: () => void;
    }

    let { state: lightbox, onClose }: Props = $props();

    const attachDialog: Attachment<HTMLDialogElement> = (dialog) => {
        const scrollbarWidth =
            window.innerWidth - document.documentElement.clientWidth;
        document.documentElement.style.overflow = 'hidden';
        document.documentElement.style.paddingRight = `${scrollbarWidth}px`;

        if (!dialog.open) {
            dialog.showModal();
        }

        return () => {
            if (dialog.open) {
                dialog.close();
            }
            document.documentElement.style.overflow = '';
            document.documentElement.style.paddingRight = '';
        };
    };
</script>

{#if lightbox !== null}
    <!-- svelte-ignore a11y_click_events_have_key_events -->
    <!-- svelte-ignore a11y_no_noninteractive_element_interactions -->
    <dialog
        {@attach attachDialog}
        id={`zoom-in-${lightbox.kind}-modal`}
        class="fixed inset-0 m-0 h-screen max-h-none w-screen max-w-none border-0 bg-transparent p-0 outline-none backdrop:bg-transparent"
        oncancel={(event) => {
            event.preventDefault();
            onClose();
        }}
        onclick={onClose}
    >
        <div
            class="fixed inset-0 bg-zinc-500/75 backdrop-blur-md"
            aria-hidden="true"
            in:fade={{
                duration: prefersReducedMotion.current ? 0 : 250,
                easing: cubicOut,
            }}
            out:fade={{
                duration: prefersReducedMotion.current ? 0 : 180,
                easing: cubicIn,
            }}
        ></div>

        <div class="fixed inset-0 z-10 w-screen overflow-y-auto">
            <div
                class="flex min-h-full items-center justify-center p-4 text-center"
            >
                <!-- svelte-ignore a11y_click_events_have_key_events -->
                <!-- svelte-ignore a11y_no_static_element_interactions -->
                <div
                    class="modal-panel relative overflow-hidden rounded-xl text-left sm:w-fit sm:max-w-6xl"
                    in:scale={{
                        start: 0.95,
                        duration: prefersReducedMotion.current ? 0 : 250,
                        easing: cubicOut,
                    }}
                    out:scale={{
                        start: 0.95,
                        duration: prefersReducedMotion.current ? 0 : 180,
                        easing: cubicIn,
                    }}
                    onclick={(event) => event.stopPropagation()}
                >
                    {#if lightbox.kind === 'mermaid'}
                        <div
                            id="zoom-in-mermaid"
                            class="mermaid-modal-content flex max-h-[85vh] w-[90vw] max-w-5xl items-center justify-center overflow-auto rounded-xl border border-zinc-300 bg-white p-6 shadow-2xl transition-colors dark:border-zinc-700 dark:bg-zinc-800"
                        >
                            <!-- eslint-disable-next-line svelte/no-at-html-tags -->
                            {@html lightbox.svg}
                        </div>
                    {:else if lightbox.kind === 'pre'}
                        <div
                            id="zoom-in-pre"
                            class="max-h-[85vh] max-w-[90vw] overflow-auto rounded-xl lg:min-w-3xl"
                        >
                            <!-- eslint-disable-next-line svelte/no-at-html-tags -->
                            {@html lightbox.html}
                        </div>
                    {:else}
                        <img
                            id="zoom-in-image"
                            class="mx-auto h-auto max-h-[85vh] w-auto max-w-[90vw] rounded-xl object-contain shadow-2xl"
                            src={lightbox.src}
                            alt={lightbox.alt}
                        />
                    {/if}
                </div>
            </div>
        </div>

        <div
            class="fixed top-10 right-10 z-10"
            in:fade={{
                duration: prefersReducedMotion.current ? 0 : 250,
                easing: cubicOut,
            }}
            out:fade={{
                duration: prefersReducedMotion.current ? 0 : 180,
                easing: cubicIn,
            }}
        >
            <button
                type="button"
                class="close-modal-button cursor-pointer text-zinc-200 transition duration-300 hover:text-zinc-50"
                aria-label="關閉"
                title="關閉"
                onclick={onClose}
            >
                <CircleX class="size-10" aria-hidden="true" />
            </button>
        </div>
    </dialog>
{/if}
