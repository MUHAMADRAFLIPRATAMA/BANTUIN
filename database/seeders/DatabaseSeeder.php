<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            SettingsSeeder::class,
            TermsSeeder::class,
            AdminSeeder::class,
            CategorySeeder::class,
            ZoneSeeder::class,
            ForbiddenServiceSeeder::class,
            AiPromptSeeder::class,
            AiKnowledgeSeeder::class,
        ]);
    }
}
