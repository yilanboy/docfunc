<script lang="ts">
    import { Link } from '@inertiajs/svelte';
    import type { Snippet } from 'svelte';

    interface Props {
        href: string;
        active?: boolean;
        danger?: boolean;
        class?: string;
        children?: Snippet;
    }

    let {
        href,
        active = false,
        danger = false,
        class: className = '',
        children,
    }: Props = $props();

    const stateClass = $derived(
        active
            ? danger
                ? 'bg-zinc-50 text-red-600 dark:bg-zinc-800 dark:text-red-400'
                : 'bg-zinc-50 text-zinc-900 dark:bg-zinc-800 dark:text-zinc-50'
            : danger
              ? 'text-zinc-600 hover:text-red-600 dark:text-zinc-300 dark:hover:text-red-400'
              : 'text-zinc-600 hover:text-zinc-900 dark:text-zinc-300 dark:hover:text-zinc-50',
    );
</script>

<Link
    {href}
    aria-current={active ? 'page' : undefined}
    class={`inline-flex items-center justify-center gap-2 rounded-[calc(var(--radius-xl)-(--spacing(1)))] px-2 py-1.5 text-sm font-medium whitespace-nowrap transition-colors sm:px-3 ${stateClass} ${className}`}
>
    {@render children?.()}
</Link>
