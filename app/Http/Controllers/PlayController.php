<?php

namespace App\Http\Controllers;

use App\Models\Game;
use App\Models\Pack;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

/**
 * The Play screen: every game the person may see, on its shelf, with an age
 * filter and a search box; and the frame a classic game opens in.
 */
class PlayController
{
    /** The classic site's age pages, and the youngest age each is for. */
    public const AGE_PAGES = ['ages-3-7' => 3, 'ages-8-12' => 8, 'ages-12-up' => 12];

    public function index(Request $request): View
    {
        $me = $request->user();
        $query = trim(mb_substr((string) $request->query('q', ''), 0, 80));
        $age = (int) $request->query('age', 0);
        $age = in_array($age, Game::AGE_STEPS, true) ? $age : null;

        $games = Game::query()->visibleTo($me)->orderBy('sort_order')->orderBy('title')->get();
        $shown = fn (Game $game) => ($age === null || $game->suitsAge($age)) && self::matches($game, $query);
        // Quiz packs (Milestone 5): every visible pack, on its shelf. They have
        // no age, so only the search filters them.
        $packs = Pack::query()->visibleTo($me)
            ->withCount(['questions' => fn ($q) => $me->isSteward() ? $q : $q->where('review_state', '!=', Pack::FLAGGED)])
            ->orderByDesc('starter')->orderBy('title')->get()
            ->filter(fn (Pack $p) => $p->questions_count > 0 || $me->isSteward());

        return view('play.index', [
            'screen' => 'play',
            'shelves' => collect(Game::SHELVES)->mapWithKeys(fn (string $shelf) => [
                $shelf => $games->where('shelf', $shelf)->values(),
            ]),
            'shown' => $shown,
            'packs' => collect(Game::SHELVES)->mapWithKeys(fn (string $shelf) => [$shelf => $packs->where('shelf', $shelf)->values()]),
            'packShown' => fn (Pack $pack) => self::matchesText($pack->title.' '.$pack->description, $query),
            'count' => $games->filter($shown)->count(),
            // "N games match." for every possible N, so the page script can say it in any language.
            'foundTexts' => collect(range(0, $games->count()))->map(fn (int $n) => trans_choice('play.found', $n, ['count' => $n])),
            'query' => $query,
            'age' => $age,
            'ages' => Game::AGE_STEPS,
            'ageLimit' => $me->isChild() ? $me->age() : null,
        ]);
    }

    public function show(Request $request, Game $game): View
    {
        abort_unless($game->type === 'classic' && $game->pageUrl() && $game->isVisibleTo($request->user()), 404);

        return view('play.frame', [
            'game' => $game,
            // For the frame's script: where links inside the game lead. The
            // age pages open the Play screen filtered to their ages.
            'frame' => ['back' => '/play', 'slug' => $game->slug, 'ages' => self::AGE_PAGES],
        ]);
    }

    /** True when every word of the search is in the game's title or description. */
    public static function matches(Game $game, string $query): bool
    {
        return self::matchesText($game->title.' '.$game->description, $query);
    }

    /** True when every word of the search is in the text. */
    public static function matchesText(string $text, string $query): bool
    {
        $text = self::fold($text);
        foreach (preg_split('/\s+/u', self::fold($query), -1, PREG_SPLIT_NO_EMPTY) as $word) {
            if (! str_contains($text, $word)) {
                return false;
            }
        }

        return true;
    }

    /** Lower case, with curly apostrophes made straight, so "noah's" finds "Noah’s". */
    public static function fold(string $text): string
    {
        return mb_strtolower(str_replace(['’', '‘'], "'", $text));
    }

    /** @param  Collection<int, Game>  $games */
    public static function anyShown(Collection $games, callable $shown): bool
    {
        return $games->contains(fn (Game $game) => $shown($game));
    }
}
