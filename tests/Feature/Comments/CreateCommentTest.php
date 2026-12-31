<?php

use App\Models\Comment;
use App\Models\Post;
use App\Models\User;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Factory;
use Illuminate\Support\Facades\Http;

use function Pest\Faker\fake;
use function Pest\Laravel\get;
use function Pest\Laravel\postJson;

test('non-logged-in users can leave an anonymous comment', function () {
    $post = Post::factory()->create();
    $body = fake()->sentence(5);

    postJson(route('posts.comments.store', $post->id), [
        'body'         => $body,
        'captchaToken' => 'fake-captcha-response',
    ])
        ->assertCreated()
        ->assertJsonPath('toast.status', 'success')
        ->assertJsonPath('toast.message', '成功新增留言！')
        ->assertJsonPath('comment.body', $body);

    $this->assertDatabaseHas('comments', [
        'body'    => $body,
        'user_id' => null,
    ]);

    get($post->link_with_slug)
        ->assertSee($body);
});

test('logged-in users can leave a comment', function () {
    $user = loginAsUser();
    $post = Post::factory()->create();
    $body = fake()->sentence(5);

    postJson(route('posts.comments.store', $post->id), [
        'body'         => $body,
        'captchaToken' => 'fake-captcha-response',
    ])
        ->assertCreated()
        ->assertJsonPath('toast.status', 'success')
        ->assertJsonPath('toast.message', '成功新增留言！')
        ->assertJsonPath('comment.user_id', $user->id);

    $this->assertDatabaseHas('comments', [
        'body'    => $body,
        'user_id' => $user->id,
    ]);

    get($post->link_with_slug)
        ->assertSee($body);
});

test('the message must be at least 5 characters long', function () {
    $post = Post::factory()->create();

    postJson(route('posts.comments.store', $post->id), [
        'body'         => str()->random(4),
        'captchaToken' => 'fake-captcha-response',
    ])
        ->assertUnprocessable()
        ->assertJsonPath('errors.body.0', '留言內容至少 5 個字元');
});

test('the message must be less than 2000 characters', function () {
    $post = Post::factory()->create();

    postJson(route('posts.comments.store', $post->id), [
        'body'         => str()->random(2001),
        'captchaToken' => 'fake-captcha-response',
    ])
        ->assertUnprocessable()
        ->assertJsonPath('errors.body.0', '留言內容最多 2000 個字元');
});

test('the message must have the captcha token', function () {
    $post = Post::factory()->create();

    postJson(route('posts.comments.store', $post->id), [
        'body' => fake()->words(5, true),
    ])
        ->assertUnprocessable()
        ->assertJsonPath('errors.captchaToken.0', '未完成驗證');
});

it('can see the comment preview', function () {
    $body = <<<'MARKDOWN'
    # Title

    This is a **comment**

    Show a list

    - item 1
    - item 2
    - item 3
    MARKDOWN;

    $response = postJson(route('comments.preview'), [
        'body' => $body,
    ])->assertOk();

    expect($response->json('html'))
        ->toContain('<p>Title</p>')
        ->toContain('<p>This is a <strong>comment</strong></p>')
        ->toContain('<ul>')
        ->toContain('<li>item 1</li>')
        ->toContain('<li>item 2</li>')
        ->toContain('<li>item 3</li>')
        ->toContain('</ul>');
});

it('can reply to another user\'s comment', function () {
    loginAsUser();

    $post = Post::factory()->create();
    $comment = Comment::factory()->create(['post_id' => $post->id]);

    postJson(route('posts.comments.store', $post->id), [
        'parent_id'    => $comment->id,
        'body'         => 'Hello World!',
        'captchaToken' => 'fake-captcha-response',
    ])
        ->assertCreated()
        ->assertJsonPath('comment.parent_id', $comment->id)
        ->assertJsonPath('toast.status', 'success')
        ->assertJsonPath('toast.message', '成功新增留言！');
});

it('shows an alert when the user tries to reply to a deleted post', function () {
    loginAsUser();

    $post = Post::factory()->create();
    $postId = $post->id;
    $post->delete();

    postJson(route('posts.comments.store', $postId), [
        'body'         => 'Hello World!',
        'captchaToken' => 'fake-captcha-response',
    ])
        ->assertNotFound()
        ->assertJsonPath('toast.status', 'danger')
        ->assertJsonPath('toast.message', '無法回覆！文章已被刪除！')
        ->assertJsonPath('redirect', route('posts.index'));

    $this->assertDatabaseCount('comments', 0);
});

it('will show alert, when user want to reply to deleted comment', function () {
    loginAsUser();

    $post = Post::factory()->create();
    $comment = Comment::factory()->create(['post_id' => $post->id]);
    $commentId = $comment->id;
    $comment->delete();

    postJson(route('posts.comments.store', $post->id), [
        'parent_id'    => $commentId,
        'body'         => 'Hello World!',
        'captchaToken' => 'fake-captcha-response',
    ])
        ->assertUnprocessable()
        ->assertJsonPath('errors.parent_id.0', '無法回覆！留言已被刪除！')
        ->assertJsonPath('toast.status', 'danger')
        ->assertJsonPath('toast.message', '無法回覆！留言已被刪除！');
});

test('users cannot leave a comment on behalf of another user', function () {
    $post = Post::factory()->create();
    $victim = User::factory()->create();
    $body = fake()->words(5, true);

    postJson(route('posts.comments.store', $post->id), [
        'user_id'      => $victim->id,
        'body'         => $body,
        'captchaToken' => 'fake-captcha-response',
    ])->assertCreated();

    $this->assertDatabaseHas('comments', ['body' => $body, 'user_id' => null]);
});

test('the message cannot be empty', function () {
    $post = Post::factory()->create();

    postJson(route('posts.comments.store', $post->id), [
        'body'         => '',
        'captchaToken' => 'fake-captcha-response',
    ])
        ->assertUnprocessable()
        ->assertJsonPath('errors.body.0', '請填寫留言內容');

    $this->assertDatabaseCount('comments', 0);
});

test('captcha verification failure prevents creating a comment', function () {
    Http::swap(new Factory);
    Http::preventStrayRequests();
    Http::fake(['https://challenges.cloudflare.com/*' => Http::response(['success' => false])]);

    $post = Post::factory()->create();

    postJson(route('posts.comments.store', $post->id), [
        'body'         => 'Valid comment body',
        'captchaToken' => 'invalid-token',
    ])
        ->assertUnprocessable()
        ->assertJsonPath('errors.captchaToken.0', '驗證失敗');

    $this->assertDatabaseCount('comments', 0);
});

it('rejects replying to a comment belonging to another post', function () {
    $post = Post::factory()->create();
    $otherPostComment = Comment::factory()->create();

    postJson(route('posts.comments.store', $post->id), [
        'parent_id'    => $otherPostComment->id,
        'body'         => 'Cross-post reply!',
        'captchaToken' => 'fake-captcha-response',
    ])
        ->assertUnprocessable()
        ->assertJsonPath('toast.status', 'danger')
        ->assertJsonPath('toast.message', '無法回覆！留言已被刪除！');

    $this->assertDatabaseMissing('comments', ['body' => 'Cross-post reply!']);
});

it('rejects replying to a child comment', function () {
    $post = Post::factory()->create();
    $parentComment = Comment::factory()->create(['post_id' => $post->id]);
    $childComment = Comment::factory()->create(['post_id' => $post->id, 'parent_id' => $parentComment->id]);

    postJson(route('posts.comments.store', $post->id), [
        'parent_id'    => $childComment->id,
        'body'         => 'Nested reply!',
        'captchaToken' => 'fake-captcha-response',
    ])
        ->assertUnprocessable()
        ->assertJsonPath('toast.status', 'danger')
        ->assertJsonPath('toast.message', '無法回覆！留言已被刪除！');

    $this->assertDatabaseMissing('comments', ['body' => 'Nested reply!']);
});

test('body validation errors do not call captcha verification', function () {
    $post = Post::factory()->create();

    postJson(route('posts.comments.store', $post->id), [
        'body'         => 'hi',
        'captchaToken' => 'fake-captcha-response',
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('body');

    Http::assertNothingSent();
});

test('rate limits authenticated users to 5 comments per minute and resets after decay', function () {
    $user = loginAsUser();
    $otherUser = User::factory()->create();
    $post = Post::factory()->create();

    foreach (range(1, 5) as $attempt) {
        postJson(route('posts.comments.store', $post->id), [
            'body'         => "Valid comment #{$attempt}",
            'captchaToken' => 'fake-captcha-response',
        ])->assertCreated();
    }

    postJson(route('posts.comments.store', $post->id), [
        'body'         => 'Blocked 6th comment',
        'captchaToken' => 'fake-captcha-response',
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('body');

    $this->assertDatabaseCount('comments', 5);
    Http::assertSentCount(5);

    loginAsUser($otherUser);
    postJson(route('posts.comments.store', $post->id), [
        'body'         => 'Comment from another user',
        'captchaToken' => 'fake-captcha-response',
    ])->assertCreated();

    $this->assertDatabaseCount('comments', 6);

    $this->travel(61)->seconds();
    loginAsUser($user);
    postJson(route('posts.comments.store', $post->id), [
        'body'         => 'Comment after rate limit decay',
        'captchaToken' => 'fake-captcha-response',
    ])->assertCreated();

    $this->assertDatabaseCount('comments', 7);
});

test('rate limits guest comments by IP to 5 per minute', function () {
    $post = Post::factory()->create();

    foreach (range(1, 5) as $attempt) {
        postJson(route('posts.comments.store', $post->id), [
            'body'         => "Guest comment #{$attempt}",
            'captchaToken' => 'fake-captcha-response',
        ])->assertCreated();
    }

    postJson(route('posts.comments.store', $post->id), [
        'body'         => 'Blocked guest comment',
        'captchaToken' => 'fake-captcha-response',
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('body');

    $this->assertDatabaseCount('comments', 5);
});

test('private post rejects comments from guests and non-authors without calling captcha', function () {
    $privatePost = Post::factory()->create(['is_private' => true]);

    postJson(route('posts.comments.store', $privatePost->id), [
        'body'         => 'Guest comment on private post',
        'captchaToken' => 'fake-captcha-response',
    ])->assertForbidden();

    loginAsUser();
    postJson(route('posts.comments.store', $privatePost->id), [
        'body'         => 'Other user comment on private post',
        'captchaToken' => 'fake-captcha-response',
    ])->assertForbidden();

    Http::assertNothingSent();
    $this->assertDatabaseCount('comments', 0);

    loginAsUser($privatePost->user_id);
    postJson(route('posts.comments.store', $privatePost->id), [
        'body'         => 'Author comment on private post',
        'captchaToken' => 'fake-captcha-response',
    ])->assertCreated();

    $this->assertDatabaseCount('comments', 1);
});

test('captcha connection timeout fails validation instead of crashing', function () {
    Http::swap(new Factory);
    Http::preventStrayRequests();
    Http::fake(['https://challenges.cloudflare.com/*' => fn () => throw new ConnectionException('timeout')]);

    $post = Post::factory()->create();

    postJson(route('posts.comments.store', $post->id), [
        'body'         => 'Valid comment body',
        'captchaToken' => 'fake-captcha-response',
    ])
        ->assertUnprocessable()
        ->assertJsonPath('errors.captchaToken.0', '驗證服務暫時無法使用，請稍後再試');

    $this->assertDatabaseCount('comments', 0);
});

test('comment preview allows empty body, rejects oversized body, and rate limits requests', function () {
    postJson(route('comments.preview'), ['body' => ''])
        ->assertOk()
        ->assertJsonPath('html', '');

    postJson(route('comments.preview'), ['body' => str_repeat('a', 2001)])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('body');

    foreach (range(1, 28) as $attempt) {
        postJson(route('comments.preview'), ['body' => "Preview #{$attempt}"])
            ->assertOk();
    }

    postJson(route('comments.preview'), ['body' => 'Preview #31'])
        ->assertTooManyRequests();
});
