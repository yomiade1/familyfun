<?php

namespace App\Http\Controllers;

use App\Models\Game;
use App\Models\GameItem;
use App\Models\Sermon;
use App\Support\GameItems;
use App\Support\Packs;
use App\Support\Scripture;
use App\Support\SermonText;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * The steward's screen to add, correct and remove the items of the Bible
 * and Message games (Milestone 11), with the Studio's sermon and Scripture
 * pickers. Listed, reviewed and flagged in the steward screens' Game items
 * (App\Filament\Resources\GameItems). A steward's item counts as reviewed.
 */
class GameItemController
{
    public function __construct(private GameItems $items) {}

    public function create(Request $request, string $game): View
    {
        $game = $this->game($game);

        return $this->form($game, null, $request->old() ? $this->items->clean($game->slug, $request->old()) : $this->items->blank($game->slug));
    }

    public function store(Request $request, string $game): RedirectResponse
    {
        $game = $this->game($game);
        $item = $this->items->save($game, $request->except(['_token', '_method']), $request->user());

        return redirect("/studio/game-items/{$item->id}")->with('toast', __('made_games.steward.saved'));
    }

    public function edit(Request $request, int $item): View
    {
        $item = GameItem::query()->with('game', 'sermon')->findOrFail($item);
        abort_unless(GameItems::isKind($item->kind()), 404);

        return $this->form($item->game, $item, $request->old() ? $this->items->clean($item->kind(), $request->old()) : $this->items->dataOf($item));
    }

    public function update(Request $request, int $item): RedirectResponse
    {
        $item = GameItem::query()->with('game')->findOrFail($item);
        abort_unless(GameItems::isKind($item->kind()), 404);
        $this->items->save($item->game, $request->except(['_token', '_method']), $request->user(), $item);

        return redirect("/studio/game-items/{$item->id}")->with('toast', __('made_games.steward.saved'));
    }

    public function destroy(Request $request, int $item, Packs $packs): RedirectResponse
    {
        $item = GameItem::query()->findOrFail($item);
        $packs->remove($item, $request->user());

        return redirect('/steward/game-items')->with('toast', __('made_games.steward.removed'));
    }

    private function game(string $slug): Game
    {
        $game = Game::query()->where('slug', $slug)->first();
        abort_unless($game && GameItems::isKind($slug), 404);

        return $game;
    }

    /** @param  array<string, mixed>  $data */
    private function form(Game $game, ?GameItem $item, array $data): View
    {
        return view('studio.game-item', [
            'screen' => 'studio',
            'game' => $game,
            'kind' => $game->slug,
            'item' => $item,
            'data' => $data,
            'books' => Scripture::books(),
            'textInstalled' => app(SermonText::class)->installed(),
            'others' => collect($data['others'] ?? [])->map(fn ($code) => $code ? Sermon::query()->where('code', $code)->first() : null)->all(),
            'studioData' => ['strings' => [
                'noneFound' => __('studio.sermon.none_found'), 'chosen' => __('studio.sermon.chosen', ['label' => ':label']),
                'noParagraph' => __('studio.sermon.no_paragraph'), 'searchNone' => __('studio.sermon.search_none'),
                'use' => __('studio.sermon.use', ['n' => ':n', 'code' => ':code']),
            ]],
        ]);
    }
}
