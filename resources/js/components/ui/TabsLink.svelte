<script lang="ts">
    import { Link } from '@inertiajs/svelte';
    import type { Snippet } from 'svelte';
    import { cn } from '@/lib/utils';

    interface Props {
        href: string;
        active?: boolean;
        highlighted?: boolean;
        danger?: boolean;
        class?: string;
        onclick?: () => void;
        children?: Snippet;
    }

    let {
        href,
        active = false,
        highlighted,
        danger = false,
        class: className = '',
        onclick,
        children,
    }: Props = $props();

    const isHighlighted = $derived(highlighted ?? active);

    const stateClass = $derived(
        isHighlighted
            ? danger
                ? 'text-red-600 dark:text-red-400'
                : 'text-zinc-900 dark:text-zinc-50'
            : danger
              ? 'text-zinc-600 hover:text-red-600 dark:text-zinc-300 dark:hover:text-red-400'
              : 'text-zinc-600 hover:text-zinc-900 dark:text-zinc-300 dark:hover:text-zinc-50',
    );
</script>

<Link
    {href}
    prefetch
    aria-current={active ? 'page' : undefined}
    data-tab-active={isHighlighted ? 'true' : undefined}
    {onclick}
    class={cn(
        'relative z-20 inline-flex items-center justify-center gap-2 rounded-[calc(var(--radius-xl)-(--spacing(1)))] px-2 py-1.5 text-sm font-medium whitespace-nowrap transition-colors sm:px-3',
        stateClass,
        className,
    )}
>
    {@render children?.()}
</Link>
