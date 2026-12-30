<?php

use App\Models\Comment;
use Illuminate\Support\Facades\DB;

test('comments:rerender fills missing rendered_body without changing updated_at', function () {
    $originalUpdatedAt = now()->subDays(3)->startOfSecond();

    $missing = Comment::factory()->create([
        'body'       => 'Missing **html**',
        'created_at' => $originalUpdatedAt,
        'updated_at' => $originalUpdatedAt,
    ]);
    $existing = Comment::factory()->create([
        'body'       => 'Existing _html_',
        'created_at' => $originalUpdatedAt,
        'updated_at' => $originalUpdatedAt,
    ]);

    DB::table('comments')->where('id', $missing->id)->update(['rendered_body' => null]);
    DB::table('comments')->where('id', $existing->id)->update(['rendered_body' => '<p>stale</p>']);

    $this->mockArtisan('comments:rerender')
        ->expectsOutputToContain('Re-rendered 1 comment(s).')
        ->assertSuccessful();

    $missing->refresh();
    $existing->refresh();

    expect($missing->rendered_body)->toContain('<strong>html</strong>')
        ->and($missing->updated_at->toDateTimeString())->toBe($originalUpdatedAt->toDateTimeString())
        ->and($existing->rendered_body)->toBe('<p>stale</p>');
});

test('comments:rerender --all re-renders rows that already have rendered_body', function () {
    $comment = Comment::factory()->create(['body' => 'Fresh **html**']);
    DB::table('comments')->where('id', $comment->id)->update(['rendered_body' => '<p>stale</p>']);

    $this->mockArtisan('comments:rerender', ['--all' => true])
        ->expectsOutputToContain('Re-rendered 1 comment(s).')
        ->assertSuccessful();

    expect($comment->fresh()->rendered_body)->toContain('<strong>html</strong>');
});
