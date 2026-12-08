<?php

declare(strict_types=1);

use App\Models\Comment;
use App\Traits\MarkdownConverter;
use Illuminate\Support\Facades\Date;
use Illuminate\View\View;
use Laravel\Head\Facades\Head;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;

new class extends Component
{
    use MarkdownConverter;

    public Comment $comment;

    #[Locked]
    public int $childrenCount = 0;

    public function mount(int $id): void
    {
        $this->comment = Comment::query()
            ->with(['user', 'post'])
            ->withCount('children')
            ->findOr($id, fn () => abort(404));

        $this->childrenCount = $this->comment->children_count;
    }

    #[On('update-comment-in-comments-show-page')]
    public function updateComment(int $id, string $body, string $updatedAt): void
    {
        if ($id !== $this->comment->id) {
            return;
        }

        $this->comment->body = $body;
        $this->comment->updated_at = Date::parse($updatedAt)->timezone(config('app.timezone'));
    }

    public function destroyComment(int $id): void
    {
        $comment = Comment::find(id: $id, columns: ['id', 'user_id', 'post_id']);

        // Check a comment is not deleted
        if ($comment === null) {
            $this->dispatch(event: 'toast', status: 'danger', message: '該留言已被刪除！');

            $this->redirect(url: route('root'), navigate: true);

            return;
        }

        $this->authorize('destroy', $comment);

        $comment->delete();

        $this->dispatch(event: 'toast', status: 'success', message: '成功刪除留言！');

        $this->redirect(url: route('root'), navigate: true);
    }

    /**
     * @return array{
     *     id: int,
     *     user_id: int|null,
     *     body: string,
     *     created_at: string,
     *     updated_at: string,
     *     user_name: string|null,
     *     user_gravatar_url: string|null,
     * }
     */
    private function commentCardData(): array
    {
        return [
            'id'                => $this->comment->id,
            'user_id'           => $this->comment->user_id,
            'body'              => $this->comment->body,
            'created_at'        => $this->comment->created_at->toISOString(),
            'updated_at'        => $this->comment->updated_at->toISOString(),
            'user_name'         => $this->comment->user?->name,
            'user_gravatar_url' => $this->comment->user?->gravatar_url,
        ];
    }

    public function render(): View
    {
        $authorName = $this->comment->user?->name ?? '訪客';

        Head::title($authorName.'的留言');

        return $this->view();
    }
};
?>

@assets
    @vite('resources/ts/shiki.ts')
@endassets

<script>
    Alpine.data('commentsShowPage', () => ({
        observers: [],
        async init() {
            await highlightAllInElement(this.$root);

            let highlightCommentObserver = await highlightObserver(this.$root);
            this.observers.push(highlightCommentObserver);
        },
        destroy() {
            this.observers.forEach((observer) => {
                observer.disconnect();
            });
        },
    }));
</script>

<x-layouts.main>
    <div class="container mx-auto grow" x-data="commentsShowPage">
        <div class="flex items-stretch justify-center px-4 pb-12">
            <div class="flex w-full max-w-3xl flex-col items-center justify-start">
                <div class="mb-2 flex w-full items-center justify-end text-base text-zinc-600 md:justify-between dark:text-zinc-400">
                    <span class="hidden truncate pr-4 md:inline">「{{ $comment->post->title }}」的留言</span>

                    <a
                        class="inline-flex shrink-0 items-center gap-1.5 transition-colors hover:text-emerald-600 dark:hover:text-lividus-400"
                        href="{{ route('posts.show', ['id' => $comment->post->id, 'slug' => $comment->post->slug]) }}"
                        wire:navigate
                    >
                        <x-icons.file-earmark-richtext class="size-4" />
                        <span>返回文章</span>
                    </a>
                </div>

                <x-comments.card
                    class="w-full"
                    :comment="$this->commentCardData()"
                    :post-user-id="$comment->post->user_id"
                    list-name="comments-show-page"
                    :rendered-body="$this->convertToHtml($comment->body)"
                    :replyable="$comment->parent_id === null"
                />

                @if ($comment->parent_id === null)
                    <div class="w-full">
                        <livewire:comments.children-list
                            :parent-id="$comment->id"
                            :post-user-id="$comment->post->user_id"
                            :children-count="$childrenCount"
                            :key="$comment->id.'-comment-children'"
                        />
                    </div>
                @endif
            </div>

            @if ($comment->parent_id === null)
                <livewire:comments.create-modal :post-id="$comment->post->id" />
            @endif

            @auth
                <livewire:comments.edit-modal />
            @endauth
        </div>
    </div>
</x-layouts.main>
