<script lang="ts">
    import type { Snippet } from 'svelte';
    import type { HTMLButtonAttributes } from 'svelte/elements';
    import { cn } from '@/lib/utils';

    interface Props extends HTMLButtonAttributes {
        active?: boolean;
        children?: Snippet;
    }

    let {
        type = 'button',
        active = false,
        class: className = '',
        children,
        ...rest
    }: Props = $props();

    const stateClass = $derived(
        active
            ? 'text-zinc-900 dark:text-zinc-50'
            : 'text-zinc-600 hover:text-zinc-900 dark:text-zinc-300 dark:hover:text-zinc-50',
    );
</script>

<button
    {type}
    data-tab-active={active ? 'true' : undefined}
    class={cn(
        'relative z-20 inline-flex cursor-pointer items-center justify-center gap-2 rounded-[calc(var(--radius-xl)-(--spacing(1)))] px-3 py-1.5 text-sm font-medium whitespace-nowrap transition-colors',
        stateClass,
        className,
    )}
    {...rest}
>
    {@render children?.()}
</button>
