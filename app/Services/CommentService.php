<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\CommentOrderOptions;
use App\Models\Comment;
use App\Traits\MarkdownConverter;

class CommentService
{
    use MarkdownConverter;

    public const int PER_PAGE = 10;

    /**
     * @return array{
     *     id: int,
     *     user_id: int|null,
     *     parent_id: int|null,
     *     body: string,
     *     rendered_body: string,
     *     created_at: string,
     *     updated_at: string,
     *     created_at_date: string,
     *     created_at_display: string,
     *     is_edited: bool,
     *     children_count: int,
     *     user_name: string|null,
     *     user_gravatar_url: string|null
     * }
     */
    public function formatComment(
        Comment $comment,
        ?string $userName = null,
        ?string $userEmail = null,
        int $childrenCount = 0,
    ): array {
        $createdAt = $comment->created_at;
        $updatedAt = $comment->updated_at;

        return [
            'id'                 => $comment->id,
            'user_id'            => $comment->user_id,
            'parent_id'          => $comment->parent_id,
            'body'               => $comment->body,
            'rendered_body'      => $this->convertToHtml($comment->body),
            'created_at'         => $createdAt->toISOString(),
            'updated_at'         => $updatedAt->toISOString(),
            'created_at_date'    => $createdAt->format('Y-m-d'),
            'created_at_display' => $createdAt->format('Y/m/d'),
            'is_edited'          => $createdAt->ne($updatedAt),
            'children_count'     => $childrenCount,
            'user_name'          => $userName,
            'user_gravatar_url'  => $userEmail !== null ? get_gravatar($userEmail) : null,
        ];
    }

    /**
     * @param  list<int>  $excludeIds
     * @return array{comments: list<array<string, mixed>>, hasMore: bool}
     */
    public function getRootCommentsPage(
        int $postId,
        CommentOrderOptions $order = CommentOrderOptions::POPULAR,
        array $excludeIds = [],
    ): array {
        $query = Comment::query()
            ->select([
                'comments.id',
                'comments.user_id',
                'comments.parent_id',
                'comments.body',
                'comments.created_at',
                'comments.updated_at',
                'users.name as user_name',
                'users.email as user_email',
            ])
            ->withCount('children')
            ->leftJoin('users', 'comments.user_id', '=', 'users.id')
            ->when($excludeIds !== [], fn ($q) => $q->whereNotIn('comments.id', $excludeIds))
            ->where('comments.post_id', $postId)
            ->whereNull('comments.parent_id')
            ->limit(self::PER_PAGE + 1);

        match ($order) {
            CommentOrderOptions::LATEST  => $query->latest('comments.id'),
            CommentOrderOptions::OLDEST  => $query->oldest('comments.id'),
            CommentOrderOptions::POPULAR => $query->orderByDesc('children_count')->latest('comments.id'),
        };

        $rows = $query->get();
        $hasMore = $rows->count() > self::PER_PAGE;

        $comments = array_values($rows
            ->take(self::PER_PAGE)
            ->map(function (Comment $comment): array {
                $name = $comment->getAttribute('user_name');
                $email = $comment->getAttribute('user_email');
                $childrenCount = $comment->getAttribute('children_count');

                return $this->formatComment(
                    $comment,
                    userName: is_string($name) ? $name : null,
                    userEmail: is_string($email) ? $email : null,
                    childrenCount: is_numeric($childrenCount) ? (int) $childrenCount : 0,
                );
            })
            ->all());

        return [
            'comments' => $comments,
            'hasMore'  => $hasMore,
        ];
    }

    /**
     * @param  list<int>  $excludeIds
     * @return array{comments: list<array<string, mixed>>, hasMore: bool}
     */
    public function getChildrenPage(int $parentId, array $excludeIds = []): array
    {
        $rows = Comment::query()
            ->select([
                'comments.id',
                'comments.user_id',
                'comments.parent_id',
                'comments.body',
                'comments.created_at',
                'comments.updated_at',
                'users.name as user_name',
                'users.email as user_email',
            ])
            ->leftJoin('users', 'comments.user_id', '=', 'users.id')
            ->when($excludeIds !== [], fn ($q) => $q->whereNotIn('comments.id', $excludeIds))
            ->where('comments.parent_id', $parentId)
            ->limit(self::PER_PAGE + 1)
            ->orderBy('comments.created_at')
            ->orderBy('comments.id')
            ->get();

        $hasMore = $rows->count() > self::PER_PAGE;

        $comments = array_values($rows
            ->take(self::PER_PAGE)
            ->map(function (Comment $comment): array {
                $name = $comment->getAttribute('user_name');
                $email = $comment->getAttribute('user_email');

                return $this->formatComment(
                    $comment,
                    userName: is_string($name) ? $name : null,
                    userEmail: is_string($email) ? $email : null,
                    childrenCount: 0,
                );
            })
            ->all());

        return [
            'comments' => $comments,
            'hasMore'  => $hasMore,
        ];
    }

    public function renderMarkdown(string $body): string
    {
        return $this->convertToHtml($body);
    }
}
