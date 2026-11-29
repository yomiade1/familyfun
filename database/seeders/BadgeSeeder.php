<?php

namespace Database\Seeders;

use App\Models\Badge;
use App\Support\Badges;
use Illuminate\Database\Seeder;

/**
 * The starting set of badges (App\Support\Badges::DEFINITIONS). Safe to run
 * on every start: a badge already defined keeps its row (and its awards);
 * only missing badges are added, and the order is kept in step.
 */
class BadgeSeeder extends Seeder
{
    public function run(): void
    {
        $order = 0;
        foreach (Badges::DEFINITIONS as $key => $icon) {
            $order += 10;
            $badge = Badge::query()->firstOrCreate(['key' => $key], ['icon' => $icon, 'sort_order' => $order]);
            if ($badge->sort_order !== $order) {
                $badge->update(['sort_order' => $order]);
            }
        }
    }
}
