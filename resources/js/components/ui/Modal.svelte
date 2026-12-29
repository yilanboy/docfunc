<script lang="ts">
    import type { Snippet } from 'svelte';

    interface Props {
        open?: boolean;
        ariaLabel?: string;
        maxWidthClass?: string;
        onClose?: () => void;
        children?: Snippet;
    }

    let {
        open = $bindable(false),
        ariaLabel = '對話框',
        maxWidthClass = 'max-w-lg',
        onClose,
        children,
    }: Props = $props();

    function close(): void {
        open = false;
        onClose?.();
    }

    function handleKeydown(event: KeyboardEvent): void {
        if (open && event.key === 'Escape') {
            close();
        }
    }

    $effect(() => {
        if (typeof document === 'undefined') {
            return;
        }

        if (!open) {
            return;
        }

        const previousOverflow = document.documentElement.style.overflow;
        document.documentElement.style.overflow = 'hidden';

        return () => {
            document.documentElement.style.overflow = previousOverflow;
        };
    });
</script>

<svelte:window onkeydown={handleKeydown} />

{#if open}
    <div
        class="fixed inset-0 z-40 overflow-y-auto"
        role="dialog"
        aria-modal="true"
        aria-label={ariaLabel}
    >
        <!-- svelte-ignore a11y_click_events_have_key_events -->
        <!-- svelte-ignore a11y_no_static_element_interactions -->
        <div
            class="fixed inset-0 bg-zinc-500/75 backdrop-blur-sm transition-opacity"
            onclick={close}
        ></div>

        <!-- svelte-ignore a11y_click_events_have_key_events -->
        <!-- svelte-ignore a11y_no_static_element_interactions -->
        <div
            class="fixed inset-0 z-10 flex min-h-full items-center justify-center overflow-y-auto p-4"
            onclick={close}
        >
            <div
                class={`relative w-full ${maxWidthClass}`}
                onclick={(event) => event.stopPropagation()}
            >
                {@render children?.()}
            </div>
        </div>
    </div>
{/if}
