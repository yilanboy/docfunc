<?php

use App\Models\Tag;
use Inertia\Testing\AssertableInertia as Assert;

use function Pest\Laravel\get;

test('guest can visit tag show page', function () {
    $tag = Tag::all()->random();

    get(route('tags.show', ['id' => $tag->id]))
        ->assertSuccessful()
        ->assertSee($tag->name)
        ->assertInertia(fn (Assert $page) => $page
            ->component('posts/Index')
            ->where('tag.id', $tag->id)
            ->where('tag.name', $tag->name));
});

it('can get all tags')
    ->getJson('api/tags')
    ->assertStatus(200);
