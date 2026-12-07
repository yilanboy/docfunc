<?php

use App\Models\Comment;
use App\Models\Post;
use App\Models\User;
use Illuminate\Http\Client\Factory;
use Illuminate\Support\Facades\Http;

use function Pest\Faker\fake;
use function Pest\Laravel\get;

test('non-logged-in users can leave an anonymous comment', function () {
    $post = Post::factory()->create();

    $body = fake()->words(5, true);

    Livewire::test('comments.create-modal', ['postId' => $post->id])
        ->set('form.body', $body)
        ->set('captchaToken', 'fake-captcha-response')
        ->call('save')
        ->assertDispatched('create-comment-in-root-list')
        ->assertDispatched('toast',
            status: 'success',
            message: '成功新增留言！',
        );

    $this->assertDatabaseHas('comments', [
        'body' => $body,
    ]);

    get($post->link_with_slug)
        ->assertSee($body);
});

test('logged-in users can leave a comment', function () {
    $this->actingAs(User::factory()->create());

    $post = Post::factory()->create();

    $body = fake()->words(5, true);

    Livewire::test('comments.create-modal', ['postId' => $post->id])
        ->set('form.body', $body)
        ->set('captchaToken', 'fake-captcha-response')
        ->call('save')
        ->assertDispatched('create-comment-in-root-list')
        ->assertDispatched('toast',
            status: 'success',
            message: '成功新增留言！',
        );

    $this->assertDatabaseHas('comments', [
        'body' => $body,
    ]);

    get($post->link_with_slug)
        ->assertSee($body);
});

test('the message must be at least 5 characters long', function () {
    $post = Post::factory()->create();

    $body = str()->random(4);

    Livewire::test('comments.create-modal', ['postId' => $post->id])
        ->set('form.body', $body)
        ->set('captchaToken', 'fake-captcha-response')
        ->call('save')
        ->assertHasErrors(['form.body' => 'min:5'])
        ->assertSeeText('留言內容至少 5 個字元');
});

test('the message must be less than 2000 characters', function () {
    $post = Post::factory()->create();

    $body = str()->random(2001);

    Livewire::test('comments.create-modal', ['postId' => $post->id])
        ->set('form.body', $body)
        ->set('captchaToken', 'fake-captcha-response')
        ->call('save')
        ->assertHasErrors(['form.body' => 'max:2000'])
        ->assertSeeText('留言內容最多 2000 個字元');
});

test('the message must have the captcha token', function () {
    $post = Post::factory()->create();

    $body = fake()->words(5, true);

    Livewire::test('comments.create-modal', ['postId' => $post->id])
        ->set('form.body', $body)
        ->call('save')
        ->assertHasErrors()
        ->assertSeeText('未完成驗證');
});

it('can see the comment preview', function () {
    $this->actingAs(User::factory()->create());

    $post = Post::factory()->create();

    $body = <<<'MARKDOWN'
    # Title

    This is a **comment**

    Show a list

    - item 1
    - item 2
    - item 3
    MARKDOWN;

    Livewire::test('comments.create-modal', ['postId' => $post->id])
        ->set('form.body', $body)
        ->set('captchaToken', 'fake-captcha-response')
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

it('can reply to another user\'s comment', function () {
    $this->actingAs(User::factory()->create());

    $post = Post::factory()->create();
    $comment = Comment::factory()->create(['post_id' => $post->id]);

    Livewire::test('comments.create-modal', ['postId' => $post->id])
        ->set('form.parent_id', $comment->id)
        ->set('form.body', 'Hello World!')
        ->set('captchaToken', 'fake-captcha-response')
        ->call('save')
        ->assertDispatched('create-comment-in-comment-'.$comment->id.'-children-list')
        ->assertDispatched('toast',
            status: 'success',
            message: '成功新增留言！',
        );
});

it('shows an alert when the user tries to reply to a deleted post', function () {
    $this->actingAs(User::factory()->create());

    $post = Post::factory()->create();
    $postId = $post->id;

    $post->delete();

    Livewire::test('comments.create-modal', ['postId' => $postId])
        ->set('form.body', 'Hello World!')
        ->set('captchaToken', 'fake-captcha-response')
        ->call('save')
        ->assertDispatched(event: 'toast', status: 'danger', message: '無法回覆！文章已被刪除！');
});

it('will show alert, when user want to reply to deleted comment', function () {
    $this->actingAs(User::factory()->create());

    $post = Post::factory()->create();
    $comment = Comment::factory()->create(['post_id' => $post->id]);
    $commentId = $comment->id;

    $comment->delete();

    Livewire::test('comments.create-modal', ['postId' => $post->id])
        ->set('form.parent_id', $comment->id)
        ->set('form.body', 'Hello World!')
        ->set('captchaToken', 'fake-captcha-response')
        ->call('save', parentId: $commentId)
        ->assertDispatched(event: 'toast', status: 'danger', message: '無法回覆！留言已被刪除！');
});

test('users cannot leave a comment on behalf of another user', function () {
    $post = Post::factory()->create();
    $victim = User::factory()->create();
    $body = fake()->words(5, true);

    Livewire::test('comments.create-modal', ['postId' => $post->id])
        ->set('form.user_id', $victim->id)
        ->set('form.body', $body)
        ->set('captchaToken', 'fake-captcha-response')
        ->call('save');

    $this->assertDatabaseHas('comments', ['body' => $body, 'user_id' => null]);
});

test('the message cannot be empty', function () {
    $post = Post::factory()->create();

    Livewire::test('comments.create-modal', ['postId' => $post->id])
        ->set('form.body', '')
        ->set('captchaToken', 'fake-captcha-response')
        ->call('save')
        ->assertHasErrors(['form.body' => 'required'])
        ->assertSeeText('請填寫留言內容');

    $this->assertDatabaseCount('comments', 0);
});

test('captcha verification failure prevents creating a comment', function () {
    Http::swap(new Factory);
    Http::preventStrayRequests();
    Http::fake(['https://challenges.cloudflare.com/*' => Http::response(['success' => false])]);

    $post = Post::factory()->create();

    Livewire::test('comments.create-modal', ['postId' => $post->id])
        ->set('form.body', 'Valid comment body')
        ->set('captchaToken', 'invalid-token')
        ->call('save')
        ->assertHasErrors(['captchaToken'])
        ->assertSeeText('驗證失敗');

    $this->assertDatabaseCount('comments', 0);
});

it('rejects replying to a comment belonging to another post', function () {
    $post = Post::factory()->create();
    $otherPostComment = Comment::factory()->create();

    Livewire::test('comments.create-modal', ['postId' => $post->id])
        ->set('form.parent_id', $otherPostComment->id)
        ->set('form.body', 'Cross-post reply!')
        ->set('captchaToken', 'fake-captcha-response')
        ->call('save')
        ->assertDispatched(event: 'toast', status: 'danger', message: '無法回覆！留言已被刪除！');

    $this->assertDatabaseMissing('comments', ['body' => 'Cross-post reply!']);
});

it('rejects replying to a child comment', function () {
    $post = Post::factory()->create();
    $parentComment = Comment::factory()->create(['post_id' => $post->id]);
    $childComment = Comment::factory()->create(['post_id' => $post->id, 'parent_id' => $parentComment->id]);

    Livewire::test('comments.create-modal', ['postId' => $post->id])
        ->set('form.parent_id', $childComment->id)
        ->set('form.body', 'Nested reply!')
        ->set('captchaToken', 'fake-captcha-response')
        ->call('save')
        ->assertDispatched(event: 'toast', status: 'danger', message: '無法回覆！留言已被刪除！');

    $this->assertDatabaseMissing('comments', ['body' => 'Nested reply!']);
});

it('redirects to posts index when trying to comment on a deleted post', function () {
    $post = Post::factory()->create();
    $postId = $post->id;
    $post->delete();

    Livewire::test('comments.create-modal', ['postId' => $postId])
        ->set('form.body', 'Hello World!')
        ->set('captchaToken', 'fake-captcha-response')
        ->call('save')
        ->assertRedirect(route('posts.index'));

    $this->assertDatabaseCount('comments', 0);
});

it('resets form body, parent id, captcha token, and preview state after saving', function () {
    $post = Post::factory()->create();
    $parentComment = Comment::factory()->create(['post_id' => $post->id]);

    Livewire::test('comments.create-modal', ['postId' => $post->id])
        ->set('form.parent_id', $parentComment->id)
        ->set('form.body', 'Reply body content')
        ->set('isPreviewEnabled', true)
        ->set('captchaToken', 'fake-captcha-response')
        ->call('save')
        ->assertSet('form.body', '')
        ->assertSet('form.parent_id', null)
        ->assertSet('captchaToken', '')
        ->assertSet('isPreviewEnabled', false);
});

test('body validation errors do not call captcha verification', function () {
    $post = Post::factory()->create();

    Livewire::test('comments.create-modal', ['postId' => $post->id])
        ->set('form.body', 'hi')
        ->set('captchaToken', 'fake-captcha-response')
        ->call('save')
        ->assertHasErrors(['form.body' => 'min:5']);

    Http::assertNothingSent();
});

test('rate limits authenticated users to 5 comments per minute and resets after decay', function () {
    $user = loginAsUser();
    $otherUser = User::factory()->create();
    $post = Post::factory()->create();

    $component = Livewire::test('comments.create-modal', ['postId' => $post->id]);

    foreach (range(1, 5) as $attempt) {
        $component
            ->set('form.body', "Valid comment #{$attempt}")
            ->set('captchaToken', 'fake-captcha-response')
            ->call('save')
            ->assertHasNoErrors();
    }

    // 6th attempt within 60s is throttled before calling Turnstile.
    $component
        ->set('form.body', 'Blocked 6th comment')
        ->set('captchaToken', 'fake-captcha-response')
        ->call('save')
        ->assertHasErrors(['form.body'])
        ->assertSeeText('留言過於頻繁');

    $this->assertDatabaseCount('comments', 5);
    Http::assertSentCount(5);

    // Different user has an independent bucket.
    loginAsUser($otherUser);
    Livewire::test('comments.create-modal', ['postId' => $post->id])
        ->set('form.body', 'Comment from another user')
        ->set('captchaToken', 'fake-captcha-response')
        ->call('save')
        ->assertHasNoErrors();

    $this->assertDatabaseCount('comments', 6);

    // Original user can comment again after 60 seconds.
    $this->travel(61)->seconds();
    loginAsUser($user);
    Livewire::test('comments.create-modal', ['postId' => $post->id])
        ->set('form.body', 'Comment after rate limit decay')
        ->set('captchaToken', 'fake-captcha-response')
        ->call('save')
        ->assertHasNoErrors();

    $this->assertDatabaseCount('comments', 7);
});

test('rate limits guest comments by IP to 5 per minute', function () {
    $post = Post::factory()->create();
    $component = Livewire::test('comments.create-modal', ['postId' => $post->id]);

    foreach (range(1, 5) as $attempt) {
        $component
            ->set('form.body', "Guest comment #{$attempt}")
            ->set('captchaToken', 'fake-captcha-response')
            ->call('save')
            ->assertHasNoErrors();
    }

    $component
        ->set('form.body', 'Blocked guest comment')
        ->set('captchaToken', 'fake-captcha-response')
        ->call('save')
        ->assertHasErrors(['form.body'])
        ->assertSeeText('留言過於頻繁');

    $this->assertDatabaseCount('comments', 5);
});
