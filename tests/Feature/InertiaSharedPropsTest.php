<?php

declare(strict_types=1);

use Inertia\Testing\AssertableInertia as Assert;

use function Pest\Laravel\get;

test('shares assetUrl without trailing slash when app.asset_url is configured', function () {
    config(['app.asset_url' => 'https://assets.docfunc.com/']);

    get(route('root'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('assetUrl', 'https://assets.docfunc.com'));
});

test('shares empty string for assetUrl when app.asset_url is null', function () {
    config(['app.asset_url' => null]);

    get(route('root'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('assetUrl', ''));
});
