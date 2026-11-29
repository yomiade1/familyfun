<?php

namespace App\Filament\Resources\GameNights;

use App\Filament\Resources\GameNights\Pages\ListGameNights;
use App\Models\GameNight;
use App\Support\GameNights;
use App\Support\Settings;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

/**
 * Every game night, for stewards: when the next one is (in the family's
 * time zone), who hosts it, and a way to change or remove it. Planning and
 * changing a night use the family-facing form (/nights/new), which shows the
 * time in every home before saving.
 */
class GameNightResource extends Resource
{
    protected static ?string $model = GameNight::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendarDays;

    protected static ?int $navigationSort = 8;

    public static function getNavigationLabel(): string
    {
        return __('nights.steward.nav');
    }

    public static function getModelLabel(): string
    {
        return __('nights.steward.singular');
    }

    public static function getPluralModelLabel(): string
    {
        return __('nights.steward.plural');
    }

    public static function table(Table $table): Table
    {
        $nights = app(GameNights::class);
        $tz = app(Settings::class)->timezone();

        return $table
            ->defaultSort('starts_at', 'desc')
            ->description(__('nights.steward.help', ['tz' => $tz]))
            ->columns([
                TextColumn::make('title')->label(__('nights.steward.title'))->searchable()
                    ->description(fn (GameNight $record) => $record->isWeekly() ? __('nights.weekly') : __('nights.once')),
                TextColumn::make('starts_at')->label(__('nights.steward.next'))->sortable()
                    ->formatStateUsing(fn (GameNight $record) => ($start = $record->occurrence())
                        ? $nights->format($start->copy()->setTimezone($tz), 'date_time')
                        : __('nights.steward.over')),
                TextColumn::make('creator.name')->label(__('nights.steward.host')),
                TextColumn::make('pack.title')->label(__('nights.steward.pack'))->placeholder(__('nights.no_pack')),
            ])
            ->recordActions([
                Action::make('change')->label(__('nights.edit'))->icon(Heroicon::OutlinedPencilSquare)
                    ->url(fn (GameNight $record) => "/nights/{$record->id}/edit"),
                DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListGameNights::route('/'),
        ];
    }
}
