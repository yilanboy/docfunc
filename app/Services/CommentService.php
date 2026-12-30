<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\CommentOrderOptions;
use App\Models\Comment;
use App\Traits\MarkdownConverter;
use Illuminate\Database\Eloquent\Builder;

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
     * @return array{comments: list<array<string, mixed>>, hasMore: bool, nextCursor: ?string}
     */
    public function getRootCommentsPage(
        int $postId,
        CommentOrderOptions $order = CommentOrderOptions::POPULAR,
        array $excludeIds = [],
        ?string $cursor = null,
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
            ->when($excludeIds !== [], fn (Builder $q): Builder => $q->whereNotIn('comments.id', $excludeIds))
            ->where('comments.post_id', $postId)
            ->whereNull('comments.parent_id')
            ->limit(self::PER_PAGE + 1);

        $decoded = $this->decodeCursor($cursor);

        if ($decoded !== null) {
            $cursorId = $decoded['id'] ?? null;

            if ($order === CommentOrderOptions::LATEST && is_int($cursorId) && $cursorId > 0) {
                $query->where('comments.id', '<', $cursorId);
            } elseif ($order === CommentOrderOptions::OLDEST && is_int($cursorId) && $cursorId > 0) {
                $query->where('comments.id', '>', $cursorId);
            } elseif ($order === CommentOrderOptions::POPULAR) {
                $cursorCount = $decoded['c'] ?? null;

                if (is_int($cursorCount) && $cursorCount >= 0 && is_int($cursorId) && $cursorId > 0) {
                    $childrenCountSql = '(select count(*) from comments as children where children.parent_id = comments.id)';

                    $query->where(function (Builder $q) use ($childrenCountSql, $cursorCount, $cursorId): void {
                        $q->whereRaw("{$childrenCountSql} < ?", [$cursorCount])
                            ->orWhere(function (Builder $tie) use ($childrenCountSql, $cursorCount, $cursorId): void {
                                $tie->whereRaw("{$childrenCountSql} = ?", [$cursorCount])
                                    ->where('comments.id', '<', $cursorId);
                            });
                    });
                }
            }
        }

        match ($order) {
            CommentOrderOptions::LATEST  => $query->latest('comments.id'),
            CommentOrderOptions::OLDEST  => $query->oldest('comments.id'),
            CommentOrderOptions::POPULAR => $query->orderByDesc('children_count')->latest('comments.id'),
        };

        $rows = $query->get();
        $hasMore = $rows->count() > self::PER_PAGE;
        $pageRows = $rows->take(self::PER_PAGE)->values();

        $nextCursor = null;

        if ($hasMore && $pageRows->isNotEmpty()) {
            /** @var Comment $last */
            $last = $pageRows->last();
            $lastChildrenCount = $last->getAttribute('children_count');

            $nextCursor = $order === CommentOrderOptions::POPULAR
                ? $this->encodeCursor([
                    'c'  => is_numeric($lastChildrenCount) ? (int) $lastChildrenCount : 0,
                    'id' => $last->id,
                ])
                : $this->encodeCursor(['id' => $last->id]);
        }

        $comments = array_values($pageRows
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
            'comments'   => $comments,
            'hasMore'    => $hasMore,
            'nextCursor' => $nextCursor,
        ];
    }

    /**
     * @param  list<int>  $excludeIds
     * @return array{comments: list<array<string, mixed>>, hasMore: bool, nextCursor: ?string}
     */
    public function getChildrenPage(int $parentId, array $excludeIds = [], ?string $cursor = null): array
    {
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
            ->leftJoin('users', 'comments.user_id', '=', 'users.id')
            ->when($excludeIds !== [], fn (Builder $q): Builder => $q->whereNotIn('comments.id', $excludeIds))
            ->where('comments.parent_id', $parentId)
            ->limit(self::PER_PAGE + 1);

        $decoded = $this->decodeCursor($cursor);

        if ($decoded !== null) {
            $cursorTime = $decoded['t'] ?? null;
            $cursorId = $decoded['id'] ?? null;

            if (is_string($cursorTime) && $cursorTime !== '' && is_int($cursorId) && $cursorId > 0) {
                $query->where(function (Builder $q) use ($cursorTime, $cursorId): void {
                    $q->where('comments.created_at', '>', $cursorTime)
                        ->orWhere(function (Builder $tie) use ($cursorTime, $cursorId): void {
                            $tie->where('comments.created_at', '=', $cursorTime)
                                ->where('comments.id', '>', $cursorId);
                        });
                });
            }
        }

        $rows = $query
            ->orderBy('comments.created_at')
            ->orderBy('comments.id')
            ->get();

        $hasMore = $rows->count() > self::PER_PAGE;
        $pageRows = $rows->take(self::PER_PAGE)->values();

        $nextCursor = null;

        if ($hasMore && $pageRows->isNotEmpty()) {
            /** @var Comment $last */
            $last = $pageRows->last();
            $rawCreatedAt = $last->getRawOriginal('created_at');

            if (is_string($rawCreatedAt) && $rawCreatedAt !== '') {
                $nextCursor = $this->encodeCursor([
                    't'  => $rawCreatedAt,
                    'id' => $last->id,
                ]);
            }
        }

        $comments = array_values($pageRows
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
            'comments'   => $comments,
            'hasMore'    => $hasMore,
            'nextCursor' => $nextCursor,
        ];
    }

    public function renderMarkdown(string $body): string
    {
        return $this->convertToHtml($body);
    }

    /**
     * @param  array<string, int|string>  $payload
     */
    private function encodeCursor(array $payload): string
    {
        $json = json_encode($payload, JSON_THROW_ON_ERROR);

        return rtrim(strtr(base64_encode($json), '+/', '-_'), '=');
    }

    /**
     * @return array<string, mixed>|null
     */
    private function decodeCursor(?string $cursor): ?array
    {
        if ($cursor === null || $cursor === '') {
            return null;
        }

        $padded = strtr($cursor, '-_', '+/');
        $remainder = strlen($padded) % 4;

        if ($remainder > 0) {
            $padded .= str_repeat('=', 4 - $remainder);
        }

        $decoded = base64_decode($padded, true);

        if ($decoded === false) {
            return null;
        }

        $data = json_decode($decoded, true);

        return is_array($data) ? $data : null;
    }
}
