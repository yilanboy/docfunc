<?php

use App\Models\Category;
use Inertia\Testing\AssertableInertia as Assert;

use function Pest\Laravel\get;

test('guest can visit category show page', function () {
    $category = Category::find(rand(1, 3));

    get(route('categories.show', ['id' => $category->id, 'name' => $category->name]))
        ->assertStatus(200)
        ->assertInertia(fn (Assert $page) => $page
            ->component('categories/Show')
            ->where('category.id', $category->id)
            ->where('category.name', $category->name));
});

test('visit category show page and url don\'t include slug', function () {
    $category = Category::find(rand(1, 3));

    get(route('categories.show', ['id' => $category->id]))
        ->assertRedirect(
            route('categories.show', [
                'id'   => $category->id,
                'name' => $category->name,
            ])
        );
});
