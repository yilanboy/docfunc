<script lang="ts">
    import type { Snippet } from 'svelte';
    import type { HTMLAttributes } from 'svelte/elements';
    import { cn } from '@/lib/utils';

    interface Props extends HTMLAttributes<HTMLDivElement> {
        children?: Snippet;
    }

    let { class: className = '', children, ...rest }: Props = $props();
</script>

<div
    class={cn(
        'mt-2 w-48 rounded-xl border border-zinc-300 bg-zinc-50/95 p-2 shadow-lg dark:border-zinc-700/70 dark:bg-zinc-800/95 dark:text-zinc-50',
        className,
    )}
    role="menu"
    {...rest}
>
    {@render children?.()}
</div>
