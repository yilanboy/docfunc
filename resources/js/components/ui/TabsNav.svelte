<script lang="ts">
    import type { Snippet } from 'svelte';
    import type { HTMLAttributes } from 'svelte/elements';

    interface Props extends HTMLAttributes<HTMLElement> {
        cols?: 2 | 3 | 4;
        children?: Snippet;
    }

    const colsMap: Record<2 | 3 | 4, string> = {
        2: 'grid-cols-2',
        3: 'grid-cols-3',
        4: 'grid-cols-4',
    };

    let {
        cols = 3,
        class: className = '',
        children,
        ...rest
    }: Props = $props();
</script>

<nav
    class={`relative z-0 inline-grid w-full select-none ${colsMap[cols]} items-center justify-center gap-1 rounded-xl bg-zinc-300/50 p-1 text-zinc-500 dark:bg-zinc-500/30 dark:text-zinc-50 ${className}`}
    {...rest}
>
    {@render children?.()}
</nav>
