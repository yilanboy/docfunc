<?php

use App\Models\Comment;

use function Pest\Laravel\deleteJson;

test('the author can delete their comment', function () {
    $comment = Comment::factory()->create();

    loginAsUser($comment->user_id);

    deleteJson(route('comments.destroy', $comment->id))
        ->assertOk()
        ->assertJsonPath('toast.status', 'success')
        ->assertJsonPath('toast.message', '成功刪除留言！');

    $this->assertDatabaseMissing('comments', ['id' => $comment->id]);
});

test('post author can delete other users comment', function () {
    $comment = Comment::factory()->create();

    loginAsUser($comment->post->user_id);

    deleteJson(route('comments.destroy', $comment->id))
        ->assertOk()
        ->assertJsonPath('toast.status', 'success')
        ->assertJsonPath('toast.message', '成功刪除留言！');

    $this->assertDatabaseMissing('comments', ['id' => $comment->id]);
});

it('will show alert when user want to delete the deleted comment', function () {
    $comment = Comment::factory()->create();
    $commentId = $comment->id;
    $comment->delete();

    deleteJson(route('comments.destroy', $commentId))
        ->assertNotFound()
        ->assertJsonPath('toast.status', 'danger')
        ->assertJsonPath('toast.message', '該留言已被刪除！');
});

test('unrelated user cannot delete another users comment', function () {
    $comment = Comment::factory()->create();

    loginAsUser();

    deleteJson(route('comments.destroy', $comment->id))
        ->assertForbidden();

    $this->assertModelExists($comment);
});

test('guest cannot delete an existing comment', function () {
    $comment = Comment::factory()->create(['user_id' => null]);

    deleteJson(route('comments.destroy', $comment->id))
        ->assertForbidden();

    $this->assertModelExists($comment);
});

test('reply author can delete their reply', function () {
    $parent = Comment::factory()->create();
    $reply = Comment::factory()->create(['post_id' => $parent->post_id, 'parent_id' => $parent->id]);

    loginAsUser($reply->user_id);

    deleteJson(route('comments.destroy', $reply->id))
        ->assertOk()
        ->assertJsonPath('toast.status', 'success')
        ->assertJsonPath('toast.message', '成功刪除留言！');

    $this->assertModelMissing($reply);
});

test('post author can delete another users reply', function () {
    $parent = Comment::factory()->create();
    $reply = Comment::factory()->create(['post_id' => $parent->post_id, 'parent_id' => $parent->id]);

    loginAsUser($parent->post->user_id);

    deleteJson(route('comments.destroy', $reply->id))
        ->assertOk()
        ->assertJsonPath('toast.status', 'success')
        ->assertJsonPath('toast.message', '成功刪除留言！');

    $this->assertModelMissing($reply);
});

test('unrelated user cannot delete another users reply', function () {
    $parent = Comment::factory()->create();
    $reply = Comment::factory()->create(['post_id' => $parent->post_id, 'parent_id' => $parent->id]);

    loginAsUser();

    deleteJson(route('comments.destroy', $reply->id))
        ->assertForbidden();

    $this->assertModelExists($reply);
});
