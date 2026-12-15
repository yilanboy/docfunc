<?php

use App\Models\Post;

test('user can search posts by title', function () {
    Post::factory()->create([
        'title' => 'this is a news',
        'excerpt' => 'this is a news excerpt',
    ]);

    $page = visit(route('posts.index'));

    $page
        ->click('#search-button')
        ->type('#search-box', 'news')
        ->assertSeeIn('#search-result', 'this is a news excerpt');
});

test('user can search posts by body', function () {
    Post::factory()->create([
        'title' => 'post title',
        'body' => 'this is a post body containing keyword',
    ]);

    $page = visit(route('posts.index'));

    $page->click('#search-button')->type('#search-box', 'keyword')->assertSeeIn('#search-result', 'post title');
});

test('user can see no result message if there are no results for the search query', function () {
    $page = visit(route('posts.index'));

    $page
        ->click('#search-button')
        ->type('#search-box', 'nonexistentkeyword')
        ->assertSeeIn('#search-result', '抱歉... 找不到 "')
        ->assertSeeIn('#search-result', 'nonexistentkeyword')
        ->assertSeeIn('#search-result', '" 的相關文章');
});

test('user cannot search private posts', function () {
    Post::factory()->create([
        'title' => 'secret private post',
        'body' => 'this is a secret body',
        'is_private' => true,
    ]);

    $page = visit(route('posts.index'));

    $page
        ->click('#search-button')
        ->type('#search-box', 'secret')
        ->assertSeeIn('#search-result', '抱歉... 找不到 "')
        ->assertSeeIn('#search-result', 'secret')
        ->assertSeeIn('#search-result', '" 的相關文章');
});

test('search results show at most 5 items in height with spacing and remain scrollable', function () {
    foreach (range(1, 7) as $index) {
        Post::factory()->create([
            'title' => "Scrollable search post {$index}",
            'excerpt' => "Scrollable search excerpt {$index}",
        ]);
    }

    $page = visit(route('posts.index'));

    $page
        ->click('#search-button')
        ->type('#search-box', 'Scrollable')
        ->assertSeeIn('#search-result', 'Scrollable search post 1')
        ->assertNoJavaScriptErrors();

    $metrics = $page->script(<<<'JS'
            () => {
                const ul = document.querySelector('#search-result ul');
                const items = ul ? Array.from(ul.querySelectorAll('li')) : [];

                if (!ul || items.length < 5) {
                    return null;
                }

                const expectedFiveHeight = items[4].offsetTop + items[4].offsetHeight - items[0].offsetTop;

                return {
                    itemCount: items.length,
                    clientHeight: ul.clientHeight,
                    scrollHeight: ul.scrollHeight,
                    expectedFiveHeight,
                    rowGap: parseFloat(getComputedStyle(ul).rowGap),
                };
            }
        JS);

    expect($metrics)->not->toBeNull();
    expect($metrics['itemCount'])->toBe(7);
    expect($metrics['scrollHeight'])->toBeGreaterThan($metrics['clientHeight']);
    expect(abs($metrics['clientHeight'] - $metrics['expectedFiveHeight']))->toBeLessThanOrEqual(2);
    expect($metrics['rowGap'])->toBeGreaterThan(0);
});

test('user can see search shortcut key on Mac', function () {
    $page = visit(route('posts.index'))->on()->macbook16();

    $shortcut = $page->script(<<<'JS'
            let kbd = document.querySelector('.os-search-shortcut');
            window.getComputedStyle(kbd, ':before').content;
        JS);

    expect($shortcut)->toBe('"⌘ K"');
})->onlyOnMac();

test('user can see search shortcut key on Windows', function () {
    $page = visit(route('posts.index'));

    $shortcut = $page->script(<<<'JS'
            let kbd = document.querySelector('.os-search-shortcut');
            window.getComputedStyle(kbd, ':before').content;
        JS);

    expect($shortcut)->toBe('"Ctrl K"');
})->onlyOnWindows();

test('user can see search shortcut key on Linux', function () {
    $page = visit(route('posts.index'));

    $shortcut = $page->script(<<<'JS'
            let kbd = document.querySelector('.os-search-shortcut');
            window.getComputedStyle(kbd, ':before').content;
        JS);

    expect($shortcut)->toBe('"Ctrl K"');
})->onlyOnLinux();

test('search modal covers full viewport when opened', function () {
    $page = visit(route('posts.index'));

    $page->click('#search-button')
        ->assertVisible('#search-box')
        ->assertNoJavaScriptErrors();

    $metrics = $page->script(<<<'JS'
        () => {
            const dialog = document.querySelector('[role="dialog"]');
            const rect = dialog?.getBoundingClientRect();

            return rect
                ? {
                    width: rect.width,
                    height: rect.height,
                    innerWidth: window.innerWidth,
                    innerHeight: window.innerHeight,
                }
                : null;
        }
    JS);

    expect($metrics)->not->toBeNull();
    expect($metrics['width'])->toBeGreaterThanOrEqual($metrics['innerWidth']);
    expect($metrics['height'])->toBeGreaterThanOrEqual($metrics['innerHeight']);
});
