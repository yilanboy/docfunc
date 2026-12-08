<?php

declare(strict_types=1);

use App\Models\Comment;
use App\Models\User;
use App\Traits\MarkdownConverter;
use Laravel\Head\Facades\Head;
use Livewire\Component;
use Livewire\WithPagination;

new class extends Component
{
    use MarkdownConverter;
    use WithPagination;

    public User $user;

    public function mount(int $id): void
    {
        $this->user = User::findOrFail($id);
    }

    public function render()
    {
        Head::title($this->user->name.' 的留言紀錄');

        // get the comments from this user (exclude comments on private posts unless viewer owns that post)
        $comments = Comment::whereUserId($this->user->id)
            ->select(['id', 'created_at', 'post_id', 'body'])
            ->whereHas('post', function ($query) {
                $query->whereNull('deleted_at')
                    ->where(function ($subQuery) {
                        $subQuery->where('is_private', false);

                        if (auth()->check()) {
                            $subQuery->orWhere('user_id', auth()->id());
                        }
                    });
            })
            ->with('post:id,title,slug')
            ->latest()
            ->paginate(10, ['*'], 'comments-page')
            ->withQueryString();

        // convert the body from Markdown to HTML
        $comments->getCollection()->transform(function ($comment) {
            $comment->body = $this->convertToHtml($comment->body);

            return $comment;
        });

        return $this->view([
            'comments' => $comments,
        ]);
    }
};
?>

@assets
    @vite('resources/ts/shiki.ts')
@endassets

<script>
    Alpine.data('usersCommentsPart', () => ({
        observers: [],
        async init() {
            await highlightAllInElement(this.$root);

            let userCommentsObserver = await highlightObserver(this.$root);
            this.observers.push(userCommentsObserver);
        },
        destroy() {
            this.observers.forEach((observer) => {
                observer.disconnect();
            });
        },
    }));
</script>

<x-layouts.main>
    <div class="container mx-auto grow">
        <div class="flex flex-col items-center justify-start px-4 pb-12">
            <div class="w-full max-w-3xl">
                <x-users.profile-nav :user-id="$user->id" active-route="users.comments" />

                {{-- 會員留言 --}}
                <div class="w-full space-y-4" x-data="usersCommentsPart" x-ref="userComments">
                    @forelse ($comments as $comment)
                        <div
                            class="group relative rounded-2xl border border-zinc-200/80 bg-zinc-50/95 p-5 transition-colors hover:border-emerald-300 dark:border-zinc-700/70 dark:bg-zinc-800/95 dark:hover:border-lividus-500/80"
                            wire:key="comment-{{ $comment->id }}"
                        >
                            <a
                                class="absolute inset-0 z-10 rounded-2xl bg-transparent"
                                href="{{ route('comments.show', ['id' => $comment->id]) }}"
                                aria-label="查看「{{ $comment->post->title }}」的留言"
                                wire:navigate
                            ></a>

                            <div class="flex items-center justify-between gap-3">
                                <div class="flex min-w-0 items-center gap-2">
                                    <x-icons.file-earmark-richtext class="size-4 shrink-0 text-emerald-600 dark:text-lividus-400" />
                                    <span class="truncate text-lg font-semibold text-zinc-900 transition-colors group-hover:text-emerald-700 dark:text-zinc-50 dark:group-hover:text-lividus-300">
                                        {{ $comment->post->title }}
                                    </span>
                                </div>

                                <time
                                    class="font-jetbrains-mono shrink-0 text-sm tabular-nums text-zinc-500 dark:text-zinc-400"
                                    datetime="{{ $comment->created_at->toDateString() }}"
                                    title="{{ $comment->created_at->format('Y/m/d H:i') }}"
                                >{{ $comment->created_at->diffForHumans() }}</time>
                            </div>

                            <div class="mt-3 max-h-56 overflow-hidden mask-b-from-65%">
                                <div class="rich-text">{!! $comment->body !!}</div>
                            </div>
                        </div>
                    @empty
                        <div class="flex items-center justify-center gap-2 rounded-2xl border border-zinc-200/80 bg-zinc-50/95 p-10 text-base text-zinc-500 dark:border-zinc-700/70 dark:bg-zinc-800/95 dark:text-zinc-400">
                            <x-icons.chat-square-text class="size-5" />
                            <span>找篇文章留言吧！</span>
                        </div>
                    @endforelse

                    {{ $comments->onEachSide(1)->links() }}
                </div>
            </div>
        </div>
    </div>
</x-layouts.main>
