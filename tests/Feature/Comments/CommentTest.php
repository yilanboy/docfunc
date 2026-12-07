<?php

use App\Models\Comment;
use App\Models\Post;
use App\Models\User;
use Livewire\Livewire;

use function Pest\Laravel\get;

describe('comment tests', function () {
    test('user can view a post with comments', function () {
        $user = loginAsUser();
        $post = Post::factory()->create();

        Comment::factory(10)->create(['post_id' => $post->id, 'user_id' => $user->id]);

        get($post->link_with_slug)
            ->assertStatus(200);
    });

    test('guest can view a post with anonymous comments', function () {
        $post = Post::factory()->create();

        Comment::factory(10)->create(['post_id' => $post->id, 'user_id' => null]);

        get($post->link_with_slug)
            ->assertStatus(200);
    });

    test('user can view a post with comments and their replies', function () {
        $user = loginAsUser();
        $post = Post::factory()->create();

        $comment = Comment::factory()->create(['post_id' => $post->id, 'user_id' => $user->id]);
        Comment::factory(2)->create([
            'post_id' => $post->id,
            'user_id' => $user->id,
            'parent_id' => $comment->id,
        ]);

        get($post->link_with_slug)
            ->assertStatus(200);
    });

    test('guest can view a post with comments and their replies', function () {
        $post = Post::factory()->create();

        $comment = Comment::factory()->create(['post_id' => $post->id, 'user_id' => null]);
        Comment::factory(2)->create([
            'post_id' => $post->id,
            'user_id' => null,
            'parent_id' => $comment->id,
        ]);

        get($post->link_with_slug)
            ->assertStatus(200);
    });

    test('a user can visit the comment show page', function () {
        $user = loginAsUser();
        $post = Post::factory()->create();

        $comment = Comment::factory()->create(['post_id' => $post->id, 'user_id' => $user->id]);

        get(route('comments.show', $comment->id))
            ->assertStatus(200)
            ->assertSee($comment->body);
    });

    test('a user can visit the comment show page anonymously', function () {
        $post = Post::factory()->create();

        $comment = Comment::factory()->create(['post_id' => $post->id, 'user_id' => null]);

        get(route('comments.show', $comment->id))
            ->assertStatus(200)
            ->assertSee($comment->body);
    });

    test('user can visit comments show page with its children', function () {
        $user = loginAsUser();
        $post = Post::factory()->create();

        $comment = Comment::factory()->create(['post_id' => $post->id, 'user_id' => $user->id]);
        Comment::factory(2)->create([
            'post_id' => $post->id,
            'user_id' => $user->id,
            'parent_id' => $comment->id,
        ]);

        get(route('comments.show', $comment->id))
            ->assertStatus(200)
            ->assertSee($comment->body);
    });

    test('guest can visit comments show page with its children', function () {
        $post = Post::factory()->create();

        $comment = Comment::factory()->create(['post_id' => $post->id, 'user_id' => null]);
        Comment::factory(2)->create([
            'post_id' => $post->id,
            'user_id' => null,
            'parent_id' => $comment->id,
        ]);

        get(route('comments.show', $comment->id))
            ->assertStatus(200)
            ->assertSee($comment->body);
    });
});

describe('comments show page behavior', function () {
    test('returns 404 for a non-existent comment', function () {
        get(route('comments.show', 999999))
            ->assertNotFound();
    });

    test('root comment page renders reply button, children list, and create modal', function () {
        $comment = Comment::factory()->create();

        Livewire::test('pages::comments.show', ['id' => $comment->id])
            ->assertOk()
            ->assertSeeHtml('data-test-id="comments.card.reply"')
            ->assertSeeHtml('data-test-id="comments.children-list"')
            ->assertSeeHtml('id="create-comment-body"');
    });

    test('child comment page hides reply button, children list, and create modal', function () {
        $parent = Comment::factory()->create();
        $child = Comment::factory()->create([
            'post_id'   => $parent->post_id,
            'parent_id' => $parent->id,
            'body'      => 'Standalone child comment body',
        ]);

        Livewire::test('pages::comments.show', ['id' => $child->id])
            ->assertOk()
            ->assertSee('Standalone child comment body')
            ->assertDontSeeHtml('data-test-id="comments.card.reply"')
            ->assertDontSeeHtml('data-test-id="comments.children-list"')
            ->assertDontSeeHtml('id="create-comment-body"');
    });

    test('renders edit, delete, and edit-modal according to viewer role', function () {
        $postAuthor = User::factory()->create();
        $commentAuthor = User::factory()->create();
        $otherUser = User::factory()->create();
        $post = Post::factory()->create(['user_id' => $postAuthor->id]);
        $comment = Comment::factory()->create(['post_id' => $post->id, 'user_id' => $commentAuthor->id]);

        // Guest
        Livewire::test('pages::comments.show', ['id' => $comment->id])
            ->assertDontSeeHtml('data-test-id="comments.card.edit"')
            ->assertDontSeeHtml('data-test-id="comments.card.delete"')
            ->assertDontSeeHtml('id="edit-comment-body"');

        // Unrelated user
        loginAsUser($otherUser);
        Livewire::test('pages::comments.show', ['id' => $comment->id])
            ->assertDontSeeHtml('data-test-id="comments.card.edit"')
            ->assertDontSeeHtml('data-test-id="comments.card.delete"')
            ->assertSeeHtml('id="edit-comment-body"');

        // Post author
        loginAsUser($postAuthor);
        Livewire::test('pages::comments.show', ['id' => $comment->id])
            ->assertDontSeeHtml('data-test-id="comments.card.edit"')
            ->assertSeeHtml('data-test-id="comments.card.delete"');

        // Comment author
        loginAsUser($commentAuthor);
        Livewire::test('pages::comments.show', ['id' => $comment->id])
            ->assertSeeHtml('data-test-id="comments.card.edit"')
            ->assertSeeHtml('data-test-id="comments.card.delete"');
    });

    test('updates comment on matching event id and ignores mismatched id', function () {
        $comment = Comment::factory()->create(['body' => 'Initial body']);
        $updatedAt = now()->addMinute()->startOfSecond()->toISOString();

        $component = Livewire::test('pages::comments.show', ['id' => $comment->id])
            ->dispatch('update-comment-in-comments-show-page', id: 999999, body: 'Wrong comment', updatedAt: $updatedAt);

        expect($component->get('comment')->body)->toBe('Initial body');

        $component->dispatch('update-comment-in-comments-show-page', id: $comment->id, body: 'Updated body', updatedAt: $updatedAt);

        expect($component->get('comment')->id)->toBe($comment->id)
            ->and($component->get('comment')->body)->toBe('Updated body')
            ->and($component->get('comment')->updated_at->toISOString())->toBe($updatedAt);
    });

    test('allows comment author and post author to delete and redirects to root', function () {
        $authorComment = Comment::factory()->create();
        loginAsUser($authorComment->user_id);

        Livewire::test('pages::comments.show', ['id' => $authorComment->id])
            ->call('destroyComment', id: $authorComment->id)
            ->assertDispatched('toast', status: 'success', message: '成功刪除留言！')
            ->assertRedirect(route('root'));

        $this->assertModelMissing($authorComment);

        $postAuthorComment = Comment::factory()->create();
        loginAsUser($postAuthorComment->post->user_id);

        Livewire::test('pages::comments.show', ['id' => $postAuthorComment->id])
            ->call('destroyComment', id: $postAuthorComment->id)
            ->assertDispatched('toast', status: 'success', message: '成功刪除留言！')
            ->assertRedirect(route('root'));

        $this->assertModelMissing($postAuthorComment);
    });

    test('forbids guests and unrelated users from deleting and handles already-deleted comment', function () {
        $guestComment = Comment::factory()->create(['user_id' => null]);

        Livewire::test('pages::comments.show', ['id' => $guestComment->id])
            ->call('destroyComment', id: $guestComment->id)
            ->assertForbidden();

        $this->assertModelExists($guestComment);

        $otherUserComment = Comment::factory()->create();
        loginAsUser();

        Livewire::test('pages::comments.show', ['id' => $otherUserComment->id])
            ->call('destroyComment', id: $otherUserComment->id)
            ->assertForbidden();

        $this->assertModelExists($otherUserComment);

        $deletedComment = Comment::factory()->create();
        $deletedId = $deletedComment->id;

        $component = Livewire::test('pages::comments.show', ['id' => $deletedId]);
        $deletedComment->delete();

        $component
            ->call('destroyComment', id: $deletedId)
            ->assertDispatched('toast', status: 'danger', message: '該留言已被刪除！')
            ->assertRedirect(route('root'));
    });
});
