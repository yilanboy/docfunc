<?php

use App\Models\Comment;
use App\Models\Post;

use function Pest\Laravel\patchJson;

test('guests cannot update comments', function () {
    $comment = Comment::factory()->create(['body' => 'old comment']);

    patchJson(route('comments.update', $comment->id), [
        'body' => 'new comment',
    ])->assertUnauthorized();
});

test('logged-in users can update their comments', function () {
    $comment = Comment::factory()->create(['body' => 'old comment']);

    loginAsUser($comment->user_id);

    $body = 'new comment';

    patchJson(route('comments.update', $comment->id), [
        'body' => $body,
    ])
        ->assertOk()
        ->assertJsonPath('comment.id', $comment->id)
        ->assertJsonPath('comment.body', $body);

    $this->assertDatabaseHas('comments', ['id' => $comment->id, 'body' => $body]);
});

test('the updated message must be at least 5 characters long', function () {
    $comment = Comment::factory()->create(['body' => 'old comment']);

    loginAsUser($comment->user_id);

    patchJson(route('comments.update', $comment->id), [
        'body' => str()->random(4),
    ])
        ->assertUnprocessable()
        ->assertJsonPath('errors.body.0', '留言內容至少 5 個字元');

    $this->assertDatabaseHas('comments', ['id' => $comment->id, 'body' => 'old comment']);
});

test('the updated message must be less than 2000 characters', function () {
    $comment = Comment::factory()->create(['body' => 'old comment']);

    loginAsUser($comment->user_id);

    patchJson(route('comments.update', $comment->id), [
        'body' => str()->random(2001),
    ])
        ->assertUnprocessable()
        ->assertJsonPath('errors.body.0', '留言內容最多 2000 個字元');

    $this->assertDatabaseHas('comments', ['id' => $comment->id, 'body' => 'old comment']);
});

test('users can\'t update others\' comments', function () {
    $comment = Comment::factory()->create(['body' => 'old comment']);

    loginAsUser();

    patchJson(route('comments.update', $comment->id), [
        'body' => 'new comment',
    ])->assertForbidden();

    expect($comment->fresh()->body)->toBe('old comment');
});

test('logged-in users can\'t update anonymous comments', function () {
    $comment = Comment::factory()->create(['user_id' => null, 'body' => 'anon comment']);

    loginAsUser();

    patchJson(route('comments.update', $comment->id), [
        'body' => 'new comment',
    ])->assertForbidden();

    expect($comment->fresh()->body)->toBe('anon comment');
});

test('the updated message cannot be empty', function () {
    $comment = Comment::factory()->create(['body' => 'old comment']);

    loginAsUser($comment->user_id);

    patchJson(route('comments.update', $comment->id), [
        'body' => '',
    ])
        ->assertUnprocessable()
        ->assertJsonPath('errors.body.0', '請填寫留言內容');

    expect($comment->fresh()->body)->toBe('old comment');
});

test('post author cannot update another users comment', function () {
    $post = Post::factory()->create();
    $comment = Comment::factory()->create(['post_id' => $post->id, 'body' => 'original comment']);

    loginAsUser($post->user_id);

    patchJson(route('comments.update', $comment->id), [
        'body' => 'tampered comment',
    ])->assertForbidden();

    expect($comment->fresh()->body)->toBe('original comment');
});

test('editing a deleted comment returns 404 danger toast without updating', function () {
    $comment = Comment::factory()->create();
    $commentId = $comment->id;

    loginAsUser($comment->user_id);
    $comment->delete();

    patchJson(route('comments.update', $commentId), [
        'body' => 'updated body',
    ])
        ->assertNotFound()
        ->assertJsonPath('toast.status', 'danger')
        ->assertJsonPath('toast.message', '該留言已被刪除！');
});

test('successful update returns formatted comment with ISO timestamp', function () {
    $comment = Comment::factory()->create(['body' => 'old comment']);

    loginAsUser($comment->user_id);

    $response = patchJson(route('comments.update', $comment->id), [
        'body' => 'updated comment',
    ])->assertOk();

    expect($response->json('comment.id'))->toBe($comment->id)
        ->and($response->json('comment.body'))->toBe('updated comment')
        ->and($response->json('comment.updated_at'))->toBe($comment->fresh()->updated_at->toISOString());
});

test('updating a root comment preserves its children_count', function () {
    $comment = Comment::factory()->create(['body' => 'old root comment']);
    Comment::factory()->count(2)->create([
        'post_id'   => $comment->post_id,
        'parent_id' => $comment->id,
    ]);

    loginAsUser($comment->user_id);

    patchJson(route('comments.update', $comment->id), [
        'body' => 'updated root comment',
    ])
        ->assertOk()
        ->assertJsonPath('comment.children_count', 2);
});

test('is_edited stays false before editing and turns true after editing', function () {
    $this->freezeTime();

    $post = Post::factory()->create();
    $user = loginAsUser();

    $created = Comment::factory()->create([
        'post_id'    => $post->id,
        'user_id'    => $user->id,
        'body'       => 'initial body',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $this->getJson(route('posts.comments.index', $post->id))
        ->assertOk()
        ->assertJsonPath('comments.0.is_edited', false);

    $this->travel(1)->second();

    patchJson(route('comments.update', $created->id), [
        'body' => 'edited body',
    ])
        ->assertOk()
        ->assertJsonPath('comment.is_edited', true);

    expect($created->fresh()->updated_at->gt($created->created_at))->toBeTrue();
});
