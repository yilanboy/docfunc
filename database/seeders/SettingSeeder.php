<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Setting;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Cache;

class SettingSeeder extends Seeder
{
    public function run(): void
    {
        $setting = Setting::query()->firstOrCreate(
            ['key' => 'allow_register'],
            [
                'name' => '開放註冊',
                'value' => false,
            ],
        );

        if ($setting->wasRecentlyCreated) {
            Cache::forget('setting:allow_register');
        }
    }
}
