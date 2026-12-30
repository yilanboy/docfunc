<script module lang="ts">
    import AppLayout from '@/layouts/AppLayout.svelte';
    import ProfileLayout from '@/layouts/ProfileLayout.svelte';

    export const layout = [AppLayout, ProfileLayout];
</script>

<script lang="ts">
    import { ChevronLeft, ChevronRight, FileText } from '@lucide/svelte';
    import { onMount } from 'svelte';
    import { cubicOut } from 'svelte/easing';
    import { prefersReducedMotion } from 'svelte/motion';
    import { fade } from 'svelte/transition';
    import Card from '@/components/ui/Card.svelte';
    import GroupPostsByYear from '@/components/users/GroupPostsByYear.svelte';
    import { cn } from '@/lib/utils';
    import type { UserPostsYearGroup } from '@/types';

    interface Props {
        profileUser: {
            id: number;
            name: string;
        };
        isOwner: boolean;
        postsByYear: UserPostsYearGroup[];
        activeYear: string;
    }

    let { profileUser, isOwner, postsByYear, activeYear }: Props = $props();

    let selectedYear = $derived(activeYear);
    let tablistEl = $state<HTMLDivElement | undefined>();

    const activeGroup = $derived(
        postsByYear.find((group) => group.year === selectedYear) ??
            postsByYear[0] ??
            null,
    );

    function scrollTabs(direction: -1 | 1): void {
        if (!tablistEl) {
            return;
        }

        if (direction < 0 && tablistEl.scrollLeft <= 1) {
            return;
        }

        if (
            direction > 0 &&
            tablistEl.scrollLeft >=
                tablistEl.scrollWidth - tablistEl.clientWidth - 1
        ) {
            return;
        }

        const step = Math.max(160, Math.round(tablistEl.clientWidth * 0.7));
        tablistEl.scrollBy({
            left: direction * step,
            behavior: prefersReducedMotion.current ? 'instant' : 'smooth',
        });
    }

    function scrollActiveTabIntoView(behavior: ScrollBehavior): void {
        const container = tablistEl;
        if (!container) {
            return;
        }

        const activeTab = container.querySelector<HTMLElement>(
            '[role="tab"][aria-selected="true"]',
        );
        if (!activeTab) {
            return;
        }

        const padding = 48;
        const containerRect = container.getBoundingClientRect();
        const tabRect = activeTab.getBoundingClientRect();

        if (tabRect.left < containerRect.left + padding) {
            container.scrollBy({
                left: tabRect.left - (containerRect.left + padding),
                behavior,
            });
        } else if (tabRect.right > containerRect.right - padding) {
            container.scrollBy({
                left: tabRect.right - (containerRect.right - padding),
                behavior,
            });
        }
    }

    function selectYear(year: string): void {
        selectedYear = year;

        if (typeof window !== 'undefined') {
            const url = new URL(window.location.href);
            url.searchParams.set('year', year);
            window.history.replaceState(
                window.history.state,
                '',
                url.toString(),
            );
        }

        requestAnimationFrame(() => {
            scrollActiveTabIntoView(
                prefersReducedMotion.current ? 'instant' : 'smooth',
            );
        });
    }

    onMount(() => {
        scrollActiveTabIntoView('instant');
    });
</script>

{#if postsByYear.length > 0 && activeGroup}
    <Card as="section" class="w-full p-5 sm:p-6">
        <div class="year-tabs-shell relative">
            <button
                type="button"
                tabindex="-1"
                aria-hidden="true"
                data-scroll-tabs="prev"
                onclick={() => scrollTabs(-1)}
                class="year-tabs-btn year-tabs-btn-left dark:hover:border-lividus-500 absolute top-1/2 left-0 z-10 size-8 -translate-y-1/2 items-center justify-center rounded-full border border-zinc-200/90 bg-white/95 text-zinc-600 shadow-sm backdrop-blur-xs hover:border-emerald-300 hover:text-emerald-700 dark:border-zinc-700 dark:bg-zinc-800/95 dark:text-zinc-300 dark:hover:text-zinc-100"
            >
                <ChevronLeft class="size-4" aria-hidden="true" />
            </button>

            <div
                bind:this={tablistEl}
                class="year-tabs-scroller flex items-center gap-2 overflow-x-auto py-1"
                role="tablist"
                aria-label="文章年份"
            >
                {#each postsByYear as group (group.year)}
                    <button
                        type="button"
                        role="tab"
                        aria-selected={group.year === activeGroup.year}
                        onclick={() => selectYear(group.year)}
                        class={cn(
                            'dark:focus-visible:outline-lividus-400 inline-flex shrink-0 cursor-pointer items-center gap-2 rounded-lg border px-3.5 py-1.5 text-base font-medium transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-500',
                            group.year === activeGroup.year
                                ? 'dark:border-lividus-600 dark:bg-lividus-600 border-emerald-600 bg-emerald-600 text-white dark:text-zinc-50'
                                : 'dark:hover:border-lividus-500 border-zinc-200/90 bg-white/80 text-zinc-700 hover:border-emerald-300 hover:text-emerald-700 dark:border-zinc-700 dark:bg-zinc-900/50 dark:text-zinc-300 dark:hover:text-zinc-100',
                        )}
                    >
                        <span class="font-jetbrains-mono tabular-nums">
                            {group.year}
                        </span>
                        <span
                            class={cn(
                                'font-jetbrains-mono rounded-full px-2 py-0.5 text-sm leading-none tabular-nums',
                                group.year === activeGroup.year
                                    ? 'bg-white/20 text-white'
                                    : 'bg-zinc-200/80 text-zinc-600 dark:bg-zinc-700 dark:text-zinc-300',
                            )}
                        >
                            {group.posts.length}
                        </span>
                    </button>
                {/each}
            </div>

            <button
                type="button"
                tabindex="-1"
                aria-hidden="true"
                data-scroll-tabs="next"
                onclick={() => scrollTabs(1)}
                class="year-tabs-btn year-tabs-btn-right dark:hover:border-lividus-500 absolute top-1/2 right-0 z-10 size-8 -translate-y-1/2 items-center justify-center rounded-full border border-zinc-200/90 bg-white/95 text-zinc-600 shadow-sm backdrop-blur-xs hover:border-emerald-300 hover:text-emerald-700 dark:border-zinc-700 dark:bg-zinc-800/95 dark:text-zinc-300 dark:hover:text-zinc-100"
            >
                <ChevronRight class="size-4" aria-hidden="true" />
            </button>
        </div>

        {#key activeGroup.year}
            <div
                class="mt-4"
                data-year={activeGroup.year}
                in:fade={{
                    duration: prefersReducedMotion.current ? 0 : 150,
                    easing: cubicOut,
                }}
            >
                <GroupPostsByYear posts={activeGroup.posts} {isOwner} />
            </div>
        {/key}
    </Card>
{:else}
    <Card
        class="flex items-center justify-center gap-2 p-10 text-base text-zinc-500 dark:text-zinc-400"
    >
        <FileText class="size-5" aria-hidden="true" />
        <span>目前還沒有發佈任何文章喔！</span>
    </Card>
{/if}
