<?php

use App\Models\Post;
use App\Models\Tag;
use App\Services\ContentService;
use Illuminate\Support\Facades\Cache;
use Inertia\Testing\AssertableInertia as Assert;

use function Pest\Laravel\get;
use function Pest\Laravel\put;

describe('edit post', function () {
    test('visitors cannot access the edit pages of other people\'s post', function () {
        $post = Post::factory()->create();

        get(route('posts.edit', ['id' => $post->id]))
            ->assertRedirect(route('login'));
    });

    test('authors can access the edit page of their post', function () {
        $post = Post::factory()->create();

        loginAsUser($post->user);

        get(route('posts.edit', ['id' => $post->id]))
            ->assertSuccessful()
            ->assertInertia(fn (Assert $page) => $page
                ->component('posts/edit')
                ->where('post.id', $post->id)
                ->where('post.title', $post->title));
    });

    test('users cannot access the edit page of other people\'s post', function () {
        $post = Post::factory()->create();

        loginAsUser();

        get(route('posts.edit', ['id' => $post->id]))
            ->assertForbidden();
    });

    test('authors can update their posts', function ($categoryId) {
        $post = Post::factory()->create();

        loginAsUser($post->user);

        $newTitle = str()->random(4);
        $newBody = str()->random(500);
        $newPrivateStatus = (bool) rand(0, 1);

        $newTagCollection = Tag::factory()->count(3)->create();

        $newTagsJson = $newTagCollection
            ->map(fn ($item) => ['id' => $item->id, 'name' => $item->name])
            ->toJson();

        put(route('posts.update', $post), [
            'title'       => $newTitle,
            'category_id' => $categoryId,
            'tags'        => $newTagsJson,
            'body'        => $newBody,
            'is_private'  => $newPrivateStatus,
        ])
            ->assertSessionHasNoErrors()
            ->assertSessionHas('toast', [
                'status'  => 'success',
                'message' => '成功更新文章！',
            ]);

        $post->refresh();

        $contentService = app(ContentService::class);

        $newTagIdsArray = $newTagCollection
            ->map(fn ($item) => $item->id)
            ->all();

        expect($post)
            ->title->toBe($newTitle)
            ->slug->toBe($contentService->getSlug($newTitle))
            ->category_id->toBe($categoryId)
            ->body->toBe($newBody)
            ->excerpt->toBe($contentService->getExcerpt($newBody))
            ->is_private->toBe($newPrivateStatus)
            ->and($post->tags->pluck('id')->toArray())->toBe($newTagIdsArray);
    })->with('defaultCategoryIds');

    test('users can update the private status of their posts in user info page', function ($privateStatus) {
        $post = Post::factory()->create([
            'is_private' => $privateStatus,
            'created_at' => now(),
        ]);

        loginAsUser($post->user);

        $this->patch(route('posts.privacy.toggle', ['postId' => $post->id]))
            ->assertSessionHasNoErrors()
            ->assertSessionHas('toast', [
                'status'  => 'success',
                'message' => $privateStatus ? '文章狀態已切換為公開' : '文章狀態已切換為私人',
            ]);

        $post->refresh();

        expect($post->is_private)->toBe(! $privateStatus);
    })->with([true, false]);

    it('loads post directly from database without auto saving to cache', function () {
        $post = Post::factory()->create();

        loginAsUser($post->user);

        $autoSaveKey = 'auto_save_user_'.$post->user_id.'_edit_post_'.$post->id;
        Cache::put($autoSaveKey, json_encode(['title' => 'Stale Cache Title']), now()->addMonth());

        get(route('posts.edit', ['id' => $post->id]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('posts/edit')
                ->where('post.title', $post->title)
                ->where('post.body', $post->body));

        expect(json_decode(Cache::get($autoSaveKey), true)['title'])->toBe('Stale Cache Title');
    });

    test('toggle private status won\'t touch timestamp', function ($privateStatus) {
        $post = Post::factory()->create([
            'is_private' => $privateStatus,
            'created_at' => now(),
        ]);

        $oldUpdatedAt = $post->updated_at;

        loginAsUser($post->user);

        $this->patch(route('posts.privacy.toggle', ['postId' => $post->id]));

        $post->refresh();

        $newUpdatedAt = $post->updated_at;

        expect($oldUpdatedAt)->toEqual($newUpdatedAt);
    })->with([true, false]);
});
