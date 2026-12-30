<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class EssentialDataSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            CategorySeeder::class,
            LinkSeeder::class,
            DefaultTagSeeder::class,
            SettingSeeder::class,
        ]);
    }
}
