<?php

namespace Database\Seeders;

use App\Models\Game;
use App\Support\GameItems;
use Illuminate\Database\Seeder;

/**
 * The Bible and Message games made for the platform (Milestone 11):
 * registers each in the game library (database/data/platform-games.php) and
 * seeds its starter items (database/data/game-items/{slug}.php), live from
 * the first day and "not yet reviewed". Safe on every start: a game already
 * in the library is left as a steward set it, and each starter item is
 * seeded once (a removed one stays removed). Runs after the sermon
 * catalogue, which the Message items name.
 */
class PlatformGameSeeder extends Seeder
{
    /** After the 31 classic games, which GameSeeder numbers 10 to 310. */
    public const FIRST_ORDER = 1000;

    public function run(GameItems $items): void
    {
        $order = self::FIRST_ORDER;
        foreach (require database_path('data/platform-games.php') as $slug => [$title, $description, $shelf, $minAge, $players, $picture]) {
            $order += 10;
            $game = Game::query()->firstOrCreate(['slug' => $slug], [
                'title' => $title,
                'description' => $description,
                'shelf' => $shelf,
                'type' => 'classic',
                'min_age' => $minAge,
                'players' => $players,
                'picture' => $picture,
                'path' => "games/{$slug}",
                'published' => true,
                'sort_order' => $order,
            ]);
            foreach (require database_path("data/game-items/{$slug}.php") as $i => $starter) {
                $items->seedStarter($game, $starter, $i);
            }
        }
    }
}
