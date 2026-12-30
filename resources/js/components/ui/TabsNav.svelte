<script lang="ts">
    import { type Snippet, untrack } from 'svelte';
    import type { HTMLAttributes } from 'svelte/elements';
    import TabsMarker from '@/components/ui/TabsMarker.svelte';
    import { cn } from '@/lib/utils';

    interface Props extends HTMLAttributes<HTMLElement> {
        cols?: 2 | 3 | 4;
        activeKey?: string;
        children?: Snippet;
    }

    const colsMap: Record<2 | 3 | 4, string> = {
        2: 'grid-cols-2',
        3: 'grid-cols-3',
        4: 'grid-cols-4',
    };

    let {
        cols = 3,
        activeKey,
        class: className = '',
        children,
        ...rest
    }: Props = $props();

    let navEl = $state<HTMLElement | undefined>();
    let left = $state(0);
    let top = $state(0);
    let width = $state(0);
    let height = $state(0);
    let positioned = $state(false);
    let animated = $state(false);

    function syncMarker(): boolean {
        const activeEl = navEl?.querySelector<HTMLElement>(
            '[data-tab-active="true"]',
        );

        if (!activeEl) {
            return false;
        }

        left = activeEl.offsetLeft;
        top = activeEl.offsetTop;
        width = activeEl.offsetWidth;
        height = activeEl.offsetHeight;

        return true;
    }

    $effect(() => {
        const element = navEl;
        if (!element) {
            return;
        }

        let rafId1: number | null = null;
        let rafId2: number | null = null;
        let cancelled = false;

        if (untrack(syncMarker)) {
            positioned = true;
            rafId1 = requestAnimationFrame(() => {
                if (cancelled) {
                    return;
                }
                rafId2 = requestAnimationFrame(() => {
                    if (!cancelled) {
                        animated = true;
                    }
                });
            });
        }

        const resizeObserver = new ResizeObserver(syncMarker);
        resizeObserver.observe(element);

        if (document.fonts?.ready) {
            void document.fonts.ready.then(() => {
                if (!cancelled) {
                    syncMarker();
                }
            });
        }

        return () => {
            cancelled = true;
            resizeObserver.disconnect();
            if (rafId1 !== null) {
                cancelAnimationFrame(rafId1);
            }
            if (rafId2 !== null) {
                cancelAnimationFrame(rafId2);
            }
        };
    });

    $effect(() => {
        void activeKey;
        void navEl;

        if (untrack(syncMarker) && !untrack(() => positioned)) {
            positioned = true;
        }
    });
</script>

<nav
    bind:this={navEl}
    class={cn(
        'relative z-0 inline-grid w-full items-center justify-center gap-1 rounded-xl bg-zinc-300/50 p-1 text-zinc-500 select-none dark:bg-zinc-500/30 dark:text-zinc-50',
        colsMap[cols],
        className,
    )}
    {...rest}
>
    {@render children?.()}
    <TabsMarker {left} {top} {width} {height} visible={positioned} {animated} />
</nav>
