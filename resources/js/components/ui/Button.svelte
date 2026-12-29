<script lang="ts">
    import type { Snippet } from 'svelte';
    import type { HTMLButtonAttributes } from 'svelte/elements';
    import { cn } from '@/lib/utils';

    interface Props extends HTMLButtonAttributes {
        children?: Snippet;
    }

    let {
        type = 'submit',
        class: className = '',
        children,
        ...rest
    }: Props = $props();
</script>

<button
    {type}
    class={cn(
        'dark:bg-lividus-600 dark:ring-lividus-400 dark:hover:bg-lividus-500 dark:focus:border-lividus-700 dark:active:bg-lividus-600 inline-flex cursor-pointer items-center justify-center rounded-xl border border-transparent bg-emerald-600 px-4 py-2 tracking-widest text-zinc-50 uppercase ring-emerald-300 transition duration-150 ease-in-out hover:bg-emerald-700 focus:border-emerald-700 focus:ring-3 focus:outline-hidden active:bg-emerald-600 disabled:opacity-25',
        className,
    )}
    {...rest}
>
    {@render children?.()}
</button>
