<script lang="ts">
    import { Link } from '@inertiajs/svelte';
    import {
        ArrowRight,
        BookOpen,
        CalendarDays,
        Clock,
        FileText,
        Info,
        ListFilter,
        MessageCircle,
        MessageSquareText,
        Tags,
    } from '@lucide/svelte';
    import CategoryIcon from '@/components/CategoryIcon.svelte';
    import Card from '@/components/ui/Card.svelte';
    import Tag from '@/components/ui/Tag.svelte';
    import ProfileNav from '@/components/users/ProfileNav.svelte';
    import AppLayout from '@/layouts/AppLayout.svelte';
    import type { UserProfileStats, UserProfileUser } from '@/types';

    interface Props {
        profileUser: UserProfileUser;
        isOwner: boolean;
        stats: UserProfileStats;
    }

    let { profileUser, isOwner, stats }: Props = $props();

    let statsGridRef: HTMLDivElement | undefined = $state();

    function formatCompact(value: number): string {
        if (value >= 1000) {
            return `${(value / 1000).toFixed(1).replace(/\.0$/, '')}k`;
        }

        return String(value);
    }

    $effect(() => {
        const container = statsGridRef;

        if (!container) {
            return;
        }

        if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
            return;
        }

        const rafIds: number[] = [];

        container.querySelectorAll<HTMLElement>('.count-up').forEach((el) => {
            const target = Number(el.dataset.target ?? el.textContent);

            if (!Number.isFinite(target) || target <= 0) {
                return;
            }

            const duration = 800;
            const start = performance.now();

            const step = (now: number): void => {
                const progress = Math.min((now - start) / duration, 1);
                const eased = 1 - Math.pow(1 - progress, 3);

                el.textContent = formatCompact(Math.round(eased * target));

                if (progress < 1) {
                    rafIds.push(requestAnimationFrame(step));
                } else {
                    el.textContent = formatCompact(target);
                }
            };

            el.textContent = '0';
            rafIds.push(requestAnimationFrame(step));
        });

        return () => {
            for (const id of rafIds) {
                cancelAnimationFrame(id);
            }
        };
    });
</script>

<AppLayout>
    <div class="container mx-auto grow">
        <div class="flex flex-col items-center justify-start px-4 pb-12">
            <div class="w-full max-w-3xl">
                <ProfileNav userId={profileUser.id} activeSection="info" />

                <div
                    bind:this={statsGridRef}
                    class="grid w-full grid-cols-1 gap-4 text-zinc-900 md:grid-cols-12 dark:text-zinc-50"
                >
                    <!-- Row 1A: Author Card -->
                    <Card
                        as="section"
                        class="col-span-1 flex items-center p-5 sm:p-6 md:col-span-6"
                    >
                        <div class="flex items-center gap-4">
                            <img
                                class="dark:ring-lividus-400/30 size-16 shrink-0 rounded-full object-cover ring-2 ring-emerald-500/20"
                                src={profileUser.gravatar_url}
                                alt={profileUser.name}
                            />

                            <div class="min-w-0">
                                <h1
                                    class="truncate text-2xl font-semibold tracking-tight text-zinc-900 dark:text-zinc-50"
                                >
                                    {profileUser.name}
                                </h1>

                                <p
                                    class="mt-1 text-sm text-zinc-600 dark:text-zinc-400"
                                >
                                    加入於
                                    <span
                                        class="font-jetbrains-mono tabular-nums"
                                    >
                                        {profileUser.created_at_date}
                                    </span>
                                    {#if profileUser.created_at_human !== null}
                                        <span
                                            >（{profileUser.created_at_human}）</span
                                        >
                                    {/if}
                                </p>
                            </div>
                        </div>
                    </Card>

                    <!-- Row 1B: About Author -->
                    <Card
                        as="section"
                        class="col-span-1 p-5 sm:p-6 md:col-span-6"
                    >
                        <h2
                            class="flex items-center gap-2 text-base font-semibold text-zinc-900 dark:text-zinc-50"
                        >
                            <Info
                                class="dark:text-lividus-400 size-4 text-emerald-600"
                                aria-hidden="true"
                            />
                            <span>關於作者</span>
                        </h2>

                        <div class="mt-3">
                            {#if profileUser.introduction}
                                <p
                                    class="text-base leading-relaxed text-zinc-700 dark:text-zinc-300"
                                >
                                    {profileUser.introduction}
                                </p>
                            {:else}
                                <div
                                    class="flex flex-wrap items-center justify-between gap-2 text-sm text-zinc-600 dark:text-zinc-400"
                                >
                                    <span>
                                        這位作者很低調，目前還沒有留下個人簡介。
                                    </span>

                                    {#if isOwner}
                                        <Link
                                            class="dark:text-lividus-400 inline-flex items-center gap-1 font-medium text-emerald-600 hover:underline"
                                            href={`/settings/users/${profileUser.id}/edit`}
                                        >
                                            <span>前往補充</span>
                                            <ArrowRight
                                                class="size-3.5"
                                                aria-hidden="true"
                                            />
                                        </Link>
                                    {/if}
                                </div>
                            {/if}
                        </div>
                    </Card>

                    <!-- Row 2: Core Metrics Grid -->
                    <div
                        class="col-span-1 grid grid-cols-2 gap-4 sm:grid-cols-3 md:col-span-12"
                    >
                        <Card
                            class="flex flex-col justify-between gap-3 p-5 sm:p-6"
                        >
                            <div
                                class="flex items-center gap-2 text-sm font-medium text-zinc-600 dark:text-zinc-400"
                            >
                                <FileText
                                    class="dark:text-lividus-400 size-4 text-emerald-600"
                                    aria-hidden="true"
                                />
                                <span>文章總數</span>
                            </div>

                            <div class="flex items-baseline gap-1.5">
                                <span
                                    class="count-up font-jetbrains-mono text-3xl font-semibold tracking-tight text-zinc-900 tabular-nums sm:text-4xl dark:text-zinc-50"
                                    data-target={stats.public_posts_count}
                                >
                                    {formatCompact(stats.public_posts_count)}
                                </span>
                                <span
                                    class="dark:text-lividus-400 text-sm font-medium text-emerald-600"
                                >
                                    篇
                                </span>
                            </div>
                        </Card>

                        <Card
                            class="flex flex-col justify-between gap-3 p-5 sm:p-6"
                        >
                            <div
                                class="flex items-center gap-2 text-sm font-medium text-zinc-600 dark:text-zinc-400"
                            >
                                <CalendarDays
                                    class="dark:text-lividus-400 size-4 text-emerald-600"
                                    aria-hidden="true"
                                />
                                <span>今年創作</span>
                            </div>

                            <div class="flex items-baseline gap-1.5">
                                <span
                                    class="count-up font-jetbrains-mono text-3xl font-semibold tracking-tight text-zinc-900 tabular-nums sm:text-4xl dark:text-zinc-50"
                                    data-target={stats.posts_this_year_count}
                                >
                                    {formatCompact(stats.posts_this_year_count)}
                                </span>
                                <span
                                    class="dark:text-lividus-400 text-sm font-medium text-emerald-600"
                                >
                                    篇
                                </span>
                            </div>
                        </Card>

                        <Card
                            class="flex flex-col justify-between gap-3 p-5 sm:p-6"
                        >
                            <div
                                class="flex items-center gap-2 text-sm font-medium text-zinc-600 dark:text-zinc-400"
                            >
                                <MessageCircle
                                    class="dark:text-lividus-400 size-4 text-emerald-600"
                                    aria-hidden="true"
                                />
                                <span>獲得留言</span>
                            </div>

                            <div class="flex items-baseline gap-1.5">
                                <span
                                    class="count-up font-jetbrains-mono text-3xl font-semibold tracking-tight text-zinc-900 tabular-nums sm:text-4xl dark:text-zinc-50"
                                    data-target={stats.received_comments_count}
                                >
                                    {formatCompact(
                                        stats.received_comments_count,
                                    )}
                                </span>
                                <span
                                    class="dark:text-lividus-400 text-sm font-medium text-emerald-600"
                                >
                                    則
                                </span>
                            </div>
                        </Card>

                        <Card
                            class="flex flex-col justify-between gap-3 p-5 sm:p-6"
                        >
                            <div
                                class="flex items-center gap-2 text-sm font-medium text-zinc-600 dark:text-zinc-400"
                            >
                                <MessageSquareText
                                    class="dark:text-lividus-400 size-4 text-emerald-600"
                                    aria-hidden="true"
                                />
                                <span>參與討論</span>
                            </div>

                            <div class="flex items-baseline gap-1.5">
                                <span
                                    class="count-up font-jetbrains-mono text-3xl font-semibold tracking-tight text-zinc-900 tabular-nums sm:text-4xl dark:text-zinc-50"
                                    data-target={stats.sent_comments_count}
                                >
                                    {formatCompact(stats.sent_comments_count)}
                                </span>
                                <span
                                    class="dark:text-lividus-400 text-sm font-medium text-emerald-600"
                                >
                                    則
                                </span>
                            </div>
                        </Card>

                        <Card
                            class="flex flex-col justify-between gap-3 p-5 sm:p-6"
                        >
                            <div
                                class="flex items-center gap-2 text-sm font-medium text-zinc-600 dark:text-zinc-400"
                            >
                                <BookOpen
                                    class="dark:text-lividus-400 size-4 text-emerald-600"
                                    aria-hidden="true"
                                />
                                <span>累計字數</span>
                            </div>

                            <div class="flex items-baseline gap-1.5">
                                <span
                                    class="count-up font-jetbrains-mono text-3xl font-semibold tracking-tight text-zinc-900 tabular-nums sm:text-4xl dark:text-zinc-50"
                                    data-target={stats.total_words}
                                >
                                    {stats.formatted_words}
                                </span>
                                <span
                                    class="dark:text-lividus-400 text-sm font-medium text-emerald-600"
                                >
                                    字
                                </span>
                            </div>
                        </Card>

                        <Card
                            class="flex flex-col justify-between gap-3 p-5 sm:p-6"
                        >
                            <div
                                class="flex items-center gap-2 text-sm font-medium text-zinc-600 dark:text-zinc-400"
                            >
                                <Clock
                                    class="dark:text-lividus-400 size-4 text-emerald-600"
                                    aria-hidden="true"
                                />
                                <span>最近活躍</span>
                            </div>

                            <div
                                class="text-2xl font-semibold tracking-tight text-zinc-900 sm:text-3xl dark:text-zinc-50"
                            >
                                {stats.latest_activity_label}
                            </div>
                        </Card>
                    </div>

                    <!-- Row 3A: Category Distribution -->
                    <Card
                        as="section"
                        class="col-span-1 p-5 sm:p-6 md:col-span-7"
                    >
                        <h2
                            class="flex items-center gap-2 text-base font-semibold text-zinc-900 dark:text-zinc-50"
                        >
                            <ListFilter
                                class="dark:text-lividus-400 size-4 text-emerald-600"
                                aria-hidden="true"
                            />
                            <span>各類文章分布</span>
                        </h2>

                        <div class="mt-4 space-y-3.5">
                            {#each stats.categories as category (category.id)}
                                <div class="space-y-1.5">
                                    <div
                                        class="flex items-center justify-between text-sm"
                                    >
                                        <Link
                                            class="dark:hover:text-lividus-300 inline-flex items-center gap-2 text-zinc-700 transition-colors hover:text-emerald-700 dark:text-zinc-200"
                                            href={category.link_with_name}
                                        >
                                            <span
                                                class="w-4 shrink-0 text-zinc-500 dark:text-zinc-400"
                                            >
                                                <CategoryIcon
                                                    name={category.icon}
                                                    class="size-4"
                                                />
                                            </span>
                                            <span class="font-medium">
                                                {category.name}
                                            </span>
                                        </Link>

                                        <div
                                            class="font-jetbrains-mono flex items-center gap-2 text-sm text-zinc-600 tabular-nums dark:text-zinc-400"
                                        >
                                            <span
                                                class="font-semibold text-zinc-900 dark:text-zinc-100"
                                            >
                                                {category.posts_count}
                                            </span>
                                            <span>({category.percentage}%)</span
                                            >
                                        </div>
                                    </div>

                                    <div
                                        class="h-2 w-full overflow-hidden rounded-full bg-zinc-200/80 dark:bg-zinc-700/60"
                                    >
                                        {#if category.bar_width > 0}
                                            <div
                                                style={`width: ${category.bar_width}%`}
                                            >
                                                <div
                                                    class="animate-grow-width dark:bg-lividus-400 h-2 rounded-full bg-emerald-500"
                                                ></div>
                                            </div>
                                        {/if}
                                    </div>
                                </div>
                            {/each}
                        </div>
                    </Card>

                    <!-- Row 3B: Frequent Tags -->
                    <Card
                        as="section"
                        class="col-span-1 p-5 sm:p-6 md:col-span-5"
                    >
                        <h2
                            class="flex items-center gap-2 text-base font-semibold text-zinc-900 dark:text-zinc-50"
                        >
                            <Tags
                                class="dark:text-lividus-400 size-4 text-emerald-600"
                                aria-hidden="true"
                            />
                            <span>常用標籤</span>
                        </h2>

                        <div class="mt-4">
                            {#if stats.frequent_tags.length > 0}
                                <div class="-m-1 flex flex-wrap">
                                    {#each stats.frequent_tags as tag (tag.id)}
                                        <Tag href={`/tags/${tag.id}`}>
                                            {tag.name}
                                        </Tag>
                                    {/each}
                                </div>
                            {:else}
                                <div
                                    class="flex h-28 flex-col items-center justify-center gap-2 text-sm text-zinc-500 dark:text-zinc-400"
                                >
                                    <Tags class="size-5" aria-hidden="true" />
                                    <span>目前尚未標記任何標籤</span>
                                </div>
                            {/if}
                        </div>
                    </Card>
                </div>
            </div>
        </div>
    </div>
</AppLayout>
