<script lang="ts">
    import type { Snippet } from 'svelte';
    import type { HTMLButtonAttributes } from 'svelte/elements';
    import { cn } from '@/lib/utils';

    interface Props extends HTMLButtonAttributes {
        children?: Snippet;
    }

    let {
        type = 'button',
        class: className = '',
        children,
        ...rest
    }: Props = $props();
</script>

<button
    {type}
    role="menuitem"
    class={cn(
        'flex w-full cursor-pointer items-center rounded-md px-4 py-2 hover:bg-zinc-200 dark:hover:bg-zinc-700',
        className,
    )}
    {...rest}
>
    {@render children?.()}
</button>
