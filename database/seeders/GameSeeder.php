<?php

namespace Database\Seeders;

use App\Models\Game;
use Illuminate\Database\Seeder;

/**
 * Registers the classic games in the library (database/data/games.php).
 *
 * Safe to run on every start: a game already in the library is left exactly
 * as it is, so a steward's changes to its shelf, description, minimum age or
 * publishing are never overwritten. Only missing games are added.
 */
class GameSeeder extends Seeder
{
    public function run(): void
    {
        $order = 0;
        foreach (require database_path('data/games.php') as $slug => [$title, $description, $shelf, $minAge, $players, $picture]) {
            $order += 10;
            Game::query()->firstOrCreate(['slug' => $slug], [
                'title' => $title,
                'description' => $description,
                'shelf' => $shelf,
                'type' => 'classic',
                'min_age' => $minAge,
                'players' => $players,
                'picture' => $picture,
                'path' => "classic/{$slug}.html",
                'published' => true,
                'sort_order' => $order,
            ]);
        }
    }
}
