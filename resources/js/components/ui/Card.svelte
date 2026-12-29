<script lang="ts">
    import type { Snippet } from 'svelte';
    import type { HTMLAttributes } from 'svelte/elements';
    import { cn } from '@/lib/utils';

    interface Props extends HTMLAttributes<HTMLElement> {
        as?: 'div' | 'section';
        danger?: boolean;
        children?: Snippet;
    }

    let {
        as = 'div',
        danger = false,
        class: className = '',
        children,
        ...rest
    }: Props = $props();

    const baseClasses = $derived(
        cn(
            'rounded-2xl border bg-zinc-50/95 dark:bg-zinc-800/95',
            danger
                ? 'border-red-300 dark:border-red-900/60'
                : 'border-zinc-300 dark:border-zinc-700/70',
            className,
        ),
    );
</script>

{#if as === 'section'}
    <section class={baseClasses} {...rest}>{@render children?.()}</section>
{:else}
    <div class={baseClasses} {...rest}>{@render children?.()}</div>
{/if}
