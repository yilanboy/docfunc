<script lang="ts">
    import { FileText } from '@lucide/svelte';
    import Card from '@/components/ui/Card.svelte';
    import GroupPostsByYear from '@/components/users/GroupPostsByYear.svelte';
    import ProfileNav from '@/components/users/ProfileNav.svelte';
    import AppLayout from '@/layouts/AppLayout.svelte';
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

    let selectedYear = $state('');

    $effect(() => {
        selectedYear = activeYear;
    });

    const activeGroup = $derived(
        postsByYear.find((group) => group.year === selectedYear) ??
            postsByYear[0] ??
            null,
    );

    function selectYear(year: string): void {
        selectedYear = year;

        if (typeof window !== 'undefined') {
            const url = new URL(window.location.href);
            url.searchParams.set('year', year);
            window.history.replaceState({}, '', url.toString());
        }
    }
</script>

<AppLayout>
    <div class="container mx-auto grow">
        <div class="flex flex-col items-center justify-start px-4 pb-12">
            <div class="w-full max-w-3xl">
                <ProfileNav userId={profileUser.id} activeSection="posts" />

                {#if postsByYear.length > 0 && activeGroup}
                    <Card as="section" class="w-full p-5 sm:p-6">
                        <div
                            class="flex items-center gap-2 overflow-x-auto pb-1"
                            role="tablist"
                            aria-label="文章年份"
                        >
                            {#each postsByYear as group (group.year)}
                                <button
                                    type="button"
                                    role="tab"
                                    aria-selected={group.year ===
                                        activeGroup.year}
                                    onclick={() => selectYear(group.year)}
                                    class={`inline-flex shrink-0 cursor-pointer items-center gap-2 rounded-lg border px-3.5 py-1.5 text-base font-medium transition-colors ${
                                        group.year === activeGroup.year
                                            ? 'dark:border-lividus-600 dark:bg-lividus-600 border-emerald-600 bg-emerald-600 text-white dark:text-zinc-50'
                                            : 'dark:hover:border-lividus-500 border-zinc-200/90 bg-white/80 text-zinc-700 hover:border-emerald-300 hover:text-emerald-700 dark:border-zinc-700 dark:bg-zinc-900/50 dark:text-zinc-300 dark:hover:text-zinc-100'
                                    }`}
                                >
                                    <span
                                        class="font-jetbrains-mono tabular-nums"
                                    >
                                        {group.year}
                                    </span>
                                    <span
                                        class={`font-jetbrains-mono rounded-full px-2 py-0.5 text-sm leading-none tabular-nums ${
                                            group.year === activeGroup.year
                                                ? 'bg-white/20 text-white'
                                                : 'bg-zinc-200/80 text-zinc-600 dark:bg-zinc-700 dark:text-zinc-300'
                                        }`}
                                    >
                                        {group.posts.length}
                                    </span>
                                </button>
                            {/each}
                        </div>

                        <div class="mt-4" data-year={activeGroup.year}>
                            <GroupPostsByYear
                                posts={activeGroup.posts}
                                {isOwner}
                            />
                        </div>
                    </Card>
                {:else}
                    <Card
                        class="flex items-center justify-center gap-2 p-10 text-base text-zinc-500 dark:text-zinc-400"
                    >
                        <FileText class="size-5" aria-hidden="true" />
                        <span>目前還沒有發佈任何文章喔！</span>
                    </Card>
                {/if}
            </div>
        </div>
    </div>
</AppLayout>
