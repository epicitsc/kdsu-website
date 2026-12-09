<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the website content. Admin users are created with:
     *   php artisan kdsu:create-admin you@example.org
     */
    public function run(): void
    {
        $this->call(SiteContentSeeder::class);
    }
}
