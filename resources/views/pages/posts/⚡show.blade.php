<?php

declare(strict_types=1);

use App\Models\Post;
use App\Services\ContentService;
use Laravel\Head\Facades\Head;
use Livewire\Attributes\Computed;
use Livewire\Component;

new class extends Component
{
    /**
     * @var Post get the post from the url path
     *
     * Why not using implicit model binding?
     *
     * User can delete a post in a side menu, but there is a problem if you use implicit binding.
     * Although the page will redirect after deleting the post,
     * livewire will still try to hydrate the component before jumping.
     * At this time, post model 404 not found errors will occasionally occur.
     */
    public Post $post;

    public function mount(int $id): void
    {
        $this->post = Post::query()->with(['category', 'user', 'tags'])->withCount('comments')->findOrFail($id);

        // private post, only the author can see
        if ($this->post->is_private) {
            $this->authorize('update', $this->post)->asNotFound();
        }

        // redirect to url with slug if the url has no slug
        if ($this->post->slug && $this->post->slug !== request()->slug) {
            redirect()->to($this->post->link_with_slug);
        }
    }

    #[Computed]
    public function readTime(): int
    {
        return ContentService::getReadTime($this->post->body);
    }

    public function render()
    {
        Head::title($this->post->title)->description($this->post->excerpt);

        if (! empty($this->post->cover_image_url)) {
            Head::ogImage($this->post->cover_image_url);
        }

        return $this->view();
    }
};
?>

@assets
    {{-- highlight code block --}}
    @vite('resources/ts/shiki.ts')
    {{-- mermaid diagram --}}
    @vite('resources/ts/mermaid.ts')
    {{-- code block copy button --}}
    @vite('resources/ts/reader-helpers/code-block-helper.ts')
    @vite('resources/ts/reader-helpers/image-block-helper.ts')
    {{-- post read pregress bar --}}
    @vite('resources/ts/progress-bar.ts')
    {{-- scroll --}}
    @vite('resources/ts/scroll-to-top-btn.ts')
    @vite('resources/ts/scroll-to-anchor.ts')
    {{-- social media share button --}}
    @vite('resources/ts/sharer.ts')
    {{-- media embed --}}
    @vite('resources/ts/oembed/embed-youtube-oembed.ts')
    @vite('resources/ts/oembed/embed-twitter-oembed.ts')
    {{-- post content --}}
    @vite('resources/ts/post-outline.ts')
@endassets

<script>
    Alpine.data('postsShowPage', () => ({
        async init() {
            setupPostOutline(this.$refs.postOutline, this.$refs.postBody);
            await highlightAllInElement(this.$refs.postBody);
            await renderMermaidDiagrams(this.$refs.postBody);
            codeBlockHelper(this.$refs.postBody);
            imageBlockHelper(this.$refs.postBody);
            processYoutubeOembeds();
            processTwitterOembeds(this.$refs.postBody);
            setupProgressBar(this.$refs.postCard, this.$refs.progressBar);
            setupScrollToTopButton(this.$refs.scrollToTopBtn);
            setupSharer();
            scrollToAnchor();
        },
    }));
</script>

<x-layouts.main>
    <div class="relative grow" x-data="postsShowPage">
        <x-posts.progress-bar x-ref="progressBar" />

        <x-posts.scroll-to-top-button x-ref="scrollToTopBtn" />

        <div class="container mx-auto">
            <div class="flex items-stretch justify-center lg:space-x-4">
                <div class="hidden xl:block xl:w-1/5">
                    {{-- content menu --}}
                    <div class="sticky top-1/2 flex max-h-[calc(100vh-8rem)] -translate-y-1/2 flex-col overflow-y-auto pr-2" x-ref="postOutline"></div>
                </div>

                <div class="flex w-full max-w-3xl flex-col items-center justify-start px-4 pb-12 xl:px-0">
                    {{-- mobile menu --}}
                    @if (auth()->id() === $post->user_id)
                        <livewire:posts.mobile-menu :post-id="$post->id" />
                    @endif

                    <div
                        class="w-full overflow-hidden rounded-2xl border border-zinc-200/80 bg-zinc-50/95 dark:border-zinc-700/70 dark:bg-zinc-800/95"
                        x-ref="postCard"
                    >
                        <article>
                            {{-- post thumbnail --}}
                            @if (! empty($post->cover_image_url))
                                <div class="border-b border-zinc-200/80 dark:border-zinc-700/70" id="post-cover-image">
                                    <img class="w-full" src="{{ $post->cover_image_url }}" alt="{{ $post->title }}" />
                                </div>
                            @endif

                            <div class="p-5 sm:p-8 md:p-10">
                                <header class="border-b border-zinc-200/80 pb-6 dark:border-zinc-700/70">
                                    {{-- post title --}}
                                    <h1 class="text-2xl leading-snug font-bold tracking-tight text-zinc-900 sm:text-3xl md:text-4xl dark:text-zinc-50">
                                        {{ $post->title }}
                                    </h1>

                                    {{-- post information --}}
                                    <div class="mt-4 flex flex-wrap items-center gap-x-4 gap-y-2 text-sm text-zinc-500 dark:text-zinc-400">
                                        {{-- classification --}}
                                        <div class="inline-flex items-center gap-1.5">
                                            <span class="size-4 shrink-0">{!! $post->category->icon !!}</span>
                                            <span>{{ $post->category->name }}</span>
                                        </div>

                                        {{-- post created time --}}
                                        <div class="inline-flex items-center gap-1.5" title="發布時間">
                                            <x-icons.calendar-week-fill class="size-4 shrink-0" />
                                            <time
                                                class="font-jetbrains-mono tabular-nums"
                                                datetime="{{ $post->created_at->toDateString() }}"
                                            >{{ $post->created_at->toDateString() }}</time>
                                        </div>

                                        @if ($post->isRevised())
                                            {{-- post updated time --}}
                                            <div class="inline-flex items-center gap-1.5" title="最後更新時間">
                                                <x-icons.wrench class="size-4 shrink-0" />
                                                <time class="font-jetbrains-mono tabular-nums" datetime="{{ $post->updated_at->toDateString() }}"
                                                    >更新於 {{ $post->updated_at->toDateString() }}</time>
                                            </div>
                                        @endif

                                        <div class="inline-flex items-center gap-1.5" title="預計閱讀時間">
                                            <x-icons.book-half class="size-4 shrink-0" />
                                            <span><span class="font-jetbrains-mono tabular-nums">{{ $this->readTime }}</span> 分鐘閱讀</span>
                                        </div>

                                        {{-- comments count --}}
                                        <div class="inline-flex items-center gap-1.5" title="留言數">
                                            <x-icons.chat-square-text class="size-4 shrink-0" />
                                            <span class="font-jetbrains-mono tabular-nums">{{ $post->comments_count }}</span>
                                        </div>
                                    </div>

                                    {{-- post tags --}}
                                    @if ($post->tags->isNotEmpty())
                                        <div class="mt-4 flex items-center gap-2">
                                            <x-icons.tags class="size-4 shrink-0 text-emerald-600/80 dark:text-lividus-400" />

                                            <div class="-m-1 flex flex-wrap items-center">
                                                @foreach ($post->tags as $tag)
                                                    <x-tag :href="route('tags.show', ['id' => $tag->id])">{{ $tag->name }}</x-tag>
                                                @endforeach
                                            </div>
                                        </div>
                                    @endif
                                </header>

                                {{-- post body --}}
                                <div class="rich-text mt-6 sm:mt-8" x-ref="postBody">{!! $post->body !!}</div>
                            </div>
                        </article>
                    </div>

                    {{-- about author --}}
                    <section class="mt-6 w-full rounded-2xl border border-zinc-200/80 bg-zinc-50/95 p-5 sm:p-6 dark:border-zinc-700/70 dark:bg-zinc-800/95">
                        <div class="flex items-start gap-4 sm:items-center sm:gap-5">
                            <a class="shrink-0" href="{{ route('users.show', ['id' => $post->user->id]) }}" wire:navigate>
                                <img
                                    class="size-14 rounded-full object-cover ring-2 ring-emerald-500/20 transition-shadow hover:ring-emerald-500/50 sm:size-16 dark:ring-lividus-400/30 dark:hover:ring-lividus-400/60"
                                    src="{{ $post->user->gravatar_url }}"
                                    alt="{{ $post->user->name }}"
                                />
                            </a>

                            <div class="min-w-0 flex-1">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <a
                                        class="gradient-underline-grow inline-block truncate text-xl font-semibold text-zinc-900 dark:text-zinc-50"
                                        href="{{ route('users.show', ['id' => $post->user->id]) }}"
                                        wire:navigate
                                    >
                                        {{ $post->user->name }}
                                    </a>

                                    <a
                                        class="inline-flex shrink-0 items-center gap-1 text-sm font-medium text-emerald-700 transition-colors hover:text-emerald-600 dark:text-lividus-300 dark:hover:text-lividus-200"
                                        href="{{ route('users.show', ['id' => $post->user->id]) }}"
                                        wire:navigate
                                    >
                                        <span>作者主頁</span>
                                        <x-icons.arrow-right class="size-3.5" />
                                    </a>
                                </div>

                                @if (filled($post->user->introduction))
                                    <p class="mt-2 text-base leading-relaxed whitespace-pre-wrap text-zinc-600 dark:text-zinc-300">{{ $post->user->introduction }}</p>
                                @endif
                            </div>
                        </div>
                    </section>

                    <livewire:comments.board
                        :post-id="$post->id"
                        :post-user-id="$post->user_id"
                        :comment-counts="$post->comments_count"
                    />
                </div>

                <div class="hidden xl:block xl:w-1/5">
                    {{-- desktop side menu --}}
                    <livewire:posts.desktop-menu
                        :post-id="$post->id"
                        :post-title="$post->title"
                        :author-id="$post->user_id"
                    />
                </div>
            </div>
        </div>
    </div>
</x-layouts.main>
