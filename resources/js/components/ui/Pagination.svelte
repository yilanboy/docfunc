<script lang="ts">
    import { Link } from '@inertiajs/svelte';
    import { ChevronLeft, ChevronRight } from '@lucide/svelte';
    import { cn } from '@/lib/utils';
    import type { PaginationMeta } from '@/types';

    interface Props {
        meta: PaginationMeta;
    }

    let { meta }: Props = $props();

    function formatPageLabel(raw: string): string {
        if (
            raw.includes('Previous') ||
            raw.includes('&laquo;') ||
            raw.includes('上一頁')
        ) {
            return 'prev';
        }

        if (
            raw.includes('Next') ||
            raw.includes('&raquo;') ||
            raw.includes('下一頁')
        ) {
            return 'next';
        }

        return raw;
    }
</script>

{#if meta.last_page > 1}
    <nav
        class="flex items-center justify-center gap-1 pt-2"
        aria-label="Pagination Navigation"
    >
        {#each meta.links as link, index (index)}
            {#if link.url === null}
                <span
                    class="inline-flex h-9 min-w-9 items-center justify-center rounded-lg border border-zinc-200 bg-zinc-50/60 px-2.5 text-sm text-zinc-400 dark:border-zinc-700/60 dark:bg-zinc-800/60 dark:text-zinc-500"
                    aria-disabled="true"
                >
                    {#if formatPageLabel(link.label) === 'prev'}
                        <ChevronLeft class="size-4" aria-hidden="true" />
                    {:else if formatPageLabel(link.label) === 'next'}
                        <ChevronRight class="size-4" aria-hidden="true" />
                    {:else}
                        {formatPageLabel(link.label)}
                    {/if}
                </span>
            {:else}
                <Link
                    href={link.url}
                    prefetch
                    aria-current={link.active ? 'page' : undefined}
                    class={cn(
                        'inline-flex h-9 min-w-9 items-center justify-center rounded-lg border px-2.5 text-sm transition-colors',
                        link.active
                            ? 'dark:border-lividus-500 dark:bg-lividus-600 border-emerald-500 bg-emerald-600 font-medium text-white'
                            : 'border-zinc-300 bg-zinc-50 text-zinc-700 hover:bg-zinc-200 dark:border-zinc-700 dark:bg-zinc-800 dark:text-zinc-200 dark:hover:bg-zinc-700',
                    )}
                >
                    {#if formatPageLabel(link.label) === 'prev'}
                        <ChevronLeft class="size-4" aria-hidden="true" />
                    {:else if formatPageLabel(link.label) === 'next'}
                        <ChevronRight class="size-4" aria-hidden="true" />
                    {:else}
                        {formatPageLabel(link.label)}
                    {/if}
                </Link>
            {/if}
        {/each}
    </nav>
{/if}
