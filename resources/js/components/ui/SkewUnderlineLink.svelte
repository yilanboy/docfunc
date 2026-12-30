<script lang="ts">
    import { Link } from '@inertiajs/svelte';
    import { House } from '@lucide/svelte';
    import type { Snippet } from 'svelte';
    import CategoryIcon from '@/components/CategoryIcon.svelte';
    import { cn } from '@/lib/utils';

    interface Props {
        href: string;
        icon?: string | null;
        selected?: boolean;
        class?: string;
        children?: Snippet;
    }

    let {
        href,
        icon = null,
        selected = false,
        class: className = '',
        children,
    }: Props = $props();
</script>

<div class="group cursor-pointer">
    <Link
        {href}
        prefetch
        class={cn(
            'relative inline-block h-auto w-auto items-center justify-center rounded-sm px-1 text-lg text-zinc-900/80 outline-hidden transition-all duration-300 group-hover:-rotate-3 active:outline-hidden dark:text-zinc-50',
            className,
        )}
    >
        <span class="relative z-20 flex items-center justify-center">
            {#if icon}
                <CategoryIcon name={icon} class="size-5" />
            {:else}
                <House class="size-5" aria-hidden="true" />
            {/if}

            <span class="ml-2">{@render children?.()}</span>
        </span>

        <span
            class={cn(
                'dark:bg-lividus-600 absolute bottom-0 left-0 z-10 h-2 skew-x-12 bg-emerald-400',
                selected
                    ? 'w-full'
                    : 'w-0 transition-all duration-300 ease-out group-hover:w-full',
            )}
        ></span>
    </Link>
</div>
