<?php

namespace App\Filament\Resources\Games;

use App\Filament\Resources\Games\Pages\EditGame;
use App\Filament\Resources\Games\Pages\ListGames;
use App\Models\Game;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

/**
 * The game library: publish or unpublish a game, and change its shelf,
 * description and minimum age. Games are registered by the platform
 * (database/seeders/GameSeeder.php), never created or deleted here.
 */
class GameResource extends Resource
{
    protected static ?string $model = Game::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPuzzlePiece;

    protected static ?int $navigationSort = 4;

    public static function getNavigationLabel(): string
    {
        return __('games.nav');
    }

    public static function getModelLabel(): string
    {
        return __('games.singular');
    }

    public static function getPluralModelLabel(): string
    {
        return __('games.plural');
    }

    /** @return array<string, string> */
    public static function shelfOptions(): array
    {
        return collect(Game::SHELVES)->mapWithKeys(fn (string $shelf) => [$shelf => __("play.shelves.$shelf.title")])->all();
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make(__('games.section'))
                ->description(__('games.section_help'))
                ->columns(2)
                ->schema([
                    TextInput::make('title')
                        ->label(__('games.title'))
                        ->disabled()
                        ->dehydrated(false)
                        ->columnSpanFull(),
                    Select::make('shelf')
                        ->label(__('games.shelf'))
                        ->helperText(__('games.shelf_help'))
                        ->options(self::shelfOptions())
                        ->required()
                        ->in(Game::SHELVES)
                        ->native(),
                    TextInput::make('min_age')
                        ->label(__('games.min_age'))
                        ->helperText(__('games.min_age_help'))
                        ->integer()
                        ->minValue(0)
                        ->maxValue(99)
                        ->rules(['nullable', 'integer', 'between:0,99']),
                    Textarea::make('description')
                        ->label(__('games.description'))
                        ->required()
                        ->maxLength(500)
                        ->rows(3)
                        ->columnSpanFull(),
                    Toggle::make('published')
                        ->label(__('games.published'))
                        ->helperText(__('games.published_help')),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('sort_order')
            ->description(__('games.list_help'))
            ->columns([
                TextColumn::make('title')->label(__('games.title'))->searchable()->sortable()
                    ->description(fn (Game $record) => $record->players),
                TextColumn::make('shelf')->label(__('games.shelf'))->badge()
                    ->formatStateUsing(fn (string $state) => __("play.shelves.$state.title"))->sortable(),
                TextColumn::make('min_age')->label(__('games.min_age_short'))->sortable()
                    ->formatStateUsing(fn ($state) => $state === null ? __('play.any_age') : (string) $state)
                    ->placeholder(__('play.any_age')),
                IconColumn::make('published')->label(__('games.published'))->boolean(),
            ])
            ->filters([
                SelectFilter::make('shelf')->label(__('games.shelf'))->options(self::shelfOptions()),
            ])
            ->recordActions([
                EditAction::make(),
                self::publishAction(),
            ]);
    }

    /** Publish or unpublish: an unpublished game is hidden from everyone but stewards. */
    public static function publishAction(): Action
    {
        return Action::make('togglePublished')
            ->label(fn (Game $record) => $record->published ? __('games.unpublish') : __('games.publish'))
            ->icon(fn (Game $record) => $record->published ? Heroicon::OutlinedEyeSlash : Heroicon::OutlinedEye)
            ->color(fn (Game $record) => $record->published ? 'danger' : 'gray')
            ->action(function (Game $record) {
                $record->update(['published' => ! $record->published]);
                Notification::make()->success()
                    ->title(__($record->published ? 'games.published_now' : 'games.unpublished_now', ['title' => $record->title]))
                    ->send();
            });
    }

    public static function getPages(): array
    {
        return [
            'index' => ListGames::route('/'),
            'edit' => EditGame::route('/{record}/edit'),
        ];
    }
}
