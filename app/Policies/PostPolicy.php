<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Post;
use App\Models\User;

class PostPolicy
{
    public function view(?User $user, Post $post): bool
    {
        return ! $post->is_private || ($user !== null && $user->isAuthorOf($post));
    }

    public function update(User $user, Post $post): bool
    {
        return $user->isAuthorOf($post);
    }

    public function destroy(User $user, Post $post): bool
    {
        return $user->isAuthorOf($post);
    }
}
