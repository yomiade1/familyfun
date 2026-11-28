<?php

namespace App\Filament\Resources\People\Pages;

use App\Filament\Resources\People\PersonResource;
use App\Models\Person;
use App\Support\People;
use Filament\Resources\Pages\CreateRecord;

class CreatePerson extends CreateRecord
{
    protected static string $resource = PersonResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['active'] = true;

        return People::prepare($data, null, auth()->user(), 'data.');
    }

    protected function afterCreate(): void
    {
        /** @var Person $person */
        $person = $this->record;
        People::tidy($person);
    }

    /** Adults go straight to their personal link; children back to the list. */
    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl($this->record->isGrownUp() ? 'edit' : 'index', $this->record->isGrownUp() ? ['record' => $this->record] : []);
    }
}
