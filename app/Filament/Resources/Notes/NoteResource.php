<?php

namespace App\Filament\Resources\Notes;

use App\Filament\Resources\Notes\Pages\ListNotes;
use App\Models\Note;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

/**
 * Every note and knock left in the Village (Milestone 9). A steward can
 * remove any of them. Notes are written on the family pages, never here.
 */
class NoteResource extends Resource
{
    protected static ?string $model = Note::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedEnvelope;

    protected static ?int $navigationSort = 9;

    public static function getNavigationLabel(): string
    {
        return __('village.steward.nav');
    }

    public static function getModelLabel(): string
    {
        return __('village.steward.singular');
    }

    public static function getPluralModelLabel(): string
    {
        return __('village.steward.plural');
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->description(__('village.steward.help'))
            ->modifyQueryUsing(fn ($query) => $query->with(['from', 'home']))
            ->columns([
                TextColumn::make('from.name')->label(__('village.steward.from'))->placeholder(__('village.inbox.someone'))->searchable(),
                TextColumn::make('home.name')->label(__('village.steward.to'))->searchable(),
                TextColumn::make('words')->label(__('village.steward.words'))->wrap()
                    ->state(fn (Note $record) => $record->words())
                    ->description(fn (Note $record) => $record->isKnock() ? __('village.steward.kind_knock') : __('village.steward.kind_note')),
                TextColumn::make('created_at')->label(__('village.steward.when'))->since()->sortable(),
                TextColumn::make('read_at')->label(__('village.steward.read'))->since()->placeholder('—'),
            ])
            ->recordActions([DeleteAction::make()])
            ->toolbarActions([DeleteBulkAction::make()]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListNotes::route('/'),
        ];
    }
}
