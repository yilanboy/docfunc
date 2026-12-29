<script lang="ts">
    import type { HTMLInputAttributes } from 'svelte/elements';
    import { cn } from '@/lib/utils';

    interface Props extends HTMLInputAttributes {
        value?: string | number | null;
    }

    let {
        value = $bindable(''),
        id,
        class: className = '',
        ...rest
    }: Props = $props();
</script>

<input
    {id}
    bind:value
    aria-label={rest['aria-label'] ?? id}
    class={cn(
        'dark:focus:outline-lividus-500 block h-12 w-full rounded-md bg-white px-4 py-2 text-lg text-zinc-900 outline-1 -outline-offset-1 outline-zinc-300 placeholder:text-zinc-400 focus:outline-2 focus:-outline-offset-2 focus:outline-emerald-500 dark:bg-zinc-700 dark:text-zinc-50 dark:outline-zinc-600',
        className,
    )}
    {...rest}
/>
