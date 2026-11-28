<?php

namespace App\Filament\Resources\Homes;

use App\Filament\Resources\Homes\Pages\CreateHome;
use App\Filament\Resources\Homes\Pages\EditHome;
use App\Filament\Resources\Homes\Pages\ListHomes;
use App\Models\Home;
use App\Support\Places;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\ViewField;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

/**
 * Homes: add, edit and deactivate them. A home's place comes from typed
 * coordinates, a tap on the map, or a bundled city list. Nothing is looked
 * up on another service.
 */
class HomeResource extends Resource
{
    protected static ?string $model = Home::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedHomeModern;

    protected static ?int $navigationSort = 3;

    public static function getNavigationLabel(): string
    {
        return __('homes.nav');
    }

    public static function getModelLabel(): string
    {
        return __('homes.singular');
    }

    public static function getPluralModelLabel(): string
    {
        return __('homes.plural');
    }

    public static function form(Schema $schema): Schema
    {
        $timezones = array_combine(timezone_identifiers_list(), timezone_identifiers_list());
        $roofs = collect(Home::ROOFS)->mapWithKeys(fn (string $hex, string $key) => [$hex => __("homes.roofs.$key")])->all();

        return $schema->components([
            Section::make(__('homes.section'))
                ->columns(2)
                ->schema([
                    Select::make('fill')
                        ->label(__('homes.fill'))
                        ->helperText(__('homes.fill_help'))
                        ->options(Places::cityOptions())
                        ->searchable()
                        ->live()
                        ->dehydrated(false)
                        ->afterStateUpdated(function (?string $state, Set $set) {
                            $city = Places::city($state);
                            if ($city) {
                                $set('city', $city['name']);
                                $set('latitude', $city['lat']);
                                $set('longitude', $city['lon']);
                                $set('timezone', $city['tz']);
                            }
                        })
                        ->columnSpanFull(),
                    TextInput::make('name')
                        ->label(__('homes.name'))
                        ->helperText(__('homes.name_help'))
                        ->required()
                        ->maxLength(64),
                    TextInput::make('city')
                        ->label(__('homes.city'))
                        ->helperText(__('homes.city_help'))
                        ->required()
                        ->maxLength(64),
                    Select::make('timezone')
                        ->label(__('homes.timezone'))
                        ->options($timezones)
                        ->searchable()
                        ->required()
                        ->in(array_keys($timezones)),
                    Select::make('roof_colour')
                        ->label(__('homes.roof'))
                        ->options($roofs)
                        ->default(Home::ROOFS['red'])
                        ->required()
                        ->in(array_keys($roofs)),
                    Toggle::make('active')
                        ->label(__('homes.active'))
                        ->helperText(__('homes.active_help'))
                        ->default(true)
                        ->hiddenOn('create'),
                ]),
            Section::make(__('homes.position'))
                ->description(__('homes.position_help'))
                ->columns(2)
                ->schema([
                    TextInput::make('latitude')
                        ->label(__('homes.latitude'))
                        ->numeric()
                        ->required()
                        ->rules(['numeric', 'between:-90,90'])
                        ->validationMessages(['between' => __('validation_custom.latitude')])
                        ->live(onBlur: true),
                    TextInput::make('longitude')
                        ->label(__('homes.longitude'))
                        ->numeric()
                        ->required()
                        ->rules(['numeric', 'between:-180,180'])
                        ->validationMessages(['between' => __('validation_custom.longitude')])
                        ->live(onBlur: true),
                    ViewField::make('map')
                        ->view('filament.home-map', ['land' => Places::landPath()])
                        ->dehydrated(false)
                        ->columnSpanFull(),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->reorderable('sort_order')
            ->defaultSort('sort_order')
            ->description(__('homes.order_help'))
            ->columns([
                TextColumn::make('name')->label(__('homes.name'))->searchable(),
                TextColumn::make('city')->label(__('homes.city'))->searchable(),
                TextColumn::make('timezone')->label(__('homes.timezone')),
                TextColumn::make('people_count')->counts('people')->label(__('homes.people')),
                IconColumn::make('active')->label(__('homes.active'))->boolean(),
            ])
            ->recordActions([
                EditAction::make(),
                self::activeAction(),
            ]);
    }

    /** Deactivate or reactivate: homes are never deleted. */
    public static function activeAction(): Action
    {
        return Action::make('toggleActive')
            ->label(fn (Home $record) => $record->active ? __('homes.deactivate') : __('homes.reactivate'))
            ->icon(fn (Home $record) => $record->active ? Heroicon::OutlinedEyeSlash : Heroicon::OutlinedEye)
            ->color(fn (Home $record) => $record->active ? 'danger' : 'gray')
            ->requiresConfirmation(fn (Home $record) => $record->active)
            ->modalHeading(fn (Home $record) => __('homes.deactivate_heading', ['name' => $record->name]))
            ->modalDescription(fn (Home $record) => __('homes.deactivate_body', ['name' => $record->name]))
            ->action(function (Home $record) {
                $record->update(['active' => ! $record->active]);
                Notification::make()->success()
                    ->title(__($record->active ? 'homes.reactivated' : 'homes.deactivated', ['name' => $record->name]))
                    ->send();
            });
    }

    public static function getPages(): array
    {
        return [
            'index' => ListHomes::route('/'),
            'create' => CreateHome::route('/create'),
            'edit' => EditHome::route('/{record}/edit'),
        ];
    }
}
