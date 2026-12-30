<?php

declare(strict_types=1);

use App\Models\Category;
use App\Models\Link;
use App\Models\Setting;
use App\Models\Tag;
use Database\Seeders\CategorySeeder;
use Database\Seeders\EssentialDataSeeder;
use Database\Seeders\SettingSeeder;
use Illuminate\Support\Facades\Cache;

it('is idempotent when EssentialDataSeeder is executed multiple times', function () {
    $expectedCategories = [
        [
            'name' => '日常分享',
            'icon' => 'message-circle-more',
            'description' => '想聊啥就聊啥',
            'is_default' => true,
        ],
        [
            'name' => '程式技術',
            'icon' => 'square-terminal',
            'description' => '程式技術交流與分享',
            'is_default' => true,
        ],
        [
            'name' => '電玩遊戲',
            'icon' => 'gamepad-2',
            'description' => '電玩遊戲話題與心得',
            'is_default' => true,
        ],
    ];

    $initialCategoryIds = Category::query()->orderBy('id')->pluck('id')->all();
    $initialLinkIds = Link::query()->orderBy('id')->pluck('id')->all();
    $initialTagIds = Tag::query()->orderBy('id')->pluck('id')->all();
    $initialSettingId = Setting::query()->where('key', 'allow_register')->value('id');

    $this->seed(EssentialDataSeeder::class);
    $this->seed(EssentialDataSeeder::class);

    expect(Category::query()->count())->toBe(3)
        ->and(Category::query()->orderBy('id')->pluck('id')->all())->toBe($initialCategoryIds)
        ->and(Category::query()->orderBy('id')->get(['name', 'icon', 'description', 'is_default'])->toArray())->toBe($expectedCategories)
        ->and(Link::query()->count())->toBe(5)
        ->and(Link::query()->orderBy('id')->pluck('id')->all())->toBe($initialLinkIds)
        ->and(Tag::query()->count())->toBe(105)
        ->and(Tag::query()->orderBy('id')->pluck('id')->all())->toBe($initialTagIds)
        ->and(Setting::query()->count())->toBe(1)
        ->and(Setting::query()->where('key', 'allow_register')->value('id'))->toBe($initialSettingId)
        ->and(Setting::query()->where('key', 'allow_register')->firstOrFail()->value)->toBeFalse();
});

it('updates changed category fields in place by name and clears categories cache', function () {
    $category = Category::query()->where('name', '日常分享')->firstOrFail();
    $category->update([
        'icon' => 'old-icon',
        'description' => 'old description',
        'is_default' => false,
    ]);

    Cache::put('categories', ['stale']);

    $this->seed(CategorySeeder::class);

    $fresh = Category::query()->findOrFail($category->id);

    expect(Category::query()->count())->toBe(3)
        ->and($fresh->id)->toBe($category->id)
        ->and($fresh->icon)->toBe('message-circle-more')
        ->and($fresh->description)->toBe('想聊啥就聊啥')
        ->and($fresh->is_default)->toBeTrue()
        ->and(Cache::has('categories'))->toBeFalse();
});

it('preserves existing allow_register setting value when SettingSeeder runs again', function () {
    $setting = Setting::query()->where('key', 'allow_register')->firstOrFail();
    $setting->update(['value' => true]);

    $this->seed(SettingSeeder::class);

    expect(Setting::query()->count())->toBe(1)
        ->and(Setting::query()->where('key', 'allow_register')->firstOrFail()->value)->toBeTrue();
});
