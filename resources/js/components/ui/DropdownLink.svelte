<script lang="ts">
    import { Link } from '@inertiajs/svelte';
    import type { Snippet } from 'svelte';
    import { cn } from '@/lib/utils';

    interface Props {
        href: string;
        class?: string;
        onclick?: () => void;
        children?: Snippet;
    }

    let { href, class: className = '', onclick, children }: Props = $props();
</script>

<Link
    {href}
    role="menuitem"
    {onclick}
    class={cn(
        'flex cursor-pointer items-center rounded-md px-4 py-2 hover:bg-zinc-200 dark:hover:bg-zinc-700',
        className,
    )}
>
    {@render children?.()}
</Link>
