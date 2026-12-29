<?php

use App\Models\Comment;
use App\Models\Post;
use App\Models\Tag;
use App\Models\User;
use App\Services\FormatTransferService;
use Inertia\Testing\AssertableInertia as Assert;

use function Pest\Faker\fake;
use function Pest\Laravel\get;

describe('home page', function () {
    test('user can access the home page ', function () {
        get('/')->assertStatus(200);
    });

    test('posts index can be rendered', function () {
        $user = loginAsUser();

        Post::factory(10)->create([
            'category_id' => rand(1, 3),
            'user_id'     => $user->id,
        ]);

        get(route('posts.index'))
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->component('posts/Index')
                ->has('posts.data', 10)
                ->has('sidebar.popularTags')
                ->has('sidebar.links'));
    });

    it('will be redirected if the slug is not in the URL', function () {
        $post = Post::factory()->create([
            'slug' => fake()->word(),
        ]);

        get(route('posts.show', ['id' => $post->id]))
            ->assertRedirect();
    });

    test('category can filter posts', function () {
        Post::factory()->create([
            'title'       => 'this post belongs to category one',
            'category_id' => 1,
        ]);

        get(route('categories.show', ['id' => 1, 'name' => '日常分享']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('categories/Show')
                ->has('posts.data', 1));

        get(route('categories.show', ['id' => 2, 'name' => '程式技術']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('categories/Show')
                ->has('posts.data', 0));
    });

    test('tag can filter posts', function () {
        $tagOnePost = Post::factory()->create();

        $tagOneJsonString = Tag::query()
            ->where('id', 1)
            ->get()
            ->map(fn ($tag) => ['id' => $tag->id, 'value' => $tag->name])
            ->toJson(JSON_UNESCAPED_UNICODE);

        $tagOnePost->tags()->attach(
            app(FormatTransferService::class)->tagsJsonToTagIdsArray($tagOneJsonString)
        );

        get(route('tags.show', ['id' => 1]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('tags/Show')
                ->has('posts.data', 1));

        get(route('tags.show', ['id' => 2]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('tags/Show')
                ->has('posts.data', 0));
    });

    test('order query string filters correctly', function (string $queryString, string $title) {
        $user = User::factory()->create();

        Post::factory()->create([
            'title'      => 'this post is updated recently',
            'user_id'    => $user->id,
            'created_at' => now()->subDays(20),
            'updated_at' => now(),
        ]);

        Post::factory()->create([
            'title'      => 'this post is the latest',
            'user_id'    => $user->id,
            'created_at' => now()->subDays(10),
            'updated_at' => now()->subDays(5),
        ]);

        Post::factory()
            ->has(Comment::factory()->count(5))
            ->create([
                'title'      => 'this post has the most comments',
                'user_id'    => $user->id,
                'created_at' => now()->subDays(15),
                'updated_at' => now()->subDays(15),
            ]);

        get(route('posts.index', ['order' => $queryString]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('posts/Index')
                ->where('order', $queryString)
                ->where('posts.data.0.title', $title));
    })->with([
        ['latest', 'this post is the latest'],
        ['recent', 'this post is updated recently'],
        ['comment', 'this post has the most comments'],
    ]);

    test('user can change order', function (string $order, string $title) {
        $user = User::factory()->create();

        Post::factory()->create([
            'title'      => 'this post is updated recently',
            'user_id'    => $user->id,
            'created_at' => now()->subDays(20),
            'updated_at' => now(),
        ]);

        Post::factory()->create([
            'title'      => 'this post is the latest',
            'user_id'    => $user->id,
            'created_at' => now()->subDays(10),
            'updated_at' => now()->subDays(5),
        ]);

        Post::factory()
            ->has(Comment::factory()->count(5))
            ->create([
                'title'      => 'this post has the most comments',
                'user_id'    => $user->id,
                'created_at' => now()->subDays(15),
                'updated_at' => now()->subDays(15),
            ]);

        get(route('posts.index', ['order' => $order]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('posts/Index')
                ->where('order', $order)
                ->where('posts.data.0.title', $title));
    })->with([
        ['latest', 'this post is the latest'],
        ['recent', 'this post is updated recently'],
        ['comment', 'this post has the most comments'],
    ]);

    test('author can visit own private post', function () {
        $user = User::factory()->create();

        $post = Post::factory()->make([
            'user_id'    => $user->id,
            'is_private' => true,
        ]);

        $post->save();

        $this->actingAs($user)
            ->get($post->link_with_slug)
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->component('posts/Show')
                ->where('post.title', $post->title)
                ->where('post.body', $post->body)
                ->where('canManage', true));
    });

    test('the private post don\'t show in home page', function () {
        $post = Post::factory()->make([
            'is_private' => true,
        ]);

        $post->save();

        get(route('root'))
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page->has('posts.data', 0));

        get(route('posts.index'))
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page->has('posts.data', 0));
    });

    test('guest can\'t visit the private post', function () {
        $post = Post::factory()->make([
            'is_private' => true,
        ]);

        $post->save();

        get($post->link_with_slug)
            ->assertStatus(403);
    });

    test('user can\' visit the owner\'s private post', function () {
        $user = User::factory()->create();

        $post = Post::factory()->make([
            'is_private' => true,
        ]);

        $post->save();

        $this->actingAs($user)
            ->get($post->link_with_slug)
            ->assertStatus(403);
    });

    it('displays the cover image', function () {
        $post = Post::factory()->create();

        get($post->link_with_slug)
            ->assertStatus(200)
            ->assertSee($post->cover_image_url);
    });

    it('displays the default preview, assuming the preview is not set', function () {
        $post = Post::factory()->create([
            'cover_image_url' => '',
        ]);

        get($post->link_with_slug)
            ->assertStatus(200)
            ->assertSee('https://blobs.docfunc.com/share.webp');
    });

    test('not showing the cover image on top of the post', function () {
        $post = Post::factory()->create([
            'cover_image_url' => '',
        ]);

        get($post->link_with_slug)
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('posts/Show')
                ->where('post.cover_image_url', ''));
    });

    it('displays the cover image on top of the post', function () {
        $post = Post::factory()->create([
            'cover_image_url' => 'https://example.com/preview.jpg',
        ]);

        get($post->link_with_slug)
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('posts/Show')
                ->where('post.cover_image_url', 'https://example.com/preview.jpg'));
    });

    it('reset the page if order is changed', function () {
        Post::factory()->count(18)->create([
            'created_at' => now()->subDays(20),
            'updated_at' => now()->subDays(20),
        ]);

        $latestPost = Post::factory()->create([
            'title'      => 'Newest created post',
            'created_at' => now(),
            'updated_at' => now()->subDays(30),
        ]);

        $latestUpdatedPost = Post::factory()->create([
            'title'      => 'Newest updated post',
            'created_at' => now()->subDays(30),
            'updated_at' => now(),
        ]);

        get(route('posts.index', ['order' => 'latest']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('posts.meta.current_page', 1)
                ->where('posts.data.0.title', $latestPost->title));

        get(route('posts.index', ['order' => 'recent']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('posts.meta.current_page', 1)
                ->where('posts.data.0.title', $latestUpdatedPost->title));
    });

    it('shows revised date when post is substantially updated', function () {
        $post = Post::factory()->create([
            'created_at' => now()->subDays(5),
            'updated_at' => now()->subDays(2),
        ]);

        get($post->link_with_slug)
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('posts/Show')
                ->where('post.is_revised', true)
                ->where('post.updated_at_date', $post->updated_at->toDateString()));
    });

    it('does not show revised date when post is not substantially updated', function () {
        $post = Post::factory()->create([
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        get($post->link_with_slug)
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('posts/Show')
                ->where('post.is_revised', false));
    });
});
