<?php

use App\Models\Comment;
use App\Models\Post;
use App\Models\User;
use App\Services\CommentService;
use Illuminate\Support\Facades\Route;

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
        ->assertSee($message);

    $message = 'Hello World! This is my second comment.';

    $page->click('新增留言')
        ->assertVisible('#create-comment-body')
        ->fill('#create-comment-body', $message)
        ->assertEnabled('#create-comment-submit-button')
        ->click('#create-comment-submit-button')
        ->assertSee($message);

    $message = 'Hello World! This is my third comment.';

    $page->click('新增留言')
        ->assertVisible('#create-comment-body')
        ->fill('#create-comment-body', $message)
        ->assertEnabled('#create-comment-submit-button')
        ->click('#create-comment-submit-button')
        ->assertSee($message);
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
        ->assertSee($bodyOne)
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
        ->assertSee('C3 - newest')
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
        ->assertSee('C1 - oldest')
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
        ->assertSee('顯示更多回覆');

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
        ->assertSee('Brand new reply')
        ->assertSee('2 則回覆')
        ->assertDontSee('3 則回覆')
        ->click('2 則回覆')
        ->assertSee('Older reply #1')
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
        ->assertSee('Updated parent comment')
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

test('loading more root comments preserves scroll position and triggers again on next scroll to bottom', function () {
    $post = Post::factory()->create();

    foreach (range(1, 25) as $i) {
        Comment::factory()->create([
            'post_id' => $post->id,
            'body'    => "Root comment #{$i}",
        ]);
    }

    $page = visit($post->link_with_slug)->resize(1280, 800);

    $page->assertNoJavaScriptErrors()
        ->assertSee('顯示更多留言');

    $initialCount = $page->script('document.querySelectorAll("[data-test-id=\\"comments.card\\"]").length');
    expect($initialCount)->toBe(10);

    // Scroll to bottom to trigger page 2 and capture pre-append scrollY
    $scrollBefore = (int) $page->script(<<<'JS'
        (() => {
            window.scrollTo({ top: document.documentElement.scrollHeight, behavior: 'instant' });
            return window.scrollY;
        })()
    JS);

    // Wait until page 2 (20 comments) finishes appending
    $afterPage2 = $page->script(<<<'JS'
        new Promise((resolve) => {
            const deadline = Date.now() + 5000;
            const check = () => {
                const count = document.querySelectorAll('[data-test-id="comments.card"]').length;
                if (count >= 20 || Date.now() > deadline) {
                    return resolve({
                        count,
                        scrollY: window.scrollY,
                        innerHeight: window.innerHeight,
                        scrollHeight: document.documentElement.scrollHeight,
                    });
                }
                requestAnimationFrame(check);
            };
            check();
        })
    JS);

    expect($afterPage2['count'])->toBe(20)
        ->and(abs($afterPage2['scrollY'] - $scrollBefore))->toBeLessThanOrEqual(2)
        ->and($afterPage2['scrollY'] + $afterPage2['innerHeight'])->toBeLessThan($afterPage2['scrollHeight'] - 50);

    // Scroll straight to bottom again (without scrolling up first) to trigger page 3
    $page->script('window.scrollTo({ top: document.documentElement.scrollHeight, behavior: "instant" })');

    $afterPage3 = $page->script(<<<'JS'
        new Promise((resolve) => {
            const deadline = Date.now() + 5000;
            const check = () => {
                const count = document.querySelectorAll('[data-test-id="comments.card"]').length;
                if (count >= 25 || Date.now() > deadline) {
                    return resolve(count);
                }
                requestAnimationFrame(check);
            };
            check();
        })
    JS);

    expect($afterPage3)->toBe(25);
    $page->assertDontSee('顯示更多留言')
        ->assertNoJavaScriptErrors();
});

test('automatically loads all pages when sentinel remains visible in a tall viewport', function () {
    $post = Post::factory()->create([
        'body'            => '<p>Short post.</p>',
        'cover_image_url' => '',
    ]);

    foreach (range(1, 25) as $i) {
        Comment::factory()->create([
            'post_id' => $post->id,
            'body'    => "Short #{$i}",
        ]);
    }

    $page = visit($post->link_with_slug)->resize(1280, 5000);

    $finalCount = $page->script(<<<'JS'
        new Promise((resolve) => {
            const deadline = Date.now() + 5000;
            const check = () => {
                const count = document.querySelectorAll('[data-test-id="comments.card"]').length;
                if (count >= 25 || Date.now() > deadline) {
                    return resolve(count);
                }
                requestAnimationFrame(check);
            };
            check();
        })
    JS);

    expect($finalCount)->toBe(25);
    $page->assertDontSee('顯示更多留言')
        ->assertNoJavaScriptErrors();
});

test('loads newly added replies even when initial children_count is stale', function () {
    $post = Post::factory()->create();
    $parent = Comment::factory()->create([
        'post_id' => $post->id,
        'body'    => 'Parent with stale count',
    ]);

    foreach (range(1, 10) as $i) {
        Comment::factory()->create([
            'post_id'    => $post->id,
            'parent_id'  => $parent->id,
            'body'       => "Initial reply #{$i}",
            'created_at' => now()->subMinutes(20 - $i),
        ]);
    }

    $page = visit($post->link_with_slug);

    $page->assertSee('10 則回覆');

    // Add 2 more replies after the page has already loaded with children_count = 10
    Comment::factory()->create([
        'post_id'    => $post->id,
        'parent_id'  => $parent->id,
        'body'       => 'Concurrent reply #11',
        'created_at' => now()->subMinutes(2),
    ]);
    Comment::factory()->create([
        'post_id'    => $post->id,
        'parent_id'  => $parent->id,
        'body'       => 'Concurrent reply #12',
        'created_at' => now()->subMinute(),
    ]);

    $page->click('10 則回覆')
        ->assertSee('Initial reply #1')
        ->assertSee('顯示更多回覆')
        ->click('[data-test-id="comments.children.load-more"]')
        ->assertSee('Concurrent reply #11')
        ->assertSee('Concurrent reply #12')
        ->assertSeeIn('[title="留言數"]', '13')
        ->assertMissing('[data-test-id="comments.children.load-more"]')
        ->assertNoJavaScriptErrors();
});

test('switching reply target clears draft and creating a comment syncs the header count', function () {
    $user = loginAsUser();
    $post = Post::factory()->create(['user_id' => $user->id]);

    $alice = User::factory()->create(['name' => 'Alice']);
    $bob = User::factory()->create(['name' => 'Bob']);

    Comment::factory()->create([
        'post_id' => $post->id,
        'user_id' => $alice->id,
        'body'    => 'Comment by Alice',
    ]);
    Comment::factory()->create([
        'post_id' => $post->id,
        'user_id' => $bob->id,
        'body'    => 'Comment by Bob',
    ]);

    $page = visit($post->link_with_slug);

    $page->assertSeeIn('[title="留言數"]', '2');

    // Open reply to Alice, type a draft, then close
    $page->click('[data-test-id="comments.card"]:has-text("Comment by Alice") [data-test-id="comments.card.reply"]')
        ->assertSee('回覆 Alice 的留言')
        ->fill('#create-comment-body', 'Draft meant for Alice')
        ->click('button[aria-label="關閉"]')
        ->click('[data-test-id="comments.card"]:has-text("Comment by Alice") [data-test-id="comments.card.reply"]')
        ->assertValue('#create-comment-body', 'Draft meant for Alice')
        ->click('button[aria-label="關閉"]');

    // Open reply to Bob: draft should be cleared
    $page->click('[data-test-id="comments.card"]:has-text("Comment by Bob") [data-test-id="comments.card.reply"]')
        ->assertSee('回覆 Bob 的留言')
        ->assertValue('#create-comment-body', '')
        ->fill('#create-comment-body', 'Reply meant for Bob')
        ->click('#create-comment-submit-button')
        ->assertSee('Reply meant for Bob')
        ->assertSeeIn('[title="留言數"]', '3')
        ->assertNoJavaScriptErrors();
});

test('newly created reply stays at the top after loading more replies', function () {
    $author = loginAsUser();
    $post = Post::factory()->create(['user_id' => $author->id]);

    $parent = Comment::factory()->create([
        'post_id' => $post->id,
        'body'    => 'Parent comment for reply ordering',
    ]);

    foreach (range(1, 12) as $i) {
        Comment::factory()->create([
            'post_id'   => $post->id,
            'parent_id' => $parent->id,
            'body'      => "Older reply #{$i}",
        ]);
    }

    $firstReplySelector = '[data-test-id="comments.children-list"] > [data-test-id="comments.card"]:first-child';

    $page = visit($post->link_with_slug);

    $page->assertSee('12 則回覆')
        ->click('回覆')
        ->fill('#create-comment-body', 'Newest reply')
        ->click('#create-comment-submit-button')
        ->assertSeeIn($firstReplySelector, 'Newest reply')
        ->click('12 則回覆')
        ->assertSee('Older reply #1')
        ->assertSee('顯示更多回覆')
        ->assertSeeIn($firstReplySelector, 'Newest reply')
        ->click('[data-test-id="comments.children.load-more"]')
        ->assertSee('Older reply #12')
        ->assertMissing('[data-test-id="comments.children.load-more"]')
        ->assertSeeIn($firstReplySelector, 'Newest reply')
        ->assertNoJavaScriptErrors();

    expect($page->script('document.querySelectorAll(\'[data-test-id="comments.children-list"] > [data-test-id="comments.card"]\').length'))
        ->toBe(13);
});

test('returning to the post discards the single thread draft and expanded replies', function () {
    loginAsUser();
    $post = Post::factory()->create();
    $parent = Comment::factory()->create(['post_id' => $post->id]);
    Comment::factory()->create([
        'post_id' => $post->id,
        'parent_id' => $parent->id,
        'body' => 'Reply in the expanded thread',
    ]);

    visit(route('comments.show', $parent->id))
        ->assertNoSmoke()
        ->assertMissing('[data-test-id="comments.order.toggle"]')
        ->click('1 則回覆')
        ->assertSee('Reply in the expanded thread')
        ->click('[data-test-id="comments.card.reply"]')
        ->fill('#create-comment-body', 'Draft on the single thread page')
        ->click('button[aria-label="關閉"]')
        ->click('返回文章')
        ->assertSee('排序依據')
        ->assertDontSee('Reply in the expanded thread')
        ->click('[data-test-id="comments.card.reply"]')
        ->assertValue('#create-comment-body', '')
        ->assertNoJavaScriptErrors();
});

test('editing and deleting a reply only changes its thread and the post count', function () {
    $author = loginAsUser();
    $post = Post::factory()->create();
    $parent = Comment::factory()->create(['post_id' => $post->id, 'body' => 'Keep this parent']);
    $reply = Comment::factory()->create([
        'post_id' => $post->id,
        'parent_id' => $parent->id,
        'user_id' => $author->id,
        'body' => 'Original reply',
    ]);

    $page = visit($post->link_with_slug);
    $page
        ->click('1 則回覆')
        ->click('[data-test-id="comments.children-list"] [data-test-id="comments.card.edit"]')
        ->assertValue('#edit-comment-body', 'Original reply')
        ->fill('#edit-comment-body', 'Updated reply')
        ->click('更新')
        ->assertSeeIn('[data-test-id="comments.children-list"]', 'Updated reply')
        ->assertSeeIn('[title="留言數"]', '2');

    $page->script('window.confirm = () => true');
    $page
        ->click('[data-test-id="comments.children-list"] [data-test-id="comments.card.delete"]')
        ->assertMissing('[data-test-id="comments.children-list"]')
        ->assertSee('Keep this parent')
        ->assertSeeIn('[title="留言數"]', '1')
        ->assertNoJavaScriptErrors();

    $this->assertDatabaseMissing('comments', ['id' => $reply->id]);
});

test('a failed sort keeps the previous order and allows retrying the same option', function () {
    $post = Post::factory()->create();
    Comment::factory()->create(['post_id' => $post->id, 'body' => 'First comment']);
    Comment::factory()->create(['post_id' => $post->id, 'body' => 'Second comment']);
    $firstCard = '[data-test-id="comments.root-list"] > [data-test-id="comments.card"]:first-child';
    $page = visit($post->link_with_slug);
    $page->assertSeeIn($firstCard, 'Second comment');

    $post->delete();
    $page
        ->click('排序依據')
        ->click('由舊到新')
        ->assertSee('載入留言失敗，請稍後再試')
        ->assertSeeIn($firstCard, 'Second comment');

    $post->restore();
    $page->click('排序依據')->click('由舊到新')->assertSeeIn($firstCard, 'First comment')->assertNoJavaScriptErrors();
});

test('escape during submission keeps the draft and displays the validation error', function () {
    loginAsUser();
    $post = Post::factory()->create();
    $page = visit($post->link_with_slug);

    $page->click('新增留言')->fill('#create-comment-body', 'oops')->assertEnabled('#create-comment-submit-button');

    $page->script(<<<'JS'
            (() => {
                document.querySelector('#create-comment-body').form.requestSubmit();
                window.dispatchEvent(new KeyboardEvent('keydown', { key: 'Escape' }));
            })()
        JS);

    $page
        ->assertSee('留言內容至少 5 個字元')
        ->assertValue('#create-comment-body', 'oops')
        ->fill('#create-comment-body', 'Corrected draft')
        ->click('#create-comment-submit-button')
        ->assertSeeIn('[data-test-id="comments.root-list"]', 'Corrected draft')
        ->assertNoJavaScriptErrors();
});

test('an outgoing editor cannot replace the next reply draft on escape', function () {
    loginAsUser();
    $post = Post::factory()->create();
    Comment::factory()->create(['post_id' => $post->id]);
    $page = visit($post->link_with_slug);
    $page->click('新增留言')->fill('#create-comment-body', 'Previous draft');

    // Switch editors between Svelte updates, before the outgoing animation finishes.
    $page->script(<<<'JS'
            (async () => {
                document.querySelector('button[aria-label="關閉"]').click();
                await Promise.resolve();
                document.querySelector('[data-test-id="comments.card.reply"]').click();
                await Promise.resolve();
                const reply = document.activeElement;
                reply.value = 'Reply draft';
                reply.dispatchEvent(new Event('input', { bubbles: true }));
                window.dispatchEvent(new KeyboardEvent('keydown', { key: 'Escape' }));
            })()
        JS);

    $page
        ->assertMissing('#create-comment-body')
        ->click('[data-test-id="comments.card.reply"]')
        ->assertValue('#create-comment-body', 'Reply draft')
        ->assertNoJavaScriptErrors();
});

test('unexpected 404 responses preserve the comment and its edited draft', function () {
    Route::patch('/comments/{comment}', fn () => response('<h1>Not found</h1>', 404));
    Route::delete('/comments/{comment}', fn () => response()->json(['message' => 'Not found'], 404));
    $user = loginAsUser();
    $post = Post::factory()->create();
    Comment::factory()->create(['post_id' => $post->id, 'user_id' => $user->id, 'body' => 'Keep this comment']);

    $page = visit($post->link_with_slug);
    $page
        ->click('[data-test-id="comments.card.edit"]')
        ->fill('#edit-comment-body', 'Keep this edit')
        ->click('更新')
        ->assertSee('更新留言失敗，請稍後再試')
        ->assertValue('#edit-comment-body', 'Keep this edit')
        ->click('button[aria-label="關閉"]');

    $page->script('window.confirm = () => true');
    $page
        ->click('[data-test-id="comments.card.delete"]')
        ->assertSee('刪除留言失敗，請稍後再試')
        ->assertSeeIn('[data-test-id="comments.card"]', 'Keep this comment')
        ->assertSeeIn('[title="留言數"]', '1')
        ->assertNoJavaScriptErrors();
});

test('a root comment already loaded by pagination is moved to the top and counted once', function () {
    $user = loginAsUser();
    $post = Post::factory()->create();
    Comment::factory()->create(['post_id' => $post->id, 'body' => 'Oldest comment']);
    Comment::factory()->count(10)->create(['post_id' => $post->id]);
    $cards = '[data-test-id="comments.root-list"] > [data-test-id="comments.card"]';

    $page = visit($post->link_with_slug)->resize(1280, 800);
    $page
        ->click('排序依據')
        ->click('由舊到新')
        ->assertSeeIn($cards.':first-child', 'Oldest comment');

    // Deliver the same saved comment via pagination before the create response.
    $saved = Comment::factory()->create(['post_id' => $post->id, 'user_id' => $user->id, 'body' => 'Concurrent root']);
    Route::post('/posts/{post}/comments', fn (CommentService $service) => response()->json([
        'comment' => $service->formatComment($saved),
    ], 201));

    $page->script('window.scrollTo({ top: document.documentElement.scrollHeight, behavior: "instant" })');
    $page
        ->assertSee('Concurrent root')
        ->assertSeeIn('[title="留言數"]', '11')
        ->click('新增留言')
        ->fill('#create-comment-body', 'Concurrent root')
        ->click('#create-comment-submit-button')
        ->assertSeeIn($cards.':first-child', 'Concurrent root')
        ->assertCount($cards, 12)
        ->assertSeeIn('[title="留言數"]', '12')
        ->assertNoJavaScriptErrors();
});
