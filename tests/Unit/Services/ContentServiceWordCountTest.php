<?php

use App\Services\ContentService;

it('counts zero words for empty or whitespace-only html content', function () {
    expect(ContentService::countWords(''))->toBe([
        'chinese' => 0,
        'english' => 0,
        'total'   => 0,
    ])
        ->and(ContentService::countWords('   <p>&nbsp;</p>   '))->toBe([
            'chinese' => 0,
            'english' => 0,
            'total'   => 0,
        ])
        ->and(ContentService::getWordCount(''))->toBe(0);
});

it('counts mixed chinese characters and english words without counting html markup', function () {
    $html = '<article class="prose-lg"><p>Hello Laravel 世界！我們在寫 Livewire 4。</p></article>';

    expect(ContentService::countWords($html))->toBe([
        'chinese' => 7,
        'english' => 4,
        'total'   => 11,
    ])
        ->and(ContentService::getWordCount($html))->toBe(11)
        ->and(ContentService::getReadTime($html))->toBe(1);
});
