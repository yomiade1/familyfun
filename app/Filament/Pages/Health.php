<?php

namespace App\Filament\Pages;

use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;

/**
 * Health (Milestone 13): the version, the last backup, disk space, the
 * database, and whether the live connection works, from the server and from
 * this browser.
 */
class Health extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedHeart;

    protected static ?string $slug = 'health';

    protected static ?int $navigationSort = 8;

    protected string $view = 'filament.health';

    public static function getNavigationLabel(): string
    {
        return __('health.nav');
    }

    public function getTitle(): string|Htmlable
    {
        return __('health.title');
    }
}
