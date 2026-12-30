<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Comment;
use App\Models\User;

class CommentPolicy
{
    public function update(User $user, Comment $comment): bool
    {
        return $user->isAuthorOf($comment);
    }

    public function destroy(User $user, Comment $comment): bool
    {
        $post = $comment->post;

        return $user->isAuthorOf($comment) || ($post !== null && $user->isAuthorOf($post));
    }
}
