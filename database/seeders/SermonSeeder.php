<?php

namespace Database\Seeders;

use App\Models\Sermon;
use Illuminate\Database\Seeder;

/**
 * The sermon catalogue, from database/data/sermon-library/catalogue.json:
 * code, title, date, place and building for every sermon in the library.
 * Adds missing sermons only; never any paragraph text.
 */
class SermonSeeder extends Seeder
{
    public function run(): void
    {
        $catalogue = json_decode(file_get_contents(database_path('data/sermon-library/catalogue.json')), true);
        if (Sermon::query()->count() >= count($catalogue)) {
            return;
        }
        $have = Sermon::query()->pluck('code')->flip();
        $now = now();
        $rows = [];
        foreach ($catalogue as $entry) {
            if (! isset($have[$entry['code']])) {
                $rows[] = [
                    'code' => $entry['code'], 'title' => $entry['title'], 'date_text' => $entry['date'],
                    'date' => Sermon::dateFromCode($entry['code']), 'location' => $entry['location'],
                    'building' => $entry['building'], 'file' => $entry['file'], 'created_at' => $now, 'updated_at' => $now,
                ];
            }
        }
        foreach (array_chunk($rows, 200) as $chunk) {
            Sermon::query()->insert($chunk);
        }
    }
}
