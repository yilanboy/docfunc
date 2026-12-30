<?php

declare(strict_types=1);

use App\Models\Category;
use Illuminate\Support\Facades\Cache;

test('categories:backfill-icons updates legacy bootstrap icons to lucide names and clears cache', function () {
    Cache::put('categories', ['stale']);

    $this->mockArtisan('categories:backfill-icons')
        ->assertSuccessful();

    expect(Category::query()->where('name', '日常分享')->value('icon'))->toBe('message-circle')
        ->and(Category::query()->where('name', '程式技術')->value('icon'))->toBe('square-terminal')
        ->and(Category::query()->where('name', '電玩遊戲')->value('icon'))->toBe('gamepad-2')
        ->and(Cache::has('categories'))->toBeFalse();

    $this->mockArtisan('categories:backfill-icons')
        ->expectsOutput('Updated 0 category icon(s).')
        ->assertSuccessful();
});
