<?php

namespace App\Http\Controllers;

use App\Live\LiveGames;
use App\Models\Home;
use App\Models\Pack;
use App\Models\Person;
use App\Support\Articles;
use App\Support\GameNights;
use App\Support\Moments;
use App\Support\Packs;
use App\Support\Settings;
use App\Support\Village;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

/** The family space's screens. Those not built yet show a "coming soon" panel. Play, the Studio and the League have their own controllers. */
class ShellController
{
    public const SCREENS = ['home', 'play', 'village', 'studio', 'league'];

    private const PICTURES = ['home' => '🏠', 'play' => '🎲', 'village' => '🏡', 'studio' => '🪄', 'league' => '🏆'];

    public function home(Request $request, Settings $settings, GameNights $nights, Moments $moments, LiveGames $live): View
    {
        $me = $request->user();
        $hour = Carbon::now($me->timezone())->hour;
        $greeting = $hour < 12 ? 'morning' : ($hour < 18 ? 'afternoon' : 'evening');

        // Around the family: everyone else, with their local time.
        $others = Person::query()->active()->with('home')->whereKeyNot($me->id)->get()
            ->sortBy(fn (Person $p) => [$p->home?->sort_order ?? PHP_INT_MAX, $p->home_id ?? PHP_INT_MAX, mb_strtolower($p->name)])
            ->values()
            ->map(function (Person $p) {
                $tz = $p->timezone();
                $local = Carbon::now($tz);

                return ['person' => $p, 'tz' => $tz, 'place' => $p->home?->active ? $p->home->city : null,
                    'time' => $local->isoFormat(__('nights.format.time')), 'part' => self::partOfDay($local->hour)];
            });
        $awake = $others->where('part', '!=', 'night');

        // The next game night, in every home.
        $next = $nights->next();
        if ($next) {
            $next += [
                'homes' => $nights->inHomes($next['start']),
                'mine' => $nights->format($next['start']->copy()->setTimezone($me->timezone()), 'date_time'),
                'reminded' => $nights->isReminded($next['night'], $me),
            ];
        }

        // A row of quizzes this person can start live.
        $packs = Pack::query()->published()->has('questions')->withCount('questions')
            ->when($me->isChild(), fn ($q) => $q->where('shelf', 'learning'))
            ->orderByRaw("CASE WHEN origin = 'family' THEN 0 ELSE 1 END")->latest('approved_at')->latest('id')
            ->limit(12)->get()
            ->filter(fn (Pack $p) => $live->canHost($me, $p))->take(4)->values();

        return view('shell.home', [
            'screen' => 'home',
            'greeting' => __("shell.greeting.$greeting", ['name' => $me->name]),
            'picture' => self::PICTURES['home'],
            'review' => $me->isSteward() ? app(Packs::class)->reviewCounts() : null,
            // Discover articles waiting for a steward (Milestone 10); flagged ones count with the rest.
            'articleReview' => $me->isSteward() ? app(Articles::class)->reviewCounts() : null,
            'places' => Home::places(),
            'others' => $others,
            'awake' => $awake->count(),
            'awakeCities' => $awake->map(fn (array $o) => $o['place'] ?? $o['tz'])->unique()->count(),
            'next' => $next,
            'moments' => $moments->recent(),
            'packs' => $packs,
            // Notes and knocks waiting at this person's door (Milestone 9).
            'unread' => app(Village::class)->unread($me),
        ]);
    }

    /** Day (6 am to 7 pm), evening (7 pm to 11 pm) or night (11 pm to 6 am), as on the prototype's Home. */
    public static function partOfDay(int $hour): string
    {
        return $hour >= 6 && $hour < 19 ? 'day' : ($hour >= 19 && $hour < 23 ? 'evening' : 'night');
    }

    public function soon(string $screen): View
    {
        abort_unless(in_array($screen, self::SCREENS, true) && ! in_array($screen, ['home', 'play', 'village', 'studio', 'league'], true), 404);

        return view('shell.soon', ['screen' => $screen, 'picture' => self::PICTURES[$screen]]);
    }
}
