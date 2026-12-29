<?php

use App\Models\Category;
use App\Models\Comment;
use App\Models\Post;
use App\Models\Tag;
use App\Models\User;
use App\Services\UserProfileStatsService;
use Inertia\Testing\AssertableInertia as Assert;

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

        // Both guest and owner info-cards exclude private/deleted posts
        get(route('users.show', ['id' => $author->id]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('users/Show')
                ->where('stats.public_posts_count', 1)
                ->where('stats.posts_this_year_count', 1)
                ->where('stats.received_comments_count', 2)
                ->where('stats.sent_comments_count', 1)
                ->where('stats.total_words', 9)
                ->where('stats.frequent_tags', function (mixed $tags): bool {
                    if (! is_iterable($tags)) {
                        return false;
                    }

                    $names = [];
                    foreach ($tags as $tag) {
                        if (is_array($tag) && is_string($tag['name'] ?? null)) {
                            $names[] = $tag['name'];
                        }
                    }

                    return $names === ['LaravelVisibleTag'];
                }));

        $this->actingAs($author);
        get(route('users.show', ['id' => $author->id]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('users/Show')
                ->where('isOwner', true)
                ->where('stats.public_posts_count', 1)
                ->where('stats.frequent_tags', function (mixed $tags): bool {
                    if (! is_iterable($tags)) {
                        return false;
                    }

                    $names = [];
                    foreach ($tags as $tag) {
                        if (is_array($tag) && is_string($tag['name'] ?? null)) {
                            $names[] = $tag['name'];
                        }
                    }

                    return $names === ['LaravelVisibleTag'];
                }));
    });

    test('renders streamlined bento cards and zero-data empty states cleanly', function () {
        $newUser = User::factory()->create([
            'name'         => 'fresh_member',
            'introduction' => null,
        ]);

        get(route('users.show', ['id' => $newUser->id]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('users/Show')
                ->where('profileUser.name', 'fresh_member')
                ->where('profileUser.introduction', null)
                ->where('stats.public_posts_count', 0)
                ->where('stats.posts_this_year_count', 0)
                ->where('stats.received_comments_count', 0)
                ->where('stats.sent_comments_count', 0)
                ->where('stats.total_words', 0)
                ->where('stats.latest_activity_label', '尚無紀錄')
                ->has('stats.frequent_tags', 0));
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

        get(route('users.comments', ['id' => $commenter->id]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('users/Comments')
                ->has('comments.data', 1)
                ->where('comments.data.0.post_title', '公開文章標題')
                ->where('comments.data.0.rendered_body', fn (string $html) => str_contains($html, '公開文章上的留言內容')));

        $this->actingAs($thirdParty);
        get(route('users.comments', ['id' => $commenter->id]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('users/Comments')
                ->has('comments.data', 1)
                ->where('comments.data.0.post_title', '公開文章標題'));

        $this->actingAs($postOwner);
        get(route('users.comments', ['id' => $commenter->id]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('users/Comments')
                ->has('comments.data', 2)
                ->where('comments.data', function (mixed $items): bool {
                    if (! is_iterable($items)) {
                        return false;
                    }

                    foreach ($items as $item) {
                        if (is_array($item) && ($item['post_title'] ?? null) === '私密文章標題不應外洩') {
                            return true;
                        }
                    }

                    return false;
                }));
    });
});
