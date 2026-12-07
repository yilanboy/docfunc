<?php

use App\Models\Comment;
use App\Models\User;


test('edit comment modal part will throw an error if not logged in', function () {
    Livewire::test('comments.edit-modal');
})->throws(Exception::class);

test('edit comment modal part can be rendered by logged in users', function () {
    loginAsUser();
    Livewire::test('comments.edit-modal');
})->throwsNoExceptions();

test('logged-in users can update their comments', function () {
    $oldBody = 'old comment';
    $commentListName = 'root-list';

    $comment = Comment::factory()->create(['body' => $oldBody]);

    $this->assertDatabaseHas('comments', ['body' => $oldBody]);

    loginAsUser($comment->user_id);

    $body = 'new comment';

    Livewire::test('comments.edit-modal')
        ->set('comment.id', $comment->id)
        ->set('comment.list_name', $commentListName)
        ->set('form.body', $body)
        ->call('save')
        ->assertDispatched('update-comment-in-'.$commentListName);

    $this->assertDatabaseHas('comments', ['body' => $body]);
});

test('the updated message must be at least 5 characters long', function () {
    $oldBody = 'old comment';
    $commentListName = 'comment-1-children-list';

    $comment = Comment::factory()->create(['body' => $oldBody]);

    $this->assertDatabaseHas('comments', ['body' => $oldBody]);

    loginAsUser($comment->user_id);

    $body = str()->random(4);

    Livewire::test('comments.edit-modal')
        ->set('comment.id', $comment->id)
        ->set('comment.list_name', $commentListName)
        ->set('form.body', $body)
        ->call('save')
        ->assertHasErrors(['form.body' => 'min:5'])
        ->assertSeeText('留言內容至少 5 個字元');

    $this->assertDatabaseHas('comments', ['body' => $oldBody]);
});

test('the updated message must be less than 2000 characters', function () {
    $oldBody = 'old comment';
    $commentListName = 'comment-1-children-list';

    $comment = Comment::factory()->create(['body' => $oldBody]);

    $this->assertDatabaseHas('comments', ['body' => $oldBody]);

    loginAsUser($comment->user_id);

    $body = str()->random(2001);

    Livewire::test('comments.edit-modal')
        ->set('comment.id', $comment->id)
        ->set('comment.list_name', $commentListName)
        ->set('form.body', $body)
        ->call('save')
        ->assertHasErrors(['form.body' => 'max:2000'])
        ->assertSeeText('留言內容最多 2000 個字元');

    $this->assertDatabaseHas('comments', ['body' => $oldBody]);
});

test('users can\'t update others\' comments', function () {
    $comment = Comment::factory()->create();
    $commentListName = 'comment-1-children-list';

    loginAsUser();

    $body = 'new comment';

    Livewire::test('comments.edit-modal')
        ->set('comment.id', $comment->id)
        ->set('comment.list_name', $commentListName)
        ->set('form.body', $body)
        ->call('save')
        ->assertForbidden();

    expect(Comment::find($comment->id, ['body']))
        ->body->not->toBe($body);
});

test('logged-in users can\'t update anonymous comments', function () {
    $comment = Comment::factory()->create(['user_id' => null]);

    loginAsUser();

    $body = 'new comment';

    Livewire::test('comments.edit-modal')
        ->set('comment.id', $comment->id)
        ->set('comment.list_name', 'root-list')
        ->set('form.body', $body)
        ->call('save')
        ->assertForbidden();

    expect(Comment::find($comment->id, ['body']))
        ->body->not->toBe($body);
});

it('can see the comment preview', function () {
    $comment = Comment::factory()->create();

    Livewire::actingAs(User::find($comment->user_id));

    $body = <<<'MARKDOWN'
    # Title

    This is a **comment**

    Show a list

    - item 1
    - item 2
    - item 3
    MARKDOWN;

    Livewire::test('comments.edit-modal')
        ->set('form.body', $body)
        ->assertSeeHtmlInOrder([
            '<p>Title</p>',
            '<p>This is a <strong>comment</strong></p>',
            '<p>Show a list</p>',
            '<ul>',
            '<li>item 1</li>',
            '<li>item 2</li>',
            '<li>item 3</li>',
            '</ul>',
        ]);
});

test('the updated message cannot be empty', function () {
    $comment = Comment::factory()->create(['body' => 'old comment']);

    loginAsUser($comment->user_id);

    Livewire::test('comments.edit-modal')
        ->set('comment.id', $comment->id)
        ->set('comment.list_name', 'root-list')
        ->set('form.body', '')
        ->call('save')
        ->assertHasErrors(['form.body' => 'required'])
        ->assertSeeText('請填寫留言內容');

    expect($comment->fresh()->body)->toBe('old comment');
});

test('post author cannot update another users comment', function () {
    $comment = Comment::factory()->create(['body' => 'original comment']);

    loginAsUser($comment->post->user_id);

    Livewire::test('comments.edit-modal')
        ->set('comment.id', $comment->id)
        ->set('comment.list_name', 'root-list')
        ->set('form.body', 'tampered comment')
        ->call('save')
        ->assertForbidden();

    expect($comment->fresh()->body)->toBe('original comment');
});

test('editing a deleted comment dispatches a danger toast without updating', function () {
    $comment = Comment::factory()->create();
    $commentId = $comment->id;

    loginAsUser($comment->user_id);
    $comment->delete();

    Livewire::test('comments.edit-modal')
        ->set('comment.id', $commentId)
        ->set('comment.list_name', 'root-list')
        ->set('form.body', 'updated body')
        ->call('save')
        ->assertDispatched('toast', status: 'danger', message: '該留言已被刪除！')
        ->assertNotDispatched('update-comment-in-root-list');
});

test('successful update resets preview state and dispatches ISO timestamp', function () {
    $comment = Comment::factory()->create(['body' => 'old comment']);

    loginAsUser($comment->user_id);

    Livewire::test('comments.edit-modal')
        ->set('comment.id', $comment->id)
        ->set('comment.list_name', 'root-list')
        ->set('form.body', 'updated comment')
        ->set('isPreviewEnabled', true)
        ->call('save')
        ->assertSet('isPreviewEnabled', false)
        ->assertDispatched(
            'update-comment-in-root-list',
            id: $comment->id,
            body: 'updated comment',
            updatedAt: $comment->fresh()->updated_at->toISOString(),
        );
});
