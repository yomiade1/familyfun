<?php

namespace App\Filament\Resources\People\Pages;

use App\Filament\Resources\People\PersonResource;
use App\Models\Person;
use App\Support\People;
use Filament\Resources\Pages\EditRecord;

class EditPerson extends EditRecord
{
    protected static string $resource = PersonResource::class;

    protected function getHeaderActions(): array
    {
        return [PersonResource::inviteAction(), PersonResource::activeAction()];
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        /** @var Person $person */
        $person = $this->record;

        return People::prepare($data, $person, auth()->user(), 'data.');
    }

    protected function afterSave(): void
    {
        /** @var Person $person */
        $person = $this->record;
        People::tidy($person);
    }

    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('index');
    }
}
