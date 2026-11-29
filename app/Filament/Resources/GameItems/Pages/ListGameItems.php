<?php

namespace App\Filament\Resources\GameItems\Pages;

use App\Filament\Resources\GameItems\GameItemResource;
use App\Models\Game;
use App\Support\GameItems;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;

class ListGameItems extends ListRecords
{
    protected static string $resource = GameItemResource::class;

    /** "Add an item": one link per game, to the editor with the Studio's pickers. */
    protected function getHeaderActions(): array
    {
        $games = Game::query()->whereIn('slug', array_keys(GameItems::KINDS))->orderBy('sort_order')->get();

        return [
            ActionGroup::make($games->map(fn (Game $game) => Action::make('add-'.$game->slug)
                ->label(__('made_games.steward.add_to', ['game' => $game->title]))
                ->url("/studio/games/{$game->slug}/new"))->all())
                ->label(__('made_games.steward.add'))->icon(Heroicon::OutlinedPlus)->button(),
        ];
    }
}
