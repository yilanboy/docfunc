<script lang="ts">
    import type { HTMLTextareaAttributes } from 'svelte/elements';
    import { cn } from '@/lib/utils';

    interface Props extends HTMLTextareaAttributes {
        value?: string;
        id: string;
        placeholder: string;
    }

    let {
        value = $bindable(''),
        id,
        placeholder,
        class: className = '',
        ...rest
    }: Props = $props();
</script>

<div class={cn('relative', className)}>
    <textarea
        {id}
        {placeholder}
        bind:value
        class="peer dark:focus:border-lividus-500 w-full rounded-lg border-1 border-zinc-300 bg-transparent p-4 text-zinc-900 placeholder-transparent transition duration-150 ease-in focus:border-emerald-500 focus:outline-hidden dark:border-zinc-400 dark:text-zinc-50"
        {...rest}
    ></textarea>

    <label
        for={id}
        class="dark:peer-focus:text-lividus-500 pointer-events-none absolute -top-3 left-4 bg-zinc-50 px-3 text-base text-zinc-600 transition-all peer-placeholder-shown:top-4 peer-placeholder-shown:left-7 peer-placeholder-shown:px-0 peer-placeholder-shown:text-lg peer-placeholder-shown:text-zinc-400 peer-focus:-top-3 peer-focus:left-4 peer-focus:px-3 peer-focus:text-base peer-focus:text-emerald-600 dark:bg-zinc-800 dark:text-zinc-50 dark:peer-placeholder-shown:text-zinc-400 dark:selection:text-zinc-50"
    >
        {placeholder}
    </label>
</div>
