<?php

declare(strict_types=1);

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
    public int $parentId;

    #[Locked]
    public int $postUserId;

    #[Locked]
    public int $childrenCount;

    /**
     * The array of the comment list, the format is below:
     *
     * @var array<int, array{
     *     'id': int,
     *     'user_id': int|null,
     *     'body': string,
     *     'created_at': string,
     *     'updated_at': string,
     *     'user_name': string|null,
     *     'user_gravatar_url': string|null,
     * }>
     */
    #[Locked]
    public array $comments = [];

    #[Locked]
    public bool $hasMore = false;

    #[Locked]
    public string $loadMoreLabel = '';

    public function mount(): void
    {
        if ($this->childrenCount > 0) {
            $this->hasMore = true;
            $this->loadMoreLabel = $this->childrenCount.' 則回覆';
        }
    }

    /**
     * @return array<int, array{
     *     'id': int,
     *     'user_id': int|null,
     *     'body': string,
     *     'created_at': string,
     *     'updated_at': string,
     *     'user_name': string|null,
     *     'user_gravatar_url': string|null,
     * }>
     */
    private function fetchNextPage(): array
    {
        return Comment::query()
            ->select([
                'comments.id', 'comments.user_id', 'comments.body', 'comments.created_at', 'comments.updated_at',
                'users.name as user_name', 'users.email as user_email',
            ])
            ->leftJoin('users', 'comments.user_id', '=', 'users.id')
            ->whereNotIn('comments.id', array_keys($this->comments))
            ->where('comments.parent_id', $this->parentId)
            // Fetch one extra row to determine whether another page exists.
            ->limit(self::PER_PAGE + 1)
            ->orderBy('comments.created_at')
            ->orderBy('comments.id')
            ->get()
            ->mapWithKeys(fn (Comment $comment): array => [
                $comment->id => [
                    'id'                => $comment->id,
                    'user_id'           => $comment->user_id,
                    'body'              => $comment->body,
                    'created_at'        => $comment->created_at->toISOString(),
                    'updated_at'        => $comment->updated_at->toISOString(),
                    'user_name'         => $comment->user_name,
                    'user_gravatar_url' => $comment->user_email !== null ? get_gravatar($comment->user_email) : null,
                ],
            ])
            ->all();
    }

    public function loadMoreChildren(): void
    {
        $comments = $this->fetchNextPage();

        if (count($comments) <= self::PER_PAGE) {
            $this->hasMore = false;
        }

        $this->loadMoreLabel = '顯示更多回覆';

        $this->comments += array_slice($comments, 0, self::PER_PAGE, true);
    }

    #[On('create-comment-in-comment-{parentId}-children-list')]
    public function createComment(array $comment): void
    {
        $this->comments = [$comment['id'] => $comment] + $this->comments;
    }

    #[On('update-comment-in-comment-{parentId}-children-list')]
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

<div
    class="relative pl-4 before:absolute before:top-0 before:bottom-0 before:left-0 before:w-0.5 before:rounded-full before:bg-zinc-300/80 before:contain-none md:pl-8 dark:before:bg-zinc-700/80"
    data-test-id="comments.children-list"
>
    @foreach ($comments as $comment)
        <x-comments.card
            :comment="$comment"
            :post-user-id="$postUserId"
            :list-name="'comment-'.$parentId.'-children-list'"
            :rendered-body="$this->convertToHtml($comment['body'])"
            wire:key="comment-card-{{ $comment['id'] }}-{{ $comment['updated_at'] }}"
        />
    @endforeach

    <button
        class="mt-3 flex cursor-pointer items-center gap-2 rounded-full px-3 py-1.5 text-base font-medium text-zinc-600 transition-colors hover:bg-zinc-300/60 hover:text-zinc-900 dark:text-zinc-300 dark:hover:bg-zinc-800 dark:hover:text-zinc-50"
        data-test-id="comments.children.load-more"
        type="button"
        wire:show="hasMore"
        wire:click="loadMoreChildren"
    >
        <span wire:text="loadMoreLabel"></span>

        <x-icons.caret-down-fill class="size-4 in-data-loading:hidden" />
        <x-icons.animate-spin class="hidden size-5 in-data-loading:inline-block" />
    </button>
</div>
