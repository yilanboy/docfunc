<?php

declare(strict_types=1);

use App\Enums\CommentOrderOptions;
use App\Models\Comment;
use App\Traits\MarkdownConverter;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;

new class extends Component
{
    use MarkdownConverter;

    private const int PER_PAGE = 10;

    #[Locked]
    public int $postId;

    #[Locked]
    public int $postUserId;

    #[Locked]
    public CommentOrderOptions $order = CommentOrderOptions::LATEST;

    /**
     * The array of the comment list, the format is below:
     *
     * @var array<int, array{
     *     'id': int,
     *     'user_id': int|null,
     *     'body': string,
     *     'created_at': string,
     *     'updated_at': string,
     *     'children_count': int,
     *     'user_name': string|null,
     *     'user_gravatar_url': string|null,
     * }>
     */
    #[Locked]
    public array $comments = [];

    #[Locked]
    public bool $hasMore = true;

    public function mount(): void
    {
        $this->loadMoreComments();
    }

    /**
     * @return array<int, array{
     *     'id': int,
     *     'user_id': int|null,
     *     'body': string,
     *     'created_at': string,
     *     'updated_at': string,
     *     'children_count': int,
     *     'user_name': string|null,
     *     'user_gravatar_url': string|null,
     * }>
     */
    private function fetchNextPage(): array
    {
        $query = Comment::query()
            ->select([
                'comments.id', 'comments.user_id', 'comments.body', 'comments.created_at', 'comments.updated_at',
                'users.name as user_name', 'users.email as user_email',
            ])
            // withCount must follow select() so children_count is appended rather than overwritten.
            ->withCount('children')
            ->leftJoin('users', 'comments.user_id', '=', 'users.id')
            ->whereNotIn('comments.id', array_keys($this->comments))
            ->where('comments.post_id', $this->postId)
            ->whereNull('comments.parent_id')
            // Fetch one extra row to determine whether another page exists.
            ->limit(self::PER_PAGE + 1);

        match ($this->order) {
            CommentOrderOptions::LATEST => $query->latest('comments.id'),
            CommentOrderOptions::OLDEST => $query->oldest('comments.id'),
            CommentOrderOptions::POPULAR => $query->orderByDesc('children_count')->latest('comments.id'),
        };

        return $query->get()
            ->mapWithKeys(fn (Comment $comment): array => [
                $comment->id => [
                    'id'                => $comment->id,
                    'user_id'           => $comment->user_id,
                    'body'              => $comment->body,
                    'created_at'        => $comment->created_at->toISOString(),
                    'updated_at'        => $comment->updated_at->toISOString(),
                    'children_count'    => $comment->children_count,
                    'user_name'         => $comment->user_name,
                    'user_gravatar_url' => $comment->user_email !== null ? get_gravatar($comment->user_email) : null,
                ],
            ])
            ->all();
    }

    public function loadMoreComments(): void
    {
        $comments = $this->fetchNextPage();

        if (count($comments) <= self::PER_PAGE) {
            $this->hasMore = false;
        }

        $this->comments += array_slice($comments, 0, self::PER_PAGE, true);
    }

    #[On('create-comment-in-root-list')]
    public function createComment(array $comment): void
    {
        $this->comments = [$comment['id'] => $comment] + $this->comments;
    }

    #[On('update-comment-in-root-list')]
    public function updateComment(int $id, string $body, string $updatedAt): void
    {
        if (! isset($this->comments[$id])) {
            return;
        }

        $this->comments[$id]['body'] = $body;
        $this->comments[$id]['updated_at'] = $updatedAt;
    }

    public function destroyComment(int $id): void
    {
        $comment = Comment::find(id: $id, columns: ['id', 'user_id', 'post_id']);

        // Check the comment is not deleted
        if ($comment === null) {
            $this->dispatch(event: 'toast', status: 'danger', message: '該留言已被刪除！');

            return;
        }

        $this->authorize('destroy', $comment);

        $comment->delete();

        unset($this->comments[$id]);

        $this->dispatch(event: 'toast', status: 'success', message: '成功刪除留言！');
    }
};
?>

<script>
    Alpine.data('rootCommentList', () => ({
        loadMoreComments() {
            let y = window.scrollY;

            this.$wire.loadMoreComments().then(() => {
                this.$nextTick(() => {
                    window.scrollTo({
                        top: y,
                        behavior: 'instant',
                    });
                });
            });
        },
    }));
</script>

{{-- 留言列表 --}}
<div class="w-full" id="root-comment-list" data-test-id="comments.root-list" x-data="rootCommentList">
    @foreach ($comments as $comment)
        <x-comments.card
            :comment="$comment"
            :post-user-id="$postUserId"
            list-name="root-list"
            :rendered-body="$this->convertToHtml($comment['body'])"
            :replyable="true"
            data-test-id="comments.card"
            wire:key="comment-card-{{ $comment['id'] }}-{{ $comment['updated_at'] }}"
        />

        <livewire:comments.children-list
            :parent-id="$comment['id']"
            :post-user-id="$postUserId"
            :children-count="$comment['children_count']"
            :key="$comment['id'].'-comment-children'"
        />
    @endforeach

    <div class="mt-6 flex w-full items-center justify-center" wire:show="hasMore">
        <span
            class="flex gap-2 text-sm text-emerald-600 dark:text-zinc-50"
            x-intersect="loadMoreComments"
        >
            <x-icons.animate-spin class="size-5" />
            <span>顯示更多留言</span>
        </span>
    </div>
</div>
