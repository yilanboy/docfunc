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

    $posts = collect();
    foreach (range(0, 4) as $i) {
        $post = Post::factory()->create([
            'user_id' => $author->id,
            'category_id' => $categories[$i % 3]->id,
            'title' => "技術實踐筆記 #{$i}：Bento 網格設計與效能優化",
            'body' => '<p>' . str_repeat('Laravel Livewire Bento 設計系統實踐與測試驗證。', 40) . '</p>',
            'is_private' => false,
            'created_at' => now()->subDays($i * 12),
        ]);
        $post->tags()->attach($tags->take(($i % 3) + 2)->pluck('id'));
        $posts->push($post);
    }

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
        'post_id' => $posts->first()->id,
        'body' => "這是一個很實用的技巧！\n\n```php\nreturn \$user->posts()->latest()->get();\n```",
    ]);
    Comment::factory()->create([
        'user_id' => $commenter->id,
        'post_id' => $posts->first()->id,
        'parent_id' => $rootComment->id,
        'body' => '感謝分享，排版看起來非常清爽！',
    ]);

    loginAsUser($author);

    $activeTabText = "document.querySelector('nav[aria-label=\"個人頁面\"] a[aria-current=\"page\"]')?.textContent.trim()";

    $page = $this->visit(route('users.show', ['id' => $author->id]))->resize(1280, 800);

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

    // Switch year pill to previous year (triggers Livewire update + ?year= URL parameter)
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
    $postPage = $this->visit($posts->first()->link_with_slug)->resize(1280, 800);

    $postPage
        ->assertNoJavaScriptErrors()
        ->assertSee('這是一個很實用的技巧！')
        ->click('1 則回覆')
        ->waitForText('感謝分享，排版看起來非常清爽！');
});
