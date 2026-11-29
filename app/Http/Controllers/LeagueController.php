<?php

namespace App\Http\Controllers;

use App\Models\Game;
use App\Support\Badges;
use App\Support\League;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

/** The League screen (Milestone 8), and classic games reporting that they are finished. */
class LeagueController
{
    public function __construct(private League $league) {}

    /** Players, houses ranked by average, and this person's badges, for one season. */
    public function index(Request $request, Badges $badges): View
    {
        abort_unless($this->league->shown(), 404);

        $seasons = $this->league->seasons();
        $key = $request->query('season');
        $season = is_string($key) && $key !== '' ? $this->league->season($key) : $seasons[0];
        abort_unless($season !== null, 404);

        $players = $this->league->players($season);

        return view('league.index', [
            'screen' => 'league',
            'season' => $season,
            'current' => $season['key'] === $seasons[0]['key'],
            'seasons' => $seasons,
            'players' => $players,
            'houses' => $this->league->houses($players),
            'badges' => $badges->for($request->user()),
        ]);
    }

    /**
     * A classic game page says it is finished (public/classic/scores.js).
     * Always answers 200, so the game page never shows an error: `recorded`
     * says whether it counted.
     */
    public function classic(Request $request): JsonResponse
    {
        $slug = $request->input('game');
        $game = is_string($slug) ? Game::query()->where('slug', $slug)->first() : null;
        // A game finished offline arrives later with the time it was played (Milestone 12).
        $at = $request->input('played_at');
        $playedAt = null;
        if (is_string($at) && $at !== '') {
            try {
                $playedAt = Carbon::parse($at);
            } catch (\Throwable) {
                $playedAt = null;
            }
        }
        $score = $game ? $this->league->recordClassic($request->user(), $game, $playedAt) : null;

        return response()->json(['recorded' => $score !== null, 'points' => $score?->points]);
    }
}
