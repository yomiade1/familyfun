<?php

namespace App\Filament\Resources\Articles;

use App\Filament\Resources\Articles\Pages\ListArticles;
use App\Filament\Resources\Articles\Pages\ViewArticle;
use App\Models\Article;
use App\Models\Game;
use App\Models\Pack;
use App\Models\Person;
use App\Support\Articles;
use App\Support\ArticleText;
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
 * The review list for Discover articles (Milestone 10), working as the quiz
 * review list does (content rule 3): approve or send back waiting articles,
 * mark them reviewed, restore flagged ones, correct them in the Studio, or
 * remove them. Articles are live while they wait to be reviewed.
 */
class ArticleResource extends Resource
{
    protected static ?string $model = Article::class;

    protected static ?string $slug = 'articles';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBookOpen;

    protected static ?int $navigationSort = 6;

    public static function getNavigationLabel(): string
    {
        return __('review.articles.nav');
    }

    public static function getModelLabel(): string
    {
        return __('review.articles.singular');
    }

    public static function getPluralModelLabel(): string
    {
        return __('review.articles.plural');
    }

    public static function getNavigationBadge(): ?string
    {
        $counts = app(Articles::class)->reviewCounts();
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

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->where('status', '!=', Pack::DRAFT)
            ->withCount(['flags as open_flags_count' => fn ($q) => $q->whereNull('resolved_at')]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->description(__('review.articles.list_help'))
            ->modifyQueryUsing(fn (Builder $query) => $query
                ->orderByRaw("CASE WHEN review_state = 'flagged' THEN 0 WHEN status = 'pending' THEN 1 WHEN review_state = 'unreviewed' THEN 2 ELSE 3 END")
                ->orderBy('shelf')->orderBy('title'))
            ->columns([
                TextColumn::make('title')->label(__('review.title'))->searchable()
                    ->description(fn (Article $record) => $record->starter ? __('review.articles.starter') : __('review.by', ['name' => $record->author?->name ?? '—'])),
                TextColumn::make('shelf')->label(__('review.shelf'))->badge()
                    ->formatStateUsing(fn (string $state) => __("play.shelves.$state.title")),
                TextColumn::make('topic')->label(__('review.articles.topic'))
                    ->formatStateUsing(fn (string $state, Article $record) => __("discover.topics.{$record->shelf}.$state")),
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
        $done = fn (string $key, Article $a) => Notification::make()->success()->title(__($key, ['title' => $a->title]))->send();

        return [
            Action::make('approve')->label(__('review.approve'))->icon(Heroicon::OutlinedCheck)->color('success')
                ->visible(fn (Article $record) => $record->status === Pack::PENDING)
                ->action(function (Article $record) use ($me, $done) {
                    app(Articles::class)->approve($record, $me());
                    $done('review.approved', $record);
                }),
            Action::make('reject')->label(__('review.reject'))->icon(Heroicon::OutlinedArrowUturnLeft)->color('gray')
                ->visible(fn (Article $record) => $record->status === Pack::PENDING)
                ->action(function (Article $record) use ($me, $done) {
                    app(Articles::class)->reject($record, $me());
                    $done('review.rejected', $record);
                }),
            Action::make('reviewed')->label(__('review.mark_reviewed'))->icon(Heroicon::OutlinedCheckBadge)->color('success')
                ->visible(fn (Article $record) => $record->review_state === Article::UNREVIEWED)
                ->action(function (Article $record) use ($me, $done) {
                    app(Packs::class)->markReviewed($record, $me());
                    $done('review.marked', $record);
                }),
            Action::make('restore')->label(__('review.restore'))->icon(Heroicon::OutlinedEye)->color('success')
                ->visible(fn (Article $record) => $record->review_state === Article::FLAGGED)
                ->action(function (Article $record) use ($me, $done) {
                    app(Packs::class)->restore($record, $me());
                    $done('review.restored', $record);
                }),
            Action::make('read')->label(__('review.articles.read'))->icon(Heroicon::OutlinedBookOpen)->color('gray')
                ->url(fn (Article $record) => "/discover/{$record->id}"),
            Action::make('correct')->label(__('review.correct'))->icon(Heroicon::OutlinedPencilSquare)->color('gray')
                ->url(fn (Article $record) => "/studio/articles/{$record->id}"),
            Action::make('remove')->label(__('review.remove'))->icon(Heroicon::OutlinedTrash)->color('danger')
                ->requiresConfirmation()->modalDescription(__('review.articles.remove_confirm'))
                ->action(function (Article $record) use ($me, $done) {
                    app(Packs::class)->remove($record, $me());
                    $done('review.removed', $record);
                }),
        ];
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            Section::make(__('review.about'))->columns(3)->schema([
                TextEntry::make('title')->label(__('review.title')),
                TextEntry::make('shelf')->label(__('review.shelf'))->formatStateUsing(fn (string $state) => __("play.shelves.$state.title")),
                TextEntry::make('author.name')->label(__('review.author'))->placeholder(__('review.articles.starter')),
                TextEntry::make('status')->label(__('review.status'))->badge()->formatStateUsing(fn (string $state) => __("studio.status.$state")),
                TextEntry::make('review_state')->label(__('review.review_state'))->badge()->formatStateUsing(fn (string $state) => __("review.states.$state")),
                TextEntry::make('reviewer.name')->label(__('review.reviewed_by'))->placeholder('—'),
                TextEntry::make('ref_scripture')->label(__('review.articles.scripture'))->placeholder('—'),
                TextEntry::make('pack.title')->label(__('review.articles.quiz'))->placeholder('—'),
                TextEntry::make('when')->label(__('review.articles.when'))->state(fn (Article $record) => $record->when())->placeholder('—'),
                TextEntry::make('summary')->label(__('review.description'))->placeholder('—')->columnSpanFull(),
                TextEntry::make('body')->label(__('review.articles.body'))->placeholder('—')->columnSpanFull()
                    ->state(fn (Article $record) => ArticleText::html($record->body))->html(),
                TextEntry::make('passages')->label(__('review.articles.quotes'))->columnSpanFull()->placeholder('—')
                    ->state(fn (Article $record) => collect($record->passages ?? [])->map(fn ($p) => __('review.articles.quote_line',
                        ['code' => $p['sermon'], 'n' => $p['paragraph'], 'quote' => $p['quote'] ?? '—']))->all())
                    ->listWithLineBreaks(),
                TextEntry::make('open_flags')->label(__('review.flags'))->columnSpanFull()
                    ->state(fn (Article $record) => $record->flags()->with('person')->get()
                        ->map(fn ($f) => __('review.flag_line', ['name' => $f->person?->name ?? '—', 'reason' => $f->reason,
                            'state' => $f->resolution ? __("review.resolutions.{$f->resolution}") : __('review.open')]))->all())
                    ->listWithLineBreaks()->placeholder(__('review.no_flags')),
            ]),
        ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListArticles::route('/'),
            'view' => ViewArticle::route('/{record}'),
        ];
    }
}
