<?php

use App\Enums\CommentOrderOptions;
use App\Models\Comment;
use App\Models\Post;
use Inertia\Testing\AssertableInertia as Assert;

use function Pest\Laravel\get;
use function Pest\Laravel\getJson;

describe('post comments list endpoint', function () {
    test('defaults order to popular and exposes comment count on post show', function () {
        $post = Post::factory()->create();
        Comment::factory()->count(7)->create(['post_id' => $post->id]);

        get($post->link_with_slug)
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('posts/Show')
                ->where('post.comments_count', 7)
                ->has('initialComments.comments', 7));
    });

    test('loads only root comments belonging to the specified post', function () {
        $post = Post::factory()->create();
        $otherPost = Post::factory()->create();

        $rootComment = Comment::factory()->create(['post_id' => $post->id, 'body' => 'Root comment']);
        Comment::factory()->create(['post_id' => $post->id, 'parent_id' => $rootComment->id, 'body' => 'Child reply']);
        Comment::factory()->create(['post_id' => $otherPost->id, 'body' => 'Other post comment']);

        $response = getJson(route('posts.comments.index', $post->id))
            ->assertOk();

        expect(array_column($response->json('comments'), 'id'))->toBe([$rootComment->id]);
    });

    test('orders root comments by popular, latest, and oldest', function () {
        $post = Post::factory()->create();

        $first = Comment::factory()->create(['post_id' => $post->id]);
        $second = Comment::factory()->create(['post_id' => $post->id]);
        $third = Comment::factory()->create(['post_id' => $post->id]);

        Comment::factory()->count(2)->create(['post_id' => $post->id, 'parent_id' => $second->id]);
        Comment::factory()->create(['post_id' => $post->id, 'parent_id' => $third->id]);
        Comment::factory()->create(['post_id' => $post->id, 'parent_id' => $first->id]);

        $popular = getJson(route('posts.comments.index', ['post' => $post->id, 'order' => CommentOrderOptions::POPULAR->value]))
            ->assertOk();
        expect(array_column($popular->json('comments'), 'id'))->toBe([$second->id, $third->id, $first->id]);

        $latest = getJson(route('posts.comments.index', ['post' => $post->id, 'order' => CommentOrderOptions::LATEST->value]))
            ->assertOk();
        expect(array_column($latest->json('comments'), 'id'))->toBe([$third->id, $second->id, $first->id]);

        $oldest = getJson(route('posts.comments.index', ['post' => $post->id, 'order' => CommentOrderOptions::OLDEST->value]))
            ->assertOk();
        expect(array_column($oldest->json('comments'), 'id'))->toBe([$first->id, $second->id, $third->id]);
    });

    test('paginates 10 root comments per page and sets hasMore to false when exhausted', function () {
        $post = Post::factory()->create();
        $comments = Comment::factory()->count(12)->create(['post_id' => $post->id]);

        $firstPage = getJson(route('posts.comments.index', ['post' => $post->id, 'order' => CommentOrderOptions::OLDEST->value]))
            ->assertOk();

        expect($firstPage->json('hasMore'))->toBeTrue()
            ->and($firstPage->json('nextCursor'))->toBeString()
            ->and($firstPage->json('comments'))->toHaveCount(10);

        $secondPage = getJson(route('posts.comments.index', [
            'post'   => $post->id,
            'order'  => CommentOrderOptions::OLDEST->value,
            'cursor' => $firstPage->json('nextCursor'),
        ]))->assertOk();

        expect($secondPage->json('hasMore'))->toBeFalse()
            ->and($secondPage->json('nextCursor'))->toBeNull()
            ->and(array_merge(
                array_column($firstPage->json('comments'), 'id'),
                array_column($secondPage->json('comments'), 'id'),
            ))->toBe($comments->pluck('id')->all());
    });

    test('paginates popular root comments with composite cursor including ties and excludes newly created ids', function () {
        $post = Post::factory()->create();
        $comments = Comment::factory()->count(13)->create(['post_id' => $post->id]);

        // Give top 2 comments different reply counts, leaving the rest tied at 0
        Comment::factory()->count(2)->create(['post_id' => $post->id, 'parent_id' => $comments[0]->id]);
        Comment::factory()->count(1)->create(['post_id' => $post->id, 'parent_id' => $comments[1]->id]);

        $firstPage = getJson(route('posts.comments.index', [
            'post'  => $post->id,
            'order' => CommentOrderOptions::POPULAR->value,
        ]))->assertOk();

        expect($firstPage->json('hasMore'))->toBeTrue()
            ->and($firstPage->json('nextCursor'))->toBeString()
            ->and($firstPage->json('comments'))->toHaveCount(10);

        // Simulate a newly-created root comment prepended on the client
        $newComment = Comment::factory()->create(['post_id' => $post->id]);

        $secondPage = getJson(route('posts.comments.index', [
            'post'    => $post->id,
            'order'   => CommentOrderOptions::POPULAR->value,
            'cursor'  => $firstPage->json('nextCursor'),
            'exclude' => (string) $newComment->id,
        ]))->assertOk();

        $allIds = array_merge(
            array_column($firstPage->json('comments'), 'id'),
            array_column($secondPage->json('comments'), 'id'),
        );

        expect($secondPage->json('hasMore'))->toBeFalse()
            ->and($secondPage->json('nextCursor'))->toBeNull()
            ->and($allIds)->toHaveCount(13)
            ->and($allIds)->not->toContain($newComment->id);
    });

    test('never exposes user_email and formats gravatar for users vs null for guests', function () {
        $post = Post::factory()->create();
        $userComment = Comment::factory()->create(['post_id' => $post->id]);
        $guestComment = Comment::factory()->create(['post_id' => $post->id, 'user_id' => null]);

        $response = getJson(route('posts.comments.index', $post->id))
            ->assertOk();

        /** @var array<int, array<string, mixed>> $comments */
        $comments = $response->json('comments');
        $byId = collect($comments)->keyBy('id');

        expect($byId[$userComment->id])
            ->not->toHaveKey('user_email')
            ->and($byId[$userComment->id]['user_gravatar_url'])->toBe(get_gravatar($userComment->user->email))
            ->and($byId[$guestComment->id])
            ->not->toHaveKey('user_email')
            ->and($byId[$guestComment->id]['user_gravatar_url'])->toBeNull();
    });
});

describe('comment children endpoint', function () {
    test('paginates children oldest-first, scopes to parentId, and strips user_email', function () {
        $parent = Comment::factory()->create();
        $otherParent = Comment::factory()->create(['post_id' => $parent->post_id]);
        Comment::factory()->create(['post_id' => $parent->post_id, 'parent_id' => $otherParent->id]);

        $replies = collect(range(1, 12))->map(fn (int $i) => Comment::factory()->create([
            'post_id'    => $parent->post_id,
            'parent_id'  => $parent->id,
            'created_at' => now()->subMinutes(20 - $i),
        ]));

        $firstPage = getJson(route('comments.children.index', $parent->id))
            ->assertOk();

        expect($firstPage->json('hasMore'))->toBeTrue()
            ->and($firstPage->json('nextCursor'))->toBeString()
            ->and(array_column($firstPage->json('comments'), 'id'))->toBe($replies->take(10)->pluck('id')->all())
            ->and($firstPage->json('comments.0'))->not->toHaveKey('user_email');

        $secondPage = getJson(route('comments.children.index', [
            'comment' => $parent->id,
            'cursor'  => $firstPage->json('nextCursor'),
        ]))->assertOk();

        expect($secondPage->json('hasMore'))->toBeFalse()
            ->and($secondPage->json('nextCursor'))->toBeNull()
            ->and(array_merge(
                array_column($firstPage->json('comments'), 'id'),
                array_column($secondPage->json('comments'), 'id'),
            ))->toBe($replies->pluck('id')->all());
    });
});
