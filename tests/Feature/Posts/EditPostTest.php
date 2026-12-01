<?php

use App\Models\Post;
use App\Models\Tag;
use App\Services\ContentService;
use Illuminate\Support\Facades\Cache;

use function Pest\Laravel\get;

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
            ->assertSuccessful();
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

        Livewire::test('pages::posts.edit', ['id' => $post->id])
            ->set('form.title', $newTitle)
            ->set('form.category_id', $categoryId)
            ->set('form.tags', $newTagsJson)
            ->set('form.body', $newBody)
            ->set('form.is_private', $newPrivateStatus)
            ->call('save', post: $post)
            ->assertHasNoErrors();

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

        Livewire::test('users.group-posts-by-year', [
            'year'   => now()->year,
            'userId' => $post->user_id,
            'posts'  => $post->all(),
        ])
            ->call('privateStatusToggle', $post->id)
            ->assertHasNoErrors()
            ->assertDispatched(
                'toast',
                status: 'success',
                // if the original status is true, then the message should be '文章狀態已切換為公開'
                // because the status is toggled to false
                message: $privateStatus ? '文章狀態已切換為公開' : '文章狀態已切換為私人',
            );

        $post->refresh();

        expect($post->is_private)->toBe(! $privateStatus);
    })->with([true, false]);

    it('loads post directly from database without auto saving to cache', function () {
        $post = Post::factory()->create();

        loginAsUser($post->user);

        $autoSaveKey = 'auto_save_user_'.$post->user_id.'_edit_post_'.$post->id;
        Cache::put($autoSaveKey, json_encode(['title' => 'Stale Cache Title']), now()->addMonth());

        Livewire::test('pages::posts.edit', ['id' => $post->id])
            ->assertSet('form.title', $post->title)
            ->assertSet('form.body', $post->body)
            ->set('form.title', 'Updated Title Without Cache');

        expect(json_decode(Cache::get($autoSaveKey), true)['title'])->toBe('Stale Cache Title');
    });

    test('toggle private status won\'t touch timestamp', function ($privateStatus) {
        $post = Post::factory()->create([
            'is_private' => $privateStatus,
            'created_at' => now(),
        ]);

        $oldUpdatedAt = $post->updated_at;

        loginAsUser($post->user);

        Livewire::test('users.group-posts-by-year', [
            'year'   => now()->year,
            'userId' => $post->user_id,
            'posts'  => $post->all(),
        ])
            ->call('privateStatusToggle', $post->id);

        $post->refresh();

        $newUpdatedAt = $post->updated_at;

        expect($oldUpdatedAt)->toEqual($newUpdatedAt);
    })->with([true, false]);
});
