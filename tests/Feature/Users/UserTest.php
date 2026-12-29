<?php

use App\Models\Comment;
use App\Models\Post;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Sequence;
use Inertia\Testing\AssertableInertia as Assert;

use function Pest\Laravel\get;

describe('user', function () {
    test('guest can view user profile pages', function (string $routeName, string $component) {
        $user = User::factory()->create();

        get(route($routeName, ['id' => $user->id]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component($component));
    })->with([
        ['users.show', 'users/Show'],
        ['users.posts', 'users/Posts'],
        ['users.comments', 'users/Comments'],
    ]);

    test('user can view own profile pages', function (string $routeName, string $component) {
        $user = User::factory()->create();

        $this->actingAs($user);

        get(route($routeName, ['id' => $user->id]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component($component));
    })->with([
        ['users.show', 'users/Show'],
        ['users.posts', 'users/Posts'],
        ['users.comments', 'users/Comments'],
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
            ->assertInertia(fn (Assert $page) => $page
                ->component('users/Posts')
                ->where('postsByYear', function (mixed $groups): bool {
                    if (! is_iterable($groups)) {
                        return false;
                    }

                    $titles = [];
                    foreach ($groups as $group) {
                        if (! is_array($group) || ! is_iterable($group['posts'] ?? null)) {
                            continue;
                        }

                        foreach ($group['posts'] as $post) {
                            if (is_array($post) && is_string($post['title'] ?? null)) {
                                $titles[] = $post['title'];
                            }
                        }
                    }

                    return in_array('post 1', $titles, true)
                        && in_array('post 2', $titles, true)
                        && in_array('post 3', $titles, true);
                }));
    });

    test('user can see soft deleted post in posts page', function () {
        $post = Post::factory()->create();

        loginAsUser($post->user);

        $post->delete();

        get(route('users.posts', ['id' => $post->user->id]))
            ->assertSuccessful()
            ->assertInertia(fn (Assert $page) => $page
                ->component('users/Posts')
                ->where('postsByYear.0.posts.0.id', $post->id)
                ->where('postsByYear.0.posts.0.is_trashed', true));
    });

    test('guest can\'t see others soft deleted post in posts page', function () {
        $post = Post::factory()->create();

        $post->delete();

        get(route('users.posts', ['id' => $post->user->id]))
            ->assertSuccessful()
            ->assertInertia(fn (Assert $page) => $page
                ->component('users/Posts')
                ->has('postsByYear', 0));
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
            ->assertInertia(fn (Assert $page) => $page
                ->component('users/Comments')
                ->where('comments.data', function (mixed $items): bool {
                    if (! is_iterable($items)) {
                        return false;
                    }

                    $bodies = '';
                    foreach ($items as $item) {
                        if (is_array($item) && is_string($item['rendered_body'] ?? null)) {
                            $bodies .= ' '.$item['rendered_body'];
                        }
                    }

                    return str_contains($bodies, 'comment 1')
                        && str_contains($bodies, 'comment 2')
                        && str_contains($bodies, 'comment 3');
                }));
    });
});

test('others cannot see private posts in posts page', function () {
    $post = Post::factory()->create(['is_private' => true]);

    get(route('users.posts', ['id' => $post->user_id]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('users/Posts')
            ->has('postsByYear', 0));
});
