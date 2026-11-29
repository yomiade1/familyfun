<?php

namespace App\Filament\Resources\GameItems;

use App\Filament\Resources\GameItems\Pages\ListGameItems;
use App\Models\Game;
use App\Models\GameItem;
use App\Models\Person;
use App\Support\GameItems;
use App\Support\Packs;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * The review list for the Bible and Message games' items (Milestone 11),
 * working as the quiz review list does (content rule 3): each item is
 * marked reviewed, restored when flagged, corrected in the editor with the
 * Studio's pickers, or removed. Items are in their games while they wait.
 */
class GameItemResource extends Resource
{
    protected static ?string $model = GameItem::class;

    protected static ?string $slug = 'game-items';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPuzzlePiece;

    protected static ?int $navigationSort = 7;

    public static function getNavigationLabel(): string
    {
        return __('made_games.steward.nav');
    }

    public static function getModelLabel(): string
    {
        return __('made_games.steward.singular');
    }

    public static function getPluralModelLabel(): string
    {
        return __('made_games.steward.plural');
    }

    public static function getNavigationBadge(): ?string
    {
        $n = app(GameItems::class)->reviewCounts()['flagged'];

        return $n ? (string) $n : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'danger';
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit(Model $record): bool
    {
        return false;
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with(['game', 'sermon', 'author']);
    }

    /** One line saying what the item is, whatever its game. */
    public static function summary(GameItem $item): string
    {
        $d = $item->data ?? [];

        return match ($item->kind()) {
            'finish-the-quote' => __('made_games.steward.summary.quote', ['quote' => $item->quote, 'answer' => $d['answer'] ?? '']),
            'which-sermon' => __('made_games.steward.summary.which', ['quote' => $item->quote, 'title' => $item->sermon?->title ?? '—']),
            'where-preached' => __('made_games.steward.summary.where', ['title' => $item->sermon?->title ?? '—', 'place' => $item->sermon?->location ?? '—']),
            'sermon-timeline' => __('made_games.steward.summary.timeline', ['title' => $item->sermon?->title ?? '—', 'date' => $item->sermon?->date_text ?? '—']),
            'verse-builder' => (string) ($d['text'] ?? ''),
            'bible-journeys' => __('made_games.steward.summary.stop', ['journey' => $d['journey'] ?? '', 'n' => $d['stop'] ?? '', 'place' => $d['place'] ?? '',
                'question' => $d['question'] ?? '', 'answer' => $d['answers'][$d['correct'] ?? 0] ?? '']),
            default => '—',
        };
    }

    public static function table(Table $table): Table
    {
        $me = fn (): Person => auth()->user();
        $done = fn (string $key) => Notification::make()->success()->title(__($key, ['title' => __('made_games.steward.singular')]))->send();

        return $table
            ->description(__('made_games.steward.list_help'))
            ->modifyQueryUsing(fn (Builder $query) => $query
                ->orderByRaw("CASE WHEN review_state = 'flagged' THEN 0 WHEN review_state = 'unreviewed' THEN 1 ELSE 2 END")
                ->orderBy('game_id')->orderBy('sort_order'))
            ->columns([
                TextColumn::make('game.title')->label(__('made_games.steward.game'))
                    ->description(fn (GameItem $record) => $record->origin === 'starter' ? __('made_games.steward.starter') : __('made_games.steward.by', ['name' => $record->author?->name ?? '—'])),
                TextColumn::make('summary')->label(__('made_games.steward.item'))->wrap()->limit(260)
                    ->state(fn (GameItem $record) => self::summary($record)),
                TextColumn::make('reference')->label(__('review.reference'))->wrap()
                    ->state(fn (GameItem $record) => $record->ref_scripture
                        ?? ($record->sermon ? ($record->ref_paragraph
                            ? __('review.sermon_ref', ['code' => $record->sermon->code, 'title' => $record->sermon->title, 'n' => $record->ref_paragraph])
                            : $record->sermon->label()) : '—')),
                TextColumn::make('review_state')->label(__('review.review_state'))->badge()
                    ->formatStateUsing(fn (string $state) => __("review.states.$state"))
                    ->color(fn (string $state) => match ($state) {
                        'flagged' => 'danger', 'reviewed' => 'success', default => 'warning'
                    })
                    ->description(fn (GameItem $record) => $record->flags()->whereNull('resolved_at')->pluck('reason')->implode(' · ') ?: null),
            ])
            ->filters([
                SelectFilter::make('game_id')->label(__('made_games.steward.game'))
                    ->options(fn () => Game::query()->whereIn('slug', array_keys(GameItems::KINDS))->orderBy('sort_order')->pluck('title', 'id')->all()),
                SelectFilter::make('review_state')->label(__('review.review_state'))
                    ->options(collect(['unreviewed', 'reviewed', 'flagged'])->mapWithKeys(fn ($s) => [$s => __("review.states.$s")])->all()),
                SelectFilter::make('origin')->label(__('review.origin'))
                    ->options(['starter' => __('review.origins.starter'), 'family' => __('review.origins.family')]),
            ])
            ->recordActions([
                Action::make('reviewed')->label(__('review.mark_reviewed'))->icon(Heroicon::OutlinedCheckBadge)->color('success')
                    ->visible(fn (GameItem $record) => $record->review_state === GameItem::UNREVIEWED)
                    ->action(function (GameItem $record) use ($me, $done) {
                        app(Packs::class)->markReviewed($record, $me());
                        $done('review.marked');
                    }),
                Action::make('restore')->label(__('review.restore'))->icon(Heroicon::OutlinedEye)->color('success')
                    ->visible(fn (GameItem $record) => $record->review_state === GameItem::FLAGGED)
                    ->action(function (GameItem $record) use ($me, $done) {
                        app(Packs::class)->restore($record, $me());
                        $done('review.restored');
                    }),
                Action::make('correct')->label(__('review.correct'))->icon(Heroicon::OutlinedPencilSquare)->color('gray')
                    ->url(fn (GameItem $record) => "/studio/game-items/{$record->id}"),
                Action::make('remove')->label(__('review.remove'))->icon(Heroicon::OutlinedTrash)->color('danger')
                    ->requiresConfirmation()->modalDescription(__('made_games.steward.remove_confirm'))
                    ->action(function (GameItem $record) use ($me, $done) {
                        app(Packs::class)->remove($record, $me());
                        $done('review.removed');
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListGameItems::route('/'),
        ];
    }
}
