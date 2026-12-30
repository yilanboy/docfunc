<?php

declare(strict_types=1);

use App\Enums\CommentOrderOptions;
use App\Models\Comment;
use App\Models\Post;
use App\Models\User;
use App\Services\CommentService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\RateLimiter;
use Random\Engine\Mt19937;
use Random\Randomizer;

use function Pest\Laravel\deleteJson;
use function Pest\Laravel\get;
use function Pest\Laravel\getJson;
use function Pest\Laravel\patchJson;
use function Pest\Laravel\postJson;

describe('property 1: cursor partition completeness and monotonicity', function () {
    test('root and children cursor pagination strictly partition every comment without duplicates or gaps', function (int $seed) {
        $rng = new Randomizer(new Mt19937($seed));
        $post = Post::factory()->create();
        $otherPost = Post::factory()->create();

        Comment::factory()->count(2)->create(['post_id' => $otherPost->id]);

        $rootCount = $rng->getInt(0, 35);
        $replyPool = [0, 0, 0, 1, 1, 2, 3, 5];

        /** @var list<int> $expectedRootIds */
        $expectedRootIds = [];
        /** @var array<int, list<int>> $expectedChildren */
        $expectedChildren = [];
        $busiestRootId = null;
        $maxReplies = -1;

        for ($i = 0; $i < $rootCount; $i++) {
            $isGuest = $rng->getInt(0, 3) === 0;
            $root = Comment::factory()->create([
                'post_id' => $post->id,
                'user_id' => $isGuest ? null : User::factory(),
            ]);

            $expectedRootIds[] = $root->id;
            $expectedChildren[$root->id] = [];

            $replyCount = $replyPool[$rng->getInt(0, count($replyPool) - 1)];

            if ($replyCount > $maxReplies) {
                $maxReplies = $replyCount;
                $busiestRootId = $root->id;
            }

            for ($j = 0; $j < $replyCount; $j++) {
                $child = Comment::factory()->create([
                    'post_id'    => $post->id,
                    'parent_id'  => $root->id,
                    'user_id'    => $rng->getInt(0, 3) === 0 ? null : User::factory(),
                    'created_at' => now()->subMinutes(5),
                ]);
                $expectedChildren[$root->id][] = $child->id;
            }
        }

        // Force the busiest root to cross page boundaries with deliberate same-second created_at ties
        if ($busiestRootId !== null) {
            $tieTimestamp = now()->subMinutes(2)->startOfSecond();

            while (count($expectedChildren[$busiestRootId]) < 12) {
                $child = Comment::factory()->create([
                    'post_id'    => $post->id,
                    'parent_id'  => $busiestRootId,
                    'created_at' => $tieTimestamp,
                ]);
                $expectedChildren[$busiestRootId][] = $child->id;
            }
        }

        $sortedExpectedRoots = $expectedRootIds;
        sort($sortedExpectedRoots);

        $maxPages = intdiv($rootCount, CommentService::PER_PAGE) + 3;

        foreach (CommentOrderOptions::cases() as $order) {
            /** @var list<array<string, mixed>> $collected */
            $collected = [];
            $cursor = null;
            $pages = 0;

            do {
                $query = ['post' => $post->id, 'order' => $order->value];
                if ($cursor !== null) {
                    $query['cursor'] = $cursor;
                }

                $response = getJson(route('posts.comments.index', $query))->assertOk();
                /** @var list<array<string, mixed>> $items */
                $items = $response->json('comments');
                $hasMore = (bool) $response->json('hasMore');
                $nextCursor = $response->json('nextCursor');

                expect(count($items))->toBeLessThanOrEqual(CommentService::PER_PAGE);
                expect($hasMore)->toBe($nextCursor !== null);

                foreach ($items as $item) {
                    expect($item)->not->toHaveKey('user_email');
                    expect($item['user_gravatar_url'] === null)->toBe($item['user_id'] === null);
                    $collected[] = $item;
                }

                $cursor = is_string($nextCursor) ? $nextCursor : null;
                $pages++;
                expect($pages)->toBeLessThanOrEqual($maxPages);
            } while ($cursor !== null);

            $collectedIds = array_map(
                static fn (array $item): int => is_int($item['id']) ? $item['id'] : 0,
                $collected,
            );
            $sortedCollectedIds = $collectedIds;
            sort($sortedCollectedIds);

            expect($sortedCollectedIds)->toBe($sortedExpectedRoots);

            for ($i = 0; $i < count($collected) - 1; $i++) {
                $curId = is_int($collected[$i]['id']) ? $collected[$i]['id'] : 0;
                $nextId = is_int($collected[$i + 1]['id']) ? $collected[$i + 1]['id'] : 0;
                $curCount = is_int($collected[$i]['children_count']) ? $collected[$i]['children_count'] : 0;
                $nextCount = is_int($collected[$i + 1]['children_count']) ? $collected[$i + 1]['children_count'] : 0;

                if ($order === CommentOrderOptions::LATEST) {
                    expect($curId)->toBeGreaterThan($nextId);
                } elseif ($order === CommentOrderOptions::OLDEST) {
                    expect($curId)->toBeLessThan($nextId);
                } else {
                    expect($curCount > $nextCount || ($curCount === $nextCount && $curId > $nextId))->toBeTrue();
                }
            }
        }

        if ($busiestRootId !== null) {
            /** @var list<array<string, mixed>> $collectedChildren */
            $collectedChildren = [];
            $cursor = null;
            $pages = 0;
            $maxChildPages = intdiv(count($expectedChildren[$busiestRootId]), CommentService::PER_PAGE) + 3;

            do {
                $query = ['comment' => $busiestRootId];
                if ($cursor !== null) {
                    $query['cursor'] = $cursor;
                }

                $response = getJson(route('comments.children.index', $query))->assertOk();
                /** @var list<array<string, mixed>> $items */
                $items = $response->json('comments');
                $hasMore = (bool) $response->json('hasMore');
                $nextCursor = $response->json('nextCursor');

                expect(count($items))->toBeLessThanOrEqual(CommentService::PER_PAGE);
                expect($hasMore)->toBe($nextCursor !== null);

                foreach ($items as $item) {
                    expect($item)->not->toHaveKey('user_email');
                    $collectedChildren[] = $item;
                }

                $cursor = is_string($nextCursor) ? $nextCursor : null;
                $pages++;
                expect($pages)->toBeLessThanOrEqual($maxChildPages);
            } while ($cursor !== null);

            $childIds = array_map(
                static fn (array $item): int => is_int($item['id']) ? $item['id'] : 0,
                $collectedChildren,
            );
            $sortedChildIds = $childIds;
            sort($sortedChildIds);
            $sortedExpectedChildIds = $expectedChildren[$busiestRootId];
            sort($sortedExpectedChildIds);

            expect($sortedChildIds)->toBe($sortedExpectedChildIds);

            for ($i = 0; $i < count($collectedChildren) - 1; $i++) {
                $curTime = is_string($collectedChildren[$i]['created_at']) ? $collectedChildren[$i]['created_at'] : '';
                $nextTime = is_string($collectedChildren[$i + 1]['created_at']) ? $collectedChildren[$i + 1]['created_at'] : '';
                $curId = is_int($collectedChildren[$i]['id']) ? $collectedChildren[$i]['id'] : 0;
                $nextId = is_int($collectedChildren[$i + 1]['id']) ? $collectedChildren[$i + 1]['id'] : 0;

                expect($curTime < $nextTime || ($curTime === $nextTime && $curId < $nextId))->toBeTrue();
            }
        }
    })->with([101, 202, 303]);
});

describe('property 2: stateful random-walk invariants', function () {
    test('random sequences preserve count conservation, tree depth <= 2, post locality, authorship, and edit flags', function (int $seed) {
        $this->freezeTime();

        $rng = new Randomizer(new Mt19937($seed));
        $postAuthor = User::factory()->create();
        $userA = User::factory()->create();
        $userB = User::factory()->create();
        $post = Post::factory()->create(['user_id' => $postAuthor->id]);
        $otherPost = Post::factory()->create();
        $otherPostComment = Comment::factory()->create(['post_id' => $otherPost->id]);

        /** @var list<User|null> $actors */
        $actors = [$postAuthor, $userA, $userB, null];

        /** @var array<int, list<int>> $roots rootId => list<childId> */
        $roots = [];
        /** @var array<int, int|null> $owners commentId => userId|null */
        $owners = [];
        /** @var array<int, bool> $edited commentId => bool */
        $edited = [];

        $clearRateLimits = static function () use ($actors): void {
            RateLimiter::clear('create-comment:ip:127.0.0.1');
            foreach ($actors as $actor) {
                if ($actor !== null) {
                    RateLimiter::clear('create-comment:user:'.$actor->id);
                }
            }
        };

        $switchActor = static function (?User $actor): void {
            if ($actor === null) {
                Auth::logout();
            } else {
                loginAsUser($actor);
            }
        };

        for ($step = 0; $step < 40; $step++) {
            $actor = $actors[$rng->getInt(0, count($actors) - 1)];
            $switchActor($actor);

            $allRootIds = array_keys($roots);
            $allChildIds = [];
            foreach ($roots as $children) {
                foreach ($children as $childId) {
                    $allChildIds[] = $childId;
                }
            }
            $allIds = array_merge($allRootIds, $allChildIds);

            $roll = $rng->getInt(0, 99);

            if ($allIds === [] || $roll < 25) {
                $clearRateLimits();
                $body = "Root step {$step} **bold**";
                $response = postJson(route('posts.comments.store', $post->id), [
                    'body'          => $body,
                    'captchaToken'  => 'fake-captcha-response',
                    'user_id'       => $userB->id,
                    'updated_at'    => now()->subDay()->toISOString(),
                    'rendered_body' => '<script>alert(1)</script>',
                ])->assertCreated();

                $id = (int) $response->json('comment.id');
                expect($response->json('comment.user_id'))->toBe($actor?->id)
                    ->and($response->json('comment.parent_id'))->toBeNull()
                    ->and($response->json('comment.is_edited'))->toBeFalse()
                    ->and($response->json('comment.rendered_body'))->toContain('<strong>bold</strong>')
                    ->and($response->json('comment.rendered_body'))->not->toContain('<script');

                $roots[$id] = [];
                $owners[$id] = $actor?->id;
                $edited[$id] = false;
            } elseif ($roll < 50 && $allRootIds !== []) {
                $clearRateLimits();
                $parentId = $allRootIds[$rng->getInt(0, count($allRootIds) - 1)];
                $body = "Reply step {$step} _em_";

                $response = postJson(route('posts.comments.store', $post->id), [
                    'parent_id'    => $parentId,
                    'body'         => $body,
                    'captchaToken' => 'fake-captcha-response',
                    'user_id'      => $userA->id,
                ])->assertCreated();

                $id = (int) $response->json('comment.id');
                expect($response->json('comment.user_id'))->toBe($actor?->id)
                    ->and($response->json('comment.parent_id'))->toBe($parentId)
                    ->and($response->json('comment.is_edited'))->toBeFalse()
                    ->and($response->json('comment.rendered_body'))->toContain('<em>em</em>');

                $roots[$parentId][] = $id;
                $owners[$id] = $actor?->id;
                $edited[$id] = false;
            } elseif ($roll < 65) {
                $clearRateLimits();
                $invalidParentId = match ($rng->getInt(0, 2)) {
                    0 => $allChildIds !== [] ? $allChildIds[$rng->getInt(0, count($allChildIds) - 1)] : 999999,
                    1 => $otherPostComment->id,
                    default => 999999,
                };

                postJson(route('posts.comments.store', $post->id), [
                    'parent_id'    => $invalidParentId,
                    'body'         => "Invalid reply {$step}",
                    'captchaToken' => 'fake-captcha-response',
                ])->assertUnprocessable();
            } elseif ($roll < 82) {
                $targetId = $allIds[$rng->getInt(0, count($allIds) - 1)];
                $before = Comment::query()->findOrFail($targetId);

                if ($actor !== null && $owners[$targetId] === $actor->id) {
                    $this->travel(1)->second();
                }

                $response = patchJson(route('comments.update', $targetId), [
                    'body'          => "Edited step {$step} `code`",
                    'user_id'       => $userB->id,
                    'post_id'       => $otherPost->id,
                    'parent_id'     => $otherPostComment->id,
                    'rendered_body' => '<script>evil()</script>',
                ]);

                if ($actor === null) {
                    $response->assertUnauthorized();
                } elseif ($owners[$targetId] === $actor->id) {
                    $response->assertOk()
                        ->assertJsonPath('comment.is_edited', true);

                    $after = $before->fresh();
                    expect($after->user_id)->toBe($before->user_id)
                        ->and($after->post_id)->toBe($before->post_id)
                        ->and($after->parent_id)->toBe($before->parent_id)
                        ->and($after->created_at->toISOString())->toBe($before->created_at->toISOString())
                        ->and($after->rendered_body)->toContain('<code>code</code>')
                        ->and($after->rendered_body)->not->toContain('<script');

                    $edited[$targetId] = true;
                } else {
                    $response->assertForbidden();
                    expect($before->fresh()->body)->toBe($before->body);
                }
            } else {
                $targetId = $allIds[$rng->getInt(0, count($allIds) - 1)];
                $response = deleteJson(route('comments.destroy', $targetId));

                if ($actor === null) {
                    $response->assertUnauthorized();
                } elseif ($owners[$targetId] === $actor->id || $actor->id === $post->user_id) {
                    $response->assertOk();

                    if (array_key_exists($targetId, $roots)) {
                        foreach ($roots[$targetId] as $childId) {
                            unset($owners[$childId], $edited[$childId]);
                        }
                        unset($roots[$targetId], $owners[$targetId], $edited[$targetId]);
                    } else {
                        foreach ($roots as $rootId => $children) {
                            $roots[$rootId] = array_values(array_filter(
                                $children,
                                static fn (int $cid): bool => $cid !== $targetId,
                            ));
                        }
                        unset($owners[$targetId], $edited[$targetId]);
                    }
                } else {
                    $response->assertForbidden();
                }
            }

            // Global invariants after every single step
            $expectedTotal = count($roots) + array_sum(array_map('count', $roots));
            expect(Comment::query()->where('post_id', $post->id)->count())->toBe($expectedTotal);

            $deepReplies = Comment::query()
                ->where('post_id', $post->id)
                ->whereNotNull('parent_id')
                ->whereHas('parent', fn ($q) => $q->whereNotNull('parent_id'))
                ->count();
            expect($deepReplies)->toBe(0);

            $crossPostReplies = Comment::query()
                ->where('post_id', $post->id)
                ->whereNotNull('parent_id')
                ->whereHas('parent', fn ($q) => $q->where('post_id', '!=', $post->id))
                ->count();
            expect($crossPostReplies)->toBe(0);
        }

        // Verify API view matches the reference model
        Auth::logout();
        $cursor = null;
        /** @var array<int, array<string, mixed>> $apiRoots */
        $apiRoots = [];

        do {
            $query = ['post' => $post->id];
            if ($cursor !== null) {
                $query['cursor'] = $cursor;
            }

            $res = getJson(route('posts.comments.index', $query))->assertOk();
            /** @var list<array<string, mixed>> $items */
            $items = $res->json('comments');
            foreach ($items as $item) {
                $apiRoots[(int) $item['id']] = $item;
            }
            $nextCursor = $res->json('nextCursor');
            $cursor = is_string($nextCursor) ? $nextCursor : null;
        } while ($cursor !== null);

        expect(count($apiRoots))->toBe(count($roots));
        foreach ($roots as $rootId => $children) {
            expect($apiRoots[$rootId]['children_count'])->toBe(count($children))
                ->and($apiRoots[$rootId]['is_edited'])->toBe($edited[$rootId]);
        }
    })->with([404, 505]);
});

describe('property 3: private and soft-deleted post authorization matrix', function () {
    test('enforces access control across all endpoints without 500 crashes', function (string $postState, string $actorKind) {
        $postAuthor = User::factory()->create();
        $commentAuthor = User::factory()->create();
        $otherUser = User::factory()->create();

        $post = Post::factory()->create([
            'user_id'    => $postAuthor->id,
            'is_private' => $postState === 'private',
        ]);
        $parent = Comment::factory()->create([
            'post_id' => $post->id,
            'user_id' => $commentAuthor->id,
        ]);

        if ($postState === 'soft_deleted') {
            $post->delete();
        }

        if ($actorKind === 'other') {
            loginAsUser($otherUser);
        } elseif ($actorKind === 'post_author') {
            loginAsUser($postAuthor);
        }

        $expectedReadStatus = match (true) {
            $postState === 'soft_deleted' => 404,
            $postState === 'private' && $actorKind !== 'post_author' => 403,
            default => 200,
        };
        $expectedStoreStatus = match (true) {
            $postState === 'soft_deleted' => 404,
            $postState === 'private' && $actorKind !== 'post_author' => 403,
            default => 201,
        };
        $expectedDestroyStatus = match (true) {
            $actorKind === 'guest' => 401,
            $postState === 'soft_deleted' => 403,
            $actorKind === 'post_author' => 200,
            default => 403,
        };

        getJson(route('posts.comments.index', $post->id))->assertStatus($expectedReadStatus);
        getJson(route('comments.children.index', $parent->id))->assertStatus($expectedReadStatus);
        get(route('comments.show', $parent->id))->assertStatus($expectedReadStatus);

        $beforeHttpCount = count(Http::recorded());
        postJson(route('posts.comments.store', $post->id), [
            'body'         => 'Matrix authorization test body',
            'captchaToken' => 'fake-captcha-response',
        ])->assertStatus($expectedStoreStatus);

        if ($expectedStoreStatus !== 201) {
            expect(count(Http::recorded()))->toBe($beforeHttpCount);
        }

        deleteJson(route('comments.destroy', $parent->id))->assertStatus($expectedDestroyStatus);
    })->with(['public', 'private', 'soft_deleted'])->with(['guest', 'other', 'post_author']);
});

describe('property 4: validation atomicity and field immutability', function () {
    test('invalid bodies fail atomically without calling captcha or mutating database state', function (string $invalidBody) {
        $timestamp = now()->subMinute()->startOfSecond();
        $post = Post::factory()->create();
        $comment = Comment::factory()->create([
            'post_id'    => $post->id,
            'body'       => 'Original valid body',
            'created_at' => $timestamp,
            'updated_at' => $timestamp,
        ]);

        postJson(route('posts.comments.store', $post->id), [
            'body'         => $invalidBody,
            'captchaToken' => 'fake-captcha-response',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('body');

        Http::assertNothingSent();
        expect(Comment::query()->where('post_id', $post->id)->count())->toBe(1);

        loginAsUser($comment->user_id);
        patchJson(route('comments.update', $comment->id), [
            'body' => $invalidBody,
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('body');

        $fresh = $comment->fresh();
        expect($fresh->body)->toBe('Original valid body')
            ->and($fresh->rendered_body)->toBe($comment->rendered_body)
            ->and($fresh->updated_at->toISOString())->toBe($timestamp->toISOString());
    })->with([
        'empty'            => [''],
        'whitespace only'  => ['     '],
        'single ascii'     => ['a'],
        '4 ascii chars'    => ['abcd'],
        '4 CJK chars'      => ['一二三四'],
        '2001 ascii chars' => [str_repeat('x', 2001)],
        '2001 CJK chars'   => [str_repeat('中', 2001)],
    ]);

    test('hostile extra fields cannot spoof ownership, timestamps, parent, post, or rendered_body', function () {
        $this->freezeTime();

        $post = Post::factory()->create();
        $otherPost = Post::factory()->create();
        $otherComment = Comment::factory()->create(['post_id' => $otherPost->id]);
        $victim = User::factory()->create();
        $actor = loginAsUser();

        $createdResponse = postJson(route('posts.comments.store', $post->id), [
            'body'          => 'Legit **body**',
            'captchaToken'  => 'fake-captcha-response',
            'user_id'       => $victim->id,
            'updated_at'    => '2020-01-01T00:00:00.000000Z',
            'rendered_body' => '<img src=x onerror=alert(1)>',
            'created_at'    => '2020-01-01T00:00:00.000000Z',
        ])->assertCreated();

        $created = Comment::query()->findOrFail((int) $createdResponse->json('comment.id'));
        expect($created->user_id)->toBe($actor->id)
            ->and($created->created_at->eq($created->updated_at))->toBeTrue()
            ->and($created->rendered_body)->not->toContain('onerror=')
            ->and($created->rendered_body)->toContain('<strong>body</strong>');

        $originalCreatedAt = $created->created_at->toISOString();

        $this->travel(1)->second();

        patchJson(route('comments.update', $created->id), [
            'body'          => 'Updated _body_',
            'user_id'       => $victim->id,
            'post_id'       => $otherPost->id,
            'parent_id'     => $otherComment->id,
            'rendered_body' => '<script>alert(2)</script>',
            'created_at'    => '1999-01-01T00:00:00.000000Z',
        ])->assertOk();

        $updated = $created->fresh();
        expect($updated->user_id)->toBe($actor->id)
            ->and($updated->post_id)->toBe($post->id)
            ->and($updated->parent_id)->toBeNull()
            ->and($updated->created_at->toISOString())->toBe($originalCreatedAt)
            ->and($updated->updated_at->gt($updated->created_at))->toBeTrue()
            ->and($updated->rendered_body)->not->toContain('<script')
            ->and($updated->rendered_body)->toContain('<em>body</em>');
    });
});

describe('property 5: markdown sanitization and no-heading fuzzing', function () {
    test('strips dangerous html, unsafe links, and headings across adversarial and random inputs', function () {
        $service = app(CommentService::class);
        $rng = new Randomizer(new Mt19937(707));

        $fragments = [
            '# Heading 1',
            '## Heading 2',
            '### Heading 3',
            '#### Heading 4',
            '##### Heading 5',
            '###### Heading 6',
            '<script>alert(1)</script>',
            '<SCRIPT SRC="https://evil.test/x.js"></SCRIPT>',
            '<iframe src="https://evil.test"></iframe>',
            '<svg onload="alert(1)"></svg>',
            '<img src="x" onerror="alert(1)">',
            '[click](javascript:alert(1))',
            '[click](JAVASCRIPT:alert(1))',
            '[click](vbscript:msgbox(1))',
            'Normal **bold** and _italic_ and `code`',
            '[external](https://example.com)',
            str_repeat('> ', 20).'deep quote',
        ];

        $samples = $fragments;
        for ($i = 0; $i < 40; $i++) {
            $pick = [];
            $count = $rng->getInt(1, 4);
            for ($j = 0; $j < $count; $j++) {
                $pick[] = $fragments[$rng->getInt(0, count($fragments) - 1)];
            }
            $samples[] = implode("\n\n", $pick);
        }

        foreach ($samples as $markdown) {
            $html = $service->renderMarkdown($markdown);
            $lower = strtolower($html);

            expect($lower)->not->toContain('<script')
                ->and($lower)->not->toContain('<iframe')
                ->and($lower)->not->toContain('<svg')
                ->and($lower)->not->toContain('onerror=')
                ->and($lower)->not->toContain('onload=')
                ->and($lower)->not->toContain('javascript:')
                ->and($lower)->not->toContain('vbscript:')
                ->and($lower)->not->toMatch('/<h[1-6]\b/');
        }

        $externalHtml = $service->renderMarkdown('[example](https://example.com)');
        expect($externalHtml)->toContain('target="_blank"')
            ->and($externalHtml)->toContain('nofollow')
            ->and($externalHtml)->toContain('noopener')
            ->and($externalHtml)->toContain('noreferrer');

        // Spot-check representative adversarial payloads through the preview endpoint
        foreach (array_slice($fragments, 0, 6) as $payload) {
            $response = postJson(route('comments.preview'), ['body' => $payload])->assertOk();
            expect($response->json('html'))->toBe($service->renderMarkdown($payload));
        }
    });
});
