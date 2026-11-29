<?php

namespace Database\Seeders;

use App\Support\Packs;
use Illuminate\Database\Seeder;

/**
 * The starter quiz packs in database/data/packs/: live from the first day,
 * "not yet reviewed". A pack is seeded once; a steward's changes, and a
 * removed pack, are left as they are.
 */
class StarterPackSeeder extends Seeder
{
    public const SHELVES = ['bible', 'message', 'learning'];

    public function run(Packs $packs): void
    {
        foreach (self::SHELVES as $shelf) {
            foreach (require database_path("data/packs/{$shelf}.php") as $starter) {
                $packs->seedStarter($starter, $shelf);
            }
        }
    }
}
