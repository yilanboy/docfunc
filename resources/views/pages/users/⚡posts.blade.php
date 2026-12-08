<?php

declare(strict_types=1);

use App\Models\Post;
use App\Models\User;
use Laravel\Head\Facades\Head;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * @property-read array<int, non-empty-list<Post>> $groupPostsByYear
 */
new class extends Component
{
    public User $user;

    // This will be set from the url parameter
    #[Url(as: 'current-posts-year')]
    public string $currentPostsYear = '';

    /**
     * Get the post-list of the user. This list will be grouped by year.
     * The first year will be the latest year
     * format: [2021 => [Post, Post, ...], 2020 => [Post, Post, ...], ...]
     *
     * @return array<int, non-empty-list<Post>> $postsGroupByYear
     */
    #[Computed]
    public function groupPostsByYear(): array
    {
        $posts = Post::whereUserId($this->user->id)
            ->when(
                auth()->id() === $this->user->id,
                function ($query) {
                    return $query->withTrashed();
                },
                function ($query) {
                    return $query->where('is_private', false);
                },
            )
            ->with('category')
            ->latest()
            ->get();

        $postsGroupByYear = [];

        foreach ($posts as $post) {
            $year = $post->created_at->format('Y');

            if (! isset($postsGroupByYear[$year])) {
                // php array will convert the numeric string key to int
                $postsGroupByYear[$year] = [];
            }

            $postsGroupByYear[$year][] = $post;
        }

        return $postsGroupByYear;
    }

    public function mount(int $id): void
    {
        $this->user = User::findOrFail($id);

        if (! array_key_exists($this->currentPostsYear, $this->groupPostsByYear)) {
            $this->currentPostsYear = (string) array_key_first($this->groupPostsByYear);
        }
    }

    public function render()
    {
        Head::title($this->user->name.' 的發布文章');

        return $this->view();
    }
};
?>

<script>
    Alpine.data('usersPostsPart', () => ({
        currentYear: $wire.entangle('currentPostsYear').live,
        selectYear(year) {
            this.currentYear = String(year);
        },
        isYearActive(year) {
            return this.currentYear === String(year);
        },
    }));
</script>

<x-layouts.main>
    <div class="container mx-auto grow">
        <div class="flex flex-col items-center justify-start px-4 pb-12">
            <div class="w-full max-w-3xl" x-data="usersPostsPart">
                <x-users.profile-nav :user-id="$user->id" />

                @if (! empty($this->groupPostsByYear))
                    {{-- 會員文章 --}}
                    <section class="w-full rounded-2xl border border-zinc-200/80 bg-zinc-50/95 p-5 sm:p-6 dark:border-zinc-700/70 dark:bg-zinc-800/95">
                        <div class="flex items-center gap-2 overflow-x-auto pb-1" role="tablist" aria-label="文章年份">
                            @foreach ($this->groupPostsByYear as $year => $posts)
                                <button
                                    type="button"
                                    role="tab"
                                    x-bind:aria-selected="isYearActive('{{ $year }}')"
                                    x-on:click="selectYear('{{ $year }}')"
                                    x-bind:class="isYearActive('{{ $year }}')
                                        ? 'border-emerald-600 bg-emerald-600 text-white dark:border-lividus-600 dark:bg-lividus-600 dark:text-zinc-50'
                                        : 'border-zinc-200/90 bg-white/80 text-zinc-700 hover:border-emerald-300 hover:text-emerald-700 dark:border-zinc-700 dark:bg-zinc-900/50 dark:text-zinc-300 dark:hover:border-lividus-500 dark:hover:text-zinc-100'"
                                    class="inline-flex shrink-0 cursor-pointer items-center gap-2 rounded-lg border px-3.5 py-1.5 text-base font-medium transition-colors"
                                    wire:key="switch-to-{{ $year }}-posts"
                                >
                                    <span class="font-jetbrains-mono tabular-nums">{{ $year }}</span>
                                    <span
                                        class="font-jetbrains-mono rounded-full px-2 py-0.5 text-sm leading-none tabular-nums"
                                        x-bind:class="isYearActive('{{ $year }}')
                                            ? 'bg-white/20 text-white'
                                            : 'bg-zinc-200/80 text-zinc-600 dark:bg-zinc-700 dark:text-zinc-300'"
                                    >
                                        {{ count($posts) }}
                                    </span>
                                </button>
                            @endforeach
                        </div>

                        <div class="mt-4">
                            @foreach ($this->groupPostsByYear as $year => $posts)
                                <div
                                    data-year="{{ $year }}"
                                    x-cloak
                                    x-show="isYearActive('{{ $year }}')"
                                    x-transition:enter.duration.150ms
                                    wire:key="{{ $year . '-posts' }}"
                                >
                                    <livewire:users.group-posts-by-year
                                        :key="$year.'-posts'"
                                        :user-id="$user->id"
                                        :posts="$posts"
                                        :year="$year"
                                    />
                                </div>
                            @endforeach
                        </div>
                    </section>
                @else
                    <div class="flex items-center justify-center gap-2 rounded-2xl border border-zinc-200/80 bg-zinc-50/95 p-10 text-base text-zinc-500 dark:border-zinc-700/70 dark:bg-zinc-800/95 dark:text-zinc-400">
                        <x-icons.file-earmark-richtext class="size-5" />
                        <span>目前還沒有發佈任何文章喔！</span>
                    </div>
                @endif
            </div>
        </div>
    </div>
</x-layouts.main>
