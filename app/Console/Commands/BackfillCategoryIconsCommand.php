<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\Category;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;

class BackfillCategoryIconsCommand extends Command
{
    /**
     * @var string
     */
    protected $signature = 'categories:backfill-icons';

    /**
     * @var string
     */
    protected $description = 'Backfill category icon column values from Bootstrap SVG HTML to Lucide icon names';

    public function handle(): int
    {
        $mappings = [
            ['name' => '日常分享', 'legacy' => 'bi-chat-dots-fill', 'icon' => 'message-circle'],
            ['name' => '程式技術', 'legacy' => 'bi-terminal-fill', 'icon' => 'square-terminal'],
            ['name' => '電玩遊戲', 'legacy' => 'bi-dpad-fill', 'icon' => 'gamepad-2'],
        ];

        $updated = 0;

        foreach ($mappings as $mapping) {
            $count = Category::query()
                ->where('icon', '!=', $mapping['icon'])
                ->where(function ($query) use ($mapping): void {
                    $query->where('name', $mapping['name'])
                        ->orWhereLike('icon', '%'.$mapping['legacy'].'%');
                })
                ->update(['icon' => $mapping['icon']]);

            $updated += $count;
        }

        Cache::forget('categories');

        $this->info("Updated {$updated} category icon(s).");

        return self::SUCCESS;
    }
}
