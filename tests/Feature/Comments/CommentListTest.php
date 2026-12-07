<?php

use App\Enums\CommentOrderOptions;
use App\Models\Comment;
use App\Models\Post;
use App\Models\User;
use Livewire\Livewire;

describe('comments.board', function () {
    test('defaults order to popular, displays comment count, and switches order', function () {
        $post = Post::factory()->create();

        Livewire::test('comments.board', [
            'postId'        => $post->id,
            'postUserId'    => $post->user_id,
            'commentCounts' => 7,
        ])
            ->assertSet('order', CommentOrderOptions::POPULAR)
            ->assertSee('7')
            ->assertSee('則留言')
            ->call('changeOrder', CommentOrderOptions::LATEST)
            ->assertSet('order', CommentOrderOptions::LATEST)
            ->call('changeOrder', CommentOrderOptions::OLDEST)
            ->assertSet('order', CommentOrderOptions::OLDEST);
    });

    test('renders guest button without edit modal for guests and authenticated button for users', function () {
        $post = Post::factory()->create();

        Livewire::test('comments.board', [
            'postId'        => $post->id,
            'postUserId'    => $post->user_id,
            'commentCounts' => 0,
        ])
            ->assertSeeHtml('<span class="ml-2">訪客留言</span>')
            ->assertDontSeeHtml('<span class="ml-2">新增留言</span>')
            ->assertDontSeeHtml('id="edit-comment-body"');

        loginAsUser();

        Livewire::test('comments.board', [
            'postId'        => $post->id,
            'postUserId'    => $post->user_id,
            'commentCounts' => 0,
        ])
            ->assertSeeHtml('<span class="ml-2">新增留言</span>')
            ->assertDontSeeHtml('<span class="ml-2">訪客留言</span>')
            ->assertSeeHtml('id="edit-comment-body"');
    });
});

describe('comments.list', function () {
    test('loads only root comments belonging to the specified post', function () {
        $post = Post::factory()->create();
        $otherPost = Post::factory()->create();

        $rootComment = Comment::factory()->create(['post_id' => $post->id, 'body' => 'Root comment']);
        Comment::factory()->create(['post_id' => $post->id, 'parent_id' => $rootComment->id, 'body' => 'Child reply']);
        Comment::factory()->create(['post_id' => $otherPost->id, 'body' => 'Other post comment']);

        $component = Livewire::test('comments.list', [
            'postId'     => $post->id,
            'postUserId' => $post->user_id,
        ]);

        expect(array_keys($component->get('comments')))->toBe([$rootComment->id]);
    });

    test('orders root comments by popular, latest, and oldest', function () {
        $post = Post::factory()->create();

        $first = Comment::factory()->create(['post_id' => $post->id]);
        $second = Comment::factory()->create(['post_id' => $post->id]);
        $third = Comment::factory()->create(['post_id' => $post->id]);

        // Popular: $second (2 replies), $third (1 reply), $first (1 reply, older id)
        Comment::factory()->count(2)->create(['post_id' => $post->id, 'parent_id' => $second->id]);
        Comment::factory()->create(['post_id' => $post->id, 'parent_id' => $third->id]);
        Comment::factory()->create(['post_id' => $post->id, 'parent_id' => $first->id]);

        $popular = Livewire::test('comments.list', [
            'postId'     => $post->id,
            'postUserId' => $post->user_id,
            'order'      => CommentOrderOptions::POPULAR,
        ]);
        expect(array_keys($popular->get('comments')))->toBe([$second->id, $third->id, $first->id]);

        $latest = Livewire::test('comments.list', [
            'postId'     => $post->id,
            'postUserId' => $post->user_id,
            'order'      => CommentOrderOptions::LATEST,
        ]);
        expect(array_keys($latest->get('comments')))->toBe([$third->id, $second->id, $first->id]);

        $oldest = Livewire::test('comments.list', [
            'postId'     => $post->id,
            'postUserId' => $post->user_id,
            'order'      => CommentOrderOptions::OLDEST,
        ]);
        expect(array_keys($oldest->get('comments')))->toBe([$first->id, $second->id, $third->id]);
    });

    test('paginates 10 root comments per page and hides load-more indicator when exhausted', function () {
        $post = Post::factory()->create();
        $comments = Comment::factory()->count(12)->create(['post_id' => $post->id]);

        $component = Livewire::test('comments.list', [
            'postId'     => $post->id,
            'postUserId' => $post->user_id,
            'order'      => CommentOrderOptions::OLDEST,
        ]);

        expect($component->get('hasMore'))->toBeTrue()
            ->and($component->get('comments'))->toHaveCount(10);

        $component->call('loadMoreComments');

        expect($component->get('hasMore'))->toBeFalse()
            ->and(array_keys($component->get('comments')))->toBe($comments->pluck('id')->all());
    });

    test('never exposes user_email and formats gravatar for users vs null for guests', function () {
        $post = Post::factory()->create();
        $userComment = Comment::factory()->create(['post_id' => $post->id]);
        $guestComment = Comment::factory()->create(['post_id' => $post->id, 'user_id' => null]);

        $component = Livewire::test('comments.list', [
            'postId'     => $post->id,
            'postUserId' => $post->user_id,
        ]);

        $loaded = $component->get('comments');

        expect($loaded[$userComment->id])
            ->not->toHaveKey('user_email')
            ->and($loaded[$userComment->id]['user_gravatar_url'])->toBe(get_gravatar($userComment->user->email))
            ->and($loaded[$guestComment->id])
            ->not->toHaveKey('user_email')
            ->and($loaded[$guestComment->id]['user_gravatar_url'])->toBeNull();
    });

    test('prepends created comments without duplicating on loadMoreComments and safely updates existing comments', function () {
        $post = Post::factory()->create();
        $existingComments = Comment::factory()->count(11)->create(['post_id' => $post->id]);
        $newestComment = Comment::factory()->create(['post_id' => $post->id, 'body' => 'Fresh comment']);

        $component = Livewire::test('comments.list', [
            'postId'     => $post->id,
            'postUserId' => $post->user_id,
            'order'      => CommentOrderOptions::OLDEST,
        ]);

        $component->dispatch('create-comment-in-root-list', comment: [
            'id'                => $newestComment->id,
            'user_id'           => $newestComment->user_id,
            'body'              => $newestComment->body,
            'created_at'        => $newestComment->created_at->toISOString(),
            'updated_at'        => $newestComment->updated_at->toISOString(),
            'user_name'         => $newestComment->user->name,
            'user_gravatar_url' => get_gravatar($newestComment->user->email),
            'children_count'    => 0,
        ]);

        $keys = array_keys($component->get('comments'));
        expect($keys[0])->toBe($newestComment->id);

        $component->call('loadMoreComments');

        expect($component->get('comments'))->toHaveCount(12)
            ->and(array_keys($component->get('comments')))->toEqualCanonicalizing(
                $existingComments->pluck('id')->push($newestComment->id)->all()
            );

        $updatedAt = now()->addMinute()->toISOString();

        $component
            ->dispatch('update-comment-in-root-list', id: $newestComment->id, body: 'Edited body', updatedAt: $updatedAt)
            ->dispatch('update-comment-in-root-list', id: 999999, body: 'Ghost edit', updatedAt: $updatedAt);

        $updated = $component->get('comments');

        expect($updated[$newestComment->id]['body'])->toBe('Edited body')
            ->and($updated[$newestComment->id]['updated_at'])->toBe($updatedAt)
            ->and($updated)->not->toHaveKey(999999);
    });

    test('renders edit, delete, and reply buttons according to viewer role', function () {
        $postAuthor = User::factory()->create();
        $commentAuthor = User::factory()->create();
        $otherUser = User::factory()->create();
        $post = Post::factory()->create(['user_id' => $postAuthor->id]);
        Comment::factory()->create(['post_id' => $post->id, 'user_id' => $commentAuthor->id]);

        // Guest: reply only
        Livewire::test('comments.list', ['postId' => $post->id, 'postUserId' => $postAuthor->id])
            ->assertDontSeeHtml('data-test-id="comments.card.edit"')
            ->assertDontSeeHtml('data-test-id="comments.card.delete"')
            ->assertSeeHtml('data-test-id="comments.card.reply"');

        // Unrelated user: reply only
        loginAsUser($otherUser);
        Livewire::test('comments.list', ['postId' => $post->id, 'postUserId' => $postAuthor->id])
            ->assertDontSeeHtml('data-test-id="comments.card.edit"')
            ->assertDontSeeHtml('data-test-id="comments.card.delete"')
            ->assertSeeHtml('data-test-id="comments.card.reply"');

        // Post author: delete + reply, no edit
        loginAsUser($postAuthor);
        Livewire::test('comments.list', ['postId' => $post->id, 'postUserId' => $postAuthor->id])
            ->assertDontSeeHtml('data-test-id="comments.card.edit"')
            ->assertSeeHtml('data-test-id="comments.card.delete"')
            ->assertSeeHtml('data-test-id="comments.card.reply"');

        // Comment author: edit + delete + reply
        loginAsUser($commentAuthor);
        Livewire::test('comments.list', ['postId' => $post->id, 'postUserId' => $postAuthor->id])
            ->assertSeeHtml('data-test-id="comments.card.edit"')
            ->assertSeeHtml('data-test-id="comments.card.delete"')
            ->assertSeeHtml('data-test-id="comments.card.reply"');
    });
});

describe('comments.children-list', function () {
    test('initializes load-more state from childrenCount without loading comments eagerly', function () {
        $parent = Comment::factory()->create();

        $empty = Livewire::test('comments.children-list', [
            'parentId'      => $parent->id,
            'postUserId'    => $parent->post->user_id,
            'childrenCount' => 0,
        ]);

        expect($empty->get('hasMore'))->toBeFalse()
            ->and($empty->get('loadMoreLabel'))->toBe('')
            ->and($empty->get('comments'))->toBeEmpty();

        $withReplies = Livewire::test('comments.children-list', [
            'parentId'      => $parent->id,
            'postUserId'    => $parent->post->user_id,
            'childrenCount' => 3,
        ]);

        expect($withReplies->get('hasMore'))->toBeTrue()
            ->and($withReplies->get('loadMoreLabel'))->toBe('3 則回覆')
            ->and($withReplies->get('comments'))->toBeEmpty();
    });

    test('paginates children oldest-first, scopes to parentId, and strips user_email', function () {
        $parent = Comment::factory()->create();
        $otherParent = Comment::factory()->create(['post_id' => $parent->post_id]);
        Comment::factory()->create(['post_id' => $parent->post_id, 'parent_id' => $otherParent->id]);

        $replies = collect(range(1, 12))->map(fn (int $i) => Comment::factory()->create([
            'post_id'    => $parent->post_id,
            'parent_id'  => $parent->id,
            'created_at' => now()->subMinutes(20 - $i),
        ]));

        $component = Livewire::test('comments.children-list', [
            'parentId'      => $parent->id,
            'postUserId'    => $parent->post->user_id,
            'childrenCount' => 12,
        ]);

        $component->call('loadMoreChildren');

        expect($component->get('hasMore'))->toBeTrue()
            ->and($component->get('loadMoreLabel'))->toBe('顯示更多回覆')
            ->and(array_keys($component->get('comments')))->toBe($replies->take(10)->pluck('id')->all());

        $firstLoaded = collect($component->get('comments'))->first();
        expect($firstLoaded)->not->toHaveKey('user_email');

        $component->call('loadMoreChildren');

        expect($component->get('hasMore'))->toBeFalse()
            ->and(array_keys($component->get('comments')))->toBe($replies->pluck('id')->all());
    });

    test('prepends created reply without duplicating on loadMoreChildren and safely updates existing replies', function () {
        $parent = Comment::factory()->create();
        $existingReply = Comment::factory()->create([
            'post_id'    => $parent->post_id,
            'parent_id'  => $parent->id,
            'created_at' => now()->subMinute(),
        ]);
        $newReply = Comment::factory()->create([
            'post_id'    => $parent->post_id,
            'parent_id'  => $parent->id,
            'body'       => 'New reply',
            'created_at' => now(),
        ]);

        $component = Livewire::test('comments.children-list', [
            'parentId'      => $parent->id,
            'postUserId'    => $parent->post->user_id,
            'childrenCount' => 2,
        ]);

        $component->dispatch('create-comment-in-comment-'.$parent->id.'-children-list', comment: [
            'id'                => $newReply->id,
            'user_id'           => $newReply->user_id,
            'body'              => $newReply->body,
            'created_at'        => $newReply->created_at->toISOString(),
            'updated_at'        => $newReply->updated_at->toISOString(),
            'user_name'         => $newReply->user->name,
            'user_gravatar_url' => get_gravatar($newReply->user->email),
        ]);

        $component->call('loadMoreChildren');

        expect($component->get('comments'))->toHaveCount(2)
            ->and(array_keys($component->get('comments')))->toBe([$newReply->id, $existingReply->id]);

        $updatedAt = now()->addMinute()->toISOString();

        $component
            ->dispatch('update-comment-in-comment-'.$parent->id.'-children-list', id: $newReply->id, body: 'Edited reply', updatedAt: $updatedAt)
            ->dispatch('update-comment-in-comment-'.$parent->id.'-children-list', id: 999999, body: 'Ghost edit', updatedAt: $updatedAt);

        $updated = $component->get('comments');

        expect($updated[$newReply->id]['body'])->toBe('Edited reply')
            ->and($updated[$newReply->id]['updated_at'])->toBe($updatedAt)
            ->and($updated)->not->toHaveKey(999999);
    });
});
