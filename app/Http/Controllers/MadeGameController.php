<?php

namespace App\Http\Controllers;

use App\Models\Game;
use App\Models\GameItem;
use App\Support\GameItems;
use App\Support\Packs;
use App\Support\Places;
use App\Support\Settings;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * The Bible and Message games made for the platform (Milestone 11). Each is
 * one self-contained page, like the classic games: everything it plays with
 * comes inside the page (its unflagged items and every word it shows), so
 * once it has opened it plays with no connection. It opens in the Play
 * screen's frame and reports a finished game as the classic games do.
 */
class MadeGameController
{
    public function __construct(private GameItems $items) {}

    public function show(Request $request, string $slug, Settings $settings): View
    {
        $me = $request->user();
        $game = Game::query()->where('slug', $slug)->where('path', "games/{$slug}")->first();
        abort_unless($game && GameItems::isKind($slug) && $game->isVisibleTo($me), 404);

        $strings = __('made_games');
        $page = [
            'slug' => $slug,
            'player' => $me->name,
            'canFlag' => ! $me->isChild(),
            'token' => csrf_token(),
            'lang' => str_replace('_', '-', app()->getLocale()),
            'items' => $this->items->forPlay($game),
            'strings' => array_diff_key($strings, array_flip(['games', 'steward', 'errors', 'errors_heading'])) + ['game' => $strings['games'][$slug]],
        ];

        return view('made.show', [
            'game' => $game,
            'text' => $strings['games'][$slug],
            'page' => $page,
            'land' => $slug === 'bible-journeys' ? Places::landPath() : null,
            'liteDefault' => $settings->dataSaverDefault(),
        ]);
    }

    /**
     * A grown-up flags one item from inside its game: it leaves the game for
     * everyone at once (content rule 3). Answers JSON for the page's script.
     */
    public function flag(Request $request, GameItem $item, Packs $packs): JsonResponse
    {
        $data = $request->validate([
            'reason' => ['required', 'string', 'min:3', 'max:'.config('familyfun.flag_reason_max')],
        ], ['reason.*' => __('packs.flag.reason_needed')]);
        abort_unless($item->game && $item->game->isVisibleTo($request->user()), 404);
        $packs->flag($item, $request->user(), $data['reason']);

        return response()->json(['flagged' => true]);
    }
}
