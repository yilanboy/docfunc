<script lang="ts">
    import type { Snippet } from 'svelte';
    import type { HTMLInputAttributes } from 'svelte/elements';
    import { cn } from '@/lib/utils';

    interface Props extends HTMLInputAttributes {
        checked?: boolean;
        id?: string;
        children?: Snippet;
    }

    let {
        checked = $bindable(false),
        id,
        class: className = '',
        children,
        ...rest
    }: Props = $props();
</script>

<label
    class={cn(
        'flex cursor-pointer items-center space-x-4 select-none',
        className,
    )}
    for={id}
>
    <div class="relative flex">
        <input
            {id}
            class="peer sr-only"
            type="checkbox"
            bind:checked
            {...rest}
        />

        <div
            class="h-8 w-14 rounded-full bg-zinc-500 transition-all duration-300 peer-checked:bg-cyan-400 peer-disabled:bg-zinc-200 dark:peer-disabled:bg-zinc-700"
        ></div>

        <div
            class="absolute top-1 left-1 h-6 w-6 rounded-full bg-white transition-all duration-300 peer-checked:left-7 peer-disabled:bg-zinc-100 dark:peer-disabled:bg-zinc-600"
        ></div>

        <span
            class="ml-4 peer-disabled:text-zinc-400 dark:text-zinc-50 dark:peer-disabled:text-zinc-600"
        >
            {@render children?.()}
        </span>
    </div>
</label>
