<?php

declare(strict_types=1);

use App\Models\User;
use App\Services\UserProfileStatsService;
use Laravel\Head\Facades\Head;
use Livewire\Component;

new class extends Component
{
    public User $user;

    public function mount(int $id): void
    {
        $this->user = User::findOrFail($id);
    }

    public function render(UserProfileStatsService $statsService)
    {
        Head::title($this->user->name.' 的個人資訊');

        $isOwner = auth()->id() === $this->user->id;
        $stats = $statsService->getStats($this->user);

        $totalWords = $stats['total_words'];
        $formattedWords = $totalWords >= 1000
            ? rtrim(rtrim(number_format($totalWords / 1000, 1), '0'), '.').'k'
            : (string) $totalWords;

        $latestPostAt = $stats['latest_post_at'];
        $latestActivityLabel = $latestPostAt !== null ? $latestPostAt->diffForHumans() : '尚無紀錄';

        return $this->view([
            'isOwner'             => $isOwner,
            'stats'               => $stats,
            'formattedWords'      => $formattedWords,
            'latestActivityLabel' => $latestActivityLabel,
        ]);
    }
};
?>

<script>
    Alpine.data('usersInfoCardsPart', () => ({
        formatValue(value, mode) {
            if (mode === 'compact' && value >= 1000) {
                return (value / 1000).toFixed(1).replace(/\.0$/, '') + 'k';
            }

            return String(value);
        },
        init() {
            if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
                return;
            }

            this.$root.querySelectorAll('.count-up').forEach((el) => {
                const target = Number(el.dataset.target ?? el.textContent);
                const mode = el.dataset.format || 'compact';

                if (!Number.isFinite(target) || target <= 0) {
                    return;
                }

                const duration = 800;
                const start = performance.now();

                const step = (now) => {
                    const progress = Math.min((now - start) / duration, 1);
                    const eased = 1 - Math.pow(1 - progress, 3);

                    el.textContent = this.formatValue(Math.round(eased * target), mode);

                    if (progress < 1) {
                        requestAnimationFrame(step);
                    } else {
                        el.textContent = this.formatValue(target, mode);
                    }
                };

                el.textContent = '0';
                requestAnimationFrame(step);
            });
        },
    }));
</script>

@php
    $cardClass = 'rounded-2xl border border-zinc-200/80 bg-zinc-50/95 p-5 sm:p-6 dark:border-zinc-700/70 dark:bg-zinc-800/95';
@endphp

<x-layouts.main>
    <div class="container mx-auto grow">
        <div class="flex flex-col items-center justify-start px-4 pb-12">
            <div class="w-full max-w-3xl">
                <x-users.profile-nav :user-id="$user->id" active-route="users.show" />

                <div
                    class="grid w-full grid-cols-1 gap-4 text-zinc-900 md:grid-cols-12 dark:text-zinc-50"
                    x-data="usersInfoCardsPart"
                >
                    {{-- Row 1A: 作者名片 --}}
                    <section class="{{ $cardClass }} col-span-1 flex items-center md:col-span-6">
                        <div class="flex items-center gap-4">
                            <img
                                class="dark:ring-lividus-400/30 size-16 shrink-0 rounded-full object-cover ring-2 ring-emerald-500/20"
                                src="{{ $user->gravatar_url }}"
                                alt="{{ $user->name }}"
                            />

                            <div class="min-w-0">
                                <h1 class="truncate text-2xl font-semibold tracking-tight text-zinc-900 dark:text-zinc-50">
                                    {{ $user->name }}
                                </h1>

                                <p class="mt-1 text-sm text-zinc-600 dark:text-zinc-400">
                                    加入於
                                    <span class="font-jetbrains-mono tabular-nums">{{ $user->created_at?->format('Y/m/d') }}</span>
                                    @if ($user->created_at !== null)
                                        <span>（{{ $user->created_at->diffForHumans() }}）</span>
                                    @endif
                                </p>
                            </div>
                        </div>
                    </section>

                    {{-- Row 1B: 個人簡介 --}}
                    <section class="{{ $cardClass }} col-span-1 md:col-span-6">
                        <h2 class="flex items-center gap-2 text-base font-semibold text-zinc-900 dark:text-zinc-50">
                            <x-icons.info-circle class="dark:text-lividus-400 size-4 text-emerald-600" />
                            <span>關於作者</span>
                        </h2>

                        <div class="mt-3">
                            @if ($user->introduction)
                                <p class="text-base leading-relaxed whitespace-pre-wrap text-zinc-700 dark:text-zinc-300">
                                    {{ $user->introduction }}
                                </p>
                            @else
                                <div class="flex flex-wrap items-center justify-between gap-2 text-sm text-zinc-600 dark:text-zinc-400">
                                    <span>這位作者很低調，目前還沒有留下個人簡介。</span>

                                    @if ($isOwner)
                                        <a
                                            class="dark:text-lividus-400 inline-flex items-center gap-1 font-medium text-emerald-600 hover:underline"
                                            href="{{ route('settings.users.edit', ['id' => $user->id]) }}"
                                            wire:navigate
                                        >
                                            <span>前往補充</span>
                                            <x-icons.arrow-right class="size-3.5" />
                                        </a>
                                    @endif
                                </div>
                            @endif
                        </div>
                    </section>

                    {{-- Row 2: 6 張核心數據卡（2×3 整齊網格） --}}
                    <div class="col-span-1 grid grid-cols-2 gap-4 sm:grid-cols-3 md:col-span-12">
                        {{-- 1. 文章總數 --}}
                        <div class="{{ $cardClass }} flex flex-col justify-between gap-3">
                            <div class="flex items-center gap-2 text-sm font-medium text-zinc-600 dark:text-zinc-400">
                                <x-icons.file-earmark-richtext class="dark:text-lividus-400 size-4 text-emerald-600" />
                                <span>文章總數</span>
                            </div>

                            <div class="flex items-baseline gap-1.5">
                                <span
                                    class="count-up font-jetbrains-mono text-3xl font-semibold tracking-tight text-zinc-900 tabular-nums sm:text-4xl dark:text-zinc-50"
                                    data-target="{{ $stats['public_posts_count'] }}"
                                    data-format="compact"
                                >{{ $stats['public_posts_count'] >= 1000 ? rtrim(rtrim(number_format($stats['public_posts_count'] / 1000, 1), '0'), '.').'k' : $stats['public_posts_count'] }}</span>
                                <span class="dark:text-lividus-400 text-sm font-medium text-emerald-600">篇</span>
                            </div>
                        </div>

                        {{-- 2. 今年創作 --}}
                        <div class="{{ $cardClass }} flex flex-col justify-between gap-3">
                            <div class="flex items-center gap-2 text-sm font-medium text-zinc-600 dark:text-zinc-400">
                                <x-icons.calendar-week-fill class="dark:text-lividus-400 size-4 text-emerald-600" />
                                <span>今年創作</span>
                            </div>

                            <div class="flex items-baseline gap-1.5">
                                <span
                                    class="count-up font-jetbrains-mono text-3xl font-semibold tracking-tight text-zinc-900 tabular-nums sm:text-4xl dark:text-zinc-50"
                                    data-target="{{ $stats['posts_this_year_count'] }}"
                                    data-format="compact"
                                >{{ $stats['posts_this_year_count'] }}</span>
                                <span class="dark:text-lividus-400 text-sm font-medium text-emerald-600">篇</span>
                            </div>
                        </div>

                        {{-- 3. 獲得留言 --}}
                        <div class="{{ $cardClass }} flex flex-col justify-between gap-3">
                            <div class="flex items-center gap-2 text-sm font-medium text-zinc-600 dark:text-zinc-400">
                                <x-icons.chat-dots class="dark:text-lividus-400 size-4 text-emerald-600" />
                                <span>獲得留言</span>
                            </div>

                            <div class="flex items-baseline gap-1.5">
                                <span
                                    class="count-up font-jetbrains-mono text-3xl font-semibold tracking-tight text-zinc-900 tabular-nums sm:text-4xl dark:text-zinc-50"
                                    data-target="{{ $stats['received_comments_count'] }}"
                                    data-format="compact"
                                >{{ $stats['received_comments_count'] >= 1000 ? rtrim(rtrim(number_format($stats['received_comments_count'] / 1000, 1), '0'), '.').'k' : $stats['received_comments_count'] }}</span>
                                <span class="dark:text-lividus-400 text-sm font-medium text-emerald-600">則</span>
                            </div>
                        </div>

                        {{-- 4. 參與討論 --}}
                        <div class="{{ $cardClass }} flex flex-col justify-between gap-3">
                            <div class="flex items-center gap-2 text-sm font-medium text-zinc-600 dark:text-zinc-400">
                                <x-icons.chat-square-text class="dark:text-lividus-400 size-4 text-emerald-600" />
                                <span>參與討論</span>
                            </div>

                            <div class="flex items-baseline gap-1.5">
                                <span
                                    class="count-up font-jetbrains-mono text-3xl font-semibold tracking-tight text-zinc-900 tabular-nums sm:text-4xl dark:text-zinc-50"
                                    data-target="{{ $stats['sent_comments_count'] }}"
                                    data-format="compact"
                                >{{ $stats['sent_comments_count'] >= 1000 ? rtrim(rtrim(number_format($stats['sent_comments_count'] / 1000, 1), '0'), '.').'k' : $stats['sent_comments_count'] }}</span>
                                <span class="dark:text-lividus-400 text-sm font-medium text-emerald-600">則</span>
                            </div>
                        </div>

                        {{-- 5. 累計創作字數 --}}
                        <div class="{{ $cardClass }} flex flex-col justify-between gap-3">
                            <div class="flex items-center gap-2 text-sm font-medium text-zinc-600 dark:text-zinc-400">
                                <x-icons.book-half class="dark:text-lividus-400 size-4 text-emerald-600" />
                                <span>累計字數</span>
                            </div>

                            <div class="flex items-baseline gap-1.5">
                                <span
                                    class="count-up font-jetbrains-mono text-3xl font-semibold tracking-tight text-zinc-900 tabular-nums sm:text-4xl dark:text-zinc-50"
                                    data-target="{{ $stats['total_words'] }}"
                                    data-format="compact"
                                >{{ $formattedWords }}</span>
                                <span class="dark:text-lividus-400 text-sm font-medium text-emerald-600">字</span>
                            </div>
                        </div>

                        {{-- 6. 最近活躍 --}}
                        <div class="{{ $cardClass }} flex flex-col justify-between gap-3">
                            <div class="flex items-center gap-2 text-sm font-medium text-zinc-600 dark:text-zinc-400">
                                <x-icons.clock class="dark:text-lividus-400 size-4 text-emerald-600" />
                                <span>最近活躍</span>
                            </div>

                            <div class="text-2xl font-semibold tracking-tight text-zinc-900 sm:text-3xl dark:text-zinc-50">
                                {{ $latestActivityLabel }}
                            </div>
                        </div>
                    </div>

                    {{-- Row 3A: 各類文章分布 --}}
                    <section class="{{ $cardClass }} col-span-1 md:col-span-7">
                        <h2 class="flex items-center gap-2 text-base font-semibold text-zinc-900 dark:text-zinc-50">
                            <x-icons.filter-left class="dark:text-lividus-400 size-4 text-emerald-600" />
                            <span>各類文章分布</span>
                        </h2>

                        <div class="mt-4 space-y-3.5">
                            @foreach ($stats['categories'] as $category)
                                @php
                                    $categoryPostsCount = (int) $category->posts_count;
                                    $percentage = $stats['public_posts_count'] > 0
                                        ? (int) round(($categoryPostsCount / $stats['public_posts_count']) * 100)
                                        : 0;
                                    $barWidth = $categoryPostsCount > 0 && $stats['public_posts_count'] > 0
                                        ? max(3, (int) round(($categoryPostsCount / $stats['public_posts_count']) * 100))
                                        : 0;
                                @endphp

                                <div class="space-y-1.5" wire:key="category-stat-{{ $category->id }}">
                                    <div class="flex items-center justify-between text-sm">
                                        <a
                                            class="dark:hover:text-lividus-300 inline-flex items-center gap-2 text-zinc-700 transition-colors hover:text-emerald-700 dark:text-zinc-200"
                                            href="{{ $category->link_with_name }}"
                                            wire:navigate
                                        >
                                            <span class="w-4 shrink-0 text-zinc-500 dark:text-zinc-400">{!! $category->icon !!}</span>
                                            <span class="font-medium">{{ $category->name }}</span>
                                        </a>

                                        <div class="font-jetbrains-mono flex items-center gap-2 text-sm text-zinc-600 tabular-nums dark:text-zinc-400">
                                            <span class="font-semibold text-zinc-900 dark:text-zinc-100">{{ $categoryPostsCount }}</span>
                                            <span>({{ $percentage }}%)</span>
                                        </div>
                                    </div>

                                    <div class="h-2 w-full overflow-hidden rounded-full bg-zinc-200/80 dark:bg-zinc-700/60">
                                        @if ($barWidth > 0)
                                            <div style="width: {{ $barWidth }}%">
                                                <div class="animate-grow-width dark:bg-lividus-400 h-2 rounded-full bg-emerald-500"></div>
                                            </div>
                                        @endif
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </section>

                    {{-- Row 3B: 常用標籤 --}}
                    <section class="{{ $cardClass }} col-span-1 md:col-span-5">
                        <h2 class="flex items-center gap-2 text-base font-semibold text-zinc-900 dark:text-zinc-50">
                            <x-icons.tags class="dark:text-lividus-400 size-4 text-emerald-600" />
                            <span>常用標籤</span>
                        </h2>

                        <div class="mt-4">
                            @if ($stats['frequent_tags']->isNotEmpty())
                                <div class="-m-1 flex flex-wrap">
                                    @foreach ($stats['frequent_tags'] as $tag)
                                        <x-tag
                                            :href="route('tags.show', ['id' => $tag->id])"
                                            wire:key="user-tag-{{ $tag->id }}"
                                        >
                                            {{ $tag->name }}
                                        </x-tag>
                                    @endforeach
                                </div>
                            @else
                                <div class="flex h-28 flex-col items-center justify-center gap-2 text-sm text-zinc-500 dark:text-zinc-400">
                                    <x-icons.tags class="size-5" />
                                    <span>目前尚未標記任何標籤</span>
                                </div>
                            @endif
                        </div>
                    </section>
                </div>
            </div>
        </div>
    </div>
</x-layouts.main>
