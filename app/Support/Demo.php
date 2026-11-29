<?php

namespace App\Support;

use App\Models\Game;
use App\Models\GameNight;
use App\Models\Home;
use App\Models\Note;
use App\Models\Person;
use App\Models\Score;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Demo mode (Milestone 13): fills an empty install with the sample family
 * from the prototype (database/data/demo-family.php) and removes it again.
 *
 * Every row it adds is remembered in the `demo` setting. Turning it off
 * removes those rows and everything that hangs on the sample people and
 * homes (scores, badges, notes, reminders, live games they played), and
 * nothing else: people and homes a steward added meanwhile stay.
 */
class Demo
{
    public function __construct(private Settings $settings) {}

    public function isOn(): bool
    {
        return $this->settings->demo() !== null;
    }

    /** Empty: no homes, nobody but stewards, no scores, notes or game nights. */
    public function installIsEmpty(): bool
    {
        return ! Home::query()->exists()
            && ! Person::query()->where('role', '!=', Person::STEWARD)->exists()
            && ! Score::query()->exists()
            && ! Note::query()->exists()
            && ! GameNight::query()->exists();
    }

    public function on(): void
    {
        if ($this->isOn()) {
            return;
        }
        if (! $this->installIsEmpty()) {
            throw new RuntimeException(__('demo.not_empty'));
        }
        $data = require config('install.demo.data');

        DB::transaction(function () use ($data) {
            $ids = ['homes' => [], 'people' => [], 'scores' => [], 'notes' => [], 'game_nights' => []];
            $homes = [];
            $order = 0;
            foreach ($data['homes'] as $key => $h) {
                $home = Home::query()->create([
                    'name' => $h['city'], 'city' => $h['city'], 'latitude' => $h['lat'], 'longitude' => $h['lon'],
                    'timezone' => $h['tz'], 'roof_colour' => $h['roof'], 'sort_order' => ++$order, 'active' => true,
                ]);
                $homes[$key] = $home->id;
                $ids['homes'][] = $home->id;
            }

            // Grown-ups first, so children can name their guardian.
            $people = [];
            $list = $data['people'];
            uasort($list, fn ($a, $b) => isset($a['guardian']) <=> isset($b['guardian']));
            foreach ($list as $key => $p) {
                $person = Person::query()->create([
                    'name' => $p['name'], 'avatar' => $p['avatar'],
                    'role' => isset($p['guardian']) ? Person::CHILD : Person::ADULT,
                    'active' => true, 'home_id' => $homes[$p['home']],
                    'guardian_id' => isset($p['guardian']) ? $people[$p['guardian']] : null,
                    'birth_year' => isset($p['age']) ? (int) now()->year - $p['age'] : null,
                ]);
                $people[$key] = $person->id;
                $ids['people'][] = $person->id;
            }

            // League points from finished classic games (20 each), spread over
            // this season so far.
            $games = Game::query()->where('type', 'classic')->where('published', true)->where('path', 'not like', 'games/%')->orderBy('sort_order')->pluck('id')->all();
            if ($games !== []) {
                $start = Carbon::now()->firstOfQuarter();
                $span = max(1, (int) $start->diffInMinutes(now()->subHour()));
                $rows = [];
                foreach ($data['people'] as $key => $p) {
                    $n = intdiv($p['points'], League::CLASSIC_POINTS);
                    for ($i = 0; $i < $n; $i++) {
                        $at = $start->copy()->addMinutes((int) (($i + 0.5) * $span / max(1, $n)));
                        $rows[] = ['person_id' => $people[$key], 'source' => 'classic', 'game_id' => $games[($i + crc32($key)) % count($games)],
                            'points' => League::CLASSIC_POINTS, 'played_at' => $at, 'created_at' => $at, 'updated_at' => $at];
                    }
                }
                foreach (array_chunk($rows, 100) as $chunk) {
                    Score::query()->insert($chunk);
                }
                $ids['scores'] = Score::query()->whereIn('person_id', $ids['people'])->pluck('id')->all();
            }

            foreach ($data['notes'] as $i => $n) {
                $note = Note::query()->create([
                    'from_id' => $people[$n['from']], 'home_id' => $homes[$n['to']],
                    'kind' => empty($n['knock']) ? 'note' : 'knock', 'phrase_key' => $n['phrase'] ?? null,
                ]);
                $note->forceFill(['created_at' => now()->subHours(3 * ($i + 1)), 'updated_at' => now()->subHours(3 * ($i + 1))])->save();
                $ids['notes'][] = $note->id;
            }

            $night = $data['night'];
            $local = Carbon::now($night['tz'])->next((int) $night['weekday'])->setTimeFromTimeString($night['time']);
            $ids['game_nights'][] = GameNight::query()->create([
                'title' => __('demo.night'), 'starts_at' => $local->copy()->utc(), 'timezone' => $night['tz'],
                'repeat' => 'weekly', 'created_by' => $people[$night['by']],
            ])->id;

            $this->settings->set(['demo' => $ids]);
        });
    }

    public function off(): void
    {
        $ids = $this->settings->demo();
        if ($ids === null) {
            return;
        }
        $people = $ids['people'] ?? [];
        $homes = $ids['homes'] ?? [];

        DB::transaction(function () use ($ids, $people, $homes) {
            // Live games the sample people played or hosted (they cannot sign
            // in, but a steward may have hosted with them on a big screen).
            $players = DB::table('live_players')->whereIn('person_id', $people)->pluck('id');
            DB::table('live_answers')->whereIn('live_player_id', $players)->delete();
            DB::table('live_players')->whereIn('id', $players)->delete();
            $hosted = DB::table('live_games')->whereIn('host_id', $people)->pluck('id');
            $answers = DB::table('live_players')->whereIn('live_game_id', $hosted)->pluck('id');
            DB::table('live_answers')->whereIn('live_player_id', $answers)->delete();
            DB::table('live_players')->whereIn('live_game_id', $hosted)->delete();
            DB::table('live_games')->whereIn('id', $hosted)->delete();

            Score::query()->whereIn('id', $ids['scores'] ?? [])->orWhereIn('person_id', $people)->delete();
            DB::table('badge_person')->whereIn('person_id', $people)->delete();
            Note::query()->whereIn('id', $ids['notes'] ?? [])->orWhereIn('from_id', $people)->orWhereIn('home_id', $homes)->delete();
            DB::table('game_night_person')->whereIn('person_id', $people)->delete();
            $nights = GameNight::query()->whereIn('id', $ids['game_nights'] ?? [])->orWhereIn('created_by', $people)->pluck('id');
            DB::table('game_night_person')->whereIn('game_night_id', $nights)->delete();
            GameNight::query()->whereIn('id', $nights)->delete();
            DB::table('flags')->whereIn('person_id', $people)->delete();
            DB::table('devices')->whereIn('person_id', $people)->delete();
            DB::table('invitations')->whereIn('person_id', $people)->delete();

            // Children first: they point at their guardians.
            Person::query()->whereIn('id', $people)->whereNotNull('guardian_id')->delete();
            Person::query()->whereIn('id', $people)->delete();
            // Anyone a steward placed in a sample home keeps no home.
            Person::query()->whereIn('home_id', $homes)->update(['home_id' => null]);
            Home::query()->whereIn('id', $homes)->delete();

            $this->settings->set(['demo' => null]);
        });
    }
}
