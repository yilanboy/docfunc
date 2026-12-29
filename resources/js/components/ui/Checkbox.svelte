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

<div class={cn('flex gap-3', className)}>
    <div class="flex shrink-0 items-center">
        <div class="group grid size-5 grid-cols-1">
            <input
                {id}
                type="checkbox"
                bind:checked
                class="dark:checked:border-lividus-600 dark:checked:bg-lividus-600 dark:indeterminate:border-lividus-600 dark:indeterminate:bg-lividus-600 dark:focus-visible:outline-lividus-600 col-start-1 row-start-1 appearance-none rounded-sm border border-zinc-300 bg-white checked:border-emerald-600 checked:bg-emerald-600 indeterminate:border-emerald-600 indeterminate:bg-emerald-600 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-600 disabled:border-zinc-300 disabled:bg-zinc-100 disabled:checked:bg-zinc-100 forced-colors:appearance-auto"
                {...rest}
            />
            <svg
                class="pointer-events-none col-start-1 row-start-1 size-3.5 self-center justify-self-center stroke-white group-has-disabled:stroke-zinc-950/25"
                viewBox="0 0 14 14"
                fill="none"
            >
                <path
                    class="opacity-0 group-has-checked:opacity-100"
                    d="M3 8L6 11L11 3.5"
                    stroke-width="2"
                    stroke-linecap="round"
                    stroke-linejoin="round"
                />
                <path
                    class="opacity-0 group-has-indeterminate:opacity-100"
                    d="M3 7H11"
                    stroke-width="2"
                    stroke-linecap="round"
                    stroke-linejoin="round"
                />
            </svg>
        </div>
    </div>
    <div class="text-base">
        <label class="font-medium text-zinc-900 dark:text-zinc-50" for={id}>
            {@render children?.()}
        </label>
    </div>
</div>
