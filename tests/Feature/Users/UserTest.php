<?php

use App\Models\Comment;
use App\Models\Post;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Sequence;

use function Pest\Laravel\get;

describe('user', function () {
    test('guest can view user profile pages', function (string $routeName) {
        $user = User::factory()->create();

        get(route($routeName, ['id' => $user->id]))
            ->assertOk();
    })->with([
        'users.show',
        'users.posts',
        'users.comments',
    ]);

    test('user can view own profile pages', function (string $routeName) {
        $user = User::factory()->create();

        $this->actingAs($user);

        get(route($routeName, ['id' => $user->id]))
            ->assertOk();
    })->with([
        'users.show',
        'users.posts',
        'users.comments',
    ]);

    test('user can see own posts in posts page', function () {
        $user = User::factory()
            ->has(Post::factory()->count(3)->state(
                new Sequence(
                    ['title' => 'post 1'],
                    ['title' => 'post 2'],
                    ['title' => 'post 3'],
                )
            ))
            ->create();

        $this->actingAs($user);

        get(route('users.posts', ['id' => $user->id]))
            ->assertOk()
            ->assertSeeText([
                'post 1',
                'post 2',
                'post 3',
            ]);
    });

    test('user can see soft deleted post in posts page', function () {
        $post = Post::factory()->create();

        loginAsUser($post->user);

        $post->delete();

        get(route('users.posts', ['id' => $post->user->id]))
            ->assertSuccessful()
            ->assertSeeText('已刪除');
    });

    test('guest can\'t see others soft deleted post in posts page', function () {
        $post = Post::factory()->create();

        $post->delete();

        get(route('users.posts', ['id' => $post->user->id]))
            ->assertSuccessful()
            ->assertDontSeeText('文章將於6天後刪除');
    });

    test('user can see own comments in comments page', function () {
        $user = User::factory()
            ->has(Comment::factory()->count(3)->state(
                new Sequence(
                    ['body' => 'comment 1'],
                    ['body' => 'comment 2'],
                    ['body' => 'comment 3'],
                )
            ))
            ->create();

        $this->actingAs($user);

        get(route('users.comments', ['id' => $user->id]))
            ->assertOk()
            ->assertSeeText([
                'comment 1',
                'comment 2',
                'comment 3',
            ]);
    });
});

test('others cannot see private posts in posts page', function () {
    $post = Post::factory()->create(['is_private' => true]);

    Livewire::test('pages::users.posts', ['id' => $post->user_id])
        ->assertDontSee($post->title);
});
