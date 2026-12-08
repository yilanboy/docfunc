<?php

use App\Models\Category;
use App\Models\Comment;
use App\Models\Post;
use App\Models\Tag;
use App\Models\User;
use App\Services\UserProfileStatsService;
use Livewire\Livewire;

use function Pest\Laravel\get;

describe('user profile bento info cards', function () {
    test('excludes private and soft-deleted posts from public statistics', function () {
        $author = User::factory()->create([
            'name'         => 'bento_author',
            'introduction' => '專注於 Laravel 與系統架構。',
        ]);
        $otherUser = User::factory()->create();
        $category = Category::query()->first() ?? Category::factory()->create(['name' => '後端開發']);

        $publicTag = Tag::factory()->create(['name' => 'LaravelVisibleTag']);
        $privateTag = Tag::factory()->create(['name' => 'SecretHiddenTag']);

        $publicPost = Post::factory()->create([
            'user_id'     => $author->id,
            'category_id' => $category->id,
            'title'       => '公開代表作文章',
            'body'        => '<p>公開內容一二三四五</p>',
            'is_private'  => false,
            'created_at'  => now(),
        ]);
        $publicPost->tags()->attach($publicTag->id);

        $privatePost = Post::factory()->create([
            'user_id'     => $author->id,
            'category_id' => $category->id,
            'title'       => '私密草稿不應計入公開統計',
            'body'        => '<p>'.str_repeat('密', 12000).'</p>',
            'is_private'  => true,
            'created_at'  => now(),
        ]);
        $privatePost->tags()->attach($privateTag->id);

        $deletedPost = Post::factory()->create([
            'user_id'     => $author->id,
            'category_id' => $category->id,
            'title'       => '已刪除文章不應計入公開統計',
            'body'        => '<p>刪除內容</p>',
            'is_private'  => false,
            'created_at'  => now(),
        ]);
        $deletedPost->delete();

        Comment::factory()->create([
            'user_id' => $otherUser->id,
            'post_id' => $publicPost->id,
            'body'    => '公開留言',
        ]);
        Comment::factory()->create([
            'user_id' => $otherUser->id,
            'post_id' => $privatePost->id,
            'body'    => '私密文章留言',
        ]);
        Comment::factory()->create([
            'user_id' => $otherUser->id,
            'post_id' => $deletedPost->id,
            'body'    => '已刪除文章留言',
        ]);

        $othersPrivatePost = Post::factory()->create([
            'user_id'    => $otherUser->id,
            'is_private' => true,
        ]);
        Comment::factory()->create([
            'user_id' => $author->id,
            'post_id' => $publicPost->id,
            'body'    => '作者回覆公開文章',
        ]);
        Comment::factory()->create([
            'user_id' => $author->id,
            'post_id' => $othersPrivatePost->id,
            'body'    => '作者回覆他人私密文章',
        ]);

        $stats = app(UserProfileStatsService::class)->getStats($author);

        expect($stats['public_posts_count'])->toBe(1)
            ->and($stats['posts_this_year_count'])->toBe(1)
            ->and($stats['received_comments_count'])->toBe(2)
            ->and($stats['sent_comments_count'])->toBe(1)
            ->and($stats['total_words'])->toBe(9)
            ->and($stats['frequent_tags']->pluck('name')->all())->toBe(['LaravelVisibleTag']);

        // Both guest and owner info-cards exclude private/deleted posts and removed sections
        get(route('users.show', ['id' => $author->id]))
            ->assertOk()
            ->assertSeeText('LaravelVisibleTag')
            ->assertDontSeeText('私密草稿不應計入公開統計')
            ->assertDontSeeText('已刪除文章不應計入公開統計')
            ->assertDontSeeText('SecretHiddenTag')
            ->assertDontSeeText('寫作工作台')
            ->assertDontSeeText('成就徽章')
            ->assertDontSeeText('近一年創作活躍度')
            ->assertDontSeeText('熱門代表作');

        $this->actingAs($author);
        Livewire::test('pages::users.show', ['id' => $author->id])
            ->assertSeeText('LaravelVisibleTag')
            ->assertDontSeeText('寫作工作台')
            ->assertDontSeeText('成就徽章')
            ->assertDontSeeText('近一年創作活躍度')
            ->assertDontSeeText('熱門代表作')
            ->assertDontSeeText('私密草稿不應計入公開統計')
            ->assertDontSeeText('已刪除文章不應計入公開統計')
            ->assertDontSeeText('SecretHiddenTag');
    });

    test('renders streamlined bento cards and zero-data empty states cleanly', function () {
        $newUser = User::factory()->create([
            'name'         => 'fresh_member',
            'introduction' => null,
        ]);

        get(route('users.show', ['id' => $newUser->id]))
            ->assertOk()
            ->assertSeeText([
                'fresh_member',
                '關於作者',
                '這位作者很低調，目前還沒有留下個人簡介。',
                '文章總數',
                '今年創作',
                '獲得留言',
                '參與討論',
                '累計字數',
                '最近活躍',
                '各類文章分布',
                '常用標籤',
                '目前尚未標記任何標籤',
            ])
            ->assertDontSeeText([
                '已完成信箱驗證',
                '寫作工作台',
                '成就徽章',
                '近一年創作活躍度',
                '熱門代表作',
                '近期發布',
                '已公開發布文章',
                '公開文章收到的回覆',
                '送出的公開留言',
                '共 0 篇',
                'Top',
            ]);
    });

    test('users comments tab hides comments made on private posts from guests and non-owners', function () {
        $commenter = User::factory()->create();
        $postOwner = User::factory()->create();
        $thirdParty = User::factory()->create();

        $publicPost = Post::factory()->create([
            'user_id'    => $postOwner->id,
            'title'      => '公開文章標題',
            'is_private' => false,
        ]);
        $privatePost = Post::factory()->create([
            'user_id'    => $postOwner->id,
            'title'      => '私密文章標題不應外洩',
            'is_private' => true,
        ]);

        Comment::factory()->create([
            'user_id' => $commenter->id,
            'post_id' => $publicPost->id,
            'body'    => '公開文章上的留言內容',
        ]);
        Comment::factory()->create([
            'user_id' => $commenter->id,
            'post_id' => $privatePost->id,
            'body'    => '私密文章上的留言不應外洩',
        ]);

        Livewire::test('pages::users.comments', ['id' => $commenter->id])
            ->assertSeeText('公開文章標題')
            ->assertSeeText('公開文章上的留言內容')
            ->assertDontSeeText('私密文章標題不應外洩')
            ->assertDontSeeText('私密文章上的留言不應外洩');

        $this->actingAs($thirdParty);
        Livewire::test('pages::users.comments', ['id' => $commenter->id])
            ->assertDontSeeText('私密文章標題不應外洩')
            ->assertDontSeeText('私密文章上的留言不應外洩');

        $this->actingAs($postOwner);
        Livewire::test('pages::users.comments', ['id' => $commenter->id])
            ->assertSeeText('私密文章標題不應外洩')
            ->assertSeeText('私密文章上的留言不應外洩');
    });
});
