<?php

use App\Models\Tag;
use App\Services\FormatTransferService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

uses(TestCase::class);
uses(RefreshDatabase::class);

beforeEach(function () {
    $this->formatTransferService = $this->app->make(FormatTransferService::class);
});

it('will return empty array, if not pass the tag json string', function () {
    expect($this->formatTransferService->tagsJsonToTagIdsArray())
        ->toBeEmpty();
});

it('can transform tag json to tag ids array, dropping ids that do not exist', function () {
    $tags = Tag::factory()->count(2)->create();

    $tagsJson = json_encode([
        ['id' => $tags[0]->id, 'name' => $tags[0]->name],
        ['id' => $tags[1]->id, 'name' => $tags[1]->name],
        ['id' => 99999, 'name' => 'ghost'],
    ]);

    expect($this->formatTransferService->tagsJsonToTagIdsArray($tagsJson))
        ->toEqualCanonicalizing([$tags[0]->id, $tags[1]->id]);
});
