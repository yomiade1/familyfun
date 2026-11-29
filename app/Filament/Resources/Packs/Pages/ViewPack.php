<?php

namespace App\Filament\Resources\Packs\Pages;

use App\Filament\Resources\Packs\PackResource;
use Filament\Resources\Pages\ViewRecord;

class ViewPack extends ViewRecord
{
    protected static string $resource = PackResource::class;

    protected function getHeaderActions(): array
    {
        return array_map(fn ($a) => $a->after(fn () => $this->refreshFormData([])), PackResource::actions());
    }
}
