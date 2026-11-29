<?php

namespace App\Filament\Resources\Packs;

use App\Filament\Resources\Packs\Pages\ListPacks;
use App\Filament\Resources\Packs\Pages\ViewPack;
use App\Filament\Resources\Packs\RelationManagers\QuestionsRelationManager;
use App\Models\Game;
use App\Models\Pack;
use App\Models\Person;
use App\Support\Packs;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\ViewAction;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * The review list (content rule 3): every published or waiting quiz, with
 * what needs a steward first. Stewards approve or send back waiting quizzes,
 * mark quizzes and questions reviewed, restore flagged ones, correct them in
 * the Studio, or remove them. Review never blocks anything: items are live
 * while they wait to be reviewed.
 */
class PackResource extends Resource
{
    protected static ?string $model = Pack::class;

    protected static ?string $slug = 'packs';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentCheck;

    protected static ?int $navigationSort = 5;

    public static function getNavigationLabel(): string
    {
        return __('review.nav');
    }

    public static function getModelLabel(): string
    {
        return __('review.singular');
    }

    public static function getPluralModelLabel(): string
    {
        return __('review.plural');
    }

    public static function getNavigationBadge(): ?string
    {
        $counts = app(Packs::class)->reviewCounts();
        $n = $counts['flagged'] + $counts['pending'];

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

    /** Drafts are their authors' own; the review list shows everything else. */
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->where('status', '!=', Pack::DRAFT)
            ->withCount(['questions', 'questions as flagged_questions_count' => fn ($q) => $q->where('review_state', Pack::FLAGGED)])
            ->withCount(['flags as open_flags_count' => fn ($q) => $q->whereNull('resolved_at')]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->description(__('review.list_help'))
            // What needs a steward first: flagged, waiting, then not yet reviewed.
            ->modifyQueryUsing(fn (Builder $query) => $query
                ->orderByRaw("CASE WHEN review_state = 'flagged' THEN 0 WHEN status = 'pending' THEN 1 WHEN review_state = 'unreviewed' THEN 2 ELSE 3 END")
                ->orderBy('shelf')->orderBy('title'))
            ->columns([
                TextColumn::make('title')->label(__('review.title'))->searchable()
                    ->formatStateUsing(fn (Pack $record) => $record->cover.'  '.$record->title)
                    ->description(fn (Pack $record) => $record->starter ? __('review.starter') : __('review.by', ['name' => $record->author?->name ?? '—'])),
                TextColumn::make('shelf')->label(__('review.shelf'))->badge()
                    ->formatStateUsing(fn (string $state) => __("play.shelves.$state.title")),
                TextColumn::make('status')->label(__('review.status'))->badge()
                    ->formatStateUsing(fn (string $state) => __("studio.status.$state"))
                    ->color(fn (string $state) => match ($state) {
                        'pending' => 'warning', 'rejected' => 'gray', default => 'success'
                    }),
                TextColumn::make('review_state')->label(__('review.review_state'))->badge()
                    ->formatStateUsing(fn (string $state) => __("review.states.$state"))
                    ->color(fn (string $state) => match ($state) {
                        'flagged' => 'danger', 'reviewed' => 'success', default => 'warning'
                    }),
                TextColumn::make('questions_count')->label(__('review.questions')),
                TextColumn::make('flagged_questions_count')->label(__('review.flagged_questions'))
                    ->color(fn ($state) => $state ? 'danger' : null),
            ])
            ->filters([
                SelectFilter::make('review_state')->label(__('review.review_state'))
                    ->options(collect(['unreviewed', 'reviewed', 'flagged'])->mapWithKeys(fn ($s) => [$s => __("review.states.$s")])->all()),
                SelectFilter::make('status')->label(__('review.status'))
                    ->options(collect(['pending', 'approved', 'rejected'])->mapWithKeys(fn ($s) => [$s => __("studio.status.$s")])->all()),
                SelectFilter::make('shelf')->label(__('review.shelf'))
                    ->options(collect(Game::SHELVES)->mapWithKeys(fn ($s) => [$s => __("play.shelves.$s.title")])->all()),
                SelectFilter::make('origin')->label(__('review.origin'))
                    ->options(['starter' => __('review.origins.starter'), 'family' => __('review.origins.family')]),
            ])
            // The common actions show; the rest are in a menu, so rows fit.
            ->recordActions([
                ViewAction::make(),
                ...array_slice(self::actions(), 0, 4),
                ActionGroup::make(array_slice(self::actions(), 4))->label(__('review.more'))->icon(Heroicon::OutlinedEllipsisVertical),
            ]);
    }

    /** @return list<Action> */
    public static function actions(): array
    {
        $me = fn (): Person => auth()->user();
        $done = fn (string $key, Pack $pack) => Notification::make()->success()->title(__($key, ['title' => $pack->title]))->send();

        return [
            Action::make('approve')->label(__('review.approve'))->icon(Heroicon::OutlinedCheck)->color('success')
                ->visible(fn (Pack $record) => $record->status === Pack::PENDING)
                ->action(function (Pack $record) use ($me, $done) {
                    app(Packs::class)->approve($record, $me());
                    $done('review.approved', $record);
                }),
            Action::make('reject')->label(__('review.reject'))->icon(Heroicon::OutlinedArrowUturnLeft)->color('gray')
                ->visible(fn (Pack $record) => $record->status === Pack::PENDING)
                ->action(function (Pack $record) use ($me, $done) {
                    app(Packs::class)->reject($record, $me());
                    $done('review.rejected', $record);
                }),
            Action::make('reviewed')->label(__('review.mark_reviewed'))->icon(Heroicon::OutlinedCheckBadge)->color('success')
                ->visible(fn (Pack $record) => $record->review_state === Pack::UNREVIEWED)
                ->action(function (Pack $record) use ($me, $done) {
                    app(Packs::class)->markReviewed($record, $me());
                    $done('review.marked', $record);
                }),
            Action::make('restore')->label(__('review.restore'))->icon(Heroicon::OutlinedEye)->color('success')
                ->visible(fn (Pack $record) => $record->review_state === Pack::FLAGGED)
                ->action(function (Pack $record) use ($me, $done) {
                    app(Packs::class)->restore($record, $me());
                    $done('review.restored', $record);
                }),
            Action::make('correct')->label(__('review.correct'))->icon(Heroicon::OutlinedPencilSquare)->color('gray')
                ->url(fn (Pack $record) => "/studio/{$record->id}"),
            Action::make('remove')->label(__('review.remove'))->icon(Heroicon::OutlinedTrash)->color('danger')
                ->requiresConfirmation()->modalDescription(__('review.remove_confirm'))
                ->action(function (Pack $record) use ($me, $done) {
                    app(Packs::class)->remove($record, $me());
                    $done('review.removed', $record);
                }),
        ];
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            Section::make(__('review.about'))->columns(3)->schema([
                TextEntry::make('title')->label(__('review.title'))->formatStateUsing(fn (Pack $record) => $record->cover.'  '.$record->title),
                TextEntry::make('shelf')->label(__('review.shelf'))->formatStateUsing(fn (string $state) => __("play.shelves.$state.title")),
                TextEntry::make('author.name')->label(__('review.author'))->placeholder(__('review.starter')),
                TextEntry::make('status')->label(__('review.status'))->badge()->formatStateUsing(fn (string $state) => __("studio.status.$state")),
                TextEntry::make('review_state')->label(__('review.review_state'))->badge()->formatStateUsing(fn (string $state) => __("review.states.$state")),
                TextEntry::make('reviewer.name')->label(__('review.reviewed_by'))->placeholder('—'),
                TextEntry::make('description')->label(__('review.description'))->placeholder('—')->columnSpanFull(),
                TextEntry::make('open_flags')->label(__('review.flags'))->columnSpanFull()
                    ->state(fn (Pack $record) => $record->flags()->with('person')->get()
                        ->map(fn ($f) => __('review.flag_line', ['name' => $f->person?->name ?? '—', 'reason' => $f->reason,
                            'state' => $f->resolution ? __("review.resolutions.{$f->resolution}") : __('review.open')]))->all())
                    ->listWithLineBreaks()->placeholder(__('review.no_flags')),
            ]),
        ]);
    }

    public static function getRelations(): array
    {
        return [QuestionsRelationManager::class];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPacks::route('/'),
            'view' => ViewPack::route('/{record}'),
        ];
    }
}
