<?php

use App\Models\Comment;
use App\Models\Post;
use App\Models\User;

test('comment form can be submitted', function () {
    $user = loginAsUser();
    $post = Post::factory()->create([
        'user_id' => $user->id,
    ]);

    $page = visit($post->link_with_slug);

    $message = 'Hello World! This is my first comment.';

    $page->click('新增留言')
        ->assertVisible('#create-comment-body')
        ->fill('#create-comment-body', $message)
        ->assertEnabled('#create-comment-submit-button')
        ->click('#create-comment-submit-button')
        ->waitForText($message);

    $message = 'Hello World! This is my second comment.';

    $page->click('新增留言')
        ->assertVisible('#create-comment-body')
        ->fill('#create-comment-body', $message)
        ->assertEnabled('#create-comment-submit-button')
        ->click('#create-comment-submit-button')
        ->waitForText($message);

    $message = 'Hello World! This is my third comment.';

    $page->click('新增留言')
        ->assertVisible('#create-comment-body')
        ->fill('#create-comment-body', $message)
        ->assertEnabled('#create-comment-submit-button')
        ->click('#create-comment-submit-button')
        ->waitForText($message);
});

test('after the user clicks the load more button, they can see more replies', function () {
    $post = Post::factory()->create();

    $comment = Comment::factory()->create([
        'post_id' => $post->id,
    ]);

    $bodyOne = 'Hello World! This is my first comment.';
    $bodyTwo = 'Hello World! This is my second comment.';
    $bodyThree = 'Hello World! This is my third comment.';

    Comment::factory()->create([
        'body'      => $bodyOne,
        'parent_id' => $comment->id,
    ]);

    Comment::factory()->create([
        'body'      => $bodyTwo,
        'parent_id' => $comment->id,
    ]);

    Comment::factory()->create([
        'body'      => $bodyThree,
        'parent_id' => $comment->id,
    ]);

    $page = visit($post->link_with_slug);

    $page
        ->click($comment->children()->count().' 則回覆')
        ->waitForText($bodyOne)
        ->assertSee($bodyTwo)
        ->assertSee($bodyThree);
});

test('orders root comments by popular, then by latest and oldest when changed', function () {
    $user = loginAsUser();
    $post = Post::factory()->create(['user_id' => $user->id]);

    // Create three root comments with deterministic bodies
    $c1 = Comment::factory()->create([
        'post_id'    => $post->id,
        'body'       => 'C1 - oldest',
        'created_at' => now()->subMinutes(3),
    ]);

    $c2 = Comment::factory()->create([
        'post_id'    => $post->id,
        'body'       => 'C2 - middle',
        'created_at' => now()->subMinutes(2),
    ]);

    $c3 = Comment::factory()->create([
        'post_id'    => $post->id,
        'body'       => 'C3 - newest',
        'created_at' => now()->subMinute(),
    ]);

    // Popularity: C2 has 2 replies, C1 has 1 reply, C3 has 0
    Comment::factory()->count(2)->create(['parent_id' => $c2->id, 'post_id' => $post->id]);
    Comment::factory()->count(1)->create(['parent_id' => $c1->id, 'post_id' => $post->id]);

    $page = visit($post->link_with_slug);

    function commentCardSelector(int $order): string
    {
        return 'div[data-test-id="comments.root-list"] > :nth-child('.$order.' of div[data-test-id="comments.card"])';
    }

    // Default on the board is POPULAR
    // Maybe we can use general sibling combinator (~) to avoid position flakiness
    // Expect: C2 before C1, and C1 before C3
    $page
        // Also confirm each specific card is present
        ->assertSeeIn(commentCardSelector(1), 'C2 - middle')
        ->assertSeeIn(commentCardSelector(2), 'C1 - oldest')
        ->assertSeeIn(commentCardSelector(3), 'C3 - newest');

    // Change to Latest (由新到舊)
    $page->click('[data-test-id="comments.order.toggle"]')
        ->assertVisible('[data-test-id="comments.order.option"][data-order-value="latest"]')
        ->click('[data-test-id="comments.order.option"][data-order-value="latest"]')
        ->waitForText('C3 - newest')
        // Presence checks
        ->assertSeeIn(commentCardSelector(1), 'C3 - newest')
        ->assertSeeIn(commentCardSelector(2), 'C2 - middle')
        ->assertSeeIn(commentCardSelector(3), 'C1 - oldest');

    // Wait for the page is ready
    $page->wait(1);

    // Change to Oldest (由舊到新)
    $page->click('[data-test-id="comments.order.toggle"]')
        ->assertVisible('[data-test-id="comments.order.option"][data-order-value="oldest"]')
        ->click('[data-test-id="comments.order.option"][data-order-value="oldest"]')
        ->waitForText('C1 - oldest')
        // Presence checks
        ->assertSeeIn(commentCardSelector(1), 'C1 - oldest')
        ->assertSeeIn(commentCardSelector(2), 'C2 - middle')
        ->assertSeeIn(commentCardSelector(3), 'C3 - newest');
});

test('children replies load in pages and the load more button hides when finished', function () {
    $post = Post::factory()->create();

    $parent = Comment::factory()->create([
        'post_id' => $post->id,
        'body'    => 'Parent comment for pagination',
    ]);

    // Create > PER_PAGE (10) children: 15
    $bodies = collect(range(1, 15))->map(fn ($i) => "Child #{$i}");
    foreach ($bodies as $body) {
        Comment::factory()->create([
            'post_id'   => $post->id,
            'parent_id' => $parent->id,
            'body'      => $body,
        ]);
    }

    $page = visit($post->link_with_slug);

    // Open children list
    $page->click('15 則回覆')
        ->waitForText('顯示更多回覆');

    // After first open (loads 10), the "顯示更多回覆" button should be visible
    $page->assertSee('顯示更多回覆');

    // Load remaining children
    $page->click('[data-test-id="comments.children.load-more"]')
        ->assertMissing('[data-test-id="comments.children.load-more"]');

    // Button hides when no more
    $page->assertDontSee('顯示更多回覆');

    // Spot-check that both early and late children are visible
    $page->assertSee('Child #1')
        ->assertSee('Child #15');
});

test('replying to a root comment shows reply-to label and renders under that parent', function () {
    $author = loginAsUser();
    $post = Post::factory()->create(['user_id' => $author->id]);

    // Create a root comment by another user with a known name
    $targetUser = User::factory()->create(['name' => '小明']);
    Comment::factory()->create([
        'post_id' => $post->id,
        'user_id' => $targetUser->id,
        'body'    => 'Root from 小明',
    ]);

    $page = visit($post->link_with_slug);

    // Open reply modal via the parent's 回覆 button
    $page->click('回覆')
        ->assertSee('回覆 小明 的留言')
        ->fill('#create-comment-body', 'Hi 小明，我來回覆你了')
        ->click('#create-comment-submit-button')
        ->assertSee('Hi 小明，我來回覆你了')
        ->assertMissing('[data-test-id="comments.children.load-more"]')
        ->assertDontSee('1 則回覆');
});

test('replying to a root comment with unloaded replies only counts remaining replies', function () {
    $author = loginAsUser();
    $post = Post::factory()->create(['user_id' => $author->id]);

    $parent = Comment::factory()->create([
        'post_id' => $post->id,
        'body'    => 'Parent with existing replies',
    ]);

    Comment::factory()->create([
        'post_id'   => $post->id,
        'parent_id' => $parent->id,
        'body'      => 'Older reply #1',
    ]);

    Comment::factory()->create([
        'post_id'   => $post->id,
        'parent_id' => $parent->id,
        'body'      => 'Older reply #2',
    ]);

    $page = visit($post->link_with_slug);

    $page->assertSee('2 則回覆')
        ->click('回覆')
        ->fill('#create-comment-body', 'Brand new reply')
        ->click('#create-comment-submit-button')
        ->waitForText('Brand new reply')
        ->assertSee('2 則回覆')
        ->assertDontSee('3 則回覆')
        ->click('2 則回覆')
        ->waitForText('Older reply #1')
        ->assertSee('Older reply #2')
        ->assertSee('Brand new reply')
        ->assertMissing('[data-test-id="comments.children.load-more"]');
});

test('editing a root comment preserves its reply count button', function () {
    $user = loginAsUser();
    $post = Post::factory()->create(['user_id' => $user->id]);

    $parent = Comment::factory()->create([
        'post_id' => $post->id,
        'user_id' => $user->id,
        'body'    => 'Original parent comment',
    ]);

    Comment::factory()->count(2)->create([
        'post_id'   => $post->id,
        'parent_id' => $parent->id,
    ]);

    $page = visit($post->link_with_slug);

    $page->assertSee('2 則回覆')
        ->click('[data-test-id="comments.card.edit"]')
        ->fill('#edit-comment-body', 'Updated parent comment')
        ->click('更新')
        ->waitForText('Updated parent comment')
        ->assertSee('(已編輯)')
        ->assertSee('2 則回覆');
});

test('editing own comment updates content and shows edited flag', function () {
    $user = loginAsUser();
    $post = Post::factory()->create(['user_id' => $user->id]);

    Comment::factory()->create([
        'post_id' => $post->id,
        'user_id' => $user->id,
        'body'    => 'Original content',
    ]);

    $page = visit($post->link_with_slug);

    $page->click('[data-test-id="comments.card.edit"]')
        ->fill('#edit-comment-body', 'Updated content')
        ->click('更新')
        ->assertSee('Updated content')
        ->assertSee('(已編輯)');
});
