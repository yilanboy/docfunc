<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Link;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Cache;

class LinkSeeder extends Seeder
{
    public function run(): void
    {
        $links = [
            [
                'title' => 'Laravel China 社區',
                'url' => 'https://learnku.com/laravel',
            ],
            [
                'title' => 'Laravel 6.0 初體驗！',
                'url' => 'https://ithelp.ithome.com.tw/users/20120550/ironman/2575',
            ],
            [
                'title' => 'Laracasts',
                'url' => 'https://laracasts.com/',
            ],
            [
                'title' => 'Laravel Business',
                'url' => 'https://www.youtube.com/channel/UCTuplgOBi6tJIlesIboymGA',
            ],
            [
                'title' => 'Andre Madarang',
                'url' => 'https://www.youtube.com/channel/UCtb40EQj2inp8zuaQlLx3iQ',
            ],
        ];

        foreach ($links as $link) {
            Link::query()->firstOrCreate(
                ['url' => $link['url']],
                ['title' => $link['title']],
            );
        }

        Cache::forget('links');
    }
}
