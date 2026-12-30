<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Cache;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            [
                'name'        => '日常分享',
                'icon'        => 'message-circle-more',
                'description' => '想聊啥就聊啥',
                'is_default'  => true,
            ],
            [
                'name'        => '程式技術',
                'icon'        => 'square-terminal',
                'description' => '程式技術交流與分享',
                'is_default'  => true,
            ],
            [
                'name'        => '電玩遊戲',
                'icon'        => 'gamepad-2',
                'description' => '電玩遊戲話題與心得',
                'is_default'  => true,
            ],
        ];

        foreach ($categories as $category) {
            Category::query()->updateOrCreate(
                ['name' => $category['name']],
                [
                    'icon'        => $category['icon'],
                    'description' => $category['description'],
                    'is_default'  => $category['is_default'],
                ],
            );
        }

        Cache::forget('categories');
    }
}
