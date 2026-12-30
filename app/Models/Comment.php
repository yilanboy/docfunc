<?php

declare(strict_types=1);

namespace App\Models;

use App\Services\CommentService;
use Database\Factories\CommentFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

/**
 * @property string $body
 * @property string|null $rendered_body
 * @property Post|null $post
 * @property User|null $user
 * @property Comment|null $parent
 * @property Collection<int, Comment> $children
 */
class Comment extends Model
{
    /** @use HasFactory<CommentFactory> */
    use HasFactory;

    protected $fillable = ['user_id', 'post_id', 'body', 'rendered_body', 'parent_id'];

    protected static function booted(): void
    {
        static::saving(function (Comment $comment): void {
            if ($comment->isDirty('body') || $comment->rendered_body === null) {
                $comment->rendered_body = app(CommentService::class)->renderMarkdown($comment->body);
            }
        });
    }

    /**
     * @return BelongsTo<Post, $this>
     */
    public function post(): BelongsTo
    {
        return $this->belongsTo(Post::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<Comment, $this>
     */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(Comment::class, 'parent_id', 'id');
    }

    /**
     * @return HasMany<Comment, $this>
     */
    public function children(): HasMany
    {
        return $this->hasMany(Comment::class, 'parent_id', 'id');
    }
}
