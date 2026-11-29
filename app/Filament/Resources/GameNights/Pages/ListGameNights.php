<?php

namespace App\Filament\Resources\GameNights\Pages;

use App\Filament\Resources\GameNights\GameNightResource;
use Filament\Actions\Action;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;

class ListGameNights extends ListRecords
{
    protected static string $resource = GameNightResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('plan')->label(__('nights.plan'))->icon(Heroicon::OutlinedPlus)->url('/nights/new'),
        ];
    }
}
