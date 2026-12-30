<?php

use App\Models\Category;
use App\Models\Comment;
use App\Models\Post;
use App\Models\Tag;
use App\Models\User;

test('user profile pages render cleanly and navigate via shared top nav across desktop and mobile', function () {
    $author = User::factory()->create([
        'name' => 'allen_bento',
        'introduction' => '熱愛 Laravel、Livewire 與簡潔介面設計的開發者，記錄日常技術筆記與系統實踐。',
        'created_at' => now()->subYears(2),
    ]);
    $commenter = User::factory()->create(['name' => 'visitor_dev']);

    $categories = Category::query()->take(3)->get();
    while ($categories->count() < 3) {
        $categories->push(Category::factory()->create());
    }

    $tags = collect([
        'Laravel',
        'Livewire',
        'Tailwind CSS',
        'PHP 8.5',
    ])->map(fn(string $name) => Tag::factory()->create(['name' => $name]));

    $posts = array_map(function (int $i) use ($author, $categories, $tags): Post {
        $post = Post::factory()->create([
            'user_id' => $author->id,
            'category_id' => $categories[$i % 3]->id,
            'title' => "技術實踐筆記 #{$i}：Bento 網格設計與效能優化",
            'body' => '<p>'.str_repeat('Laravel Livewire Bento 設計系統實踐與測試驗證。', 40).'</p>',
            'is_private' => false,
            'created_at' => now()->subDays($i * 12),
        ]);
        $post->tags()->attach($tags->take(($i % 3) + 2)->pluck('id'));

        return $post;
    }, range(0, 4));

    Post::factory()->create([
        'user_id' => $author->id,
        'category_id' => $categories[0]->id,
        'title' => '去年的技術回顧文章',
        'is_private' => false,
        'created_at' => now()->subYear(),
    ]);
    Post::factory()->create([
        'user_id' => $author->id,
        'category_id' => $categories[1]->id,
        'title' => '未公開草稿筆記',
        'is_private' => true,
        'created_at' => now()->subDay(),
    ]);
    $trashedPost = Post::factory()->create([
        'user_id' => $author->id,
        'category_id' => $categories[2]->id,
        'title' => '暫時刪除的文章',
        'is_private' => false,
        'created_at' => now()->subDays(2),
    ]);
    $trashedPost->delete();

    $rootComment = Comment::factory()->create([
        'user_id' => $author->id,
        'post_id' => $posts[0]->id,
        'body' => "這是一個很實用的技巧！\n\n```php\nreturn \$user->posts()->latest()->get();\n```",
    ]);
    Comment::factory()->create([
        'user_id' => $commenter->id,
        'post_id' => $posts[0]->id,
        'parent_id' => $rootComment->id,
        'body' => '感謝分享，排版看起來非常清爽！',
    ]);

    loginAsUser($author);

    $activeTabText = "document.querySelector('nav[aria-label=\"個人頁面\"] a[aria-current=\"page\"]')?.textContent.trim()";

    $page = visit(route('users.show', ['id' => $author->id]))->resize(1280, 800);

    $page->assertNoJavaScriptErrors()->assertSee('allen_bento')->assertSee('各類文章分布')->assertSee('常用標籤');

    expect($page->script($activeTabText))->toBe('個人資訊');

    // Navigate to posts page via top nav
    $page
        ->click('nav[aria-label="個人頁面"] >> text=發布文章')
        ->assertSee('技術實踐筆記 #0：Bento 網格設計與效能優化')
        ->assertSee('未公開')
        ->assertSee('已刪除')
        ->assertNoJavaScriptErrors();
    expect($page->script($activeTabText))->toBe('發布文章');

    // Switch year pill to previous year (updates ?year= URL parameter)
    $lastYear = (string) now()->subYear()->year;
    $page->click($lastYear)->assertSee('去年的技術回顧文章')->assertNoJavaScriptErrors();
    expect($page->script($activeTabText))->toBe('發布文章');

    // Mobile overflow check on posts page
    $page->resize(390, 844);
    $mobilePostsOverflow = $page->script('document.documentElement.scrollWidth > document.documentElement.clientWidth');
    expect($mobilePostsOverflow)->toBeFalse();

    // Navigate to comments page via top nav on desktop
    $page
        ->resize(1280, 800)
        ->click('nav[aria-label="個人頁面"] >> text=留言紀錄')
        ->assertSee('技術實踐筆記 #0：Bento 網格設計與效能優化')
        ->assertSee('這是一個很實用的技巧！')
        ->assertNoJavaScriptErrors();
    expect($page->script($activeTabText))->toBe('留言紀錄');

    // Navigate back to info page
    $page->click('nav[aria-label="個人頁面"] >> text=個人資訊')->assertSee('各類文章分布')->assertNoJavaScriptErrors();
    expect($page->script($activeTabText))->toBe('個人資訊');

    // Visit post page to inspect unified site-wide comment cards
    $postPage = visit($posts[0]->link_with_slug)->resize(1280, 800);

    $postPage
        ->assertNoJavaScriptErrors()
        ->assertSee('這是一個很實用的技巧！')
        ->click('1 則回覆')
        ->waitForText('感謝分享，排版看起來非常清爽！');
});

test('year tabs support edge fade, desktop chevrons with hover anti-misclick, and keyboard skipping', function () {
    $author = User::factory()->create(['name' => 'archive_author']);
    $category = Category::factory()->create();

    foreach (range(0, 14) as $yearsAgo) {
        Post::factory()->create([
            'user_id' => $author->id,
            'category_id' => $category->id,
            'title' => "年度文章 {$yearsAgo}",
            'is_private' => false,
            'created_at' => now()->subYears($yearsAgo)->startOfYear()->addDays(10),
        ]);
    }

    $readState = <<<'JS'
        (() => {
            const scroller = document.querySelector('.year-tabs-scroller');
            const prev = document.querySelector('[data-scroll-tabs="prev"]');
            const next = document.querySelector('[data-scroll-tabs="next"]');
            const scrollerStyle = getComputedStyle(scroller);
            const prevStyle = getComputedStyle(prev);
            const nextStyle = getComputedStyle(next);

            return {
                scrollLeft: scroller.scrollLeft,
                maxScroll: scroller.scrollWidth - scroller.clientWidth,
                scrollPaddingInlineStart: scrollerStyle.scrollPaddingInlineStart,
                fadeLeft: scrollerStyle.getPropertyValue('--year-tabs-fade-left').trim(),
                fadeRight: scrollerStyle.getPropertyValue('--year-tabs-fade-right').trim(),
                prevTabIndex: prev.getAttribute('tabindex'),
                nextTabIndex: next.getAttribute('tabindex'),
                prevOpacity: parseFloat(prevStyle.opacity),
                prevPointerEvents: prevStyle.pointerEvents,
                nextOpacity: parseFloat(nextStyle.opacity),
                nextPointerEvents: nextStyle.pointerEvents,
                nextCursor: nextStyle.cursor,
                activeYear: document.querySelector('.year-tabs-scroller [role="tab"][aria-selected="true"]')?.textContent.trim().split(/\s+/)[0] ?? null,
            };
        })()
        JS;

    $page = visit(route('users.posts', ['id' => $author->id]))->resize(1024, 800);
    $page->assertNoSmoke();

    $initial = $page->script($readState);
    expect($initial['maxScroll'])->toBeGreaterThan(0);
    expect($initial['prevTabIndex'])->toBe('-1');
    expect($initial['nextTabIndex'])->toBe('-1');
    expect($initial['scrollPaddingInlineStart'])->toBe('48px');
    expect($initial['fadeLeft'])->toBe('0px');
    expect((float) $initial['fadeRight'])->toBeGreaterThan(0);
    expect((float) $initial['prevOpacity'])->toBe(0.0);
    expect($initial['prevPointerEvents'])->toBe('none');
    expect((float) $initial['nextOpacity'])->toBe(1.0);
    expect($initial['nextPointerEvents'])->toBe('auto');

    $activeYearBefore = $initial['activeYear'];

    // Scroll to the middle
    $page->script(<<<'JS'
        (() => {
            const scroller = document.querySelector('.year-tabs-scroller');
            scroller.scrollLeft = Math.round((scroller.scrollWidth - scroller.clientWidth) / 2);
        })()
        JS);
    $page->wait(0.25);

    $middle = $page->script($readState);
    expect($middle['scrollLeft'])->toBeGreaterThan(0);
    expect((float) $middle['fadeLeft'])->toBeGreaterThan(0);
    expect((float) $middle['fadeRight'])->toBeGreaterThan(0);
    expect($middle['prevPointerEvents'])->toBe('auto');
    expect($middle['nextPointerEvents'])->toBe('auto');
    expect((float) $middle['prevOpacity'])->toBe(1.0);
    expect((float) $middle['nextOpacity'])->toBe(1.0);

    // Hover next button and click until reaching the end, keeping pointer hovered
    $page->hover('[data-scroll-tabs="next"]');
    $page->script(<<<'JS'
        (() => {
            const scroller = document.querySelector('.year-tabs-scroller');
            scroller.scrollLeft = scroller.scrollWidth;
        })()
        JS);
    $page->wait(0.25);

    $atEndHovered = $page->script($readState);
    expect($atEndHovered['scrollLeft'])->toBeGreaterThanOrEqual($atEndHovered['maxScroll'] - 1);
    expect($atEndHovered['nextPointerEvents'])->toBe('auto');
    expect($atEndHovered['nextOpacity'])->toBeGreaterThan(0.1);
    expect($atEndHovered['nextOpacity'])->toBeLessThan(0.6);
    expect($atEndHovered['nextCursor'])->toBe('not-allowed');

    // Clicking while hovered at end must not misclick a year pill underneath
    $page->click('[data-scroll-tabs="next"]');
    $afterMisclickGuard = $page->script($readState);
    expect($afterMisclickGuard['activeYear'])->toBe($activeYearBefore);

    // Move pointer away: next button dismisses cleanly
    $page->hover('nav[aria-label="個人頁面"]');
    $page->wait(0.25);

    $atEndUnhovered = $page->script($readState);
    expect($atEndUnhovered['nextPointerEvents'])->toBe('none');
    expect((float) $atEndUnhovered['nextOpacity'])->toBe(0.0);

    // Verify non-overflowing user shows no fades and disables both chevrons
    $smallAuthor = User::factory()->create(['name' => 'two_year_author']);
    foreach ([0, 1] as $yearsAgo) {
        Post::factory()->create([
            'user_id' => $smallAuthor->id,
            'category_id' => $category->id,
            'title' => "少數年份文章 {$yearsAgo}",
            'is_private' => false,
            'created_at' => now()->subYears($yearsAgo)->startOfYear()->addDays(10),
        ]);
    }

    $smallPage = visit(route('users.posts', ['id' => $smallAuthor->id]))->resize(1280, 800);
    $smallPage->assertNoSmoke();

    $nonOverflow = $smallPage->script($readState);
    expect($nonOverflow['maxScroll'])->toBe(0);
    expect($nonOverflow['fadeLeft'])->toBe('0px');
    expect($nonOverflow['fadeRight'])->toBe('0px');
    expect($nonOverflow['prevPointerEvents'])->toBe('none');
    expect($nonOverflow['nextPointerEvents'])->toBe('none');
    expect((float) $nonOverflow['prevOpacity'])->toBe(0.0);
    expect((float) $nonOverflow['nextOpacity'])->toBe(0.0);
});
