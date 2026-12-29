<?php

use App\Models\Post;
use App\Models\User;
use App\Notifications\NewComment;
use Inertia\Testing\AssertableInertia as Assert;

use function Pest\Faker\fake;
use function Pest\Laravel\get;
use function Pest\Laravel\postJson;

test('guests cannot visit the notifications page', function () {
    get(route('notifications.index'))->assertRedirectToRoute('login');
});

test('you will receive a notification when there is a comment on your post', function () {
    Notification::fake();

    $post = Post::factory()->create();

    $user = User::factory()->create();

    $this->actingAs($user);

    postJson(route('posts.comments.store', $post->id), [
        'body'         => fake()->realText(100),
        'captchaToken' => 'fake-captcha-response',
    ])->assertCreated();

    $author = User::find($post->user_id);

    Notification::assertSentTo(
        [$author], NewComment::class
    );
});

test('you will see unread indicator when there is a comment on your post', function () {
    config()->set('queue.default', 'sync');

    $post = Post::factory()->create();

    $user = User::factory()->create();

    $this->actingAs($user);

    postJson(route('posts.comments.store', $post->id), [
        'body'         => fake()->realText(100),
        'captchaToken' => 'fake-captcha-response',
    ])->assertCreated();

    $author = User::find($post->user_id);

    expect($author->unreadNotifications->count())
        ->toBe(1);

    $this->actingAs($author);

    get(route('root'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('hasUnreadNotifications', true));

    get(route('notifications.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('notifications/index')
            ->has('notifications.data', 1)
            ->where('hasUnreadNotifications', false));
});

test('if you reply to your own post, there will be no notification', function () {
    Notification::fake();

    $post = Post::factory()->create();

    $author = User::find($post->user_id);

    $this->actingAs($author);

    postJson(route('posts.comments.store', $post->id), [
        'body'         => fake()->realText(100),
        'captchaToken' => 'fake-captcha-response',
    ])->assertCreated();

    Notification::assertNothingSent();
});

test('you can clear unread notifications if you visit the notification page', function () {
    config()->set('queue.default', 'sync');

    $post = Post::factory()->create();

    $user = User::factory()->create();

    $this->actingAs($user);

    postJson(route('posts.comments.store', $post->id), [
        'body'         => fake()->realText(100),
        'captchaToken' => 'fake-captcha-response',
    ])->assertCreated();

    $author = User::find($post->user_id);

    $this->actingAs($author);

    $comment = $post->comments->first();

    get(route('notifications.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('notifications/index')
            ->where('notifications.data.0.post_link', route('comments.show', ['id' => $comment->id])));

    $author->refresh();

    expect($author->unreadNotifications->count())
        ->toBe(0);
});
