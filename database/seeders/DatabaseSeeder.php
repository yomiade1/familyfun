<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * What every install needs in its database. Run on every start of the Docker
 * image (docker/entrypoint.sh), after the migrations, so each seeder only
 * adds what is missing and never changes what a steward has edited.
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([GameSeeder::class, SermonSeeder::class, StarterPackSeeder::class, ArticleSeeder::class, PlatformGameSeeder::class, BadgeSeeder::class]);
    }
}
