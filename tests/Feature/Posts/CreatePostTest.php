<?php

use App\Models\Category;
use App\Models\Post;
use App\Models\Tag;
use App\Models\User;
use App\Services\ContentService;
use Illuminate\Support\Facades\Cache;
use Inertia\Testing\AssertableInertia as Assert;

use function Pest\Laravel\get;
use function Pest\Laravel\post;
use function Pest\Laravel\postJson;

describe('create post', function () {
    test('guest cannot visit create post page', function () {
        get(route('posts.create'))
            ->assertStatus(302)
            ->assertRedirect(route('login'));
    });

    test('authenticated user can visit create post page', function () {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('posts.create'))
            ->assertSuccessful()
            ->assertInertia(fn (Assert $page) => $page
                ->component('posts/create')
                ->has('categories')
                ->has('draft'));
    });

    test('authenticated user can create post', function ($categoryId) {
        $user = loginAsUser();

        $title = str()->random(4);
        $body = str()->random(500);
        $privateStatus = (bool) rand(0, 1);

        $tagCollection = Tag::factory()->count(3)->create();

        $tagsJson = $tagCollection
            ->map(fn ($item) => ['id' => $item->id, 'name' => $item->name])
            ->toJson();

        $contentService = app(ContentService::class);

        post(route('posts.store'), [
            'title'       => $title,
            'category_id' => $categoryId,
            'tags'        => $tagsJson,
            'body'        => $body,
            'is_private'  => $privateStatus,
        ])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('posts.show', [
                'id'   => 1,
                'slug' => $contentService->getSlug($title),
            ]))
            ->assertSessionHas('toast', [
                'status'  => 'success',
                'message' => '成功新增文章！',
            ]);

        $post = Post::latest()->first();

        $tagIdsArray = $tagCollection
            ->map(fn ($item) => $item->id)
            ->all();

        expect(Cache::has('auto_save_user_'.$user->id.'_create_post'))->toBeFalse()
            ->and($post)
            ->title->toBe($title)
            ->body->toBe($body)
            ->category_id->toBe($categoryId)
            ->user_id->toBe($user->id)
            ->slug->toBe($contentService->getSlug($title))
            ->excerpt->toBe($contentService->getExcerpt($body))
            ->is_private->toBe($privateStatus)
            ->and($post->tags->pluck('id')->toArray())->toBe($tagIdsArray);
    })->with('defaultCategoryIds');

    test('title at least 4 characters', function () {
        loginAsUser();

        post(route('posts.store'), [
            'title'       => str()->random(3),
            'category_id' => Category::pluck('id')->random(),
            'body'        => str()->random(500),
        ])
            ->assertSessionHasErrors('title');
    });

    test('title at most 50 characters', function () {
        loginAsUser();

        post(route('posts.store'), [
            'title'       => str()->random(51),
            'category_id' => Category::pluck('id')->random(),
            'body'        => str()->random(500),
        ])
            ->assertSessionHasErrors('title');
    });

    test('body at least 500 characters', function () {
        loginAsUser();

        post(route('posts.store'), [
            'title'       => str()->random(4),
            'category_id' => Category::pluck('id')->random(),
            'body'        => str()->random(499),
        ])
            ->assertSessionHasErrors('body');
    });

    test('body at most 20000 characters', function () {
        loginAsUser();

        post(route('posts.store'), [
            'title'       => str()->random(4),
            'category_id' => Category::pluck('id')->random(),
            'body'        => str()->random(20001),
        ])
            ->assertSessionHasErrors('body');
    });

    it('can auto save the post to cache', function () {
        $user = loginAsUser();

        $autoSaveKey = 'auto_save_user_'.$user->id.'_create_post';
        Cache::forget($autoSaveKey);

        expect(Cache::has($autoSaveKey))->toBeFalse();

        $title = str()->random(4);
        $categoryId = Category::pluck('id')->random();
        $tags = Tag::inRandomOrder()
            ->limit(5)
            ->get()
            ->map(fn ($tag) => ['id' => $tag->id, 'value' => $tag->name])
            ->toJson(JSON_UNESCAPED_UNICODE);
        $body = str()->random(500);

        postJson(route('posts.draft.save'), [
            'category_id'     => $categoryId,
            'is_private'      => false,
            'cover_image_url' => null,
            'title'           => $title,
            'tags'            => $tags,
            'body'            => $body,
        ])->assertOk()->assertJson(['saved' => true]);

        expect(Cache::has($autoSaveKey))
            ->toBeTrue()
            ->and(json_decode(Cache::get($autoSaveKey), true))
            ->toBe([
                'category_id'     => $categoryId,
                'is_private'      => false,
                'cover_image_url' => null,
                'title'           => $title,
                'tags'            => $tags,
                'body'            => $body,
            ]);
    });

    it('can get data from cache', function () {
        $user = loginAsUser();

        $autoSaveKey = 'auto_save_user_'.$user->id.'_create_post';
        Cache::forget($autoSaveKey);

        $title = str()->random(4);
        $categoryId = Category::pluck('id')->random();
        $tags = Tag::inRandomOrder()
            ->limit(5)
            ->get()
            ->map(fn ($tag) => ['id' => $tag->id, 'value' => $tag->name])
            ->toJson(JSON_UNESCAPED_UNICODE);
        $body = str()->random(500);

        Cache::put(
            $autoSaveKey,
            json_encode([
                'category_id'     => $categoryId,
                'is_private'      => false,
                'cover_image_url' => null,
                'title'           => $title,
                'tags'            => $tags,
                'body'            => $body,
            ], JSON_UNESCAPED_UNICODE),
            now()->addMonth(),
        );

        get(route('posts.create'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('posts/create')
                ->where('draft.title', $title)
                ->where('draft.is_private', false)
                ->where('draft.category_id', $categoryId)
                ->where('draft.tags', $tags)
                ->where('draft.body', $body));
    });
});

test('users cannot create a post on behalf of another user', function () {
    $user = loginAsUser();
    $anotherUser = User::factory()->create();

    post(route('posts.store'), [
        'user_id'     => $anotherUser->id,
        'title'       => 'impersonation',
        'category_id' => 1,
        'body'        => str()->random(500),
    ])->assertSessionHasNoErrors();

    expect(Post::latest('id')->first()->user_id)->toBe($user->id);
});
