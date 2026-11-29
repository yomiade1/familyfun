<?php

namespace App\Providers\Filament;

use App\Filament\Pages\Backups;
use App\Filament\Pages\Health;
use App\Filament\Pages\SermonLibrary;
use App\Filament\Pages\Settings as SettingsPage;
use App\Filament\Resources\Articles\ArticleResource;
use App\Filament\Resources\GameItems\GameItemResource;
use App\Filament\Resources\GameNights\GameNightResource;
use App\Filament\Resources\Games\GameResource;
use App\Filament\Resources\Homes\HomeResource;
use App\Filament\Resources\Notes\NoteResource;
use App\Filament\Resources\Packs\PackResource;
use App\Filament\Resources\People\PersonResource;
use App\Http\Middleware\EnsureSetupComplete;
use App\Http\Middleware\EnsureSteward;
use App\Http\Middleware\SetLocale;
use App\Support\Settings;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\NavigationItem;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\Support\Icons\Heroicon;
use Filament\View\PanelsRenderHook;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\HtmlString;
use Illuminate\View\Middleware\ShareErrorsFromSession;

/** The steward screens at /steward. Stewards only; Filament keeps its own look. */
class StewardPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('steward')
            ->path('steward')
            ->brandName(fn () => app(Settings::class)->familyName())
            ->colors(fn () => ['primary' => Color::hex(app(Settings::class)->accentColour())])
            // Signing out is done in the family space, on "Who's playing?".
            ->userMenu(false)
            ->homeUrl(fn () => SettingsPage::getUrl())
            ->pages([SettingsPage::class, SermonLibrary::class, Backups::class, Health::class])
            ->resources([PersonResource::class, HomeResource::class, GameResource::class, PackResource::class, ArticleResource::class, GameItemResource::class, GameNightResource::class, NoteResource::class])
            // Every page's footer links to the credits.
            ->renderHook(PanelsRenderHook::FOOTER, fn () => view('partials.foot'))
            // Contrast and focus fixes from the accessibility audit (Milestone 12),
            // inline so the steward pages make no more requests than before.
            ->renderHook(PanelsRenderHook::HEAD_END, fn () => new HtmlString('<style>'.file_get_contents(public_path('app/steward.css')).'</style>'))
            ->navigationItems([
                NavigationItem::make('family-space')
                    ->label(fn () => __('steward.back'))
                    ->url(fn () => route('home'))
                    ->icon(Heroicon::OutlinedArrowLeft)
                    ->sort(100),
            ])
            ->middleware([
                EncryptCookies::class,
                // The language chosen on this browser (Milestone 12).
                SetLocale::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                ShareErrorsFromSession::class,
                VerifyCsrfToken::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
                EnsureSetupComplete::class,
            ])
            ->authMiddleware([EnsureSteward::class]);
    }
}
