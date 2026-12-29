<script lang="ts">
    import type { HTMLInputAttributes } from 'svelte/elements';
    import { cn } from '@/lib/utils';

    interface Props extends HTMLInputAttributes {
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
    <input
        {id}
        {placeholder}
        bind:value
        class="peer dark:focus:border-lividus-400 dark:focus:ring-lividus-400/20 w-full rounded-xl border border-zinc-300 bg-transparent px-3.5 py-2.5 text-base text-zinc-900 placeholder-transparent transition-colors focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20 focus:outline-hidden disabled:border-slate-200 disabled:text-slate-500 dark:border-zinc-500 dark:text-zinc-50 dark:disabled:border-slate-500 dark:disabled:text-slate-400"
        {...rest}
    />

    <label
        for={id}
        class="dark:peer-focus:text-lividus-400 pointer-events-none absolute -top-2.5 left-3 bg-zinc-50 px-1.5 text-xs font-medium text-zinc-600 transition-all peer-placeholder-shown:top-2.5 peer-placeholder-shown:left-3.5 peer-placeholder-shown:px-0 peer-placeholder-shown:text-base peer-placeholder-shown:font-normal peer-placeholder-shown:text-zinc-400 peer-focus:-top-2.5 peer-focus:left-3 peer-focus:px-1.5 peer-focus:text-xs peer-focus:font-medium peer-focus:text-emerald-600 peer-disabled:text-slate-500 dark:bg-zinc-800 dark:text-zinc-300 dark:peer-placeholder-shown:text-zinc-400 dark:peer-disabled:text-slate-400 dark:selection:text-zinc-50"
    >
        {placeholder}
    </label>
</div>
