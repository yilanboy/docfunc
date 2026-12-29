<script lang="ts">
    import type { Snippet } from 'svelte';
    import type { HTMLAttributes } from 'svelte/elements';
    import { cn } from '@/lib/utils';

    interface Props extends HTMLAttributes<HTMLDivElement> {
        variant?: 'danger' | 'success';
        children?: Snippet;
    }

    const variantClasses: Record<'danger' | 'success', string> = {
        danger: 'bg-red-300/20 text-red-500 before:bg-red-500 dark:text-red-400 dark:before:bg-red-400',
        success:
            'bg-emerald-300/20 text-emerald-500 before:bg-emerald-500 dark:text-emerald-400 dark:before:bg-emerald-400',
    };

    let {
        variant = 'success',
        class: className = '',
        children,
        ...rest
    }: Props = $props();
</script>

<div
    class={cn(
        'relative ml-4 rounded-md border-none px-4 py-2 before:absolute before:top-0 before:-left-4 before:h-full before:w-1.5 before:rounded-sm before:contain-none',
        variantClasses[variant],
        className,
    )}
    {...rest}
>
    {@render children?.()}
</div>
