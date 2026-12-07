<?php

use App\Models\Comment;
use App\Models\User;


test('the author can delete their comment', function () {
    $comment = Comment::factory()->create();

    Livewire::actingAs(User::find($comment->user_id));

    Livewire::test('comments.list', [
        'postId'     => $comment->post_id,
        'postUserId' => $comment->post->user_id,
    ])
        ->call('destroyComment', id: $comment->id)
        ->assertDispatched('toast',
            status: 'success',
            message: '成功刪除留言！',
        );

    $this->assertDatabaseMissing('comments', ['id' => $comment->id]);
});

test('post author can delete other users comment', function () {
    $comment = Comment::factory()->create();

    Livewire::actingAs(User::find($comment->post->user_id));

    Livewire::test('comments.list', [
        'postId'     => $comment->post_id,
        'postUserId' => $comment->post->user_id,
    ])
        ->call('destroyComment', id: $comment->id)
        ->assertDispatched('toast',
            status: 'success',
            message: '成功刪除留言！',
        );

    $this->assertDatabaseMissing('comments', ['id' => $comment->id]);
});

it('will show alert when user want to delete the deleted comment', function () {
    $comment = Comment::factory()->create();
    $commentId = $comment->id;
    $postId = $comment->post_id;
    $postAuthorId = $comment->post->user_id;

    $comment->delete();

    Livewire::test('comments.list', [
        'postId'     => $postId,
        'postUserId' => $postAuthorId,
    ])
        ->call('destroyComment', id: $commentId)
        ->assertDispatched('toast', status: 'danger', message: '該留言已被刪除！');
});

test('unrelated user cannot delete another users comment', function () {
    $comment = Comment::factory()->create();

    loginAsUser();

    Livewire::test('comments.list', [
        'postId'     => $comment->post_id,
        'postUserId' => $comment->post->user_id,
    ])
        ->call('destroyComment', id: $comment->id)
        ->assertForbidden();

    $this->assertModelExists($comment);
});

test('guest cannot delete an existing comment', function () {
    $comment = Comment::factory()->create(['user_id' => null]);

    Livewire::test('comments.list', [
        'postId'     => $comment->post_id,
        'postUserId' => $comment->post->user_id,
    ])
        ->call('destroyComment', id: $comment->id)
        ->assertForbidden();

    $this->assertModelExists($comment);
});

test('deleting a comment removes it from component state', function () {
    $comment = Comment::factory()->create();

    loginAsUser($comment->user_id);

    $component = Livewire::test('comments.list', [
        'postId'     => $comment->post_id,
        'postUserId' => $comment->post->user_id,
    ])
        ->call('destroyComment', id: $comment->id);

    expect($component->get('comments'))->not->toHaveKey($comment->id);
    $this->assertModelMissing($comment);
});

describe('comments.children-list delete', function () {
    test('reply author can delete their reply', function () {
        $parent = Comment::factory()->create();
        $reply = Comment::factory()->create(['post_id' => $parent->post_id, 'parent_id' => $parent->id]);

        loginAsUser($reply->user_id);

        $component = Livewire::test('comments.children-list', [
            'parentId'      => $parent->id,
            'postUserId'    => $parent->post->user_id,
            'childrenCount' => 1,
        ])
            ->call('loadMoreChildren')
            ->call('destroyComment', id: $reply->id)
            ->assertDispatched('toast', status: 'success', message: '成功刪除留言！');

        expect($component->get('comments'))->not->toHaveKey($reply->id);
        $this->assertModelMissing($reply);
    });

    test('post author can delete another users reply', function () {
        $parent = Comment::factory()->create();
        $reply = Comment::factory()->create(['post_id' => $parent->post_id, 'parent_id' => $parent->id]);

        loginAsUser($parent->post->user_id);

        Livewire::test('comments.children-list', [
            'parentId'      => $parent->id,
            'postUserId'    => $parent->post->user_id,
            'childrenCount' => 1,
        ])
            ->call('destroyComment', id: $reply->id)
            ->assertDispatched('toast', status: 'success', message: '成功刪除留言！');

        $this->assertModelMissing($reply);
    });

    test('unrelated user cannot delete another users reply', function () {
        $parent = Comment::factory()->create();
        $reply = Comment::factory()->create(['post_id' => $parent->post_id, 'parent_id' => $parent->id]);

        loginAsUser();

        Livewire::test('comments.children-list', [
            'parentId'      => $parent->id,
            'postUserId'    => $parent->post->user_id,
            'childrenCount' => 1,
        ])
            ->call('destroyComment', id: $reply->id)
            ->assertForbidden();

        $this->assertModelExists($reply);
    });

    test('deleting an already-deleted reply dispatches a danger toast', function () {
        $parent = Comment::factory()->create();
        $reply = Comment::factory()->create(['post_id' => $parent->post_id, 'parent_id' => $parent->id]);
        $replyId = $reply->id;
        $reply->delete();

        Livewire::test('comments.children-list', [
            'parentId'      => $parent->id,
            'postUserId'    => $parent->post->user_id,
            'childrenCount' => 1,
        ])
            ->call('destroyComment', id: $replyId)
            ->assertDispatched('toast', status: 'danger', message: '該留言已被刪除！');
    });
});
