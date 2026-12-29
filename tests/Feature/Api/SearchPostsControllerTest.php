<?php

declare(strict_types=1);

use App\Models\Post;

use function Pest\Laravel\getJson;

test('search returns empty array when query is shorter than 2 characters', function () {
    Post::factory()->create(['title' => 'Laravel Guide', 'is_private' => false]);

    getJson(route('api.posts.search', ['q' => 'L']))
        ->assertOk()
        ->assertExactJson([]);
});

test('search returns matching public posts and excludes private posts', function () {
    $publicPost = Post::factory()->create([
        'title'      => 'Unique Laravel Inertia Post',
        'excerpt'    => 'A helpful guide',
        'is_private' => false,
    ]);

    Post::factory()->create([
        'title'      => 'Unique Laravel Secret Post',
        'is_private' => true,
    ]);

    getJson(route('api.posts.search', ['q' => 'Unique Laravel']))
        ->assertOk()
        ->assertJsonCount(1)
        ->assertJsonFragment([
            'id'             => $publicPost->id,
            'title'          => $publicPost->title,
            'excerpt'        => $publicPost->excerpt,
            'link_with_slug' => $publicPost->link_with_slug,
        ]);
});
