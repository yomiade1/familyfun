<?php

namespace Database\Seeders;

use App\Support\Articles;
use Illuminate\Database\Seeder;

/**
 * The starter Discover articles in database/data/articles/ (Milestone 10):
 * live from the first day, "not yet reviewed". Each is seeded once; a
 * steward's changes, and a removed article, are left as they are. Runs after
 * the starter packs, because each article names its quiz.
 */
class ArticleSeeder extends Seeder
{
    public const SHELVES = ['bible', 'message', 'learning'];

    public function run(Articles $articles): void
    {
        foreach (self::SHELVES as $shelf) {
            foreach (require database_path("data/articles/{$shelf}.php") as $starter) {
                $articles->seedStarter($starter, $shelf);
            }
        }
    }
}
