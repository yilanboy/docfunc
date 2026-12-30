<?php

use App\Models\Comment;
use App\Models\Post;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

use function Pest\Laravel\deleteJson;
use function Pest\Laravel\get;

describe('comment tests', function () {
    test('user can view a post with comments', function () {
        $user = loginAsUser();
        $post = Post::factory()->create();

        Comment::factory(10)->create(['post_id' => $post->id, 'user_id' => $user->id]);

        get($post->link_with_slug)
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->component('posts/Show')
                ->has('initialComments.comments', 10));
    });

    test('guest can view a post with anonymous comments', function () {
        $post = Post::factory()->create();

        Comment::factory(10)->create(['post_id' => $post->id, 'user_id' => null]);

        get($post->link_with_slug)
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->component('posts/Show')
                ->has('initialComments.comments', 10));
    });

    test('user can view a post with comments and their replies', function () {
        $user = loginAsUser();
        $post = Post::factory()->create();

        $comment = Comment::factory()->create(['post_id' => $post->id, 'user_id' => $user->id]);
        Comment::factory(2)->create([
            'post_id'   => $post->id,
            'user_id'   => $user->id,
            'parent_id' => $comment->id,
        ]);

        get($post->link_with_slug)
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->component('posts/Show')
                ->where('initialComments.comments.0.children_count', 2));
    });

    test('guest can view a post with comments and their replies', function () {
        $post = Post::factory()->create();

        $comment = Comment::factory()->create(['post_id' => $post->id, 'user_id' => null]);
        Comment::factory(2)->create([
            'post_id'   => $post->id,
            'user_id'   => null,
            'parent_id' => $comment->id,
        ]);

        get($post->link_with_slug)
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->component('posts/Show')
                ->where('initialComments.comments.0.children_count', 2));
    });

    test('a user can visit the comment show page', function () {
        $user = loginAsUser();
        $post = Post::factory()->create();

        $comment = Comment::factory()->create(['post_id' => $post->id, 'user_id' => $user->id]);

        get(route('comments.show', $comment->id))
            ->assertStatus(200)
            ->assertSee($comment->body)
            ->assertInertia(fn (Assert $page) => $page
                ->component('comments/Show')
                ->where('comment.id', $comment->id)
                ->where('comment.body', $comment->body));
    });

    test('a user can visit the comment show page anonymously', function () {
        $post = Post::factory()->create();

        $comment = Comment::factory()->create(['post_id' => $post->id, 'user_id' => null]);

        get(route('comments.show', $comment->id))
            ->assertStatus(200)
            ->assertSee($comment->body)
            ->assertInertia(fn (Assert $page) => $page
                ->component('comments/Show')
                ->where('comment.id', $comment->id)
                ->where('comment.user_name', null));
    });

    test('user can visit comments show page with its children', function () {
        $user = loginAsUser();
        $post = Post::factory()->create();

        $comment = Comment::factory()->create(['post_id' => $post->id, 'user_id' => $user->id]);
        Comment::factory(2)->create([
            'post_id'   => $post->id,
            'user_id'   => $user->id,
            'parent_id' => $comment->id,
        ]);

        get(route('comments.show', $comment->id))
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->component('comments/Show')
                ->where('comment.children_count', 2));
    });

    test('guest can visit comments show page with its children', function () {
        $post = Post::factory()->create();

        $comment = Comment::factory()->create(['post_id' => $post->id, 'user_id' => null]);
        Comment::factory(2)->create([
            'post_id'   => $post->id,
            'user_id'   => null,
            'parent_id' => $comment->id,
        ]);

        get(route('comments.show', $comment->id))
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->component('comments/Show')
                ->where('comment.children_count', 2));
    });
});

describe('comments show page behavior', function () {
    test('returns 404 for a non-existent comment', function () {
        get(route('comments.show', 999999))
            ->assertNotFound();
    });

    test('root comment page exposes parent_id null and children_count', function () {
        $comment = Comment::factory()->create();

        get(route('comments.show', $comment->id))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('comments/Show')
                ->where('comment.parent_id', null)
                ->has('comment.children_count'));
    });

    test('child comment page exposes parent_id so UI hides reply and children list', function () {
        $parent = Comment::factory()->create();
        $child = Comment::factory()->create([
            'post_id'   => $parent->post_id,
            'parent_id' => $parent->id,
            'body'      => 'Standalone child comment body',
        ]);

        get(route('comments.show', $child->id))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('comments/Show')
                ->where('comment.parent_id', $parent->id)
                ->where('comment.body', 'Standalone child comment body'));
    });

    test('allows comment author and post author to delete and redirects or returns toast', function () {
        $authorComment = Comment::factory()->create();
        loginAsUser($authorComment->user_id);

        deleteJson(route('comments.destroy', $authorComment->id))
            ->assertOk()
            ->assertJsonPath('toast.status', 'success')
            ->assertJsonPath('toast.message', '成功刪除留言！');

        $this->assertModelMissing($authorComment);

        $post = Post::factory()->create();
        $postAuthorComment = Comment::factory()->create(['post_id' => $post->id]);
        loginAsUser($post->user_id);

        deleteJson(route('comments.destroy', $postAuthorComment->id))
            ->assertOk()
            ->assertJsonPath('toast.status', 'success')
            ->assertJsonPath('toast.message', '成功刪除留言！');

        $this->assertModelMissing($postAuthorComment);
    });

    test('forbids guests and unrelated users from deleting and handles already-deleted comment', function () {
        $guestComment = Comment::factory()->create(['user_id' => null]);

        deleteJson(route('comments.destroy', $guestComment->id))
            ->assertUnauthorized();

        $this->assertModelExists($guestComment);

        $otherUserComment = Comment::factory()->create();
        loginAsUser(User::factory()->create());

        deleteJson(route('comments.destroy', $otherUserComment->id))
            ->assertForbidden();

        $this->assertModelExists($otherUserComment);

        $deletedComment = Comment::factory()->create();
        $deletedId = $deletedComment->id;
        $deletedComment->delete();

        deleteJson(route('comments.destroy', $deletedId))
            ->assertNotFound()
            ->assertJsonPath('toast.status', 'danger')
            ->assertJsonPath('toast.message', '該留言已被刪除！')
            ->assertJsonPath('redirect', route('root'));
    });

    test('protects comments on private posts and returns 404 when post is soft-deleted', function () {
        $privatePost = Post::factory()->create(['is_private' => true]);
        $privateComment = Comment::factory()->create(['post_id' => $privatePost->id]);

        get(route('comments.show', $privateComment->id))
            ->assertForbidden();

        loginAsUser();
        get(route('comments.show', $privateComment->id))
            ->assertForbidden();

        loginAsUser($privatePost->user_id);
        get(route('comments.show', $privateComment->id))
            ->assertOk();

        $deletedPost = Post::factory()->create();
        $orphanComment = Comment::factory()->create(['post_id' => $deletedPost->id]);
        $deletedPost->delete();

        get(route('comments.show', $orphanComment->id))
            ->assertNotFound();
    });
});
