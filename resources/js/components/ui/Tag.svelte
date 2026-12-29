<script lang="ts">
    import { Link } from '@inertiajs/svelte';
    import type { Snippet } from 'svelte';
    import { cn } from '@/lib/utils';

    interface Props {
        href: string;
        class?: string;
        children?: Snippet;
    }

    let { href, class: className = '', children }: Props = $props();
</script>

<Link
    {href}
    class={cn(
        'dark:bg-lividus-700 dark:hover:bg-lividus-600 m-1 inline-flex items-center rounded-md bg-emerald-100 px-2 py-1 text-xs font-medium text-emerald-700 hover:bg-emerald-200 dark:text-zinc-50',
        className,
    )}
>
    {@render children?.()}
</Link>
