<script lang="ts">
    import { onDestroy, type Snippet } from 'svelte';
    import { cubicIn, cubicOut } from 'svelte/easing';
    import { prefersReducedMotion } from 'svelte/motion';
    import { fade, scale } from 'svelte/transition';
    import { cn } from '@/lib/utils';

    type TooltipPosition = 'top' | 'left' | 'bottom' | 'right';

    interface Props {
        tooltipText?: string;
        clickText?: string;
        tooltipPosition?: TooltipPosition;
        class?: string;
        children?: Snippet;
    }

    const positionClasses: Record<TooltipPosition, string> = {
        top: 'top-0 left-1/2 -translate-x-1/2 -mt-0.5 -translate-y-full',
        left: 'top-1/2 -translate-y-1/2 -ml-0.5 left-0 -translate-x-full',
        bottom: 'bottom-0 left-1/2 -translate-x-1/2 -mb-0.5 translate-y-full',
        right: 'top-1/2 -translate-y-1/2 -mr-0.5 right-0 translate-x-full',
    };

    const arrowPositionClasses: Record<TooltipPosition, string> = {
        top: 'bottom-0 -translate-x-1/2 left-1/2 w-2.5 translate-y-full',
        left: 'right-0 -translate-y-1/2 top-1/2 h-2.5 -mt-px translate-x-full',
        bottom: 'top-0 -translate-x-1/2 left-1/2 w-2.5 -translate-y-full',
        right: 'left-0 -translate-y-1/2 top-1/2 h-2.5 -mt-px -translate-x-full',
    };

    const arrowAngleClasses: Record<TooltipPosition, string> = {
        top: 'origin-top-left -rotate-45',
        left: 'origin-top-left rotate-45',
        bottom: 'origin-bottom-left rotate-45',
        right: 'origin-top-right -rotate-45',
    };

    let {
        tooltipText = 'Copy link',
        clickText = '',
        tooltipPosition = 'top',
        class: className = '',
        children,
    }: Props = $props();

    let visible = $state(false);
    let showingClickText = $state(false);
    let resetTimer: ReturnType<typeof setTimeout> | null = null;

    const displayedText = $derived(
        showingClickText && clickText.trim().length > 0
            ? clickText
            : tooltipText,
    );

    function handleClick(): void {
        if (clickText.trim().length === 0) {
            return;
        }

        showingClickText = true;

        if (resetTimer) {
            clearTimeout(resetTimer);
        }

        resetTimer = setTimeout(() => {
            showingClickText = false;
            resetTimer = null;
        }, 2000);
    }

    onDestroy(() => {
        if (resetTimer) {
            clearTimeout(resetTimer);
        }
    });
</script>

<div class={cn('relative h-fit w-fit', className)}>
    {#if visible}
        <div
            class={cn(
                'absolute w-auto text-sm',
                positionClasses[tooltipPosition],
            )}
            role="tooltip"
            in:scale={{
                start: 0.95,
                duration: prefersReducedMotion.current ? 0 : 120,
                easing: cubicOut,
            }}
            out:fade={{
                duration: prefersReducedMotion.current ? 0 : 90,
                easing: cubicIn,
            }}
        >
            <div
                class="dark:bg-lividus-600/90 relative rounded-sm bg-emerald-500/90 px-2 py-1 text-white"
            >
                <p class="block shrink-0 text-sm whitespace-nowrap">
                    {displayedText}
                </p>
                <div
                    class={cn(
                        'absolute inline-flex items-center justify-center overflow-hidden',
                        arrowPositionClasses[tooltipPosition],
                    )}
                >
                    <div
                        class={cn(
                            'dark:bg-lividus-600/90 h-1.5 w-1.5 transform bg-emerald-500/90',
                            arrowAngleClasses[tooltipPosition],
                        )}
                    ></div>
                </div>
            </div>
        </div>
    {/if}

    <!-- svelte-ignore a11y_click_events_have_key_events -->
    <!-- svelte-ignore a11y_no_static_element_interactions -->
    <div
        onclick={handleClick}
        onmouseenter={() => (visible = true)}
        onmouseleave={() => (visible = false)}
    >
        {@render children?.()}
    </div>
</div>
