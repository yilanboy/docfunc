<?php

use App\Models\Category;
use App\Models\Post;
use App\Models\Tag;

it('displays the app name and passes smoke check on public routes', function () {
    $post = Post::factory()->create();
    $category = Category::query()->first() ?? Category::factory()->create();
    $tag = Tag::query()->first() ?? Tag::factory()->create();

    visit('/')
        ->assertSee(config('app.name'))
        ->assertNoSmoke();

    visit(route('posts.index'))->assertNoSmoke();
    visit($post->link_with_slug)->assertNoSmoke();
    visit($category->link_with_name)->assertNoSmoke();
    visit(route('tags.show', ['id' => $tag->id]))->assertNoSmoke();
    visit(route('login'))->assertNoSmoke();
    visit(route('password.request'))->assertNoSmoke();
    visit(route('users.show', ['id' => $post->user_id]))->assertNoSmoke();
    visit(route('users.posts', ['id' => $post->user_id]))->assertNoSmoke();
    visit(route('users.comments', ['id' => $post->user_id]))->assertNoSmoke();
});

it('passes smoke check on authenticated routes', function () {
    $user = loginAsUser();

    visit(route('posts.create'))->assertNoSmoke();
    visit(route('notifications.index'))->assertNoSmoke();
    visit(route('settings.users.edit', ['id' => $user->id]))->assertNoSmoke();
    visit(route('settings.users.password.edit', ['id' => $user->id]))->assertNoSmoke();
    visit(route('settings.users.passkeys.edit', ['id' => $user->id]))->assertNoSmoke();
    visit(route('settings.users.destroy', ['id' => $user->id]))->assertNoSmoke();
});
