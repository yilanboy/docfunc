<?php

use App\Models\User;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Livewire\Livewire;

test('header checks unread notifications with an exists query instead of loading them', function () {
    $user = User::factory()->create();

    for ($i = 0; $i < 50; $i++) {
        DatabaseNotification::create([
            'id'              => Str::uuid()->toString(),
            'type'            => 'App\Notifications\TestNotification',
            'notifiable_type' => User::class,
            'notifiable_id'   => $user->id,
            'data'            => ['message' => 'test'],
            'read_at'         => null,
        ]);
    }

    $this->actingAs($user);

    DB::enableQueryLog();

    Livewire::test('layouts.header');

    $queries = collect(DB::getQueryLog())->map(fn (array $query): string => strtolower($query['query']));

    expect($queries->count())->toBeLessThanOrEqual(3)
        ->and($queries->contains(fn (string $query): bool => str_contains($query, 'exists')))->toBeTrue();
});
