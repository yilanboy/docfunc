<?php

use App\Models\Comment;
use App\Models\Post;
use App\Models\User;

// covers(MobileMenuPart::class, DesktopMenuPart::class, GroupPostsByYearPart::class);

describe('destroy post', function () {
    test('author can soft delete own post in desktop show post page', function () {
        $post = Post::factory()->create();

        $this->actingAs(User::find($post->user_id))
            ->delete(route('posts.destroy', $post))
            ->assertRedirect(route('users.posts', [
                'id'                 => $post->user_id,
                'current-posts-year' => $post->created_at->format('Y'),
            ]))
            ->assertSessionHas('toast', [
                'status'  => 'success',
                'message' => '成功刪除文章！',
            ]);

        $this->assertSoftDeleted('posts', ['id' => $post->id]);
    });

    test('guest cannot delete others\' post in desktop show post page', function () {
        $post = Post::factory()->create();

        $this->delete(route('posts.destroy', $post))
            ->assertRedirect(route('login'));

        $this->assertNotSoftDeleted('posts', ['id' => $post->id]);
    });

    test('user cannot delete others\' post in desktop show post page', function () {
        $post = Post::factory()->create();

        // Login as another user
        loginAsUser();

        $this->delete(route('posts.destroy', $post))
            ->assertForbidden();

        $this->assertNotSoftDeleted('posts', ['id' => $post->id]);
    });

    test('author can soft delete own post in mobile show post page', function () {
        $post = Post::factory()->create();

        loginAsUser(User::find($post->user_id));

        $this->delete(route('posts.destroy', $post))
            ->assertRedirect(route('users.posts', [
                'id'                 => $post->user_id,
                'current-posts-year' => $post->created_at->format('Y'),
            ]))
            ->assertSessionHas('toast', [
                'status'  => 'success',
                'message' => '成功刪除文章！',
            ]);

        $this->assertSoftDeleted('posts', ['id' => $post->id]);
    });

    test('guest cannot delete others\' post in mobile show post page', function () {
        $post = Post::factory()->create();

        $this->delete(route('posts.destroy', $post))
            ->assertRedirect(route('login'));

        $this->assertNotSoftDeleted('posts', ['id' => $post->id]);
    });

    test('user cannot delete others\' post in mobile show post page', function () {
        $post = Post::factory()->create();

        loginAsUser();

        $this->delete(route('posts.destroy', $post))
            ->assertForbidden();

        $this->assertNotSoftDeleted('posts', ['id' => $post->id]);
    });

    test('the author can soft-delete their own post in the user information post card', function () {
        $post = Post::factory()->create();

        loginAsUser(User::find($post->user_id));

        $this->delete(route('posts.destroy', ['post' => $post->id, 'stay' => 1]))
            ->assertSessionHas('toast', [
                'status'  => 'success',
                'message' => '文章已刪除',
            ]);

        $this->assertSoftDeleted('posts', ['id' => $post->id]);
    });

    test('guest cannot delete others\' post in user information post card', function () {
        $post = Post::factory()->create();

        $this->delete(route('posts.destroy', ['post' => $post->id, 'stay' => 1]))
            ->assertRedirect(route('login'));

        $this->assertNotSoftDeleted('posts', ['id' => $post->id]);
    });

    test('user cannot delete others\' post in user information post card', function () {
        $post = Post::factory()->create();

        loginAsUser();

        $this->delete(route('posts.destroy', ['post' => $post->id, 'stay' => 1]))
            ->assertForbidden();

        $this->assertNotSoftDeleted('posts', ['id' => $post->id]);
    });

    test('author can restore deleted post', function () {
        $user = loginAsUser();

        $post = Post::factory()->create([
            'title'       => 'This is a test post title',
            'user_id'     => $user->id,
            'category_id' => 1,
            'deleted_at'  => now(),
        ]);

        $this->assertSoftDeleted('posts', ['id' => $post->id]);

        $this->post(route('posts.restore', ['postId' => $post->id]))
            ->assertSessionHas('toast', [
                'status'  => 'success',
                'message' => '文章已恢復',
            ]);

        $this->assertNotSoftDeleted('posts', ['id' => $post->id]);
    });

    test('soft delete and restore won\'t touch timestamp', function () {
        $user = loginAsUser();

        $post = Post::factory()->create([
            'title'       => 'This is a test post title',
            'user_id'     => $user->id,
            'category_id' => 1,
            'deleted_at'  => now(),
        ]);

        $oldUpdatedAt = $post->updated_at;

        $this->post(route('posts.restore', ['postId' => $post->id]));

        $post->refresh();

        $newUpdatedAt = $post->updated_at;

        expect($oldUpdatedAt)->toEqual($newUpdatedAt);
    });

    test('users cannot restore other users\' post', function () {
        loginAsUser();

        $author = User::factory()->create();

        $post = Post::factory()->create([
            'title'       => 'This is a test post title',
            'user_id'     => $author->id,
            'category_id' => 1,
            'deleted_at'  => now(),
        ]);

        $this->post(route('posts.restore', ['postId' => $post->id]))
            ->assertForbidden();

        $this->assertSoftDeleted('posts', ['id' => $post->id]);
    });

    test('prune the stale post', function () {
        $user = User::factory()->create();

        Post::factory()->create([
            'title'       => 'This is a stale post',
            'user_id'     => $user->id,
            'category_id' => 1,
            'deleted_at'  => now()->subDays(31),
        ]);

        Post::factory()->create([
            'title'       => 'This is a normal post',
            'user_id'     => $user->id,
            'category_id' => 1,
        ]);

        $this->artisan('model:prune');

        $this->assertDatabaseCount('posts', 1);
        $this->assertDatabaseHas('posts', [
            'title'       => 'This is a normal post',
            'category_id' => 1,
        ]);
    });

    // if the post has been deleted, the post's comments should also be deleted
    test('if the post has been deleted, the post\'s comments should also be deleted', function () {
        $user = User::factory()->create();

        $post = Post::factory()->create(['user_id' => $user->id]);

        $comment = Comment::factory()->create(['user_id' => $user->id, 'post_id' => $post->id]);

        $this->assertDatabaseHas('posts', ['id' => $post->id]);
        $this->assertDatabaseHas('comments', ['id' => $comment->id]);

        $post->forceDelete();

        $this->assertDatabaseMissing('posts', ['id' => $post->id]);
        $this->assertDatabaseMissing('comments', ['id' => $comment->id]);
    });
});
